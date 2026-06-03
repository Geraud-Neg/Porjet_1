<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rappel de validation</title>
</head>
<body style="margin:0; padding:0; background:#f4f7fb; font-family:Arial, sans-serif; color:#1f2937;">
    <div style="max-width:620px; margin:0 auto; padding:32px 16px;">
        <div style="background:#ffffff; border-radius:18px; overflow:hidden; box-shadow:0 12px 30px rgba(15,23,42,0.08);">
            <div style="background:#4f46e5; padding:24px 28px; color:#ffffff;">
                <h1 style="margin:0; font-size:22px;">Rappel de validation</h1>
                <p style="margin:8px 0 0; opacity:.9;">Contrat #{{ $contrat->id }}</p>
            </div>

            <div style="padding:28px;">
                <p style="font-size:16px; margin-top:0;">Bonjour <strong>{{ $clientName }}</strong>,</p>

                <p style="line-height:1.6;">
                    L'artisan <strong>{{ $artisanName }}</strong> a déclaré la mission suivante comme terminée :
                </p>

                <div style="background:#f8fafc; border:1px solid #e5e7eb; border-radius:14px; padding:16px; margin:18px 0;">
                    <p style="margin:0; color:#64748b; font-size:13px; text-transform:uppercase; letter-spacing:.05em;">Mission</p>
                    <p style="margin:6px 0 0; font-weight:700;">{{ $service ?: 'Prestation ArtisanConnect' }}</p>
                </div>

                <p style="line-height:1.6;">
                    Veuillez inspecter les travaux et valider la libération du paiement depuis votre tableau de bord.
                </p>

                <p style="line-height:1.6; background:#fff7ed; border:1px solid #fed7aa; border-radius:14px; padding:14px;">
                    <strong>Important :</strong> sans validation ou signalement de litige de votre part,
                    les fonds seront automatiquement libérés à l'artisan après la période de révision de 7 jours.
                </p>

                <div style="text-align:center; margin:28px 0;">
                    <a href="{{ url('/dashboard-client.html') }}" style="display:inline-block; background:#4f46e5; color:#ffffff; text-decoration:none; padding:14px 22px; border-radius:12px; font-weight:700;">
                        Ouvrir mon tableau de bord
                    </a>
                </div>

                <p style="font-size:13px; color:#64748b; line-height:1.6;">
                    Si vous avez déjà validé ou signalé un problème, vous pouvez ignorer cet email.
                </p>
            </div>
        </div>
    </div>
</body>
</html>
