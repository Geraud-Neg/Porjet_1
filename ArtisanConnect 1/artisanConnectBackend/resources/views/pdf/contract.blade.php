<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>CONTRAT DE PRESTATION - ArtisanConnect</title>
    <style>
        body { font-family: 'Helvetica', sans-serif; color: #333; line-height: 1.5; }
        .header { text-align: center; border-bottom: 2px solid #2563eb; padding-bottom: 20px; margin-bottom: 30px; }
        .logo { color: #2563eb; font-size: 24px; font-weight: bold; }
        .contract-title { font-size: 20px; text-transform: uppercase; margin: 20px 0; color: #1e40af; }
        .section { margin-bottom: 20px; }
        .section-title { font-weight: bold; border-bottom: 1px solid #eee; margin-bottom: 10px; color: #2563eb; }
        .grid { width: 100%; border-collapse: collapse; }
        .grid td { vertical-align: top; width: 50%; padding: 10px; border: 1px solid #f3f4f6; }
        .label { font-size: 12px; color: #6b7280; display: block; }
        .value { font-weight: bold; font-size: 14px; }
        .details-box { background: #f9fafb; padding: 15px; border-radius: 8px; border: 1px solid #e5e7eb; }
        .footer { margin-top: 50px; font-size: 10px; color: #9ca3af; text-align: center; }
        .signature-area { margin-top: 40px; }
        .signature-box { border: 1px dashed #d1d5db; padding: 20px; height: 100px; text-align: center; color: #9ca3af; }
        .amount { font-size: 18px; color: #059669; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">ArtisanConnect</div>
        <div class="contract-title">Contrat de Prestation de Service</div>
        <p>N° Contrat : #{{ str_pad($contrat->id, 6, '0', STR_PAD_LEFT) }} | Date : {{ date('d/m/Y') }}</p>
    </div>

    <div class="section">
        <div class="section-title">1. LES PARTIES</div>
        <table class="grid">
            <tr>
                <td>
                    <span class="label">L'ARTISAN (Le Prestataire)</span>
                    <span class="value">{{ $artisan->name }}</span><br>
                    <span class="label">Métier :</span>
                    <span class="value">{{ $artisanProfile->metier ?? 'Artisan Qualifié' }}</span>
                </td>
                <td>
                    <span class="label">LE CLIENT (Le Donneur d'ordre)</span>
                    <span class="value">{{ $client->name }}</span><br>
                    <span class="label">Email :</span>
                    <span class="value">{{ $client->email }}</span>
                </td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">2. OBJET DE LA MISSION</div>
        <div class="details-box">
            <strong>Description des travaux :</strong><br>
            {{ $contrat->scope_travaux }}
        </div>
    </div>

    <div class="section">
        <div class="section-title">3. MODALITÉS D'EXÉCUTION</div>
        <table class="grid">
            <tr>
                <td>
                    <span class="label">DÉLAI D'EXÉCUTION</span>
                    <span class="value">{{ $contrat->delai_jours }} jours</span>
                </td>
                <td>
                    <span class="label">DATE DE CONCLUSION</span>
                    <span class="value">{{ $contrat->date_conclusion ? $contrat->date_conclusion->format('d/m/Y') : date('d/m/Y') }}</span>
                </td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">4. CONDITIONS FINANCIÈRES</div>
        <div class="details-box" style="text-align: right;">
            <span class="label">MONTANT TOTAL DES TRAVAUX (TTC)</span>
            <span class="amount">{{ number_format($contrat->montant, 0, ',', ' ') }} FCFA</span>
            <p style="font-size: 11px; margin-top: 8px; text-align: left;">Le client règle le <strong>montant total</strong> ci-dessus en une fois sur la plateforme (séquestre / escrow) avant le démarrage des travaux. Les fonds restent bloqués jusqu'à la fin de la prestation et la validation du client. Si les deux parties en conviennent explicitement lors des échanges sur ArtisanConnect, un <strong>premier déblocage partiel</strong> peut être acté avant le versement du solde.</p>
        </div>
    </div>

    <div class="section signature-area">
        <div class="section-title">5. SIGNATURES & ACCORD</div>
        <table class="grid">
            <tr>
                <td>
                    <span class="label">SIGNATURE ARTISAN</span>
                    <div class="signature-box" style="color: #333; font-style: italic; border: none; padding-top: 40px;">
                        Signé électroniquement le {{ $contrat->created_at->format('d/m/Y') }}
                    </div>
                </td>
                <td>
                    <span class="label">SIGNATURE CLIENT (BON POUR ACCORD)</span>
                    <div class="signature-box" style="color: #2563eb; font-weight: bold; padding-top: 40px;">
                        ACCEPTÉ VIA ARTISANCONNECT<br>
                        Le {{ date('d/m/Y à H:i') }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="footer">
        ArtisanConnect - Plateforme de mise en relation sécurisée | Bénin<br>
        Ce document est généré automatiquement et vaut contrat sous seing privé dès acceptation électronique.
    </div>
</body>
</html>
