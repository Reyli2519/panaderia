# DOCUMENTACIÓN TÉCNICA Y ACADÉMICA DEL SISTEMA

**REPÚBLICA BOLIVARIANA DE VENEZUELA**  
**MINISTERIO DEL PODER POPULAR PARA LA DEFENSA**  
**UNIVERSIDAD NACIONAL EXPERIMENTAL POLITÉCNICA DE LA FUERZA ARMADA NACIONAL BOLIVARIANA (UNEFA)**  
**NÚCLEO CARABOBO - EXTENSIÓN GUACARA**

---

## TÍTULO DEL PROYECTO
**DISEÑO DE UN SISTEMA AUTOMATIZADO PARA EL CONTROL DE INVENTARIO Y GESTIÓN ADMINISTRATIVA DE LA PANADERÍA Y PASTELERÍA "EL SEÑOR", C.A. EN EL ESTADO CARABOBO, GUACARA.**

| Rol | Datos |
| :--- | :--- |
| **Autor / Desarrollador** | Reyli González — C.I: V-30.272.237 |
| **Asignatura** | Implantación de Sistemas — Ingeniería de Sistemas |
| **Empresa Beneficiaria** | Panadería y Pastelería "El Señor", C.A. (RIF: J-50189432-8) |
| **Representante Legal** | Roberto Méndez (C.I: V-11.458.920) |
| **Ubicación** | Av. Piar, cruce con Calle Sucre, Local N° 14, Sector Centro, Guacara, Edo. Carabobo |
| **Fecha** | Noviembre 2026 |

---

## CARTA AVAL

Por medio de la presente, el estudiante de la carrera universitaria **Ingeniería de Sistemas**, cursante de la materia **Implantación de Sistemas**, en la Universidad Nacional Experimental Politécnica de la Fuerza Armada Nacional Bolivariana (UNEFA), de la extensión Guacara; se compromete al diseño e implementación de un sistema automatizado con la finalidad de avanzar con el proceso estudiantil y académico de dicha carrera, para la empresa **PANADERÍA Y PASTELERÍA "EL SEÑOR", C.A.**, RIF: **J-50189432-8**, ubicada en la Av. Piar, cruce con Calle Sucre, Local N° 14, Sector Centro, Guacara, Estado Carabobo, cuyo representante legal es el ciudadano **Roberto Méndez**, titular de la Cédula de Identidad **V-11.458.920**.

De tal manera, por medio de este documento se comprueba que dicho sistema de control de inventario y gestión administrativa será estimado por la gerencia del establecimiento comercial, permitiendo el levantamiento de información operativa y la presentación del proyecto en la institución universitaria.

El desarrollador encargado del análisis, diseño y programación del sistema es: **Reyli González, C.I: V-30.272.237**.

---

## CAPÍTULO I: EL PROBLEMA

### 1.1 Planteamiento del Problema
En la actualidad, a nivel mundial las empresas del sector alimenticio y comercial se encuentran en un entorno altamente competitivo y en constante evolución, en el que la eficiencia operativa, el control exacto de los insumos y la agilidad en la gestión administrativa son elementos clave para mantener la rentabilidad y el crecimiento sostenible. Sin embargo, numerosas pequeñas y medianas empresas aún utilizan procesos manuales y obsoletos para llevar a cabo el control de sus inventarios y tareas administrativas, lo que genera demoras, errores de cálculo, mermas no contabilizadas y falta de información actualizada para la toma de decisiones oportunas.

En Venezuela, gran parte de las empresas dedicadas al ramo de la panificación, pastelería y abasto continúan empleando métodos tradicionales y manuales —como cuadernos de anotación diaria o talonarios físicos— para registrar la entrada de materia prima, el control de tandas horneadas y las ventas en mostrador. Esta falta de automatización dificulta conocer en tiempo real las existencias en almacén, el rendimiento real de cada saco de harina o insumo procesado, la planificación de compras a proveedores y la optimización de los recursos financieros.

En el caso específico de la **Panadería y Pastelería "El Señor", C.A.**, ubicada en la Av. Piar con Calle Sucre, Sector Centro de Guacara, Estado Carabobo, no contar con procesos automatizados ocasiona tres problemáticas críticas:
1. **Desfase entre Almacén y Producción:** No se descuentan de manera automatizada los gramos o kilogramos de materia prima (harina de trigo, azúcar, levadura, manteca, huevos, lácteos) empleados en cada tanda de horneado.
2. **Pérdidas por Caducidad y Merma:** Se producen pérdidas de insumos perecederos de charcutería y pastelería al no disponer de alertas tempranas de vencimiento ni de semáforo de stock mínimo de reposición.
3. **Lentitud en Caja y Facturación Multimoneda:** La atención en mostrador se torna lenta y propensa a equivocaciones humanas al momento de calcular precios sujetos a variaciones cambiarias (USD / Bs. BCV).

