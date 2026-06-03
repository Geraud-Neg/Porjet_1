<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>FACTURE FINALE - ArtisanConnect</title>
    <style>
        body { font-family: 'Helvetica', sans-serif; color: #333; line-height: 1.5; padding: 20px; }
        .header { text-align: center; border-bottom: 2px solid #F59E0B; padding-bottom: 20px; margin-bottom: 30px; }
        .logo { color: #4F46E5; font-size: 28px; font-weight: bold; }
        .doc-title { font-size: 20px; text-transform: uppercase; margin: 10px 0; color: #111827; letter-spacing: 2px; }
        .status-stamp { 
            position: absolute; top: 150px; right: 50px; 
            border: 4px solid #10B981; color: #10B981; 
            padding: 10px 20px; font-size: 24px; font-weight: bold; 
            transform: rotate(-15deg); border-radius: 8px; opacity: 0.6;
        }
        .section { margin-bottom: 25px; }
        .grid { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .grid td { vertical-align: top; padding: 12px; border: 1px solid #F3F4F6; }
        .label { font-size: 11px; color: #6B7280; text-transform: uppercase; display: block; margin-bottom: 4px; }
        .value { font-weight: bold; font-size: 14px; color: #111827; }
        .table-items { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .table-items th { background: #F9FAFB; text-align: left; padding: 12px; font-size: 12px; color: #4B5563; border-bottom: 2px solid #E5E7EB; }
        .table-items td { padding: 12px; border-bottom: 1px solid #F3F4F6; font-size: 13px; }
        .summary-box { float: right; width: 300px; margin-top: 30px; }
        .summary-row { display: flex; justify-content: space-between; padding: 8px 0; font-size: 14px; }
        .total-row { border-top: 2px solid #111827; margin-top: 10px; padding-top: 10px; font-weight: bold; font-size: 18px; color: #4F46E5; }
        .footer { margin-top: 100px; font-size: 10px; color: #9CA3AF; text-align: center; border-top: 1px solid #F3F4F6; padding-top: 20px; }
    </style>
</head>
<body>
    <div class="status-stamp">PAYÉE</div>

    <div class="header">
        <div class="logo">ArtisanConnect</div>
        <div class="doc-title">Facture de Prestation</div>
        <p style="font-size: 13px; color: #6B7280;">Facture N° : #INV-{{ str_pad($contrat->id, 6, '0', STR_PAD_LEFT) }} | Date : {{ date('d/m/Y') }}</p>
    </div>

    <div class="section">
        <table class="grid">
            <tr>
                <td style="width: 50%;">
                    <span class="label">Client</span>
                    <span class="value">{{ $client->name }}</span><br>
                    <span class="label">Email :</span>
                    <span class="value">{{ $client->email }}</span>
                </td>
                <td style="width: 50%;">
                    <span class="label">Artisan (Prestataire)</span>
                    <span class="value">{{ $artisan->name }}</span><br>
                    <span class="label">ID Artisan :</span>
                    <span class="value">ART-{{ str_pad($artisan->id, 5, '0', STR_PAD_LEFT) }}</span>
                </td>
            </tr>
        </table>
    </div>

    <table class="table-items">
        <thead>
            <tr>
                <th>Description du service</th>
                <th style="text-align: right;">Montant</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <strong>Prestation : {{ $contrat->reservation->category ?? 'Service Artisanal' }}</strong><br>
                    <span style="font-size: 11px; color: #6B7280;">{{ $contrat->scope_travaux }}</span>
                </td>
                <td style="text-align: right; font-weight: bold;">
                    {{ number_format($contrat->montant, 0, ',', ' ') }} FCFA
                </td>
            </tr>
        </tbody>
    </table>

    <div class="summary-box">
        <table style="width: 100%;">
            <tr>
                <td style="padding: 5px 0; color: #6B7280;">Sous-total</td>
                <td style="text-align: right; padding: 5px 0;">{{ number_format($contrat->montant, 0, ',', ' ') }} FCFA</td>
            </tr>
            <tr>
                <td style="padding: 5px 0; color: #6B7280;">TVA (0%)</td>
                <td style="text-align: right; padding: 5px 0;">0 FCFA</td>
            </tr>
            <tr class="total-row">
                <td style="padding: 10px 0;">TOTAL PAYÉ</td>
                <td style="text-align: right; padding: 10px 0;">{{ number_format($contrat->montant, 0, ',', ' ') }} FCFA</td>
            </tr>
        </table>
    </div>

    <div style="clear: both;"></div>

    <div class="section" style="margin-top: 40px;">
        <p style="font-size: 12px; color: #4B5563;">
            <strong>Note :</strong> Cette facture atteste que la prestation a été réalisée conformément au contrat et que les fonds ont été libérés par le client après validation finale.
        </p>
    </div>

    <div class="footer">
        ArtisanConnect - Votre artisan de confiance en un clic<br>
        Bénin | Contact : geraudnonvide@gmail.com<br>
        Document généré électroniquement par la plateforme ArtisanConnect.
    </div>
</body>
</html>
