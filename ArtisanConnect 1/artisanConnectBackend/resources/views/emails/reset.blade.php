<x-mail::message>
# Bonjour {{ $name }},

Vous recevez cet email car nous avons reçu une demande de réinitialisation de mot de passe pour votre compte.

<x-mail::button :url="env('FRONTEND_URL', 'http://localhost/Porjet_1/ArtisanConnect%201') . '/reset-password.html?token=' . urlencode($token) . '&email=' . urlencode($email)">
Réinitialiser le mot de passe
</x-mail::button>

Ce lien de réinitialisation expirera dans 60 minutes.

Si vous n'avez pas demandé la réinitialisation d'un mot de passe, aucune autre action n'est requise.

Cordialement,<br>
L'équipe {{ config('app.name') }}
</x-mail::message>
