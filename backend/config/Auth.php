<?php
//auth.php
// Auth: Sistema de autenticación y autorización basado en Json Webs Tokens y sesiones PHP
// Maneja login, registro, validación de tokens y permisos
// Convive con User.php, Cliente.php, Security.php y todos los controladores que requieren autenticación
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Cliente.php';
require_once __DIR__ . '/Security.php';

class Auth {
    private $secretKey;
    private $userModel;
    private $clienteModel;

    // __construct: Inicializa el sistema de autenticación
    // Genera la clave secreta para firmar tokens JWT usando SHA-256
    // Instancia modelos User y Cliente para operaciones de base de datos
    // Llama a Security::startSecureSession() para configurar sesión segura con cookies HttpOnly
    public function __construct() {
        // Genera hash SHA-256 para firmar tokens JWT
        // IMPORTANTE: En producción, configurar JWT_SECRET en variables de entorno
        $envSecret = getenv('JWT_SECRET') ?: ($_ENV['JWT_SECRET'] ?? null);
        $secretBase = $envSecret ?: 'ARA_BUSTAMANTE_2024_development_only';
        $this->secretKey = hash('sha256', $secretBase);
        
        // Log warning si no hay secret configurado (solo en desarrollo)
        if (!$envSecret && error_reporting() > 0) {
            error_log('[SECURITY WARNING] JWT_SECRET not configured. Using development fallback.');
        }
        $this->userModel = new User();
        $this->clienteModel = new Cliente();

        // Inicia sesión PHP segura con configuración de cookies
        // Security::startSecureSession() configura HttpOnly, Secure, SameSite
        Security::startSecureSession();
    }

    // login: Autentica un usuario con username y password
    // Recibe credenciales y opcionalmente un token CSRF
    // Valida CSRF, sanitiza inputs, busca usuario en BD con User::findByUsername()
    // Verifica password con User::verifyPassword() que compara con bcrypt hash
    // Para usuarios cliente, enriquece datos llamando a Cliente::findByUserId()
    // Crea sesión PHP y llama a generateToken() para crear JWT
    // Registra eventos de seguridad con Security::logSecurityEvent()
    // Retorna token JWT y datos sanitizados del usuario o error
    public function login($username, $password, $csrfToken = null) {
        // Valida token CSRF si se proporciona para prevenir ataques CSRF
        if ($csrfToken && !Security::validateCSRF($csrfToken)) {
            Security::logSecurityEvent('csrf_validation_failed', [
                'username' => $username,
                'action' => 'login'
            ], 'warning');
            return ['error' => 'Token de seguridad inválido'];
        }

        // Rate limiting activado para prevenir ataques de fuerza bruta
        // Limita intentos de login a 5 cada 15 minutos por IP
        $clientIP = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        if (!Security::rateLimitCheck("login_$clientIP", 5, 900)) {
            Security::logSecurityEvent('rate_limit_exceeded', [
                'username' => $username,
                'ip' => $clientIP
            ], 'warning');
            return ['error' => 'Demasiados intentos de login. Intenta en 15 minutos.'];
        }

        // Sanitiza input con htmlspecialchars para prevenir XSS
        $username = Security::sanitizeInput($username);

        // Busca usuario en BD por username usando el modelo User
        $user = $this->userModel->findByUsername($username);

        // Verifica: usuario existe, está activo y password coincide con hash bcrypt
        if ($user && $user['is_active'] && $this->userModel->verifyPassword($user, $password)) {
            // Registra login exitoso en el log de seguridad
            Security::logSecurityEvent('login_success', [
                'username' => $username,
                'role' => $user['role']
            ], 'info');

            // Si el usuario es cliente, enriquece datos con información de la tabla clientes
            // Llama a Cliente::findByUserId() para obtener razon_social, rut_empresa, etc.
            if ($user['role'] === 'cliente') {
                $cliente = $this->clienteModel->findByUserId($user['id']);
                if ($cliente) {
                    $user['cliente_id'] = $cliente['id'];
                    $user['razon_social'] = $cliente['razon_social'];
                    $user['rut_empresa'] = $cliente['rut_empresa'];
                    $user['email'] = $cliente['email'] ?? $user['email'];
                }
            }

            // Crea sesión PHP con datos esenciales del usuario
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['login_time'] = time();

            // Genera token JWT llamando a generateToken() y sanitiza datos del usuario
            // sanitizeUser() elimina el password del array antes de retornarlo
            return [
                'token' => $this->generateToken($user),
                'user' => $this->sanitizeUser($user)
            ];
        } else {
            // Registra intento fallido de login en el log de seguridad
            Security::logSecurityEvent('login_failed', [
                'username' => $username
            ], 'warning');
            return ['error' => 'Credenciales inválidas'];
        }
    }

