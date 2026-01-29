<?php

require_once __DIR__ . '/../config/Database.php';

class Carpeta {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function create($data) {
        try {
            $data['created_at'] = date('Y-m-d H:i:s');
            $data['updated_at'] = date('Y-m-d H:i:s');

            return $this->db->insert('carpetas', $data);
        } catch (Exception $e) {
            error_log("Error creating folder: " . $e->getMessage());
            return false;
        }
    }

    public function findById($id) {
        return $this->db->selectOne('carpetas', '*', 'id = ?', [$id]);
    }

    public function findByCategoria($categoriaId, $clienteId = null, $parentId = null) {
        // Cargar todas las carpetas
        $allCarpetas = $this->db->select('carpetas');

        // Filtrar manualmente
        $filtered = array_filter($allCarpetas, function($carpeta) use ($categoriaId, $clienteId, $parentId) {
            // Filtrar por categoría
            if ($carpeta['categoria_id'] != $categoriaId) {
                return false;
            }

            // Filtrar por cliente si se especifica
            if ($clienteId !== null && $carpeta['cliente_id'] != $clienteId) {
                return false;
            }

            // Filtrar por carpeta padre
            $carpetaParentId = $carpeta['parent_id'] ?? null;

            if ($parentId === null) {
                // Carpetas en la raíz (sin parent_id o parent_id = null)
                return $carpetaParentId === null || $carpetaParentId === '';
            } else {
                // Subcarpetas de una carpeta específica
                return $carpetaParentId == $parentId;
            }
        });

        // Ordenar por nombre
        usort($filtered, function($a, $b) {
            return strcasecmp($a['nombre'] ?? '', $b['nombre'] ?? '');
        });

        return array_values($filtered);
    }

    public function update($id, $data) {
        try {
            $data['updated_at'] = date('Y-m-d H:i:s');
            return $this->db->update('carpetas', $data, 'id = ?', [$id]);
        } catch (Exception $e) {
            error_log("Error updating folder: " . $e->getMessage());
            return false;
        }
    }

    public function delete($id) {
        try {
            return $this->db->delete('carpetas', 'id = ?', [$id]);
        } catch (Exception $e) {
            error_log("Error deleting folder: " . $e->getMessage());
            return false;
        }
    }

    public function countSubfolders($folderId) {
        // JsonDatabase no soporta COUNT(*), así que cargamos y contamos manualmente
        $allCarpetas = $this->db->select('carpetas');
        $count = 0;
        foreach ($allCarpetas as $carpeta) {
            if (isset($carpeta['parent_id']) && strval($carpeta['parent_id']) === strval($folderId)) {
                $count++;
            }
        }
        return $count;
    }

    public function countDocuments($folderId, $recursive = true) {
        // JsonDatabase no soporta COUNT(*), así que cargamos y contamos manualmente
        $allDocs = $this->db->select('documentos');
        $count = 0;
        
        // Contar documentos directos de esta carpeta
        foreach ($allDocs as $doc) {
            if (isset($doc['carpeta_id']) && strval($doc['carpeta_id']) === strval($folderId)) {
                $count++;
            }
        }
        
        // Si es recursivo, sumar documentos de subcarpetas
        if ($recursive) {
            $allCarpetas = $this->db->select('carpetas');
            foreach ($allCarpetas as $carpeta) {
                if (isset($carpeta['parent_id']) && strval($carpeta['parent_id']) === strval($folderId)) {
                    $count += $this->countDocuments($carpeta['id'], true);
                }
            }
        }
        
        return $count;
    }

    public function canCreateSubfolder($parentId) {
        // Verificar que la carpeta padre no sea ya una subcarpeta (máximo 1 nivel)
        $folder = $this->findById($parentId);
        if (!$folder) {
            return false;
        }

        // Si tiene parent_id, significa que ya es una subcarpeta y no puede tener más subcarpetas
        return $folder['parent_id'] === null;
    }
}
?>