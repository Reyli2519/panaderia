# MANUAL DE USO, INSTALACIÓN Y OPERACIÓN DEL SISTEMA
**PANADERÍA Y PASTELERÍA "EL SEÑOR", C.A.**  
**Sistema Automatizado en Laravel + PHP + HTML/CSS + MySQL**

---

## 1. PROPÓSITO DEL MANUAL DE USO Y OPERACIÓN
Este manual está dirigido tanto al encargado de soporte técnico / implantación como a la gerencia de la **Panadería y Pastelería "El Señor", C.A.** Describe:
1. Los requisitos técnicos de instalación y puesta en marcha en un entorno local (XAMPP / WAMP / Laragon) o servidor de red local (LAN) de la panadería.
2. El protocolo operativo diario desde la apertura del local a las 5:30 a.m. hasta el cierre de caja nocturno.
3. Los procedimientos de mantenimiento, respaldo de la base de datos MySQL y solución de incidencias frecuentes.

---

## 2. REQUISITOS DEL SISTEMA

### 2.1 Requisitos de Hardware Mínimos
| Equipo | Especificación Recomendada |
| :--- | :--- |
| **Servidor / PC Principal (Caja o Administración)** | Procesador Dual Core o superior (Intel i3 / Ryzen 3), 4 GB RAM (8 GB recomendados), 20 GB de espacio libre en disco SSD. |
| **Terminales Adicionales (Mostrador / Horno)** | Cualquier PC, laptop o tablet conectada a la misma red Wi-Fi / LAN con navegador web moderno (Chrome, Edge, Firefox). |
| **Periféricos Opcionales** | Impresora térmica o láser para recibos/reportes PDF, lector de código de barras USB. |

### 2.2 Requisitos de Software
- **Sistema Operativo:** Windows 10 / 11 (64 bits) o Linux Ubuntu Server.
- **Entorno Servidor Local:** XAMPP (con **PHP >= 8.3** y **MySQL / MariaDB 10.4+**).
- **Gestor de Dependencias:** Composer 2.x.
- **Navegador Web:** Google Chrome, Microsoft Edge o Mozilla Firefox actualizado.

---

## 3. GUÍA DE INSTALACIÓN Y PUESTA EN MARCHA PASO A PASO

### Paso 1: Encender los Servicios en XAMPP
1. Abra el **Panel de Control de XAMPP**.
2. Inicie los módulos **Apache** y **MySQL** haciendo clic en **"Start"**.

### Paso 2: Configuración de Variables de Entorno (`.env`)
En la carpeta raíz del proyecto (`c:\Users\pc\Desktop\example-app\.env`), verifique la conexión a MySQL:

```env
APP_NAME="Panadería y Pastelería El Señor, C.A."
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
APP_LOCALE=es

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=panaderia_el_senor
DB_USERNAME=root
DB_PASSWORD=
```

### Paso 3: Crear la Base de Datos y Cargar Datos Iniciales
Ejecute en la terminal (PowerShell o CMD) ubicada dentro de la carpeta del proyecto:

```powershell
# 1. Ejecutar las migraciones (crea las tablas en MySQL) y los seeders (carga datos iniciales reales)
php artisan migrate:fresh --seed

# 2. Iniciar el servidor web de la aplicación
php artisan serve
```

> [!TIP]
> **Acceso en Red Local (Varios equipos en la Panadería):**  
> Si desea que la tablet del **Maestro Panadero** en el área de hornos y la PC del **Cajero** en el mostrador se conecten al mismo tiempo, inicie el servidor con:
> ```powershell
> php artisan serve --host=0.0.0.0 --port=8000
> ```
> Luego ingrese desde cualquier equipo conectado al Wi-Fi de la panadería usando la IP local del servidor (ej. `http://192.168.1.100:8000`).

---

## 4. PROTOCOLO DE USO OPERATIVO DIARIO EN LA PANADERÍA

Para aprovechar al máximo la automatización del sistema, se establece el siguiente flujo de trabajo diario en la **Panadería y Pastelería "El Señor", C.A.**:

```mermaid
flowchart TD
    A["🌅 06:00 AM - Apertura: Administrador actualiza Tasa BCV del día"] --> B["🥖 06:15 AM - Horno (1ra Tanda): Maestro Panadero registra Orden de Producción"]
    B --> C["🔄 Descuento automático de Harina/Insumos y Alta de Pan caliente en Mostrador"]
    C --> D["🛒 06:30 AM a 08:00 PM - Atención al Público: Cajero factura ventas en USD / Bs."]
    D --> E["📦 Recepción de Proveedores: Administrador carga facturas de compra de insumos"]
    E --> F["⚠️ Control de Tarde: Registro de nuevas tandas y bajas por merma si aplica"]
    F --> G["🌙 08:30 PM - Cierre: Emisión de Reporte de Cierre de Caja y Auditoría Kardex en PDF"]
```

### 4.1 Rutina de Apertura (06:00 a.m.)
1. El **Administrador (Roberto Méndez)** ingresa al sistema y verifica la **Tasa BCV del día** en el panel superior. Si el Banco Central de Venezuela publicó una variación cambiaria, introduce el nuevo valor (ej. `45.50 Bs./USD`) y guarda el cambio.
2. Revisa en el Dashboard el cuadro de **Alertas de Almacén** (insumos en color amarillo o rojo) para planificar los pedidos a proveedores de la mañana.

### 4.2 Rutina de Producción en Horno (Turnos de Mañana y Tarde)
1. Cada vez que el **Maestro Panadero** prepara y saca del horno un lote de pan (canilla, francés, dulce, cachitos), ingresa a **"Órdenes de Producción"**.
2. Selecciona el producto y la cantidad de **tandas horneadas**.
3. Si alguna unidad salió defectuosa o quemada, la anota en el campo **"Merma de Horno"**.
4. Al confirmar, las unidades buenas pasan inmediatamente a estar disponibles en la pantalla del **Cajero** para su venta.

### 4.3 Rutina de Recepción de Mercancía (Proveedores)
1. Cuando llega un camión distribuidor (ej. sacos de harina de 45 kg, cartones de huevos, piezas de jamón y queso), el **Administrador** verifica físicamente la mercancía contra la factura fiscal.
2. Ingresa al módulo **"Compras y Proveedores" -> "Registrar Compra"**.
3. Carga las cantidades recibidas y sus costos en divisas ($), actualizando el inventario al instante.

### 4.4 Rutina de Cierre de Jornada (08:30 p.m.)
1. El **Cajero** y el **Administrador** ingresan a **"Reportes y Kardex"**.
2. Generan el **Reporte de Cierre de Caja Diario**, el cual detalla el total ingresado en:
   - Efectivo en Divisas ($)
   - Efectivo en Bolívares (Bs.)
   - Pago Móvil
   - Punto de Venta / Biopago
3. Exportan o imprimen el reporte en formato **PDF** para el archivo contable de la empresa.

---

## 5. MANTENIMIENTO Y RESPALDO DE LA BASE DE DATOS (BACKUP)

### 5.1 Respaldo Manual en MySQL (`mysqldump`)
Se recomienda realizar una copia de seguridad semanal o diaria al finalizar la jornada ejecutando en la terminal:

```powershell
C:\xampp\mysql\bin\mysqldump.exe -u root panaderia_el_senor > respaldo_panaderia_$(Get-Date -Format "yyyyMMdd").sql
```

### 5.2 Restauración de un Respaldo
En caso de requerir restaurar una copia previa:

```powershell
C:\xampp\mysql\bin\mysql.exe -u root panaderia_el_senor < respaldo_panaderia_20261113.sql
```

---

## 6. SOLUCIÓN DE PROBLEMAS FRECUENTES (TROUBLESHOOTING)

| Problema Detectado | Causa Probable | Solución Paso a Paso |
| :--- | :--- | :--- |
| **Error `SQLSTATE[HY000] [2002] No se puede establecer una conexión`** | El servicio MySQL de XAMPP está apagado. | Abra el Panel de Control de XAMPP y presione **Start** junto a **MySQL**. |
| **No permite registrar una Orden de Producción** | Stock insuficiente de uno o más ingredientes de la receta en el almacén. | El sistema indicará en una alerta roja cuál insumo falta (ej. *Levadura* o *Harina*). Registre primero la entrada de compra o ajuste el stock en **Almacén de Insumos**. |
| **No permite facturar un producto en el POS** | El stock del producto terminado en mostrador llegó a `0`. | Verifique con el Maestro Panadero si ya se registró la orden de horneado correspondiente a la última tanda salida del horno. |
| **Los precios en Bolívares (Bs.) no coinciden con la tasa del día** | Falta actualizar la tasa de cambio en la barra superior. | Ingrese con rol de **Administrador** o **Cajero** y actualice el valor de la **Tasa BCV** en el encabezado del sistema. |