### 1.2 Objetivos de la Investigación

#### Objetivo General
Desarrollar e implantar un sistema automatizado en **Laravel (PHP), HTML, CSS y MySQL** para el control de inventario y gestión administrativa de la empresa **Panadería y Pastelería "El Señor", C.A.** en el municipio Guacara, Estado Carabobo.

#### Objetivos Específicos
1. **Diagnosticar** la problemática operativa y administrativa que surge al utilizar un proceso manual para el control de materia prima, producción y ventas en la Panadería y Pastelería "El Señor", C.A.
2. **Diseñar** un sistema de información y estructura de base de datos relacional (MySQL) enfocado en el manejo integral de insumos, recetas de panificación, productos terminados, proveedores, clientes y control de mermas.
3. **Desarrollar** un sistema automatizado web que permita actualizar las existencias en tiempo real, emitir alertas de stock crítico/vencimiento, ejecutar el descuento automático por fórmulas de horneado y realizar la facturación digital multimoneda en el punto de venta.

### 1.3 Justificación de la Investigación
La implementación del sistema automatizado vincula directamente el almacén de insumos con la producción diaria de panadería y las ventas en mostrador:
- **Control Exacto de Insumos:** Descuento matemático automático de gramos, kilogramos, litros y unidades según recetas estandarizadas.
- **Reducción de Pérdidas:** Semáforo de alertas tempranas por bajo stock y fechas de caducidad próximas.
- **Agilidad Comercial:** Punto de Venta (POS) con conversión instantánea entre Dólares ($) y Bolívares (Bs.) a tasa oficial BCV y emisión de reportes gerenciales e imprimibles en PDF.

---

## CAPÍTULO II: MARCO TEÓRICO

### 2.1 Antecedentes de la Investigación
- **Noriega J. (2022)** — *"Gestión administrativa y el uso de la tecnología en colaboradores de la tienda Maestro Chiclayo"*: Demuestra cómo las herramientas tecnológicas optimizan los procesos administrativos y el control de existencias en establecimientos comerciales.
- **Álvarez M. (2014)** — *"Implementación de un sistema administrativo y técnico a la pequeña empresa artesanal Confecciones Melary"*: Destaca la importancia de controlar los costos de transformación y estandarizar las recetas de producción en empresas que combinan procesos artesanales con comercialización diaria.
- **Orellana S. (2012)** — *"Implementación de un sistema administrativo aplicado a una empresa dedicada a la ingeniería y servicios eléctricos"*: Vincula el control interno de inventarios, seguimiento de proveedores y facturación con la estabilidad financiera de la organización.

### 2.2 Bases Legales
- **Constitución de la República Bolivariana de Venezuela (1999), Artículo 141:** Principios de honestidad, celeridad, eficacia, eficiencia, transparencia, rendición de cuentas y responsabilidad en la gestión administrativa.
- **Plan de la Patria (Gran Objetivo Histórico N° 3):** Fortalecimiento del sistema productivo, logístico y de distribución nacional mediante la tecnificación de empresas productoras de alimentos.
- **Ley Orgánica de Ciencia, Tecnología e Innovación (LOCTI), Artículo 1:** Impulso de la innovación tecnológica y desarrollo de software aplicado al sector productivo nacional.

### 2.3 Bases Teóricas
- **Henri Fayol (1916):** Proceso administrativo (planificar, organizar, dirigir, coordinar y controlar) reflejado en los módulos gerenciales del sistema.
- **Ludwig von Bertalanffy (1937):** Teoría General de los Sistemas aplicada a la interconexión en tiempo real entre compras, almacén de insumos, horno de producción, mostrador de ventas y kardex.
- **Frederick W. Taylor (1911):** Administración Científica aplicada a la estandarización de fórmulas de panificación para eliminar desperdicios de materia prima.

---

## CAPÍTULO III: MARCO METODOLÓGICO Y ARQUITECTURA TECNOLÓGICA

