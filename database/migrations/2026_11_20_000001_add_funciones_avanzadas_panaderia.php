<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Directorio de Clientes Frecuentes
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('cedula', 25)->unique();
            $table->string('nombre', 120);
            $table->string('telefono', 35)->nullable();
            $table->integer('cantidad_compras')->default(1);
            $table->decimal('monto_acumulado_usd', 12, 2)->default(0);
            $table->timestamps();
        });

        // 2. Módulo de Encargos y Pedidos Especiales (Tortas, Pasapalos y Eventos)
        Schema::create('encargos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo_encargo', 40)->unique();
            $table->string('cliente_nombre', 120);
            $table->string('cliente_cedula', 25);
            $table->string('cliente_telefono', 35);
            $table->string('descripcion_pedido', 300);
            $table->string('dedicatoria', 180)->nullable();
            $table->dateTime('fecha_entrega');
            $table->decimal('monto_total_usd', 12, 2);
            $table->decimal('abono_usd', 12, 2)->default(0);
            $table->decimal('saldo_pendiente_usd', 12, 2)->default(0);
            $table->decimal('tasa_bcv', 10, 2);
            $table->string('metodo_pago', 45)->default('Pago Móvil');
            $table->string('referencia_pago', 60)->nullable();
            $table->enum('estado', ['pendiente', 'en_produccion', 'listo', 'entregado', 'cancelado'])->default('pendiente');
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });

        // 3. Bitácora de Seguridad y Auditoría de Acciones Críticas
        Schema::create('bitacora_seguridad', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->string('modulo', 60);
            $table->string('accion', 80);
            $table->text('detalle');
            $table->string('ip', 45)->nullable();
            $table->dateTime('fecha');
            $table->timestamps();
        });

        // 4. Campos de Anulación Auditada en Ventas
        Schema::table('ventas', function (Blueprint $table) {
            if (! Schema::hasColumn('ventas', 'estado')) {
                $table->string('estado', 25)->default('emitida')->after('referencia_pago');
            }
            if (! Schema::hasColumn('ventas', 'motivo_anulacion')) {
                $table->string('motivo_anulacion', 255)->nullable()->after('estado');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bitacora_seguridad');
        Schema::dropIfExists('encargos');
        Schema::dropIfExists('clientes');

        Schema::table('ventas', function (Blueprint $table) {
            if (Schema::hasColumn('ventas', 'motivo_anulacion')) {
                $table->dropColumn('motivo_anulacion');
            }
            if (Schema::hasColumn('ventas', 'estado')) {
                $table->dropColumn('estado');
            }
        });
    }
};
