<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>REÇU DE PAIEMENT SÉCURISÉ - ArtisanConnect</title>
    <style>
        body { font-family: 'Helvetica', sans-serif; color: #333; line-height: 1.5; padding: 20px; }
        .header { text-align: center; border-bottom: 2px solid #4F46E5; padding-bottom: 20px; margin-bottom: 30px; }
        .logo { color: #4F46E5; font-size: 28px; font-weight: bold; }
        .doc-title { font-size: 20px; text-transform: uppercase; margin: 10px 0; color: #3730A3; letter-spacing: 1px; }
        .status-badge { display: inline-block; padding: 5px 15px; background: #FEF3C7; color: #92400E; border-radius: 20px; font-size: 12px; font-weight: bold; margin-bottom: 10px; }
        .section { margin-bottom: 25px; }
        .grid { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .grid td { vertical-align: top; padding: 12px; border: 1px solid #F3F4F6; }
        .label { font-size: 11px; color: #6B7280; text-transform: uppercase; display: block; margin-bottom: 4px; }
        .value { font-weight: bold; font-size: 14px; color: #111827; }
        .amount-box { background: #EEF2FF; padding: 20px; border-radius: 12px; border: 1px solid #E0E7FF; text-align: right; margin-top: 30px; }
        .amount-label { font-size: 14px; color: #4F46E5; font-weight: bold; }
        .amount-value { font-size: 24px; color: #3730A3; font-weight: bold; display: block; margin-top: 5px; }
        .escrow-mention { font-size: 12px; color: #F59E0B; font-weight: bold; margin-top: 10px; font-style: italic; }
        .footer { margin-top: 60px; font-size: 10px; color: #9CA3AF; text-align: center; border-top: 1px solid #F3F4F6; pt: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">ArtisanConnect</div>
        <div class="doc-title">Reçu de Paiement Sécurisé</div>
        <div class="status-badge">FONDS EN SÉQUESTRE (ESCROW)</div>
        <p style="font-size: 13px; color: #6B7280;">Référence : #REC-{{ time() }} | Date : {{ date('d/m/Y') }}</p>
    </div>

    <div class="section">
        <table class="grid">
            <tr>
                <td style="width: 50%;">
                    <span class="label">Payé par (Client)</span>
                    <span class="value">{{ $client->name }}</span><br>
                    <span class="label">ID Client :</span>
                    <span class="value">USR-{{ str_pad($client->id, 5, '0', STR_PAD_LEFT) }}</span>
                </td>
                <td style="width: 50%;">
                    <span class="label">Destinataire (Artisan)</span>
                    <span class="value">{{ $artisan->name }}</span><br>
                    <span class="label">Prestation :</span>
                    <span class="value">{{ $contrat->reservation->category ?? 'Service Artisanal' }}</span>
                </td>
            </tr>
        </table>
    </div>

    <div class="section">
        <span class="label">Détail du Contrat</span>
        <div style="background: #F9FAF7; padding: 15px; border-radius: 8px; border-left: 4px solid #F59E0B;">
            <p style="margin: 0; font-size: 13px;"><strong>Contrat #{{ str_pad($contrat->id, 6, '0', STR_PAD_LEFT) }}</strong></p>
            <p style="margin: 5px 0 0 0; color: #4B5563; font-size: 13px;">{{ $contrat->scope_travaux }}</p>
        </div>
    </div>

    <div class="amount-box">
        <span class="amount-label">MONTANT TOTAL SÉCURISÉ</span>
        <span class="amount-value">{{ number_format($contrat->montant, 0, ',', ' ') }} FCFA</span>
        <div class="escrow-mention">
            <i class="fa-solid fa-shield-halved"></i> 
            Les fonds sont conservés en toute sécurité par ArtisanConnect et ne seront libérés qu'après votre validation finale des travaux.
        </div>
    </div>

    <div class="footer">
        ArtisanConnect - Votre artisan de confiance en un clic<br>
        Bénin | Contact : geraudnonvide@gmail.com<br>
        Ce reçu confirme que le client a versé les fonds sur le compte de séquestre de la plateforme.
    </div>
</body>
</html>
