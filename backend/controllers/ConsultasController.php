<?php

require_once __DIR__ . '/../config/Auth.php';
require_once __DIR__ . '/../models/Consulta.php';
require_once __DIR__ . '/../models/Cliente.php';
require_once __DIR__ . '/../models/ConsultaMensaje.php';
require_once __DIR__ . '/../models/User.php';

class ConsultasController {
    private $auth;
    private $consultaModel;
    private $mensajeModel;

    public function __construct() {
        $this->auth = new Auth();
        $this->consultaModel = new Consulta();
        $this->mensajeModel = new ConsultaMensaje();
    }

    public function crear() {
        try {
            $userData = $this->auth->requireAuth();

            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['error' => 'Solo se permite método POST']);
                return;
            }

            $input = json_decode(file_get_contents('php://input'), true);

            if (!isset($input['asunto']) || !isset($input['mensaje'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Asunto y mensaje son requeridos']);
                return;
            }

            // Validar tipo de consulta
            $tipo = $input['tipo'] ?? 'usabilidad';
            if (!in_array($tipo, ['tecnica', 'usabilidad'])) {
                $tipo = 'usabilidad';
            }

            $clienteId = null;
            $userId = $userData['user_id'] ?? $userData['id'] ?? null;

            if ($userData['role'] === 'cliente') {
                $clienteId = $userData['cliente_id'] ?? null;
                if (!$clienteId) {
                    http_response_code(403);
                    echo json_encode(['error' => 'Usuario sin cliente asociado']);
                    return;
                }
            }

            $consultaId = $this->consultaModel->crear(
                $clienteId,
                $userId,
                $input['asunto'],
                $input['mensaje'],
                $tipo
            );

            if ($consultaId) {
                // Enviar notificación a todos los administradores
                if ($userData['role'] === 'cliente') {
                    require_once __DIR__ . '/../models/Notificacion.php';
                    require_once __DIR__ . '/../models/User.php';

                    $notificacionModel = new Notificacion();
                    $userModel = new User();

                    // Obtener todos los usuarios admin
                    $admins = $userModel->findByRole('admin');

                    // Enviar notificación a cada admin
                    foreach ($admins as $admin) {
                        $tipoTexto = $tipo === 'tecnica' ? 'técnica' : 'de usabilidad';
                        $notificacionModel->crear(
                            $admin['id'],
                            'nueva_consulta',
                            'Nueva consulta ' . $tipoTexto,
                            'El cliente ha creado una nueva consulta: ' . $input['asunto'],
                            [
                                'consulta_id' => $consultaId,
                                'asunto' => $input['asunto'],
                                'tipo' => $tipo,
                                'cliente_id' => $clienteId
                            ]
                        );
                    }
                }

                echo json_encode([
                    'success' => true,
                    'id' => $consultaId,
                    'message' => 'Consulta enviada exitosamente'
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Error al crear consulta']);
            }

        } catch (Exception $e) {
            error_log("ConsultasController::crear - ERROR: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno del servidor']);
        }
    }

    public function listar() {
        try {
            $userData = $this->auth->requireAuth();

            // Parámetros de paginación y filtro (opcionales)
            $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : null;
            $limit = isset($_GET['limit']) ? min(50, max(1, intval($_GET['limit']))) : null;
            $estadoFilter = isset($_GET['estado']) ? trim($_GET['estado']) : null;

            // Si es admin, mostrar todas las consultas
            if ($userData['role'] === 'admin') {
                $consultas = $this->consultaModel->getAll();

                // Enriquecer con datos del cliente
                $clienteModel = new Cliente();
                foreach ($consultas as &$consulta) {
                    if ($consulta['cliente_id']) {
                        $cliente = $clienteModel->findById($consulta['cliente_id']);
                        if ($cliente) {
                            $consulta['cliente_razon_social'] = $cliente['razon_social'] ?? 'N/A';
                            $consulta['cliente_rut'] = $cliente['rut_empresa'] ?? 'N/A';
                        }
                    }
                }
            }
            // Si es cliente, mostrar solo sus consultas
            else if ($userData['role'] === 'cliente') {
                $clienteId = $userData['cliente_id'] ?? null;
                if (!$clienteId) {
                    http_response_code(403);
                    echo json_encode(['error' => 'Usuario sin cliente asociado']);
                    return;
                }
                $consultas = $this->consultaModel->getPorCliente($clienteId);
            } else {
                http_response_code(403);
                echo json_encode(['error' => 'No autorizado']);
                return;
            }

            // Filtrar por estado si se especifica
            if ($estadoFilter && in_array($estadoFilter, ['pendiente', 'en_proceso', 'cerrada'])) {
                $consultas = array_filter($consultas, function($c) use ($estadoFilter) {
                    return ($c['estado'] ?? '') === $estadoFilter;
                });
                $consultas = array_values($consultas);
            }

            $total = count($consultas);

            // Aplicar paginación si se especifica
            if ($page !== null && $limit !== null) {
                $offset = ($page - 1) * $limit;
                $consultas = array_slice($consultas, $offset, $limit);
                
                echo json_encode([
                    'success' => true,
                    'data' => $consultas,
                    'meta' => [
                        'page' => $page,
                        'limit' => $limit,
                        'total' => $total,
                        'total_pages' => ceil($total / $limit)
                    ]
                ]);
            } else {
                echo json_encode([
                    'success' => true,
                    'data' => $consultas,
                    'meta' => ['total' => $total]
                ]);
            }

        } catch (Exception $e) {
            error_log("ConsultasController::listar - ERROR: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno del servidor']);
        }
    }

    public function cambiarEstado($id) {
        try {
            $userData = $this->auth->requireAdmin();

            if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
                http_response_code(405);
                echo json_encode(['error' => 'Solo se permite método PUT']);
                return;
            }

            $input = json_decode(file_get_contents('php://input'), true);

            if (!isset($input['estado'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Estado es requerido']);
                return;
            }

            $updated = $this->consultaModel->cambiarEstado($id, $input['estado']);

            if ($updated) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Estado actualizado'
                ]);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Consulta no encontrada']);
            }

        } catch (Exception $e) {
            error_log("ConsultasController::cambiarEstado - ERROR: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno del servidor']);
        }
    }

    public function enviarMensaje($consultaId) {
        try {
            $userData = $this->auth->requireAuth();

            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['error' => 'Solo se permite método POST']);
                return;
            }

            $input = json_decode(file_get_contents('php://input'), true);

            if (!isset($input['mensaje']) || empty(trim($input['mensaje']))) {
                http_response_code(400);
                echo json_encode(['error' => 'El mensaje es requerido']);
                return;
            }

            // Verificar que la consulta existe
            $consulta = $this->consultaModel->findById($consultaId);
            if (!$consulta) {
                http_response_code(404);
                echo json_encode(['error' => 'Consulta no encontrada']);
                return;
            }

            // Verificar permisos
            $esAdmin = $userData['role'] === 'admin';
            if (!$esAdmin) {
                // Si es cliente, verificar que la consulta le pertenece
                $clienteId = $userData['cliente_id'] ?? null;
                if (!$clienteId || $consulta['cliente_id'] != $clienteId) {
                    http_response_code(403);
                    echo json_encode(['error' => 'No tienes permisos para responder esta consulta']);
                    return;
                }
            }

            $userId = $userData['user_id'] ?? $userData['id'] ?? null;
            $mensajeId = $this->mensajeModel->crear(
                $consultaId,
                $userId,
                trim($input['mensaje']),
                $esAdmin
            );

            if ($mensajeId) {
                // Si hay un nuevo mensaje, cambiar estado a "en_proceso" si estaba pendiente
                if ($consulta['estado'] === 'pendiente') {
                    $this->consultaModel->cambiarEstado($consultaId, 'en_proceso');
                }

                // Si es un admin quien responde, enviar notificación al cliente
                if ($esAdmin && $consulta['user_id']) {
                    require_once __DIR__ . '/../models/Notificacion.php';
                    $notificacionModel = new Notificacion();

                    $notificacionModel->crear(
                        $consulta['user_id'],  // Usuario cliente
                        'respuesta_consulta',
                        'Respuesta a tu consulta',
                        'Un administrador ha respondido a tu consulta: ' . $consulta['asunto'],
                        [
                            'consulta_id' => $consultaId,
                            'asunto' => $consulta['asunto']
                        ]
                    );
                }

                // Obtener el mensaje creado con información del usuario
                $userModel = new User();
                $user = $userModel->findById($userId);

                $mensaje = [
                    'id' => $mensajeId,
                    'consulta_id' => $consultaId,
                    'user_id' => $userId,
                    'mensaje' => trim($input['mensaje']),
                    'es_admin' => $esAdmin ? 1 : 0,
                    'fecha' => date('Y-m-d H:i:s'),
                    'username' => $user ? $user['username'] : '',
                    'user_role' => $user ? $user['role'] : ''
                ];

                echo json_encode([
                    'success' => true,
                    'id' => $mensajeId,
                    'message' => 'Mensaje enviado exitosamente',
                    'data' => $mensaje
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Error al enviar mensaje']);
            }

        } catch (Exception $e) {
            error_log("ConsultasController::enviarMensaje - ERROR: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno del servidor']);
        }
    }

    public function obtenerMensajes($consultaId) {
        try {
            $userData = $this->auth->requireAuth();

            // Verificar que la consulta existe
            $consulta = $this->consultaModel->findById($consultaId);
            if (!$consulta) {
                http_response_code(404);
                echo json_encode(['error' => 'Consulta no encontrada']);
                return;
            }

            // Verificar permisos
            $esAdmin = $userData['role'] === 'admin';
            if (!$esAdmin) {
                // Si es cliente, verificar que la consulta le pertenece
                $clienteId = $userData['cliente_id'] ?? null;
                if (!$clienteId || $consulta['cliente_id'] != $clienteId) {
                    http_response_code(403);
                    echo json_encode(['error' => 'No tienes permisos para ver esta consulta']);
                    return;
                }
            }

            // Obtener mensajes
            $mensajes = $this->mensajeModel->getPorConsulta($consultaId);

            // Enriquecer con información del usuario
            $userModel = new User();
            foreach ($mensajes as &$mensaje) {
                if ($mensaje['user_id']) {
                    $user = $userModel->findById($mensaje['user_id']);
                    if ($user) {
                        $mensaje['username'] = $user['username'];
                        $mensaje['user_role'] = $user['role'];
                    }
                }
            }

            // Marcar mensajes como leídos
            $this->mensajeModel->marcarComoLeido($consultaId, $esAdmin);

            echo json_encode([
                'success' => true,
                'data' => $mensajes
            ]);

        } catch (Exception $e) {
            error_log("ConsultasController::obtenerMensajes - ERROR: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno del servidor']);
        }
    }

    public function contarPendientes() {
        try {
            $userData = $this->auth->requireAdmin();

            $totalPendientes = $this->consultaModel->getTotalPendientes();

            echo json_encode([
                'success' => true,
                'total' => $totalPendientes
            ]);

        } catch (Exception $e) {
            error_log("ConsultasController::contarPendientes - ERROR: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno del servidor']);
        }
    }

    public function obtenerConsultasConRespuestas() {
        try {
            $userData = $this->auth->requireAdmin();

            // Obtener consultas con mensajes no leídos del cliente
            $consultasConMensajes = $this->mensajeModel->getConsultasConMensajesNoLeidos(true);

            // Enriquecer con información de la consulta
            foreach ($consultasConMensajes as &$item) {
                $consulta = $this->consultaModel->findById($item['consulta_id']);
                if ($consulta) {
                    $item['asunto'] = $consulta['asunto'];
                    $item['estado'] = $consulta['estado'];

                    // Obtener información del cliente
                    if ($consulta['cliente_id']) {
                        $clienteModel = new Cliente();
                        $cliente = $clienteModel->findById($consulta['cliente_id']);
                        if ($cliente) {
                            $item['cliente_razon_social'] = $cliente['razon_social'] ?? 'N/A';
                        }
                    }
                }
            }

            echo json_encode([
                'success' => true,
                'data' => $consultasConMensajes
            ]);

        } catch (Exception $e) {
            error_log("ConsultasController::obtenerConsultasConRespuestas - ERROR: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno del servidor']);
        }
    }

    public function obtenerPorId($id) {
        try {
            $userData = $this->auth->requireAuth();

            // Verificar que la consulta existe
            $consulta = $this->consultaModel->findById($id);
            if (!$consulta) {
                http_response_code(404);
                echo json_encode(['error' => 'Consulta no encontrada']);
                return;
            }

            // Verificar permisos
            $esAdmin = $userData['role'] === 'admin';
            if (!$esAdmin) {
                // Si es cliente, verificar que la consulta le pertenece
                $clienteId = $userData['cliente_id'] ?? null;
                if (!$clienteId || $consulta['cliente_id'] != $clienteId) {
                    http_response_code(403);
                    echo json_encode(['error' => 'No tienes permisos para ver esta consulta']);
                    return;
                }
            }

            // Enriquecer con datos del cliente si existe
            if ($consulta['cliente_id']) {
                $clienteModel = new Cliente();
                $cliente = $clienteModel->findById($consulta['cliente_id']);
                if ($cliente) {
                    $consulta['cliente_razon_social'] = $cliente['razon_social'] ?? 'N/A';
                    $consulta['cliente_rut'] = $cliente['rut_empresa'] ?? 'N/A';
                }
            }

            echo json_encode([
                'success' => true,
                'data' => $consulta
            ]);

        } catch (Exception $e) {
            error_log("ConsultasController::obtenerPorId - ERROR: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno del servidor']);
        }
    }

    // NOTA: Se eliminó el método duplicado findById() - usar $this->consultaModel->findById($id) directamente
}
?>
