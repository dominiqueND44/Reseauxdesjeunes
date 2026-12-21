<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Domain;
use App\Models\MenuItem;
use App\Models\News;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Policy;
use App\Models\Project;
use App\Models\Region;
use App\Models\Setting;
use App\Models\SocialPost;
use App\Models\TeamGroup;
use App\Models\TeamMember;
use App\Support\Lang;
use App\Support\Media;
use App\Support\VideoLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Routes lues par le site React.
 * Les formats suivent exactement le contrat (prompt API, section 3).
 */
class ContentController extends Controller
{
    private function limit(Request $request, int $default, int $max = 50): int
    {
        $limit = (int) $request->query('limit', $default);

        return max(1, min($limit ?: $default, $max));
    }

    public function settings(): JsonResponse
    {
        $site = Setting::get('site', []);
        $contact = Setting::get('contact', []);
        $socials = Setting::get('socials', []);

        $menu = MenuItem::query()
            ->whereNull('parent_id')->where('visible', true)->orderBy('position')
            ->with(['children' => fn ($q) => $q->where('visible', true)])
            ->get()
            ->map(function (MenuItem $item) {
                $row = ['label' => $item->tr('label'), 'path' => $item->path];
                if ($item->children->isNotEmpty()) {
                    $row['children'] = $item->children
                        ->map(fn (MenuItem $c) => ['label' => $c->tr('label'), 'path' => $c->path])
                        ->values();
                }

                return $row;
            })
            ->values();

        return response()->json([
            'site' => [
                'name' => $site['name'] ?? 'RJPAMGF/ME',
                'fullName' => Lang::pick($site['fullName'] ?? null),
                'slogan' => Lang::pick($site['slogan'] ?? null),
            ],
            'contact' => [
                'address' => $contact['address'] ?? null,
                'phone' => $contact['phone'] ?? null,
                'email' => $contact['email'] ?? null,
                'whatsapp' => isset($contact['whatsapp']) ? preg_replace('/\D+/', '', (string) $contact['whatsapp']) : null,
            ],
            'socials' => collect($socials)
                ->filter(fn ($s) => ! empty($s['url']) && array_key_exists($s['network'] ?? '', config('rjpamgf.social_networks')))
                ->map(fn ($s) => [
                    'network' => $s['network'],
                    'label' => config('rjpamgf.social_networks.'.$s['network']),
                    'url' => $s['url'],
                ])
                ->values(),
            'menu' => $menu,
            'banners' => $this->banners(),
            'footer' => $this->footer(),
            'help' => ['quickExitUrl' => (Setting::get('help', [])['quickExitUrl'] ?? null) ?: config('rjpamgf.quick_exit_url')],
            'press' => [
                'name' => (Setting::get('press', [])['name'] ?? null) ?: null,
                'email' => (Setting::get('press', [])['email'] ?? null) ?: null,
                'phone' => (Setting::get('press', [])['phone'] ?? null) ?: null,
            ],
            'seo' => ['defaultImage' => Media::url(Setting::get('seo', [])['defaultImage'] ?? null)],
        ]);
    }

    /**
     * Pied de page modifiable en entier ; toutes les clés sont présentes (null ou liste vide si rien n'est saisi).
     * links vide : le site affiche les rubriques du menu ; ctaTitle null : le slogan ; logo null : le logo du site.
     *
     * @return array<string, mixed>
     */
    private function footer(): array
    {
        $f = Setting::get('footer', []);
        $link = function (mixed $item): ?array {
            $label = is_array($item) ? Lang::pick($item['label'] ?? null) : null;
            $path = is_array($item) ? trim((string) ($item['path'] ?? '')) : '';

            return $label && $path !== '' ? ['label' => $label, 'path' => $path] : null;
        };
        $links = fn (mixed $items) => array_values(array_filter(array_map($link, is_array($items) ? $items : [])));
        $copyright = Lang::pick($f['copyright'] ?? null);

        return [
            'about' => Lang::pick($f['about'] ?? null),
            'ctaTitle' => Lang::pick($f['ctaTitle'] ?? null),
            'ctaButton' => $link($f['ctaButton'] ?? null),
            'logo' => Media::url($f['logo'] ?? null),
            'linksTitle' => Lang::pick($f['linksTitle'] ?? null),
            'links' => $links($f['links'] ?? []),
            'contactTitle' => Lang::pick($f['contactTitle'] ?? null),
            'followTitle' => Lang::pick($f['followTitle'] ?? null),
            'help' => $link($f['help'] ?? null),
            'copyright' => $copyright ? str_replace(['{annee}', '{year}'], (string) now()->year, $copyright) : null,
            'legalLinks' => $links($f['legalLinks'] ?? []),
        ];
    }

