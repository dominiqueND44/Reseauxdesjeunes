<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Formulaire « Devenir membre ou bénévole »
        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->string('name', 150);
            $table->string('email', 191);
            $table->string('phone', 40)->nullable();
            $table->string('region_slug', 30)->nullable();
            $table->unsignedTinyInteger('age')->nullable();
            $table->string('association', 191)->nullable();
            $table->text('motivation');
            $table->boolean('consent')->default(false);
            $table->string('lang', 2)->default('fr');
            $table->string('ip', 45)->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('memberships');
    }
};
