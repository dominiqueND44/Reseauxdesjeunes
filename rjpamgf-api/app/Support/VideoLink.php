<?php

namespace App\Support;

/**
 * Liens vidéo YouTube et Vimeo : adresse d'intégration (lecteur sans cookie) et miniature.
 */
class VideoLink
{
    /** @return array{provider: string, id: string}|null */
    public static function parse(?string $url): ?array
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }
        if (preg_match('~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/)|youtu\.be/)([A-Za-z0-9_-]{11})~i', $url, $m)) {
            return ['provider' => 'youtube', 'id' => $m[1]];
        }
        if (preg_match('~vimeo\.com/(?:video/|channels/[^/]+/|groups/[^/]+/videos/)?(\d{5,})~i', $url, $m)) {
            return ['provider' => 'vimeo', 'id' => $m[1]];
        }

        return null;
    }

    public static function isSupported(?string $url): bool
    {
        return self::parse($url) !== null;
    }

    public static function embedUrl(?string $url): ?string
    {
        $v = self::parse($url);

        return match ($v['provider'] ?? null) {
            'youtube' => 'https://www.youtube-nocookie.com/embed/'.$v['id'],
            'vimeo' => 'https://player.vimeo.com/video/'.$v['id'],
            default => null,
        };
    }

    /** Miniature YouTube calculée ; null pour Vimeo (il faudrait interroger leur API) */
    public static function thumbnail(?string $url): ?string
    {
        $v = self::parse($url);

        return ($v['provider'] ?? null) === 'youtube' ? 'https://img.youtube.com/vi/'.$v['id'].'/hqdefault.jpg' : null;
    }
}