### 3.1 Stack Tecnológico Seleccionado
| Capa | Tecnología | Propósito en el Sistema |
| :--- | :--- | :--- |
| **Lenguaje Backend** | PHP 8.x | Lógica de negocio, cálculos de conversión de unidades y multimoneda. |
| **Framework Web** | Laravel (Arquitectura MVC) | Enrutamiento seguro, ORM Eloquent, transacciones de base de datos (`DB::transaction`), sesiones y validación de datos. |
| **Motor de Base de Datos** | MySQL / MariaDB | Almacenamiento relacional ACID con claves foráneas e integridad referencial. |
| **Frontend / Vistas** | HTML5 + CSS3 + Blade | Interfaz de usuario responsiva con identidad visual cálida de panadería artesanal, indicadores tipo semáforo y vistas listas para impresión/PDF. |

### 3.2 Arquitectura Modelo-Vista-Controlador (MVC)

```mermaid
flowchart LR
    U["Usuario (Administrador / Panadero / Cajero)"] --> R["Rutas Web (routes/web.php)"]
    R --> M["Middleware de Autenticación y Rol"]
    M --> C["Controladores (app/Http/Controllers)"]
    C --> E["Modelos Eloquent (app/Models)"]
    E --> DB[("Base de Datos MySQL")]
    C --> V["Vistas Blade HTML5/CSS3 (resources/views)"]
    V --> U
```

### 3.3 Diagrama de Casos de Uso por Rol

```mermaid
flowchart TD
    Admin["👤 Administrador / Gerente"]
    Panadero["👨‍🍳 Maestro Panadero"]
    Cajero["🧑‍💼 Cajero / Mostrador"]

    subgraph Sistema["Sistema Automatizado Panadería 'El Señor', C.A."]
        UC1["Gestionar Usuarios, Roles y Tasa BCV"]
        UC2["Gestionar Proveedores y Registrar Compras"]
        UC3["Administrar Almacén de Insumos y Alertas"]
        UC4["Configurar Recetario Estandarizado"]
        UC5["Registrar Orden de Producción (Horneado)"]
        UC6["Controlar Productos Terminados y Mermas"]
        UC7["Facturar en Punto de Venta (POS USD/Bs)"]
        UC8["Auditar Kardex y Emitir Reportes PDF"]
    end

    Admin --> UC1
    Admin --> UC2
    Admin --> UC3
    Admin --> UC4
    Admin --> UC5
    Admin --> UC6
    Admin --> UC7
    Admin --> UC8

    Panadero --> UC3
    Panadero --> UC4
    Panadero --> UC5
    Panadero --> UC6

    Cajero --> UC6
    Cajero --> UC7
```

### 3.4 Flujo Automatizado de Inventario y Producción

```mermaid
sequenceDiagram
    participant P as Proveedor
    participant A as Almacén de Insumos
    participant H as Horno / Producción
    participant M as Mostrador (Productos)
    participant POS as Punto de Venta (Caja)
    participant K as Auditoría Kardex

    P->>A: 1. Factura de Compra (+Stock Insumo, actualiza Costo)
    A->>K: Registra ENTRADA_COMPRA
    H->>A: 2. Orden de Producción (-Insumos según Receta)
    A->>K: Registra SALIDA_PRODUCCION
    H->>M: Suma Unidades Obtenidas (+Stock Producto)
    H->>K: Registra ENTRADA_PRODUCCION (y MERMA si aplica)
    POS->>M: 3. Venta en Mostrador (-Stock Producto)
    M->>K: Registra SALIDA_VENTA
```

---

## CAPÍTULO IV: DISEÑO DE LA BASE DE DATOS RELACIONAL (MySQL)

### 4.1 Diagrama Entidad-Relación (ERD)

