<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Collections gérées depuis l'administration : associations membres, agenda, documents,
 * albums photos, vidéos, revue de presse, offres.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('associations', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 191)->unique();
            $table->string('name', 191);
            $table->string('logo')->nullable();
            $table->string('region_slug', 30)->nullable();
            $table->json('description')->nullable();
            $table->string('url')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('visible')->default(true);
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 191)->unique();
            $table->json('title');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('time', 60)->nullable();
            $table->string('place', 191)->nullable();
            $table->string('region_slug', 30)->nullable();
            $table->json('summary')->nullable();
            $table->json('body')->nullable();
            $table->string('image')->nullable();
            $table->string('tone', 10)->default('green');
            $table->string('registration_url')->nullable();
            $table->string('status', 20)->default('published');
            $table->unsignedInteger('position')->default(0);
            $table->boolean('visible')->default(true);
            $table->timestamps();
            $table->index(['status', 'visible', 'start_date']);
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 191)->unique();
            $table->json('title');
            $table->string('type', 20)->default('autre');
            $table->date('date')->nullable();
            $table->json('summary')->nullable();
            $table->string('file');
            $table->string('cover')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('visible')->default(true);
            $table->timestamps();
        });

        // Les photos d'un album sont une liste ordonnée (image, légende) : colonne JSON
        Schema::create('albums', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 191)->unique();
            $table->json('title');
            $table->date('date')->nullable();
            $table->json('description')->nullable();
            $table->string('cover')->nullable();
            $table->json('photos')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('visible')->default(true);
            $table->timestamps();
        });

        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->json('title');
            $table->string('url');
            $table->date('date')->nullable();
            $table->json('description')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('visible')->default(true);
            $table->timestamps();
        });

        Schema::create('press_articles', function (Blueprint $table) {
            $table->id();
            $table->json('title');
            $table->string('media', 191)->nullable();
            $table->date('date')->nullable();
            $table->string('url');
            $table->unsignedInteger('position')->default(0);
            $table->boolean('visible')->default(true);
            $table->timestamps();
        });

        Schema::create('jobs_offers', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 191)->unique();
            $table->json('title');
            $table->string('type', 20)->default('emploi');
            $table->string('location', 191)->nullable();
            $table->date('deadline')->nullable();
            $table->json('summary')->nullable();
            $table->json('body')->nullable();
            $table->string('file')->nullable();
            $table->string('apply_email', 191)->nullable();
            $table->string('apply_url')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('visible')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jobs_offers');
        Schema::dropIfExists('press_articles');
        Schema::dropIfExists('videos');
        Schema::dropIfExists('albums');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('events');
        Schema::dropIfExists('associations');
    }
};
