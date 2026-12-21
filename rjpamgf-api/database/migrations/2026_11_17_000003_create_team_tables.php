<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Organigramme : un niveau par groupe, du plus haut au plus bas
        Schema::create('team_groups', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 191)->unique();
            $table->json('title');
            $table->json('description')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('visible')->default(true);
            $table->timestamps();
        });

        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_group_id')->constrained()->cascadeOnDelete();
            $table->string('name', 191);
            $table->json('role');
            $table->string('photo')->nullable();
            $table->json('bio')->nullable();
            $table->string('email', 191)->nullable();
            $table->string('linkedin')->nullable();
            $table->string('region_slug', 30)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('visible')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_members');
        Schema::dropIfExists('team_groups');
    }
};
