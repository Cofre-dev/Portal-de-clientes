<?php

require_once __DIR__ . '/../config/Database.php';

class Notificacion {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Crear una nueva notificación
     *
     * @param int $userId ID del usuario destinatario
     * @param string $tipo Tipo: 'respuesta_consulta', 'documento_subido', 'carpeta_creada'
     * @param string $titulo Título de la notificación
     * @param string $mensaje Mensaje de la notificación
     * @param array $data Datos adicionales (opcional)
     * @return int|false ID de la notificación creada o false
     */
    public function crear($userId, $tipo, $titulo, $mensaje, $data = []) {
        try {
            $notificacion = [
                'user_id' => $userId,
                'tipo' => $tipo,
                'titulo' => $titulo,
                'mensaje' => $mensaje,
                'data' => json_encode($data),
                'leida' => false,
                'fecha' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];

            return $this->db->insert('notificaciones', $notificacion);
        } catch (Exception $e) {
            error_log("Error creando notificación: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtener notificaciones de un usuario
     */
    public function getPorUsuario($userId, $limite = 50) {
        return $this->db->select('notificaciones', '*', 'user_id = ?', [$userId], 'fecha DESC', $limite);
    }

    /**
     * Obtener notificaciones no leídas de un usuario
     */
    public function getNoLeidasPorUsuario($userId) {
        return $this->db->select('notificaciones', '*', 'user_id = ? AND leida = ?', [$userId, false], 'fecha DESC');
    }

    /**
     * Contar notificaciones no leídas
     */
    public function contarNoLeidas($userId) {
        $noLeidas = $this->getNoLeidasPorUsuario($userId);
        return count($noLeidas);
    }

    /**
     * Marcar notificación como leída
     */
    public function marcarComoLeida($id) {
        try {
            $updated = $this->db->update('notificaciones', [
                'leida' => true,
                'updated_at' => date('Y-m-d H:i:s')
            ], 'id = ?', [$id]);

            return $updated > 0;
        } catch (Exception $e) {
            error_log("Error marcando notificación como leída: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Marcar todas las notificaciones de un usuario como leídas
     */
    public function marcarTodasComoLeidas($userId) {
        try {
            $updated = $this->db->update('notificaciones', [
                'leida' => true,
                'updated_at' => date('Y-m-d H:i:s')
            ], 'user_id = ? AND leida = ?', [$userId, false]);

            return $updated;
        } catch (Exception $e) {
            error_log("Error marcando todas las notificaciones como leídas: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Eliminar notificación
     */
    public function eliminar($id) {
        try {
            return $this->db->delete('notificaciones', 'id = ?', [$id]);
        } catch (Exception $e) {
            error_log("Error eliminando notificación: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtener notificación por ID
     */
    public function findById($id) {
        $notificaciones = $this->db->select('notificaciones', '*', 'id = ?', [$id]);
        return $notificaciones ? $notificaciones[0] : null;
    }

    /**
     * Limpiar notificaciones antiguas (más de 30 días)
     */
    public function limpiarAntiguas($dias = 30) {
        try {
            $fechaLimite = date('Y-m-d H:i:s', strtotime("-{$dias} days"));

            // Obtener todas las notificaciones
            $todasNotificaciones = $this->db->select('notificaciones', '*');
            $eliminadas = 0;

            foreach ($todasNotificaciones as $notif) {
                if ($notif['fecha'] < $fechaLimite) {
                    $this->eliminar($notif['id']);
                    $eliminadas++;
                }
            }

            return $eliminadas;
        } catch (Exception $e) {
            error_log("Error limpiando notificaciones antiguas: " . $e->getMessage());
            return false;
        }
    }
}
?>
