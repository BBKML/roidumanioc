@php
    $formation = $enrollment->formation;
    $user = $enrollment->user;
@endphp
<x-mail::message>
# Votre formation vous attend 🎉

Bonjour {{ $user->name }},

Vous avez maintenant accès à la formation **{{ $formation->title }}**.

@if ($enrollment->access_type === \App\Enums\EnrollmentAccess::Partiel)
Votre accès comprend une partie du programme : les modules concernés sont ouverts dans votre espace.
@endif
@if ($enrollment->expires_at)
Votre accès est valable jusqu'au **{{ $enrollment->expires_at->translatedFormat('d F Y') }}**.
@endif

@if ($password)
**Identifiant de connexion :** {{ $user->email ?: $user->phone }}<br>
**Mot de passe temporaire :** {{ $password }}

Changez-le dès votre première connexion, depuis « Mon compte ».
@else
Connectez-vous avec **{{ $user->email ?: $user->phone }}** et votre mot de passe habituel
([mot de passe oublié ?]({{ \Filament\Facades\Filament::getPanel('espace')->getRequestPasswordResetUrl() }})).
@endif

<x-mail::button :url="\App\Filament\Espace\Pages\CoursePlayer::getUrl(['formation' => $formation])">
Commencer ma formation
</x-mail::button>

Bonne formation,<br>
L'équipe du Roi du Manioc
</x-mail::message>
