<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('servicio_tour', function (Blueprint $table) {
            if (! Schema::hasColumn('servicio_tour', 'precio_adicional')) {
                $table->decimal('precio_adicional', 10, 2)->default(0)->after('tour_id');
            }
            if (! Schema::hasColumn('servicio_tour', 'obligatorio')) {
                $table->boolean('obligatorio')->default(false)->after('precio_adicional');
            }
        });
    }

    public function down(): void
    {
        Schema::table('servicio_tour', function (Blueprint $table) {
            if (Schema::hasColumn('servicio_tour', 'obligatorio')) {
                $table->dropColumn('obligatorio');
            }
            if (Schema::hasColumn('servicio_tour', 'precio_adicional')) {
                $table->dropColumn('precio_adicional');
            }
        });
    }
};