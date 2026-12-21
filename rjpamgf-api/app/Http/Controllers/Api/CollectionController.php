<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Association;
use App\Models\Document;
use App\Models\Domain;
use App\Models\Event;
use App\Models\News;
use App\Models\Page;
use App\Models\Policy;
use App\Models\PressArticle;
use App\Models\Project;
use App\Models\Video;
use App\Support\Lang;
use App\Support\Media;
use App\Support\VideoLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Collections du site : associations membres, agenda, documents, photos, vidéos,
 * revue de presse, offres, et la recherche.
 */
class CollectionController extends Controller
{
    private function limit(Request $request, int $default, int $max = 100): int
    {
        $limit = (int) $request->query('limit', $default);

        return max(1, min($limit ?: $default, $max));
    }

    /** { slug, name } d'une des 14 régions, ou null */
    private function region(?string $slug): ?array
    {
        $name = $slug ? config('rjpamgf.regions.'.$slug) : null;

        return $name ? ['slug' => $slug, 'name' => $name] : null;
    }

    /** Libellé traduit d'une liste fermée { clé: { fr, en } } */
    private function label(string $configKey, ?string $value): ?string
    {
        return $value ? (Lang::pick(config("rjpamgf.$configKey.$value")) ?? $value) : null;
    }

    /* ---------- Associations membres ---------- */

    public function associations(Request $request): JsonResponse
    {
        $query = Association::where('visible', true)->orderBy('position')->orderBy('id');
        $region = $request->query('region');
        if (is_string($region) && array_key_exists($region, config('rjpamgf.regions'))) {
            $query->where('region_slug', $region);
        }

        return response()->json($query->get()->map(fn (Association $a) => [
            'slug' => $a->slug,
            'name' => $a->name,
            'logo' => Media::url($a->logo),
            'region' => $this->region($a->region_slug),
            'description' => $a->tr('description'),
            'url' => $a->url ?: null,
        ])->values());
    }

    /* ---------- Agenda ---------- */

    public function events(Request $request): JsonResponse
    {
        $today = now()->toDateString();
        $ends = 'COALESCE(end_date, start_date)';
        $query = Event::online();

        if ($request->query('when') === 'past') {
            $query->whereRaw("$ends < ?", [$today])->orderByDesc('start_date')->orderByDesc('id');
        } elseif ($request->query('when') === 'upcoming') {
            $query->whereRaw("$ends >= ?", [$today])->orderBy('start_date')->orderBy('id');
        } else {
            $query->orderByDesc('start_date')->orderByDesc('id');
        }

        return response()->json(
            $query->limit($this->limit($request, 50))->get()->map(fn (Event $e) => $this->eventCard($e))->values()
        );
    }

    public function eventShow(string $slug): JsonResponse
    {
        $e = Event::online()->where('slug', $slug)->firstOrFail();

        return response()->json($this->eventCard($e) + ['body' => $e->tr('body')]);
    }

    private function eventCard(Event $e): array
    {
        return [
            'slug' => $e->slug,
            'title' => $e->tr('title'),
            'startDate' => $e->start_date->format('Y-m-d'),
            'endDate' => $e->end_date?->format('Y-m-d'),
            'time' => $e->time ?: null,
            'place' => $e->place ?: null,
            'region' => $this->region($e->region_slug),
            'summary' => $e->tr('summary'),
            'image' => Media::url($e->image),
            'tone' => $e->tone,
            'registrationUrl' => $e->registration_url ?: null,
        ];
    }

    /* ---------- Documents ---------- */

    public function documents(Request $request): JsonResponse
    {
        $query = Document::where('visible', true)->orderBy('position')->orderByDesc('date')->orderByDesc('id');
        $type = $request->query('type');
        if (is_string($type) && array_key_exists($type, config('rjpamgf.document_types'))) {
            $query->where('type', $type);
        }

        return response()->json($query->limit($this->limit($request, 100, 200))->get()->map(fn (Document $d) => [
            'slug' => $d->slug,
            'title' => $d->tr('title'),
            'type' => $d->type,
            'typeLabel' => $this->label('document_types', $d->type),
            'date' => $d->date?->format('Y-m-d'),
            'summary' => $d->tr('summary'),
            'file' => Media::url($d->file),
            'size' => $this->fileSize($d->file),
            'cover' => Media::url($d->cover),
        ])->values());
    }

    private function fileSize(?string $path): int
    {
        try {
            return $path && Storage::disk('public')->exists($path) ? (int) Storage::disk('public')->size($path) : 0;
        } catch (\Throwable) {
            return 0;
        }
    }

    /* ---------- Photos ---------- */

    public function albums(): JsonResponse
    {
        return response()->json(
            Album::where('visible', true)->orderBy('position')->orderByDesc('date')->orderByDesc('id')->get()
                ->map(function (Album $a) {
                    $photos = $a->photoList();

                    return [
                        'slug' => $a->slug,
                        'title' => $a->tr('title'),
                        'date' => $a->date?->format('Y-m-d'),
                        'cover' => Media::url($a->cover) ?? Media::url($photos[0]['image'] ?? null),
                        'count' => count($photos),
                    ];
                })->values()
        );
    }

