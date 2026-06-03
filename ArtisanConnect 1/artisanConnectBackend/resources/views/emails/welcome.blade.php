<x-mail::message>
# Bienvenue sur ArtisanConnect, {{ $name }} !

Merci de nous avoir rejoints. Votre compte a été créé avec succès.

<x-mail::button :url="config('app.url')">
Accéder à mon espace
</x-mail::button>

Si vous avez des questions, n'hésitez pas à nous contacter.

Cordialement,<br>
L'équipe {{ config('app.name') }}
</x-mail::message>