```mermaid
erDiagram
    USUARIOS ||--o{ ORDENES_PRODUCCION : registra
    USUARIOS ||--o{ COMPRAS : procesa
    USUARIOS ||--o{ VENTAS : factura
    USUARIOS ||--o{ MOVIMIENTOS_KARDEX : ejecuta
    USUARIOS ||--o{ MERMAS : reporta

    PROVEEDORES ||--o{ COMPRAS : suministra
    COMPRAS ||--|{ DETALLE_COMPRAS : contiene
    INSUMOS ||--o{ DETALLE_COMPRAS : incrementa

    PRODUCTOS ||--o{ RECETAS : tiene_formula
    INSUMOS ||--o{ RECETAS : compone
    PRODUCTOS ||--o{ ORDENES_PRODUCCION : produce
    PRODUCTOS ||--o{ DETALLE_VENTAS : se_vende_en
    VENTAS ||--|{ DETALLE_VENTAS : desglosa

    USUARIOS {
        bigint id PK
        string nombre
        string cedula UK
        string email UK
        string rol "administrador, panadero, cajero"
        string password
        string pregunta_seguridad
        string respuesta_seguridad
        boolean activo
    }

    PROVEEDORES {
        bigint id PK
        string rif UK
        string razon_social
        string telefono
        string direccion
        string correo
        string contacto_nombre
    }

    INSUMOS {
        bigint id PK
        string codigo UK
        string nombre
        string categoria
        string unidad_medida "kg, g, l, ml, und"
        decimal stock_actual
        decimal stock_minimo
        decimal costo_usd
        date fecha_vencimiento
    }

    PRODUCTOS {
        bigint id PK
        string codigo UK
        string nombre
        string categoria "Panaderia, Pasteleria, Charcuteria, Bebidas"
        decimal precio_usd
        decimal stock_actual
        decimal stock_minimo
        boolean es_elaborado
        integer tamano_tanda_base
    }

    RECETAS {
        bigint id PK
        bigint producto_id FK
        bigint insumo_id FK
        decimal cantidad_requerida
        integer tamano_tanda
    }

    ORDENES_PRODUCCION {
        bigint id PK
        string codigo_orden UK
        bigint producto_id FK
        bigint usuario_id FK
        integer tandas_horneadas
        integer unidades_esperadas
        integer unidades_obtenidas
        integer merma_horno
        decimal costo_estimado_usd
        datetime fecha_hora
        text observaciones
    }

    VENTAS {
        bigint id PK
        string numero_factura UK
        string cliente_nombre
        string cliente_cedula
        string cliente_telefono
        bigint usuario_id FK
        decimal tasa_bcv
        decimal subtotal_usd
        decimal iva_usd
        decimal total_usd
        decimal total_bs
        string metodo_pago "Efectivo USD, Efectivo Bs, Pago Movil, Punto de Venta, Biopago, Mixto"
        string referencia_pago
        datetime fecha
    }

    DETALLE_VENTAS {
        bigint id PK
        bigint venta_id FK
        bigint producto_id FK
        decimal cantidad
        decimal precio_unitario_usd
        decimal subtotal_usd
        decimal subtotal_bs
    }

    MOVIMIENTOS_KARDEX {
        bigint id PK
        string tipo_item "insumo, producto"
        bigint item_id
        string nombre_item
        string tipo_movimiento "ENTRADA_COMPRA, SALIDA_PRODUCCION, ENTRADA_PRODUCCION, SALIDA_VENTA, BAJA_MERMA, AJUSTE"
        decimal cantidad
        decimal stock_anterior
        decimal stock_resultante
        string unidad_medida
        bigint usuario_id FK
        string referencia
        text observacion
        datetime fecha
    }
```

### 4.2 Diccionario de Datos Detallado

#### 1. Tabla `usuarios`
Almacena las credenciales de los trabajadores de la panadería, su rol operativo y las preguntas de seguridad para recuperación de contraseña sin depender de servidores externos de correo.
- `id` (`BIGINT UNSIGNED`, PK, Auto-increment)
- `nombre` (`VARCHAR(120)`): Nombre y apellido del trabajador.
- `cedula` (`VARCHAR(20)`, UNIQUE): Cédula de identidad venezolana (ej. `V-11458920`).
- `email` (`VARCHAR(120)`, UNIQUE): Correo de acceso o identificador interno.
- `rol` (`ENUM('administrador', 'panadero', 'cajero')`): Define los permisos en el sistema.
- `password` (`VARCHAR(255)`): Contraseña cifrada con `bcrypt`.
- `pregunta_seguridad` (`VARCHAR(255)`): Pregunta secreta configurada por el usuario.
- `respuesta_seguridad` (`VARCHAR(255)`): Respuesta para restablecimiento de clave.
- `activo` (`BOOLEAN`): Estado del usuario en el sistema.

#### 2. Tabla `proveedores`
Directorio de empresas distribuidoras de harina de trigo, azúcar, grasas, lácteos, charcutería y empaques.
- `id` (`BIGINT UNSIGNED`, PK)
- `rif` (`VARCHAR(20)`, UNIQUE): Registro de Información Fiscal (ej. `J-30145892-1`).
- `razon_social` (`VARCHAR(150)`): Nombre legal de la distribuidora o molino.
- `telefono` (`VARCHAR(30)`): Teléfono de contacto.
- `direccion` (`TEXT`): Ubicación física del proveedor.
- `correo` (`VARCHAR(120)`): Correo electrónico de pedidos.

