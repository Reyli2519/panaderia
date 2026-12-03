# MANUAL DE USUARIO DEL SISTEMA
**PANADERÍA Y PASTELERÍA "EL SEÑOR", C.A.**  
**RIF: J-50189432-8 — Guacara, Estado Carabobo**

---

## 1. INTRODUCCIÓN
El presente **Manual de Usuario** tiene como objetivo guiar de forma clara y paso a paso al personal de la **Panadería y Pastelería "El Señor", C.A.** en la utilización del Sistema Automatizado de Control de Inventario y Gestión Administrativa.

> [!NOTE]
> El sistema cuenta con control de acceso basado en **tres (3) roles operativos**, de modo que cada trabajador visualiza únicamente las herramientas que corresponden a sus funciones dentro del establecimiento.

---

## 2. CREDENCIALES INICIALES DE ACCESO (USUARIOS DE PRUEBA Y OPERACIÓN)

Al iniciar el sistema por primera vez, se encuentran configurados los siguientes perfiles:

| Rol en la Empresa | Usuario / Cédula | Correo | Contraseña | Permisos Asignados |
| :--- | :--- | :--- | :--- | :--- |
| **Administrador / Gerente** (Roberto Méndez) | `V-11458920` | `admin@elsenor.com` | `admin123` | Acceso total a todos los módulos, tasa BCV, compras, usuarios, auditoría Kardex y reportes PDF. |
| **Maestro Panadero** (Carlos Pérez) | `V-18945120` | `panadero@elsenor.com` | `panadero123` | Almacén de Insumos, Recetario Estandarizado, Órdenes de Producción (Horneado) y registro de Mermas. |
| **Cajero / Mostrador** (María Rodríguez) | `V-27451890` | `cajero@elsenor.com` | `cajero123` | Punto de Venta (POS), Facturación Multimoneda, consulta de Productos Terminados y Cierre de Caja. |

### 2.1 Cómo Iniciar Sesión
1. Abra el navegador web e ingrese a la dirección del sistema (`http://127.0.0.1:8000`).
2. Introduzca su **Cédula de Identidad** (o correo electrónico) y su **Contraseña**.
3. Haga clic en el botón **"Ingresar al Sistema"**.

### 2.2 Recuperación de Contraseña mediante Pregunta de Seguridad
Si un usuario olvida su contraseña:
1. En la pantalla de inicio de sesión, haga clic en **"¿Olvidó su contraseña?"**.
2. Ingrese su número de **Cédula**.
3. El sistema mostrará su **Pregunta de Seguridad** registrada (por ejemplo: *¿Nombre de su primera mascota?* o *¿Ciudad de nacimiento?*).
4. Escriba su respuesta secreta y defina su nueva contraseña.

---

## 3. GUÍA POR MÓDULOS DEL SISTEMA

### MÓDULO 1: Panel Principal (Dashboard) y Tasa BCV
Al ingresar, el sistema presenta un resumen en tiempo real:
- **Tasa Oficial del Día (Bs./USD):** Visible en la barra superior. El Administrador puede actualizarla en cualquier momento haciendo clic en **"Actualizar Tasa BCV"** para que todos los precios en Bolívares del Punto de Venta se recalculen automáticamente.
- **Indicadores Clave (KPIs):** Ventas del día ($ y Bs.), órdenes de horneado ejecutadas hoy, cantidad de insumos en estado crítico y alertas de vencimiento.

---

### MÓDULO 2: Almacén de Materia Prima e Insumos
**Roles autorizados:** Administrador y Maestro Panadero.

En este módulo se gestionan los ingredientes medidos en **kilogramos (`kg`), gramos (`g`), litros (`l`) y unidades (`und`)**: harina de trigo, azúcar, sal, levadura, manteca vegetal, huevos, leche, chocolate, jamón y queso.

#### Semáforo Visual de Existencias y Caducidad:
- 🟢 **Verde (Óptimo):** El stock actual supera ampliamente el stock mínimo configurado.
- 🟡 **Amarillo (Preventivo):** El stock se acerca al nivel mínimo (menos del 125% del mínimo) o el insumo vence en los próximos **15 días**.
- 🔴 **Rojo (Crítico / Vencido):** El stock actual es igual o inferior al `stock_minimo`, o la fecha de vencimiento está a menos de **5 días** (o vencida).

#### Registrar un Nuevo Insumo:
1. Diríjase en el menú lateral a **"Almacén de Insumos"**.
2. Haga clic en **"+ Nuevo Insumo"**.
3. Complete: Código (`INS-XXX`), Nombre, Unidad de Medida (`kg`, `g`, `l`, `und`), Stock Inicial, Stock Mínimo, Costo Unitario ($) y Fecha de Vencimiento.
4. Presione **"Guardar Insumo"**.

---

### MÓDULO 3: Recetario Estandarizado y Órdenes de Producción (Horneado)
**Roles autorizados:** Administrador y Maestro Panadero.

Este módulo resuelve la problemática principal de la panadería: el descuento exacto y automático de materia prima cada vez que sale una tanda del horno.