    /** Images de bandeau par rubrique (toutes les clés, null si vide) + opacité du voile */
    private function banners(): array
    {
        $saved = Setting::get('banners', []);
        $out = [];
        foreach (array_keys(config('rjpamgf.banner_sections')) as $key) {
            $out[$key] = Media::url($saved[$key] ?? null);
        }
        $out['opacity'] = (int) ($saved['opacity'] ?? 20);

        return $out;
    }

    /** GET /pages?path=le-reseau/notre-histoire : page créée dans l'administration, trouvée par son adresse */
    public function pageByPath(Request $request): JsonResponse
    {
        $path = trim((string) $request->query('path', ''), "/ \t\n");
        $path = (string) preg_replace('#^(fr|en)(/|$)#', '', $path);
        $slug = Page::where('path', $path)->where('visible', true)->value('slug');
        abort_if($slug === null, 404);

        return $this->page($slug);
    }

    public function page(string $slug): JsonResponse
    {
        $page = Page::where('slug', $slug)->where('visible', true)
            ->with(['blocks' => fn ($q) => $q->where('visible', true)])
            ->firstOrFail();

        $banners = $this->banners();
        $banner = Media::url($page->banner) ?? $banners[$page->section()] ?? $banners['default'];

        return response()->json([
            'slug' => $page->slug,
            'path' => (string) $page->path,
            'hero' => [
                'eyebrow' => $page->tr('eyebrow'),
                'title' => $page->tr('title'),
                'text' => $page->tr('subtitle'),
                'image' => $banner,
            ],
            'seo' => [
                'title' => $page->tr('seo_title') ?? $page->tr('title'),
                'description' => $page->tr('seo_description'),
                'image' => Media::url($page->og_image) ?? Media::url($page->banner),
            ],
            'blocks' => $page->blocks->map(fn ($b) => [
                'id' => $b->uid,
                'type' => $b->type,
                'visible' => true,
                'data' => $this->blockData($b->type, $b->data ?? []),
            ])->values(),
        ]);
    }

    /** Données d'un bloc dans la langue demandée, avec les compléments calculés */
    private function blockData(string $type, array $data): array
    {
        $out = Lang::localize($data);
        if ($type === 'video') {
            $out['embedUrl'] = VideoLink::embedUrl($data['url'] ?? null);
        }

        return $out;
    }

    public function news(Request $request): JsonResponse
    {
        $query = News::published()->with('region');

        // Filtres facultatifs ; une valeur inconnue est ignorée (même règle que ?status sur les projets)
        $category = $request->query('category');
        if (is_string($category) && array_key_exists($category, config('rjpamgf.news_categories'))) {
            $query->where('category', $category);
        }
        $region = $request->query('region');
        if (is_string($region) && array_key_exists($region, config('rjpamgf.regions'))) {
            $query->whereHas('region', fn ($q) => $q->where('slug', $region));
        }

        $items = $query
            ->orderByDesc('date')->orderByDesc('id')
            ->limit($this->limit($request, 10))
            ->get()
            ->map(fn (News $n) => $this->newsCard($n));

        return response()->json($items->values());
    }

    public function newsShow(string $slug): JsonResponse
    {
        $n = News::published()->with(['region', 'project'])->where('slug', $slug)->firstOrFail();

        return response()->json($this->newsCard($n) + [
            'body' => $n->tr('body'),
            'project' => $n->project ? ['slug' => $n->project->slug, 'title' => $n->project->tr('title')] : null,
            'regionSlug' => $n->region?->slug,
        ]);
    }

