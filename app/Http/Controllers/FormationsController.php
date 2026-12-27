<?php

namespace App\Http\Controllers;

use App\Enums\FormationStatus;
use App\Filament\Espace\Pages\CoursePlayer;
use App\Filament\Espace\Pages\FormationCheckout;
use App\Models\Award;
use App\Models\Formation;
use App\Models\SiteContent;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;

class FormationsController extends Controller
{
    public function index()
    {
        $formations = Formation::published()->withCount('lessons')->orderBy('position')->get();

        return view('formations.index', [
            'formations' => $formations,
            // Bandeau de la page (Contenu du site, onglet « Pages du site » → « Page Formations »), distinct des
            // titres du bloc Formations de l'accueil (`formations_section`).
            'page' => SiteContent::section('formations_page', []),
            // Distinctions réelles (même modèle que /fondateur et l'accueil) affichées en
            // bandeau juste sous le hero — masqué tant qu'aucune n'est publiée.
            'awards' => Award::published()->get(),
        ]);
    }

    public function show(Formation $formation)
    {
        abort_unless($formation->status === FormationStatus::Publiee, 404);

        // Programme public : modules actifs et leçons visibles (titres seulement, jamais le contenu).
        $modules = $formation->modules()
            ->where('is_active', true)
            ->with(['lessons' => fn ($q) => $q->where('is_active', true)])
            ->get()
            ->filter(fn ($module) => $module->lessons->isNotEmpty())
            ->values();

        return view('formations.show', [
            'formation' => $formation,
            'modules' => $modules,
            'lessonsCount' => $modules->sum(fn ($module) => $module->lessons->count()),
        ]);
    }

    /**
     * Bouton « S'inscrire à cette formation » / « Commencer gratuitement » d'un visiteur :
     * un nouveau venu arrive sur la CRÉATION de compte (pas sur la connexion — il n'a pas
     * encore de compte), puis est ramené sur le paiement ou sur le cours. Un membre connecté
     * va directement à destination (le lecteur et le paiement savent eux-mêmes rediriger
     * quelqu'un qui a déjà payé ou dont le paiement est en vérification).
     */
    public function start(Formation $formation): RedirectResponse
    {
        abort_unless($formation->status === FormationStatus::Publiee, 404);

        $target = $formation->isFree()
            ? CoursePlayer::getUrl(['formation' => $formation])
            : FormationCheckout::getUrl(['formation' => $formation]);

        if (auth()->check()) {
            return redirect()->to($target);
        }

        session()->put('url.intended', $target);

        return redirect()->to(Filament::getPanel('espace')->getRegistrationUrl());
    }
}
