<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Region;
use App\Support\Fields;
use App\Support\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Gestion générique des contenus déclarés dans config/admin_resources.php.
 */
class ResourceController extends Controller
{
    private function config(Request $request, string $resource): array
    {
        $config = config("admin_resources.$resource");
        abort_unless($config, 404);
        abort_unless($request->user()->hasRole(...$config['roles']), 403, "Vous n'avez pas accès à cette rubrique.");

        return $config + ['key' => $resource, 'creatable' => true, 'deletable' => true];
    }

    private function query(Request $request, array $config): Builder
    {
        /** @var class-string<Model> $model */
        $model = $config['model'];
        $query = $model::query();

        // Un point focal ne voit que les actualités de sa région
        $user = $request->user();
        if ($config['key'] === 'news' && $user->hasRole('point_focal')) {
            $regionId = Region::where('slug', $user->region_slug)->value('id');
            $query->where('region_id', $regionId ?? 0);
        }

        return $query;
    }

    private function find(Request $request, array $config, int $id): Model
    {
        return $this->query($request, $config)->findOrFail($id);
    }

    public function index(Request $request, string $resource): View
    {
        $config = $this->config($request, $resource);
        $query = $this->query($request, $config);

        if ($q = trim((string) $request->query('q'))) {
            $titleField = $config['title_field'];
            $query->where(fn ($w) => $w->where($titleField, 'like', "%$q%")
                ->when(in_array('slug', array_column($config['fields'], 'name'), true), fn ($w2) => $w2->orWhere('slug', 'like', "%$q%")));
        }
        if ($config['key'] === 'news' && $request->filled('statut')) {
            $query->where('status', $request->query('statut'));
        }

        [$col, $dir] = $config['order'];
        $with = $config['with'] ?? ($config['key'] === 'news' ? ['region'] : []);

        // Arbre (organigramme) : tous les niveaux sur une page, chaque parent suivi de ses enfants
        if (! empty($config['tree'])) {
            $all = $query->orderBy('position')->orderBy('id')->with($with)->withCount($config['counts'] ?? [])->get();
            $rows = $this->treeOrder($all);
            $items = new LengthAwarePaginator($rows, $rows->count(), max(1, $rows->count()), 1, ['path' => $request->url()]);

            return view('admin.resource.index', compact('config', 'items'));
        }

        // Classement par groupe (ex. membres rangés par niveau de l'organigramme, dans l'ordre des niveaux)
        if ($scope = $config['sort_scope'] ?? null) {
            $parentModel = $config['sort_scope_model'];
            $parentTable = (new $parentModel)->getTable();
            $table = (new $config['model'])->getTable();
            $query->orderBy($parentModel::select('position')->whereColumn("$parentTable.id", "$table.$scope"))->orderBy($scope);
        }

        $items = $query->orderBy($col, $dir)->orderByDesc('id')
            ->with($with)
            ->withCount($config['counts'] ?? [])
            ->paginate(25)->withQueryString();

        return view('admin.resource.index', compact('config', 'items'));
    }

    public function create(Request $request, string $resource): View
    {
        $config = $this->config($request, $resource);
        abort_unless($config['creatable'], 404);

        /** @var Model $item */
        $item = new $config['model'];
        foreach ($config['fields'] as $f) {
            if (array_key_exists('default', $f)) {
                $item->setAttribute($f['name'], $f['default']);
            }
        }
        if ($config['key'] === 'news') {
            $item->date = now();
            $item->status = $request->user()->canPublish() ? 'published' : 'pending';
            $item->category = 'terrain';
            $item->tone = 'green';
        }
        if (in_array($config['key'], ['projects', 'social_posts'], true)) {
            $item->tone = 'green';
            $item->date ??= now();
        }

        return view('admin.resource.form', ['config' => $config, 'item' => $item, 'values' => $this->values($config, $item)]);
    }

