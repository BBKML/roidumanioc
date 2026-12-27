<?php

namespace Tests\Feature\Espace;

use App\Filament\Espace\Pages\ProducerProfileSettings;
use App\Support\Uploads;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/**
 * Les photos envoyées par les membres sont publiques (/storage/...) : une image SVG peut
 * contenir du script, qui s'exécuterait sur le domaine du site à l'ouverture du fichier.
 */
class UploadSecurityTest extends EspaceTestCase
{
    private const SVG = '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"><script>alert(document.domain)</script></svg>';

    public function test_a_member_cannot_upload_an_svg_as_a_photo(): void
    {
        Storage::fake('public');

        Livewire::actingAs($this->producerUser)
            ->test(ProducerProfileSettings::class)
            ->fillForm(['logo_path' => UploadedFile::fake()->createWithContent('logo.svg', self::SVG)])
            ->call('save')
            ->assertHasFormErrors(['logo_path']);

        $this->assertNull($this->producerProfile->fresh()->logo_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_a_member_can_still_upload_an_ordinary_photo(): void
    {
        Storage::fake('public');

        Livewire::actingAs($this->producerUser)
            ->test(ProducerProfileSettings::class)
            ->fillForm(['logo_path' => UploadedFile::fake()->image('logo.png')])
            ->call('save')
            ->assertHasNoFormErrors();

        $path = $this->producerProfile->fresh()->logo_path;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_photo_fields_never_accept_svg(): void
    {
        $this->assertNotContains('image/svg+xml', Uploads::IMAGE_TYPES);
        $this->assertNotContains('image/*', Uploads::IMAGE_TYPES);
        $this->assertNotContains('svg', config('livewire.temporary_file_upload.preview_mimes'));
    }

    public function test_files_being_uploaded_wait_on_the_private_disk(): void
    {
        // Une capture de paiement en cours d'envoi ne doit jamais être lisible à /storage/...
        $this->assertSame('local', config('livewire.temporary_file_upload.disk'));
        $this->assertStringStartsWith(storage_path('app/private'), config('filesystems.disks.local.root'));
    }
}