    // register: Registra un nuevo usuario cliente en el sistema
    // Recibe array con datos del usuario y opcionalmente token CSRF
    // Valida CSRF, sanitiza datos, valida formato de email, password y RUT
    // Crea primero el usuario llamando a User::create() con rol 'cliente'
    // Luego crea el perfil de cliente llamando a Cliente::create()
    // Si cualquier paso falla, retorna error (transacción manual)
    // Registra evento de seguridad y retorna success o error
    public function register($userData, $csrfToken = null) {
        try {
            // Valida token CSRF para prevenir registros maliciosos
            if ($csrfToken && !Security::validateCSRF($csrfToken)) {
                Security::logSecurityEvent('csrf_validation_failed', [
                    'username' => $userData['username'] ?? 'unknown',
                    'action' => 'register'
                ], 'warning');
                return ['error' => 'Token de seguridad inválido'];
            }

            // Sanitiza todo el array recursivamente con htmlspecialchars
            $userData = Security::sanitizeInput($userData);

            // Valida formato de email con filter_var(FILTER_VALIDATE_EMAIL)
            if (!Security::validateEmail($userData['email'])) {
                return ['error' => 'Email inválido'];
            }

            // Valida contraseña: mínimo 8 caracteres, mayúscula, minúscula y número
            if (!Security::validatePassword($userData['password'])) {
                return ['error' => 'La contraseña debe tener al menos 8 caracteres, una mayúscula, una minúscula y un número'];
            }

            // Valida formato RUT chileno (patrón: 99999999-9)
            if (!Security::validateRUT($userData['rut_empresa'])) {
                return ['error' => 'RUT de empresa inválido'];
            }

            // Rate limiting comentado (limitaría registros a 3 por hora por IP)
            // $clientIP = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            // if (!Security::rateLimitCheck("register_$clientIP", 3, 3600)) {
            //     Security::logSecurityEvent('rate_limit_exceeded', [
            //         'action' => 'register',
            //         'ip' => $clientIP
            //     ], 'warning');
            //     return ['error' => 'Demasiados intentos de registro. Intenta en 1 hora.'];
            // }

            // Crea usuario en tabla usuarios con User::create()
            // El password será hasheado con bcrypt por el modelo User
            $userId = $this->userModel->create([
                'username' => $userData['username'],
                'password' => $userData['password'],
                'email' => $userData['email'],
                'role' => 'cliente',
                'debe_cambiar_password' => false  // No forzar cambio porque el usuario eligió su propia contraseña
            ]);

            // Si falla creación de usuario (ya existe o error BD), retorna error
            if (!$userId) {
                return ['error' => 'Error al crear usuario o usuario ya existe'];
            }

            // Crea perfil de cliente en tabla clientes con Cliente::create()
            // Vincula el cliente al usuario recién creado mediante user_id
            $clienteId = $this->clienteModel->create([
                'user_id' => $userId,
                'razon_social' => $userData['razon_social'],
                'rut_empresa' => $userData['rut_empresa'],
                'email' => $userData['email']
            ]);

            // Si falla creación de perfil cliente, retorna error
            // Nota: el usuario ya fue creado, idealmente debería hacer rollback
            if ($clienteId === false) {
                return ['error' => 'Error al crear perfil de cliente'];
            }

            // Registra registro exitoso en el log de seguridad
            Security::logSecurityEvent('register_success', [
                'username' => $userData['username'],
                'email' => $userData['email']
            ], 'info');

            return ['success' => true];

        } catch (Exception $e) {
            // Captura cualquier excepción no manejada y la registra
            Security::logSecurityEvent('register_error', [
                'error' => $e->getMessage()
            ], 'error');
            return ['error' => 'Error interno del servidor'];
        }
    }