    public function store(Request $request, string $resource): RedirectResponse
    {
        $config = $this->config($request, $resource);
        abort_unless($config['creatable'], 404);
        $item = new $config['model'];
        $this->save($request, $config, $item);

        return redirect()->route('admin.resource.edit', [$resource, $item->id])->with('status', 'Enregistré.');
    }

    public function edit(Request $request, string $resource, int $id): View
    {
        $config = $this->config($request, $resource);
        $item = $this->find($request, $config, $id);

        return view('admin.resource.form', ['config' => $config, 'item' => $item, 'values' => $this->values($config, $item)]);
    }

    public function update(Request $request, string $resource, int $id): RedirectResponse
    {
        $config = $this->config($request, $resource);
        $item = $this->find($request, $config, $id);
        $this->save($request, $config, $item);

        return back()->with('status', 'Modifications enregistrées.');
    }

    public function destroy(Request $request, string $resource, int $id): RedirectResponse
    {
        $config = $this->config($request, $resource);
        abort_unless($config['deletable'], 404);
        abort_if($request->user()->hasRole('traducteur'), 403);
        $item = $this->find($request, $config, $id);

        foreach ($config['fields'] as $f) {
            if (in_array($f['type'], ['image', 'file', 'video'], true)) {
                Media::delete($item->getAttribute($f['name']));
            }
        }
        $item->delete();

        return redirect()->route('admin.resource.index', $resource)->with('status', 'Supprimé.');
    }

    public function move(Request $request, string $resource, int $id, string $direction): RedirectResponse
    {
        $config = $this->config($request, $resource);
        abort_unless($config['sortable'], 404);
        $model = $config['model'];

        // Renumérote puis échange avec le voisin (dans le même groupe si la liste est classée par groupe)
        $scope = $config['sort_scope'] ?? (! empty($config['tree']) ? 'parent_id' : null);
        $siblings = $model::query();
        if ($scope) {
            $scopeValue = $model::whereKey($id)->value($scope);
            $siblings->where(fn ($q) => $scopeValue === null ? $q->whereNull($scope) : $q->where($scope, $scopeValue));
        }
        $ids = $siblings->orderBy('position')->orderBy('id')->pluck('id')->all();
        $index = array_search($id, $ids, true);
        abort_if($index === false, 404);
        $swap = $direction === 'up' ? $index - 1 : $index + 1;
        if (isset($ids[$swap])) {
            [$ids[$index], $ids[$swap]] = [$ids[$swap], $ids[$index]];
        }
        foreach ($ids as $position => $rowId) {
            $model::whereKey($rowId)->update(['position' => $position]);
        }

        return back();
    }

    /**
     * Parcours en profondeur : chaque élément est suivi de ses enfants, avec sa profondeur (tree_depth).
     * Un rattachement impossible (parent masqué ou boucle) remet l'élément à la racine.
     *
     * @param  Collection<int, Model>  $all
     * @return Collection<int, Model>
     */
    private function treeOrder(Collection $all): Collection
    {
        $ids = $all->pluck('id')->all();
        $byParent = $all->groupBy(fn ($m) => in_array($m->parent_id, $ids, true) ? $m->parent_id : 0);
        $out = collect();
        $seen = [];
        $walk = function (int $parentId, int $depth) use (&$walk, $byParent, $out, &$seen) {
            foreach ($byParent->get($parentId, []) as $m) {
                if (isset($seen[$m->id])) {
                    continue;
                }
                $seen[$m->id] = true;
                $m->setAttribute('tree_depth', $depth);
                $out->push($m);
                $walk($m->id, $depth + 1);
            }
        };
        $walk(0, 0);
        // Éléments pris dans une boucle : affichés à la racine pour pouvoir les corriger
        foreach ($all as $m) {
            if (! isset($seen[$m->id])) {
                $m->setAttribute('tree_depth', 0);
                $out->push($m);
            }
        }

        return $out;
    }

