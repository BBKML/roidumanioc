<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Storage;

/**
 * Partagé par Formation/ShopProduct : leur colonne `image_path` peut contenir soit une
 * photo statique déjà bundlée dans public/img/ (valeur par défaut posée par
 * FormationSeeder/CatalogSeeder, jamais uploadée — ex. "img/champ-manioc.jpg"), soit un
 * vrai fichier importé par l'admin sur le disque `public` (ex. "formations/abc123.jpg",
 * via `$this->image->store('formations', 'public')`) — deux formes, une seule colonne,
 * distinguées par leur préfixe plutôt qu'un flag dédié.
 *
 * Avant ce trait, les deux mondes du projet avaient chacun deviné dans le mauvais sens :
 * les vues admin (formations.blade.php/shop-products.blade.php) appelaient
 * Storage::url() inconditionnellement — cassé pour toute donnée encore sur sa photo
 * seedée (aucun fichier réel à cet endroit du disque). Les vues publiques
 * (formations/index.blade.php, home.blade.php, learner/catalog.blade.php) appelaient
 * asset() inconditionnellement — invisible tant qu'aucune formation n'a encore de vraie
 * photo uploadée, mais tout aussi cassé le jour où l'admin en importe une. Trouvé lors
 * d'une revue visuelle réelle de l'admin (audit Stitch, point sur les tableaux de bord).
 */
trait HasResolvableImagePath
{
    public function imageUrl(): ?string
    {
        return static::resolveImageUrl($this->image_path);
    }

    /**
     * Variante statique — utilisée par les formulaires admin (Livewire) qui manipulent
     * une propriété `image_path` brute avant tout `save()`, sans instance de modèle
     * à jour pour porter la valeur en cours d'édition.
     */
    public static function resolveImageUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return str_starts_with($path, 'img/') ? asset($path) : Storage::url($path);
    }
}
