<?php

/*
|--------------------------------------------------------------------------
| Livewire — surcharges du projet
|--------------------------------------------------------------------------
|
| Seules les clés présentes ici remplacent la configuration par défaut de Livewire
| (fusion de premier niveau : une clé fournie doit donc l'être EN ENTIER).
|
| Téléversements temporaires : par défaut Livewire refuse tout fichier de plus de 12 Mo et
| invalide un envoi qui dure plus de 5 minutes — ce qui bloquait les vidéos de leçon
| (jusqu'à MEDIA_VIDEO_MAX_MB, cf. config/media.php). Le plafond global suit désormais le
| plus gros média autorisé ; chaque champ garde sa propre limite (une image reste à 4 Mo).
| Le serveur doit aussi l'accepter : `upload_max_filesize` / `post_max_size` de PHP.
|
*/

$maxKb = max(
    12 * 1024,
    (int) env('MEDIA_VIDEO_MAX_MB', 200) * 1024,
    (int) env('MEDIA_ATTACHMENT_MAX_MB', 25) * 1024,
);

return [
    'temporary_file_upload' => [
        // Disque PRIVÉ, jamais le disque par défaut (FILESYSTEM_DISK=public) : un fichier en
        // cours d'envoi — capture de paiement, vidéo de leçon payante — serait sinon lisible
        // à /storage/livewire-tmp/… jusqu'à son enregistrement (ou 24 h s'il est abandonné).
        // Les aperçus passent par la route signée de Livewire.
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK', 'local'),
        'rules' => ['required', 'file', 'max:'.$maxKb],
        'directory' => null,
        'middleware' => null,
        // Pas de « svg » (présent par défaut chez Livewire) : une image SVG peut contenir
        // du script, qui s'exécuterait sur le domaine du site à l'ouverture de son aperçu.
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        // Une vidéo de 200 Mo sur une connexion mobile prend bien plus de 5 minutes.
        'max_upload_time' => 30,
        'cleanup' => true,
    ],
];
