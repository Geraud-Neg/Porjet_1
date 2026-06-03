<x-mail::message>
# Bonjour {{ $name }},

Bienvenue sur **ArtisanConnect** ! Pour finaliser votre inscription et sécuriser votre compte, veuillez utiliser le code de vérification ci-dessous :

<x-mail::panel>
<h1 style="text-align: center; letter-spacing: 5px; color: #4F46E5;">{{ $otp }}</h1>
</x-mail::panel>

Ce code est valable pendant **10 minutes**. Ne le partagez jamais avec personne.

Si vous n'êtes pas à l'origine de cette demande, vous pouvez ignorer cet email en toute sécurité.

Cordialement,<br>
L'équipe {{ config('app.name') }}
</x-mail::message>
