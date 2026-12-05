<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('examenes', 'tipo_iop')) {
            Schema::table('examenes', function (Blueprint $table) {
                $table->string('tipo_iop', 20)->default('ninguno');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('examenes', 'tipo_iop')) {
            Schema::table('examenes', function (Blueprint $table) {
                $table->dropColumn('tipo_iop');
            });
        }
    }
};
