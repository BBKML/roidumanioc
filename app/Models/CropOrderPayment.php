<?php

namespace App\Models;

use App\Enums\CollaborationPaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sous-objet n-lignes-par-commande (paiements partiels possibles), pilotée exclusivement
 * via App\Models\CropOrder::declarePayment()/confirmPayment()/contestPayment() — même
 * doctrine que CollaborationPayment, dont elle réutilise le vocabulaire de statut.
 */
class CropOrderPayment extends Model
{
    protected $fillable = [
        'crop_order_id', 'declared_by', 'amount_declared', 'method', 'note',
        'declared_at', 'confirmed_by', 'confirmed_at', 'status',
    ];

    protected function casts(): array
    {
        return [
            'amount_declared' => 'integer',
            'declared_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'status' => CollaborationPaymentStatus::class,
        ];
    }

    public function cropOrder(): BelongsTo
    {
        return $this->belongsTo(CropOrder::class);
    }

    public function declaredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'declared_by');
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
