<?php

require_once __DIR__ . '/../config/Database.php';

class Documento {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function findByCategoria($categoriaId, $clienteId = null, $carpetaId = 'root') {
        // Cargar todos los documentos
        $allDocuments = $this->db->select('documentos');

        // Filtrar manualmente
        $filtered = array_filter($allDocuments, function($doc) use ($categoriaId, $clienteId, $carpetaId) {
            // Filtrar por categoría
            if ($doc['categoria_id'] != $categoriaId) {
                return false;
            }

            // Filtrar por cliente si se especifica
            if ($clienteId !== null && $doc['cliente_id'] != $clienteId) {
                return false;
            }

            // Filtrar por carpeta
            $docCarpetaId = $doc['carpeta_id'] ?? null;

            if ($carpetaId === 'root' || $carpetaId === null) {
                // Documentos en la raíz (sin carpeta o carpeta_id = null)
                return $docCarpetaId === null || $docCarpetaId === '';
            } else {
                // Documentos dentro de una carpeta específica
                return $docCarpetaId == $carpetaId;
            }
        });

        // Agregar información del usuario que subió (si existe)
        $usuarios = $this->db->select('usuarios');
        $usuariosMap = [];
        foreach ($usuarios as $user) {
            $usuariosMap[$user['id']] = $user['username'];
        }

        foreach ($filtered as &$doc) {
            $uploadedBy = $doc['uploaded_by'] ?? null;
            $doc['subido_por_username'] = $uploadedBy && isset($usuariosMap[$uploadedBy])
                ? $usuariosMap[$uploadedBy]
                : null;
        }

        // Ordenar por fecha de subida descendente
        usort($filtered, function($a, $b) {
            $timeA = strtotime($a['fecha_subida'] ?? $a['created_at'] ?? '');
            $timeB = strtotime($b['fecha_subida'] ?? $b['created_at'] ?? '');
            return $timeB - $timeA;
        });

        return array_values($filtered);
    }

    public function findById($id) {
        return $this->db->selectOne('documentos', '*', 'id = ?', [$id]);
    }

    public function getPorCategoria($categoriaId, $clienteId = null, $carpetaId = 'root') {
        return $this->findByCategoria($categoriaId, $clienteId, $carpetaId);
    }

    public function getTodos($clienteId = null) {
        if ($clienteId !== null) {
            return $this->db->select('documentos', '*', 'cliente_id = ?',
                [$clienteId], 'fecha_subida DESC');
        } else {
            return $this->db->select('documentos', '*', '', [], 'fecha_subida DESC');
        }
    }

    public function getPorRuta($ruta) {
        return $this->db->selectOne('documentos', '*', 'ruta_archivo = ?', [$ruta]);
    }

    public function create($docData) {
        try {
            $docData['fecha_subida'] = date('Y-m-d H:i:s');
            $docData['created_at'] = date('Y-m-d H:i:s');
            $docData['updated_at'] = date('Y-m-d H:i:s');

            return $this->db->insert('documentos', $docData);
        } catch (Exception $e) {
            error_log("Error creating document: " . $e->getMessage());
            return false;
        }
    }

    public function update($id, $docData) {
        try {
            $docData['updated_at'] = date('Y-m-d H:i:s');
            return $this->db->update('documentos', $docData, 'id = :id', [':id' => $id]);
        } catch (Exception $e) {
            error_log("Error updating document: " . $e->getMessage());
            return false;
        }
    }

    public function delete($id) {
        try {
            $document = $this->findById($id);
            if ($document) {
                $deleted = $this->db->delete('documentos', 'id = :id', [':id' => $id]);
                return $deleted ? $document : false;
            }
            return false;
        } catch (Exception $e) {
            error_log("Error deleting document: " . $e->getMessage());
            return false;
        }
    }

    public function getTotalCount() {
        $result = $this->db->selectOne('documentos', 'COUNT(*) as total');
        return $result ? $result['total'] : 0;
    }

    public function getByClienteId($clienteId) {
        return $this->db->select('documentos', '*', 'cliente_id = ?', [$clienteId], 'fecha_subida DESC');
    }

    public function obtenerDocumentosPorClienteYCategoria($clienteId, $categoriaId, $carpetaId = 'root') {
        // Cargar todos los documentos del cliente y categoría
        $allDocuments = $this->db->select('documentos');

        // Filtrar manualmente
        $documentos = array_filter($allDocuments, function($doc) use ($clienteId, $categoriaId, $carpetaId) {
            // Filtrar por cliente y categoría
            if ($doc['cliente_id'] != $clienteId || $doc['categoria_id'] != $categoriaId) {
                return false;
            }

            // Filtrar por carpeta
            $docCarpetaId = $doc['carpeta_id'] ?? null;

            if ($carpetaId === 'root' || $carpetaId === null) {
                // Documentos en la raíz (sin carpeta o carpeta_id = null)
                return $docCarpetaId === null || $docCarpetaId === '';
            } else {
                // Documentos dentro de una carpeta específica
                return $docCarpetaId == $carpetaId;
            }
        });

        // Ordenar por fecha de creación descendente
        usort($documentos, function($a, $b) {
            $timeA = strtotime($a['created_at'] ?? '');
            $timeB = strtotime($b['created_at'] ?? '');
            return $timeB - $timeA;
        });

        $documentos = array_values($documentos);

        // Enriquecer con información adicional
        foreach ($documentos as &$documento) {
            // Agregar información de la categoría
            $categoria = $this->db->selectOne(
                'tipos_documento',
                '*',
                'id = ?',
                [$categoriaId]
            );

            if ($categoria) {
                $documento['categoria_nombre'] = $categoria['nombre'];
                $documento['categoria_descripcion'] = $categoria['descripcion'];
            }

            // Agregar información del cliente
            $cliente = $this->db->selectOne(
                'clientes',
                '*',
                'id = ?',
                [$clienteId]
            );

            if ($cliente) {
                $documento['cliente_razon_social'] = $cliente['razon_social'];
                $documento['cliente_rut'] = $cliente['rut_empresa'];
            }
        }

        return $documentos;
    }
}