<?php
// JsonDatabase: Sistema de base de datos basado en archivos JSON
// Alternativa a MySQL que no requiere servidor de base de datos
// Almacena cada tabla en un archivo JSON separado en el directorio data/
// Implementa mismo interface que Database para compatibilidad con modelos
// Incluye cache en memoria para reducir I/O de disco
// Usa file locking (LOCK_EX) para prevenir corrupción por escrituras concurrentes
class JsonDatabase {
    private static $instance = null;
    private $dataPath;
    private $cache = [];

    // __construct: Constructor privado para patrón Singleton
    // Configura ruta data/ donde se almacenan archivos JSON
    // Crea directorio data/ si no existe
    private function __construct() {
        $this->dataPath = __DIR__ . '/../../data/';

        // Crea directorio de datos si no existe (mkdir recursivo con permisos 755)
        if (!is_dir($this->dataPath)) {
            mkdir($this->dataPath, 0755, true);
        }
    }

    // getInstance: Retorna instancia Singleton de JsonDatabase
    // Garantiza una sola instancia compartida en toda la aplicación
    // Es llamado por Database::getInstance() como backend por defecto
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    // getConnection: Retorna null para compatibilidad con Database
    // JSON no tiene concepto de "conexión" como MySQL PDO
    public function getConnection() {
        return null;
    }

    // isFallbackMode: Retorna false porque JSON es el modo principal
    // Para compatibilidad con código que chequea fallback mode
    public function isFallbackMode() {
        return false;
    }

    // getFilePath: Construye ruta completa al archivo JSON de la tabla
    // Cada tabla se almacena en data/tabla.json
    private function getFilePath($table) {
        return $this->dataPath . $table . '.json';
    }

    // loadTable: Carga datos de una tabla desde archivo JSON
    // Usa cache en memoria para evitar lecturas repetidas del disco
    // Si el archivo no existe, retorna array vacío
    // Si hay error en JSON, lo registra y retorna vacío
    // Es llamado por select, update, delete para leer datos
    private function loadTable($table) {
        // Si la tabla ya está en cache, retorna desde memoria
        if (isset($this->cache[$table])) {
            return $this->cache[$table];
        }

        $filePath = $this->getFilePath($table);

        // Si el archivo no existe, retorna array vacío
        if (!file_exists($filePath)) {
            $this->cache[$table] = [];
            return [];
        }

        // Lee contenido del archivo
        $content = file_get_contents($filePath);
        // Decodifica JSON a array PHP
        $data = json_decode($content, true);

        // Si hubo error en decodificación JSON, registra error
        if ($data === null) {
            error_log("Error loading JSON from $filePath: " . json_last_error_msg());
            $this->cache[$table] = [];
            return [];
        }

        // Guarda en cache y retorna
        $this->cache[$table] = $data;
        return $data;
    }

    // saveTable: Guarda datos de tabla en archivo JSON
    // Codifica array PHP a JSON con formato pretty print y UTF-8
    // Usa LOCK_EX para file locking y prevenir escrituras concurrentes
    // Actualiza cache en memoria si la escritura es exitosa
    // Es llamado por insert, update, delete después de modificar datos
    private function saveTable($table, $data) {
        $filePath = $this->getFilePath($table);
        // Codifica a JSON con formato legible y sin escapar unicode
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        // Si hubo error en codificación, registra y retorna false
        if ($json === false) {
            error_log("Error encoding JSON for table $table: " . json_last_error_msg());
            return false;
        }

        // Escribe archivo con exclusive lock para prevenir corrupción
        $result = file_put_contents($filePath, $json, LOCK_EX);

        // Si escritura exitosa, actualiza cache
        if ($result !== false) {
            $this->cache[$table] = $data;
            return true;
        }

        error_log("Error writing JSON file $filePath");
        return false;
    }

    // select: Emula SELECT SQL sobre datos JSON
    // Carga tabla desde JSON, aplica filtros WHERE, ORDER BY y LIMIT en memoria
    // Retorna array de registros que cumplen los criterios
    // Implementa mismo interface que Database::select() para compatibilidad
    public function select($table, $columns = '*', $where = '', $whereParams = [], $orderBy = '', $limit = '') {
        // Carga datos de la tabla desde JSON
        $data = $this->loadTable($table);

        if (empty($data)) {
            return [];
        }

        // Aplica filtros WHERE llamando a applyWhere()
        if ($where) {
            $data = $this->applyWhere($data, $where, $whereParams);
        }

        // Aplica ORDER BY (implementación básica)
        if ($orderBy) {
            $data = $this->applyOrderBy($data, $orderBy);
        }

        // Aplica LIMIT cortando el array
        if ($limit && is_numeric($limit)) {
            $data = array_slice($data, 0, (int)$limit);
        }

        return $data;
    }

