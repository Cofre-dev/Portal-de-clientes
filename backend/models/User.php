<?php

// User: Modelo para gestión de usuarios del sistema
// Maneja operaciones CRUD sobre tabla 'usuarios'
// Incluye autenticación con bcrypt, validación de duplicados
// Gestiona roles (admin/cliente) y flag de cambio obligatorio de password
// Convive con Cliente.php (relación 1:1 para usuarios cliente)
// Es usado por Auth.php para login/register y por AuthController
require_once __DIR__ . '/../config/Database.php';

class User {
    private $db;

    // __construct: Inicializa instancia de Database (Singleton)
    // Obtiene conexión a BD (MySQL o JsonDatabase) mediante Database::getInstance()
    public function __construct() {
        $this->db = Database::getInstance();
    }

    // findByUsername: Busca usuario por username único
    // Retorna array con datos del usuario o null si no existe
    // Es llamado por Auth::login() para autenticar
    // Usa named parameter (:username) para prevenir SQL injection
    public function findByUsername($username) {
        return $this->db->selectOne('usuarios', '*', 'username = :username', [':username' => $username]);
    }

    // findByEmail: Busca usuario por email único
    // Retorna array con datos del usuario o null si no existe
    // Es llamado por create() para validar que email no esté duplicado
    // Usado en registro y validaciones de unicidad
    public function findByEmail($email) {
        return $this->db->selectOne('usuarios', '*', 'email = :email', [':email' => $email]);
    }

    // findByRole: Obtiene todos los usuarios con un rol específico
    // Roles disponibles: 'admin' o 'cliente'
    // Retorna array de usuarios o array vacío
    // Es llamado por ConsultasController para obtener todos los admins y notificarlos
    public function findByRole($role) {
        return $this->db->select('usuarios', '*', 'role = :role', [':role' => $role]);
    }

    // findById: Busca usuario por ID primary key
    // Retorna array con datos del usuario o null si no existe
    // Es llamado por Auth y controladores para obtener datos de usuario actual
    public function findById($id) {
        return $this->db->selectOne('usuarios', '*', 'id = :id', [':id' => $id]);
    }

    // create: Crea un nuevo usuario en el sistema
    // Valida que username y email sean únicos llamando a findByUsername() y findByEmail()
    // Hashea password con bcrypt (PASSWORD_DEFAULT) para almacenamiento seguro
    // Establece flag debe_cambiar_password=true por defecto (seguridad)
    // Retorna ID del usuario creado o false si falla
    // Es llamado por Auth::register() al registrar nuevos usuarios
    // Lanza excepción si username o email ya existen
    public function create($userData) {
        try {
            // Valida unicidad de username
            if ($this->findByUsername($userData['username'])) {
                throw new Exception('El nombre de usuario ya existe');
            }

            // Valida unicidad de email
            if ($this->findByEmail($userData['email'])) {
                throw new Exception('El email ya está registrado');
            }

            // Hashea password con bcrypt antes de almacenar (nunca guardar passwords en texto plano)
            // PASSWORD_DEFAULT usa bcrypt con cost factor 10
            $userData['password'] = password_hash($userData['password'], PASSWORD_DEFAULT);

            // Por seguridad, fuerza cambio de password en primer login
            // Solo se omite si se especifica explícitamente false (ej: auto-registro de clientes)
            if (!isset($userData['debe_cambiar_password'])) {
                $userData['debe_cambiar_password'] = true;
            }

            // Inserta en tabla usuarios, retorna ID auto-increment
            $userId = $this->db->insert('usuarios', $userData);

            if ($userId) {
                return $userId; // Retorna solo ID, no objeto completo
            }

            return false;

        } catch (Exception $e) {
            // Re-lanza excepción con mensaje contextual
            throw new Exception('Error al crear usuario: ' . $e->getMessage());
        }
    }

    // update: Actualiza datos de un usuario existente
    // Si se incluye nueva password, la hashea con bcrypt antes de guardar
    // Retorna usuario actualizado o false si falla
    // Es llamado por cambiarPassword() y por AuthController para actualizar perfil
    public function update($id, $userData) {
        try {
            // Si se está actualizando password, hash con bcrypt
            if (isset($userData['password'])) {
                $userData['password'] = password_hash($userData['password'], PASSWORD_DEFAULT);
            }

            // Actualiza registro usando prepared statement
            $updated = $this->db->update('usuarios', $userData, 'id = ?', [$id]);

            // Si actualizó al menos 1 registro, retorna datos actualizados
            if ($updated) {
                return $this->findById($id);
            }

            return false;

        } catch (Exception $e) {
            throw new Exception('Error al actualizar usuario: ' . $e->getMessage());
        }
    }

