<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Artisan;
use App\Models\KycDecision;
use App\Models\KycDocument;
use App\Models\Paiement;
use App\Models\Retrait;
use App\Models\Solde;
use App\Models\User;
use App\Notifications\GeneralNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    private array $successfulPaymentStatuses = ['bloque', 'libere'];
    private array $escrowPaymentStatuses = ['bloque'];

    public function kycList(Request $request)
    {
        $statut = $request->query('statut', 'all');

        $query = Artisan::with([
            'user',
            'kycDocuments' => function ($q) {
                $q->latest();
            },
            'kycDecisions.admin',
        ])->latest();

        if ($statut !== 'all') {
            $query->where('kyc_status', $statut);
        }

        $artisans = $query->paginate(20);

        return response()->json(['success' => true, 'data' => $artisans]);
    }

    public function kycDecision(Request $request, $artisanId)
    {
        $request->validate([
            'action' => 'required|in:valider,rejeter,complement,bloquer',
            'motif' => 'nullable|string|max:1000',
        ]);

        $artisan = Artisan::with('user')->findOrFail($artisanId);

        $statusMap = [
            'valider' => 'verified',
            'rejeter' => 'rejected',
            'complement' => 'pending_verification',
            'bloquer' => 'rejected',
        ];

        $newStatus = $statusMap[$request->action];

        DB::transaction(function () use ($artisan, $request, $newStatus) {
            $artisan->update(['kyc_status' => $newStatus]);

            if ($request->action === 'bloquer') {
                $artisan->user->update(['is_suspended' => true]);
            }

            KycDecision::create([
                'artisan_id' => $artisan->id,
                'admin_id' => $request->user()->id,
                'decision' => $request->action,
                'motif' => $request->motif,
            ]);

            if (in_array($request->action, ['valider', 'rejeter'], true)) {
                KycDocument::where('artisan_id', $artisan->id)
                     ->whereIn('statut', ['en_attente', 'en_cours', 'complement_requis'])
                     ->update([
                         'statut' => $request->action === 'valider' ? 'valide' : 'rejete',
                         'commentaire_admin' => $request->motif,
                     ]);

                if ($request->action === 'valider') {
                    app(\App\Services\BadgeCalculationService::class)->recalculateBadge($artisan);
                }
            }

            $messages = [
                'valider' => 'Votre identité est validée.',
                'rejeter' => 'Votre dossier KYC a été rejeté. Motif : ' . ($request->motif ?? 'Non précisé'),
                'complement' => 'Complément requis pour vos documents. Motif : ' . ($request->motif ?? 'Non précisé'),
                'bloquer' => 'Votre compte a été bloqué. Motif : ' . ($request->motif ?? 'Fraude suspectée'),
            ];

            $artisan->user->notify(new GeneralNotification(
                'Validation KYC',
                $messages[$request->action],
                $artisan->user->id,
                '/dashboard-artisan.html'
            ));

            if (in_array($request->action, ['valider', 'rejeter', 'bloquer'], true)) {
                $mailStatus = $request->action === 'valider' ? 'valide' : 'rejete';
                \Illuminate\Support\Facades\Mail::to($artisan->user->email)->send(new \App\Mail\KycStatusMail($artisan->user, $mailStatus, $request->motif));
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Decision KYC enregistree.',
            'artisan' => $artisan->fresh(['user', 'kycDecisions.admin']),
        ]);
    }

    /**
     * Décision sur un document KYC individuel (valider / rejeter / complément / révoquer).
     * La badge recalculation est déclenchée automatiquement si un document est validé ou révoqué.
     */
    public function kycDocumentDecision(Request $request, $artisanId, $docId)
    {
        $request->validate([
            'action' => 'required|in:valider,rejeter,complement,revoquer',
            'motif'  => 'nullable|string|max:1000',
        ]);

        $artisan = Artisan::with('user')->findOrFail($artisanId);
        $doc     = KycDocument::where('artisan_id', $artisan->id)->findOrFail($docId);

        $docStatusMap = [
            'valider'    => 'valide',
            'rejeter'    => 'rejete',
            'complement' => 'complement_requis',
            'revoquer'   => 'en_cours',
        ];

        $doc->update([
            'statut'            => $docStatusMap[$request->action],
            'commentaire_admin' => $request->motif ?: match ($request->action) {
                'valider'    => 'Document validé par l\'administrateur.',
                'rejeter'    => 'Document rejeté.',
                'complement' => 'Complément demandé pour ce document.',
                'revoquer'   => 'Décision précédente révoquée. Document en cours d\'examen.',
            },
        ]);

        KycDecision::create([
            'artisan_id' => $artisan->id,
            'admin_id'   => $request->user()->id,
            'decision'   => $request->action,
            'motif'      => $request->motif ?? "Action sur document #{$doc->type_document}",
        ]);

        // Recalculer le badge si document validé ou révoqué
        if ($request->action === 'valider' || $request->action === 'revoquer') {
            app(\App\Services\BadgeCalculationService::class)->recalculateBadge($artisan->fresh());
        }

        // Mettre à jour le statut global de l'artisan
        $allDocs      = $artisan->kycDocuments()->get();
        $hasRejected  = $allDocs->contains('statut', 'rejete');
        $allValidated = $allDocs->every(fn($d) => $d->statut === 'valide');
        $hasComplement= $allDocs->contains('statut', 'complement_requis');

        $newGlobalStatus = match (true) {
            $allValidated  => 'verified',
            $hasRejected   => 'rejected',
            $hasComplement => 'pending_verification',
            default        => $artisan->kyc_status,
        };

        $artisan->update(['kyc_status' => $newGlobalStatus]);

        // Notification artisan
        $notifMessages = [
            'valider'    => "Votre document \"{$doc->type_document}\" a été validé.",
            'rejeter'    => "Votre document \"{$doc->type_document}\" a été rejeté. Motif : " . ($request->motif ?? 'Non précisé'),
            'complement' => "Un complément est requis pour votre document \"{$doc->type_document}\". Motif : " . ($request->motif ?? 'Non précisé'),
            'revoquer'   => "La décision sur votre document \"{$doc->type_document}\" a été révoquée.",
        ];

        $artisan->user->notify(new GeneralNotification(
            'Mise à jour de votre document KYC',
            $notifMessages[$request->action],
            $artisan->user->id,
            '/dashboard-artisan.html'
        ));

        return response()->json([
            'success' => true,
            'message' => 'Décision enregistrée pour ce document.',
            'doc'     => $doc->fresh(),
        ]);
    }

    public function disputeList(Request $request)
    {
        $statut = $request->query('statut', 'litige_ouvert');
        $openStatuses = ['litige_ouvert', 'attente_reponse_artisan'];

        $query = \App\Models\TicketGarantie::with([
            'reservation.clientUser',
            'reservation.artisanUser',
            'reservation.contrats',
            'paiement',
        ])->latest();

        if ($statut !== 'all') {
            if ($statut === 'litige_ouvert') {
                $query->where(function ($q) use ($openStatuses) {
                    $q->whereIn('statut', $openStatuses)
                        ->orWhere(function ($sub) {
                            $sub->where('statut', 'actif')
                                ->whereNotNull('motif_litige')
                                ->where('motif_litige', '!=', '');
                        });
                });
            } else {
                $query->where('statut', $statut);
            }
        }

        $disputes = $query->paginate(20);

        return response()->json(['success' => true, 'data' => $disputes]);
    }

    public function disputeDetail($ticketId)
    {
        $ticket = \App\Models\TicketGarantie::with([
            'reservation.clientUser',
            'reservation.artisanUser',
            'reservation.contrats',
            'reservation.messages.expediteur',
            'paiement',
        ])->findOrFail($ticketId);

        return response()->json(['success' => true, 'data' => $ticket]);
    }

    public function disputeResolve(Request $request, $ticketId)
    {
        $request->validate([
            'decision' => 'required|in:rembourser_client,liberer_artisan,resolution_amiable,penalite_artisan',
            'montant' => 'nullable|numeric|min:0',
            'note_resolution' => 'nullable|string|max:2000',
        ]);

        $ticket = \App\Models\TicketGarantie::with([
            'reservation.clientUser',
            'reservation.artisanUser',
            'paiement',
            'reservation.contrats',
        ])->findOrFail($ticketId);

        $contrat = $ticket->reservation->contrats->last();
        $paiement = $ticket->paiement;
        
        $montantTotal = $paiement ? $paiement->montant_total : ($contrat ? $contrat->montant : 0);
        $montantRembourse = $request->montant ?? $montantTotal;
        $montantArtisan = $paiement ? $paiement->montant_artisan : ($montantTotal * 0.85);

        $clientUser = $ticket->reservation->clientUser;
        $artisanUser = $ticket->reservation->artisanUser;

        DB::transaction(function () use ($ticket, $contrat, $paiement, $request, $montantTotal, $montantRembourse, $montantArtisan, $clientUser, $artisanUser) {
            $solde = Solde::firstOrCreate(['user_id' => $artisanUser->id, 'contexte' => 'artisan'], ['solde_disponible' => 0, 'solde_bloque' => 0]);

            if ($request->decision === 'rembourser_client') {
                $ticket->update([
                    'statut' => 'rembourse',
                    'resolution' => $request->note_resolution,
                    'resolu_par' => $request->user()->id,
                ]);
                if ($contrat && $contrat->statut !== 'termine') {
                    $contrat->update(['statut' => 'annule']);
                }

                if ($paiement) {
                    if ($paiement->statut === 'bloque') {
                        $solde->decrement('solde_bloque', $montantTotal);
                    } elseif ($paiement->statut === 'libere') {
                        $solde->decrement('solde_disponible', $montantArtisan);
                    }
                    $paiement->update(['statut' => 'rembourse']);
                }

                $clientUser->notify(new GeneralNotification('Remboursement accordé', "Litige résolu en votre faveur. Un remboursement de {$montantRembourse} FCFA vous sera versé sous peu.", $clientUser->id, '/dashboard-client.html'));
                $artisanUser->notify(new GeneralNotification('Décision arbitrage', "Suite à l'arbitrage, le litige a été résolu en faveur du client. Les fonds ont été retournés.", $artisanUser->id, '/dashboard-artisan.html'));

            } elseif ($request->decision === 'liberer_artisan') {
                if ($paiement && $paiement->statut === 'bloque') {
                    $solde->decrement('solde_bloque', $montantTotal);
                    $solde->increment('solde_disponible', $montantArtisan);
                    
                    if ($contrat) $contrat->update(['statut' => 'termine']);
                    $paiement->update(['montant_libere' => $montantTotal, 'statut' => 'libere']);
                }

                $ticket->update([
                    'statut' => 'resolu',
                    'resolution' => $request->note_resolution,
                    'resolu_par' => $request->user()->id,
                ]);

                $artisanUser->notify(new GeneralNotification('Paiement libéré', "Litige résolu en votre faveur. Vos fonds sont disponibles.", $artisanUser->id, '/dashboard-artisan.html'));
                $clientUser->notify(new GeneralNotification('Décision arbitrage', "Après arbitrage, le litige a été résolu en faveur de l'artisan.", $clientUser->id, '/dashboard-client.html'));

            } elseif ($request->decision === 'resolution_amiable') {
                $ticket->update([
                    'statut' => 'resolu',
                    'resolution' => $request->note_resolution ?? 'Resolution a l\'amiable.',
                    'resolu_par' => $request->user()->id,
                ]);

                $artisanUser->notify(new GeneralNotification('Résolution amiable', "Le litige a été clos suite à une résolution amiable.", $artisanUser->id, '/dashboard-artisan.html'));
                $clientUser->notify(new GeneralNotification('Résolution amiable', "Le litige a été marqué comme résolu à l'amiable.", $clientUser->id, '/dashboard-client.html'));

            } elseif ($request->decision === 'penalite_artisan') {
                $artisanUser->update(['is_suspended' => true]);

                DB::table('blacklists')->insert([
                    'user_id' => $artisanUser->id,
                    'admin_id' => $request->user()->id,
                    'motif' => 'Refus/Absence de reponse a un litige. ' . $request->note_resolution,
                    'ticket_garantie_id' => $ticket->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $ticket->update([
                    'statut' => 'artisan_suspendu',
                    'resolution' => $request->note_resolution,
                    'resolu_par' => $request->user()->id,
                ]);

                if ($paiement) {
                    if ($paiement->statut === 'bloque') {
                        $solde->decrement('solde_bloque', $montantTotal);
                    } elseif ($paiement->statut === 'libere') {
                        $solde->decrement('solde_disponible', $montantArtisan);
                    }
                    $paiement->update(['statut' => 'rembourse']);
                }
                if ($contrat && $contrat->statut !== 'termine') $contrat->update(['statut' => 'annule']);

                $clientUser->notify(new GeneralNotification('Remboursement garantie', "L'artisan n'a pas répondu. Un remboursement vous sera versé.", $clientUser->id, '/dashboard-client.html'));
                $artisanUser->notify(new GeneralNotification('Compte suspendu', "Compte suspendu pour non-respect des obligations.", $artisanUser->id, '/dashboard-artisan.html'));
            }
        });

        return response()->json(['success' => true, 'message' => 'Action appliquee avec succes au litige.']);
    }

    public function stats(Request $request)
    {
        $kyc_pending = Artisan::where('kyc_status', 'pending_verification')->count();
        $kyc_review = Artisan::where('kyc_status', 'under_review')->count();
        $disputes_open = \App\Models\TicketGarantie::where(function ($q) {
            $q->whereIn('statut', ['litige_ouvert', 'attente_reponse_artisan'])
                ->orWhere(function ($sub) {
                    $sub->where('statut', 'actif')
                        ->whereNotNull('motif_litige')
                        ->where('motif_litige', '!=', '');
                });
        })->count();

        $escrow_total = Paiement::whereIn('statut', $this->escrowPaymentStatuses)->sum('montant_total');

        $commissions_total = Paiement::whereIn('statut', $this->successfulPaymentStatuses)->sum('montant_commission');
        $commissions_mois = Paiement::whereIn('statut', $this->successfulPaymentStatuses)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('montant_commission');
        $commissions_semaine = Paiement::whereIn('statut', $this->successfulPaymentStatuses)
            ->where('created_at', '>=', now()->startOfWeek())
            ->sum('montant_commission');

        $contrats_payes = Paiement::whereIn('statut', $this->successfulPaymentStatuses)->count();

        $users_total = User::count();
        $clients_count = \App\Models\Client::count();
        $artisans_count = Artisan::count();
        $dual_role_count = User::whereHas('client')->whereHas('artisan')->count();

        $total_litiges = \App\Models\TicketGarantie::count();
        $taux_litiges = $contrats_payes > 0 ? round(($total_litiges / $contrats_payes) * 100, 1) : 0;

        $top_categories = Artisan::select('metier', DB::raw('count(*) as total'))
            ->whereNotNull('metier')
            ->groupBy('metier')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $repartition_villes = Artisan::select('ville', DB::raw('count(*) as total'))
            ->whereNotNull('ville')
            ->groupBy('ville')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        return response()->json([
            'success' => true,
            'stats' => compact(
                'kyc_pending',
                'kyc_review',
                'disputes_open',
                'escrow_total',
                'commissions_total',
                'commissions_mois',
                'commissions_semaine',
                'contrats_payes',
                'users_total',
                'clients_count',
                'artisans_count',
                'dual_role_count',
                'taux_litiges',
                'top_categories',
                'repartition_villes'
            ),
        ]);
    }

    public function commissionsList(Request $request)
    {
        $periode = $request->query('periode', 'all');

        $query = Paiement::with(['contrat.reservation', 'client', 'artisan'])
            ->whereIn('statut', $this->successfulPaymentStatuses)
            ->orderByDesc('created_at');

        if ($periode === 'semaine') {
            $query->where('created_at', '>=', now()->startOfWeek());
        } elseif ($periode === 'mois') {
            $query->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year);
        }

        $paiements = $query->paginate(20);

        $queryTotal = Paiement::whereIn('statut', $this->successfulPaymentStatuses);
        if ($periode === 'semaine') {
            $queryTotal->where('created_at', '>=', now()->startOfWeek());
        } elseif ($periode === 'mois') {
            $queryTotal->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year);
        }

        $total_commissions = $queryTotal->sum('montant_commission');
        $total_volume = $queryTotal->sum('montant_total');

        return response()->json([
            'success' => true,
            'data' => $paiements,
            'totaux' => [
                'commissions' => $total_commissions,
                'volume' => $total_volume,
            ],
        ]);
    }

    public function usersList(Request $request)
    {
        $role = $request->query('role', 'all');
        $status = $request->query('status', 'all');

        $query = User::with(['client', 'artisan', 'admin'])
            ->withCount([
                'client as demandes_client_count',
                'artisan as profil_artisan_count',
                'reservationsAsClient as historique_client_count',
                'reservationsAsArtisan as historique_artisan_count',
            ])
            ->latest();

        if ($role === 'client') {
            $query->whereHas('client');
        } elseif ($role === 'artisan') {
            $query->whereHas('artisan');
        } elseif ($role === 'admin') {
            $query->whereHas('admin');
        }

        if ($status === 'active') {
            $query->where('is_suspended', false);
        } elseif ($status === 'suspended') {
            $query->where('is_suspended', true);
        }

        $users = $query->paginate(20)->through(function (User $user) {
            $roles = $user->getRoles();
            $artisan = $user->artisan;

            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'ville' => $user->ville,
                'created_at' => $user->created_at,
                'is_suspended' => (bool) $user->is_suspended,
                'roles' => $roles,
                'primary_role' => $roles[0] ?? 'user',
                'is_dual_role' => in_array('client', $roles, true) && in_array('artisan', $roles, true),
                'histories' => [
                    'client_reservations' => $user->historique_client_count ?? 0,
                    'artisan_reservations' => $user->historique_artisan_count ?? 0,
                ],
                'artisan' => $artisan ? [
                    'metier' => $artisan->metier,
                    'kyc_status' => $artisan->kyc_status,
                    'badge_level' => $artisan->badge_level,
                ] : null,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $users,
        ]);
    }

    public function withdrawalsList(Request $request)
    {
        $statut = $request->query('statut', 'all');

        $query = Retrait::with('user')->latest();

        if ($statut !== 'all') {
            $query->where('statut', $statut);
        }

        $retraits = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $retraits,
            'totaux' => [
                'traites' => Retrait::where('statut', 'traite')->sum('montant'),
                'echoues' => Retrait::where('statut', 'echoue')->sum('montant'),
                'en_attente' => Retrait::where('statut', 'en_attente')->sum('montant'),
            ],
        ]);
    }

    /**
     * Liste des contrats pour l'admin
     */
    public function contractsList(Request $request)
    {
        $statut = $request->query('statut', 'all');

        $query = \App\Models\Contrat::with(['reservation.clientUser', 'reservation.artisanUser', 'paiement'])->latest();

        if ($statut === 'expire') {
            // Un contrat est expire si il est au stade 'accepted' (en attente depot) et que la date est passee
            $query->where('statut', 'accepted')
                  ->where('date_expiration_depot', '<', now());
        } elseif ($statut !== 'all') {
            $query->where('statut', $statut);
        }

        $contrats = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $contrats
        ]);
    }

    /**
     * Statistiques detaillees par artisan pour la gestion
     */
    public function artisansStatsList(Request $request)
    {
        $artisans = Artisan::with(['user'])
            ->withCount([
                'reservationsAsArtisan as contrats_actifs' => function ($q) {
                    $q->whereHas('contrats', function($sq) {
                        $sq->whereIn('statut', ['active', 'pending_validation']);
                    });
                },
                'reservationsAsArtisan as contrats_finis' => function ($q) {
                    $q->whereHas('contrats', function($sq) {
                        $sq->where('statut', 'termine');
                    });
                },
                'reservationsAsArtisan as litiges' => function ($q) {
                    $q->whereHas('ticketGarantie');
                }
            ])
            ->latest()
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $artisans
        ]);
    }
}
