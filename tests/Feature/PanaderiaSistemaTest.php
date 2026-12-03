<?php

namespace Tests\Feature;

use App\Models\Configuracion;
use App\Models\Insumo;
use App\Models\MovimientoKardex;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PanaderiaSistemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_autenticacion_por_cedula_y_acceso_al_dashboard(): void
    {
        $respuesta = $this->post('/login', [
            'identificador' => 'V-11458920',
            'password' => 'admin123',
        ]);

        $respuesta->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $dashboard = $this->get('/');
        $dashboard->assertStatus(200);
        $dashboard->assertSee('Panadería y Pastelería "El Señor", C.A.', false);

        // Verificar que todas las vistas principales carguen sin errores (HTTP 200)
        $this->get(route('insumos.index'))->assertStatus(200);
        $this->get(route('produccion.index'))->assertStatus(200);
        $this->get(route('productos.index'))->assertStatus(200);
        $this->get(route('compras.index'))->assertStatus(200);
        $this->get(route('pos.index'))->assertStatus(200);
        $this->get(route('encargos.index'))->assertStatus(200);
        $this->get(route('reportes.index'))->assertStatus(200);
        $this->get(route('reportes.pdf', 'cierre-caja'))->assertStatus(200);
        $this->get(route('reportes.pdf', 'kardex'))->assertStatus(200);
        $this->get(route('reportes.pdf', 'produccion'))->assertStatus(200);
        $this->get(route('reportes.pdf', 'stock-critico'))->assertStatus(200);
        $this->get(route('reportes.pdf', 'reposicion-proveedores'))->assertStatus(200);
        $this->get(route('usuarios.index'))->assertStatus(200);

        $primeraVenta = Venta::query()->firstOrFail();
        $this->get(route('pos.factura', $primeraVenta))->assertStatus(200);

        // Si intenta iniciar sesión con una contraseña incorrecta (incluso teniendo sesión previa), se cierra la sesión y rechaza el acceso
        $intentoFallido = $this->post('/login', [
            'identificador' => 'V-11458920',
            'password' => 'contraseña_falsa_999',
        ]);
        $intentoFallido->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_orden_de_produccion_descuenta_insumos_y_suma_panes_al_mostrador(): void
    {
        $panadero = User::query()->where('cedula', 'V-18945120')->firstOrFail();
        $panCanilla = Producto::query()->where('codigo', 'PROD-001')->firstOrFail();
        $harina = Insumo::query()->where('codigo', 'INS-001')->firstOrFail();
        $levadura = Insumo::query()->where('codigo', 'INS-004')->firstOrFail();

        $stockHarinaInicial = (float) $harina->stock_actual;
        $stockLevaduraInicial = (float) $levadura->stock_actual;
        $stockCanillaInicial = (float) $panCanilla->stock_actual;

        // 1 tanda de 50 panes canilla consume 6 kg de harina y 0.120 kg de levadura
        $respuesta = $this->actingAs($panadero)->post(route('produccion.ordenes.store'), [
            'producto_id' => $panCanilla->id,
            'tandas_horneadas' => 1,
            'merma_horno' => 1,
            'observaciones' => 'Prueba automatizada de horneado',
        ]);

        $respuesta->assertRedirect(route('produccion.index'));
        $respuesta->assertSessionHas('exito');

        $harina->refresh();
        $levadura->refresh();
        $panCanilla->refresh();

        $this->assertEqualsWithDelta($stockHarinaInicial - 6.000, (float) $harina->stock_actual, 0.001);
        $this->assertEqualsWithDelta($stockLevaduraInicial - 0.120, (float) $levadura->stock_actual, 0.001);
        // 50 esperados - 1 merma = 49 panes buenos sumados al mostrador
        $this->assertEqualsWithDelta($stockCanillaInicial + 49, (float) $panCanilla->stock_actual, 0.01);
    }

    public function test_facturacion_pos_multimoneda_descuenta_stock_y_registra_kardex(): void
    {
        $cajero = User::query()->where('cedula', 'V-27451890')->firstOrFail();
        $panCanilla = Producto::query()->where('codigo', 'PROD-001')->firstOrFail();
        $stockInicial = (float) $panCanilla->stock_actual;

        $respuesta = $this->actingAs($cajero)->post(route('pos.facturar'), [
            'cliente_nombre' => 'Juan Pérez',
            'cliente_cedula' => 'V-15236987',
            'metodo_pago' => 'Pago Móvil',
            'referencia_pago' => '9988',
            'items' => [
                [
                    'producto_id' => $panCanilla->id,
                    'cantidad' => 10,
                ],
            ],
        ]);

        $respuesta->assertSessionHas('exito');
        $panCanilla->refresh();

        $this->assertEqualsWithDelta($stockInicial - 10, (float) $panCanilla->stock_actual, 0.01);
        $this->assertDatabaseHas('ventas', [
            'cliente_cedula' => 'V-15236987',
            'subtotal_usd' => 3.50,
            'iva_usd' => 0.56,
            'total_usd' => 4.06,
        ]);
        $this->assertTrue(
            MovimientoKardex::query()
                ->where('tipo_movimiento', 'SALIDA_VENTA')
                ->where('item_id', $panCanilla->id)
                ->exists()
        );
    }

    public function test_panadero_puede_retirar_sacos_e_insumos_del_almacen_y_se_descuenta(): void
    {
        $panadero = User::query()->where('cedula', 'V-18945120')->firstOrFail();
        $harina = Insumo::query()->where('codigo', 'INS-001')->firstOrFail();
        $azucar = Insumo::query()->where('codigo', 'INS-002')->firstOrFail();

        $stockHarinaInicial = (float) $harina->stock_actual;
        $stockAzucarInicial = (float) $azucar->stock_actual;

        // Retiro de 1 saco de harina (45 kg) y 10 kg de azúcar para mesa de amasado
        $respuesta = $this->actingAs($panadero)->post(route('insumos.retirar'), [
            'motivo_retiro' => 'Abastecimiento de mesa de amasado y panificación',
            'items' => [
                [
                    'insumo_id' => $harina->id,
                    'cantidad' => 45.000,
                ],
                [
                    'insumo_id' => $azucar->id,
                    'cantidad' => 10.000,
                ],
            ],
        ]);

        $respuesta->assertSessionHas('exito');

        $harina->refresh();
        $azucar->refresh();

        $this->assertEqualsWithDelta($stockHarinaInicial - 45.000, (float) $harina->stock_actual, 0.001);
        $this->assertEqualsWithDelta($stockAzucarInicial - 10.000, (float) $azucar->stock_actual, 0.001);
        $this->assertTrue(
            MovimientoKardex::query()
                ->where('tipo_movimiento', 'RETIRO_ALMACEN')
                ->where('item_id', $harina->id)
                ->exists()
        );
    }

    public function test_facturacion_pos_rechaza_cliente_vacio_y_permite_pesaje_con_cliente_valido(): void
    {
        $cajero = User::query()->where('cedula', 'V-27451890')->firstOrFail();
        $jamon = Producto::query()->where('codigo', 'PROD-006')->firstOrFail();
        $stockInicial = (float) $jamon->stock_actual;

        // 1. Facturar sin cédula ni nombre del cliente debe ser RECHAZADO
        $respVacio = $this->actingAs($cajero)->post(route('pos.facturar'), [
            'cliente_nombre' => '',
            'cliente_cedula' => '',
            'metodo_pago' => 'Efectivo Bs.',
            'referencia_pago' => '',
            'items' => [
                [
                    'producto_id' => $jamon->id,
                    'cantidad' => 0.250,
                ],
            ],
        ]);
        $respVacio->assertSessionHasErrors(['cliente_nombre', 'cliente_cedula']);

        // 2. Facturar con cédula falsa V-00000000 debe ser RECHAZADO
        $respCeros = $this->actingAs($cajero)->post(route('pos.facturar'), [
            'cliente_nombre' => 'Cliente Prueba',
            'cliente_cedula' => 'V-00000000',
            'metodo_pago' => 'Efectivo Bs.',
            'items' => [
                [
                    'producto_id' => $jamon->id,
                    'cantidad' => 0.250,
                ],
            ],
        ]);
        $respCeros->assertSessionHasErrors(['cliente_cedula']);

        // 3. Venta de 250 gramos (0.250 kg) con cliente real se factura correctamente
        $respuesta = $this->actingAs($cajero)->post(route('pos.facturar'), [
            'cliente_nombre' => 'Laura Mendoza',
            'cliente_cedula' => 'V-21333444',
            'metodo_pago' => 'Efectivo Bs.',
            'referencia_pago' => '',
            'items' => [
                [
                    'producto_id' => $jamon->id,
                    'cantidad' => 0.250,
                ],
            ],
        ]);

        $respuesta->assertSessionHas('exito');
        $jamon->refresh();

        $this->assertEqualsWithDelta($stockInicial - 0.250, (float) $jamon->stock_actual, 0.001);
        $this->assertDatabaseHas('ventas', [
            'cliente_nombre' => 'Laura Mendoza',
            'cliente_cedula' => 'V-21333444',
        ]);
    }

    public function test_sincronizacion_automatica_tasa_bcv_desde_api(): void
    {
        Http::fake([
            've.dolarapi.com/*' => Http::response([
                'fuente' => 'oficial',
                'nombre' => 'Oficial',
                'promedio' => 52.75,
            ], 200),
        ]);

        $admin = User::query()->where('cedula', 'V-11458920')->firstOrFail();

        $respuesta = $this->actingAs($admin)->post(route('configuracion.tasa.sync'));

        $respuesta->assertSessionHas('exito');
        $this->assertEquals(52.75, (float) Configuracion::obtener('tasa_bcv'));
    }

    public function test_registro_compra_con_multiples_productos_e_insumos_y_asociacion_proveedor(): void
    {
        $admin = User::query()->where('cedula', 'V-11458920')->firstOrFail();
        $harina = Insumo::query()->where('codigo', 'INS-001')->firstOrFail();
        $azucar = Insumo::query()->where('codigo', 'INS-002')->firstOrFail();
        $refresco = Producto::query()->where('codigo', 'PROD-008')->firstOrFail();

        $stockHarinaAnt = (float) $harina->stock_actual;
        $stockAzucarAnt = (float) $azucar->stock_actual;
        $stockRefrescoAnt = (float) $refresco->stock_actual;

        // 1. Registrar nuevo proveedor asociando múltiples insumos de una vez
        $respProv = $this->actingAs($admin)->post(route('proveedores.store'), [
            'rif' => 'J-41258963-1',
            'razon_social' => 'Distribuidora Integral Carabobo, C.A.',
            'telefono' => '0414-4587963',
            'direccion' => 'Zona Industrial Guacara, Edo. Carabobo',
            'correo' => 'ventas@distcarabobo.com',
            'contacto_nombre' => 'Luis Bolívar',
            'insumos_ids' => [$harina->id, $azucar->id],
        ]);
        $respProv->assertSessionHas('exito');

        // 2. Registrar factura de compra con múltiples renglones (2 insumos + 1 producto)
        $respCompra = $this->actingAs($admin)->post(route('compras.store'), [
            'numero_factura' => 'FAC-MULTI-0099',
            'proveedor_id' => $harina->fresh()->proveedor_id,
            'fecha_compra' => now()->toDateString(),
            'observaciones' => 'Compra multimercancía de prueba',
            'items' => [
                [
                    'tipo_item' => 'insumo',
                    'item_id' => $harina->id,
                    'cantidad' => 25,
                    'costo_unitario_usd' => 1.15,
                    'fecha_vencimiento_lote' => now()->addMonths(4)->toDateString(),
                ],
                [
                    'tipo_item' => 'insumo',
                    'item_id' => $azucar->id,
                    'cantidad' => 15,
                    'costo_unitario_usd' => 1.30,
                    'fecha_vencimiento_lote' => now()->addMonths(6)->toDateString(),
                ],
                [
                    'tipo_item' => 'producto',
                    'item_id' => $refresco->id,
                    'cantidad' => 12,
                    'costo_unitario_usd' => 1.10,
                ],
            ],
        ]);

        $respCompra->assertSessionHas('exito');

        $this->assertEqualsWithDelta($stockHarinaAnt + 25, (float) $harina->fresh()->stock_actual, 0.001);
        $this->assertEqualsWithDelta($stockAzucarAnt + 15, (float) $azucar->fresh()->stock_actual, 0.001);
        $this->assertEqualsWithDelta($stockRefrescoAnt + 12, (float) $refresco->fresh()->stock_actual, 0.001);

        $this->assertDatabaseHas('compras', [
            'numero_factura' => 'FAC-MULTI-0099',
            'total_usd' => 61.45,
        ]);
    }

    public function test_validaciones_rechazan_formatos_invalidos_y_pagos_sin_referencia(): void
    {
        $admin = User::query()->where('cedula', 'V-11458920')->firstOrFail();
        $panCanilla = Producto::query()->where('codigo', 'PROD-001')->firstOrFail();

        // RIF inválido y teléfono inválido
        $respProvInvalido = $this->actingAs($admin)->post(route('proveedores.store'), [
            'rif' => '12345',
            'razon_social' => 'AB',
            'telefono' => '999',
            'direccion' => 'Av',
        ]);
        $respProvInvalido->assertSessionHasErrors(['rif', 'razon_social', 'telefono', 'direccion']);

        // Pago Móvil sin referencia bancaria debe ser rechazado
        $respPosSinRef = $this->actingAs($admin)->post(route('pos.facturar'), [
            'cliente_nombre' => 'Pedro Pérez',
            'cliente_cedula' => 'V-12345678',
            'metodo_pago' => 'Pago Móvil',
            'referencia_pago' => '',
            'items' => [
                [
                    'producto_id' => $panCanilla->id,
                    'cantidad' => 2,
                ],
            ],
        ]);
        $respPosSinRef->assertSessionHas('error');
    }

    public function test_agendamiento_de_encargos_anulacion_factura_y_restriccion_edicion_panadero(): void
    {
        $admin = User::query()->where('cedula', 'V-11458920')->firstOrFail();
        $panadero = User::query()->where('cedula', 'V-18945120')->firstOrFail();
        $cajero = User::query()->where('cedula', 'V-27451890')->firstOrFail();
        $harina = Insumo::query()->where('codigo', 'INS-001')->firstOrFail();
        $panCanilla = Producto::query()->where('codigo', 'PROD-001')->firstOrFail();

        // 1. El panadero no tiene permiso para editar la ficha maestra de insumos (solo funciones de panadero)
        $respEdicionPanadero = $this->actingAs($panadero)->put(route('insumos.update', $harina), [
            'nombre' => 'Intento Edición',
            'categoria' => 'Secos y Harinas',
            'unidad_medida' => 'kg',
            'stock_minimo' => 10,
            'costo_usd' => 2.00,
        ]);
        $respEdicionPanadero->assertRedirect(route('dashboard'));

        // 2. El cajero agenda un encargo especial en horario laboral y el cliente se guarda en el directorio de clientes frecuentes
        $respEncargo = $this->actingAs($cajero)->post(route('encargos.store'), [
            'cliente_cedula' => 'V-20456789',
            'cliente_nombre' => 'Gabriela Mendoza',
            'cliente_telefono' => '0414-7894561',
            'descripcion_pedido' => 'Torta de Piña 2 Kg + 30 Mini Cachitos',
            'dedicatoria' => 'Feliz Aniversario',
            'fecha_entrega' => now()->addDays(2)->setTime(15, 0)->format('Y-m-d H:i:s'),
            'monto_total_usd' => 40.00,
            'abono_usd' => 20.00,
            'metodo_pago' => 'Pago Móvil',
            'referencia_pago' => '774411',
        ]);
        $respEncargo->assertSessionHas('exito');
        $this->assertDatabaseHas('clientes', ['cedula' => 'V-20456789']);
        $this->assertDatabaseHas('encargos', ['cliente_cedula' => 'V-20456789', 'saldo_pendiente_usd' => 20.00]);

        // 3. El administrador anula una factura y el inventario se reversa automáticamente
        $venta = Venta::query()->firstOrFail();
        $stockAntesAnular = (float) $panCanilla->fresh()->stock_actual;

        $respAnular = $this->actingAs($admin)->post(route('pos.anular', $venta), [
            'motivo_anulacion' => 'Devolución autorizada por gerencia para prueba',
        ]);
        $respAnular->assertSessionHas('exito');
        $this->assertEquals('anulada', $venta->fresh()->estado);
        $this->assertGreaterThan($stockAntesAnular, (float) $panCanilla->fresh()->stock_actual);
    }

    public function test_flujo_completo_cajero_navegacion_validaciones_reportes_y_encargos(): void
    {
        $cajero = User::query()->where('cedula', 'V-27451890')->firstOrFail();
        $venta = Venta::query()->firstOrFail();

        // 1. Todas las vistas y reportes del Cajero deben responder HTTP 200
        $this->actingAs($cajero)->get(route('dashboard'))->assertStatus(200);
        $this->actingAs($cajero)->get(route('pos.index'))->assertStatus(200);
        $this->actingAs($cajero)->get(route('pos.factura', $venta))->assertStatus(200);
        $this->actingAs($cajero)->get(route('encargos.index'))->assertStatus(200);
        $this->actingAs($cajero)->get(route('productos.index', ['buscar' => 'Canilla']))->assertStatus(200);
        $this->actingAs($cajero)->get(route('reportes.index', ['tipo_movimiento' => 'SALIDA_VENTA']))->assertStatus(200);
        $this->actingAs($cajero)->get(route('reportes.pdf', 'cierre-caja'))->assertStatus(200);
        $this->actingAs($cajero)->get(route('reportes.pdf', 'kardex'))->assertStatus(200);

        // 2. El Cajero no debe tener acceso a módulos de Almacén, Producción, Compras ni Usuarios
        $this->actingAs($cajero)->get(route('insumos.index'))->assertRedirect(route('dashboard'));
        $this->actingAs($cajero)->get(route('produccion.index'))->assertRedirect(route('dashboard'));
        $this->actingAs($cajero)->get(route('compras.index'))->assertRedirect(route('dashboard'));
        $this->actingAs($cajero)->get(route('usuarios.index'))->assertRedirect(route('dashboard'));

        // 3. Validación de encargo con abono mayor al total o sin referencia en Pago Móvil
        $respEncargoInvalido = $this->actingAs($cajero)->post(route('encargos.store'), [
            'cliente_cedula' => 'V-19548231',
            'cliente_nombre' => 'Elena Bolívar',
            'cliente_telefono' => '0412-4895123',
            'descripcion_pedido' => 'Torta de Chocolate 2 Kg',
            'fecha_entrega' => now()->addDay()->setTime(14, 0)->format('Y-m-d H:i:s'),
            'monto_total_usd' => 30.00,
            'abono_usd' => 15.00,
            'metodo_pago' => 'Pago Móvil',
            'referencia_pago' => '',
        ]);
        $respEncargoInvalido->assertSessionHas('error');

        // 4. Validación de encargo fuera del horario de trabajo (Ej: 04:00 a.m.)
        $respFueraHorario = $this->actingAs($cajero)->post(route('encargos.store'), [
            'cliente_cedula' => 'V-19548231',
            'cliente_nombre' => 'Elena Bolívar',
            'cliente_telefono' => '0412-4895123',
            'descripcion_pedido' => 'Torta de Chocolate 2 Kg',
            'fecha_entrega' => now()->addDay()->setTime(4, 0)->format('Y-m-d H:i:s'),
            'monto_total_usd' => 30.00,
            'abono_usd' => 15.00,
            'metodo_pago' => 'Pago Móvil',
            'referencia_pago' => '123456',
        ]);
        $respFueraHorario->assertSessionHas('error');
    }

    public function test_iva_fijo_16_en_pos_y_efectivo_sin_referencia_en_pos_y_encargos(): void
    {
        $cajero = User::query()->where('cedula', 'V-27451890')->firstOrFail();
        $panCanilla = Producto::query()->where('codigo', 'PROD-001')->firstOrFail();

        // 1. Aunque se envíe porcentaje_iva = 0, el POS fuerza siempre el 16% legal y limpia la referencia en efectivo
        $respPos = $this->actingAs($cajero)->post(route('pos.facturar'), [
            'cliente_nombre' => 'Carlos Rivas',
            'cliente_cedula' => 'V-18222333',
            'metodo_pago' => 'Efectivo USD',
            'referencia_pago' => '999999',
            'porcentaje_iva' => 0,
            'items' => [
                [
                    'producto_id' => $panCanilla->id,
                    'cantidad' => 10,
                ],
            ],
        ]);
        $respPos->assertSessionHas('exito');
        $this->assertDatabaseHas('ventas', [
            'cliente_cedula' => 'V-18222333',
            'subtotal_usd' => 3.50,
            'iva_usd' => 0.56,
            'total_usd' => 4.06,
            'metodo_pago' => 'Efectivo USD',
            'referencia_pago' => null,
        ]);

        // 2. Encargo con fecha_entrega_dia + fecha_entrega_hora en efectivo guarda referencia en null
        $respEncEfectivo = $this->actingAs($cajero)->post(route('encargos.store'), [
            'cliente_cedula' => 'V-18222333',
            'cliente_nombre' => 'Carlos Rivas',
            'cliente_telefono' => '0414-7654321',
            'descripcion_pedido' => 'Torta Tres Leches 1.5 Kg',
            'fecha_entrega_dia' => now()->addDays(2)->format('Y-m-d'),
            'fecha_entrega_hora' => '14:30',
            'monto_total_usd' => 25.00,
            'abono_usd' => 10.00,
            'metodo_pago' => 'Efectivo USD',
            'referencia_pago' => '123456',
        ]);
        $respEncEfectivo->assertSessionHas('exito');
        $this->assertDatabaseHas('encargos', [
            'cliente_cedula' => 'V-18222333',
            'metodo_pago' => 'Efectivo USD',
            'referencia_pago' => null,
        ]);

        // 3. Encargo con día anterior debe ser rechazado
        $respDiaPasado = $this->actingAs($cajero)->post(route('encargos.store'), [
            'cliente_cedula' => 'V-18222333',
            'cliente_nombre' => 'Carlos Rivas',
            'cliente_telefono' => '0414-7654321',
            'descripcion_pedido' => 'Torta de Zanahoria',
            'fecha_entrega_dia' => now()->subDay()->format('Y-m-d'),
            'fecha_entrega_hora' => '10:00',
            'monto_total_usd' => 20.00,
            'abono_usd' => 10.00,
            'metodo_pago' => 'Efectivo USD',
        ]);
        $respDiaPasado->assertSessionHasErrors('fecha_entrega');
    }

    public function test_pago_mixto_y_controles_estrictos_de_seguridad_y_roles(): void
    {
        $cajero = User::query()->where('cedula', 'V-27451890')->firstOrFail();
        $panadero = User::query()->where('cedula', 'V-18945120')->firstOrFail();
        $admin = User::query()->where('cedula', 'V-11458920')->firstOrFail();
        $panCanilla = Producto::query()->where('codigo', 'PROD-001')->firstOrFail();

        // 1. Pago Mixto sin monto en efectivo debe ser rechazado
        $respMixtoIncompleto = $this->actingAs($cajero)->post(route('pos.facturar'), [
            'cliente_nombre' => 'Andrés Silva',
            'cliente_cedula' => 'V-16777888',
            'metodo_pago' => 'Pago Mixto',
            'referencia_pago' => '458912',
            'items' => [
                ['producto_id' => $panCanilla->id, 'cantidad' => 10],
            ],
        ]);
        $respMixtoIncompleto->assertSessionHas('error');

        // 2. Pago Mixto válido (parte en efectivo $ + parte Pago Móvil)
        $respMixtoOk = $this->actingAs($cajero)->post(route('pos.facturar'), [
            'cliente_nombre' => 'Andrés Silva',
            'cliente_cedula' => 'V-16777888',
            'metodo_pago' => 'Pago Mixto',
            'mixto_tipo_efectivo' => 'usd',
            'mixto_monto_efectivo' => 2.00,
            'mixto_tipo_digital' => 'Pago Móvil',
            'referencia_pago' => '458912',
            'items' => [
                ['producto_id' => $panCanilla->id, 'cantidad' => 10],
            ],
        ]);
        $respMixtoOk->assertSessionHas('exito');
        $this->assertDatabaseHas('ventas', [
            'cliente_cedula' => 'V-16777888',
            'metodo_pago' => 'Mixto (Ef.$+P.Móvil)',
            'referencia_pago' => '458912',
        ]);

        // 3. Seguridad de roles: cajero y panadero NO pueden cambiar tasa BCV
        $this->actingAs($cajero)->post(route('configuracion.tasa'), ['tasa_bcv' => 999])->assertRedirect(route('dashboard'));
        $this->actingAs($panadero)->post(route('configuracion.tasa.sync'))->assertRedirect(route('dashboard'));

        // 4. Seguridad de roles: panadero NO puede ver reportes generales ni exportar cierre de caja
        $this->actingAs($panadero)->get(route('reportes.index'))->assertRedirect(route('dashboard'));
        $this->actingAs($panadero)->get(route('reportes.pdf', 'cierre-caja'))->assertRedirect(route('dashboard'));
        $this->actingAs($admin)->get(route('reportes.pdf', 'tipo-inexistente'))->assertStatus(404);

        // 5. Cabeceras de seguridad HTTP en respuestas autenticadas
        $dashResp = $this->actingAs($admin)->get(route('dashboard'));
        $dashResp->assertHeader('X-Content-Type-Options', 'nosniff');
        $dashResp->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertStringContainsString('no-store', (string) $dashResp->headers->get('Cache-Control'));

        // 6. Rate limiting en recuperación de contraseña por pregunta de seguridad
        for ($i = 0; $i < 6; $i++) {
            $respRec = $this->post(route('recuperar.post'), [
                'cedula' => 'V-11458920',
                'respuesta_seguridad' => 'respuesta_incorrecta',
                'nueva_password' => 'nueva1234',
                'nueva_password_confirmation' => 'nueva1234',
            ]);
        }
        $respRec->assertSessionHas('error');
        $this->assertStringContainsString('Demasiados intentos', (string) session('error'));
    }
}
