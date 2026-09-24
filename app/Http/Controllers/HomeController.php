<?php

namespace App\Http\Controllers;

use App\Enums\CollaborationStatus;
use App\Models\Award;
use App\Models\Collaboration;
use App\Models\CropOffer;
use App\Models\Formation;
use App\Models\MarketplaceListing;
use App\Models\ProducerProfile;
use App\Models\ShopProduct;
use App\Models\SiteContent;
use App\Models\Testimonial;

/**
 * Page d'accueil du site vitrine.
 * Toutes les données proviennent de la base — aucune donnée éditoriale en dur.
 */
class HomeController extends Controller
{
    public function index()
    {
        $listings = MarketplaceListing::published()->latest()->take(4)->get();
        $products = ShopProduct::active()->orderBy('position')->take(4)->get();

        // Aperçu marketplace de la maquette : offres des producteurs + boutique officielle.
        // 'id'/'kind' permettent au bouton "Commander" de pointer vers la vraie ressource
        // (annonce ou produit) plutôt que directement vers /login, pour que
        // redirect()->intended() ramène l'invité dessus une fois connecté/inscrit.
        // 'image' est déjà une URL complète ici (asset()/Storage::url() selon le cas — cf.
        // MarketplaceListing::image_path, toujours une photo statique bundlée, vs.
        // ShopProduct::imageUrl(), qui peut être un vrai fichier uploadé) : la vue ne doit
        // plus la faire passer par $img()/asset() une seconde fois.
        $offers = $listings->map(fn (MarketplaceListing $l) => [
            'id' => $l->id,
            'kind' => 'listing',
            'label' => $l->type,
            'title' => $l->title,
            'location' => $l->location,
            'price' => $l->price_label,
            'image' => $l->image_path ? asset($l->image_path) : asset('img/champ-manioc.jpg'),
            'official' => (bool) $l->is_official,
        ])->concat($products->map(fn (ShopProduct $p) => [
            'id' => $p->id,
            'kind' => 'product',
            'label' => 'Boutique officielle',
            'title' => $p->name,
            'location' => 'Le Roi du Manioc',
            'price' => number_format($p->price, 0, ',', ' ').' FCFA',
            'image' => $p->imageUrl() ?? asset('img/champ-manioc.jpg'),
            'official' => true,
        ]))->take(4)->values();

        // Produits vedettes du catalogue producteurs/acheteurs (§7/§14) — distinct de
        // $offers ci-dessus (panneau d'annonces MarketplaceListing/ShopProduct, section
        // #marketplace inchangée) : ce sont de vraies offres CropOffer publiées, affichées
        // dans la section #producteurs pour donner un aperçu concret du catalogue avant de
        // cliquer vers /produits.
        $featuredOffers = CropOffer::published()
            ->with(['producerProfile', 'photos', 'priceTiers'])
            ->latest()
            ->take(4)
            ->get();

        return view('home', [
            'content' => SiteContent::payload(),
            'formations' => Formation::published()->withCount('lessons')->orderBy('position')->get(),
            'offers' => $offers,
            'featuredOffers' => $featuredOffers,
            'testimonials' => Testimonial::published()->get(),
            'awards' => Award::published()->get(),
            // §8.1 : indicateur communauté tiré des vraies données (pas de chiffre en dur).
            'verifiedProducersCount' => ProducerProfile::verified()->active()->count(),
            'completedCollaborationsCount' => Collaboration::where('status', CollaborationStatus::Terminee)->count(),
        ]);
    }
}
