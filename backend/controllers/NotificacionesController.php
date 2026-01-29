<?php

require_once __DIR__ . '/../config/Auth.php';
require_once __DIR__ . '/../models/Notificacion.php';

class NotificacionesController {
    private $auth;
    private $notificacionModel;

    public function __construct() {
        $this->auth = new Auth();
        $this->notificacionModel = new Notificacion();
    }

    /**
     * Listar notificaciones del usuario autenticado
     */
    public function listar() {
        try {
            $userData = $this->auth->requireAuth();

            if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
                http_response_code(405);
                echo json_encode(['error' => 'Solo se permite método GET']);
                return;
            }

            $userId = $userData['user_id'];
            $notificaciones = $this->notificacionModel->getPorUsuario($userId);

            echo json_encode([
                'success' => true,
                'data' => $notificaciones,
                'total' => count($notificaciones)
            ]);

        } catch (Exception $e) {
            error_log("NotificacionesController::listar - ERROR: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno del servidor']);
        }
    }

    /**
     * Obtener notificaciones no leídas
     */
    public function noLeidas() {
        try {
            $userData = $this->auth->requireAuth();

            if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
                http_response_code(405);
                echo json_encode(['error' => 'Solo se permite método GET']);
                return;
            }

            $userId = $userData['user_id'];
            $notificaciones = $this->notificacionModel->getNoLeidasPorUsuario($userId);

            echo json_encode([
                'success' => true,
                'data' => $notificaciones,
                'total' => count($notificaciones)
            ]);

        } catch (Exception $e) {
            error_log("NotificacionesController::noLeidas - ERROR: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno del servidor']);
        }
    }

    /**
     * Contar notificaciones no leídas
     */
    public function contarNoLeidas() {
        try {
            $userData = $this->auth->requireAuth();

            if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
                http_response_code(405);
                echo json_encode(['error' => 'Solo se permite método GET']);
                return;
            }

            $userId = $userData['user_id'];
            $total = $this->notificacionModel->contarNoLeidas($userId);

            echo json_encode([
                'success' => true,
                'total' => $total
            ]);

        } catch (Exception $e) {
            error_log("NotificacionesController::contarNoLeidas - ERROR: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno del servidor']);
        }
    }

    /**
     * Marcar notificación como leída
     */
    public function marcarLeida($id) {
        try {
            $userData = $this->auth->requireAuth();

            if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
                http_response_code(405);
                echo json_encode(['error' => 'Solo se permite método PUT']);
                return;
            }

            // Verificar que la notificación pertenece al usuario
            $notificacion = $this->notificacionModel->findById($id);

            if (!$notificacion) {
                http_response_code(404);
                echo json_encode(['error' => 'Notificación no encontrada']);
                return;
            }

            if ($notificacion['user_id'] != $userData['user_id']) {
                http_response_code(403);
                echo json_encode(['error' => 'No tienes permiso para modificar esta notificación']);
                return;
            }

            $resultado = $this->notificacionModel->marcarComoLeida($id);

            if ($resultado) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Notificación marcada como leída'
                ]);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Error al marcar notificación como leída']);
            }

        } catch (Exception $e) {
            error_log("NotificacionesController::marcarLeida - ERROR: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno del servidor']);
        }
    }

    /**
     * Marcar todas las notificaciones como leídas
     */
    public function marcarTodasLeidas() {
        try {
            $userData = $this->auth->requireAuth();

            if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
                http_response_code(405);
                echo json_encode(['error' => 'Solo se permite método PUT']);
                return;
            }

            $userId = $userData['user_id'];
            $actualizadas = $this->notificacionModel->marcarTodasComoLeidas($userId);

            echo json_encode([
                'success' => true,
                'message' => 'Todas las notificaciones marcadas como leídas',
                'actualizadas' => $actualizadas
            ]);

        } catch (Exception $e) {
            error_log("NotificacionesController::marcarTodasLeidas - ERROR: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno del servidor']);
        }
    }

    /**
     * Eliminar notificación
     */
    public function eliminar($id) {
        try {
            $userData = $this->auth->requireAuth();

            if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
                http_response_code(405);
                echo json_encode(['error' => 'Solo se permite método DELETE']);
                return;
            }

            // Verificar que la notificación pertenece al usuario
            $notificacion = $this->notificacionModel->findById($id);

            if (!$notificacion) {
                http_response_code(404);
                echo json_encode(['error' => 'Notificación no encontrada']);
                return;
            }

            if ($notificacion['user_id'] != $userData['user_id']) {
                http_response_code(403);
                echo json_encode(['error' => 'No tienes permiso para eliminar esta notificación']);
                return;
            }

            $resultado = $this->notificacionModel->eliminar($id);

            if ($resultado) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Notificación eliminada'
                ]);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Error al eliminar notificación']);
            }

        } catch (Exception $e) {
            error_log("NotificacionesController::eliminar - ERROR: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno del servidor']);
        }
    }
}
?>