    // generateToken: Genera un token JWT (JSON Web Token) para el usuario autenticado
    // Recibe array con datos del usuario (id, username, role, cliente_id)
    // Crea header JWT con tipo y algoritmo (HS256)
    // Crea payload con datos del usuario y expiración de 24 horas
    // Firma el token con HMAC-SHA256 usando $this->secretKey
    // Usa base64url encoding (reemplaza +/= por -_)
    // Retorna token en formato: header.payload.signature
    // Es llamado por login() después de autenticar exitosamente
    public function generateToken($user) {
        // Header estándar JWT: tipo de token y algoritmo de firma
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);

        // Payload con datos del usuario y tiempo de expiración
        // exp se calcula como timestamp actual + 24 horas
        $payload = json_encode([
            'user_id' => $user['id'],
            'username' => $user['username'],
            'role' => $user['role'],
            'cliente_id' => $user['cliente_id'] ?? null,
            'exp' => time() + (24 * 60 * 60) // 24 horas
        ]);

        // Codifica header en base64url (formato JWT)
        $base64Header = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        // Codifica payload en base64url
        $base64Payload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));

        // Genera firma HMAC-SHA256 del header.payload usando secretKey
        // El tercer parámetro true retorna bytes raw en lugar de hex
        $signature = hash_hmac('sha256', $base64Header . "." . $base64Payload, $this->secretKey, true);
        // Codifica firma en base64url
        $base64Signature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));

        // Retorna token completo en formato JWT: header.payload.signature
        return $base64Header . "." . $base64Payload . "." . $base64Signature;
    }

    // validateToken: Valida un token JWT y retorna el payload si es válido
    // Recibe token string en formato header.payload.signature
    // Verifica que tenga 3 partes separadas por puntos
    // Decodifica payload y verifica que no haya expirado (exp > tiempo actual)
    // Recalcula la firma y la compara con la firma del token usando hash_equals
    // Retorna payload array si el token es válido, false si es inválido o expirado
    // Es llamado por requireAuth() y requireAdmin() para verificar autenticación
    public function validateToken($token) {
        try {
            // Separa token en sus 3 componentes: header, payload, signature
            $parts = explode('.', $token);
            if (count($parts) !== 3) return false;

            // Decodifica payload de base64url a JSON y luego a array
            $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[1])), true);

            // Verifica que el token no haya expirado comparando exp con timestamp actual
            if ($payload['exp'] < time()) return false;

            // Recalcula la firma usando header.payload y secretKey
            $expectedSignature = hash_hmac('sha256', $parts[0] . "." . $parts[1], $this->secretKey, true);
            // Decodifica la firma del token
            $actualSignature = base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[2]));

            // Compara firmas usando hash_equals para prevenir timing attacks
            if (!hash_equals($expectedSignature, $actualSignature)) return false;

            // Token válido, retorna payload con datos del usuario
            return $payload;
        } catch (Exception $e) {
            // Cualquier error en decodificación o parsing retorna false
            return false;
        }
    }

    // getAuthHeaders: Extrae el token JWT de los headers HTTP de la solicitud
    // Intenta múltiples métodos para máxima compatibilidad con diferentes servidores
    // Busca en: Authorization, X-Authorization, X-Access-Token headers
    // También busca en $_SERVER variables y query string (?token=...)
    // Remueve el prefijo 'Bearer ' si está presente
    // Retorna el token string o null si no se encuentra
    // Es llamado por requireAuth() para obtener el token antes de validarlo
    public function getAuthHeaders() {
        // Método 1: getallheaders() si está disponible (no en todos los servidores)
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            // Header estándar: Authorization: Bearer <token>
            if (isset($headers['Authorization'])) {
                return str_replace('Bearer ', '', $headers['Authorization']);
            }
            // Header alternativo: X-Authorization
            if (isset($headers['X-Authorization'])) {
                return str_replace('Bearer ', '', $headers['X-Authorization']);
            }
            // Header alternativo: X-Access-Token
            if (isset($headers['X-Access-Token'])) {
                return $headers['X-Access-Token'];
            }
        }

        // Método 2: $_SERVER variables (más compatible con diferentes configuraciones)
        if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            return str_replace('Bearer ', '', $_SERVER['HTTP_AUTHORIZATION']);
        }

        // Método 3: Headers alternativos en $_SERVER
        if (isset($_SERVER['HTTP_X_AUTHORIZATION'])) {
            return str_replace('Bearer ', '', $_SERVER['HTTP_X_AUTHORIZATION']);
        }

        if (isset($_SERVER['HTTP_X_ACCESS_TOKEN'])) {
            return $_SERVER['HTTP_X_ACCESS_TOKEN'];
        }

        // Método 4: Buscar en array de posibles nombres de headers
        // Útil para servidores con reescrituras de URL o proxies
        $authHeaders = [
            'HTTP_AUTHORIZATION',
            'REDIRECT_HTTP_AUTHORIZATION',
            'PHP_AUTH_DIGEST',
            'PHP_AUTH_USER',
            'REDIRECT_HTTP_X_AUTHORIZATION'
        ];

        foreach ($authHeaders as $header) {
            if (isset($_SERVER[$header]) && !empty($_SERVER[$header])) {
                $value = $_SERVER[$header];
                // Si tiene prefijo 'Bearer ', lo remueve
                if (strpos($value, 'Bearer ') === 0) {
                    return substr($value, 7);
                }
                return $value;
            }
        }

        // Método 5: Para descarga directa de archivos, buscar token en query string
        // Usado cuando no es posible enviar headers (ej: <a href="?token=...">)
        if (isset($_GET['token'])) {
            return $_GET['token'];
        }

        return null;
    }

    // sanitizeUser: Limpia datos del usuario antes de retornarlos al cliente
    // Elimina el campo password por seguridad (nunca enviar hashes a frontend)
    // Asegura que el campo debe_cambiar_password exista para compatibilidad
    // Retorna array con datos seguros del usuario
    // Es llamado por login() antes de enviar datos del usuario al frontend
    private function sanitizeUser($user) {
        // Elimina password hash del array (nunca exponer al cliente)
        unset($user['password']);
        // Asegura que campo debe_cambiar_password exista (usuarios antiguos pueden no tenerlo)
        if (!isset($user['debe_cambiar_password'])) {
            $user['debe_cambiar_password'] = false;
        }
        return $user;
    }

    // requireAuth: Middleware de autenticación - requiere token JWT válido
    // Extrae token llamando a getAuthHeaders()
    // Valida token llamando a validateToken()
    // Si no hay token o es inválido, retorna 401 Unauthorized y termina ejecución
    // Si token es válido, retorna payload con datos del usuario (user_id, role, etc.)
    // Es llamado por todos los controladores que requieren autenticación
    public function requireAuth() {
        // Intenta extraer token JWT de headers HTTP
        $token = $this->getAuthHeaders();
        if (!$token) {
            http_response_code(401);
            echo json_encode(['error' => 'Token de acceso requerido']);
            exit;
        }

        // Valida el token JWT (firma, expiración, estructura)
        $userData = $this->validateToken($token);
        if (!$userData) {
            http_response_code(401);
            echo json_encode(['error' => 'Token inválido']);
            exit;
        }

        // Token válido, retorna datos del usuario del payload
        return $userData;
    }

    // requireAdmin: Middleware de autorización - requiere rol admin
    // Primero llama a requireAuth() para validar autenticación
    // Luego verifica que el rol del usuario sea 'admin'
    // Si no es admin, retorna 403 Forbidden y registra intento no autorizado
    // Si es admin, retorna payload del usuario
    // Es llamado por controladores administrativos (ClientesController, etc.)
    public function requireAdmin() {
        // Valida autenticación primero (puede terminar con exit si falla)
        $userData = $this->requireAuth();

        // Verifica que el usuario tenga rol admin
        if ($userData['role'] !== 'admin') {
            // Registra intento de acceso no autorizado en log de seguridad
            Security::logSecurityEvent('unauthorized_admin_access', [
                'user_id' => $userData['user_id'] ?? 'unknown',
                'role' => $userData['role'] ?? 'unknown'
            ], 'warning');

            http_response_code(403);
            echo json_encode(['error' => 'Acceso denegado. Solo administradores.']);
            exit;
        }

        // Usuario es admin, retorna datos
        return $userData;
    }

    // logout: Cierra sesión del usuario actual
    // Registra evento de logout en log de seguridad
    // Destruye sesión PHP con session_destroy()
    // Limpia cookie de sesión del navegador
    // Retorna success true
    // Es llamado por AuthController::logout()
    public function logout() {
        // Registra logout en log de seguridad si hay sesión activa
        if (isset($_SESSION['user_id'])) {
            Security::logSecurityEvent('logout', [
                'user_id' => $_SESSION['user_id']
            ], 'info');
        }

        // Destruye todas las variables de sesión
        session_destroy();

        // Elimina cookie de sesión del navegador estableciendo fecha pasada
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }

        return ['success' => true];
    }

    // checkSessionTimeout: Verifica si la sesión ha expirado por inactividad
    // Recibe tiempo máximo de vida de sesión en segundos (default 3600 = 1 hora)
    // Compara tiempo de login con tiempo actual
    // Si excede el máximo, llama a logout() automáticamente
    // Retorna true si sesión válida, false si expiró
    // Puede ser llamado periódicamente para forzar re-autenticación
    public function checkSessionTimeout($maxLifetime = 3600) {
        if (isset($_SESSION['login_time'])) {
            // Calcula tiempo transcurrido desde login
            if (time() - $_SESSION['login_time'] > $maxLifetime) {
                // Registra timeout en log de seguridad
                Security::logSecurityEvent('session_timeout', [
                    'user_id' => $_SESSION['user_id'] ?? 'unknown'
                ], 'info');

                // Cierra sesión automáticamente
                $this->logout();
                return false;
            }
        }
        return true;
    }

    // getCSRFToken: Genera y retorna token CSRF para formularios
    // Delega a Security::generateCSRF() que crea token aleatorio de 64 bytes
    // El token se almacena en $_SESSION para validación posterior
    // Retorna string del token
    // Es llamado al renderizar formularios HTML que necesitan protección CSRF
    public function getCSRFToken() {
        return Security::generateCSRF();
    }

    // isLoggedIn: Verifica si hay una sesión activa
    // Chequea existencia de user_id y user_role en $_SESSION
    // Retorna boolean
    // Helper simple para vistas y lógica condicional
    public function isLoggedIn() {
        return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
    }

    // isAdmin: Verifica si el usuario actual es administrador
    // Primero verifica que haya sesión activa con isLoggedIn()
    // Luego verifica que el rol sea 'admin'
    // Retorna boolean
    // Helper para mostrar/ocultar elementos de UI administrativos
    public function isAdmin() {
        return $this->isLoggedIn() && $_SESSION['user_role'] === 'admin';
    }

    // getCurrentUserId: Obtiene ID del usuario de la sesión actual
    // Retorna user_id si existe sesión, null si no
    // Helper para obtener ID del usuario logueado
    public function getCurrentUserId() {
        return $_SESSION['user_id'] ?? null;
    }

    // getCurrentUserRole: Obtiene rol del usuario de la sesión actual
    // Retorna 'admin' o 'cliente' si existe sesión, null si no
    // Helper para lógica condicional basada en rol
    public function getCurrentUserRole() {
        return $_SESSION['user_role'] ?? null;
    }
}

?>