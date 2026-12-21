<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 191)->unique();
            $table->json('title');
            $table->json('seo_description')->nullable();
            $table->timestamps();
        });

        Schema::create('page_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            $table->string('uid', 40);
            $table->string('type', 40);
            $table->unsignedInteger('position')->default(0);
            $table->boolean('visible')->default(true);
            $table->json('data')->nullable();
            $table->timestamps();
            $table->unique(['page_id', 'uid']);
        });

        // Historique : « revenir à une version précédente » (cahier des charges, section 5)
        Schema::create('block_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_block_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->json('data')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('block_revisions');
        Schema::dropIfExists('page_blocks');
        Schema::dropIfExists('pages');
    }
};
