<?php

namespace Tests\Feature;

use App\Models\PageBlock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Image d'arrière-plan et opacité, disponibles sur tous les types de blocs.
 */
class BlockBackgroundTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function values(): array
    {
        return collect($this->getJson('/api/pages/accueil?lang=fr')->json('blocks'))->firstWhere('type', 'values')['data'];
    }

    public function test_every_block_type_has_background_fields_at_the_end(): void
    {
        foreach (config('blocks') as $type => $fields) {
            $this->assertSame(['backgroundImage', 'backgroundOpacity'], array_column(array_slice($fields, -2), 'name'), $type);
        }
    }

    public function test_existing_blocks_have_no_background_by_default(): void
    {
        $this->assertNull($this->values()['backgroundImage'] ?? null);
    }

    public function test_background_image_and_opacity_round_trip(): void
    {
        Storage::fake('public');
        $this->actingAs(User::create(['name' => 'Admin', 'email' => 'admin-bg@example.org', 'password' => 'MotDePasse2026', 'role' => 'admin', 'active' => true]));
        $block = PageBlock::where('type', 'values')->first();
        $data = $block->data;

        $this->get("/admin/blocs/{$block->id}")->assertOk()->assertSee('Arrière-plan')->assertSee("Opacité de l'image (%)");

        // Opacité hors limites
        foreach ([3, 150] as $wrong) {
            $this->put("/admin/blocs/{$block->id}", ['data' => $data + ['backgroundOpacity' => $wrong]])->assertSessionHasErrors('data.backgroundOpacity');
        }

        // Image et opacité enregistrées
        $this->put("/admin/blocs/{$block->id}", ['data' => $data + [
            'backgroundImage__upload' => UploadedFile::fake()->image('fond.jpg', 1920, 1080),
            'backgroundOpacity' => 35,
        ]])->assertSessionHasNoErrors();
        $api = $this->values();
        $this->assertMatchesRegularExpression('#^https?://.+/storage/blocs/.+\.jpg$#', $api['backgroundImage']);
        $this->assertSame(35, $api['backgroundOpacity']);

        // Opacité vide : non enregistrée (le site applique 20) ; retrait de l'image
        $stored = $block->fresh()->data['backgroundImage'];
        $this->put("/admin/blocs/{$block->id}", ['data' => array_merge($block->fresh()->data, [
            'backgroundImage' => $stored, 'backgroundImage__remove' => 1, 'backgroundOpacity' => '',
        ])])->assertSessionHasNoErrors();
        $api = $this->values();
        $this->assertNull($api['backgroundImage']);
        $this->assertNull($api['backgroundOpacity']);
    }
}
