<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Palier de la grille tarifaire dégressive d'une offre (§5/§7 — fiche produit type
 * Alibaba/Stitch). Purement informationnel, éditée par le producteur avec l'offre — ne
 * remplace jamais `CropOffer.price_indicative` (le prix affiché par défaut sur les cartes
 * catalogue reste le premier palier).
 */
class CropOfferPriceTier extends Model
{
    protected $fillable = ['crop_offer_id', 'min_quantity', 'price', 'position'];

    protected function casts(): array
    {
        return [
            'min_quantity' => 'decimal:2',
            'price' => 'integer',
        ];
    }

    public function cropOffer(): BelongsTo
    {
        return $this->belongsTo(CropOffer::class);
    }
}
