<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trajets', function (Blueprint $table) {
            // Le transporteur peut refuser la privatisation de son véhicule sur ce trajet.
            $table->boolean('vehicule_entier_autorise')->default(true)->after('prix_unitaire');
            // Tarif forfaitaire du véhicule entier ; vide = prix par place × capacité.
            $table->unsignedInteger('prix_vehicule_entier')->nullable()->after('vehicule_entier_autorise');
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->boolean('vehicule_entier')->default(false)->after('nombre_places');
            $table->string('entreprise', 120)->nullable()->after('vehicule_entier');
            $table->unsignedSmallInteger('nombre_passagers')->nullable()->after('entreprise');
            $table->string('motif_deplacement')->nullable()->after('nombre_passagers');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn(['vehicule_entier', 'entreprise', 'nombre_passagers', 'motif_deplacement']);
        });

        Schema::table('trajets', function (Blueprint $table) {
            $table->dropColumn(['vehicule_entier_autorise', 'prix_vehicule_entier']);
        });
    }
};