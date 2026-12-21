<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pages du site gérées depuis l'administration : adresse, bandeau, référencement.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->string('path', 191)->nullable()->unique()->after('slug');
            $table->json('eyebrow')->nullable()->after('title');
            $table->json('subtitle')->nullable()->after('eyebrow');
            $table->string('banner')->nullable()->after('subtitle');
            $table->json('seo_title')->nullable()->after('banner');
            $table->string('og_image')->nullable()->after('seo_description');
            $table->boolean('system')->default(false)->after('og_image');
            $table->boolean('visible')->default(true)->after('system');
        });

        // Pages déjà présentes : adresse connue sur le site
        DB::table('pages')->where('slug', 'accueil')->update(['path' => '', 'system' => true]);
        DB::table('pages')->where('slug', 'qui-sommes-nous')->update(['path' => 'le-reseau/qui-sommes-nous', 'system' => true]);
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropUnique(['path']);
            $table->dropColumn(['path', 'eyebrow', 'subtitle', 'banner', 'seo_title', 'og_image', 'system', 'visible']);
        });
    }
};
