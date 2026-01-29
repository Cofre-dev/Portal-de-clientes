# Guía Técnica del Portal de Documentos ARA & Bustamante

## 📋 Índice
1. [Visión General del Proyecto](#visión-general)
2. [Arquitectura del Sistema](#arquitectura)
3. [Estructura de Directorios](#estructura)
4. [Componentes Principales](#componentes)
5. [Flujos de Datos Críticos](#flujos)
6. [Seguridad y Autenticación](#seguridad)
7. [Base de Datos](#base-de-datos)
8. [Cómo Implementar Nuevos Cambios](#implementar-cambios)
9. [Consideraciones Importantes](#consideraciones)
10. [Troubleshooting Común](#troubleshooting)
11. [Configuración de Entornos](#configuracion-entornos)

---

## 🎯 Visión General del Proyecto {#visión-general}

**Portal de Documentos para Consultora Contable**

Sistema web para gestión de documentos contables y consultas de soporte entre la consultora ARA & Bustamante y sus clientes.

### Usuarios del Sistema
- **Administradores**: Personal de la consultora que gestiona documentos y responde consultas
- **Clientes**: Empresas que suben documentos y crean consultas de soporte

### Funcionalidades Principales
1. **Gestión de Documentos**: Upload, download, categorización por cliente
2. **Sistema de Consultas**: Tickets de soporte técnico y de usabilidad
3. **Notificaciones**: Sistema de alertas para admins y clientes
4. **Autenticación**: Login con JWT + sesiones PHP seguras
5. **Dashboard**: Estadísticas de documentos y consultas pendientes

### Stack Tecnológico
- **Backend**: PHP 8+ (sin frameworks)
- **Frontend**: JavaScript Vanilla (ES6+), HTML5, CSS3
- **Base de Datos**: MySQL / JSON (dual mode)
- **Autenticación**: JWT (HS256) + Sesiones PHP
- **Servidor**: Apache (XAMPP local / cPanel producción)

---

## 🏗️ Arquitectura del Sistema {#arquitectura}

### Patrón de Arquitectura: MVC Modificado

```
┌─────────────────────────────────────────────────────────────┐
│                        FRONTEND                             │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐       │
│  │   Login UI   │  │  Admin UI    │  │  Cliente UI  │       │
│  └──────┬───────┘  └──────┬───────┘  └──────┬───────┘       │
│         │                  │                  │             │
│         └──────────────────┼──────────────────┘             │
│                            │                                │
│                     ┌──────▼───────┐                        │
│                     │   app.js     │ (makeRequest)          │
│                     │  Utilidades  │                        │
│                     └──────┬───────┘                        │
└────────────────────────────┼────────────────────────────────┘
                             │ HTTP/JSON + JWT
┌────────────────────────────┼────────────────────────────────┐
│                     ┌──────▼───────┐                        │
│                     │   Router     │                        │
│                     │ (resolve URI)│                        │
│                     └──────┬───────┘                        │
│                            │                                │
│         ┌──────────────────┼──────────────────┐             │
│         │                  │                  │             │
│  ┌──────▼───────┐  ┌──────▼───────┐  ┌──────▼───────┐       │
│  │    Auth      │  │   Clientes   │  │  Consultas   │       │
│  │ Controller   │  │  Controller  │  │  Controller  │       │
│  └──────┬───────┘  └──────┬───────┘  └──────┬───────┘       │
│         │                  │                  │             │
│         │        ┌─────────▼─────────┐        │             │
│         │        │       Auth        │        │             │
│         │        │   (JWT + CSRF)    │        │             │
│         │        └─────────┬─────────┘        │             │
│         │                  │                  │             │
│  ┌──────▼──────────────────▼──────────────────▼───────┐     │
│  │                     MODELOS                        │     │
│  │  ┌─────────┐  ┌─────────┐  ┌──────────┐            │     │
│  │  │  User   │  │ Cliente │  │ Consulta │  etc...    │     │
│  │  └────┬────┘  └────┬────┘  └────┬─────┘            │     │
│  └───────┼────────────┼────────────┼──────────────────┘     │
│          │            │            │                        │
│  ┌───────▼────────────▼────────────▼─────────────────┐      │
│  │              Database (Singleton)                 │      │
│  │  ┌──────────────┐         ┌──────────────┐        │      │
│  │  │    MySQL     │   OR    │ JsonDatabase │        │      │
│  │  │ (Producción) │         │   (Backup)   │        │      │
│  │  └──────────────┘         └──────────────┘        │      │
│  └───────────────────────────────────────────────────┘      │
└─────────────────────────────────────────────────────────────┘

### Flujo de Request Típico

1. **Cliente → Frontend**: Usuario hace click en botón
2. **Frontend → API**: `makeRequest()` envía HTTP request con JWT
3. **Router**: `resolve()` parsea URI y carga Controller
4. **Controller**: Valida método HTTP, parsea JSON, llama a Auth si necesario
5. **Auth**: Valida JWT, verifica permisos (requireAuth/requireAdmin)
6. **Modelo**: Ejecuta lógica de negocio y queries a BD
7. **Database**: Ejecuta query SQL (MySQL) o I/O JSON
8. **Response**: Controller retorna JSON al frontend
9. **Frontend**: `makeRequest()` parsea respuesta, actualiza UI


## Estructura de Directorios {#estructura}

C:\xampp\htdocss\

├── api/                          # Punto de entrada API
│   └── index.php                 # Router principal, define todas las rutas
│
├── backend/
│   ├── config/                   # Configuración del sistema
│   │   ├── Router.php            # Sistema de enrutamiento
│   │   ├── Auth.php              # Autenticación JWT + sesiones
│   │   ├── Database.php          # Abstracción MySQL con Singleton
│   │   ├── JsonDatabase.php      # Backend JSON como fallback
│   │   └── Security.php          # Utilidades de seguridad
│   │
│   ├── models/                   # Modelos de datos
│   │   ├── User.php              # Gestión de usuarios
│   │   ├── Cliente.php           # Gestión de clientes
│   │   ├── Consulta.php          # Sistema de tickets
│   │   ├── ConsultaMensaje.php   # Mensajes de consultas
│   │   ├── Notificacion.php      # Sistema de notificaciones
│   │   └── Documento.php         # Gestión de archivos
│   │
│   └── controllers/              # Controladores API
│       ├── AuthController.php    # Login, registro, logout
│       ├── ClientesController.php # CRUD de clientes
│       ├── ConsultasController.php # Sistema de tickets
│       └── DocumentosController.php # Upload/download
│
├── assets/                       # Frontend JavaScript
│   ├── app.js                    # Utilidades globales (makeRequest)
│   └── client-consultas.js       # Módulo de consultas
│
├── data/                         # Almacenamiento JSON (si no hay MySQL)
│   ├── usuarios.json
│   ├── clientes.json
│   └── consultas.json
│
├── storage/                      # Logs y archivos temporales
│   └── security/
│       └── security.log          # Registro de eventos de seguridad
│
├── uploads/                      # Documentos subidos por usuarios
│   └── [cliente_id]/
│       └── [archivos]
│
├── client/                       # Interfaces cliente
│   ├── dashboard.php
│   └── consultas.php
│
├── admin/                        # Interfaces admin
│   ├── dashboard.php
│   ├── clientes.php
│   └── consultas.php
│
└── index.php                     # Página principal / login

## Componentes Principales {#componentes}

### 1. Sistema de Autenticación (Auth.php)

**Responsabilidad**: Manejo completo de autenticación y autorización

**Métodos Clave**:
- `login($username, $password)`: Autentica usuario, crea sesión, genera JWT
- `register($userData)`: Registra nuevo cliente (crea User + Cliente)
- `generateToken($user)`: Crea JWT con payload (user_id, role, exp)
- `validateToken($token)`: Verifica firma y expiración de JWT
- `requireAuth()`: Middleware - requiere token válido
- `requireAdmin()`: Middleware - requiere token válido + rol admin
- `getAuthHeaders()`: Extrae token desde múltiples headers HTTP

**Relaciones**:
- Usa `User` y `Cliente` para operaciones de BD
- Usa `Security` para CSRF, sanitización, validaciones
- Es usado por **todos los Controllers** que requieren autenticación

**JWT Implementation**:
```php
// Estructura del token
header.payload.signature

// Payload contiene:
{
  "user_id": 123,
  "username": "cliente1",
  "role": "cliente",
  "cliente_id": 456,
  "exp": 1234567890  // 24 horas
}

// Firmado con HMAC-SHA256 usando secretKey
```

### 2. Router (Router.php)

**Responsabilidad**: Enrutamiento de requests HTTP a controllers

**Métodos Clave**:
- `addRoute($method, $pattern, $controller, $action)`: Registra ruta
- `get/post/put/delete()`: Helpers para registrar rutas
- `resolve($uri, $method)`: Match URI con patrón, carga controller, ejecuta acción

**Cómo Funciona**:
1. Recibe URI como `/api/clientes/123`
2. Convierte patrones `{id}` a regex `([^/]+)`
3. Hace match con rutas registradas
4. Extrae parámetros dinámicos
5. Carga archivo del controller
6. Instancia controller
7. Ejecuta método del controller con parámetros

**Ejemplo de Uso**:
```php
// En api/index.php
$router->get('/api/clientes/{id}', 'ClientesController', 'obtener');

// Request: GET /api/clientes/123
// Ejecuta: ClientesController->obtener(123)
```

### 3. Database Dual Mode (Database.php + JsonDatabase.php)

**Responsabilidad**: Abstracción de persistencia de datos

**Modos de Operación**:
1. **MySQL Mode**: Producción con servidor MySQL
2. **JSON Mode**: Desarrollo/backup sin MySQL (archivos JSON)

**Por qué Dual Mode?**
- Facilita desarrollo sin configurar MySQL
- Backup automático si MySQL falla
- Portabilidad máxima del código

**Métodos CRUD Unificados**:
```php
// Mismo código funciona en ambos modos
$db = Database::getInstance();  // Singleton

// SELECT
$users = $db->select('usuarios', '*', 'role = ?', ['admin']);
$user = $db->selectOne('usuarios', '*', 'id = ?', [123]);

// INSERT
$id = $db->insert('usuarios', ['username' => 'nuevo', ...]);

// UPDATE
$affected = $db->update('usuarios', ['email' => 'nuevo@mail.com'], 'id = ?', [123]);

// DELETE
$deleted = $db->delete('usuarios', 'id = ?', [123]);
```

**JsonDatabase Particularidades**:
- Archivos en `data/*.json`
- Auto-genera IDs incrementales
- Timestamps automáticos (created_at, updated_at)
- File locking con `LOCK_EX` para evitar corrupción
- Cache en memoria para reducir I/O

### 4. Modelos (User, Cliente, Consulta, etc.)

**Patrón**: Active Record simplificado

**Responsabilidad**: Lógica de negocio y acceso a datos

**Estructura Típica**:
```php
class ModeloEjemplo {
    private $db;

    // Constructor obtiene Database singleton
    public function __construct() {
        $this->db = Database::getInstance();
    }

    // Métodos find*() para búsquedas
    public function findById($id) { ... }
    public function findByField($value) { ... }

    // Método create() con validaciones
    public function create($data) {
        // Validar duplicados
        // Hashear passwords si aplica
        // Insertar en BD
        return $id;
    }

    // Métodos update/delete
    public function update($id, $data) { ... }
    public function delete($id) { ... }

    // Métodos de negocio específicos
    public function getStats() { ... }
}
```

**Modelo User - Particularidades**:
- Hash de passwords con `password_hash()` (bcrypt)
- Verificación con `password_verify()`
- Flag `debe_cambiar_password` para seguridad
- Roles: 'admin' o 'cliente'

**Modelo Cliente - Particularidades**:
- Relación 1:1 con User mediante `user_id`
- RUT único por empresa
- `getAllWithUsers()` hace JOIN manual (compatible con JsonDatabase)

**Modelo Consulta - Particularidades**:
- Estados: 'pendiente', 'en_proceso', 'resuelto'
- Tipos: 'tecnica', 'usabilidad'
- Se crean notificaciones automáticas al crear/responder

### 5. Controllers (API Layer)

**Responsabilidad**: Manejar requests HTTP, validar, delegar a modelos, retornar JSON

**Estructura Típica**:
```php
class EjemploController {
    private $auth;
    private $modelo;

    public function __construct() {
        $this->auth = new Auth();
        $this->modelo = new Modelo();
    }

    public function metodoEndpoint($param = null) {
        try {
            // 1. Validar método HTTP
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['error' => 'Método no permitido']);
                return;
            }

            // 2. Autenticar (si necesario)
            $user = $this->auth->requireAuth();  // o requireAdmin()

            // 3. Parsear input
            $input = json_decode(file_get_contents('php://input'), true);

            // 4. Validar campos requeridos
            if (empty($input['campo'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Campo requerido']);
                return;
            }

            // 5. Delegar a modelo
            $resultado = $this->modelo->operacion($input);

            // 6. Retornar JSON
            echo json_encode(['success' => true, 'data' => $resultado]);

        } catch (Exception $e) {
            error_log("Error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno']);
        }
    }
}
```

### 6. Frontend (app.js)

**Responsabilidad**: Utilidades globales para llamadas HTTP y UI

**Función Principal - makeRequest()**:
```javascript
// ASYNC/AWAIT - todas las llamadas a API usan esta función
async function makeRequest(url, options = {}) {
    // 1. Obtiene token JWT desde localStorage
    const token = localStorage.getItem('token');

    // 2. Inyecta token en headers
    const headers = {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${token}`,
        'X-Authorization': `Bearer ${token}`,
        'X-Access-Token': token
    };

    // 3. await fetch - ESPERA respuesta del servidor
    const response = await fetch(url, { ...options, headers });

    // 4. Si 401, token inválido → redirect a login
    if (response.status === 401) {
        localStorage.removeItem('token');
        window.location.href = '/index.php';
        return;
    }

    // 5. Parsea y retorna JSON
    return await response.json();
}

// Ejemplo de uso en frontend
async function cargarDatos() {
    try {
        showLoading();
        const response = await makeRequest('/api/clientes');
        // await ESPERA hasta que makeRequest complete
        renderizarDatos(response.data);
    } catch (error) {
        showNotification('Error al cargar', 'error');
    } finally {
        hideLoading();
    }
}
```

---

## Flujos de Datos Críticos {#flujos}

### Flujo 1: Login de Usuario

```
[Frontend]                [Backend]                   [Database]
    |                         |                            |
    | POST /api/auth/login    |                            |
    | {username, password} ---|--→ AuthController::login() |
    |                         |                            |
    |                         | Auth::login()              |
    |                         |---→ User::findByUsername() |
    |                         |                         ---|--→ SELECT
    |                         |                         ←--|--- userData
    |                         |←--- userData               |
    |                         |                            |
    |                         | password_verify()          |
    |                         | (compara con hash bcrypt)  |
    |                         |                            |
    |                         | Si cliente:                |
    |                         |---→ Cliente::findByUserId()|
    |                         |                         ---|--→ SELECT
    |                         |←--- clienteData            |
    |                         |                            |
    |                         | Auth::generateToken()      |
    |                         | (crea JWT HS256)           |
    |                         |                            |
    |                         | Crea $_SESSION             |
    |                         |                            |
    |    ←-------------------| JSON: {token, user}        |
    |                         |                            |
    | localStorage.setItem('token', jwt)                  |
    | Redirect a dashboard    |                            |
```

### Flujo 2: Request Autenticado

```
[Frontend]                [Backend]                   [Database]
    |                         |                            |
    | GET /api/clientes       |                            |
    | Header: Bearer {JWT} ---|--→ Router::resolve()       |
    |                         |                            |
    |                         | ClientesController::listar()|
    |                         |                            |
    |                         | Auth::requireAuth()        |
    |                         | - getAuthHeaders()         |
    |                         | - validateToken()          |
    |                         |   ↓ verifica firma         |
    |                         |   ↓ verifica exp           |
    |                         |   ↓ retorna payload        |
    |                         |                            |
    |                         | Si token inválido:         |
    |    ←-------------------| 401 Unauthorized           |
    |                         | → frontend redirect login  |
    |                         |                            |
    |                         | Si token válido:           |
    |                         | Cliente::getAll()       ---|--→ SELECT
    |                         |                         ←--|--- clientes[]
    |    ←-------------------| JSON: {data: clientes}     |
    |                         |                            |
    | Renderiza en UI         |                            |
```

### Flujo 3: Crear Consulta con Notificaciones

```
[Cliente Frontend]        [Backend]                   [Database]
    |                         |                            |
    | POST /api/consultas     |                            |
    | {asunto, mensaje}    ---|--→ ConsultasController     |
    |                         |                            |
    |                         | Auth::requireAuth()        |
    |                         | (verifica que sea cliente) |
    |                         |                            |
    |                         | Consulta::crear()       ---|--→ INSERT consultas
    |                         |                         ←--|--- consultaId
    |                         |                            |
    |                         | User::findByRole('admin')--|--→ SELECT admins
    |                         |                         ←--|--- admins[]
    |                         |                            |
    |                         | foreach admin:             |
    |                         |   Notificacion::crear() ---|--→ INSERT notificaciones
    |                         |                            |
    |    ←-------------------| JSON: {success, id}        |
    |                         |                            |

[Admin Frontend]
    |
    | (Polling cada 30s)      |                            |
    | GET /api/notificaciones/no-leidas              ---|--→ SELECT notificaciones
    |                         |                         ←--|--- notifs[]
    |    ←-------------------| JSON: {data: notifs}       |
    |                         |                            |
    | Muestra badge           |                            |
    | "1 nueva consulta"      |                            |
```

### Flujo 4: Upload de Documento

```
[Cliente Frontend]        [Backend]                   [Filesystem]
    |                         |                            |
    | POST /api/documentos    |                            |
    | FormData + archivo   ---|--→ DocumentosController    |
    |                         |                            |
    |                         | Auth::requireAuth()        |
    |                         |                            |
    |                         | Valida tamaño/tipo archivo |
    |                         |                            |
    |                         | Genera nombre único        |
    |                         | (timestamp + random)       |
    |                         |                            |
    |                         | move_uploaded_file()    ---|--→ uploads/
    |                         |                            |
    |                         | Documento::create()     ---|--→ INSERT documentos
    |                         |   {nombre, ruta, tamaño}   |
    |                         |                            |
    |    ←-------------------| JSON: {success}            |
    |                         |                            |
```

---

## Seguridad y Autenticación {#seguridad}

### Capas de Seguridad Implementadas

#### 1. Autenticación JWT

**Ventajas**:
- Stateless (no requiere sesión en servidor)
- Payload contiene datos del usuario
- Expira automáticamente (24 horas)

**Generación**:
```php
header: {"typ": "JWT", "alg": "HS256"}
payload: {"user_id": 123, "role": "admin", "exp": 1234567890}
signature: HMAC-SHA256(header + payload, secretKey)
token: base64url(header).base64url(payload).base64url(signature)
```

**Validación**:
```php
1. Separar en 3 partes
2. Verificar expiración (exp < now)
3. Recalcular firma con secretKey
4. Comparar firmas con hash_equals (timing-safe)
```

#### 2. Sesiones PHP Seguras

Configuración en `Security::startSecureSession()`:
- **HttpOnly**: Cookie no accesible desde JavaScript (XSS protection)
- **Secure**: Cookie solo en HTTPS (man-in-the-middle protection)
- **SameSite**: Cookie no se envía en requests cross-site (CSRF protection)
- **Regeneración**: Session ID cambia cada 30 minutos (session fixation protection)

#### 3. Protección CSRF

```php
// Generar token
$token = bin2hex(random_bytes(32));  // 64 bytes
$_SESSION['csrf_token'] = $token;

// Validar token
hash_equals($_SESSION['csrf_token'], $inputToken);  // Timing-safe
```

#### 4. Passwords con Bcrypt

```php
// Hash (al crear usuario)
$hash = password_hash($password, PASSWORD_DEFAULT);  // bcrypt cost 10

// Verificar (al login)
password_verify($password, $hash);  // Timing-safe
```

**Validación de Fortaleza**:
- Mínimo 8 caracteres
- Al menos 1 mayúscula
- Al menos 1 minúscula
- Al menos 1 número

#### 5. Sanitización de Inputs

```php
// Previene XSS
htmlspecialchars($input, ENT_QUOTES | ENT_HTML5, 'UTF-8');

// Previene SQL Injection
// Uso de prepared statements en todas las queries
$db->select('users', '*', 'id = ?', [$id]);  // Nunca concatenar
```

#### 6. Rate Limiting (Opcional, comentado en código)

```php
// Limita intentos de login/registro
Security::rateLimitCheck("login_{$ip}", 5, 900);  // 5 intentos en 15 min
```

#### 7. Logging de Eventos de Seguridad

```php
Security::logSecurityEvent('login_failed', [
    'username' => $username,
    'ip' => $_SERVER['REMOTE_ADDR']
], 'warning');
```

Logs en: `storage/security/security.log`

### Permisos y Roles

**Roles**:
- `admin`: Acceso completo (CRUD clientes, ver todas consultas, gestionar documentos)
- `cliente`: Acceso limitado (ver propios documentos, crear consultas)

**Enforcement**:
```php
// En controllers
$user = $this->auth->requireAuth();      // Cualquier usuario autenticado
$admin = $this->auth->requireAdmin();    // Solo admins

// Respuestas:
// 401 Unauthorized: No token o token inválido
// 403 Forbidden: Token válido pero sin permisos (no admin)
```

### Consideraciones de Seguridad al Implementar

**NUNCA**:
- Retornar password hash al frontend
- Concatenar strings en queries SQL
- Confiar en datos del cliente sin validar
- Exponer stack traces en producción
- Usar `eval()` o `exec()` con input de usuario
- Deshabilitar `htmlspecialchars()` en outputs

**SIEMPRE**:
- Usar prepared statements
- Validar tipos de datos esperados
- Sanitizar outputs HTML
- Registrar eventos críticos
- Verificar permisos en cada endpoint
- Usar HTTPS en producción

---

## Base de Datos {#base-de-datos}

### Esquema Principal (MySQL)

```sql
-- Tabla usuarios
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,           -- Bcrypt hash
    email VARCHAR(100) UNIQUE NOT NULL,
    role ENUM('admin', 'cliente') DEFAULT 'cliente',
    is_active BOOLEAN DEFAULT TRUE,
    debe_cambiar_password BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabla clientes (1:1 con usuarios)
CREATE TABLE clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE,
    razon_social VARCHAR(200) NOT NULL,
    rut_empresa VARCHAR(12) UNIQUE NOT NULL,  -- Formato: 12345678-9
    email VARCHAR(100) NOT NULL,
    telefono VARCHAR(20),
    direccion TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- Tabla consultas (tickets de soporte)
CREATE TABLE consultas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    user_id INT NOT NULL,
    asunto VARCHAR(200) NOT NULL,
    mensaje TEXT NOT NULL,
    tipo ENUM('tecnica', 'usabilidad') DEFAULT 'usabilidad',
    estado ENUM('pendiente', 'en_proceso', 'resuelto') DEFAULT 'pendiente',
    fecha DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id),
    FOREIGN KEY (user_id) REFERENCES usuarios(id)
);

-- Tabla mensajes de consultas (chat de soporte)
CREATE TABLE consulta_mensajes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    consulta_id INT NOT NULL,
    user_id INT NOT NULL,
    mensaje TEXT NOT NULL,
    es_admin BOOLEAN DEFAULT FALSE,
    leido BOOLEAN DEFAULT FALSE,
    fecha DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (consulta_id) REFERENCES consultas(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES usuarios(id)
);

-- Tabla notificaciones
CREATE TABLE notificaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    tipo ENUM('nueva_consulta', 'respuesta_consulta', 'documento_nuevo'),
    titulo VARCHAR(200) NOT NULL,
    mensaje TEXT,
    url VARCHAR(255),
    leido BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- Tabla documentos
CREATE TABLE documentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    categoria_id INT NOT NULL,
    nombre_archivo VARCHAR(255) NOT NULL,
    ruta_archivo VARCHAR(500) NOT NULL,
    tamano BIGINT NOT NULL,                    -- Bytes
    tipo_mime VARCHAR(100) NOT NULL,
    subido_por_cliente BOOLEAN DEFAULT TRUE,
    fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE
);
```

### Relaciones

```
usuarios (1) ──────→ (1) clientes
    ↓ (1)
    ↓
    └──→ (N) consultas
             ↓ (1)
             └──→ (N) consulta_mensajes

usuarios (1) ──────→ (N) notificaciones

clientes (1) ──────→ (N) documentos
```

### Migraciones y Datos Iniciales

**Ubicación**: `backend/config/Database.php` método `initializeTables()`

**Usuarios por Defecto**:
- Admin: `admin` / `admin123`
- Cliente demo: `cliente1` / `cliente123`

**Para agregar nuevas tablas**:
1. Agregar SQL en `initializeTables()`
2. Ejecutar acceso que dispare el método
3. Verificar en phpMyAdmin

### Backup y Restore

**JSON Mode Backup**:
```bash
# Archivos en data/*.json
cp -r data/ data_backup_$(date +%Y%m%d)/
```

**MySQL Backup**:
```bash
# Export
mysqldump -u usuario -p araybust_documentos > backup.sql

# Import
mysql -u usuario -p araybust_documentos < backup.sql
```

---

## Cómo Implementar Nuevos Cambios {#implementar-cambios}

### Caso 1: Agregar Nuevo Endpoint API

**Ejemplo**: Crear endpoint para obtener estadísticas de un cliente

#### Paso 1: Agregar Método al Modelo

```php
// backend/models/Cliente.php

public function getEstadisticas($clienteId) {
    // Obtener datos del cliente
    $cliente = $this->findById($clienteId);

    // Contar documentos
    $documentos = $this->db->select('documentos', '*', 'cliente_id = ?', [$clienteId]);

    // Contar consultas
    $consultas = $this->db->select('consultas', '*', 'cliente_id = ?', [$clienteId]);

    return [
        'total_documentos' => count($documentos),
        'total_consultas' => count($consultas),
        'consultas_pendientes' => count(array_filter($consultas,
            fn($c) => $c['estado'] === 'pendiente'
        ))
    ];
}
```

#### Paso 2: Crear Método en Controller

```php
// backend/controllers/ClientesController.php

public function obtenerEstadisticas($id) {
    try {
        // Validar autenticación
        $user = $this->auth->requireAuth();

        // Si es cliente, solo puede ver sus propias stats
        if ($user['role'] === 'cliente') {
            if ($user['cliente_id'] != $id) {
                http_response_code(403);
                echo json_encode(['error' => 'No autorizado']);
                return;
            }
        }

        // Obtener estadísticas
        $stats = $this->clienteModel->getEstadisticas($id);

        echo json_encode([
            'success' => true,
            'data' => $stats
        ]);

    } catch (Exception $e) {
        error_log("Error en estadísticas: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Error interno']);
    }
}
```

#### Paso 3: Registrar Ruta

```php
// api/index.php

$router->get('/api/clientes/{id}/estadisticas', 'ClientesController', 'obtenerEstadisticas');
```

#### Paso 4: Llamar desde Frontend

```javascript
// En el archivo JS correspondiente

async function cargarEstadisticas(clienteId) {
    try {
        showLoading();

        const response = await makeRequest(`/api/clientes/${clienteId}/estadisticas`);

        if (response.success) {
            mostrarEstadisticas(response.data);
        }

    } catch (error) {
        showNotification('Error al cargar estadísticas', 'error');
    } finally {
        hideLoading();
    }
}

function mostrarEstadisticas(data) {
    document.getElementById('totalDocs').textContent = data.total_documentos;
    document.getElementById('totalConsultas').textContent = data.total_consultas;
    // etc...
}
```

### Caso 2: Agregar Nueva Tabla y Modelo

**Ejemplo**: Tabla de categorías de documentos personalizadas por cliente

#### Paso 1: Crear Tabla en Database

```php
// backend/config/Database.php en initializeTables()

$sql = "CREATE TABLE IF NOT EXISTS cliente_categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    icono VARCHAR(50),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
    UNIQUE KEY unique_categoria (cliente_id, nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

$this->connection->exec($sql);
```

#### Paso 2: Crear Modelo

```php
// backend/models/ClienteCategoria.php

<?php
require_once __DIR__ . '/../config/Database.php';

class ClienteCategoria {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function findById($id) {
        return $this->db->selectOne('cliente_categorias', '*', 'id = ?', [$id]);
    }

    public function findByCliente($clienteId) {
        return $this->db->select('cliente_categorias', '*',
            'cliente_id = ? AND is_active = ?',
            [$clienteId, true]
        );
    }

    public function create($data) {
        try {
            // Validar que no exista categoría con mismo nombre
            $existe = $this->db->selectOne('cliente_categorias', '*',
                'cliente_id = ? AND nombre = ?',
                [$data['cliente_id'], $data['nombre']]
            );

            if ($existe) {
                throw new Exception('Ya existe una categoría con ese nombre');
            }

            return $this->db->insert('cliente_categorias', $data);

        } catch (Exception $e) {
            throw new Exception('Error al crear categoría: ' . $e->getMessage());
        }
    }

    // Otros métodos CRUD...
}
```

#### Paso 3: Crear Controller

```php
// backend/controllers/CategoriasController.php

<?php
require_once __DIR__ . '/../config/Auth.php';
require_once __DIR__ . '/../models/ClienteCategoria.php';

class CategoriasController {
    private $auth;
    private $categoriaModel;

    public function __construct() {
        $this->auth = new Auth();
        $this->categoriaModel = new ClienteCategoria();
    }

    public function listar() {
        try {
            $user = $this->auth->requireAuth();

            // Si es admin, mostrar todas; si es cliente, solo las suyas
            if ($user['role'] === 'admin') {
                // Implementar según necesidad
            } else {
                $categorias = $this->categoriaModel->findByCliente($user['cliente_id']);
            }

            echo json_encode(['success' => true, 'data' => $categorias]);

        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    public function crear() {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['error' => 'Método no permitido']);
                return;
            }

            $user = $this->auth->requireAuth();
            $input = json_decode(file_get_contents('php://input'), true);

            // Validaciones
            if (empty($input['nombre'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Nombre es requerido']);
                return;
            }

            $data = [
                'cliente_id' => $user['cliente_id'],
                'nombre' => $input['nombre'],
                'descripcion' => $input['descripcion'] ?? null,
                'icono' => $input['icono'] ?? 'fa-folder'
            ];

            $id = $this->categoriaModel->create($data);

            echo json_encode(['success' => true, 'id' => $id]);

        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }
}
```

#### Paso 4: Registrar Rutas

```php
// api/index.php

$router->get('/api/categorias', 'CategoriasController', 'listar');
$router->post('/api/categorias', 'CategoriasController', 'crear');
$router->put('/api/categorias/{id}', 'CategoriasController', 'actualizar');
$router->delete('/api/categorias/{id}', 'CategoriasController', 'eliminar');
```

---

### Caso 3: Agregar Validación Personalizada

**Ejemplo**: Validar que RUT chileno tenga dígito verificador correcto

```php
// backend/config/Security.php

public static function validateRUTCompleto($rut) {
    // Limpiar formato
    $rut = preg_replace('/[^0-9kK]/', '', $rut);

    if (strlen($rut) < 2) return false;

    // Separar número y dígito verificador
    $rutNum = substr($rut, 0, -1);
    $dv = strtoupper(substr($rut, -1));

    // Calcular dígito verificador
    $suma = 0;
    $multiplo = 2;

    for ($i = strlen($rutNum) - 1; $i >= 0; $i--) {
        $suma += $rutNum[$i] * $multiplo;
        $multiplo = $multiplo == 7 ? 2 : $multiplo + 1;
    }

    $dvCalculado = 11 - ($suma % 11);

    if ($dvCalculado == 11) $dvCalculado = '0';
    if ($dvCalculado == 10) $dvCalculado = 'K';
    else $dvCalculado = (string)$dvCalculado;

    return $dv === $dvCalculado;
}
```

Uso en Auth::register():
```php
if (!Security::validateRUTCompleto($userData['rut_empresa'])) {
    return ['error' => 'RUT inválido (dígito verificador incorrecto)'];
}

### Caso 4: Agregar Módulo Frontend Completo

**Ejemplo**: Página de reportes para admins

#### Paso 1: Crear Vista PHP

```php
// admin/reportes.php

<?php
session_start();
require_once __DIR__ . '/../backend/config/Auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header('Location: /index.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reportes - Admin</title>
    <link rel="stylesheet" href="/assets/styles.css">
</head>
<body>
    <div id="reportes-container">
        <h1>Reportes y Estadísticas</h1>

        <div class="filtros">
            <select id="tipoReporte">
                <option value="documentos">Documentos por Cliente</option>
                <option value="consultas">Consultas por Estado</option>
                <option value="actividad">Actividad Mensual</option>
            </select>

            <button onclick="generarReporte()">Generar</button>
        </div>

        <div id="resultado-reporte"></div>
    </div>

    <script src="/assets/app.js"></script>
    <script src="/assets/admin-reportes.js"></script>
</body>
</html>
```

#### Paso 2: Crear Lógica JavaScript

```javascript
// assets/admin-reportes.js

class Reportes {
    constructor() {
        this.baseURL = '/api';
    }

    async generarReporte() {
        const tipo = document.getElementById('tipoReporte').value;

        try {
            showLoading();

            // await: espera respuesta del servidor
            const response = await makeRequest(`${this.baseURL}/reportes/${tipo}`);

            if (response.success) {
                this.renderizarReporte(tipo, response.data);
            } else {
                showNotification('Error al generar reporte', 'error');
            }

        } catch (error) {
            console.error('Error:', error);
            showNotification('Error de conexión', 'error');
        } finally {
            hideLoading();
        }
    }

    renderizarReporte(tipo, data) {
        const container = document.getElementById('resultado-reporte');

        switch(tipo) {
            case 'documentos':
                container.innerHTML = this.renderDocumentos(data);
                break;
            case 'consultas':
                container.innerHTML = this.renderConsultas(data);
                break;
            case 'actividad':
                container.innerHTML = this.renderActividad(data);
                break;
        }
    }

    renderDocumentos(data) {
        return `
            <table>
                <thead>
                    <tr>
                        <th>Cliente</th>
                        <th>Total Documentos</th>
                        <th>Último Upload</th>
                    </tr>
                </thead>
                <tbody>
                    ${data.map(item => `
                        <tr>
                            <td>${item.razon_social}</td>
                            <td>${item.total_documentos}</td>
                            <td>${formatDate(item.ultimo_upload)}</td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        `;
    }

    // Otros métodos de renderizado...
}

// Instanciar al cargar página
const reportes = new Reportes();

function generarReporte() {
    reportes.generarReporte();
}
```

#### Paso 3: Crear Endpoint Backend

```php
// backend/controllers/ReportesController.php

<?php
require_once __DIR__ . '/../config/Auth.php';
require_once __DIR__ . '/../models/Cliente.php';
require_once __DIR__ . '/../models/Documento.php';

class ReportesController {
    private $auth;

    public function __construct() {
        $this->auth = new Auth();
    }

    public function documentosPorCliente() {
        try {
            // Solo admins
            $this->auth->requireAdmin();

            $clienteModel = new Cliente();
            $clientes = $clienteModel->getAllWithUsers();

            // Procesar datos para el reporte
            $reporte = array_map(function($cliente) {
                return [
                    'razon_social' => $cliente['razon_social'],
                    'total_documentos' => $cliente['total_documentos'],
                    'ultimo_upload' => $cliente['ultimo_documento_fecha'] ?? null
                ];
            }, $clientes);

            echo json_encode(['success' => true, 'data' => $reporte]);

        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }
}

#### Paso 4: Registrar Ruta

```php
// api/index.php

$router->get('/api/reportes/documentos', 'ReportesController', 'documentosPorCliente');
$router->get('/api/reportes/consultas', 'ReportesController', 'consultasPorEstado');
```

---

## Consideraciones Importantes {#consideraciones}

### 1. Manejo de Archivos Subidos

**Ubicación**: `uploads/[cliente_id]/`

**Validaciones Críticas**:
```php
// Validar tipo MIME (no confiar en extensión)
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $_FILES['archivo']['tmp_name']);
$allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'application/msword'];

if (!in_array($mimeType, $allowedTypes)) {
    throw new Exception('Tipo de archivo no permitido');
}

// Validar tamaño (ej: máx 10MB)
$maxSize = 10 * 1024 * 1024;
if ($_FILES['archivo']['size'] > $maxSize) {
    throw new Exception('Archivo demasiado grande');
}

// Generar nombre único (previene sobrescritura)
$nombreUnico = time() . '_' . bin2hex(random_bytes(8)) . '_' . $nombreOriginal;

// Sanitizar nombre de archivo
$nombreSafe = preg_replace('/[^a-zA-Z0-9._-]/', '', $nombreUnico);
```

**Permisos de Carpetas**:
```bash
# uploads debe ser escribible por Apache
chmod 755 uploads/
chmod 755 uploads/*/
```

### 2. Rendimiento y Escalabilidad

**Consideraciones**:

1. **Paginación**: Implementar para listados grandes
```php
// En modelo
public function getAll($page = 1, $limit = 20) {
    $offset = ($page - 1) * $limit;
    return $this->db->select('tabla', '*', '', [], 'created_at DESC', "{$offset}, {$limit}");
}
```

2. **Índices en BD**: Para búsquedas frecuentes
```sql
CREATE INDEX idx_cliente_id ON documentos(cliente_id);
CREATE INDEX idx_user_role ON usuarios(role);
CREATE INDEX idx_consulta_estado ON consultas(estado);
```

3. **Cache de Resultados**: Para datos que no cambian frecuentemente
```php
// Ejemplo simple con file cache
$cacheFile = "cache/stats_{$clienteId}.json";
$cacheTime = 3600; // 1 hora

if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTime) {
    $stats = json_decode(file_get_contents($cacheFile), true);
} else {
    $stats = $this->calcularEstadisticas($clienteId);
    file_put_contents($cacheFile, json_encode($stats));
}
```

### 3. Logging y Debugging

**Ubicaciones de Logs**:
- Logs de seguridad: `storage/security/security.log`
- Logs PHP: `/xampp/apache/logs/error.log` (local) o `~/public_html/error_log` (cPanel)

**Logs Útiles**:
```php
// En desarrollo
error_log("DEBUG: Variable = " . print_r($variable, true));

// En producción (solo errores críticos)
error_log("ERROR CRÍTICO en " . __FILE__ . ":" . __LINE__ . " - " . $e->getMessage());
```

**Modo Debug**:
```php
// backend/config/config.php (crear si no existe)
define('DEBUG_MODE', false);  // true solo en desarrollo

// Uso en código
if (DEBUG_MODE) {
    echo json_encode(['debug' => $variable]);
}
```

### 4. Transacciones de Base de Datos

**Cuándo Usar**:
- Al crear User + Cliente (registro)
- Al eliminar Cliente (eliminar documentos + notificaciones + usuario)

**Implementación MySQL**:
```php
try {
    $this->db->getConnection()->beginTransaction();

    $userId = $userModel->create($userData);
    $clienteId = $clienteModel->create(['user_id' => $userId, ...]);

    $this->db->getConnection()->commit();

} catch (Exception $e) {
    $this->db->getConnection()->rollBack();
    throw $e;
}
```

**JsonDatabase**: No soporta transacciones nativas, implementar rollback manual

### 5. Migraciones de Datos

**Cambio de JSON a MySQL**:
```php
// Script de migración (ejecutar una vez)
$jsonDb = JsonDatabase::getInstance();
$mysqlDb = new PDO(...);

$usuarios = $jsonDb->loadTable('usuarios');
foreach ($usuarios as $user) {
    $stmt = $mysqlDb->prepare("INSERT INTO usuarios (...) VALUES (...)");
    $stmt->execute([...]);
}
```

### 6. Backup Automático

**Script de Backup Diario** (cron job):
```bash
#!/bin/bash
# backup.sh

DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/backups/portal_$DATE"

mkdir -p $BACKUP_DIR

# Backup BD
mysqldump -u user -p'password' araybust_documentos > $BACKUP_DIR/db.sql

# Backup archivos
cp -r /path/to/uploads $BACKUP_DIR/
cp -r /path/to/data $BACKUP_DIR/

# Comprimir
tar -czf $BACKUP_DIR.tar.gz $BACKUP_DIR
rm -rf $BACKUP_DIR

# Eliminar backups antiguos (>30 días)
find /backups -name "portal_*.tar.gz" -mtime +30 -delete
```

Agregar a crontab:
```bash
crontab -e
# Ejecutar diario a las 2 AM
0 2 * * * /path/to/backup.sh
```

## Troubleshooting Común {#troubleshooting}

### Problema 1: 401 Unauthorized en Todas las Peticiones

**Síntomas**: Frontend recibe 401 en todas las llamadas API

**Causas Posibles**:
1. Token JWT expiró (24 horas)
2. Apache no pasa headers Authorization
3. Token mal formado en localStorage

**Solución**:
```javascript
// Verificar en consola del navegador
console.log(localStorage.getItem('token'));

// Si es null, hacer login nuevamente
// Si existe, verificar formato (debe tener 3 partes separadas por puntos)
const parts = token.split('.');
console.log(parts.length);  // Debe ser 3
```

**Apache Config** (si no pasa headers):
```apache
# .htaccess
RewriteEngine On
RewriteCond %{HTTP:Authorization} ^(.*)
RewriteRule .* - [e=HTTP_AUTHORIZATION:%1]
```

### Problema 2: Error al Subir Archivos

**Síntomas**: Error "move_uploaded_file() failed"

**Causas**:
1. Permisos incorrectos en carpeta uploads/
2. Límite de tamaño PHP excedido
3. Directorio no existe

**Solución**:
```bash
# Verificar/crear directorio
mkdir -p uploads
chmod 755 uploads

# Verificar límites PHP (php.ini)
upload_max_filesize = 20M
post_max_size = 25M
max_execution_time = 300
```

### Problema 3: CORS Errors en Desarrollo

**Síntomas**: Error CORS en consola del navegador

**Solución** (solo desarrollo):
```php
// api/index.php al inicio
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Authorization, X-Access-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

### Problema 4: Sesión Expira Muy Rápido

**Síntomas**: Usuario es deslogueado cada pocos minutos

**Causa**: Configuración de session lifetime en PHP

**Solución**:
```php
// php.ini o .htaccess
php_value session.gc_maxlifetime 86400  # 24 horas
php_value session.cookie_lifetime 86400
```

### Problema 5: Error "Class Not Found"

**Síntomas**: Fatal error: Class 'X' not found

**Causas**:
1. Falta `require_once` al inicio del archivo
2. Ruta incorrecta en require_once
3. Nombre de clase no coincide con nombre de archivo

**Solución**:
```php
// Verificar require_once con ruta correcta
require_once __DIR__ . '/../config/Auth.php';  // Relativo al archivo actual

// Verificar nombre de clase exacto (case-sensitive)
class AuthController { ... }  // Archivo: AuthController.php
```

### Problema 6: JsonDatabase No Guarda Cambios

**Síntomas**: Datos se pierden al recargar página

**Causas**:
1. Permisos de escritura en carpeta data/
2. JSON malformado (corrupción)
3. Cache no se actualiza

**Solución**:
```bash
# Permisos
chmod 755 data/
chmod 644 data/*.json

# Verificar JSON válido
php -r "json_decode(file_get_contents('data/usuarios.json')); echo json_last_error();"
# Debe retornar 0

# Forzar recarga sin cache
$cache = [];  // Limpiar cache en JsonDatabase
```

### Problema 7: "Cannot modify header information"

**Síntomas**: Warning sobre headers ya enviados

**Causa**: Output antes de header() o http_response_code()

**Solución**:
```php
// Buscar cualquier echo, print, o espacio en blanco antes de <?php

// Verificar que archivos no tengan BOM
// Verificar que no haya espacios después de ?>

// Mejor práctica: no cerrar ?>  al final de archivos PHP

## Configuración de Entornos {#configuracion-entornos}

### Entorno Local (XAMPP)

**Requisitos**:
- XAMPP 8.0+
- PHP 8.0+
- MySQL 5.7+ (opcional, puede usar JsonDatabase)

**Instalación**:
```bash
# 1. Clonar/copiar proyecto a
C:\xampp\htdocs\portal-documentos\

# 2. Iniciar Apache y MySQL (opcional) en XAMPP Control Panel

# 3. Crear base de datos (si se usa MySQL)
# Abrir http://localhost/phpmyadmin
# Crear BD: araybust_documentos_local
# charset: utf8mb4_unicode_ci

# 4. Configurar permisos
mkdir uploads data storage
chmod 755 uploads data storage

# 5. Acceder
http://localhost/portal-documentos/
```

**Configuración Automática**:
- `Database::isLocalEnvironment()` detecta XAMPP automáticamente
- Usa BD `araybust_documentos_local`
- User: `root`, Password: (vacío)

### Entorno de Producción (cPanel)

**Requisitos**:
- cPanel con PHP 8.0+
- MySQL database
- SSL certificate (para HTTPS)

**Instalación**:
```bash
# 1. Subir archivos vía FTP/cPanel File Manager a:
~/public_html/

# 2. Crear base de datos en cPanel
# MySQL Databases → Create New Database
# Nombre: araybust_documentos
# Crear usuario: araybust_mcofre
# Asignar usuario a BD con todos los privilegios

# 3. Configurar credenciales en Database.php (ya están)
# La clase detecta automáticamente entorno de producción

# 4. Configurar permisos
chmod 755 uploads
chmod 755 data
chmod 755 storage

# 5. Configurar .htaccess para rewrites
RewriteEngine On
RewriteBase /

# 6. Acceder
https://tudominio.com/
```

**Variables de Entorno**:
```php
// Para mayor seguridad, usar variables de entorno
// En cPanel → PHP Configuration → Manage PHP Variables
// O en .htaccess:
php_value auto_prepend_file "/path/to/env.php"
```

### Variables de Configuración

**Crear** `backend/config/config.php`:
```php
<?php
// Configuración según entorno
define('ENVIRONMENT', getenv('APP_ENV') ?: 'production');

// Base de datos
define('DB_HOST', ENVIRONMENT === 'local' ? 'localhost' : 'localhost');
define('DB_NAME', ENVIRONMENT === 'local' ? 'araybust_documentos_local' : 'araybust_documentos');
define('DB_USER', ENVIRONMENT === 'local' ? 'root' : 'araybust_mcofre');
define('DB_PASS', ENVIRONMENT === 'local' ? '' : 'Mat.FVC965');

// JWT
define('JWT_SECRET', getenv('JWT_SECRET') ?: 'ARA_BUSTAMANTE_2024_default');
define('JWT_EXPIRATION', 86400);  // 24 horas

// Archivos
define('MAX_UPLOAD_SIZE', 20 * 1024 * 1024);  // 20MB
define('ALLOWED_EXTENSIONS', ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'png']);

// Paths
define('UPLOADS_PATH', __DIR__ . '/../../uploads/');
define('DATA_PATH', __DIR__ . '/../../data/');
define('STORAGE_PATH', __DIR__ . '/../../storage/');

// Seguridad
define('ENABLE_RATE_LIMITING', ENVIRONMENT === 'production');
define('ENABLE_CSRF', true);
define('SESSION_LIFETIME', 86400);  // 24 horas

// Debug
define('DEBUG_MODE', ENVIRONMENT !== 'production');
define('LOG_LEVEL', DEBUG_MODE ? 'debug' : 'error');
```

### Testing

**Testing Manual**:
```bash
# Endpoints clave para probar

# 1. Login
curl -X POST http://localhost/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"admin123"}'

# 2. Obtener clientes (con token)
curl -X GET http://localhost/api/clientes \
  -H "Authorization: Bearer <TOKEN>"

# 3. Crear consulta
curl -X POST http://localhost/api/consultas \
  -H "Authorization: Bearer <TOKEN>" \
  -H "Content-Type: application/json" \
  -d '{"asunto":"Test","mensaje":"Prueba","tipo":"tecnica"}'
```

---

## Checklist Pre-Deploy

Antes de desplegar a producción, verificar:

- [ ] Todos los passwords default cambiados
- [ ] `DEBUG_MODE = false`
- [ ] Logs de error no exponen información sensible
- [ ] Certificado SSL configurado (HTTPS)
- [ ] Backups automáticos configurados
- [ ] Límites de upload de archivos apropiados
- [ ] Rate limiting activado en endpoints críticos
- [ ] Headers de seguridad configurados
- [ ] CORS configurado correctamente
- [ ] Permisos de archivos/carpetas correctos (755/644)
- [ ] Base de datos tiene índices apropiados
- [ ] .htaccess protege directorios sensibles
- [ ] Logs de error no son accesibles vía web
- [ ] Variables sensibles en archivo de configuración separado
- [ ] Documentación actualizada

---

## Contacto y Handover

**Información del Sistema**:
- **Versión PHP**: 8.0+
- **Base de Datos**: MySQL 5.7+ o JsonDatabase
- **Servidor Web**: Apache 2.4+
- **Framework**: Ninguno (PHP vanilla)

**Credenciales Default** (cambiar inmediatamente):
- Admin: `admin` / `admin123`
- Cliente demo: `cliente1` / `cliente123`

**Archivos Críticos No Modificar Sin Backup**:
- `backend/config/Auth.php` - Autenticación
- `backend/config/Database.php` - Conexión BD
- `api/index.php` - Definición de rutas
- `data/*.json` - Datos si se usa JsonDatabase

**Logs Importantes**:
- `/xampp/apache/logs/error.log` (local)
- `~/public_html/error_log` (cPanel)
- `storage/security/security.log`

**Respaldos**:
- Hacer backup completo antes de cambios mayores
- Incluir: BD, uploads/, data/, código fuente
- Frecuencia recomendada: Diario

---

## Recursos de Aprendizaje

**PHP**:
- [PHP.net Manual](https://www.php.net/manual/es/)
- [PHP The Right Way](https://phptherightway.com/)

**JWT**:
- [JWT.io](https://jwt.io/)
- [RFC 7519](https://tools.ietf.org/html/rfc7519)

**Seguridad**:
- [OWASP Top 10](https://owasp.org/www-project-top-ten/)
- [PHP Security Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/PHP_Configuration_Cheat_Sheet.html)

**MySQL**:
- [MySQL Documentation](https://dev.mysql.com/doc/)

---

**Última Actualización**: 2024
**Versión del Sistema**: 1.0
**Mantenido por**: [Tu nombre/empresa]

---

## Notas Finales

Este sistema fue diseñado con simplicidad y seguridad en mente. No utiliza frameworks externos para mantener el código lo más directo y comprensible posible. Toda la lógica está bien comentada en el código fuente.

La arquitectura dual (MySQL/JSON) permite flexibilidad máxima en diferentes entornos de deploy. El sistema de autenticación JWT + sesiones PHP proporciona seguridad robusta sin complejidad innecesaria.

Para cualquier duda, revisar primero los comentarios en el código fuente - cada función está documentada explicando qué hace, qué parámetros recibe, qué retorna, y cómo se relaciona con otras partes del sistema.

**¡Éxito con el mantenimiento del proyecto!** 