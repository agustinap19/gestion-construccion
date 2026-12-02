<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('backups', function (Blueprint $table) {
            $table->string('estado', 20)->default('completado')->index();
            $table->string('error')->nullable();
            $table->string('sha256', 64)->nullable();
            $table->date('semana_programada')->nullable()->unique();
            $table->timestamp('iniciado_at')->nullable();
            $table->timestamp('finalizado_at')->nullable();
        });
    }
    public function down(): void {
        Schema::table('backups', function (Blueprint $table) {
            $table->dropUnique(['semana_programada']);
            $table->dropColumn(['estado', 'error', 'sha256', 'semana_programada', 'iniciado_at', 'finalizado_at']);
        });
    }
};