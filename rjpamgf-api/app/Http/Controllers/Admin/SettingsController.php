<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Fields;
use App\Support\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Pied de page du site, modifiable en entier. Les coordonnées et les réseaux sociaux
     * viennent des groupes « Coordonnées » et « Réseaux sociaux ».
     *
     * @return list<array<string, mixed>>
     */
    public static function footerFields(): array
    {
        $link = [
            ['name' => 'label', 'type' => 'trans', 'label' => 'Texte du lien', 'required' => true],
            ['name' => 'path', 'type' => 'text', 'label' => 'Adresse', 'required' => true, 'help' => 'Page du site sans /fr ni /en (ex. contact), ou lien complet (https://...).'],
        ];

        return [
            ['name' => 'ctaTitle', 'type' => 'trans', 'label' => 'Phrase du bandeau en haut du pied de page', 'help' => 'Vide : le slogan du site.'],
            ['name' => 'ctaButton', 'type' => 'group', 'label' => 'Bouton du bandeau', 'optional' => true, 'fields' => $link],
            ['name' => 'logo', 'type' => 'image', 'label' => 'Logo du pied de page', 'help' => 'Vide : le logo du Réseau. PNG ou SVG sur fond transparent conseillé.'],
            ['name' => 'about', 'type' => 'trans_area', 'label' => 'Présentation courte du Réseau'],
            ['name' => 'linksTitle', 'type' => 'trans', 'label' => 'Titre de la colonne des liens'],
            ['name' => 'links', 'type' => 'repeater', 'label' => 'Liens rapides', 'min' => 0, 'max' => 12, 'help' => 'Aucun lien : les rubriques du menu du site sont affichées.', 'fields' => $link],
            ['name' => 'contactTitle', 'type' => 'trans', 'label' => 'Titre de la colonne des coordonnées'],
            ['name' => 'followTitle', 'type' => 'trans', 'label' => 'Titre de la colonne des réseaux sociaux'],
            ['name' => 'help', 'type' => 'group', 'label' => 'Encart « Besoin d\'aide ? »', 'optional' => true, 'fields' => $link],
            ['name' => 'copyright', 'type' => 'trans', 'label' => 'Mention en bas de page', 'help' => '{annee} est remplacé par l\'année en cours. Ex. © {annee} RJPAMGF/ME. Tous droits réservés.'],
            ['name' => 'legalLinks', 'type' => 'repeater', 'label' => 'Liens en bas de page (mentions légales...)', 'min' => 0, 'max' => 8, 'fields' => $link],
        ];
    }

    public static function fields(): array
    {
        $socials = collect(config('rjpamgf.social_networks'))
            ->map(fn ($label, $network) => ['name' => $network, 'type' => 'url', 'label' => $label])
            ->values()->all();

        $banners = collect(config('rjpamgf.banner_sections'))
            ->map(fn ($label, $key) => ['name' => $key, 'type' => 'image', 'label' => $label])
            ->values()->all();

        return [
            ['name' => 'site', 'type' => 'group', 'label' => 'Site', 'fields' => [
                ['name' => 'name', 'type' => 'text', 'label' => 'Nom court', 'required' => true],
                ['name' => 'fullName', 'type' => 'trans', 'label' => 'Nom complet', 'required' => true],
                ['name' => 'slogan', 'type' => 'trans', 'label' => 'Slogan', 'required' => true],
            ]],
            ['name' => 'contact', 'type' => 'group', 'label' => 'Coordonnées', 'fields' => [
                ['name' => 'address', 'type' => 'text', 'label' => 'Adresse'],
                ['name' => 'phone', 'type' => 'text', 'label' => 'Téléphone affiché', 'help' => 'Ex. +221 77 579 01 19'],
                ['name' => 'email', 'type' => 'email', 'label' => 'E-mail'],
                ['name' => 'whatsapp', 'type' => 'text', 'label' => 'WhatsApp', 'help' => 'Format international, chiffres seulement : 221775790119'],
            ]],
            ['name' => 'socials', 'type' => 'group', 'label' => 'Réseaux sociaux (laisser vide pour masquer)', 'fields' => $socials],
            ['name' => 'banners', 'type' => 'group', 'label' => 'Images des bandeaux', 'fields' => array_merge($banners, [
                ['name' => 'opacity', 'type' => 'number', 'label' => 'Opacité du voile sur les images (en %)', 'required' => true, 'default' => 20, 'min' => 5, 'max' => 60, 'help' => 'Entre 5 et 60. Plus le chiffre est élevé, plus le texte du bandeau ressort.'],
            ])],
            ['name' => 'footer', 'type' => 'group', 'label' => 'Pied de page', 'fields' => self::footerFields()],
            ['name' => 'help', 'type' => 'group', 'label' => "Sortie rapide (page « Besoin d'aide »)", 'fields' => [
                ['name' => 'quickExitUrl', 'type' => 'url', 'label' => 'Page neutre ouverte par le bouton « Sortie rapide »', 'help' => 'Vide : '.config('rjpamgf.quick_exit_url')],
            ]],
            ['name' => 'press', 'type' => 'group', 'label' => 'Contact presse', 'fields' => [
                ['name' => 'name', 'type' => 'text', 'label' => 'Nom'],
                ['name' => 'email', 'type' => 'email', 'label' => 'E-mail'],
                ['name' => 'phone', 'type' => 'text', 'label' => 'Téléphone'],
            ]],
            ['name' => 'seo', 'type' => 'group', 'label' => 'Référencement', 'fields' => [
                ['name' => 'defaultImage', 'type' => 'image', 'label' => 'Image de partage par défaut', 'help' => 'Affichée quand une page est partagée sur les réseaux sociaux. Format 1200 x 630 px conseillé.'],
            ]],
        ];
    }

    private function current(): array
    {
        $socials = collect(Setting::get('socials', []))->pluck('url', 'network')->all();

        return [
            'site' => Setting::get('site', []),
            'contact' => Setting::get('contact', []),
            'socials' => $socials,
            'banners' => Setting::get('banners', []),
            'footer' => Setting::get('footer', []),
            'help' => Setting::get('help', []),
            'press' => Setting::get('press', []),
            'seo' => Setting::get('seo', []),
        ];
    }

    public function edit(): View
    {
        return view('admin.settings.edit', ['fields' => self::fields(), 'values' => $this->current()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $old = $this->current();
        $data = (new Fields($request, $request->user()))
            ->process(self::fields(), $request->all(), $old, '', 'reglages');

        if (! empty($data['contact']['whatsapp'])) {
            $data['contact']['whatsapp'] = preg_replace('/\D+/', '', $data['contact']['whatsapp']);
        }

        Setting::put('site', $data['site']);
        Setting::put('contact', $data['contact']);
        Setting::put('socials', collect($data['socials'])
            ->filter()
            ->map(fn ($url, $network) => ['network' => $network, 'url' => $url])
            ->values()->all());

        foreach (['banners', 'footer', 'help', 'press', 'seo'] as $key) {
            Setting::put($key, $data[$key]);
        }

        // Images remplacées ou retirées : suppression de l'ancien fichier
        foreach (['banners' => array_keys(config('rjpamgf.banner_sections')), 'seo' => ['defaultImage'], 'footer' => ['logo']] as $group => $keys) {
            foreach ($keys as $key) {
                $before = $old[$group][$key] ?? null;
                if ($before && $before !== ($data[$group][$key] ?? null)) {
                    Media::delete($before);
                }
            }
        }

        return back()->with('status', 'Réglages enregistrés.');
    }
}
