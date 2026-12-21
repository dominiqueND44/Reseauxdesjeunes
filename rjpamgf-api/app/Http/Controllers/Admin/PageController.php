<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Support\Fields;
use App\Support\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * « Pages du site » : liste, création, réglages (bandeau, référencement), masquage, suppression.
 * Les blocs d'une page se gèrent dans BlockController.
 */
class PageController extends Controller
{
    private function canEdit(Request $request): void
    {
        abort_unless($request->user()->hasRole('admin', 'communication', 'traducteur'), 403);
    }

    private function canManage(Request $request): void
    {
        abort_unless($request->user()->hasRole('admin', 'communication'), 403, "Seuls l'administrateur et la communication créent, masquent ou suppriment des pages.");
    }

    /** Champs du formulaire ; adresse et slug figés pour les pages prévues par le site */
    public static function fields(?Page $page = null): array
    {
        $locked = $page?->system === true;

        return [
            ['name' => 'title', 'type' => 'trans', 'label' => 'Titre (bandeau)', 'required' => true],
            ['name' => 'path', 'type' => 'path', 'label' => 'Adresse sur le site', 'readonly' => $locked,
                'help' => $locked ? 'Page prévue par le site : son adresse ne peut pas changer.' : 'Ex. le-reseau/notre-histoire. Sans /fr ni /en.'],
            ['name' => 'slug', 'type' => 'slug', 'label' => 'Identifiant (slug)', 'readonly' => $locked,
                'help' => $locked ? 'Identifiant utilisé par le site.' : 'Laisser vide : créé à partir du titre.'],
            ['name' => 'eyebrow', 'type' => 'trans', 'label' => 'Surtitre du bandeau'],
            ['name' => 'subtitle', 'type' => 'trans_area', 'label' => 'Texte sous le titre'],
            ['name' => 'banner', 'type' => 'image', 'label' => 'Image de fond du bandeau', 'consent' => true,
                'help' => "Facultatif : sinon, l'image de la rubrique ou l'image par défaut (Réglages)."],
            ['name' => 'seo', 'type' => 'group', 'label' => 'Référencement et partage', 'fields' => [
                ['name' => 'seo_title', 'type' => 'trans', 'label' => "Titre dans l'onglet et les moteurs de recherche", 'help' => 'Vide : le titre du bandeau.'],
                ['name' => 'seo_description', 'type' => 'trans_area', 'label' => 'Description pour les moteurs de recherche'],
                ['name' => 'og_image', 'type' => 'image', 'label' => 'Image de partage', 'help' => "Vide : l'image du bandeau. Format 1200 x 630 px conseillé."],
            ]],
            ['name' => 'visible', 'type' => 'checkbox', 'label' => 'Page en ligne', 'default' => true],
        ];
    }

    private function values(Page $page): array
    {
        return [
            'title' => $page->title, 'path' => $page->path, 'slug' => $page->slug,
            'eyebrow' => $page->eyebrow, 'subtitle' => $page->subtitle, 'banner' => $page->banner,
            'seo' => ['seo_title' => $page->seo_title, 'seo_description' => $page->seo_description, 'og_image' => $page->og_image],
            'visible' => $page->exists ? $page->visible : true,
        ];
    }

    public function index(Request $request): View
    {
        $this->canEdit($request);
        $q = trim((string) $request->query('q'));
        $pages = Page::withCount('blocks')
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('slug', 'like', "%$q%")->orWhere('path', 'like', "%$q%")->orWhere('title', 'like', "%$q%")))
            ->orderByRaw("CASE WHEN slug = 'accueil' THEN 0 ELSE 1 END")->orderBy('path')
            ->get();

        return view('admin.pages.index', compact('pages'));
    }

    public function create(Request $request): View
    {
        $this->canManage($request);
        $page = new Page(['visible' => true]);

        return view('admin.pages.form', ['page' => $page, 'fields' => self::fields($page), 'values' => $this->values($page)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->canManage($request);
        $page = new Page(['system' => false]);
        $this->save($request, $page);

        return redirect()->route('admin.blocks.index', $page->slug)->with('status', 'Page créée. Ajoutez-lui des blocs.');
    }

    public function edit(Request $request, Page $page): View
    {
        $this->canEdit($request);

        return view('admin.pages.form', ['page' => $page, 'fields' => self::fields($page), 'values' => $this->values($page)]);
    }

    public function update(Request $request, Page $page): RedirectResponse
    {
        $this->canEdit($request);
        $this->save($request, $page);

        return back()->with('status', 'Page enregistrée.');
    }

    public function toggle(Request $request, Page $page): RedirectResponse
    {
        $this->canManage($request);
        $page->update(['visible' => ! $page->visible]);

        return back()->with('status', $page->visible ? 'Page remise en ligne.' : 'Page masquée : elle renvoie « page introuvable » sur le site.');
    }

    public function destroy(Request $request, Page $page): RedirectResponse
    {
        $this->canManage($request);
        if ($page->system) {
            return back()->withErrors(['page' => 'Cette page est prévue par le site : elle ne peut pas être supprimée. Vous pouvez la masquer.']);
        }
        Media::delete($page->banner);
        Media::delete($page->og_image);
        $page->delete();

        return redirect()->route('admin.pages.index')->with('status', 'Page supprimée.');
    }

    private function save(Request $request, Page $page): void
    {
        $old = $this->values($page);
        $data = (new Fields($request, $request->user()))->process(self::fields($page), $request->all(), $old, '', 'pages');

        // Pages prévues par le site : adresse et slug figés ; le traducteur ne masque pas une page
        $path = $page->system ? $page->path : ($data['path'] ?? '');
        $slug = $page->system ? $page->slug : ($data['slug'] ?: Str::slug($data['title']['fr'] ?: 'page'));
        $errors = [];
        if (! $page->system && $path === '') {
            $errors['path'] = "Indiquez l'adresse de la page sur le site.";
        }
        if (! $page->system && Page::where('path', $path)->whereKeyNot($page->getKey() ?? 0)->exists()) {
            $errors['path'] = 'Une autre page utilise déjà cette adresse.';
        }
        if (! $page->system && Page::where('slug', $slug)->whereKeyNot($page->getKey() ?? 0)->exists()) {
            $errors['slug'] = 'Une autre page utilise déjà cet identifiant.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        foreach (['banner' => $data['banner'], 'og_image' => $data['seo']['og_image']] as $col => $new) {
            if ($page->exists && $page->{$col} && $page->{$col} !== $new) {
                Media::delete($page->{$col});
            }
        }

        $page->fill([
            'slug' => $slug,
            'path' => $path,
            'title' => $data['title'],
            'eyebrow' => $data['eyebrow'],
            'subtitle' => $data['subtitle'],
            'banner' => $data['banner'],
            'seo_title' => $data['seo']['seo_title'],
            'seo_description' => $data['seo']['seo_description'],
            'og_image' => $data['seo']['og_image'],
            'visible' => $request->user()->hasRole('traducteur') && $page->exists ? $page->visible : $data['visible'],
        ])->save();
    }
}
