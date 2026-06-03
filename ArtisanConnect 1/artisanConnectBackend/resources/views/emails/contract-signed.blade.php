<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: sans-serif; color: #444; }
        .container { padding: 20px; border: 1px solid #eee; border-radius: 10px; max-width: 600px; margin: 0 auto; }
        .btn { background: #2563eb; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; }
        .footer { margin-top: 30px; font-size: 12px; color: #888; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Félicitations !</h2>
        <p>Le contrat pour la mission <strong>{{ $contrat->scope_travaux }}</strong> a été validé électroniquement par les deux parties.</p>
        
        <p>Vous trouverez ci-joint la version PDF officielle de votre contrat de prestation.</p>

        <p><strong>Prochaine étape :</strong> Le client doit maintenant régler le paiement total de la somme convenue pour bloquer la réservation et permettre le démarrage des travaux.</p>

        <p>Merci de votre confiance en ArtisanConnect !</p>

        <div class="footer">
            Ceci est un message automatique, merci de ne pas y répondre.<br>
            © {{ date('Y') }} ArtisanConnect Bénin.
        </div>
    </div>
</body>
</html>
