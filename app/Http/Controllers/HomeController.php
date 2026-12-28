<?php

namespace App\Http\Controllers;

use App\Enums\CollaborationStatus;
use App\Models\Collaboration;
use App\Models\Formation;
use App\Models\ProducerProfile;
use App\Models\SiteContent;
use App\Models\Testimonial;

/**
 * Page d'accueil du site vitrine.
 * Toutes les données proviennent de la base — aucune donnée éditoriale en dur.
 *
 * L'accueil PRÉSENTE le site et renvoie vers les vraies pages : 3 formations à la une, le
 * Marché expliqué en étapes (sans grille de produits — le catalogue vit sur /produits), 3
 * témoignages. Placali, fondateur, distinctions et boutique ont chacun leur page. L'ordre
 * des blocs, leur affichage et les blocs ajoutés se règlent dans « Contenu du site ».
 */
class HomeController extends Controller
{
    public function index()
    {
        return view('home', [
            'content' => SiteContent::payload(),
            // Ordre des blocs choisi dans le back-office (le bandeau principal reste en haut).
            'layout' => SiteContent::homeLayout(),
            'formations' => Formation::published()->withCount('lessons')->orderBy('position')->take(3)->get(),
            'testimonials' => Testimonial::published()->take(3)->get(),
            // §8.1 : indicateur communauté tiré des vraies données (pas de chiffre en dur).
            'verifiedProducersCount' => ProducerProfile::verified()->active()->count(),
            'completedCollaborationsCount' => Collaboration::where('status', CollaborationStatus::Terminee)->count(),
        ]);
    }
}
