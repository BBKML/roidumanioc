<?php

use App\Models\SiteContent;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * « Contenu du site » devient une liste : chaque bloc a sa page, son ordre, un interrupteur
 * « Affiché sur le site », et l'équipe peut ajouter des blocs libres (`kind` = `bloc`).
 *
 *  - les sections existantes reçoivent leur page et leur position par défaut (l'ordre actuel
 *    des pages — rien ne bouge sur le site) ;
 *  - les cartes de l'accueil (les « portes ») reçoivent leur page de destination et le texte
 *    de leur lien, jusque-là fixés dans la vue selon leur rang : elles peuvent désormais être
 *    ajoutées, retirées, réordonnées ou masquées sans casser leurs liens. Un lien déjà choisi
 *    n'est jamais remplacé.
 *
 * Écriture par instance (`save()`) : le cache du site public est vidé.
 */
return new class extends Migration
{
    /** Liens que la vue donnait aux 4 cartes, rang par rang. */
    private const PILLAR_LINKS = [
        ['formations.index', 'site.pillar_links.formations'],
        ['products.index', 'site.pillar_links.marketplace'],
        ['marketplace.index', 'site.pillar_links.shop'],
        ['placali.show', 'site.pillar_links.placali'],
    ];

    public function up(): void
    {
        Schema::table('site_contents', function (Blueprint $table) {
            $table->string('page', 40)->nullable()->after('label')->index();
            $table->string('kind', 20)->default('section')->after('page');
            $table->boolean('is_visible')->default(true)->after('kind');
            $table->string('placement', 20)->nullable()->after('is_visible');
        });

        SiteContent::query()->get()->each(function (SiteContent $row) {
            $row->forceFill([
                'page' => SiteContent::defaultPage($row->key),
                'position' => SiteContent::defaultPosition($row->key),
                'kind' => SiteContent::KIND_SECTION,
                'is_visible' => true,
            ]);

            if ($row->key === 'piliers') {
                $data = $row->data ?? [];
                foreach (($data['cards'] ?? []) as $i => $card) {
                    if (! is_array($card) || filled($card['link'] ?? null) || ! isset(self::PILLAR_LINKS[$i])) {
                        continue;
                    }
                    [$route, $langKey] = self::PILLAR_LINKS[$i];
                    $data['cards'][$i]['link'] = $route;
                    $data['cards'][$i]['link_label'] = SiteContent::bilingualFromLang($langKey);
                }
                $row->data = $data;
            }

            $row->save();
        });
    }

    public function down(): void
    {
        // Les blocs libres n'existaient pas avant : ils disparaissent avec leurs colonnes.
        SiteContent::query()->where('kind', 'bloc')->get()->each->delete();

        Schema::table('site_contents', function (Blueprint $table) {
            $table->dropIndex(['page']);
            $table->dropColumn(['page', 'kind', 'is_visible', 'placement']);
        });

        SiteContent::forgetCache();
    }
};
