<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Helvetica Neue', Arial, sans-serif; background-color: #f8fafc; padding: 20px; }
        .container { background-color: #ffffff; padding: 30px; border-radius: 12px; max-width: 600px; margin: 0 auto; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
        .btn { display: inline-block; padding: 10px 20px; background-color: #1e293b; color: #fff; text-decoration: none; border-radius: 6px; font-weight: bold; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>ArtisanAdmin - Nouveau Dossier KYC</h2>
        
        <p>Bonjour Administrateur,</p>
        <p>Un nouveau document KYC a été soumis par l'artisan <strong>{{ $artisan->name }}</strong> ({{ $artisan->email }}).</p>
        
        <p><strong>Type de document :</strong> {{ $documentType }}</p>

        <p>Veuillez vous connecter à l'interface d'administration pour examiner ce document.</p>

        <div style="text-align: center;">
            <a href="{{ url('/') }}/admin-kyc.html" class="btn">Accéder au Dashboard</a>
        </div>
    </div>
</body>
</html>
