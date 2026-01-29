<?php

// AuthController: Controlador de API para endpoints de autenticación
// Maneja login, registro, logout, cambio de password
// Es el punto de entrada para peticiones a /api/auth/*
// Delega lógica de negocio a Auth.php
// Valida métodos HTTP, parsea JSON, retorna respuestas JSON
// Registra errores con error_log para debugging
require_once __DIR__ . '/../config/Auth.php';

class AuthController {
    private $auth;

    // __construct: Inicializa instancia de Auth para manejar lógica de autenticación
    // Auth se instancia aquí y se usa en todos los métodos del controlador
    public function __construct() {
        $this->auth = new Auth();
    }

    // login: Endpoint POST /api/auth/login
    // Recibe username y password en JSON body
    // Opcionalmente valida CSRF token
    // Llama a Auth::login() para validar credenciales y generar JWT
    // Retorna token JWT y datos del usuario si exitoso
    // Retorna 401 si credenciales inválidas, 400 si faltan campos, 500 si error interno
    // Es llamado desde el frontend (assets/js/app.js) en el formulario de login
    public function login() {
        try {
            // Valida que sea request POST
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['error' => 'Solo se permite método POST']);
                return;
            }

            // Lee body raw y lo parsea como JSON
            $rawInput = file_get_contents('php://input');
            error_log("Auth login - Raw input: " . $rawInput);

            $input = json_decode($rawInput, true);
            error_log("Auth login - Decoded input: " . print_r($input, true));

            // Extrae credenciales del input
            $username = $input['username'] ?? '';
            $password = $input['password'] ?? '';
            $csrfToken = $input['csrf_token'] ?? null;

            error_log("Auth login - Username: $username, Password length: " . strlen($password));

        // Valida que campos requeridos no estén vacíos
        if (empty($username) || empty($password)) {
            http_response_code(400);
            echo json_encode(['error' => 'Username y password son requeridos']);
            return;
        }

        // Delega autenticación a Auth::login() que valida, genera JWT y crea sesión
        $result = $this->auth->login($username, $password, $csrfToken);

