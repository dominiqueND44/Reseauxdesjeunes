<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vidéos : en plus d'un lien YouTube ou Vimeo, on peut téléverser le fichier vidéo
 * (MP4 ou WebM) et une image d'aperçu. Le lien devient donc facultatif.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->string('url')->nullable()->change();
            $table->string('file')->nullable()->after('url');
            $table->string('poster')->nullable()->after('file');
        });
    }

    public function down(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn(['file', 'poster']);
            $table->string('url')->nullable(false)->change();
        });
    }
};
