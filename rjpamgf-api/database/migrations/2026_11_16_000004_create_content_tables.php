<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regions', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 30)->unique();
            $table->string('name', 60);
            $table->string('focal_point', 150)->nullable();
            $table->string('focal_phone', 40)->nullable();
            $table->string('focal_email', 150)->nullable();
            $table->json('description')->nullable();
            $table->timestamps();
        });

        Schema::create('domains', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 191)->unique();
            $table->string('icon', 30);
            $table->json('title');
            $table->json('description')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('visible')->default(true);
            $table->timestamps();
        });

        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 191)->unique();
            $table->json('title');
            $table->string('donor', 191)->nullable();
            $table->string('zone', 191)->nullable();
            $table->string('status', 20)->default('en-cours');
            $table->json('summary')->nullable();
            $table->json('description')->nullable();
            $table->json('target')->nullable();
            $table->json('results')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('tone', 10)->default('green');
            $table->string('image')->nullable();
            $table->boolean('featured')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->boolean('visible')->default(true);
            $table->timestamps();
        });

        Schema::create('project_region', function (Blueprint $table) {
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('region_id')->constrained()->cascadeOnDelete();
            $table->primary(['project_id', 'region_id']);
        });

        Schema::create('news', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 191)->unique();
            $table->json('title');
            $table->json('excerpt')->nullable();
            $table->json('body')->nullable();
            $table->date('date');
            $table->string('category', 30)->default('terrain');
            $table->foreignId('region_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('tone', 10)->default('green');
            $table->string('image')->nullable();
            $table->string('status', 20)->default('draft');
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'date']);
        });

        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191);
            $table->string('logo')->nullable();
            $table->string('url')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('visible')->default(true);
            $table->timestamps();
        });

        Schema::create('social_posts', function (Blueprint $table) {
            $table->id();
            $table->string('network', 20);
            $table->date('date');
            $table->json('text');
            $table->string('tone', 10)->default('green');
            $table->string('image')->nullable();
            $table->string('url')->nullable();
            $table->string('external_id', 191)->nullable()->unique();
            $table->boolean('visible')->default(true);
            $table->timestamps();
            $table->index(['visible', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_posts');
        Schema::dropIfExists('partners');
        Schema::dropIfExists('news');
        Schema::dropIfExists('project_region');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('domains');
        Schema::dropIfExists('regions');
    }
};
