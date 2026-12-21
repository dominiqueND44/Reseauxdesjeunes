<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Page « S'engager » : inscription des partenaires uniquement.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('pages')->where('slug', 's-engager')->update([
            'title' => json_encode(['fr' => 'Devenir partenaire', 'en' => 'Become a partner'], JSON_UNESCAPED_UNICODE),
            'eyebrow' => json_encode(['fr' => "S'engager", 'en' => 'Get involved'], JSON_UNESCAPED_UNICODE),
            'subtitle' => json_encode([
                'fr' => "ONG, institution, bailleur, entreprise ou média : inscrivez votre structure et agissons ensemble pour un Sénégal sans mariage d'enfants ni MGF.",
                'en' => "NGO, institution, donor, company or media: sign up your organisation and let's act together for a Senegal free of child marriage and FGM.",
            ], JSON_UNESCAPED_UNICODE),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Textes modifiables dans l'administration : pas de retour automatique
    }
};
