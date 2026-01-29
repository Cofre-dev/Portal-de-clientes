<?php

require_once __DIR__ . '/../config/Auth.php';
require_once __DIR__ . '/../models/Carpeta.php';

class CarpetasController {
    private $auth;
    private $carpetaModel;

    public function __construct() {
        $this->auth = new Auth();
        $this->carpetaModel = new Carpeta();
    }

    public function listar() {
        try {
            $userData = $this->auth->requireAuth();

            $categoriaId = $_GET['categoria_id'] ?? null;
            $parentId = isset($_GET['parent_id']) ? ($_GET['parent_id'] === 'null' ? null : $_GET['parent_id']) : null;
            $clienteId = null;

            if (!$categoriaId) {
                http_response_code(400);
                echo json_encode(['error' => 'categoria_id es requerido']);
                return;
            }

            // Si es cliente, solo mostrar sus carpetas
            if ($userData['role'] === 'cliente') {
                $clienteId = $userData['cliente_id'] ?? null;
                if (!$clienteId) {
                    http_response_code(403);
                    echo json_encode(['error' => 'Usuario cliente sin ID de cliente asociado']);
                    return;
                }
            } else {
                // Admin puede ver carpetas de un cliente específico
                $clienteId = $_GET['cliente_id'] ?? null;
            }

            $carpetas = $this->carpetaModel->findByCategoria($categoriaId, $clienteId, $parentId);

            // Agregar información adicional a cada carpeta
            foreach ($carpetas as &$carpeta) {
                $carpeta['num_subcarpetas'] = $this->carpetaModel->countSubfolders($carpeta['id']);
                $carpeta['num_documentos'] = $this->carpetaModel->countDocuments($carpeta['id']);
                $carpeta['puede_crear_subcarpeta'] = $this->carpetaModel->canCreateSubfolder($carpeta['id']);
            }

            echo json_encode([
                'success' => true,
                'data' => $carpetas
            ]);

        } catch (Exception $e) {
            error_log("Carpetas listar error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno del servidor']);
        }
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

            $nombre = trim($input['nombre'] ?? '');
            $categoriaId = $input['categoria_id'] ?? null;
            $parentId = $input['parent_id'] ?? null;
            $descripcion = trim($input['descripcion'] ?? '');

            if (empty($nombre) || !$categoriaId) {
                http_response_code(400);
                echo json_encode(['error' => 'Nombre y categoria_id son requeridos']);
                return;
            }

            // Validar que no se creen más de 1 nivel de profundidad
            if ($parentId) {
                if (!$this->carpetaModel->canCreateSubfolder($parentId)) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Solo se permite un nivel de subcarpetas']);
                    return;
                }
            }

            // Determinar cliente ID
            $clienteId = null;
            if ($userData['role'] === 'cliente') {
                $clienteId = $userData['cliente_id'] ?? null;
                if (!$clienteId) {
                    http_response_code(403);
                    echo json_encode(['error' => 'Usuario cliente sin ID de cliente asociado']);
                    return;
                }
            } elseif ($userData['role'] === 'admin') {
                $clienteId = $input['cliente_id'] ?? null;
                if (!$clienteId) {
                    http_response_code(400);
                    echo json_encode(['error' => 'cliente_id es requerido para administradores']);
                    return;
                }
            }

            $carpetaData = [
                'nombre' => $nombre,
                'descripcion' => $descripcion,
                'categoria_id' => $categoriaId,
                'cliente_id' => $clienteId,
                'parent_id' => $parentId,
                'created_by' => $userData['id'] ?? null
            ];

            $carpetaId = $this->carpetaModel->create($carpetaData);

            if ($carpetaId) {
                // Enviar notificación a todos los administradores cuando un cliente crea una carpeta
                if ($userData['role'] === 'cliente') {
                    require_once __DIR__ . '/../models/Notificacion.php';
                    require_once __DIR__ . '/../models/User.php';
                    require_once __DIR__ . '/../models/Cliente.php';

                    $notificacionModel = new Notificacion();
                    $userModel = new User();
                    $clienteModel = new Cliente();

                    // Obtener información del cliente
                    $cliente = $clienteModel->findById($clienteId);
                    $razonSocial = $cliente ? $cliente['razon_social'] : 'Cliente';

                    // Obtener todos los usuarios admin
                    $admins = $userModel->findByRole('admin');

                    // Enviar notificación a cada admin
                    foreach ($admins as $admin) {
                        $notificacionModel->crear(
                            $admin['id'],
                            'carpeta_creada',
                            'Nueva carpeta creada',
                            $razonSocial . ' ha creado la carpeta: ' . $nombre,
                            [
                                'carpeta_id' => $carpetaId,
                                'cliente_id' => $clienteId,
                                'nombre_carpeta' => $nombre,
                                'categoria_id' => $categoriaId
                            ]
                        );
                    }
                }

                echo json_encode([
                    'success' => true,
                    'id' => $carpetaId,
                    'message' => 'Carpeta creada exitosamente'
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Error al crear carpeta']);
            }

        } catch (Exception $e) {
            error_log("Carpetas crear error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno del servidor']);
        }
    }

    public function actualizar($id) {
        try {
            $userData = $this->auth->requireAuth();

            if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
                http_response_code(405);
                echo json_encode(['error' => 'Solo se permite método PUT']);
                return;
            }

            $input = json_decode(file_get_contents('php://input'), true);

            $carpeta = $this->carpetaModel->findById($id);
            if (!$carpeta) {
                http_response_code(404);
                echo json_encode(['error' => 'Carpeta no encontrada']);
                return;
            }

            // Verificar permisos
            if ($userData['role'] === 'cliente') {
                $clienteId = $userData['cliente_id'] ?? null;
                if (!$clienteId || $carpeta['cliente_id'] != $clienteId) {
                    http_response_code(403);
                    echo json_encode(['error' => 'No tienes permisos para editar esta carpeta']);
                    return;
                }
            }

            $updateData = [];
            if (isset($input['nombre']) && !empty(trim($input['nombre']))) {
                $updateData['nombre'] = trim($input['nombre']);
            }
            if (isset($input['descripcion'])) {
                $updateData['descripcion'] = trim($input['descripcion']);
            }

            if (empty($updateData)) {
                http_response_code(400);
                echo json_encode(['error' => 'No hay datos para actualizar']);
                return;
            }

            $updated = $this->carpetaModel->update($id, $updateData);

            if ($updated) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Carpeta actualizada exitosamente'
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Error al actualizar carpeta']);
            }

        } catch (Exception $e) {
            error_log("Carpetas actualizar error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno del servidor']);
        }
    }

    public function eliminar($id) {
        try {
            $userData = $this->auth->requireAuth();

            if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
                http_response_code(405);
                echo json_encode(['error' => 'Solo se permite método DELETE']);
                return;
            }

            $carpeta = $this->carpetaModel->findById($id);
            if (!$carpeta) {
                http_response_code(404);
                echo json_encode(['error' => 'Carpeta no encontrada']);
                return;
            }

            // Verificar permisos
            if ($userData['role'] === 'cliente') {
                $clienteId = $userData['cliente_id'] ?? null;
                if (!$clienteId || $carpeta['cliente_id'] != $clienteId) {
                    http_response_code(403);
                    echo json_encode(['error' => 'No tienes permisos para eliminar esta carpeta']);
                    return;
                }
            }

            // Verificar que no tenga documentos o subcarpetas
            $numDocs = $this->carpetaModel->countDocuments($id);
            $numSubfolders = $this->carpetaModel->countSubfolders($id);

            if ($numDocs > 0 || $numSubfolders > 0) {
                http_response_code(400);
                echo json_encode([
                    'error' => 'No se puede eliminar una carpeta que contiene documentos o subcarpetas',
                    'num_documentos' => $numDocs,
                    'num_subcarpetas' => $numSubfolders
                ]);
                return;
            }

            $deleted = $this->carpetaModel->delete($id);

            if ($deleted) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Carpeta eliminada exitosamente'
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Error al eliminar carpeta']);
            }

        } catch (Exception $e) {
            error_log("Carpetas eliminar error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno del servidor']);
        }
    }
}
?>
