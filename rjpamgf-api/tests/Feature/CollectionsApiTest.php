<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Association;
use App\Models\Document;
use App\Models\Event;
use App\Models\PressArticle;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Associations membres, agenda, documents, albums, vidéos, revue de presse, offres, réglages.
 */
class CollectionsApiTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function t(string $fr, string $en = ''): array
    {
        return ['fr' => $fr, 'en' => $en];
    }

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'admin-coll@example.org', 'password' => 'MotDePasse2026', 'role' => 'admin', 'active' => true]);
    }

    public function test_associations(): void
    {
        Association::create(['slug' => 'jeunes-kolda', 'name' => 'Jeunes de Kolda', 'region_slug' => 'kolda', 'description' => $this->t('Cellule de Kolda.', 'Kolda unit.'), 'url' => 'https://example.org', 'position' => 1]);
        Association::create(['slug' => 'sans-region', 'name' => 'Sans région', 'position' => 0]);
        Association::create(['slug' => 'masquee', 'name' => 'Masquée', 'visible' => false, 'position' => 2]);

        $json = $this->getJson('/api/associations?lang=en')->assertOk()->json();
        $this->assertSame(['sans-region', 'jeunes-kolda'], array_column($json, 'slug'));
        $this->assertSame(['slug', 'name', 'logo', 'region', 'description', 'url'], array_keys($json[0]));
        $this->assertNull($json[0]['region']);
        $this->assertNull($json[0]['url']);
        $this->assertSame(['slug' => 'kolda', 'name' => 'Kolda'], $json[1]['region']);
        $this->assertSame('Kolda unit.', $json[1]['description']);

        $this->assertSame(['jeunes-kolda'], array_column($this->getJson('/api/associations?region=kolda')->json(), 'slug'));
        $this->assertCount(2, $this->getJson('/api/associations?region=inconnue')->json());
    }

    public function test_events(): void
    {
        $today = now();
        Event::create(['slug' => 'passe', 'title' => $this->t('Atelier passé'), 'start_date' => $today->copy()->subMonth()]);
        Event::create(['slug' => 'en-cours', 'title' => $this->t('Caravane'), 'start_date' => $today->copy()->subDay(), 'end_date' => $today->copy()->addDay()]);
        Event::create(['slug' => 'futur', 'title' => $this->t('Forum', 'Forum EN'), 'start_date' => $today->copy()->addWeek(), 'time' => '9 h - 13 h',
            'place' => 'Thiès', 'region_slug' => 'thies', 'summary' => $this->t('Résumé'), 'body' => $this->t("Programme.\n\nDétails."), 'registration_url' => 'https://example.org/inscription']);
        Event::create(['slug' => 'brouillon', 'title' => $this->t('Brouillon'), 'start_date' => $today->copy()->addDay(), 'status' => 'draft']);
        Event::create(['slug' => 'masque', 'title' => $this->t('Masqué'), 'start_date' => $today->copy()->addDay(), 'visible' => false]);

        $upcoming = $this->getJson('/api/events?when=upcoming&lang=en')->assertOk()->json();
        $this->assertSame(['en-cours', 'futur'], array_column($upcoming, 'slug'));
        $this->assertSame(['slug', 'title', 'startDate', 'endDate', 'time', 'place', 'region', 'summary', 'image', 'tone', 'registrationUrl'], array_keys($upcoming[1]));
        $this->assertSame('Forum EN', $upcoming[1]['title']);
        $this->assertSame(['slug' => 'thies', 'name' => 'Thiès'], $upcoming[1]['region']);
        $this->assertSame('green', $upcoming[1]['tone']);
        $this->assertNull($upcoming[1]['endDate']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $upcoming[1]['startDate']);

        $this->assertSame(['passe'], array_column($this->getJson('/api/events?when=past')->json(), 'slug'));
        $this->assertCount(1, $this->getJson('/api/events?when=upcoming&limit=1')->json());

        $this->assertSame("Programme.\n\nDétails.", $this->getJson('/api/events/futur')->assertOk()->json('body'));
        $this->getJson('/api/events/brouillon')->assertNotFound();
        $this->getJson('/api/events/masque')->assertNotFound();
        $this->getJson('/api/events/inconnu')->assertNotFound()->assertHeader('content-type', 'application/json');
    }

    public function test_documents(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('documents/2026/11/rapport.pdf', str_repeat('x', 2048));
        Document::create(['slug' => 'rapport-2025', 'title' => $this->t('Rapport annuel 2025', 'Annual report 2025'), 'type' => 'rapport', 'date' => '2026-03-01', 'file' => 'documents/2026/11/rapport.pdf', 'position' => 0]);
        Document::create(['slug' => 'guide', 'title' => $this->t('Guide'), 'type' => 'guide', 'file' => 'documents/absent.pdf', 'position' => 1]);
        Document::create(['slug' => 'cache', 'title' => $this->t('Caché'), 'type' => 'guide', 'file' => 'x.pdf', 'visible' => false]);

        $json = $this->getJson('/api/documents?lang=en')->assertOk()->json();
        $this->assertSame(['rapport-2025', 'guide'], array_column($json, 'slug'));
        $this->assertSame(['slug', 'title', 'type', 'typeLabel', 'date', 'summary', 'file', 'size', 'cover'], array_keys($json[0]));
        $this->assertSame('Report', $json[0]['typeLabel']);
        $this->assertSame('Rapport', $this->getJson('/api/documents?lang=fr')->json('0.typeLabel'));
        $this->assertSame(2048, $json[0]['size']);
        $this->assertSame(0, $json[1]['size']);
        $this->assertMatchesRegularExpression('#^https?://.+/storage/documents/2026/11/rapport\.pdf$#', $json[0]['file']);
        $this->assertSame(['guide'], array_column($this->getJson('/api/documents?type=guide')->json(), 'slug'));
        $this->assertCount(1, $this->getJson('/api/documents?limit=1')->json());
    }

    public function test_albums(): void
    {
        Album::create(['slug' => 'caravane', 'title' => $this->t('Caravane', 'Caravan'), 'date' => '2026-05-10', 'description' => $this->t('Dans les villages.'),
            'photos' => [['image' => 'albums/a.jpg', 'caption' => $this->t('Départ', 'Start')], ['image' => null, 'caption' => $this->t('Vide')], ['image' => 'albums/b.jpg', 'caption' => $this->t('')]]]);
        Album::create(['slug' => 'avec-couverture', 'title' => $this->t('Couverture'), 'cover' => 'albums/cover.jpg', 'position' => 1]);
        Album::create(['slug' => 'masque', 'title' => $this->t('Masqué'), 'visible' => false]);

        $list = $this->getJson('/api/albums?lang=en')->assertOk()->json();
        $this->assertSame(['caravane', 'avec-couverture'], array_column($list, 'slug'));
        $this->assertSame(['slug', 'title', 'date', 'cover', 'count'], array_keys($list[0]));
        $this->assertStringEndsWith('/storage/albums/a.jpg', $list[0]['cover']); // première photo
        $this->assertSame(2, $list[0]['count']);
        $this->assertStringEndsWith('/storage/albums/cover.jpg', $list[1]['cover']);
        $this->assertSame(0, $list[1]['count']);

        $album = $this->getJson('/api/albums/caravane?lang=en')->assertOk()->json();
        $this->assertSame(['slug', 'title', 'date', 'description', 'photos'], array_keys($album));
        $this->assertSame('Caravan', $album['title']);
        $this->assertSame('Dans les villages.', $album['description']);
        $this->assertCount(2, $album['photos']);
        $this->assertSame('Start', $album['photos'][0]['caption']);
        $this->assertNull($album['photos'][1]['caption']);
        $this->assertMatchesRegularExpression('#^https?://.+/storage/albums/b\.jpg$#', $album['photos'][1]['image']);

        $this->getJson('/api/albums/masque')->assertNotFound();
        $this->getJson('/api/albums/inconnu')->assertNotFound();
    }

    public function test_videos(): void
    {
        Video::create(['title' => $this->t('Film YouTube', 'YouTube film'), 'url' => 'https://youtu.be/dQw4w9WgXcQ', 'date' => '2026-01-10', 'position' => 0]);
        Video::create(['title' => $this->t('Film Vimeo'), 'url' => 'https://vimeo.com/76979871', 'position' => 1]);
        Video::create(['title' => $this->t('Masquée'), 'url' => 'https://youtu.be/dQw4w9WgXcQ', 'visible' => false]);

        $json = $this->getJson('/api/videos?lang=en')->assertOk()->json();
        $this->assertCount(2, $json);
        $this->assertSame(['id', 'title', 'date', 'description', 'url', 'file', 'embedUrl', 'thumbnail'], array_keys($json[0]));
        $this->assertIsInt($json[0]['id']);
        $this->assertSame('YouTube film', $json[0]['title']);
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $json[0]['embedUrl']);
        $this->assertSame('https://img.youtube.com/vi/dQw4w9WgXcQ/hqdefault.jpg', $json[0]['thumbnail']);
        $this->assertSame('https://player.vimeo.com/video/76979871', $json[1]['embedUrl']);
        $this->assertNull($json[1]['thumbnail']);
        $this->assertCount(1, $this->getJson('/api/videos?limit=1')->json());
    }

    public function test_video_link_is_checked_in_admin(): void
    {
        $this->actingAs($this->admin());
        $this->post('/admin/contenus/videos', ['title' => $this->t('Mauvais lien'), 'url' => 'https://example.org/film', 'visible' => 1])->assertSessionHasErrors('url');
        $this->post('/admin/contenus/videos', ['title' => $this->t('Bon lien'), 'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'visible' => 1])->assertSessionHasNoErrors();
        $this->assertSame(1, Video::count());
    }

    public function test_video_file_can_be_uploaded_in_admin(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $this->post('/admin/contenus/videos', ['title' => $this->t('Sans source'), 'visible' => 1])->assertSessionHasErrors('file');
        $this->post('/admin/contenus/videos', [
            'title' => $this->t('Mauvais format'), 'visible' => 1,
            'file__upload' => UploadedFile::fake()->create('film.avi', 100, 'video/x-msvideo'),
        ])->assertSessionHasErrors('file');
        $this->assertSame(0, Video::count());

        $this->post('/admin/contenus/videos', [
            'title' => $this->t('Atelier à Kolda'), 'visible' => 1,
            'file__upload' => UploadedFile::fake()->create('atelier kolda.mp4', 2048, 'video/mp4'),
            'poster__upload' => UploadedFile::fake()->image('apercu.png', 640, 360),
        ])->assertSessionHasNoErrors();

        $video = Video::sole();
        $this->assertStringStartsWith('videos/', $video->file);
        $this->assertStringEndsWith('.mp4', $video->file);
        Storage::disk('public')->assertExists([$video->file, $video->poster]);

        $json = $this->getJson('/api/videos')->assertOk()->json();
        $this->assertStringEndsWith($video->file, $json[0]['file']);
        $this->assertNull($json[0]['embedUrl']);
        $this->assertStringEndsWith($video->poster, $json[0]['thumbnail']);

        // Retrait du fichier : le fichier est supprimé du disque, un lien devient nécessaire
        $old = $video->file;
        $this->put("/admin/contenus/videos/{$video->id}", ['title' => $this->t('Atelier à Kolda'), 'visible' => 1, 'file' => $old, 'file__remove' => 1])
            ->assertSessionHasErrors('file');
        $this->put("/admin/contenus/videos/{$video->id}", ['title' => $this->t('Atelier à Kolda'), 'visible' => 1, 'file' => $old, 'file__remove' => 1, 'url' => 'https://youtu.be/dQw4w9WgXcQ'])
            ->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($old);
        $this->assertNull($video->fresh()->file);
    }

    public function test_press_articles(): void
    {
        PressArticle::create(['title' => $this->t('Les jeunes contre les MGF', 'Youth against FGM'), 'media' => 'Le Soleil', 'date' => '2026-02-07', 'url' => 'https://lesoleil.sn/article']);
        PressArticle::create(['title' => $this->t('Masqué'), 'url' => 'https://example.org', 'visible' => false]);

        $json = $this->getJson('/api/press-articles?lang=en')->assertOk()->json();
        $this->assertSame([['id' => $json[0]['id'], 'title' => 'Youth against FGM', 'media' => 'Le Soleil', 'date' => '2026-02-07', 'url' => 'https://lesoleil.sn/article']], $json);
    }

    public function test_settings_groups_from_admin_to_api(): void
    {
        $json = $this->getJson('/api/settings?lang=en')->json();
        $this->assertSame(20, $json['banners']['opacity']);
        $this->assertNull($json['banners']['le-reseau']);
        $this->assertSame("A network of young people in Senegal's 14 regions working to end female genital mutilation and child marriage.", $json['footer']['about']);
        $this->assertSame('https://www.google.com/search?q=m%C3%A9t%C3%A9o+dakar', $json['help']['quickExitUrl']);
        $this->assertSame(['name' => null, 'email' => null, 'phone' => null], $json['press']);
        $this->assertSame(['defaultImage' => null], $json['seo']);

        $this->actingAs($this->admin());
        $this->get('/admin/reglages')->assertOk()->assertSee('Images des bandeaux')->assertSee('Contact presse');
        $payload = [
            'site' => ['name' => 'RJPAMGF/ME', 'fullName' => $this->t('Réseau', 'Network'), 'slogan' => $this->t('Slogan', '')],
            'contact' => ['address' => 'Dakar', 'phone' => '', 'email' => '', 'whatsapp' => ''],
            'socials' => ['facebook' => '', 'instagram' => '', 'x' => '', 'linkedin' => ''],
            'banners' => ['default' => 'reglages/defaut.jpg', 'opacity' => 35],
            'footer' => ['about' => $this->t('À propos', 'About')],
            'help' => ['quickExitUrl' => 'https://www.bbc.com/weather'],
            'press' => ['name' => 'Awa Ndiaye', 'email' => 'presse@example.org', 'phone' => '+221 77 000 00 00'],
            'seo' => ['defaultImage' => ''],
        ];
        $this->put('/admin/reglages', array_replace_recursive($payload, ['banners' => ['opacity' => 80]]))->assertSessionHasErrors('banners.opacity');
        $this->put('/admin/reglages', $payload)->assertSessionHasNoErrors();

        $json = $this->getJson('/api/settings?lang=en')->json();
        $this->assertStringEndsWith('/storage/reglages/defaut.jpg', $json['banners']['default']);
        $this->assertSame(35, $json['banners']['opacity']);
        $this->assertSame('About', $json['footer']['about']);
        $this->assertSame('https://www.bbc.com/weather', $json['help']['quickExitUrl']);
        $this->assertSame(['name' => 'Awa Ndiaye', 'email' => 'presse@example.org', 'phone' => '+221 77 000 00 00'], $json['press']);
    }

    public function test_writer_manages_agenda_but_not_associations(): void
    {
        $this->actingAs(User::create(['name' => 'Rédac', 'email' => 'redac@example.org', 'password' => 'MotDePasse2026', 'role' => 'redacteur', 'active' => true]));
        foreach (['events', 'documents', 'albums', 'videos'] as $resource) {
            $this->get("/admin/contenus/$resource")->assertOk();
        }
        $this->get('/admin/contenus/associations')->assertForbidden();
        $this->get('/admin/contenus/press_articles')->assertForbidden();

        $this->post('/admin/contenus/events', [
            'title' => $this->t('Causerie à Fatick'), 'start_date' => now()->addDays(3)->toDateString(), 'tone' => 'green', 'status' => 'published', 'visible' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertSame(['causerie-a-fatick'], array_column($this->getJson('/api/events?when=upcoming')->json(), 'slug'));
    }
}
