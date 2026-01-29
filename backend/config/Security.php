<?php
//security.php
// Security: Utilidades de seguridad para el sistema
// Maneja sesiones seguras, tokens CSRF, sanitización de inputs, validaciones
// Logging de eventos de seguridad y rate limiting
// Es usado por Auth, controladores y modelos para operaciones seguras
class Security {

    // startSecureSession: Inicia sesión PHP con configuración de seguridad máxima
    // Configura cookies HttpOnly (no accesibles desde JavaScript)
    // Configura Secure flag si estamos en HTTPS
    // Configura SameSite para prevenir CSRF
    // Regenera session ID cada 30 minutos para prevenir session fixation
    // Es llamado por Auth::__construct() al iniciar el sistema
    public static function startSecureSession() {
        // Solo configura si no hay sesión activa (evita warning)
        if (session_status() === PHP_SESSION_NONE) {
            // Detecta si estamos en HTTPS verificando múltiples indicadores
            $isHTTPS = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
            $isForwardedHTTPS = !empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https';
            $isCloudflareHTTPS = !empty($_SERVER['HTTP_CF_VISITOR']) && strpos($_SERVER['HTTP_CF_VISITOR'], 'https') !== false;

            $useSecure = $isHTTPS || $isForwardedHTTPS || $isCloudflareHTTPS;

            // HttpOnly previene acceso desde JavaScript (protección XSS)
            ini_set('session.cookie_httponly', 1);
            // Secure envía cookie solo en HTTPS (si disponible)
            ini_set('session.cookie_secure', $useSecure ? 1 : 0);
            // Strict mode rechaza session IDs no inicializados por el servidor
            ini_set('session.use_strict_mode', 1);

            // SameSite previene envío de cookie en requests cross-site (protección CSRF)
            // Usar 'Lax' en todos los entornos para permitir redirects dentro del mismo sitio
            ini_set('session.cookie_samesite', 'Lax');

            // Configura dominio de cookie para producción
            if (isset($_SERVER['HTTP_HOST'])) {
                $domain = $_SERVER['HTTP_HOST'];
                // En producción, prefija con punto para incluir subdominios
                if (strpos($domain, 'localhost') === false && strpos($domain, '127.0.0.1') === false) {
                    ini_set('session.cookie_domain', '.' . $domain);
                }
            }

            // Inicia la sesión PHP
            session_start();
        }

        // Regenera session ID cada 30 minutos para prevenir session fixation
        if (!isset($_SESSION['last_regeneration'])) {
            $_SESSION['last_regeneration'] = time();
        } elseif (time() - $_SESSION['last_regeneration'] > 1800) {
            session_regenerate_id(true);
            $_SESSION['last_regeneration'] = time();
        }
    }

    // validateCSRF: Valida token CSRF contra el almacenado en sesión
    // Usa hash_equals para prevenir timing attacks
    // Retorna true si tokens coinciden, false si no
    // Es llamado por Auth::login() y Auth::register() para prevenir CSRF
    public static function validateCSRF($token) {
        return isset($_SESSION['csrf_token']) &&
               hash_equals($_SESSION['csrf_token'], $token);
    }

    // generateCSRF: Genera token CSRF aleatorio de 64 bytes
    // Usa random_bytes() para generación criptográficamente segura
    // Almacena en $_SESSION y retorna para incluir en formularios
    // Es llamado por Auth::getCSRFToken() al renderizar formularios
    public static function generateCSRF() {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        return $_SESSION['csrf_token'];
    }

    // sanitizeInput: Sanitiza input del usuario para prevenir XSS
    // Aplica htmlspecialchars recursivamente si es array
    // Usa ENT_QUOTES para escapar comillas simples y dobles
    // Hace trim() para eliminar espacios en blanco
    // Es llamado por Auth y controladores antes de procesar inputs
    public static function sanitizeInput($input) {
        if (is_array($input)) {
            return array_map([self::class, 'sanitizeInput'], $input);
        }
        return htmlspecialchars(trim($input), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    // validatePassword: Valida fortaleza de contraseña
    // Requiere mínimo 8 caracteres, una mayúscula, una minúscula y un número
    // Permite caracteres especiales opcionales
    // Retorna true si cumple requisitos, false si no
    // Es llamado por Auth::register() al crear usuarios
    public static function validatePassword($password) {
        // Regex: al menos una minúscula, una mayúscula, un dígito, mínimo 8 caracteres
        return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)[a-zA-Z\d@$!%*?&]{8,}$/', $password);
    }

    // validateEmail: Valida formato de email
    // Usa filter_var con FILTER_VALIDATE_EMAIL de PHP
    // Retorna true si es email válido, false si no
    // Es llamado por Auth::register() al validar registro
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    // validateRUT: Valida formato de RUT chileno
    // Formato esperado: 99999999-9 (8 dígitos, guión, dígito verificador)
    // No valida dígito verificador, solo formato
    // Retorna true si formato es válido, false si no
    // Es llamado por Auth::register() al validar RUT de empresa
    public static function validateRUT($rut) {
        // Limpia caracteres que no sean dígitos, K o guión
        $rut = preg_replace('/[^0-9kK\-]/', '', $rut);
        // Valida formato: 1-8 dígitos, guión, dígito o K
        return preg_match('/^\d{1,8}-[\dkK]$/', $rut);
    }

    public static function rateLimitCheck($identifier, $maxAttempts = 5, $timeWindow = 900) {
        $file = __DIR__ . '/../../storage/security/rate_limit.json';
        $data = [];

        if (file_exists($file)) {
            $data = json_decode(file_get_contents($file), true) ?: [];
        }

        $now = time();
        $key = md5($identifier);

        // Limpiar intentos expirados
        if (isset($data[$key])) {
            $data[$key] = array_filter($data[$key], function($timestamp) use ($now, $timeWindow) {
                return ($now - $timestamp) < $timeWindow;
            });
        }

        // Verificar límite
        $attempts = count($data[$key] ?? []);
        if ($attempts >= $maxAttempts) {
            return false;
        }

        // Registrar intento
        $data[$key][] = $now;

        // Guardar datos
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0777, true);
        }
        file_put_contents($file, json_encode($data));

        return true;
    }

    public static function logSecurityEvent($type, $details, $severity = 'info') {
        $logFile = __DIR__ . '/../../storage/security/security.log';

        $entry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'type' => $type,
            'severity' => $severity,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'details' => $details
        ];

        if (!is_dir(dirname($logFile))) {
            mkdir(dirname($logFile), 0777, true);
        }

        file_put_contents($logFile, json_encode($entry) . "\n", FILE_APPEND | LOCK_EX);
    }

    public static function checkPermission($userRole, $requiredRole) {
        $roles = ['cliente' => 1, 'admin' => 2];

        $userLevel = $roles[$userRole] ?? 0;
        $requiredLevel = $roles[$requiredRole] ?? 0;

        return $userLevel >= $requiredLevel;
    }
}

?>