    /** Valeurs actuelles pour le formulaire */
    private function values(array $config, Model $item): array
    {
        $values = [];
        foreach ($config['fields'] as $f) {
            $name = $f['name'];
            $values[$name] = match ($f['type']) {
                'belongs_to_many' => $item->exists ? $item->{$name}()->pluck($item->{$name}()->getRelated()->getTable().'.id')->all() : [],
                'date' => $item->getAttribute($name)?->format('Y-m-d'),
                default => $item->getAttribute($name),
            };
        }

        return $values;
    }

    private function save(Request $request, array $config, Model $item): void
    {
        $user = $request->user();
        $folder = Str::of($config['key'])->replace('_', '-')->toString();

        $processor = new Fields($request, $user);
        $data = $processor->process($config['fields'], $request->all(), $this->values($config, $item), '', $folder);

        // Au moins un des champs listés doit être rempli (ex. vidéo : fichier ou lien)
        if ($requireOne = $config['require_one'] ?? null) {
            $filled = array_filter($requireOne['fields'], fn (string $name) => ! empty($data[$name]));
            if ($filled === []) {
                throw ValidationException::withMessages([$requireOne['fields'][0] => $requireOne['message']]);
            }
        }

        // Relations multiples enregistrées après le modèle
        $sync = [];
        foreach ($config['fields'] as $f) {
            if ($f['type'] === 'belongs_to_many') {
                $sync[$f['name']] = $data[$f['name']];
                unset($data[$f['name']]);
            }
        }

        // Adresse (slug) unique, créée depuis le titre si vide
        if (array_key_exists('slug', $data)) {
            $base = $data['slug'] ?: Str::slug(is_array($data[$config['title_field']] ?? null) ? $data[$config['title_field']]['fr'] : ($data[$config['title_field']] ?? 'element'));
            $slug = $base ?: 'element';
            $n = 2;
            while ($item->newQuery()->where('slug', $slug)->when($item->exists, fn ($q) => $q->whereKeyNot($item->getKey()))->exists()) {
                $slug = $base.'-'.$n++;
            }
            $data['slug'] = $slug;
        }

        if ($config['key'] === 'news') {
            // Rédacteurs et points focaux : la publication passe par la validation
            if (! $user->canPublish() && ($data['status'] ?? null) === 'published') {
                $data['status'] = $item->exists && $item->status === 'published' ? 'published' : 'pending';
            }
            if ($user->hasRole('point_focal')) {
                $data['region_id'] = Region::where('slug', $user->region_slug)->value('id');
            }
            if (! $item->exists) {
                $data['author_id'] = $user->id;
            }
        }

        // Remplacement d'image : supprime l'ancien fichier
        foreach ($config['fields'] as $f) {
            if (in_array($f['type'], ['image', 'file', 'video'], true) && $item->exists && $item->getAttribute($f['name']) !== ($data[$f['name']] ?? null)) {
                Media::delete($item->getAttribute($f['name']));
            }
        }

        // Arbre : un élément ne peut pas être rattaché à lui-même ni à l'un de ses descendants
        if (! empty($config['tree']) && $item->exists && ! empty($data['parent_id'])) {
            $cursor = (int) $data['parent_id'];
            $guard = 0;
            while ($cursor && $guard++ < 100) {
                if ($cursor === (int) $item->getKey()) {
                    throw ValidationException::withMessages(['parent_id' => 'Ce niveau ne peut pas être rattaché à lui-même ni à un de ses sous-niveaux.']);
                }
                $cursor = (int) ($config['model'])::whereKey($cursor)->value('parent_id');
            }
        }

        if ($config['sortable'] && ! $item->exists) {
            $data['position'] = ($config['model'])::max('position') + 1;
        }

        $item->fill($data)->save();

        foreach ($sync as $relation => $ids) {
            $item->{$relation}()->sync($ids);
        }
    }
}
