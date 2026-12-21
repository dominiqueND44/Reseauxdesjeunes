<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Organigramme en arbre : un niveau peut être rattaché à un niveau parent
        Schema::table('team_groups', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('id')->constrained('team_groups')->nullOnDelete();
        });

        // Responsable d'un niveau : mis en avant au-dessus des autres membres
        Schema::table('team_members', function (Blueprint $table) {
            $table->boolean('is_lead')->default(false)->after('region_slug');
        });

        // Niveaux existants : chacun rattaché au précédent, l'organigramme garde son aspect vertical
        $previous = null;
        foreach (DB::table('team_groups')->orderBy('position')->orderBy('id')->pluck('id') as $id) {
            DB::table('team_groups')->where('id', $id)->update(['parent_id' => $previous]);
            $previous = $id;
        }

        // Le premier membre du sommet est le responsable
        $top = DB::table('team_groups')->orderBy('position')->orderBy('id')->value('id');
        $first = $top ? DB::table('team_members')->where('team_group_id', $top)->orderBy('position')->orderBy('id')->value('id') : null;
        if ($first) {
            DB::table('team_members')->where('id', $first)->update(['is_lead' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('team_members', function (Blueprint $table) {
            $table->dropColumn('is_lead');
        });
        Schema::table('team_groups', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
        });
    }
};
