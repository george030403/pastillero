# 💊 Pastillero Virtual - Sistema de Gestión de Medicamentos

Sistema web PHP/MySQL para gestión de medicamentos con modelo 3D interactivo.

## 📋 Requisitos

- PHP 7.4 o superior
- MySQL 5.7 o superior
- Servidor web (Apache, XAMPP, WAMP, etc.)
- Navegador moderno con soporte WebGL

## 🚀 Instalación

### 1. Configurar Base de Datos

1. Abre phpMyAdmin o tu cliente MySQL favorito
2. Crea la base de datos ejecutando el archivo `database.sql`:

```sql
-- En MySQL/phpMyAdmin, ejecuta todo el contenido de database.sql
```

O desde la terminal:
```bash
mysql -u root -p < database.sql
```

### 2. Configurar Conexión

Edita el archivo `config/database.php` si necesitas cambiar los datos de conexión:

```php
$host = 'localhost';
$dbname = 'pastillero_db';
$username = 'root';  // Cambiar si es necesario
$password = '';      // Cambiar si es necesario
```

### 3. Configurar el Servidor Web

#### XAMPP (Windows)
1. Copia la carpeta `pastillero` a `C:\xampp\htdocs\`
2. Inicia Apache y MySQL desde el panel de XAMPP
3. Accede a: `http://localhost/pastillero/`

#### WAMP (Windows)
1. Copia la carpeta `pastillero` a `C:\wamp64\www\`
2. Inicia los servicios de WAMP
3. Accede a: `http://localhost/pastillero/`

## 👥 Usuarios de Prueba

| Rol | Email | Contraseña |
|-----|-------|------------|
| Administrador | admin@pastillero.com | password |
| Paciente | paciente@pastillero.com | password |

## 📁 Estructura del Proyecto

```
pastillero/
├── config/
│   └── database.php      # Conexión BD y funciones de auth
├── admin/
│   ├── index.php         # Dashboard administrador
│   ├── requests.php      # Gestión de solicitudes
│   ├── medicines.php     # Gestión de medicamentos
│   ├── patients.php      # Gestión de pacientes
│   └── assignments.php   # Ver asignaciones
├── patient/
│   ├── index.php         # Panel paciente con modelo 3D
│   └── request.php       # Procesar solicitudes
├── database.sql          # Script de base de datos
├── index.php             # Redirección principal
├── login.php             # Página de login
└── logout.php            # Cerrar sesión
```

## 🎮 Funcionalidades

### Panel Paciente
- 🔍 Buscar medicamentos disponibles
- 📋 Solicitar medicamentos
- 📦 Ver sus compartimentos asignados
- 🎨 Modelo 3D interactivo del pastillero
  - Abrir/cerrar tapa
  - Rotar con el mouse
  - Zoom con scroll

### Panel Administrador
- 📊 Dashboard con estadísticas
- ✅ Aprobar/rechazar solicitudes
- 💊 Gestionar catálogo de medicamentos
- 👥 Administrar pacientes
- 📦 Ver todas las asignaciones

## 🗄️ Tablas de la Base de Datos

- **usuarios**: Administradores y pacientes
- **categorias**: Categorías de medicamentos
- **medicamentos**: Catálogo de 20 medicamentos
- **compartimentos**: 9 compartimentos con colores
- **asignaciones**: Medicamentos asignados a pacientes
- **solicitudes**: Peticiones de medicamentos
- **registro_tomas**: Historial de tomas (opcional)

## 🔐 Seguridad

- Contraseñas hasheadas con bcrypt
- Separación completa de rutas admin/paciente
- Validación de sesión en cada página
- Protección contra SQL injection con PDO

## 🎨 Modelo 3D

El modelo 3D del pastillero está inspirado en el diseño OpenSCAD original e incluye:
- Base con 9 compartimentos de colores pastel
- Tapa con bisagra animada
- Pantalla OLED simulada
- Controles interactivos (abrir, rotar, reset)

## 📱 Responsive

El diseño se adapta a diferentes tamaños de pantalla, aunque está optimizado para escritorio.

## 🐛 Solución de Problemas

### Error de conexión a la base de datos
- Verifica que MySQL esté corriendo
- Comprueba las credenciales en `config/database.php`
- Asegúrate de haber ejecutado `database.sql`

### No carga el modelo 3D
- Verifica que tu navegador soporte WebGL
- Prueba en Chrome o Firefox actualizado

### Error 404 en las rutas
- Asegúrate de que la carpeta se llame exactamente `pastillero`
- Verifica que esté en el directorio correcto del servidor

## 📄 Licencia

Proyecto educativo - Libre uso y modificación.
