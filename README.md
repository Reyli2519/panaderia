# 🥖 Sistema Automatizado de Control de Inventario y Gestión Administrativa
## Panadería y Pastelería "El Señor", C.A. — RIF: J-50189432-8

**Universidad Nacional Experimental Politécnica de la Fuerza Armada Nacional Bolivariana (UNEFA)**  
**Núcleo Carabobo - Extensión Guacara | Ingeniería de Sistemas — Implantación de Sistemas**

- **Autor / Desarrollador:** Reyli González (C.I: V-30.272.237).
- **Representante Legal de la Empresa:** Roberto Méndez (C.I: V-11.458.920)
- **Ubicación:** Av. Piar, cruce con Calle Sucre, Local N° 14, Sector Centro, Guacara, Estado Carabobo.
- **Stack Tecnológico:** Laravel (PHP 8.x), HTML5, CSS3, JavaScript y Base de Datos Relacional MySQL (`panaderia_el_senor`).

---

## 📚 Documentación y Manuales Incluidos
1. **[DOCUMENTACION_SISTEMA.md](DOCUMENTACION_SISTEMA.md)**: Documentación académica y técnica completa (Capítulos I al IV, Carta Aval, Arquitectura MVC, Diagramas de Casos de Uso, Secuencia y Entidad-Relación, y Diccionario de Datos MySQL).
2. **[MANUAL_DE_USUARIO.md](MANUAL_DE_USUARIO.md)**: Manual de Usuario detallado paso a paso según el rol operativo (*Administrador/Gerente*, *Maestro Panadero* y *Cajero/Mostrador*).
3. **[MANUAL_DE_USO_Y_OPERACION.md](MANUAL_DE_USO_Y_OPERACION.md)**: Manual de Uso, Instalación, Puesta en Marcha en XAMPP/MySQL, Rutina Operativa Diaria de la Panadería, Respaldo (`mysqldump`) y Solución de Problemas.

---

## 🚀 Puesta en Marcha Rápida

1. Asegúrese de que el servicio **MySQL** de XAMPP esté activo.
2. Ejecute las migraciones y cargue los datos iniciales de la panadería:
   ```bash
   php artisan migrate:fresh --seed
   ```
3. Inicie el servidor de desarrollo:
   ```bash
   php artisan serve
   ```
4. Ingrese en su navegador a `http://127.0.0.1:8000/login`.

### 🔐 Credenciales Iniciales por Rol
| Rol | Cédula / Usuario | Correo | Contraseña |
| :--- | :--- | :--- | :--- |
| **Administrador / Gerente** | `V-11458920` | `admin@elsenor.com` | `admin123` |
| **Maestro Panadero** | `V-18945120` | `panadero@elsenor.com` | `panadero123` |
| **Cajero / Mostrador** | `V-27451890` | `cajero@elsenor.com` | `cajero123` |
