<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Journal d'audit des actions d'administration.
 *
 * Six écrans admin exposent des actions destructives (bannir, suspendre,
 * supprimer un compte, résoudre un signalement). Sans trace, impossible de
 * répondre à « qui a banni ce compte, quand, et pourquoi ». C'est aussi la
 * seule preuve exploitable si une action est contestée par un utilisateur.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_logs', function (Blueprint $table) {
            $table->id();

            // nullOnDelete : si le compte admin est supprimé, la trace de
            // l'action reste — c'est tout l'intérêt d'un journal d'audit.
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('admin_email')->nullable(); // dénormalisé : survit à la suppression

            $table->string('action', 60);              // ban_user, unban_user, delete_user…
            $table->string('target_type', 40)->nullable(); // user, report, review, payment
            $table->unsignedBigInteger('target_id')->nullable();
            $table->text('reason')->nullable();
            $table->json('context')->nullable();       // détails libres (ancien statut, etc.)

            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();

            $table->timestamps();

            $table->index(['action', 'created_at']);
            $table->index(['target_type', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_logs');
    }
};