#### 3.1 Configurar o Consultar una Ficha Técnica (Receta)
1. Ingrese a **"Recetario y Producción" -> "Recetas Estandarizadas"**.
2. Seleccione un producto elaborado (por ejemplo: **Pan Canilla Tradicional**, cuya tanda estándar es de **50 unidades**).
3. Verifique o agregue los ingredientes que consume **1 tanda**:
   - Harina de trigo: `6.000 kg`
   - Levadura instantánea: `120 g` (`0.120 kg`)
   - Sal refinada: `100 g` (`0.100 kg`)
   - Azúcar: `200 g` (`0.200 kg`)
   - Manteca vegetal: `150 g` (`0.150 kg`)

#### 3.2 Registrar una Orden de Producción (Horneado)
1. Haga clic en **"Nueva Orden de Horneado"**.
2. Seleccione el **Producto a Hornear** (ej. *Pan Canilla*).
3. Indique el número de **Tandas Horneadas** (ej. `2` tandas = `100` panes esperados).
4. Indique si hubo **Merma en Horno** (unidades quemadas o defectuosas, ej. `2` panes). El sistema calculará automáticamente las **Unidades Obtenidas Buenas** (`98` panes).
5. Presione **"Procesar Orden de Producción"**.

> [!IMPORTANT]
> **¿Qué ocurre automáticamente al procesar la orden?**
> 1. El sistema verifica que existan suficientes insumos en el almacén para cubrir las tandas indicadas.
> 2. Descuenta del **Almacén de Insumos** los gramos/kilogramos exactos multiplicados por el número de tandas.
> 3. Suma al **Inventario de Productos Terminados (Mostrador)** las unidades buenas obtenidas.
> 4. Si hubo merma en el horno, la registra para auditoría.
> 5. Crea todos los asientos de trazabilidad en el **Kardex de Movimientos**.

---

### MÓDULO 4: Inventario de Productos Terminados, Charcutería y Control de Mermas
**Roles autorizados:** Administrador, Maestro Panadero y Cajero (consulta).

Gestiona todos los productos disponibles en vitrina y mostrador:
- **Productos Elaborados en Casa:** Pan canilla, pan francés, pan dulce, cachitos de jamón, golfeados, tortas.
- **Productos de Charcutería y Víveres (Reventa):** Jamón de espalda, queso amarillo, queso blanco llanero, refrescos, maltas, lácteos.

#### Dar de Baja por Merma Justificada:
Si un producto en vitrina se daña o vence:
1. Vaya a **"Productos y Mermas"** y pulse el botón **"Registrar Merma"**.
2. Seleccione si es un **Producto Terminado** o un **Insumo de Almacén**.
3. Indique la cantidad a dar de baja y el **Motivo obligatorio** (ej. *Caducidad de lácteo*, *Deterioro en vitrina*, *Rotura de empaque*).
4. Al confirmar, el sistema descuenta la existencia y deja constancia en el Kardex con el nombre del usuario responsable.

---

### MÓDULO 5: Gestión de Compras y Proveedores
**Rol autorizado:** Administrador.

1. **Directorio de Proveedores:** Permite registrar y editar distribuidores con su RIF, Razón Social, Teléfono, Dirección y Correo.
2. **Registrar Factura de Compra:**
   - Seleccione el **Proveedor** y escriba el **Número de Factura / Control**.
   - Agregue los insumos o productos recibidos indicando la **Cantidad Comprada** y el **Costo Unitario en USD ($)**.
   - Al guardar la compra, el sistema **incrementa automáticamente el stock** en el almacén, actualiza el costo unitario y registra la entrada en el **Kardex**.

---

### MÓDULO 6: Punto de Venta (POS), Facturación Digital y Reportes PDF
**Roles autorizados:** Cajero y Administrador.

#### Cómo Facturar una Venta en Mostrador:
1. Ingrese a **"Punto de Venta (POS)"**.
2. Ingrese los datos del cliente (**Cédula/RIF** y **Nombre**; o use el botón rápido **"Consumidor Final"**).
3. Busque o seleccione los productos del catálogo haciendo clic sobre ellos e indique la cantidad a vender.
4. El sistema muestra en vivo:
   - Subtotal e IVA (si aplica)
   - **Total a Pagar en Dólares ($)**
   - **Total a Pagar en Bolívares (Bs.)** calculado con la tasa BCV vigente.
5. Seleccione el **Método de Pago** (*Efectivo USD, Efectivo Bs, Pago Móvil, Punto de Venta, Biopago o Pago Mixto*) y número de referencia si aplica.
6. Haga clic en **"Emitir Factura y Cobrar"**.
7. Se mostrará el comprobante digital listo para imprimir o guardar en PDF, y el inventario del mostrador se descontará al instante.

#### Emisión de Reportes Gerenciales en PDF:
Desde el menú **"Reportes y Kardex"**, el Administrador puede visualizar e imprimir/guardar en PDF:
- **Reporte de Cierre de Caja Diario** (desglosado por método de pago, USD y Bs.).
- **Kardex General de Movimientos** (auditoría de entradas, salidas por horno, ventas y mermas).
- **Reporte de Producción y Rendimiento de Horno del Día**.
- **Reporte de Alerta de Insumos en Nivel Crítico y Próximos a Vencer**.