    // selectOne: Obtiene un solo registro
    // Wrapper de select() con LIMIT 1, retorna primer resultado o null
    public function selectOne($table, $columns = '*', $where = '', $whereParams = []) {
        $results = $this->select($table, $columns, $where, $whereParams, '', '1');
        return !empty($results) ? $results[0] : null;
    }

    // insert: Inserta nuevo registro en archivo JSON
    // Carga datos existentes, genera ID auto-incrementable, agrega timestamps
    // Guarda datos actualizados llamando a saveTable()
    // Retorna ID del nuevo registro o false si falla
    public function insert($table, $data) {
        // Carga registros existentes
        $tableData = $this->loadTable($table);

        // Calcula próximo ID auto-incrementable buscando el máximo actual
        $maxId = 0;
        foreach ($tableData as $row) {
            if (isset($row['id']) && $row['id'] > $maxId) {
                $maxId = $row['id'];
            }
        }

        $data['id'] = $maxId + 1;

        // Agrega timestamps automáticamente si no existen
        if (!isset($data['created_at'])) {
            $data['created_at'] = date('Y-m-d H:i:s');
        }
        if (!isset($data['updated_at'])) {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }

        // Agrega nuevo registro al array
        $tableData[] = $data;

        // Guarda en archivo JSON con file locking
        if ($this->saveTable($table, $tableData)) {
            return $data['id'];
        }

        return false;
    }

    // update: Actualiza registros que cumplan condición WHERE
    // Carga datos, itera buscando registros que coincidan con WHERE
    // Actualiza campos y timestamp updated_at
    // Guarda cambios y retorna cantidad de registros modificados
    public function update($table, $data, $where, $whereParams = []) {
        // Carga todos los registros
        $tableData = $this->loadTable($table);
        $updated = 0;

        // Itera sobre registros buscando coincidencias con WHERE
        for ($i = 0; $i < count($tableData); $i++) {
            if ($this->matchesWhere($tableData[$i], $where, $whereParams)) {
                // Actualiza campos del registro
                foreach ($data as $key => $value) {
                    $tableData[$i][$key] = $value;
                }
                // Actualiza timestamp
                $tableData[$i]['updated_at'] = date('Y-m-d H:i:s');
                $updated++;
            }
        }

        // Si hubo cambios, guarda en archivo
        if ($updated > 0) {
            $this->saveTable($table, $tableData);
        }

        return $updated;
    }

    // delete: Elimina registros que cumplan condición WHERE
    // Carga datos, filtra registros que NO coincidan con WHERE (los mantiene)
    // Guarda array filtrado y retorna cantidad de registros eliminados
    public function delete($table, $where, $whereParams = []) {
        $tableData = $this->loadTable($table);
        $deleted = 0;
        $newData = [];

        // Itera manteniendo solo registros que NO coincidan con WHERE
        foreach ($tableData as $row) {
            if (!$this->matchesWhere($row, $where, $whereParams)) {
                $newData[] = $row;
            } else {
                $deleted++;
            }
        }

        // Si hubo eliminaciones, guarda datos actualizados
        if ($deleted > 0) {
            $this->saveTable($table, $newData);
        }

        return $deleted;
    }

    private function applyWhere($data, $where, $whereParams) {
        $filtered = [];

        foreach ($data as $row) {
            if ($this->matchesWhere($row, $where, $whereParams)) {
                $filtered[] = $row;
            }
        }

        return $filtered;
    }

    private function matchesWhere($row, $where, $whereParams) {
        // Implementación básica de WHERE para casos comunes

        // Si no hay WHERE, retornar true
        if (empty($where)) {
            return true;
        }

        // Normalizar whereParams: convertir array indexado a array asociativo
        $params = [];
        if (!empty($whereParams)) {
            // Si es array indexado [valor1, valor2], extraer valores
            if (isset($whereParams[0])) {
                $params = $whereParams;
            } else {
                // Si ya tiene claves nombradas, usar tal cual
                $params = $whereParams;
            }
        }

        // Reemplazar named parameters (:nombre) con sus valores
        $whereCopy = $where;
        foreach ($params as $key => $value) {
            if (is_string($key) && strpos($key, ':') === 0) {
                // Es un named parameter como :cliente_id
                if (is_bool($value)) {
                    $value = $value ? '1' : '0';
                }
                $whereCopy = str_replace($key, "'" . $value . "'", $whereCopy);
            }
        }

        // Reemplazar ? con valores en orden
        $paramIndex = 0;
        while (strpos($whereCopy, '?') !== false && isset($params[$paramIndex])) {
            $value = $params[$paramIndex];
            // Si es booleano, convertir a 1/0
            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }
            $whereCopy = preg_replace('/\?/', "'" . $value . "'", $whereCopy, 1);
            $paramIndex++;
        }

