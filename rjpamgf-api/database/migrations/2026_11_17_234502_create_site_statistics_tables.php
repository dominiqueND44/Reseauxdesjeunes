<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Statistiques du site, sans cookie et sans donnée personnelle :
 * aucune adresse IP n'est enregistrée ; un visiteur est reconnu à la journée par une empreinte
 * (adresse IP + navigateur + date + clé de l'application, hachées) qui change chaque jour.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Une ligne par page vue sur le site public
        Schema::create('page_views', function (Blueprint $table) {
            $table->id();
            $table->uuid('view_id')->unique();
            $table->date('visited_on');
            $table->string('path', 191);
            $table->string('lang', 2);
            $table->string('source', 20);
            $table->string('referrer_host', 191)->nullable();
            $table->string('device', 10);
            $table->string('browser', 30);
            $table->string('os', 30);
            $table->char('visitor_hash', 64);
            $table->boolean('is_landing')->default(false);
            $table->unsignedInteger('ttfb_ms')->nullable();
            $table->unsignedInteger('fcp_ms')->nullable();
            $table->unsignedInteger('lcp_ms')->nullable();
            $table->decimal('cls', 6, 4)->nullable();
            $table->unsignedInteger('inp_ms')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['visited_on', 'visitor_hash']);
            $table->index(['visited_on', 'path']);
        });

        // Actions mesurées : recherche, téléchargement, lien sortant, sortie rapide, page introuvable
        Schema::create('site_events', function (Blueprint $table) {
            $table->id();
            $table->date('occurred_on');
            $table->string('type', 20);
            $table->string('label', 191)->nullable();
            $table->unsignedInteger('value')->nullable();
            $table->string('path', 191)->nullable();
            $table->string('lang', 2);
            $table->char('visitor_hash', 64);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['occurred_on', 'type']);
        });

        // Temps de réponse de l'API, cumulés par jour et par route
        Schema::create('api_metrics', function (Blueprint $table) {
            $table->id();
            $table->date('day');
            $table->string('route', 120);
            $table->unsignedInteger('hits')->default(0);
            $table->unsignedInteger('errors')->default(0);
            $table->unsignedBigInteger('total_ms')->default(0);
            $table->unsignedInteger('max_ms')->default(0);
            $table->unique(['day', 'route']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_metrics');
        Schema::dropIfExists('site_events');
        Schema::dropIfExists('page_views');
    }
};
