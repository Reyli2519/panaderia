# Documentación del Módulo de Cajero — Panadería y Pastelería "El Señor", C.A.

**Elaborado por:** Reyli González (C.I: V-30.272.237)  
**Rol documentado:** Cajero / Atención en Mostrador (`Usuario de prueba: María Rodríguez - V-27451890`)

---

## 1. Idea general de lo que hace este módulo

Cuando armé el módulo del **Cajero**, la idea principal fue no complicarle la vida a la persona que está atendiendo en el mostrador. En una panadería el movimiento es rápido: la gente llega pidiendo 10 canillas, un refresco o 250 gramos de jamón, y el cajero no puede perder tiempo borrando campos ni sacando cuentas en una calculadora aparte.

Por eso dejé que este rol tenga acceso únicamente a lo que de verdad usa en su turno:
1. **Inicio** (para ver rápido cuánto se ha vendido en el día y qué alertas hay).
2. **Punto de Venta (POS)** (para facturar, pesar charcutería y cobrar).
3. **Encargos y Pedidos** (para anotar tortas o pasapalos por encargo con abono).
4. **Productos y Mermas** (solo para consultar precios y cuánto queda en mostrador, sin permiso de editar precios ni borrar nada).
5. **Historial y Reportes** (para sacar el PDF de Cierre de Caja al terminar el turno).

Todo lo demás (meter facturas de proveedores, cambiar precios o sacar sacos del almacén para los hornos) queda bloqueado para el cajero por seguridad.

---

## 2. Cómo funciona cada parte por dentro

### A. La Tasa del BCV (Automática)
En vez de poner al cajero a cambiar la tasa del dólar a mano todos los días (que siempre se presta a errores), conecté la barra superior a la API oficial del BCV (`ve.dolarapi.com`). Apenas abre el sistema, ya tiene la tasa del día cargada arriba a la derecha y todos los precios de los panes y charcutería se convierten solos a bolívares.

### B. El Punto de Venta (POS) y Facturación
Esta es la pantalla donde el cajero pasa casi todo el día (`/pos`). La dividí en dos lados para que sea cómoda:

- **Lado izquierdo (Catálogo de productos):**
  - Puse botones arriba para filtrar rápido por categoría (*Panadería, Pastelería, Charcutería, Bebidas*) y un buscador por si quieren escribir el nombre o código del producto.
  - **Lo del pesaje por kilos y gramos:** Como en charcutería casi nadie compra un kilo exacto de jamón o queso amarillo, a los productos que van por `kg` les puse un botón de **`⚖️ Indicar Peso (g / kg)`**. Al darle clic, abre una ventanita con botones rápidos (`100g`, `150g`, `200g`, `250g`, `500g`, `1Kg`) o para escribir los gramos exactos que marcó la balanza. El sistema calcula de una vez cuánto es en dólares y en bolívares y descuenta esos gramos exactos del inventario.

- **Lado derecho (Orden de Venta y Cobro):**
  - **Campos limpios:** Dejé los cuadros de *Cédula*, *Nombre* y *Teléfono* sin texto prellenado para no tener que estar borrando nada. Si es una venta rápida y el cajero los deja en blanco, el sistema lo guarda solo como `Consumidor Final (V-00000000)`.
  - **Clientes Frecuentes:** Si el cliente ya ha comprado antes, apenas el cajero escribe su cédula, el sistema le llena el nombre y el teléfono automáticamente. También puse un botón arriba de **`👥 Clientes Frecuentes`** para elegirlo de la lista con un clic.
  - **Cálculo de IVA (SENIAT):** Tiene el selector de IVA (por defecto en **16%**, con opción a 8% o Exento 0%). Antes de cobrar, muestra clarito la *Base Imponible*, el *monto del IVA* y el *Total a Pagar* tanto en divisas (`$`) como en bolívares (`Bs.`).
  - **Calculadora de Vuelto:** Abajo de los totales agregué una mini calculadora con botones de billetes (`$5`, `$10`, `$20`, `$50`, `$100`). Si el cliente paga con un billete de `$20`, el cajero toca el botón y ahí mismo le dice cuánto vuelto tiene que darle en dólares o cuánto equivale exactamente en bolívares por si le va a dar el vuelto por Pago Móvil.

### C. La Factura Digital
Apenas se le da a **"Facturar y Cobrar"**, el sistema descuenta los productos del mostrador, guarda el movimiento y abre el comprobante digital (`/ventas/{id}/factura`). Corregí el ancho de la factura para que no se corte ninguna columna a la derecha y se vea completo el código, cantidad o gramos pesados, precio unitario, subtotal, base imponible, IVA (16%) y el total en dólares y bolívares listo para imprimir o guardar en PDF.