#### 3. Tabla `insumos`
Inventario en tiempo real de la materia prima en el almacén principal.
- `id` (`BIGINT UNSIGNED`, PK)
- `codigo` (`VARCHAR(30)`, UNIQUE): Código interno (ej. `INS-001`).
- `nombre` (`VARCHAR(120)`): Descripción del insumo (ej. `Harina de Trigo Panadera`).
- `unidad_medida` (`VARCHAR(15)`): Unidad estandarizada (`kg`, `g`, `l`, `und`).
- `stock_actual` (`DECIMAL(12,3)`): Cantidad disponible actualmente en almacén.
- `stock_minimo` (`DECIMAL(12,3)`): Umbral para activar alerta amarilla/roja en el semáforo.
- `costo_usd` (`DECIMAL(10,2)`): Costo unitario de reposición en divisas ($).
- `fecha_vencimiento` (`DATE`, NULLABLE): Fecha de caducidad para control de perecederos.

#### 4. Tabla `productos`
Catálogo de productos terminados disponibles en el mostrador de la panadería.
- `id` (`BIGINT UNSIGNED`, PK)
- `codigo` (`VARCHAR(30)`, UNIQUE): Código SKU del producto (ej. `PROD-001`).
- `nombre` (`VARCHAR(120)`): Nombre comercial (ej. `Pan Canilla Tradicional`).
- `categoria` (`VARCHAR(50)`): `Panadería`, `Pastelería`, `Charcutería`, `Bebidas y Víveres`.
- `precio_usd` (`DECIMAL(10,2)`): Precio de venta al público en USD ($).
- `stock_actual` (`DECIMAL(12,2)`): Existencia disponible en mostrador/vitrina.
- `stock_minimo` (`DECIMAL(12,2)`): Nivel crítico de alerta en mostrador.
- `es_elaborado` (`BOOLEAN`): `true` si se produce en el horno mediante receta; `false` si es de reventa directa (ej. refrescos, jamón).

#### 5. Tabla `recetas`
Tabla pivote que vincula cada producto elaborado con los insumos requeridos por tanda estándar.
- `id` (`BIGINT UNSIGNED`, PK)
- `producto_id` (`BIGINT UNSIGNED`, FK -> `productos.id`)
- `insumo_id` (`BIGINT UNSIGNED`, FK -> `insumos.id`)
- `cantidad_requerida` (`DECIMAL(12,3)`): Cantidad consumida en la unidad de medida del insumo por cada tanda horneada.
- `tamano_tanda` (`INT`): Cantidad estándar de unidades que rinde una (1) tanda (ej. `50` panes canilla).

#### 6. Tabla `ordenes_produccion`
Historial de horneado ejecutado por el Maestro Panadero o Administrador.
- `id` (`BIGINT UNSIGNED`, PK)
- `codigo_orden` (`VARCHAR(30)`, UNIQUE): Identificador de lote (ej. `OP-20261113-001`).
- `producto_id` (`BIGINT UNSIGNED`, FK -> `productos.id`)
- `usuario_id` (`BIGINT UNSIGNED`, FK -> `usuarios.id`)
- `tandas_horneadas` (`INT`): Número de tandas procesadas.
- `unidades_esperadas` (`INT`): Cálculo `tandas_horneadas * tamano_tanda`.
- `unidades_obtenidas` (`INT`): Unidades buenas que ingresan al mostrador.
- `merma_horno` (`INT`): Unidades dañadas o quemadas durante el horneado.
- `costo_estimado_usd` (`DECIMAL(10,2)`): Costo total de materia prima consumida en la orden.
- `fecha_hora` (`DATETIME`): Fecha y hora exacta de la horneada.

#### 7. Tablas `compras` y `detalle_compras`
Registro de facturas de entrada de mercancía por parte de proveedores, sumando automáticamente al almacén de insumos o productos de reventa y registrando el movimiento en el Kardex.

#### 8. Tabla `movimientos_kardex`
Libro mayor de auditoría inmutable que registra cada entrada, salida por producción, baja por merma o venta en mostrador, indicando el stock anterior, la cantidad movida, el stock resultante y el usuario responsable.

#### 9. Tablas `ventas` y `detalle_ventas`
Facturación en el Punto de Venta (POS) con soporte multimoneda (`tasa_bcv`, `total_usd`, `total_bs`), datos del cliente, método de pago y desglose de renglones facturados.
