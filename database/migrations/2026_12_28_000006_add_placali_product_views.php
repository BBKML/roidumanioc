<?php

use App\Models\SiteContent;
use Illuminate\Database\Migrations\Migration;

/**
 * Bandeau de /placali : la photo unique du sachet (`image_product`) devient une visionneuse
 * à plusieurs vues (`views`, répéteur du CMS) que le visiteur fait tourner. On n'écrit que
 * si la page n'a encore aucune vue ; une photo du sachet déjà téléversée par l'équipe reste
 * la première vue. Écrit par l'instance (`save()`) pour invalider le cache du site public.
 */
return new class extends Migration
{
    public const VIEWS = [
        ['label' => ['fr' => 'Face avant', 'en' => 'Front'], 'image' => ['src' => 'img/placali-etal.jpg', 'alt' => 'Sachet de Placali du Roi, face avant, posé sur un étal']],
        ['label' => ['fr' => 'En main', 'en' => 'In hand'], 'image' => ['src' => 'img/placali-sachet.jpg', 'alt' => 'Sachet de Placali du Roi tenu en main']],
        ['label' => ['fr' => 'Au champ', 'en' => 'In the field'], 'image' => ['src' => 'img/placali-champ.jpg', 'alt' => 'Producteur tenant le Placali du Roi au milieu de sa récolte de manioc']],
    ];

    public function up(): void
    {
        $row = SiteContent::where('key', 'placali')->first();
        if (! $row) {
            return;
        }

        $data = $row->data ?? [];
        if (filled($data['views'] ?? null)) {
            return;
        }

        $views = self::VIEWS;
        $custom = data_get($data, 'image_product.src');
        if (filled($custom) && $custom !== 'img/placali-etal.jpg') {
            $views[0] = [
                'label' => ['fr' => 'Le sachet', 'en' => 'The pouch'],
                'image' => ['src' => $custom, 'alt' => (string) data_get($data, 'image_product.alt', '')],
            ];
        }

        $data['views'] = $views;
        unset($data['image_product']);
        $row->data = $data;
        $row->save();
    }

    public function down(): void
    {
        $row = SiteContent::where('key', 'placali')->first();
        if (! $row) {
            return;
        }

        $data = $row->data ?? [];
        if (filled(data_get($data, 'views.0.image.src'))) {
            $data['image_product'] = $data['views'][0]['image'];
        }
        unset($data['views']);
        $row->data = $data;
        $row->save();
    }
};
