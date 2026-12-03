<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('configuraciones', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 60)->unique();
            $table->string('valor', 255);
            $table->string('descripcion', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('proveedores', function (Blueprint $table) {
            $table->id();
            $table->string('rif', 25)->unique();
            $table->string('razon_social', 150);
            $table->string('telefono', 35);
            $table->string('direccion', 255);
            $table->string('correo', 120)->nullable();
            $table->string('contacto_nombre', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('insumos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->string('nombre', 120);
            $table->string('categoria', 60)->default('Materia Prima Panificación');
            $table->string('unidad_medida', 15)->default('kg');
            $table->decimal('stock_actual', 12, 3)->default(0);
            $table->decimal('stock_minimo', 12, 3)->default(5);
            $table->decimal('costo_usd', 10, 2)->default(0);
            $table->date('fecha_vencimiento')->nullable();
            $table->foreignId('proveedor_id')->nullable()->constrained('proveedores')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->string('nombre', 120);
            $table->string('categoria', 60)->default('Panadería');
            $table->decimal('precio_usd', 10, 2)->default(0);
            $table->decimal('stock_actual', 12, 3)->default(0);
            $table->decimal('stock_minimo', 12, 3)->default(10);
            $table->boolean('es_elaborado')->default(true);
            $table->integer('tamano_tanda_base')->default(50);
            $table->string('unidad_medida', 20)->default('und');
            $table->timestamps();
        });

        Schema::create('recetas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->foreignId('insumo_id')->constrained('insumos')->cascadeOnDelete();
            $table->decimal('cantidad_requerida', 12, 3);
            $table->integer('tamano_tanda')->default(50);
            $table->timestamps();
            $table->unique(['producto_id', 'insumo_id']);
        });

        Schema::create('ordenes_produccion', function (Blueprint $table) {
            $table->id();
            $table->string('codigo_orden', 40)->unique();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->integer('tandas_horneadas')->default(1);
            $table->integer('unidades_esperadas')->default(50);
            $table->integer('unidades_obtenidas')->default(50);
            $table->integer('merma_horno')->default(0);
            $table->decimal('costo_estimado_usd', 10, 2)->default(0);
            $table->dateTime('fecha_hora');
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });

        Schema::create('compras', function (Blueprint $table) {
            $table->id();
            $table->string('numero_factura', 40)->unique();
            $table->foreignId('proveedor_id')->constrained('proveedores')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->decimal('tasa_bcv', 10, 2)->default(45.50);
            $table->decimal('total_usd', 12, 2)->default(0);
            $table->decimal('total_bs', 14, 2)->default(0);
            $table->date('fecha_compra');
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });

        Schema::create('detalle_compras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compra_id')->constrained('compras')->cascadeOnDelete();
            $table->enum('tipo_item', ['insumo', 'producto'])->default('insumo');
            $table->unsignedBigInteger('item_id');
            $table->string('nombre_item', 120);
            $table->decimal('cantidad', 12, 3);
            $table->decimal('costo_unitario_usd', 10, 2);
            $table->decimal('subtotal_usd', 12, 2);
            $table->date('fecha_vencimiento_lote')->nullable();
            $table->timestamps();
        });

        Schema::create('movimientos_kardex', function (Blueprint $table) {
            $table->id();
            $table->enum('tipo_item', ['insumo', 'producto']);
            $table->unsignedBigInteger('item_id');
            $table->string('nombre_item', 120);
            $table->string('tipo_movimiento', 40);
            $table->decimal('cantidad', 12, 3);
            $table->decimal('stock_anterior', 12, 3)->default(0);
            $table->decimal('stock_resultante', 12, 3)->default(0);
            $table->string('unidad_medida', 20)->default('und');
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->string('referencia', 60)->nullable();
            $table->text('observacion')->nullable();
            $table->dateTime('fecha');
            $table->timestamps();
        });

        Schema::create('ventas', function (Blueprint $table) {
            $table->id();
            $table->string('numero_factura', 40)->unique();
            $table->string('cliente_nombre', 120)->default('Consumidor Final');
            $table->string('cliente_cedula', 25)->default('V-00000000');
            $table->string('cliente_telefono', 35)->nullable();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->decimal('tasa_bcv', 10, 2);
            $table->decimal('subtotal_usd', 12, 2);
            $table->decimal('iva_usd', 12, 2)->default(0);
            $table->decimal('total_usd', 12, 2);
            $table->decimal('total_bs', 14, 2);
            $table->string('metodo_pago', 45)->default('Pago Móvil');
            $table->string('referencia_pago', 60)->nullable();
            $table->dateTime('fecha');
            $table->timestamps();
        });

        Schema::create('detalle_ventas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venta_id')->constrained('ventas')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->decimal('cantidad', 12, 3);
            $table->decimal('precio_unitario_usd', 10, 2);
            $table->decimal('subtotal_usd', 12, 2);
            $table->decimal('subtotal_bs', 14, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detalle_ventas');
        Schema::dropIfExists('ventas');
        Schema::dropIfExists('movimientos_kardex');
        Schema::dropIfExists('detalle_compras');
        Schema::dropIfExists('compras');
        Schema::dropIfExists('ordenes_produccion');
        Schema::dropIfExists('recetas');
        Schema::dropIfExists('productos');
        Schema::dropIfExists('insumos');
        Schema::dropIfExists('proveedores');
        Schema::dropIfExists('configuraciones');
    }
};