### D. Encargos y Pedidos Especiales (Tortas y Eventos)
Como en la panadería encargan muchas tortas de cumpleaños y bandejas de pasapalos, agregué el apartado de **Encargos y Pedidos** (`/encargos`):
- El cajero anota los datos del cliente, qué pidió, la **dedicatoria de la torta**, para qué fecha y hora la quiere y cuánto cuesta en total.
- Tiene dos botoncitos rápidos en el abono (**`50%`** y **`100%`**) para calcular la mitad del pago de una vez, y abajo dice cuánto **resta por cobrar** cuando el cliente venga a buscar su pedido.
- Cuando el panadero termina la torta y la marca como *Lista*, el cajero solo le da al botón **`💰 Entregar`** para cobrar el resto y cerrar el pedido.

### E. Cierre de Caja y Reportes PDF
Al final del día, el cajero entra en **Historial y Reportes** (`/reportes`) o le da directo al botón **`Cierre de Caja PDF`** desde el Punto de Venta.
- Ese reporte suma todas las ventas válidas del día separadas por método de pago (*Pago Móvil, Punto de Venta, Efectivo USD, Efectivo Bs., Biopago*), mostrando cuántas operaciones hubo en cada uno y cuánto dinero entró en dólares y en bolívares.
- **Detalle importante que reparé:** Si el administrador anuló alguna factura por error o devolución, el reporte de cierre de caja **no suma** esa factura anulada en el dinero del día para que al cajero no le descuadre la caja.

---

## 3. Validaciones que le coloqué al módulo

No usé las alertas simples que trae HTML por defecto en el navegador, sino que programé un archivo de validaciones propias (`public/js/validaciones.js`) junto con las validaciones de Laravel en los controladores:

1. **Pagos electrónicos con referencia obligatoria:** Si el cajero elige *Pago Móvil*, *Punto de Venta*, *Biopago* o *Pago Mixto*, el sistema no lo deja facturar ni guardar un abono si no escribe por lo menos los últimos 4 números de la referencia. Si elige *Efectivo*, no le pide referencia.
2. **Filtro de teclas en vivo:**
   - En el campo de **Nombre del Cliente** no deja escribir números ni símbolos raros.
   - En **Teléfono** no deja meter letras, limita a 11 números y le pone el guion solo (`0414-1234567`).
   - En **Cédula / RIF**, si el cajero escribe solo los números (`15236987`), al salir del cuadro el sistema le acomoda el `V-15236987` automáticamente.
3. **Control de existencia real:** El sistema no deja vender ni pesar más cantidad de la que realmente hay en el mostrador. Si quedan `12.500 kg` de jamón, no te deja meter `13 kg` en la orden.
4. **Validación de abonos en encargos:** Si una torta cuesta `$35`, el sistema valida en vivo que el cajero no pueda poner un abono inicial mayor a `$35`.

---

## 4. Archivos del proyecto donde está programado todo esto

Por si toca revisarlo en el código fuente:
- **Controladores:**
  - `app/Http/Controllers/PosVentaController.php` (lógica del carrito, cálculo del IVA, descuento de inventario y guardado automático de clientes frecuentes).
  - `app/Http/Controllers/EncargoController.php` (registro de pedidos especiales, cálculo de abonos y entrega).
  - `app/Http/Controllers/ReporteKardexController.php` (filtros del historial y generación del PDF de Cierre de Caja).
- **Vistas (Blade):**
  - `resources/views/pos/index.blade.php` (pantalla del Punto de Venta, modal de balanza en gramos/kilos y calculadora de vuelto).
  - `resources/views/pos/factura.blade.php` (comprobante digital con desglose de IVA).
  - `resources/views/encargos/index.blade.php` (tabla y formulario de encargos).
- **Validaciones en vivo:**
  - `public/js/validaciones.js` (motor visual con bordes rojos/verdes y mensajes en español debajo de cada campo).

---

## 5. Base de Datos y Tablas que utiliza el Sistema (MySQL)

Todo el sistema trabaja sobre **MySQL** (usando XAMPP) en una sola base de datos llamada:
- **Nombre de la Base de Datos:** `panaderia_el_senor`
- **Motor:** `InnoDB` (para que soporte relaciones con llaves foráneas y transacciones seguras; si algo falla a mitad de una venta, no descuenta inventario a medias).

### A. Tablas que toca directamente el Módulo de Cajero

1. **`ventas` (Cabecera de cada factura emitida en el POS)**
   - Aquí se guarda cada cobro que hace el cajero:
     - `id`, `numero_factura` (ej. `FAC-000001`).
     - `cliente_nombre`, `cliente_cedula`, `cliente_telefono` (si no ponen nada, guarda `Consumidor Final` y `V-00000000`).
     - `usuario_id` (llave foránea que conecta con la tabla `usuarios` para saber qué cajero hizo la venta).
     - `tasa_bcv` (guarda a cómo estaba el dólar BCV en ese momento exacto).
     - `subtotal_usd` (base imponible), `iva_usd` (el 16% del IVA), `total_usd` y `total_bs`.
     - `metodo_pago` (*Pago Móvil, Punto de Venta, Efectivo USD, Efectivo Bs., Biopago, Pago Mixto*) y `referencia_pago`.
     - `estado` (`emitida` o `anulada`) y `motivo_anulacion`.

