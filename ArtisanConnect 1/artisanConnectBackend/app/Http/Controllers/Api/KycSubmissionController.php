<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KycDocument;
use App\Models\User;
use App\Notifications\GeneralNotification;
use App\Services\NanonetsOcrService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class KycSubmissionController extends Controller
{
    public function __construct(private NanonetsOcrService $nanonetsOcrService)
    {
    }

    public function status(Request $request)
    {
        $user = $request->user()->load('artisan');
        $artisan = $user->artisan;

        if (!$artisan) {
            return response()->json([
                'success' => false,
                'message' => 'Utilisateur non artisan.',
            ], 403);
        }

        $kycStatus = $artisan->kyc_status ?? 'unverified';

        $identityStatus = 'unverified';
        $diplomaStatus = 'unverified';
        $workStatus = 'unverified';

        $identityComment = null;
        $diplomaComment = null;
        $workComment = null;

        $docs = $artisan->kycDocuments;

        if ($docs) {
            $identityDocs = $docs->whereIn('type_document', ['CNI', 'CNI_RECTO', 'CIP', 'CIP_RECTO', 'PASSEPORT'])->sortByDesc('id')->first();
            $diplomaDocs = $docs->where('type_document', 'DIPLOME')->sortByDesc('id')->first();
            $workDocs = $docs->where('type_document', 'PORTFOLIO')->sortByDesc('id')->first();

            $statusMapper = function ($doc) {
                if (!$doc) return 'unverified';
                return match($doc->statut) {
                    'valide' => 'verified',
                    'rejete' => 'rejected',
                    'complement_requis' => 'complement_requis',
                    default => 'pending'
                };
            };

            $identityStatus = $statusMapper($identityDocs);
            $diplomaStatus = $statusMapper($diplomaDocs);
            $workStatus = $statusMapper($workDocs);

            $identityComment = $identityDocs?->commentaire_admin;
            $diplomaComment = $diplomaDocs?->commentaire_admin;
            $workComment = $workDocs?->commentaire_admin;
        }

        $documentsList = $docs ? $docs->map(function ($doc) {
            return [
                'id' => $doc->id,
                'type_document' => $doc->type_document,
                'statut' => $doc->statut,
                'commentaire_admin' => $doc->commentaire_admin,
                'created_at' => $doc->created_at->toIso8601String(),
            ];
        }) : [];

        return response()->json([
            'success' => true,
            'kyc' => [
                'identity_status' => $identityStatus,
                'identity_comment' => $identityComment,
                'diploma_status' => $diplomaStatus,
                'diploma_comment' => $diplomaComment,
                'work_status' => $workStatus,
                'work_comment' => $workComment,
                'global_status' => $kycStatus,
                'documents' => $documentsList,
            ],
        ]);
    }

    public function submitIdentity(Request $request)
    {
        $request->validate([
            'identity_document' => 'required_without_all:identity_front,identity_back|file|mimes:jpg,jpeg,png,pdf|max:8192',
            'identity_front' => 'required_without:identity_document|file|mimes:jpg,jpeg,png|max:8192',
            'identity_back' => 'required_without:identity_document|file|mimes:jpg,jpeg,png|max:8192',
            'selfie' => 'required|image|mimes:jpg,jpeg,png|max:5120',
            'identity_type' => 'nullable|string|in:CNI,CIP,PASSEPORT',
        ], [
            'identity_document.required_without_all' => 'Le selfie ou le recto/verso de la pièce d\'identité est obligatoire.',
            'identity_front.required_without' => 'Le recto de la pièce d\'identité est obligatoire si aucun document global n\'est fourni.',
            'identity_back.required_without' => 'Le verso de la pièce d\'identité est obligatoire si aucun document global n\'est fourni.',
            'selfie.required' => 'Le selfie est obligatoire.',
            'selfie.image' => 'Le selfie doit être une image.',
            'selfie.mimes' => 'Le selfie doit être au format JPG ou PNG.',
            'selfie.max' => 'Le selfie ne doit pas dépasser 5 Mo.',
            'identity_document.file' => 'Le document d\'identité doit être un fichier.',
            'identity_document.mimes' => 'Le document d\'identité doit être au format JPG, JPEG, PNG ou PDF.',
            'identity_document.max' => 'Le document d\'identité ne doit pas dépasser 8 Mo.',
            'identity_front.file' => 'Le recto de la pièce d\'identité doit être un fichier.',
            'identity_front.mimes' => 'Le recto doit être au format JPG ou PNG.',
            'identity_front.max' => 'Le recto ne doit pas dépasser 8 Mo.',
            'identity_back.file' => 'Le verso de la pièce d\'identité doit être un fichier.',
            'identity_back.mimes' => 'Le verso doit être au format JPG ou PNG.',
            'identity_back.max' => 'Le verso ne doit pas dépasser 8 Mo.',
            'identity_type.in' => 'Le type de pièce d\'identité doit être CNI, CIP ou PASSEPORT.',
        ]);

        $user = $request->user()->load('artisan');
        if (!$user->artisan) {
            return response()->json([
                'success' => false,
                'message' => 'Cette action est reservee aux artisans.',
            ], 403);
        }

        $identityType = $request->input('identity_type', 'CNI');
        $folder = 'kyc/artisan_' . $user->artisan->id;

        $identityFrontPath = null;
        $identityBackPath = null;

        if ($request->hasFile('identity_document')) {
            $identityFrontPath = $request->file('identity_document')->store($folder, 'local');
        } else {
            $identityFrontPath = $request->file('identity_front')->store($folder, 'local');
            $identityBackPath = $request->file('identity_back')->store($folder, 'local');
        }

        $selfiePath = $request->file('selfie')->store($folder, 'local');

        $identityDoc = KycDocument::create([
            'artisan_id' => $user->artisan->id,
            'type_document' => $identityBackPath ? ($identityType . '_RECTO') : $identityType,
            'chemin_fichier' => $identityFrontPath,
            'statut' => 'en_cours',
            'commentaire_admin' => 'Document recu, analyse OCR en attente.',
        ]);

        $identityBackDoc = null;
        if ($identityBackPath) {
            $identityBackDoc = KycDocument::create([
                'artisan_id' => $user->artisan->id,
                'type_document' => $identityType . '_VERSO',
                'chemin_fichier' => $identityBackPath,
                'statut' => 'en_attente',
                'commentaire_admin' => 'Verso recu, verification en attente.',
            ]);
        }

        $selfieDoc = KycDocument::create([
            'artisan_id' => $user->artisan->id,
            'type_document' => 'SELFIE',
            'chemin_fichier' => $selfiePath,
            'statut' => 'en_attente',
            'commentaire_admin' => 'Selfie recu, verification en attente.',
        ]);

        $user->artisan->update(['kyc_status' => 'pending_verification']);

        $user->notify(new GeneralNotification(
            'Documents KYC recus',
            'Votre piece d\'identite et votre selfie ont ete recus. Verification en cours.',
            $user->id,
            '/dashboard-artisan.html'
        ));

        $admins = User::whereHas('admin')->get();
        foreach ($admins as $admin) {
            $admin->notify(new GeneralNotification(
                'Nouveau dossier KYC',
                "Nouvelle soumission KYC de {$user->name} a verifier.",
                $admin->id,
                '/admin-kyc.html'
            ));
            \Illuminate\Support\Facades\Mail::to($admin->email)->send(new \App\Mail\KycAdminMail($user, 'CNI & Selfie'));
        }

        // Dispatch OCR immediately for identity document. Selfie is kept for face match/manual review later.
        $ocrDispatch = $this->nanonetsOcrService->submitIdentityDocument($identityDoc);
        if ($ocrDispatch['success'] ?? false) {
            $identityDoc->external_file_id = $ocrDispatch['external_file_id'] ?? null;
            $identityDoc->external_job_id  = $ocrDispatch['external_job_id'] ?? null;
            // Save OCR data immediately if Nanonets returned it synchronously (LabelFile often does)
            if (!empty($ocrDispatch['ocr_data'])) {
                $identityDoc->donnees_ocr = $ocrDispatch['ocr_data'];
            }
            $identityDoc->commentaire_admin = !empty($ocrDispatch['ocr_data'])
                ? 'Document analyse par OCR avec succes.'
                : 'Document envoye a Nanonets, en attente du webhook OCR.';
            $identityDoc->save();
        } else {
            $identityDoc->statut          = 'en_attente';
            $identityDoc->commentaire_admin = ($ocrDispatch['message'] ?? 'Soumission OCR differree.') . ' Reprise manuelle possible.';
            $identityDoc->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Soumission KYC envoyee avec succes.',
            'documents' => [
                'identity' => $identityDoc,
                'identity_back' => $identityBackDoc,
                'selfie' => $selfieDoc,
            ],
            'ocr_dispatch' => $ocrDispatch,
        ]);
    }

    public function submitDiploma(Request $request)
    {
        $request->validate([
            'diploma' => 'required|file|mimes:jpg,jpeg,png,pdf|max:8192',
        ], [
            'diploma.required' => 'Le fichier du diplôme est obligatoire.',
            'diploma.file'     => 'Le diplôme doit être un fichier.',
            'diploma.mimes'    => 'Le diplôme doit être un fichier au format : JPG, JPEG, PNG ou PDF.',
            'diploma.max'      => 'Le diplôme ne doit pas dépasser 8 Mo.',
        ]);

        $user = $request->user()->load('artisan');
        if (!$user->artisan) {
            return response()->json(['success' => false, 'message' => 'Cette action est reservee aux artisans.'], 403);
        }

        $folder = 'kyc/artisan_' . $user->artisan->id;
        $path = $request->file('diploma')->store($folder, 'local');

        $doc = KycDocument::create([
            'artisan_id' => $user->artisan->id,
            'type_document' => 'DIPLOME',
            'chemin_fichier' => $path,
            'statut' => 'en_cours',
            'commentaire_admin' => 'Diplôme recu, analyse OCR en attente.',
        ]);

        $user->artisan->update(['kyc_status' => 'pending_verification']);

        // Dispatch OCR
        $ocrDispatch = $this->nanonetsOcrService->submitGenericDocument($doc);
        if ($ocrDispatch['success'] ?? false) {
            $doc->external_file_id = $ocrDispatch['external_file_id'] ?? null;
            $doc->external_job_id  = $ocrDispatch['external_job_id'] ?? null;
            // Save OCR data immediately if available (sync response)
            if (!empty($ocrDispatch['ocr_data'])) {
                $doc->donnees_ocr = $ocrDispatch['ocr_data'];
                $doc->commentaire_admin = 'Diplôme analysé par OCR avec succès.';
            } elseif (isset($ocrDispatch['payload'])) {
                $doc->donnees_ocr = $ocrDispatch['payload'];
                $doc->commentaire_admin = 'Diplôme envoyé a Nanonets.';
            } else {
                $doc->commentaire_admin = 'Diplôme envoyé a Nanonets, en attente du webhook OCR.';
            }
            $doc->save();
        } else {
            $doc->statut          = 'en_attente';
            $doc->commentaire_admin = ($ocrDispatch['message'] ?? 'Soumission OCR differree.') . ' Reprise manuelle possible.';
            $doc->save();
        }

        // Notification à l'artisan lui-même
        $user->notify(new GeneralNotification(
            'Diplôme reçu',
            'Votre diplôme a bien été reçu et est en cours d\'analyse. Vous serez notifié dès qu\'il sera vérifié.',
            $user->id,
            '/dashboard-artisan.html'
        ));

        $admins = User::whereHas('admin')->get();
        foreach ($admins as $admin) {
            $admin->notify(new GeneralNotification(
                'Nouveau Diplôme KYC',
                "Nouvelle soumission de diplôme par {$user->name} à vérifier.",
                $admin->id,
                '/admin-kyc.html'
            ));
            \Illuminate\Support\Facades\Mail::to($admin->email)->send(new \App\Mail\KycAdminMail($user, 'Diplôme / CQM'));
        }

        return response()->json([
            'success' => true,
            'message' => 'Diplôme soumis avec succes.',
            'document' => $doc,
        ]);
    }

    /**
     * Sert un fichier KYC directement (authentifié + autorisé)
     */
    public function serveFile($docId)
    {
        $user = request()->user();
        $doc = KycDocument::with('artisan')->findOrFail($docId);

        // Vérifier que l'utilisateur a le droit de voir ce fichier
        $isOwner = $user->artisan && $user->artisan->id === $doc->artisan_id;
        $isAdmin = $user->isAdmin();

        if (!$isOwner && !$isAdmin) {
            abort(403, 'Non autorisé.');
        }

        if (!Storage::disk('local')->exists($doc->chemin_fichier)) {
            abort(404, 'Fichier introuvable.');
        }

        // Retourner le fichier directement
        return Storage::disk('local')->response($doc->chemin_fichier);
    }

    /**
     * Retourne un aperçu en base64 d'un fichier KYC (pour l'admin)
     */
    public function getFilePreview($docId)
    {
        $user = request()->user();
        $doc = KycDocument::with('artisan')->findOrFail($docId);

        // Seuls l'artisan propriétaire ou un admin peuvent prévisualiser
        $isOwner = $user->artisan && $user->artisan->id === $doc->artisan_id;
        $isAdmin = $user->isAdmin();
        if (!$isOwner && !$isAdmin) {
            return response()->json(['success' => false, 'message' => 'Non autorisé.'], 403);
        }

        if (!Storage::disk('local')->exists($doc->chemin_fichier)) {
            return response()->json(['success' => false, 'message' => 'Fichier introuvable.'], 404);
        }

        $mimeType = Storage::disk('local')->mimeType($doc->chemin_fichier);
        
        // Fallback or correction for binary streams that are actually images/PDFs
        if ($mimeType === 'application/octet-stream' || empty($mimeType)) {
            $path = Storage::disk('local')->path($doc->chemin_fichier);
            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                $mimeType = 'image/' . ($extension === 'jpg' ? 'jpeg' : $extension);
            } elseif ($extension === 'pdf') {
                $mimeType = 'application/pdf';
            } else {
                $size = @getimagesize($path);
                if ($size && isset($size['mime'])) {
                    $mimeType = $size['mime'];
                }
            }
        }

        $contents = Storage::disk('local')->get($doc->chemin_fichier);
        $base64 = base64_encode($contents);

        return response()->json([
            'success' => true,
            'mime_type' => $mimeType,
            'base64' => $base64,
        ]);
    }

    public function submitPortfolio(Request $request)
    {
        $request->validate([
            'photos' => 'required|array|min:2|max:5',
            'photos.*' => 'image|mimes:jpg,jpeg,png|max:5120',
        ], [
            'photos.required' => 'Le portfolio de réalisations est obligatoire.',
            'photos.array'    => 'Le format du portfolio est invalide.',
            'photos.min'      => 'Vous devez ajouter au moins :min photos de réalisations.',
            'photos.max'      => 'Vous ne pouvez pas ajouter plus de :max photos.',
            'photos.*.image'  => 'Chaque fichier du portfolio doit être une image.',
            'photos.*.mimes'  => 'Chaque image du portfolio doit être au format : JPG, JPEG ou PNG.',
            'photos.*.max'    => 'Chaque image ne doit pas dépasser 5 Mo.',
        ]);

        $user = $request->user()->load('artisan');
        if (!$user->artisan) {
            return response()->json(['success' => false, 'message' => 'Cette action est reservee aux artisans.'], 403);
        }

        $folder = 'kyc/artisan_' . $user->artisan->id;
        $docs = [];

        foreach ($request->file('photos') as $photo) {
            $path = $photo->store($folder, 'local');
            $docs[] = KycDocument::create([
                'artisan_id' => $user->artisan->id,
                'type_document' => 'PORTFOLIO',
                'chemin_fichier' => $path,
                'statut' => 'en_attente', // Validation manuelle uniquement pour le portfolio
                'commentaire_admin' => 'Photo de realisation reçue, validation visuelle requise.',
            ]);
        }

        $user->artisan->update(['kyc_status' => 'under_review']); // Étape 6 : En attente d\'approbation

        $user->notify(new GeneralNotification(
            'Portfolio reçu',
            'Vos photos de réalisations ont bien été reçues et sont en attente d\'approbation (Délai estimé : 24-48h).',
            $user->id,
            '/dashboard-artisan.html'
        ));

        $admins = User::whereHas('admin')->get();
        foreach ($admins as $admin) {
            $admin->notify(new GeneralNotification(
                'Nouveau Portfolio KYC',
                "Nouvelle soumission de portfolio par {$user->name} à vérifier.",
                $admin->id,
                '/admin-kyc.html'
            ));
            \Illuminate\Support\Facades\Mail::to($admin->email)->send(new \App\Mail\KycAdminMail($user, 'Portfolio / Réalisations'));
        }

        return response()->json([
            'success' => true,
            'message' => 'Portfolio soumis avec succes.',
            'documents' => $docs,
        ]);
    }
}
