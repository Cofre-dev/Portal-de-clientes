<?php

// Consulta: Modelo para sistema de tickets/consultas de soporte
// Gestiona consultas técnicas y de usabilidad de clientes
// Estados: 'pendiente', 'en_proceso', 'resuelto'
// Tipos: 'tecnica' o 'usabilidad'
// Se relaciona con clientes, usuarios y notificaciones
// Es usado por ConsultasController para crear y gestionar tickets
require_once __DIR__ . '/../config/Database.php';

class Consulta {
    private $db;

    // __construct: Inicializa conexión a BD
    public function __construct() {
        $this->db = Database::getInstance();
    }

    // crear: Crea una nueva consulta/ticket en el sistema
    // Recibe cliente_id, user_id, asunto, mensaje y tipo (tecnica/usabilidad)
    // Establece estado inicial 'pendiente' automáticamente
    // Retorna ID de la consulta creada
    // Es llamado por ConsultasController::crear() que además notifica a admins
    public function crear($clienteId, $userId, $asunto, $mensaje, $tipo = 'usabilidad') {
        try {
            $data = [
                'cliente_id' => $clienteId,
                'user_id' => $userId,
                'asunto' => $asunto,
                'mensaje' => $mensaje,
                'tipo' => $tipo, // 'tecnica' o 'usabilidad'
                'estado' => 'pendiente', // Estados: pendiente, en_proceso, resuelto
                'fecha' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];

            return $this->db->insert('consultas', $data);
        } catch (Exception $e) {
            error_log("Error creando consulta: " . $e->getMessage());
            return false;
        }
    }

    // getAll: Obtiene todas las consultas ordenadas por fecha descendente
    // Retorna array de consultas o array vacío
    // Usado por admins para ver todas las consultas del sistema
    public function getAll() {
        return $this->db->select('consultas', '*', '', [], 'fecha DESC');
    }

    // getPendientes: Obtiene solo consultas en estado 'pendiente'
    // Útil para dashboard de admins mostrando tickets sin atender
    // Retorna array de consultas pendientes
    public function getPendientes() {
        return $this->db->select('consultas', '*', 'estado = ?', ['pendiente'], 'fecha DESC');
    }

    // getPorCliente: Obtiene consultas de un cliente específico
    // Usado cuando cliente ve su historial de tickets
    // Es llamado por ConsultasController con cliente_id del usuario autenticado
    public function getPorCliente($clienteId) {
        return $this->db->select('consultas', '*', 'cliente_id = ?', [$clienteId], 'fecha DESC');
    }

    // getTotalPendientes: Cuenta consultas pendientes
    // Usado para mostrar badge con cantidad de tickets sin atender
    // Retorna número entero
    public function getTotalPendientes() {
        $pendientes = $this->getPendientes();
        return count($pendientes);
    }

    // findById: Busca consulta por ID
    // Retorna consulta o null si no existe
    public function findById($id) {
        $consultas = $this->db->select('consultas', '*', 'id = ?', [$id]);
        return $consultas ? $consultas[0] : null;
    }

    // cambiarEstado: Cambia estado de una consulta
    // Estados válidos: 'pendiente', 'en_proceso', 'resuelto'
    // Es llamado por ConsultasController::cambiarEstado() (solo admins)
    // Retorna true si se actualizó, false si no
    public function cambiarEstado($id, $nuevoEstado) {
        try {
            $updated = $this->db->update('consultas', ['estado' => $nuevoEstado], 'id = ?', [$id]);
            return $updated > 0;
        } catch (Exception $e) {
            error_log("Error cambiando estado de consulta: " . $e->getMessage());
            return false;
        }
    }

    // getPorTipo: Filtra consultas por tipo (tecnica/usabilidad)
    // Permite separar tickets técnicos de consultas de uso
    public function getPorTipo($tipo) {
        return $this->db->select('consultas', '*', 'tipo = ?', [$tipo], 'fecha DESC');
    }

    // getPendientesPorTipo: Filtra pendientes por tipo
    // Combina filtros de estado y tipo
    public function getPendientesPorTipo($tipo) {
        return $this->db->select('consultas', '*', 'estado = ? AND tipo = ?', ['pendiente', $tipo], 'fecha DESC');
    }
}
?>