        // Manejar condiciones con AND
        if (stripos($whereCopy, ' AND ') !== false) {
            $conditions = preg_split('/\s+AND\s+/i', $whereCopy);
            foreach ($conditions as $condition) {
                if (!$this->evaluateCondition($row, trim($condition))) {
                    return false;
                }
            }
            return true;
        }

        // Evaluar condiciones simples
        // Para username = 'valor'
        if (preg_match("/username\s*=\s*'([^']+)'/", $whereCopy, $matches)) {
            return isset($row['username']) && $row['username'] === $matches[1];
        }

        // Para email = 'valor'
        if (preg_match("/email\s*=\s*'([^']+)'/", $whereCopy, $matches)) {
            return isset($row['email']) && $row['email'] === $matches[1];
        }

        // Para id = 'valor' o id = valor (normalizado)
        if (preg_match("/\bid\s*=\s*'?(\d+)'?/", $whereCopy, $matches)) {
            return isset($row['id']) && strval($row['id']) === strval($matches[1]);
        }

        // Para user_id = 'valor' o user_id = valor (normalizado)
        if (preg_match("/user_id\s*=\s*'?(\d+)'?/", $whereCopy, $matches)) {
            return isset($row['user_id']) && strval($row['user_id']) === strval($matches[1]);
        }

        // Para categoria_id = 'valor' (normalizado)
        if (preg_match("/categoria_id\s*=\s*'?(\d+)'?/", $whereCopy, $matches)) {
            return isset($row['categoria_id']) && strval($row['categoria_id']) === strval($matches[1]);
        }

        // Para cliente_id = 'valor' (normalizado)
        if (preg_match("/cliente_id\s*=\s*'?(\d+)'?/", $whereCopy, $matches)) {
            return isset($row['cliente_id']) && strval($row['cliente_id']) === strval($matches[1]);
        }

        // Para consulta_id = 'valor' (normalizado)
        if (preg_match("/consulta_id\s*=\s*'?(\d+)'?/", $whereCopy, $matches)) {
            return isset($row['consulta_id']) && strval($row['consulta_id']) === strval($matches[1]);
        }

        // Para carpeta_id = 'valor' (normalizado)
        if (preg_match("/carpeta_id\s*=\s*'?(\d+)'?/", $whereCopy, $matches)) {
            return isset($row['carpeta_id']) && strval($row['carpeta_id']) === strval($matches[1]);
        }

        // Para parent_id = 'valor' (normalizado)
        if (preg_match("/parent_id\s*=\s*'?(\d+)'?/", $whereCopy, $matches)) {
            return isset($row['parent_id']) && strval($row['parent_id']) === strval($matches[1]);
        }

        // Para ruta_archivo = 'valor'
        if (preg_match("/ruta_archivo\s*=\s*'([^']+)'/", $whereCopy, $matches)) {
            return isset($row['ruta_archivo']) && $row['ruta_archivo'] == $matches[1];
        }

        // Para rut_empresa = 'valor'
        if (preg_match("/rut_empresa\s*=\s*'([^']+)'/", $whereCopy, $matches)) {
            return isset($row['rut_empresa']) && $row['rut_empresa'] == $matches[1];
        }

        // Para is_active = TRUE/1/'1'
        if (preg_match("/is_active\s*=\s*('1'|TRUE|true|1)/", $whereCopy)) {
            return isset($row['is_active']) && $row['is_active'];
        }

        // Para is_active = FALSE/0/'0'
        if (preg_match("/is_active\s*=\s*('0'|FALSE|false|0)/", $whereCopy)) {
            return isset($row['is_active']) && !$row['is_active'];
        }

        // Soporte para parámetros nombrados :nombre
        foreach ($whereParams as $key => $value) {
            if (strpos($key, ':') === 0) {
                $fieldName = substr($key, 1);
                if (strpos($where, $key) !== false) {
                    return isset($row[$fieldName]) && $row[$fieldName] == $value;
                }
            }
        }

