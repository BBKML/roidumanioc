{{-- Aperçu isolé dans une iframe : les styles de la page publique ne fuient pas dans le panneau. --}}
<div x-data="{ width: 'mobile' }" class="grid gap-3">
    <div class="flex justify-center gap-2">
        <x-filament::button size="sm" icon="heroicon-m-device-phone-mobile" x-on:click="width = 'mobile'"
            x-bind:class="width === 'mobile' ? '' : 'opacity-60'" color="gray">Mobile</x-filament::button>
        <x-filament::button size="sm" icon="heroicon-m-computer-desktop" x-on:click="width = 'web'"
            x-bind:class="width === 'web' ? '' : 'opacity-60'" color="gray">Ordinateur</x-filament::button>
    </div>
    <div class="flex justify-center">
        <iframe title="Aperçu du formulaire" srcdoc="{{ $html }}" sandbox="allow-same-origin"
            x-bind:style="'border:1px solid rgb(231 229 228);border-radius:.75rem;height:70vh;background:#fff;width:' + (width === 'mobile' ? '390px' : '100%')"></iframe>
    </div>
    <p class="text-center text-xs text-gray-500">Une nouvelle affiche n'apparaît dans l'aperçu qu'après enregistrement.</p>
</div>
