<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trajets', function (Blueprint $table) {
            // Lieu précis du rendez-vous dans la ville de départ (gare routière, adresse...).
            // Facultatif en base pour ne pas casser les trajets déjà créés ; obligatoire à la saisie.
            $table->string('lieu_depart', 150)->nullable()->after('ville_depart');
        });
    }

    public function down(): void
    {
        Schema::table('trajets', function (Blueprint $table) {
            $table->dropColumn('lieu_depart');
        });
    }
};