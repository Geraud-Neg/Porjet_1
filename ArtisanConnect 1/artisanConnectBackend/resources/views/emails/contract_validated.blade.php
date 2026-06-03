<x-mail::message>
# Félicitations ! Votre contrat est validé.

@if($role === 'client')
Bonjour {{ $contrat->clientUser->name }},

Vous avez accepté le devis de **{{ $contrat->artisanUser->name }}**. 
Le devis fait désormais office de contrat formel. Vous trouverez le document PDF récapitulatif en pièce jointe.

La prochaine étape consiste à sécuriser les fonds via la plateforme. L'artisan ne recevra l'argent que lorsque vous aurez validé la fin des travaux.

<x-mail::button :url="env('FRONTEND_URL', 'http://localhost:5173') . '/dashboard/paiement/' . $contrat->id">
Payer et bloquer les fonds
</x-mail::button>

@else
Bonjour {{ $contrat->artisanUser->name }},

Bonne nouvelle ! **{{ $contrat->clientUser->name }}** a accepté votre proposition de contrat.
Vous trouverez le document PDF valant engagement en pièce jointe.

**Attention :** Ne commencez les travaux que lorsque vous recevrez la notification confirmant que le client a bien bloqué l'argent sur la plateforme (Statut Escrow).

<x-mail::button :url="env('FRONTEND_URL', 'http://localhost:5173') . '/dashboard/contrats'">
Voir mon contrat
</x-mail::button>
@endif

Merci d'utiliser ArtisanConnect,<br>
L'équipe {{ config('app.name') }}
</x-mail::message>