2. **`detalle_ventas` (Los productos que van dentro de cada factura)**
   - Se conecta con `ventas` (`venta_id`) y con `productos` (`producto_id`).
   - Guarda renglón por renglón qué llevó el cliente:
     - `cantidad` (es tipo `DECIMAL(12,3)` para que acepte tanto unidades enteras como `10` panes, o pesos en gramos/kilos como `0.250` kg de jamón).
     - `precio_unitario_usd`, `subtotal_usd` y `subtotal_bs`.

3. **`productos` (El catálogo de lo que hay en mostrador)**
   - Es de donde el POS lee los precios y descuenta la existencia cada vez que el cajero factura:
     - `codigo` (`PROD-001`), `nombre` (*Pan Canilla, Cachito, Jamón de Espalda...*), `categoria`.
     - `precio_usd`, `stock_actual` (cuánto queda en mostrador), `stock_minimo`.
     - `unidad_medida` (`und` cuando se vende por unidad o `kg` cuando abre la balanza de pesaje en gramos y kilos).

4. **`clientes` (Directorio de Clientes Frecuentes)**
   - Cada vez que el cajero factura o anota un encargo con cédula real, el sistema busca o crea al cliente aquí automáticamente:
     - `cedula` (única), `nombre`, `telefono`.
     - `cantidad_compras` (se va sumando sola cada vez que vuelve a comprar) y `monto_acumulado_usd`.
   - De esta tabla es de donde sale el autocompletado cuando el cajero escribe la cédula en el POS.

5. **`encargos` (Agenda de Tortas y Pedidos Especiales)**
   - Guarda los pedidos por encargo que toma el cajero:
     - `codigo_encargo` (`ENC-0001`), `cliente_nombre`, `cliente_cedula`, `cliente_telefono`.
     - `descripcion_pedido`, `dedicatoria` (lo que va escrito encima de la torta) y `fecha_entrega`.
     - `monto_total_usd`, `abono_usd` (lo que dejó de adelanto), `saldo_pendiente_usd` (lo que falta por pagar al retirar) y `tasa_bcv`.
     - `metodo_pago`, `referencia_pago` y `estado` (`pendiente`, `en_produccion`, `listo`, `entregado`, `cancelado`).

6. **`movimientos_kardex` (Historial de Entradas y Salidas)**
   - Cada vez que el cajero emite una factura, aquí se inserta automáticamente un registro con `tipo_movimiento = 'SALIDA_VENTA'`, guardando cuánto había antes (`stock_anterior`), cuánto salió (`cantidad`), cuánto quedó (`stock_resultante`), el número de factura (`referencia`) y qué usuario lo hizo.

7. **`configuraciones` (Tasa del BCV y datos fijos de la panadería)**
   - Guarda pares de `clave` y `valor`. De aquí el módulo de cajero lee `tasa_bcv` (que se actualiza sola todos los días con la API), el `porcentaje_iva` (`16`) y los datos del encabezado de la factura (RIF `J-50189432-8` y dirección de la panadería).

8. **`usuarios` (Personal que entra al sistema)**
   - Guarda los trabajadores con su `cedula`, `nombre`, `email`, `password` (encriptada con bcrypt), `rol` (`cajero`, `panadero`, `administrador`), `pregunta_seguridad`, `respuesta_seguridad` y si está `activo`.

---

### B. Resto de Tablas de la Base de Datos (Almacén, Horno, Compras y Seguridad)

Para que el sistema completo esté conectado con lo que vende el cajero, también están estas 6 tablas:
9. **`insumos`**: Materia prima del almacén (*Harina en sacos de 45 kg, azúcar, levadura, huevos, leche, manteca*) con su existencia, mínimo y fecha de vencimiento.
10. **`recetas`**: Conecta cada producto elaborado (`producto_id`) con los ingredientes que lleva por tanda (`insumo_id` y `cantidad_requerida`).
11. **`ordenes_produccion`**: Cuando el panadero hornea una tanda, descuenta de `insumos` y **le suma los panes recién salidos del horno a `productos`**, para que al cajero le aparezcan disponibles para vender en el POS.
12. **`proveedores`**: Datos de las empresas que distribuyen la mercancía (RIF, razón social, teléfono, contacto).
13. **`compras` y `detalle_compras`**: Facturas de compra de varios productos o insumos que registra el administrador para alimentar el almacén.
14. **`bitacora_seguridad`**: Guarda quién inició sesión, intentos fallidos de clave, encargos creados y anulaciones de facturas con su dirección IP y hora exacta.

