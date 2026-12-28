<?php

namespace App\Filament\Espace\Pages;

use App\Filament\Espace\Support\EspacePage;
use App\Models\CropOffer;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Ancienne adresse « Passer une commande » (`/mon-espace/acheteur/offres/{offer}/commander`).
 * Depuis la simplification de la mise en relation, il n'y a plus qu'UN bouton « Commander »
 * qui ouvre une demande (ContactOffer : quantité, prix, message) — cette adresse y renvoie
 * pour que les anciens liens restent valables. Les commandes directes (CropOrder) déjà
 * passées se terminent normalement ; plus aucune nouvelle n'est créée.
 */
class OrderOffer extends EspacePage
{
    protected static ?string $slug = 'acheteur/offres/{offer}/commander';

    protected static bool $shouldRegisterNavigation = false;

    public function mount(CropOffer $offer): void
    {
        throw new HttpResponseException(redirect()->to(ContactOffer::getUrl(['offer' => $offer])));
    }
}
