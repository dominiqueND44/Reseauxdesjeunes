<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Formulaire unique « S'engager » : les partenaires s'inscrivent au nom de leur structure
        Schema::table('memberships', function (Blueprint $table) {
            $table->string('organization', 191)->nullable()->after('association');
            $table->string('organization_type', 30)->nullable()->after('organization');
            $table->string('website')->nullable()->after('organization_type');
        });
    }

    public function down(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            $table->dropColumn(['organization', 'organization_type', 'website']);
        });
    }
};