    public function albumShow(string $slug): JsonResponse
    {
        $a = Album::where('visible', true)->where('slug', $slug)->firstOrFail();

        return response()->json([
            'slug' => $a->slug,
            'title' => $a->tr('title'),
            'date' => $a->date?->format('Y-m-d'),
            'description' => $a->tr('description'),
            'photos' => collect($a->photoList())->map(fn ($p) => [
                'image' => Media::url($p['image']),
                'caption' => Lang::pick($p['caption'] ?? null),
            ])->values(),
        ]);
    }

    /* ---------- Vidéos ---------- */

    public function videos(Request $request): JsonResponse
    {
        return response()->json(
            Video::where('visible', true)->orderBy('position')->orderByDesc('date')->orderByDesc('id')
                ->limit($this->limit($request, 50))->get()
                ->map(fn (Video $v) => [
                    'id' => $v->id,
                    'title' => $v->tr('title'),
                    'date' => $v->date?->format('Y-m-d'),
                    'description' => $v->tr('description'),
                    'url' => $v->url,
                    // Fichier téléversé : prioritaire sur le lien YouTube / Vimeo
                    'file' => Media::url($v->file),
                    'embedUrl' => $v->file ? null : VideoLink::embedUrl($v->url),
                    'thumbnail' => $v->poster ? Media::url($v->poster) : ($v->file ? null : VideoLink::thumbnail($v->url)),
                ])->filter(fn (array $v) => $v['file'] || $v['embedUrl'])->values()
        );
    }

    /* ---------- Revue de presse ---------- */

    public function pressArticles(Request $request): JsonResponse
    {
        return response()->json(
            PressArticle::where('visible', true)->orderBy('position')->orderByDesc('date')->orderByDesc('id')
                ->limit($this->limit($request, 50))->get()
                ->map(fn (PressArticle $p) => [
                    'id' => $p->id,
                    'title' => $p->tr('title'),
                    'media' => $p->media ?: null,
                    'date' => $p->date?->format('Y-m-d'),
                    'url' => $p->url,
                ])->values()
        );
    }

    /* ---------- Recherche ---------- */

    /**
     * Cherche dans les titres et résumés (langue demandée + français).
     * Volume de contenu modeste : comparaison en PHP, sans accents ni majuscules.
     */
    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }
        $needle = $this->fold($q);
        $lang = Lang::current();
        $results = [];

        $add = function (string $type, $item, array $titleFields, array $textFields, string $path, $date) use (&$results, $needle, $lang) {
            $titleHit = false;
            $textHit = false;
            foreach ($titleFields as $value) {
                foreach ($this->variants($value, $lang) as $text) {
                    $titleHit = $titleHit || str_contains($this->fold($text), $needle);
                }
            }
            foreach ($textFields as $value) {
                foreach ($this->variants($value, $lang) as $text) {
                    $textHit = $textHit || str_contains($this->fold($text), $needle);
                }
            }
            if (! $titleHit && ! $textHit) {
                return;
            }
            $excerpt = null;
            foreach ($textFields as $value) {
                $excerpt ??= Lang::pick($value, $lang);
            }
            $results[] = [
                'type' => $type,
                'title' => Lang::pick($titleFields[0], $lang) ?? '',
                'excerpt' => $excerpt ? Str::limit($excerpt, 220) : null,
                'path' => $path,
                'date' => $date ? $date->format('Y-m-d') : null,
                '_title' => $titleHit,
            ];
        };

        foreach (News::published()->get() as $n) {
            $add('news', $n, [$n->title], [$n->excerpt], 'actualites/'.$n->slug, $n->date);
        }
        foreach (Project::where('visible', true)->get() as $p) {
            $add('project', $p, [$p->title], [$p->summary], 'nos-actions/projets/'.$p->slug, $p->start_date);
        }
        foreach (Domain::where('visible', true)->get() as $d) {
            $add('domain', $d, [$d->title], [$d->description], 'nos-actions/domaines/'.$d->slug, null);
        }
        foreach (Policy::where('visible', true)->get() as $p) {
            $add('policy', $p, [$p->title], [$p->summary], 'le-reseau/nos-politiques/'.$p->slug, $p->updated_at);
        }
        foreach (Page::where('visible', true)->get() as $p) {
            $add('page', $p, [$p->title], [$p->subtitle, $p->seo_description], (string) $p->path, null);
        }
        foreach (Document::where('visible', true)->get() as $d) {
            $add('document', $d, [$d->title], [$d->summary], 'ressources/documents', $d->date);
        }
        foreach (Event::online()->get() as $e) {
            $add('event', $e, [$e->title], [$e->summary], 'actualites/agenda/'.$e->slug, $e->start_date);
        }

        // Titre d'abord, puis date décroissante (sans date en dernier)
        usort($results, fn ($a, $b) => [$b['_title'], $b['date'] ?? ''] <=> [$a['_title'], $a['date'] ?? '']);

        $limit = $this->limit($request, 30, 100);

        return response()->json(array_map(function ($r) {
            unset($r['_title']);

            return $r;
        }, array_slice($results, 0, $limit)));
    }

    /** Texte en minuscules sans accents */
    private function fold(string $text): string
    {
        return Str::lower(Str::ascii($text));
    }

    /** Textes à comparer : langue demandée et français */
    private function variants(mixed $value, string $lang): array
    {
        if (! is_array($value)) {
            return $value === null ? [] : [(string) $value];
        }

        return array_values(array_unique(array_filter([(string) ($value[$lang] ?? ''), (string) ($value['fr'] ?? '')])));
    }
}
