<?php

namespace App\Support;

/**
 * Types de fichiers acceptés par les champs « photo » des deux panneaux Filament.
 *
 * `FileUpload::image()` de Filament accepte `image/*`, donc aussi les images SVG : un SVG
 * peut contenir du script, qui s'exécute sur le domaine du site quand on ouvre le fichier
 * directement (`/storage/...`). Les photos sont publiques et certaines viennent des membres
 * (logo, couverture, photos d'offre, avatar) : chaque champ photo appelle donc
 * `->image()->acceptedFileTypes(Uploads::IMAGE_TYPES)`. La règle `image` de Laravel, utilisée
 * par l'ancien back-office, refuse déjà le SVG.
 */
final class Uploads
{
    /** @var list<string> */
    public const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    /**
     * Chemin absolu d'une photo d'exemple livrée avec le site (`img/...`), ou null.
     *
     * Les écrans d'édition recopient ces photos sur le disque `public` avant d'enregistrer.
     * Le chemin vient de l'état du formulaire : sans ce contrôle, `img/../../.env` aurait
     * recopié le fichier de configuration (mots de passe compris) dans un dossier public.
     */
    public static function bundledImage(string $path): ?string
    {
        if (! str_starts_with($path, 'img/')) {
            return null;
        }

        $root = realpath(public_path('img'));
        $file = realpath(public_path($path));

        return $root && $file && is_file($file) && str_starts_with($file, $root.DIRECTORY_SEPARATOR)
            ? $file
            : null;
    }
}
