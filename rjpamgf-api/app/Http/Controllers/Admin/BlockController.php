<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockRevision;
use App\Models\Page;
use App\Models\PageBlock;
use App\Support\Fields;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Blocs d'une page : modifier, déplacer, masquer, revenir à une version précédente.
 */
class BlockController extends Controller
{
    private function authorizeEditor(Request $request): void
    {
        abort_unless($request->user()->hasRole('admin', 'communication', 'traducteur'), 403, "Seuls l'administrateur, la communication et le traducteur modifient les pages.");
    }

    public function index(Request $request, Page $page): View
    {
        $this->authorizeEditor($request);

        return view('admin.blocks.index', ['page' => $page, 'blocks' => $page->blocks()->get()]);
    }

    /** Types de blocs qu'on peut ajouter : tous, sur n'importe quelle page (libellés français, ordre alphabétique) */
    public static function allowedTypes(): array
    {
        $types = array_keys(config('blocks'));
        $label = fn ($t) => Str::lower(Str::ascii(config("rjpamgf.block_types.$t", $t)));
        usort($types, fn ($a, $b) => strcmp($label($a), $label($b)));

        return $types;
    }

    /** Ajoute un bloc masqué en fin de page, puis ouvre son formulaire */
    public function store(Request $request, Page $page): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin', 'communication'), 403);
        $type = (string) $request->input('type');
        if (! in_array($type, self::allowedTypes(), true)) {
            throw ValidationException::withMessages(['type' => 'Choisissez un type de bloc.']);
        }

        $block = $page->blocks()->create([
            'uid' => $page->nextBlockUid(),
            'type' => $type,
            'position' => (int) $page->blocks()->max('position') + 1,
            'visible' => false,
            'data' => Fields::blank(config("blocks.$type")),
        ]);

        return redirect()->route('admin.blocks.edit', $block)
            ->with('status', 'Bloc ajouté. Il reste masqué tant que vous ne l\'affichez pas depuis la liste des blocs.');
    }

    /** Copie masquée placée juste après le bloc d'origine */
    public function duplicate(Request $request, PageBlock $block): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin', 'communication'), 403);
        $page = $block->page;

        PageBlock::where('page_id', $page->id)->where('position', '>', $block->position)->increment('position');
        $copy = $page->blocks()->create([
            'uid' => $page->nextBlockUid(),
            'type' => $block->type,
            'position' => $block->position + 1,
            'visible' => false,
            'data' => $block->data,
        ]);

        return redirect()->route('admin.blocks.edit', $copy)
            ->with('status', 'Bloc dupliqué. La copie reste masquée tant que vous ne l\'affichez pas.');
    }

    public function destroy(Request $request, PageBlock $block): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin', 'communication'), 403);
        $page = $block->page;
        $block->delete();

        return redirect()->route('admin.blocks.index', $page->slug)->with('status', 'Bloc supprimé.');
    }

    public function edit(Request $request, PageBlock $block): View
    {
        $this->authorizeEditor($request);

        return view('admin.blocks.edit', [
            'block' => $block,
            'fields' => config('blocks.'.$block->type, []),
            'revisions' => $block->revisions()->with('user')->limit(10)->get(),
        ]);
    }

    public function update(Request $request, PageBlock $block): RedirectResponse
    {
        $this->authorizeEditor($request);
        $fields = config('blocks.'.$block->type, []);
        $old = $block->data ?? [];

        $data = (new Fields($request, $request->user()))
            ->process($fields, (array) $request->input('data', []), $old, 'data', 'blocs');

        // Le mot mis en valeur doit figurer exactement dans le titre, dans chaque langue
        if ($block->type === 'hero') {
            $errors = [];
            foreach (['fr', 'en'] as $lang) {
                $highlight = $data['highlight'][$lang] ?? '';
                $title = $data['title'][$lang] ?? '';
                if ($highlight !== '' && $title !== '' && ! str_contains($title, $highlight)) {
                    $errors["data.highlight.$lang"] = 'Ce texte doit apparaître exactement dans le titre ('.strtoupper($lang).').';
                }
            }
            if ($errors) {
                throw ValidationException::withMessages($errors);
            }
        }

        if ($data != $old) {
            BlockRevision::create(['page_block_id' => $block->id, 'user_id' => $request->user()->id, 'data' => $old]);
            $block->update(['data' => $data]);
        }

        return back()->with('status', 'Bloc enregistré. Les modifications sont en ligne.');
    }

    public function move(Request $request, PageBlock $block, string $direction): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin', 'communication'), 403);
        $blocks = PageBlock::where('page_id', $block->page_id)->orderBy('position')->orderBy('id')->get()->values();
        $index = $blocks->search(fn ($b) => $b->id === $block->id);
        $swap = $direction === 'up' ? $index - 1 : $index + 1;

        $ids = $blocks->pluck('id')->all();
        if (isset($ids[$swap])) {
            [$ids[$index], $ids[$swap]] = [$ids[$swap], $ids[$index]];
        }
        foreach ($ids as $position => $id) {
            PageBlock::whereKey($id)->update(['position' => $position]);
        }

        return back();
    }

    public function toggle(Request $request, PageBlock $block): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin', 'communication'), 403);
        $block->update(['visible' => ! $block->visible]);

        return back()->with('status', $block->visible ? 'Bloc affiché sur le site.' : 'Bloc masqué.');
    }

    public function restore(Request $request, PageBlock $block, BlockRevision $revision): RedirectResponse
    {
        $this->authorizeEditor($request);
        abort_unless($revision->page_block_id === $block->id, 404);

        BlockRevision::create(['page_block_id' => $block->id, 'user_id' => $request->user()->id, 'data' => $block->data]);
        $block->update(['data' => $revision->data]);

        return back()->with('status', 'Version du '.$revision->created_at->format('d/m/Y à H:i').' restaurée.');
    }
}
