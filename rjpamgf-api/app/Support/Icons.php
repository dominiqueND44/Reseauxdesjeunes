<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Jeu d'icônes de l'administration.
 * Les tracés du site sont repris à l'identique du composant React (src/components/ui/Icon.jsx) :
 * trait 24 x 24, épaisseur 1.9, extrémités arrondies. Les icônes propres à l'administration
 * sont dessinées dans le même style.
 */
class Icons
{
    /** Icônes au trait */
    private const PATHS = [
        // Site public
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'arrowUp' => '<path d="M12 19V5M6 11l6-6 6 6"/>',
        'chevron' => '<path d="M6 9l6 6 6-6"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'close' => '<path d="M6 6l12 12M18 6L6 18"/>',
        'people' => '<circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2.4"/><path d="M3.5 19c.6-3.2 2.8-5 5.5-5s4.9 1.8 5.5 5M14.5 14.6c.8-.4 1.6-.6 2.5-.6 2.2 0 3.8 1.5 4.3 4"/>',
        'balance' => '<path d="M12 4v16M7 20h10M5 7h14"/><path d="M5 7l-2.5 6a2.5 2.5 0 005 0L5 7zM19 7l-2.5 6a2.5 2.5 0 005 0L19 7z"/>',
        'heart' => '<path d="M12 20s-7.5-4.6-7.5-10A4.3 4.3 0 0112 7.4 4.3 4.3 0 0119.5 10c0 5.4-7.5 10-7.5 10z"/>',
        'calendar' => '<rect x="3.5" y="5" width="17" height="15" rx="3"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
        'shield' => '<path d="M12 3l7 3v5.5c0 4.3-3 7.6-7 9.5-4-1.9-7-5.2-7-9.5V6l7-3z"/><path d="M9 12l2 2 4-4"/>',
        'spark' => '<path d="M12 3l2.2 5.6L20 11l-5.8 2.4L12 19l-2.2-5.6L4 11l5.8-2.4L12 3z"/>',
        'hand' => '<path d="M8 12V6.5a1.5 1.5 0 013 0V11M11 10.5V5a1.5 1.5 0 013 0v5.5M14 10.5V7a1.5 1.5 0 013 0v6c0 4-2.5 7-6 7-2.6 0-4.3-1.4-5.6-3.6L4 13.6a1.4 1.4 0 012.3-1.5L8 14"/>',
        'megaphone' => '<path d="M4 10v4a1 1 0 001 1h2l7 4V5L7 9H5a1 1 0 00-1 1z"/><path d="M18 9a4 4 0 010 6M7.5 15l1 4.5"/>',
        'home' => '<path d="M4 11l8-7 8 7"/><path d="M6 9.5V20h12V9.5M10 20v-5h4v5"/>',
        'book' => '<path d="M4 5.5A2.5 2.5 0 016.5 3H20v15H6.5A2.5 2.5 0 004 20.5v-15z"/><path d="M4 20.5A2.5 2.5 0 016.5 18H20v3H6.5"/>',
        'umbrella' => '<path d="M3 12a9 9 0 0118 0H3z"/><path d="M12 12v6a2 2 0 004 0"/>',
        'flag' => '<path d="M5 21V4M5 4h11l-2 4 2 4H5"/>',
        'mind' => '<path d="M9 20v-3.2A6.5 6.5 0 1118 11l1.5 3H18v2a2 2 0 01-2 2h-1v2"/><path d="M10 9.5a2 2 0 013.5-1.3 2 2 0 011.5 3.3"/>',
        'phone' => '<path d="M5 4h3.5l1.8 4.5-2.3 1.4a11 11 0 006.1 6.1l1.4-2.3L20 15.5V19a1 1 0 01-1 1A16 16 0 014 5a1 1 0 011-1z"/>',
        'mail' => '<rect x="3" y="5.5" width="18" height="13" rx="2.5"/><path d="M4 7l8 6 8-6"/>',
        'pin' => '<path d="M12 21s-6.5-6-6.5-11.2a6.5 6.5 0 0113 0C18.5 15 12 21 12 21z"/><circle cx="12" cy="10" r="2.3"/>',
        'exit' => '<path d="M14 4h4a2 2 0 012 2v12a2 2 0 01-2 2h-4"/><path d="M10 8l-4 4 4 4M6 12h9"/>',
        'globe' => '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.5 2.6 3.5 5.4 3.5 8.5s-1 5.9-3.5 8.5c-2.5-2.6-3.5-5.4-3.5-8.5s1-5.9 3.5-8.5z"/>',
        'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',

        // Administration
        'dashboard' => '<rect x="3.5" y="3.5" width="7" height="8.5" rx="2"/><rect x="13.5" y="3.5" width="7" height="5" rx="2"/><rect x="13.5" y="11.5" width="7" height="9" rx="2"/><rect x="3.5" y="15" width="7" height="5.5" rx="2"/>',
        'layers' => '<path d="M12 3.5l8.5 4.5-8.5 4.5L3.5 8 12 3.5z"/><path d="M3.5 12l8.5 4.5 8.5-4.5M3.5 16l8.5 4.5 8.5-4.5"/>',
        'news' => '<path d="M4 6.5A2.5 2.5 0 016.5 4h9A2.5 2.5 0 0118 6.5V18a2 2 0 002 2H6.5A2.5 2.5 0 014 17.5v-11z"/><path d="M18 9h2v9a2 2 0 01-2 2M8 8.5h6M8 12h6M8 15.5h4"/>',
        'folder' => '<path d="M3.5 7.5A2.5 2.5 0 016 5h4l2 2.5h6a2.5 2.5 0 012.5 2.5v7.5A2.5 2.5 0 0118 20H6a2.5 2.5 0 01-2.5-2.5v-10z"/>',
        'handshake' => '<path d="M2.5 11.5L6 8l3 1 3.5-2 3.5 1 3.5 3"/><path d="M2.5 11.5l5.8 5.8a1.6 1.6 0 002.3 0M21.5 11.5l-6.3 6.3a1.6 1.6 0 01-2.3 0l-3-3M12.5 7l-3.6 3.6a1.5 1.5 0 002.1 2.1l2.5-2.5 3.6 3.6"/>',
        'share' => '<circle cx="17.5" cy="6" r="2.5"/><circle cx="6.5" cy="12" r="2.5"/><circle cx="17.5" cy="18" r="2.5"/><path d="M8.7 10.8l6.6-3.6M8.7 13.2l6.6 3.6"/>',
        'inbox' => '<path d="M4 13.5l2.2-7.3A2 2 0 018.1 5h7.8a2 2 0 011.9 1.2l2.2 7.3V18a2 2 0 01-2 2H6a2 2 0 01-2-2v-4.5z"/><path d="M4 13.5h4.5l1.2 2.5h4.6l1.2-2.5H20"/>',
        'list' => '<path d="M9 6.5h11M9 12h11M9 17.5h11M4.5 6.5h.5M4.5 12h.5M4.5 17.5h.5"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><circle cx="12" cy="12" r="6.5"/><path d="M12 2.8v2.7M12 18.5v2.7M21.2 12h-2.7M5.5 12H2.8M18.5 5.5l-1.9 1.9M7.4 16.6l-1.9 1.9M18.5 18.5l-1.9-1.9M7.4 7.4L5.5 5.5"/>',
        'user' => '<circle cx="12" cy="8" r="3.8"/><path d="M4.5 20c.8-3.8 3.7-6 7.5-6s6.7 2.2 7.5 6"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'edit' => '<path d="M4 20h4L19 9a2.8 2.8 0 00-4-4L4 16v4z"/><path d="M13.5 6.5l4 4"/>',
        'trash' => '<path d="M4 7h16M10 3.5h4M6 7l1 12a2 2 0 002 1.8h6a2 2 0 002-1.8L18 7M10 11v6M14 11v6"/>',
        'eye' => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/>',
        'eye-off' => '<path d="M10.6 5.6c.5-.1.9-.1 1.4-.1 6 0 9.5 6.5 9.5 6.5a17 17 0 01-2.6 3.4M6.6 6.9C4 8.6 2.5 12 2.5 12s3.5 6.5 9.5 6.5a9 9 0 004.7-1.3M9.9 9.9a3 3 0 004.2 4.2M3.5 3.5l17 17"/>',
        'up' => '<path d="M6 15l6-6 6 6"/>',
        'down' => '<path d="M6 9l6 6 6-6"/>',
        'history' => '<path d="M4.2 13A8 8 0 106.4 6.3L4 8.5"/><path d="M4 4v4.5h4.5M12 8v4.5l3 2"/>',
        'upload' => '<path d="M12 15V4M7 8.5L12 4l5 4.5"/><path d="M4 15v3a2 2 0 002 2h12a2 2 0 002-2v-3"/>',
        'download' => '<path d="M12 4v11M7 10.5l5 4.5 5-4.5"/><path d="M4 15v3a2 2 0 002 2h12a2 2 0 002-2v-3"/>',
        'logout' => '<path d="M10 4H6a2 2 0 00-2 2v12a2 2 0 002 2h4"/><path d="M15 8l4 4-4 4M19 12H9"/>',
        'external' => '<path d="M14 4h6v6M20 4l-9 9"/><path d="M18 14v4a2 2 0 01-2 2H6a2 2 0 01-2-2V8a2 2 0 012-2h4"/>',
        'map' => '<path d="M3.5 6.5L9 4l6 2.5L20.5 4v13.5L15 20l-6-2.5-5.5 2.5V6.5z"/><path d="M9 4v13.5M15 6.5V20"/>',
        'image' => '<rect x="3.5" y="4.5" width="17" height="15" rx="3"/><circle cx="9" cy="9.5" r="1.8"/><path d="M4 17l5-4.5 4 3.5 3-2.5 4 3.5"/>',
        'chart' => '<path d="M4 20h16"/><path d="M7 16v-4M12 16V7M17 16v-7"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2.8v2M12 19.2v2M21.2 12h-2M4.8 12h-2M18.5 5.5l-1.4 1.4M6.9 17.1l-1.4 1.4M18.5 18.5l-1.4-1.4M6.9 6.9L5.5 5.5"/>',
        'moon' => '<path d="M20 14.5A8 8 0 019.5 4a8 8 0 1010.5 10.5z"/>',
        'alert' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5v5.5M12 16.3v.2"/>',
        'info' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 11v5.5M12 7.7v.2"/>',
    ];

