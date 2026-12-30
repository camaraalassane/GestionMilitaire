<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crée la table des registres opérationnels SPA :
     * 1 = Portés disparus, 2 = Blessés de guerre, 3 = Décédés, 4 = Désertion, 5 = Captivité.
     */
    public function up(): void
    {
        if (Schema::hasTable('registres_operationnels')) {
            return;
        }

        Schema::create('registres_operationnels', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('type_registre_code')->index();
            $table->unsignedInteger('numero_ordre')->nullable();
            $table->foreignId('militaire_id')->nullable()->constrained('militaires')->nullOnDelete();
            $table->string('matricule', 50)->nullable()->index();
            $table->string('prenom', 150)->nullable();
            $table->string('nom', 150);
            $table->string('grade', 100)->nullable();
            $table->date('date_naissance')->nullable();
            $table->date('date_incorporation')->nullable();
            $table->string('corps_ou_arme', 150)->nullable();
            $table->string('unite', 150)->nullable();
            $table->string('region', 150)->nullable();
            $table->string('operation', 255)->nullable();
            $table->string('service_commande', 255)->nullable();
            $table->date('date_engagement')->nullable();
            $table->date('date_evenement')->nullable()->index();
            $table->date('date_avis_recherche')->nullable();
            $table->text('circonstances')->nullable();
            $table->string('lieu', 255)->nullable();
            $table->text('avis_medecin')->nullable();
            $table->text('observations')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Supprime la table.
     */
    public function down(): void
    {
        Schema::dropIfExists('registres_operationnels');
    }
};