    // delete: Elimina un usuario del sistema
    // Retorna cantidad de registros eliminados
    // Cuidado: puede afectar registros relacionados según foreign keys
    public function delete($id) {
        try {
            return $this->db->delete('usuarios', 'id = ?', [$id]);
        } catch (Exception $e) {
            throw new Exception('Error al eliminar usuario: ' . $e->getMessage());
        }
    }

    // verifyPassword: Verifica si una password en texto plano coincide con el hash almacenado
    // Usa password_verify() de PHP que compara contra bcrypt hash de forma segura
    // Retorna true si coincide, false si no
    // Es llamado por Auth::login() para validar credenciales
    // También usado por cambiarPassword() para validar password actual
    public function verifyPassword($user, $password) {
        return password_verify($password, $user['password']);
    }

    public function getAll($filters = []) {
        $where = '';
        $params = [];

        if (isset($filters['role'])) {
            $where = 'role = ?';
            $params[] = $filters['role'];
        }

        if (isset($filters['is_active'])) {
            $where .= ($where ? ' AND ' : '') . 'is_active = ?';
            $params[] = $filters['is_active'];
        }

        return $this->db->select('usuarios', '*', $where, $params, 'created_at DESC');
    }

    public function getTotalCount($filters = []) {
        $where = '';
        $params = [];

        if (isset($filters['role'])) {
            $where = 'role = ?';
            $params[] = $filters['role'];
        }

        if (isset($filters['is_active'])) {
            $where .= ($where ? ' AND ' : '') . 'is_active = ?';
            $params[] = $filters['is_active'];
        }

        $result = $this->db->selectOne('usuarios', 'COUNT(*) as total', $where, $params);
        return $result ? $result['total'] : 0;
    }

    public function setActive($id, $isActive) {
        return $this->update($id, ['is_active' => $isActive ? 1 : 0]);
    }

    public function getClientesWithUsers() {
        $sql = "
            SELECT
                u.id as user_id,
                u.username,
                u.email,
                u.is_active,
                u.created_at,
                c.id as cliente_id,
                c.razon_social,
                c.rut_empresa,
                c.telefono,
                c.direccion
            FROM usuarios u
            LEFT JOIN clientes c ON u.id = c.user_id
            WHERE u.role = 'cliente'
            ORDER BY u.created_at DESC
        ";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    // cambiarPassword: Cambia la contraseña de un usuario con validaciones
    // Valida password actual llamando a verifyPassword()
    // Verifica que nueva password sea diferente a la actual
    // Actualiza password y desactiva flag debe_cambiar_password
    // Llama internamente a update() que hashea la nueva password con bcrypt
    // Es llamado por AuthController::cambiarPassword() desde el frontend
    // Retorna true si se actualizó, false si no
    public function cambiarPassword($userId, $passwordActual, $passwordNueva) {
        try {
            // Obtiene usuario completo incluyendo password hash
            $user = $this->findById($userId);

            if (!$user) {
                throw new Exception('Usuario no encontrado');
            }

            // Verifica que password actual sea correcta comparando con hash almacenado
            if (!$this->verifyPassword($user, $passwordActual)) {
                throw new Exception('La contraseña actual es incorrecta');
            }

            // Previene que usuario establezca la misma password (mala práctica de seguridad)
            if ($passwordActual === $passwordNueva) {
                throw new Exception('La nueva contraseña debe ser diferente a la actual');
            }

            // Actualiza password y desactiva flag de cambio obligatorio
            // update() se encarga de hashear la nueva password
            $updated = $this->update($userId, [
                'password' => $passwordNueva,
                'debe_cambiar_password' => false,
                'updated_at' => date('Y-m-d H:i:s')
            ]);

            return $updated !== false;

        } catch (Exception $e) {
            throw new Exception('Error al cambiar contraseña: ' . $e->getMessage());
        }
    }

    public function marcarCambioPasswordObligatorio($userId) {
        try {
            return $this->update($userId, [
                'debe_cambiar_password' => true,
                'updated_at' => date('Y-m-d H:i:s')
            ]);
        } catch (Exception $e) {
            throw new Exception('Error al marcar cambio de password: ' . $e->getMessage());
        }
    }
}