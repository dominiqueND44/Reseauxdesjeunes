<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les domaines d'intervention s'affichent sans icône sur le site (titre seul) :
 * le champ n'est plus demandé dans l'administration, la colonne devient facultative.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('domains', function (Blueprint $table) {
            $table->string('icon', 30)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('domains', function (Blueprint $table) {
            $table->string('icon', 30)->nullable(false)->default('')->change();
        });
    }
};
