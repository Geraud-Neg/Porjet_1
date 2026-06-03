<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Code de validation - ArtisanConnect</title>
</head>
<body style="margin:0; padding:0; background:#f3f4f6; font-family:Arial, sans-serif; color:#111827;">
    <div style="max-width:620px; margin:0 auto; padding:28px 16px;">
        <div style="background:#ffffff; border:1px solid #e5e7eb; border-radius:18px; overflow:hidden;">
            <div style="background:#2563eb; padding:24px; color:#ffffff; text-align:center;">
                <div style="font-size:13px; letter-spacing:2px; text-transform:uppercase; opacity:.9;">ArtisanConnect</div>
                <h1 style="margin:10px 0 0; font-size:24px;">Travaux termines</h1>
            </div>

            <div style="padding:28px;">
                <p style="font-size:16px; line-height:1.6;">Bonjour <strong>{{ $clientName }}</strong>,</p>

                <p style="font-size:15px; line-height:1.7;">
                    L'artisan <strong>{{ $artisanName }}</strong> a marque la mission
                    <em>{{ $service }}</em> comme terminee.
                </p>

                <p style="font-size:15px; line-height:1.7;">
                    Vous disposez d'une période de révision de <strong>7 jours</strong> pour inspecter les travaux, demander des révisions si nécessaire, ou valider la fin de chantier. Passé ce délai, les fonds seront automatiquement libérés à l'artisan.
                </p>

                <p style="font-size:15px; line-height:1.7;">
                    Pour valider dès maintenant et libérer les fonds sécurisés en escrow, saisissez le code PIN ci-dessous dans votre tableau de bord.
                </p>

                <div style="margin:26px 0; padding:22px; background:#eff6ff; border:1px solid #bfdbfe; border-radius:14px; text-align:center;">
                    <div style="font-size:12px; color:#64748b; text-transform:uppercase; letter-spacing:1.5px; margin-bottom:8px;">Code PIN de validation</div>
                    <div style="font-size:36px; line-height:1; font-weight:800; color:#2563eb; letter-spacing:10px;">{{ $code }}</div>
                </div>

                <div style="padding:16px; background:#fffbeb; border:1px solid #fde68a; border-radius:12px; color:#92400e; font-size:14px; line-height:1.6;">
                    <strong>Important :</strong> inspectez soigneusement les travaux avant de valider.
                    La validation confirme que vous acceptez la liberation des fonds.
                </div>

                <p style="margin-top:26px; font-size:15px; line-height:1.6;">
                    Merci d'utiliser ArtisanConnect,<br>
                    <strong>L'equipe ArtisanConnect</strong>
                </p>
            </div>
        </div>
    </div>
</body>
</html>
