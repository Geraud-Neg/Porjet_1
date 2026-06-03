<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Helvetica Neue', Arial, sans-serif; background-color: #f8fafc; padding: 20px; }
        .container { background-color: #ffffff; padding: 30px; border-radius: 12px; max-width: 600px; margin: 0 auto; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
        .header { text-align: center; margin-bottom: 30px; }
        .success { color: #16a34a; font-weight: bold; }
        .error { color: #dc2626; font-weight: bold; }
        .btn { display: inline-block; padding: 10px 20px; background-color: #f59e0b; color: #fff; text-decoration: none; border-radius: 6px; font-weight: bold; margin-top: 20px; }
        .footer { text-align: center; margin-top: 40px; color: #64748b; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>ArtisanConnect</h2>
        </div>
        
        <p>Bonjour {{ $user->name }},</p>

        @if($status === 'valide')
            <p>Nous avons d'excellentes nouvelles !</p>
            <p class="success">Votre identité et vos documents ont été vérifiés et confirmés avec succès. ✅</p>
            <p>Votre profil est maintenant valorisé avec le badge correspondant. Vous allez être davantage mis en avant dans les recherches et pourrez recevoir de nouvelles réservations.</p>
        @else
            <p>Suite à la vérification de vos documents KYC, nous avons malheureusement dû rejeter la dernière soumission.</p>
            <p class="error">⚠️ Motif du rejet : {{ $motif ?? 'Document non conforme ou illisible.' }}</p>
            <p>Pour continuer à profiter des avantages de la plateforme et valider votre profil, merci de soumettre à nouveau vos documents en tenant compte de ces remarques.</p>
            <div style="text-align: center;">
                <a href="{{ url('/') }}/dashboard-edit-profile.html" class="btn">Mettre à jour mes documents</a>
            </div>
        @endif

        <p style="margin-top: 30px;">L'équipe ArtisanConnect.</p>

        <div class="footer">
            © {{ date('Y') }} ArtisanConnect. Tous droits réservés.
        </div>
    </div>
</body>
</html>
