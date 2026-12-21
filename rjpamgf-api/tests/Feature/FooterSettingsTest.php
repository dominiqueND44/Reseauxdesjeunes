<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\SitePagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Pied de page modifiable en entier depuis « Réglages ».
 */
class FooterSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function t(string $fr, string $en = ''): array
    {
        return ['fr' => $fr, 'en' => $en];
    }

    private function payload(array $footer): array
    {
        return [
            'site' => ['name' => 'RJPAMGF/ME', 'fullName' => $this->t('Réseau', 'Network'), 'slogan' => $this->t('Slogan', 'Slogan')],
            'contact' => ['address' => 'Dakar', 'phone' => '', 'email' => '', 'whatsapp' => ''],
            'socials' => ['facebook' => '', 'instagram' => '', 'x' => '', 'linkedin' => ''],
            'banners' => ['opacity' => 20],
            'footer' => $footer,
            'help' => ['quickExitUrl' => ''],
            'press' => ['name' => '', 'email' => '', 'phone' => ''],
            'seo' => [],
        ];
    }

    public function test_default_footer_in_french_and_english(): void
    {
        $fr = $this->getJson('/api/settings?lang=fr')->assertOk()->json('footer');
        $this->assertSame(['about', 'ctaTitle', 'ctaButton', 'logo', 'linksTitle', 'links', 'contactTitle', 'followTitle', 'help', 'copyright', 'legalLinks'], array_keys($fr));
        $this->assertSame(['label' => "S'engager", 'path' => 's-engager'], $fr['ctaButton']);
        $this->assertNull($fr['ctaTitle']);
        $this->assertSame([], $fr['links']);
        $this->assertSame('© '.now()->year.' RJPAMGF/ME. Tous droits réservés.', $fr['copyright']);
        $this->assertSame(['mentions-legales', 'confidentialite', 'cookies', 'conditions-utilisation'], array_column($fr['legalLinks'], 'path'));

        $en = $this->getJson('/api/settings?lang=en')->json('footer');
        $this->assertSame('Follow us', $en['followTitle']);
        $this->assertSame(['label' => 'Need help?', 'path' => 'besoin-d-aide'], $en['help']);
        $this->assertSame('Legal notice', $en['legalLinks'][0]['label']);
    }

    public function test_seeder_completes_an_existing_footer_without_overwriting(): void
    {
        Setting::put('footer', ['about' => $this->t('Texte saisi par l\'équipe')]);
        $this->seed(SitePagesSeeder::class);

        $footer = Setting::get('footer');
        $this->assertSame("Texte saisi par l'équipe", $footer['about']['fr']);
        $this->assertSame('Suivez-nous', $footer['followTitle']['fr']);
    }

    public function test_admin_edits_the_whole_footer(): void
    {
        Storage::fake('public');
        $this->actingAs(User::create(['name' => 'Com', 'email' => 'com-footer@example.org', 'password' => 'MotDePasse2026', 'role' => 'communication', 'active' => true]));
        $this->get('/admin/reglages')->assertOk()->assertSee('Liens rapides')->assertSee('Mention en bas de page');

        $this->put('/admin/reglages', $this->payload([
            'ctaTitle' => $this->t('Rejoignez le mouvement', 'Join the movement'),
            'ctaButton' => ['_enabled' => 1, 'label' => $this->t('Devenir bénévole', 'Volunteer'), 'path' => 's-engager/membre-benevole'],
            'logo__upload' => UploadedFile::fake()->image('logo-blanc.png', 300, 190),
            'about' => $this->t('Présentation', 'About us'),
            'linksTitle' => $this->t('Raccourcis', 'Shortcuts'),
            'links' => [
                ['label' => $this->t('Nos actions', 'Our work'), 'path' => 'nos-actions/domaines'],
                ['label' => $this->t('Rapport 2025', ''), 'path' => 'https://example.org/rapport.pdf'],
            ],
            'contactTitle' => $this->t('Nous écrire', 'Write to us'),
            'followTitle' => $this->t('Réseaux', 'Social'),
            'help' => ['_enabled' => 0, 'label' => $this->t(''), 'path' => ''],
            'copyright' => $this->t('© {annee} Réseau des Jeunes', '© {annee} Youth Network'),
            'legalLinks' => [['label' => $this->t('Mentions légales', 'Legal'), 'path' => 'mentions-legales']],
        ]))->assertSessionHasNoErrors();

        $footer = $this->getJson('/api/settings?lang=en')->json('footer');
        $this->assertSame('Join the movement', $footer['ctaTitle']);
        $this->assertSame(['label' => 'Volunteer', 'path' => 's-engager/membre-benevole'], $footer['ctaButton']);
        $this->assertMatchesRegularExpression('#^https?://.+/storage/reglages/.+\.png$#', $footer['logo']);
        $this->assertSame('Shortcuts', $footer['linksTitle']);
        $this->assertSame([['label' => 'Our work', 'path' => 'nos-actions/domaines'], ['label' => 'Rapport 2025', 'path' => 'https://example.org/rapport.pdf']], $footer['links']);
        $this->assertSame('Write to us', $footer['contactTitle']);
        $this->assertNull($footer['help']); // encart masqué
        $this->assertSame('© '.now()->year.' Youth Network', $footer['copyright']);
        $this->assertCount(1, $footer['legalLinks']);

        // Un lien sans texte est refusé
        $this->put('/admin/reglages', $this->payload([
            'links' => [['label' => $this->t(''), 'path' => 'contact']],
        ]))->assertSessionHasErrors('footer.links.0.label.fr');
    }
}
