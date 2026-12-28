{{-- Logo + nom de la marque (la propriété brandLogo de Filament remplace le nom par le logo : on garde les deux). --}}
<span class="rdm-brand">
    <img src="{{ asset('img/logo.png') }}" alt="" class="rdm-brand-logo">
    <span class="rdm-brand-text">
        <span class="rdm-brand-name">Le Roi du Manioc</span>
        <span class="rdm-brand-tag">{{ $tag ?? 'Administration' }}</span>
    </span>
</span>
