<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * El informe resumen del plan mensual se llena a mano por capítulos,
     * grupos y actividades, igual que la tabla oficial del Modelo No. 2. Se
     * guarda como JSON para no imponer una jerarquía rígida: cada capítulo
     * trae sus grupos y cada grupo sus actividades con sus conteos.
     *
     * El plan individual también necesita el año reportado en su encabezado
     * ("PARA EL MES DE ___ AÑO ___").
     */
    public function up(): void
    {
        Schema::table('plan_meses', function (Blueprint $table): void {
            if (! Schema::hasColumn('plan_meses', 'anio')) {
                $table->unsignedSmallInteger('anio')->nullable()->after('mes');
            }
        });

        Schema::table('plan_meses', function (Blueprint $table): void {
            if (! Schema::hasColumn('plan_meses', 'informe_cumplimiento')) {
                $table->json('informe_cumplimiento')->nullable()->after('valoracion_cualitativa');
            }
        });
    }

    public function down(): void
    {
        Schema::table('plan_meses', function (Blueprint $table): void {
            $table->dropColumn(['anio', 'informe_cumplimiento']);
        });
    }
};