        // Si no se pudo evaluar la condición, retornar false por seguridad
        error_log("JsonDatabase: No se pudo evaluar WHERE clause: $where con params: " . json_encode($whereParams));
        return false;
    }

    private function evaluateCondition($row, $condition) {
        // Para id = 'valor' (normalizado a string para comparación confiable)
        if (preg_match("/^id\s*=\s*'?(\d+)'?$/", $condition, $matches)) {
            return isset($row['id']) && strval($row['id']) === strval($matches[1]);
        }

        // Para cliente_id = 'valor' (normalizado a string para comparación confiable)
        if (preg_match("/^cliente_id\s*=\s*'?(\d+)'?$/", $condition, $matches)) {
            return isset($row['cliente_id']) && strval($row['cliente_id']) === strval($matches[1]);
        }

        // Para consulta_id = 'valor' (normalizado a string para comparación confiable)
        if (preg_match("/^consulta_id\s*=\s*'?(\d+)'?$/", $condition, $matches)) {
            return isset($row['consulta_id']) && strval($row['consulta_id']) === strval($matches[1]);
        }

        // Para categoria_id = 'valor' (normalizado a string para comparación confiable)
        if (preg_match("/^categoria_id\s*=\s*'?(\d+)'?$/", $condition, $matches)) {
            return isset($row['categoria_id']) && strval($row['categoria_id']) === strval($matches[1]);
        }

        // Para carpeta_id = 'valor' (normalizado a string para comparación confiable)
        if (preg_match("/^carpeta_id\s*=\s*'?(\d+)'?$/", $condition, $matches)) {
            return isset($row['carpeta_id']) && strval($row['carpeta_id']) === strval($matches[1]);
        }

        // Para parent_id = 'valor' (normalizado a string para comparación confiable)
        if (preg_match("/^parent_id\s*=\s*'?(\d+)'?$/", $condition, $matches)) {
            return isset($row['parent_id']) && strval($row['parent_id']) === strval($matches[1]);
        }

        // Para es_admin = '0' o '1'
        if (preg_match("/^es_admin\s*=\s*'?([01])'?$/", $condition, $matches)) {
            return isset($row['es_admin']) && $row['es_admin'] == $matches[1];
        }

        // Para leido = '0' o '1'
        if (preg_match("/^leido\s*=\s*'?([01])'?$/", $condition, $matches)) {
            return isset($row['leido']) && $row['leido'] == $matches[1];
        }

        // Para nombre = 'valor'
        if (preg_match("/nombre\s*=\s*'([^']+)'/", $condition, $matches)) {
            return isset($row['nombre']) && $row['nombre'] === $matches[1];
        }

        // Para is_active = '1' o is_active = TRUE
        if (preg_match("/is_active\s*=\s*'?(1|TRUE|true)'?/i", $condition)) {
            return isset($row['is_active']) && $row['is_active'];
        }

        // Para cualquier campo = valor genérico
        if (preg_match("/(\w+)\s*=\s*'([^']+)'/", $condition, $matches)) {
            $field = $matches[1];
            $value = $matches[2];
            return isset($row[$field]) && $row[$field] == $value;
        }

        return false;
    }

    private function applyOrderBy($data, $orderBy) {
        // Implementación básica de ORDER BY
        if (strpos($orderBy, 'username') !== false) {
            usort($data, function($a, $b) {
                return strcmp($a['username'] ?? '', $b['username'] ?? '');
            });
        } elseif (strpos($orderBy, 'nombre') !== false) {
            usort($data, function($a, $b) {
                return strcmp($a['nombre'] ?? '', $b['nombre'] ?? '');
            });
        } elseif (strpos($orderBy, 'created_at') !== false) {
            usort($data, function($a, $b) {
                return strcmp($a['created_at'] ?? '', $b['created_at'] ?? '');
            });
        }

        return $data;
    }

    // Métodos específicos para compatibilidad
    public function getDashboardStats() {
        $usuarios = $this->loadTable('usuarios');
        $clientes = $this->loadTable('clientes');
        $documentos = $this->loadTable('documentos');
        $tipos = $this->loadTable('tipos_documento');

        return [
            'usuarios' => count(array_filter($usuarios, function($u) {
                return $u['is_active'] ?? false;
            })),
            'clientes' => count($clientes),
            'documentos' => count($documentos),
            'categorias' => count(array_filter($tipos, function($t) {
                return $t['is_active'] ?? false;
            }))
        ];
    }

    public function getTotalDocumentosPorCategoria() {
        $tipos = $this->loadTable('tipos_documento');
        $documentos = $this->loadTable('documentos');

        // Contar documentos por categoría
        $counts = [];
        foreach ($documentos as $doc) {
            $categoriaId = $doc['categoria_id'] ?? 0;
            $counts[$categoriaId] = ($counts[$categoriaId] ?? 0) + 1;
        }

        // Agregar conteo a tipos de documento
        foreach ($tipos as &$tipo) {
            $tipo['total_documentos'] = $counts[$tipo['id']] ?? 0;
        }

        return array_filter($tipos, function($t) {
            return $t['is_active'] ?? false;
        });
    }

    public function query($sql, $params = []) {
        // Para compatibilidad - no implementado para JSON
        throw new Exception("Raw SQL queries not supported in JSON mode");
    }
}
?>