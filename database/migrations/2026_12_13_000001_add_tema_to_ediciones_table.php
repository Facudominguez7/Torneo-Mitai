<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Slug del tema visual del sitio público para la edición.
     * Nulo significa "diseño actual de Mitai"; el panel nunca usa el tema.
     */
    public function up(): void
    {
        Schema::table('ediciones', function (Blueprint $table): void {
            $table->string('tema', 60)->nullable()->after('nombre');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ediciones', function (Blueprint $table): void {
            $table->dropColumn('tema');
        });
    }
};
