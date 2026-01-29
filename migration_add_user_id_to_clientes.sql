-- =====================================================
-- MIGRACIÓN: Agregar columna user_id a tabla clientes
-- Fecha: 2025-12-04
-- Descripción: Esta migración agrega la columna user_id
-- a la tabla clientes para vincularla con la tabla usuarios
-- =====================================================

-- Verificar estructura actual de la tabla clientes
DESCRIBE clientes;

-- Agregar columna user_id si no existe
ALTER TABLE clientes
ADD COLUMN IF NOT EXISTS user_id INT NULL AFTER id;

-- Agregar foreign key constraint
ALTER TABLE clientes
ADD CONSTRAINT fk_clientes_user_id
FOREIGN KEY (user_id) REFERENCES usuarios(id) ON DELETE SET NULL;

-- Agregar índice para mejorar rendimiento
ALTER TABLE clientes
ADD INDEX IF NOT EXISTS idx_user_id (user_id);

-- Verificar que la columna se agregó correctamente
DESCRIBE clientes;

-- Opcional: Vincular clientes existentes con usuarios por email
-- (Solo si hay clientes sin user_id y usuarios con el mismo email)
UPDATE clientes c
INNER JOIN usuarios u ON c.correo_contacto = u.email
SET c.user_id = u.id
WHERE c.user_id IS NULL AND u.role = 'cliente';

-- Verificar resultado
SELECT
    c.id,
    c.user_id,
    c.empresa,
    c.correo_contacto,
    u.username,
    u.email
FROM clientes c
LEFT JOIN usuarios u ON c.user_id = u.id;

-- =====================================================
-- FIN DE LA MIGRACIÓN
-- =====================================================