    /** Logos des réseaux sociaux (formes pleines) */
    private const BRANDS = [
        'facebook' => '<path d="M14 8.5V6.8c0-.8.5-1.3 1.3-1.3H17V2.5h-2.6C11.8 2.5 10.5 4.2 10.5 6.6v1.9H8v3h2.5v10h3.5v-10h2.6l.4-3H14z"/>',
        'instagram' => '<path d="M12 7.2A4.8 4.8 0 1012 16.8 4.8 4.8 0 0012 7.2zm0 7.9a3.1 3.1 0 110-6.2 3.1 3.1 0 010 6.2zM17.1 5.7a1.1 1.1 0 100 2.2 1.1 1.1 0 000-2.2zM21 7.5c-.1-1.6-.4-3-1.6-4.1S16.9 2 15.3 1.9C13.6 1.8 10.4 1.8 8.7 1.9 7.1 2 5.7 2.3 4.6 3.4S3.1 5.9 3 7.5c-.1 1.7-.1 6.9 0 8.6.1 1.6.4 3 1.6 4.1s2.5 1.4 4.1 1.5c1.7.1 4.9.1 6.6 0 1.6-.1 3-.4 4.1-1.5s1.4-2.5 1.5-4.1c.2-1.7.2-6.9.1-8.6zm-2.2 10.7a3.2 3.2 0 01-1.8 1.8c-1.3.5-4.3.4-5 .4s-3.7.1-5-.4a3.2 3.2 0 01-1.8-1.8c-.5-1.3-.4-4.3-.4-5s-.1-3.7.4-5A3.2 3.2 0 017 5.4c1.3-.5 4.3-.4 5-.4s3.7-.1 5 .4a3.2 3.2 0 011.8 1.8c.5 1.3.4 4.3.4 5s.1 3.7-.4 5z"/>',
        'x' => '<path d="M17.6 3h3.1l-6.8 7.8 8 10.2h-6.3l-4.9-6.4L5.1 21H2l7.3-8.3L1.6 3h6.4l4.4 5.9L17.6 3zm-1.1 16.2h1.7L7.1 4.7H5.3l11.2 14.5z"/>',
        'linkedin' => '<path d="M6.9 21H3.2V9h3.7v12zM5 7.4a2.1 2.1 0 110-4.3 2.1 2.1 0 010 4.3zM21 21h-3.7v-5.8c0-1.4 0-3.2-2-3.2s-2.2 1.5-2.2 3.1V21H9.4V9h3.5v1.6h.1c.5-.9 1.7-2 3.5-2 3.7 0 4.4 2.5 4.4 5.6V21z"/>',
        'whatsapp' => '<path d="M12 2.2a9.8 9.8 0 00-8.4 14.8L2.2 21.8l4.9-1.3A9.8 9.8 0 1012 2.2zm0 17.9a8.1 8.1 0 01-4.1-1.1l-.3-.2-2.9.8.8-2.8-.2-.3A8.1 8.1 0 1112 20.1zm4.5-6c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.6.8-.8 1-.3.2-.5.1a6.7 6.7 0 01-3.3-2.9c-.2-.4.2-.4.7-1.3a.5.5 0 000-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 00-.7.3 3 3 0 00-.9 2.2 5.2 5.2 0 001.1 2.7 11.8 11.8 0 004.5 4c1.7.7 2.3.8 3.2.6a2.7 2.7 0 001.8-1.2 2.2 2.2 0 00.1-1.2c0-.1-.2-.2-.5-.3z"/>',
    ];

    public static function has(string $name): bool
    {
        return isset(self::PATHS[$name]) || isset(self::BRANDS[$name]);
    }

    /** Balise SVG décorative (aria-hidden) ; le texte accessible est porté par le bouton ou le lien */
    public static function svg(string $name, int $size = 20, string $class = ''): HtmlString
    {
        $brand = self::BRANDS[$name] ?? null;
        $inner = $brand ?? self::PATHS[$name] ?? '';
        $paint = $brand
            ? 'fill="currentColor" stroke="none"'
            : 'fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"';
        $classAttr = trim('icon '.$class);

        return new HtmlString(
            '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" class="'.e($classAttr).'" aria-hidden="true" focusable="false" '.$paint.'>'.$inner.'</svg>'
        );
    }
}
