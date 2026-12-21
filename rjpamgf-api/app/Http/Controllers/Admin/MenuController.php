<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(): View
    {
        return view('admin.menu.index', [
            'items' => MenuItem::whereNull('parent_id')->orderBy('position')->with('children')->get(),
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'label.fr' => ['required', 'string', 'max:100'],
            'label.en' => ['nullable', 'string', 'max:100'],
            'path' => ['nullable', 'string', 'max:191'],
            'parent_id' => ['nullable', 'integer', 'exists:menu_items,id'],
            'visible' => ['nullable', 'boolean'],
        ], ['label.fr.required' => 'Le libellé en français est obligatoire.']);

        $path = trim((string) ($data['path'] ?? ''), '/ ');
        $path = preg_replace('#^(fr|en)(/|$)#', '', $path);

        return [
            'label' => ['fr' => $data['label']['fr'], 'en' => $data['label']['en'] ?? ''],
            'path' => $path,
            'parent_id' => $data['parent_id'] ?? null,
            'visible' => $request->boolean('visible'),
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        // Deux niveaux au maximum
        if ($data['parent_id'] && MenuItem::find($data['parent_id'])?->parent_id) {
            return back()->withErrors(['parent_id' => 'Le menu ne peut avoir que deux niveaux.']);
        }
        $data['position'] = (int) MenuItem::where('parent_id', $data['parent_id'])->max('position') + 1;
        MenuItem::create($data);

        return back()->with('status', 'Entrée ajoutée au menu.');
    }

    public function update(Request $request, MenuItem $item): RedirectResponse
    {
        $data = $this->validated($request);
        unset($data['parent_id']);
        $item->update($data);

        return back()->with('status', 'Menu mis à jour.');
    }

    public function destroy(MenuItem $item): RedirectResponse
    {
        $item->delete();

        return back()->with('status', 'Entrée supprimée.');
    }

    public function move(MenuItem $item, string $direction): RedirectResponse
    {
        $ids = MenuItem::where('parent_id', $item->parent_id)->orderBy('position')->orderBy('id')->pluck('id')->all();
        $index = array_search($item->id, $ids, true);
        $swap = $direction === 'up' ? $index - 1 : $index + 1;
        if (isset($ids[$swap])) {
            [$ids[$index], $ids[$swap]] = [$ids[$swap], $ids[$index]];
        }
        foreach ($ids as $position => $id) {
            MenuItem::whereKey($id)->update(['position' => $position]);
        }

        return back();
    }
}
