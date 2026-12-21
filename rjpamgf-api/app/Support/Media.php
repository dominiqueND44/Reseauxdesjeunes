<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Images : stockées sur le disque « public », renvoyées en URL absolues.
 */
class Media
{
    /** Clés de données de bloc qui contiennent une image */
    public const IMAGE_KEYS = ['image', 'photo', 'logo', 'file', 'backgroundImage'];

    public static function url(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }
        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        return url(Storage::disk('public')->url($path));
    }

    /**
     * Enregistre une image téléversée.
     * Pour les JPEG, la ré-encoder retire les métadonnées (dont la géolocalisation GPS).
     */
    public static function store(UploadedFile $file, string $folder): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        $name = $folder.'/'.now()->format('Y/m').'/'.Str::random(24).'.'.$ext;

        if (in_array($ext, ['jpg', 'jpeg'], true) && function_exists('imagecreatefromjpeg')) {
            $img = @imagecreatefromjpeg($file->getRealPath());
            if ($img !== false) {
                ob_start();
                imagejpeg($img, null, 85);
                imagedestroy($img);
                Storage::disk('public')->put($name, ob_get_clean());

                return $name;
            }
        }

        Storage::disk('public')->putFileAs(dirname($name), $file, basename($name));

        return $name;
    }

    /** Enregistre un document (PDF, vidéo) en gardant un nom lisible pour le téléchargement */
    public static function storeDocument(UploadedFile $file, string $folder, string $extension = 'pdf'): string
    {
        $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'document';
        $name = Str::limit($base, 80, '').'-'.Str::lower(Str::random(6)).'.'.$extension;
        $dir = $folder.'/'.now()->format('Y/m');

        Storage::disk('public')->putFileAs($dir, $file, $name);

        return $dir.'/'.$name;
    }

    public static function delete(?string $path): void
    {
        if ($path && ! Str::startsWith($path, ['http://', 'https://'])) {
            Storage::disk('public')->delete($path);
        }
    }
}