    private function newsCard(News $n): array
    {
        return [
            'slug' => $n->slug,
            'title' => $n->tr('title'),
            'excerpt' => $n->tr('excerpt'),
            'date' => $n->date->format('Y-m-d'),
            'category' => $n->categoryLabel(),
            'region' => $n->region?->name,
            'tone' => $n->tone,
            'image' => Media::url($n->image),
        ];
    }

    public function domains(): JsonResponse
    {
        return response()->json(
            Domain::where('visible', true)->orderBy('position')->get()
                ->map(fn (Domain $d) => ['slug' => $d->slug, 'icon' => $d->icon, 'title' => $d->tr('title')])
                ->values()
        );
    }

    public function domainShow(string $slug): JsonResponse
    {
        $d = Domain::where('visible', true)->where('slug', $slug)->firstOrFail();

        return response()->json([
            'slug' => $d->slug, 'icon' => $d->icon, 'title' => $d->tr('title'), 'description' => $d->tr('description'),
        ]);
    }

    public function projects(Request $request): JsonResponse
    {
        $query = Project::where('visible', true)->orderBy('position')->orderByDesc('id');

        if ($request->boolean('featured')) {
            $query->where('featured', true);
        }
        if (in_array($request->query('status'), array_keys(config('rjpamgf.project_statuses')), true)) {
            $query->where('status', $request->query('status'));
        }

        return response()->json(
            $query->limit($this->limit($request, 50, 100))->get()
                ->map(fn (Project $p) => $this->projectCard($p))->values()
        );
    }

    public function projectShow(string $slug): JsonResponse
    {
        $p = Project::where('visible', true)->where('slug', $slug)->with('regions')->firstOrFail();

        return response()->json($this->projectCard($p) + [
            'description' => $p->tr('description'),
            'target' => $p->tr('target'),
            'results' => $p->tr('results'),
            'startDate' => $p->start_date?->format('Y-m-d'),
            'endDate' => $p->end_date?->format('Y-m-d'),
            'regions' => $p->regions->map(fn ($r) => ['slug' => $r->slug, 'name' => $r->name])->values(),
        ]);
    }

    private function projectCard(Project $p): array
    {
        return [
            'slug' => $p->slug,
            'title' => $p->tr('title'),
            'donor' => $p->donor,
            'zone' => $p->zone,
            'status' => $p->status,
            'summary' => $p->tr('summary'),
            'tone' => $p->tone,
            'image' => Media::url($p->image),
        ];
    }

    public function regions(): JsonResponse
    {
        $rows = Region::withCount(['projects' => fn ($q) => $q->where('visible', true)])->get()->keyBy('slug');

        // Toujours les 14 régions, dans l'ordre de la liste officielle
        $items = collect(config('rjpamgf.regions'))->map(fn ($name, $slug) => [
            'slug' => $slug,
            'focalPoint' => $rows[$slug]->focal_point ?? null,
            'projectsCount' => (int) ($rows[$slug]->projects_count ?? 0),
        ])->values();

        return response()->json($items);
    }

    public function regionShow(string $slug): JsonResponse
    {
        abort_unless(array_key_exists($slug, config('rjpamgf.regions')), 404);
        $r = Region::where('slug', $slug)->with(['projects' => fn ($q) => $q->where('visible', true)])->first();

        $contact = $this->focalContact($r);

        return response()->json([
            'slug' => $slug,
            'name' => config('rjpamgf.regions.'.$slug),
            'focalPoint' => $r?->focal_point,
            'focalPointPhoto' => Media::url($r?->focal_photo),
            'focalPointBio' => $r?->tr('focal_bio'),
            'focalPointPhone' => $contact['phone'],
            'focalPointEmail' => $contact['email'],
            'description' => $r?->tr('description'),
            'projects' => $r ? $r->projects->map(fn ($p) => $this->projectCard($p))->values() : [],
            'news' => $r ? News::published()->where('region_id', $r->id)->with('region')->orderByDesc('date')->limit(6)->get()
                ->map(fn ($n) => $this->newsCard($n))->values() : [],
        ]);
    }

