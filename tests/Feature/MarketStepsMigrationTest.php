<?php

namespace Tests\Feature;

use App\Models\SiteContent;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Migration ponctuelle « mise en relation en 4 étapes » : les étapes de « Comment ça
 * marche » ne sont remplacées que si l'équipe ne les a pas modifiées.
 */
class MarketStepsMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const OLD_STEPS = [
        ['title' => ['fr' => 'Trouvez une offre ou un besoin', 'en' => ''], 'text' => ['fr' => 'Parcourez…', 'en' => '']],
        ['title' => ['fr' => 'Entrez en contact', 'en' => ''], 'text' => ['fr' => 'Envoyez…', 'en' => '']],
        ['title' => ['fr' => 'Négociez et confirmez', 'en' => ''], 'text' => ['fr' => 'Recevez…', 'en' => '']],
        ['title' => ['fr' => 'Échangez en direct', 'en' => ''], 'text' => ['fr' => 'Organisez…', 'en' => '']],
    ];

    private function migration(): object
    {
        return require database_path('migrations/2026_12_28_000004_update_market_steps.php');
    }

    private function setSteps(array $steps): void
    {
        $this->seed(SiteContentSeeder::class);
        $row = SiteContent::where('key', 'marche')->firstOrFail();
        $data = $row->data;
        $data['steps'] = $steps;
        $row->data = $data;
        $row->save();
    }

    public function test_unchanged_steps_are_replaced_by_the_four_new_steps(): void
    {
        $this->setSteps(self::OLD_STEPS);

        $this->migration()->up();

        $steps = SiteContent::where('key', 'marche')->firstOrFail()->data['steps'];
        $this->assertSame(
            ['Commandez', 'Discutez', "Mettez-vous d'accord", 'Confirmez la réception'],
            array_map(fn ($s) => $s['title']['fr'], $steps),
        );
        $this->assertSame('Confirm receipt', $steps[3]['title']['en']);

        $this->get(route('home'))->assertOk()->assertSee('Confirmez la réception');
    }

    public function test_steps_customised_by_the_team_are_kept(): void
    {
        $custom = self::OLD_STEPS;
        $custom[0]['title']['fr'] = 'Notre propre étape';
        $this->setSteps($custom);

        $this->migration()->up();

        $steps = SiteContent::where('key', 'marche')->firstOrFail()->data['steps'];
        $this->assertSame('Notre propre étape', $steps[0]['title']['fr']);
    }
}