        // Si Auth retorna error, responde 401 Unauthorized
        if (isset($result['error'])) {
            http_response_code(401);
            echo json_encode($result);
        } else {
            // Login exitoso, retorna token JWT y datos de usuario
            echo json_encode([
                'success' => true,
                'token' => $result['token'],
                'user' => $result['user'],
                'message' => 'Login exitoso'
            ]);
        }

        } catch (Exception $e) {
            // Captura errores inesperados y los registra
            error_log("Auth login exception: " . $e->getMessage());
            error_log("Auth login stack trace: " . $e->getTraceAsString());
            http_response_code(500);
            echo json_encode([
                'error' => 'Error interno del servidor',
                'debug_message' => $e->getMessage(),
                'debug_file' => $e->getFile(),
                'debug_line' => $e->getLine()
            ]);
        }

    }

    // register: Endpoint POST /api/auth/register
    // Registra nuevo usuario cliente en el sistema
    // Valida campos requeridos: username, password, email, razon_social, rut_empresa
    // Llama a Auth::register() que crea usuario y perfil cliente
    // Auth::register() valida formato de email, password (8+ chars, may/min/num) y RUT
    // Retorna success si se crea correctamente, error si falla o datos duplicados
    // Es llamado desde formulario de registro en frontend
    public function register() {
        try {
            // Valida método HTTP POST
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['error' => 'Solo se permite método POST']);
                return;
            }

            // Lee y parsea JSON body
            $rawInput = file_get_contents('php://input');
            error_log("Raw input received: " . $rawInput);

            $input = json_decode($rawInput, true);
            error_log("Decoded input: " . print_r($input, true));

            if ($input === null) {
                http_response_code(400);
                echo json_encode(['error' => 'JSON inválido']);
                return;
            }

            $csrfToken = $input['csrf_token'] ?? null;

            // Valida que todos los campos requeridos estén presentes
            $required = ['username', 'password', 'email', 'razon_social', 'rut_empresa'];
            foreach ($required as $field) {
                if (empty($input[$field])) {
                    http_response_code(400);
                    echo json_encode(['error' => "El campo {$field} es requerido"]);
                    return;
                }
            }

            // Delega registro a Auth que crea user + cliente transaccionalmente
            $result = $this->auth->register($input, $csrfToken);

            if (isset($result['error'])) {
                http_response_code(400);
                echo json_encode($result);
            } else {
                echo json_encode([
                    'success' => true,
                    'message' => 'Usuario registrado exitosamente'
                ]);
            }

        } catch (Exception $e) {
            error_log("AuthController register error: " . $e->getMessage());

            // Si es un error específico de duplicado, mostrarlo
            if (strpos($e->getMessage(), 'ya existe') !== false ||
                strpos($e->getMessage(), 'already exists') !== false ||
                strpos($e->getMessage(), 'ya está registrado') !== false) {
                http_response_code(400);
                echo json_encode(['error' => $e->getMessage()]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Error del servidor']);
            }
        }
    }

    public function logout() {
        $result = $this->auth->logout();
        echo json_encode($result);
    }

    public function getCSRF() {
        echo json_encode([
            'csrf_token' => $this->auth->getCSRFToken()
        ]);
    }

    public function getSessionToken() {
        try {
            // Validar token JWT enviado en headers (no usar sesión PHP)
            $userData = $this->auth->requireAuth();

            require_once __DIR__ . '/../models/User.php';
            require_once __DIR__ . '/../models/Cliente.php';

            $userModel = new User();
            // Obtener datos frescos del usuario desde la BD usando el user_id del token
            $user = $userModel->findById($userData['user_id']);

            if (!$user || !$user['is_active']) {
                http_response_code(401);
                echo json_encode(['error' => 'Usuario inválido o inactivo']);
                return;
            }

            // Actualizar sesión PHP con el usuario correcto del token
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['login_time'] = time();

            // Si es cliente, agregar datos del cliente
            if ($user['role'] === 'cliente') {
                $clienteModel = new Cliente();
                $cliente = $clienteModel->findByUserId($user['id']);
                if ($cliente) {
                    $user['cliente_id'] = $cliente['id'];
                    $user['razon_social'] = $cliente['razon_social'];
                    $user['rut_empresa'] = $cliente['rut_empresa'];
                    $user['email'] = $cliente['email'] ?? $user['email'];
                }
            }

            // Generar token fresco con datos actualizados
            $token = $this->auth->generateToken($user);

            // Limpiar información sensible
            unset($user['password']);

            echo json_encode([
                'success' => true,
                'token' => $token,
                'user' => $user
            ]);

        } catch (Exception $e) {
            error_log("getSessionToken error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno del servidor']);
        }
    }

    public function cambiarPassword() {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['error' => 'Solo se permite método POST']);
                return;
            }

            // Verificar autenticación mediante token
            $headers = function_exists('getallheaders') ? getallheaders() : [];
            $authHeader = $headers['Authorization'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? '';

            if (strpos($authHeader, 'Bearer ') !== 0) {
                http_response_code(401);
                echo json_encode(['error' => 'Token de autorización requerido']);
                return;
            }

            $token = substr($authHeader, 7);
            $tokenData = $this->auth->validateToken($token);

            if (!$tokenData) {
                http_response_code(401);
                echo json_encode(['error' => 'Token inválido o expirado']);
                return;
            }

            // Obtener datos del request
            $rawInput = file_get_contents('php://input');
            $input = json_decode($rawInput, true);

            if ($input === null) {
                http_response_code(400);
                echo json_encode(['error' => 'JSON inválido']);
                return;
            }

            $passwordActual = $input['password_actual'] ?? '';
            $passwordNueva = $input['password_nueva'] ?? '';

            if (empty($passwordActual) || empty($passwordNueva)) {
                http_response_code(400);
                echo json_encode(['error' => 'Se requieren la contraseña actual y la nueva contraseña']);
                return;
            }

            // Validar longitud de la nueva contraseña
            if (strlen($passwordNueva) < 6) {
                http_response_code(400);
                echo json_encode(['error' => 'La nueva contraseña debe tener al menos 6 caracteres']);
                return;
            }

            // Cambiar contraseña usando el modelo User
            require_once __DIR__ . '/../models/User.php';
            $userModel = new User();

            $resultado = $userModel->cambiarPassword($tokenData['user_id'], $passwordActual, $passwordNueva);

            if ($resultado) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Contraseña cambiada exitosamente'
                ]);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'No se pudo cambiar la contraseña']);
            }

        } catch (Exception $e) {
            error_log("cambiarPassword error: " . $e->getMessage());
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    public function debugHeaders() {
        $debug = [
            'timestamp' => date('Y-m-d H:i:s'),
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'NO METHOD',
            'uri' => $_SERVER['REQUEST_URI'] ?? 'NO URI',
            'headers' => [],
            'server_vars' => [],
            'session' => []
        ];

        // Capturar headers
        if (function_exists('getallheaders')) {
            $debug['headers'] = getallheaders();
        }

        // Capturar variables $_SERVER relacionadas con auth
        $authVars = [
            'HTTP_AUTHORIZATION',
            'HTTP_X_AUTHORIZATION',
            'HTTP_X_ACCESS_TOKEN',
            'REDIRECT_HTTP_AUTHORIZATION',
            'REDIRECT_HTTP_X_AUTHORIZATION',
            'PHP_AUTH_DIGEST',
            'PHP_AUTH_USER',
            'REMOTE_USER'
        ];

        foreach ($authVars as $var) {
            if (isset($_SERVER[$var])) {
                $debug['server_vars'][$var] = $_SERVER[$var];
            }
        }

        // Capturar info de sesión (sin datos sensibles)
        if (session_status() === PHP_SESSION_ACTIVE) {
            $debug['session'] = [
                'session_id' => session_id(),
                'user_id' => $_SESSION['user_id'] ?? 'NO USER ID',
                'user_role' => $_SESSION['user_role'] ?? 'NO ROLE',
                'login_time' => $_SESSION['login_time'] ?? 'NO LOGIN TIME'
            ];
        }

        // Test del método getAuthHeaders
        $debug['token_result'] = $this->auth->getAuthHeaders();

        echo json_encode($debug, JSON_PRETTY_PRINT);
    }
}