    /** Téléphone et e-mail du point focal : null si l'affichage n'est pas autorisé */
    private function focalContact(?Region $r): array
    {
        if (! $r || ! $r->focal_show_contact) {
            return ['phone' => null, 'email' => null];
        }

        return ['phone' => $r->focal_phone ?: null, 'email' => $r->focal_email ?: null];
    }

    public function focalPoints(): JsonResponse
    {
        $rows = Region::whereNotNull('focal_point')->where('focal_point', '!=', '')->get()->keyBy('slug');

        // Ordre de la liste officielle des régions
        $items = collect(config('rjpamgf.regions'))
            ->filter(fn ($name, $slug) => isset($rows[$slug]))
            ->map(function ($name, $slug) use ($rows) {
                $r = $rows[$slug];
                $contact = $this->focalContact($r);

                return [
                    'region' => ['slug' => $slug, 'name' => $name],
                    'name' => $r->focal_point,
                    'photo' => Media::url($r->focal_photo),
                    'bio' => $r->tr('focal_bio'),
                    'phone' => $contact['phone'],
                    'email' => $contact['email'],
                ];
            })
            ->values();

        return response()->json($items);
    }

    public function policies(): JsonResponse
    {
        return response()->json(
            Policy::where('visible', true)->orderBy('position')->orderBy('id')->get()
                ->map(fn (Policy $p) => $this->policyCard($p))->values()
        );
    }

    public function policyShow(string $slug): JsonResponse
    {
        $p = Policy::where('visible', true)->where('slug', $slug)->firstOrFail();

        return response()->json($this->policyCard($p) + ['body' => $p->tr('body')]);
    }

    private function policyCard(Policy $p): array
    {
        return [
            'slug' => $p->slug,
            'icon' => $p->icon,
            'title' => $p->tr('title'),
            'summary' => $p->tr('summary'),
            'file' => Media::url($p->file),
            'updatedAt' => $p->updated_at?->format('Y-m-d'),
        ];
    }

    public function team(): JsonResponse
    {
        $regions = config('rjpamgf.regions');

        $visible = TeamGroup::where('visible', true)->orderBy('position')->orderBy('id')
            ->with(['members' => fn ($q) => $q->where('visible', true)])
            ->get();
        $slugs = $visible->pluck('slug', 'id');

        // Liste à plat dans l'ordre des rangs ; « parent » (slug) permet au site de dessiner l'arbre.
        // Un parent masqué remet le niveau au sommet.
        $groups = $visible
            ->map(fn (TeamGroup $g) => [
                'slug' => $g->slug,
                'title' => $g->tr('title'),
                'description' => $g->tr('description'),
                'parent' => $g->parent_id ? ($slugs[$g->parent_id] ?? null) : null,
                'members' => $g->members->map(fn (TeamMember $m) => [
                    'id' => $m->id,
                    'name' => $m->name,
                    'role' => $m->tr('role'),
                    'photo' => Media::url($m->photo),
                    'bio' => $m->tr('bio'),
                    'email' => $m->email ?: null,
                    'linkedin' => $m->linkedin ?: null,
                    'region' => $m->region_slug ? ($regions[$m->region_slug] ?? null) : null,
                    'lead' => $m->is_lead,
                ])->values(),
            ])
            ->values();

        return response()->json($groups);
    }

    public function partners(): JsonResponse
    {
        return response()->json(
            Partner::where('visible', true)->orderBy('position')->get()
                ->map(fn (Partner $p) => ['name' => $p->name, 'logo' => Media::url($p->logo), 'url' => $p->url ?: null])
                ->values()
        );
    }

    public function socialPosts(Request $request): JsonResponse
    {
        return response()->json(
            SocialPost::where('visible', true)->orderByDesc('date')->orderByDesc('id')
                ->limit($this->limit($request, 6))->get()
                ->map(fn (SocialPost $s) => [
                    'id' => 's'.$s->id,
                    'network' => $s->network,
                    'date' => $s->date->format('Y-m-d'),
                    'text' => $s->tr('text'),
                    'tone' => $s->tone,
                    'image' => Media::url($s->image),
                    'url' => $s->url ?: null,
                ])->values()
        );
    }
}
