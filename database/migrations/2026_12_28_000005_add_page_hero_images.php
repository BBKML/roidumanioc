<?php

use App\Models\SiteContent;
use Illuminate\Database\Migrations\Migration;

/**
 * Tous les bandeaux de page prennent le style de l'accueil (grande photo plein cadre) : les
 * pages qui n'avaient pas de photo (Marché, Boutique officielle, Contact, textes légaux,
 * erreurs) reçoivent un champ « photo de fond ». On y met une photo du site par défaut
 * (les mêmes que dans SiteContentSeeder) seulement si le champ est vide ; écrit par
 * l'instance (`save()`) pour invalider le cache du site public.
 */
return new class extends Migration
{
    public const DEFAULTS = [
        'marche' => [
            'products_image' => ['src' => 'img/recolte-village.jpg', 'alt' => 'Récolte de manioc dans un village'],
            'producers_image' => ['src' => 'img/champ-manioc.jpg', 'alt' => 'Champ de manioc'],
            'needs_image' => ['src' => 'img/sol-billons.jpg', 'alt' => 'Champ labouré prêt pour la plantation'],
        ],
        'marketplace_section' => [
            'image' => ['src' => 'img/boutique-distinctions.jpg', 'alt' => "Produits du Roi du Manioc présentés lors d'une remise de distinctions"],
        ],
        'contact' => [
            'image' => ['src' => 'img/intrant-bidon.jpg', 'alt' => "L'équipe du Roi du Manioc avec des productrices"],
        ],
        'legal' => [
            'image' => ['src' => 'img/champ-manioc.jpg', 'alt' => 'Champ de manioc'],
        ],
        'erreurs' => [
            'image' => ['src' => 'img/sol-billons.jpg', 'alt' => 'Champ labouré'],
        ],
    ];

    public function up(): void
    {
        foreach (self::DEFAULTS as $key => $fields) {
            $row = SiteContent::where('key', $key)->first();
            if (! $row) {
                continue;
            }

            $data = $row->data ?? [];
            $changed = false;

            foreach ($fields as $field => $image) {
                if (blank(data_get($data, $field.'.src'))) {
                    $data[$field] = $image;
                    $changed = true;
                }
            }

            if ($changed) {
                $row->data = $data;
                $row->save();
            }
        }
    }

    public function down(): void
    {
        foreach (self::DEFAULTS as $key => $fields) {
            $row = SiteContent::where('key', $key)->first();
            if (! $row) {
                continue;
            }

            $data = $row->data ?? [];
            foreach ($fields as $field => $image) {
                if (data_get($data, $field.'.src') === $image['src']) {
                    unset($data[$field]);
                }
            }

            $row->data = $data;
            $row->save();
        }
    }
};
