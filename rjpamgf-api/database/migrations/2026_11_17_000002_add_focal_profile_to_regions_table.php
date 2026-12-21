<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('regions', function (Blueprint $table) {
            $table->string('focal_photo')->nullable()->after('focal_email');
            $table->json('focal_bio')->nullable()->after('focal_photo');
            $table->boolean('focal_show_contact')->default(false)->after('focal_bio');
        });
    }

    public function down(): void
    {
        Schema::table('regions', function (Blueprint $table) {
            $table->dropColumn(['focal_photo', 'focal_bio', 'focal_show_contact']);
        });
    }
};
