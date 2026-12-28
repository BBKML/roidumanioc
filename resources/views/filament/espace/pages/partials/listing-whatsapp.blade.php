{{-- Contact direct du producteur d'une annonce (WhatsApp), à côté du formulaire de demande. --}}
@if ($whatsappUrl)
    <x-filament::section heading="Une question avant de commander ?" icon="heroicon-o-chat-bubble-left-right">
        <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">Écrivez directement au vendeur sur WhatsApp.</p>
        <x-filament::button tag="a" color="success" :href="$whatsappUrl" target="_blank" rel="noopener" icon="heroicon-m-chat-bubble-left-right">
            Écrire sur WhatsApp
        </x-filament::button>
    </x-filament::section>
@endif
