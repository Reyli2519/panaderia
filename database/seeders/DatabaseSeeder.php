<?php

namespace Database\Seeders;

use App\Models\BitacoraSeguridad;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Configuracion;
use App\Models\DetalleCompra;
use App\Models\DetalleVenta;
use App\Models\Encargo;
use App\Models\Insumo;
use App\Models\MovimientoKardex;
use App\Models\OrdenProduccion;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Receta;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Configuraciones Corporativas y Tasa BCV
        Configuracion::actualizarValor('razon_social', 'Panadería y Pastelería "El Señor", C.A.', 'Razón Social de la Empresa');
        Configuracion::actualizarValor('rif', 'J-50189432-8', 'RIF Fiscal');
        Configuracion::actualizarValor('direccion', 'Av. Piar, cruce con Calle Sucre, Local N° 14, Sector Centro, Guacara, Estado Carabobo', 'Dirección Fiscal');
        Configuracion::actualizarValor('representante_legal', 'Roberto Méndez (C.I: V-11.458.920)', 'Representante Legal');
        if (Configuracion::obtener('tasa_bcv') === '') {
            Configuracion::actualizarValor('tasa_bcv', '45.50', 'Tasa Oficial BCV (Bs./USD)');
        }
        Configuracion::actualizarValor('porcentaje_iva', '16', 'Porcentaje de IVA (%)');

        // 2. Usuarios por Rol (Administrador, Maestro Panadero, Cajero)
        $admin = User::query()->updateOrCreate(
            ['cedula' => 'V-11458920'],
            [
                'nombre' => 'Roberto Méndez (Gerente General)',
                'email' => 'admin@elsenor.com',
                'rol' => 'administrador',
                'password' => Hash::make('admin123'),
                'pregunta_seguridad' => '¿En qué calle está ubicada la panadería?',
                'respuesta_seguridad' => 'calle sucre',
                'activo' => true,
            ]
        );

        $panadero = User::query()->updateOrCreate(
            ['cedula' => 'V-18945120'],
            [
                'nombre' => 'Carlos Pérez (Maestro Panadero)',
                'email' => 'panadero@elsenor.com',
                'rol' => 'panadero',
                'password' => Hash::make('panadero123'),
                'pregunta_seguridad' => '¿Cuál es su especialidad de panificación?',
                'respuesta_seguridad' => 'canilla',
                'activo' => true,
            ]
        );

        $cajero = User::query()->updateOrCreate(
            ['cedula' => 'V-27451890'],
            [
                'nombre' => 'María Rodríguez (Atención en Mostrador)',
                'email' => 'cajero@elsenor.com',
                'rol' => 'cajero',
                'password' => Hash::make('cajero123'),
                'pregunta_seguridad' => '¿Municipio donde reside?',
                'respuesta_seguridad' => 'guacara',
                'activo' => true,
            ]
        );

        // 3. Proveedores
        $molino = Proveedor::query()->updateOrCreate(
            ['rif' => 'J-30145892-1'],
            [
                'razon_social' => 'Molinos Industriales de Carabobo, C.A.',
                'telefono' => '0241-8574120',
                'direccion' => 'Zona Industrial Municipal Norte, Valencia, Edo. Carabobo',
                'correo' => 'ventas@molinoscarabobo.com',
                'contacto_nombre' => 'Ing. Luis Hernández',
            ]
        );

        $lacteos = Proveedor::query()->updateOrCreate(
            ['rif' => 'J-40215984-3'],
            [
                'razon_social' => 'Distribuidora Láctea y Charcutera El Centro, C.A.',
                'telefono' => '0245-5648912',
                'direccion' => 'Av. Bolívar, Sector Centro, Guacara, Edo. Carabobo',
                'correo' => 'pedidos@lacteoselcentro.com',
                'contacto_nombre' => 'Sra. Carmen Silva',
            ]
        );

        $avicola = Proveedor::query()->updateOrCreate(
            ['rif' => 'J-29845120-7'],
            [
                'razon_social' => 'Avícola y Suministros Pasteleros La Granja, C.A.',
                'telefono' => '0414-4258963',
                'direccion' => 'Carretera Nacional Guacara - San Joaquín, Edo. Carabobo',
                'correo' => 'despacho@avicolalagranja.com',
                'contacto_nombre' => 'Sr. José Gregorio Salas',
            ]
        );

        // 4. Insumos de Almacén (con Semáforo Óptimo, Preventivo y Crítico)
        $harina = Insumo::query()->updateOrCreate(
            ['codigo' => 'INS-001'],
            [
                'nombre' => 'Harina de Trigo Panadera (Saco 45 kg)',
                'categoria' => 'Secos y Harinas',
                'unidad_medida' => 'kg',
                'stock_actual' => 180.000,
                'stock_minimo' => 45.000,
                'costo_usd' => 0.95,
                'fecha_vencimiento' => Carbon::today()->addMonths(4),
                'proveedor_id' => $molino->id,
            ]
        );

        $azucar = Insumo::query()->updateOrCreate(
            ['codigo' => 'INS-002'],
            [
                'nombre' => 'Azúcar Refinada Blanca',
                'categoria' => 'Secos y Harinas',
                'unidad_medida' => 'kg',
                'stock_actual' => 42.000,
                'stock_minimo' => 15.000,
                'costo_usd' => 1.15,
                'fecha_vencimiento' => Carbon::today()->addMonths(6),
                'proveedor_id' => $molino->id,
            ]
        );

        $sal = Insumo::query()->updateOrCreate(
            ['codigo' => 'INS-003'],
            [
                'nombre' => 'Sal Refinada Yodada',
                'categoria' => 'Secos y Harinas',
                'unidad_medida' => 'kg',
                'stock_actual' => 18.000,
                'stock_minimo' => 5.000,
                'costo_usd' => 0.55,
                'fecha_vencimiento' => Carbon::today()->addMonths(10),
                'proveedor_id' => $molino->id,
            ]
        );

        $levadura = Insumo::query()->updateOrCreate(
            ['codigo' => 'INS-004'],
            [
                'nombre' => 'Levadura Instantánea Seca',
                'categoria' => 'Fermentos y Aditivos',
                'unidad_medida' => 'kg',
                'stock_actual' => 1.800, // Nivel crítico/preventivo para demostrar alerta
                'stock_minimo' => 2.000,
                'costo_usd' => 6.80,
                'fecha_vencimiento' => Carbon::today()->addDays(12),
                'proveedor_id' => $molino->id,
            ]
        );

        $manteca = Insumo::query()->updateOrCreate(
            ['codigo' => 'INS-005'],
            [
                'nombre' => 'Manteca Vegetal Panadera',
                'categoria' => 'Grasas y Aceites',
                'unidad_medida' => 'kg',
                'stock_actual' => 24.000,
                'stock_minimo' => 8.000,
                'costo_usd' => 2.40,
                'fecha_vencimiento' => Carbon::today()->addMonths(3),
                'proveedor_id' => $molino->id,
            ]
        );

        $huevos = Insumo::query()->updateOrCreate(
            ['codigo' => 'INS-006'],
            [
                'nombre' => 'Huevos Frescos seleccionados',
                'categoria' => 'Avícola y Pastelería',
                'unidad_medida' => 'und',
                'stock_actual' => 180.000,
                'stock_minimo' => 90.000,
                'costo_usd' => 0.16,
                'fecha_vencimiento' => Carbon::today()->addDays(9),
                'proveedor_id' => $avicola->id,
            ]
        );

        $leche = Insumo::query()->updateOrCreate(
            ['codigo' => 'INS-007'],
            [
                'nombre' => 'Leche Líquida Pasteurizada',
                'categoria' => 'Lácteos y Refrigerados',
                'unidad_medida' => 'l',
                'stock_actual' => 14.000,
                'stock_minimo' => 15.000, // En alerta roja de stock mínimo y vencimiento próximo
                'costo_usd' => 1.50,
                'fecha_vencimiento' => Carbon::today()->addDays(4),
                'proveedor_id' => $lacteos->id,
            ]
        );

        $chocolate = Insumo::query()->updateOrCreate(
            ['codigo' => 'INS-008'],
            [
                'nombre' => 'Cobertura de Chocolate Oscuro Pastelero',
                'categoria' => 'Avícola y Pastelería',
                'unidad_medida' => 'kg',
                'stock_actual' => 8.500,
                'stock_minimo' => 3.000,
                'costo_usd' => 5.90,
                'fecha_vencimiento' => Carbon::today()->addMonths(5),
                'proveedor_id' => $avicola->id,
            ]
        );

        $jamonInsumo = Insumo::query()->updateOrCreate(
            ['codigo' => 'INS-009'],
            [
                'nombre' => 'Jamón Ahumado para Cachitos y Rellenos',
                'categoria' => 'Charcutería de Producción',
                'unidad_medida' => 'kg',
                'stock_actual' => 9.200,
                'stock_minimo' => 5.000,
                'costo_usd' => 6.20,
                'fecha_vencimiento' => Carbon::today()->addDays(6),
                'proveedor_id' => $lacteos->id,
            ]
        );

        $quesoInsumo = Insumo::query()->updateOrCreate(
            ['codigo' => 'INS-010'],
            [
                'nombre' => 'Queso Blanco Semiduro para Panadería',
                'categoria' => 'Lácteos y Refrigerados',
                'unidad_medida' => 'kg',
                'stock_actual' => 11.000,
                'stock_minimo' => 5.000,
                'costo_usd' => 5.40,
                'fecha_vencimiento' => Carbon::today()->addDays(8),
                'proveedor_id' => $lacteos->id,
            ]
        );

        // 5. Catálogo de Productos Terminados (Elaborados en Horno y Charcutería/Bebidas)
        $panCanilla = Producto::query()->updateOrCreate(
            ['codigo' => 'PROD-001'],
            [
                'nombre' => 'Pan Canilla Tradicional',
                'categoria' => 'Panadería',
                'precio_usd' => 0.35,
                'stock_actual' => 95,
                'stock_minimo' => 25,
                'es_elaborado' => true,
                'tamano_tanda_base' => 50,
                'unidad_medida' => 'und',
            ]
        );

        $panFrances = Producto::query()->updateOrCreate(
            ['codigo' => 'PROD-002'],
            [
                'nombre' => 'Pan Francés Crocante',
                'categoria' => 'Panadería',
                'precio_usd' => 0.15,
                'stock_actual' => 160,
                'stock_minimo' => 50,
                'es_elaborado' => true,
                'tamano_tanda_base' => 100,
                'unidad_medida' => 'und',
            ]
        );

        $panDulce = Producto::query()->updateOrCreate(
            ['codigo' => 'PROD-003'],
            [
                'nombre' => 'Pan Dulce Azucarado / Piñita',
                'categoria' => 'Panadería',
                'precio_usd' => 0.40,
                'stock_actual' => 45,
                'stock_minimo' => 20,
                'es_elaborado' => true,
                'tamano_tanda_base' => 40,
                'unidad_medida' => 'und',
            ]
        );

        $cachito = Producto::query()->updateOrCreate(
            ['codigo' => 'PROD-004'],
            [
                'nombre' => 'Cachito de Jamón Artesanal',
                'categoria' => 'Panadería',
                'precio_usd' => 1.20,
                'stock_actual' => 28,
                'stock_minimo' => 15,
                'es_elaborado' => true,
                'tamano_tanda_base' => 30,
                'unidad_medida' => 'und',
            ]
        );

        $tortaChocolate = Producto::query()->updateOrCreate(
            ['codigo' => 'PROD-005'],
            [
                'nombre' => 'Porción de Torta de Chocolate Especial',
                'categoria' => 'Pastelería',
                'precio_usd' => 2.50,
                'stock_actual' => 16,
                'stock_minimo' => 6,
                'es_elaborado' => true,
                'tamano_tanda_base' => 12,
                'unidad_medida' => 'und',
            ]
        );

        $jamonMostrador = Producto::query()->updateOrCreate(
            ['codigo' => 'PROD-006'],
            [
                'nombre' => 'Jamón de Espalda Seleccionado (Por Kg)',
                'categoria' => 'Charcutería',
                'precio_usd' => 8.90,
                'stock_actual' => 12.50,
                'stock_minimo' => 4.00,
                'es_elaborado' => false,
                'tamano_tanda_base' => 1,
                'unidad_medida' => 'kg',
            ]
        );

        $quesoAmarillo = Producto::query()->updateOrCreate(
            ['codigo' => 'PROD-007'],
            [
                'nombre' => 'Queso Amarillo Tipo Gouda (Por Kg)',
                'categoria' => 'Charcutería',
                'precio_usd' => 11.50,
                'stock_actual' => 8.00,
                'stock_minimo' => 3.00,
                'es_elaborado' => false,
                'tamano_tanda_base' => 1,
                'unidad_medida' => 'kg',
            ]
        );

        $refresco = Producto::query()->updateOrCreate(
            ['codigo' => 'PROD-008'],
            [
                'nombre' => 'Refresco Familiar 1.5 Litros',
                'categoria' => 'Bebidas y Víveres',
                'precio_usd' => 1.80,
                'stock_actual' => 24,
                'stock_minimo' => 8,
                'es_elaborado' => false,
                'tamano_tanda_base' => 1,
                'unidad_medida' => 'und',
            ]
        );

        // 6. Recetario Estandarizado (Exacto según Anexo Técnico del Proyecto)
        // Receta 1: 1 tanda de 50 panes canilla consume 6 kg de harina, 120 g (0.120 kg) de levadura, 100 g (0.100 kg) de sal, 200 g (0.200 kg) de azúcar y 150 g (0.150 kg) de manteca
        $recetaCanilla = [
            [$harina->id, 6.000, 50],
            [$levadura->id, 0.120, 50],
            [$sal->id, 0.100, 50],
            [$azucar->id, 0.200, 50],
            [$manteca->id, 0.150, 50],
        ];
        foreach ($recetaCanilla as [$insumoId, $cant, $tanda]) {
            Receta::query()->updateOrCreate(
                ['producto_id' => $panCanilla->id, 'insumo_id' => $insumoId],
                ['cantidad_requerida' => $cant, 'tamano_tanda' => $tanda]
            );
        }

        // Receta 2: Pan Francés (1 tanda de 100 unidades)
        $recetaFrances = [
            [$harina->id, 5.500, 100],
            [$levadura->id, 0.110, 100],
            [$sal->id, 0.110, 100],
            [$azucar->id, 0.100, 100],
            [$manteca->id, 0.120, 100],
        ];
        foreach ($recetaFrances as [$insumoId, $cant, $tanda]) {
            Receta::query()->updateOrCreate(
                ['producto_id' => $panFrances->id, 'insumo_id' => $insumoId],
                ['cantidad_requerida' => $cant, 'tamano_tanda' => $tanda]
            );
        }

        // Receta 3: Pan Dulce (1 tanda de 40 unidades)
        $recetaDulce = [
            [$harina->id, 4.000, 40],
            [$azucar->id, 0.900, 40],
            [$levadura->id, 0.100, 40],
            [$manteca->id, 0.350, 40],
            [$huevos->id, 8.000, 40],
            [$leche->id, 1.000, 40],
        ];
        foreach ($recetaDulce as [$insumoId, $cant, $tanda]) {
            Receta::query()->updateOrCreate(
                ['producto_id' => $panDulce->id, 'insumo_id' => $insumoId],
                ['cantidad_requerida' => $cant, 'tamano_tanda' => $tanda]
            );
        }

        // Receta 4: Cachito de Jamón (1 tanda de 30 unidades)
        $recetaCachito = [
            [$harina->id, 3.500, 30],
            [$azucar->id, 0.300, 30],
            [$levadura->id, 0.080, 30],
            [$manteca->id, 0.300, 30],
            [$huevos->id, 6.000, 30],
            [$jamonInsumo->id, 1.800, 30],
        ];
        foreach ($recetaCachito as [$insumoId, $cant, $tanda]) {
            Receta::query()->updateOrCreate(
                ['producto_id' => $cachito->id, 'insumo_id' => $insumoId],
                ['cantidad_requerida' => $cant, 'tamano_tanda' => $tanda]
            );
        }

        // Receta 5: Torta de Chocolate (1 tanda de 12 porciones)
        $recetaTorta = [
            [$harina->id, 1.200, 12],
            [$azucar->id, 0.800, 12],
            [$huevos->id, 10.000, 12],
            [$leche->id, 0.800, 12],
            [$chocolate->id, 0.600, 12],
            [$manteca->id, 0.250, 12],
        ];
        foreach ($recetaTorta as [$insumoId, $cant, $tanda]) {
            Receta::query()->updateOrCreate(
                ['producto_id' => $tortaChocolate->id, 'insumo_id' => $insumoId],
                ['cantidad_requerida' => $cant, 'tamano_tanda' => $tanda]
            );
        }

        // 7. Compra de Muestra, Orden de Producción y Ventas de Muestra (si aún no existen)
        if (Compra::query()->count() === 0) {
            $compra = Compra::query()->create([
                'numero_factura' => 'FAC-PROV-000184',
                'proveedor_id' => $molino->id,
                'usuario_id' => $admin->id,
                'tasa_bcv' => 45.50,
                'total_usd' => 194.25,
                'total_bs' => round(194.25 * 45.50, 2),
                'fecha_compra' => Carbon::today()->subDays(1),
                'observaciones' => 'Abastecimiento semanal de sacos de harina panadera y azúcar refinada.',
            ]);

            DetalleCompra::query()->create([
                'compra_id' => $compra->id,
                'tipo_item' => 'insumo',
                'item_id' => $harina->id,
                'nombre_item' => $harina->nombre,
                'cantidad' => 180.000,
                'costo_unitario_usd' => 0.95,
                'subtotal_usd' => 171.00,
                'fecha_vencimiento_lote' => Carbon::today()->addMonths(4),
            ]);

            DetalleCompra::query()->create([
                'compra_id' => $compra->id,
                'tipo_item' => 'insumo',
                'item_id' => $azucar->id,
                'nombre_item' => $azucar->nombre,
                'cantidad' => 20.217,
                'costo_unitario_usd' => 1.15,
                'subtotal_usd' => 23.25,
                'fecha_vencimiento_lote' => Carbon::today()->addMonths(6),
            ]);

            MovimientoKardex::query()->create([
                'tipo_item' => 'insumo',
                'item_id' => $harina->id,
                'nombre_item' => $harina->nombre,
                'tipo_movimiento' => 'ENTRADA_COMPRA',
                'cantidad' => 180.000,
                'stock_anterior' => 12.000,
                'stock_resultante' => 192.000,
                'unidad_medida' => 'kg',
                'usuario_id' => $admin->id,
                'referencia' => $compra->numero_factura,
                'observacion' => 'Ingreso por factura de Molinos Industriales de Carabobo, C.A.',
                'fecha' => Carbon::now()->subDay(),
            ]);
        }

        if (OrdenProduccion::query()->count() === 0) {
            $orden = OrdenProduccion::query()->create([
                'codigo_orden' => 'OP-20261113-001',
                'producto_id' => $panCanilla->id,
                'usuario_id' => $panadero->id,
                'tandas_horneadas' => 2,
                'unidades_esperadas' => 100,
                'unidades_obtenidas' => 98,
                'merma_horno' => 2,
                'costo_estimado_usd' => 14.37,
                'fecha_hora' => Carbon::now()->subHours(3),
                'observaciones' => 'Primera horneada matutina de Pan Canilla. 2 unidades descartadas por exceso de tostado.',
            ]);

            MovimientoKardex::query()->create([
                'tipo_item' => 'insumo',
                'item_id' => $harina->id,
                'nombre_item' => $harina->nombre,
                'tipo_movimiento' => 'SALIDA_PRODUCCION',
                'cantidad' => 12.000,
                'stock_anterior' => 192.000,
                'stock_resultante' => 180.000,
                'unidad_medida' => 'kg',
                'usuario_id' => $panadero->id,
                'referencia' => $orden->codigo_orden,
                'observacion' => 'Consumo automático por 2 tandas de Pan Canilla Tradicional',
                'fecha' => Carbon::now()->subHours(3),
            ]);

            MovimientoKardex::query()->create([
                'tipo_item' => 'producto',
                'item_id' => $panCanilla->id,
                'nombre_item' => $panCanilla->nombre,
                'tipo_movimiento' => 'ENTRADA_PRODUCCION',
                'cantidad' => 98,
                'stock_anterior' => 5,
                'stock_resultante' => 103,
                'unidad_medida' => 'und',
                'usuario_id' => $panadero->id,
                'referencia' => $orden->codigo_orden,
                'observacion' => 'Ingreso a mostrador de 98 panes canilla (Merma horno: 2 und)',
                'fecha' => Carbon::now()->subHours(3),
            ]);
        }

        if (Venta::query()->count() === 0) {
            $tasa = 45.50;
            $venta = Venta::query()->create([
                'numero_factura' => 'FAC-000001',
                'cliente_nombre' => 'Elena Bolívar',
                'cliente_cedula' => 'V-19548231',
                'cliente_telefono' => '0412-4895123',
                'usuario_id' => $cajero->id,
                'tasa_bcv' => $tasa,
                'subtotal_usd' => 7.00,
                'iva_usd' => 0.00,
                'total_usd' => 7.00,
                'total_bs' => round(7.00 * $tasa, 2),
                'metodo_pago' => 'Pago Móvil',
                'referencia_pago' => 'PM-845921',
                'fecha' => Carbon::now()->subHour(),
            ]);

            DetalleVenta::query()->create([
                'venta_id' => $venta->id,
                'producto_id' => $panCanilla->id,
                'cantidad' => 8,
                'precio_unitario_usd' => 0.35,
                'subtotal_usd' => 2.80,
                'subtotal_bs' => round(2.80 * $tasa, 2),
            ]);

            DetalleVenta::query()->create([
                'venta_id' => $venta->id,
                'producto_id' => $cachito->id,
                'cantidad' => 2,
                'precio_unitario_usd' => 1.20,
                'subtotal_usd' => 2.40,
                'subtotal_bs' => round(2.40 * $tasa, 2),
            ]);

            DetalleVenta::query()->create([
                'venta_id' => $venta->id,
                'producto_id' => $refresco->id,
                'cantidad' => 1,
                'precio_unitario_usd' => 1.80,
                'subtotal_usd' => 1.80,
                'subtotal_bs' => round(1.80 * $tasa, 2),
            ]);

            MovimientoKardex::query()->create([
                'tipo_item' => 'producto',
                'item_id' => $panCanilla->id,
                'nombre_item' => $panCanilla->nombre,
                'tipo_movimiento' => 'SALIDA_VENTA',
                'cantidad' => 8,
                'stock_anterior' => 103,
                'stock_resultante' => 95,
                'unidad_medida' => 'und',
                'usuario_id' => $cajero->id,
                'referencia' => $venta->numero_factura,
                'observacion' => 'Venta en mostrador a cliente Elena Bolívar (V-19548231)',
                'fecha' => Carbon::now()->subHour(),
            ]);
        }

        // 8. Directorio Inicial de Clientes Frecuentes
        Cliente::query()->updateOrCreate(
            ['cedula' => 'V-19548231'],
            [
                'nombre' => 'Elena Bolívar',
                'telefono' => '0412-4895123',
                'cantidad_compras' => 3,
                'monto_acumulado_usd' => 24.50,
            ]
        );

        Cliente::query()->updateOrCreate(
            ['cedula' => 'V-15236987'],
            [
                'nombre' => 'Juan Pérez',
                'telefono' => '0414-3214567',
                'cantidad_compras' => 5,
                'monto_acumulado_usd' => 42.80,
            ]
        );

        // 9. Encargos y Pedidos Especiales de Muestra
        if (Encargo::query()->count() === 0) {
            Encargo::query()->create([
                'codigo_encargo' => 'ENC-0001',
                'cliente_nombre' => 'Elena Bolívar',
                'cliente_cedula' => 'V-19548231',
                'cliente_telefono' => '0412-4895123',
                'descripcion_pedido' => 'Torta de Chocolate Especial 2 Kg + 40 Mini Cachitos de Jamón',
                'dedicatoria' => '¡Feliz Cumpleaños Valeria!',
                'fecha_entrega' => Carbon::now()->addDay()->setTime(15, 0),
                'monto_total_usd' => 35.00,
                'abono_usd' => 20.00,
                'saldo_pendiente_usd' => 15.00,
                'tasa_bcv' => 45.50,
                'metodo_pago' => 'Pago Móvil',
                'referencia_pago' => '985412',
                'estado' => 'en_produccion',
                'usuario_id' => $cajero->id,
                'observaciones' => 'Decoración con fresas y lluvia de chocolate oscuro.',
            ]);
        }

        // 10. Bitácora Inicial de Auditoría y Seguridad
        if (BitacoraSeguridad::query()->count() === 0) {
            BitacoraSeguridad::registrar(
                'Seguridad',
                'INICIALIZACION_SISTEMA',
                'Configuración base y catálogos operativos de Panadería El Señor, C.A. verificados.',
                $admin->id
            );
        }
    }
}
