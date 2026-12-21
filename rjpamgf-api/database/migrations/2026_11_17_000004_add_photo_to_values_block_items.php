<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Bloc « values » : chaque carte peut avoir une photo.
 * Complète les blocs existants avec image = null et imageAlt vide, sans toucher au reste.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('page_blocks')->where('type', 'values')->orderBy('id')->each(function ($block) {
            $data = json_decode($block->data ?? '[]', true) ?: [];
            if (! isset($data['items']) || ! is_array($data['items'])) {
                return;
            }
            $changed = false;
            foreach ($data['items'] as $i => $item) {
                if (! is_array($item)) {
                    continue;
                }
                if (! array_key_exists('image', $item)) {
                    $data['items'][$i]['image'] = null;
                    $changed = true;
                }
                if (! array_key_exists('imageAlt', $item)) {
                    $data['items'][$i]['imageAlt'] = ['fr' => '', 'en' => ''];
                    $changed = true;
                }
            }
            if ($changed) {
                DB::table('page_blocks')->where('id', $block->id)->update(['data' => json_encode($data, JSON_UNESCAPED_UNICODE)]);
            }
        });
    }

    public function down(): void
    {
        // Les clés ajoutées sont sans effet si on revient en arrière : rien à retirer.
    }
};
