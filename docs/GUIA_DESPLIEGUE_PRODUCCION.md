# Guía de Despliegue en Producción - Corrección Error user_id

**Fecha:** 2025-12-04
**Problema:** Error 500 - Column not found: 'user_id' in 'where clause'
**Solución:** Agregar columna `user_id` a la tabla `clientes`

---

## 🔍 Diagnóstico del Problema

El sistema está intentando vincular las tablas `usuarios` y `clientes` mediante una columna `user_id` que **NO existe** en la tabla `clientes` de producción. Esto causa un error SQL 500 que impide el login.

**Error exacto:**
```
SQLSTATE[42S22]: Column not found: 1054 Unknown column 'user_id' in 'where clause'
```

**Archivos afectados:**
- `backend/models/Cliente.php` → método `findByUserId()` (línea 28-29)
- `backend/config/Auth.php` → método `login()` (línea 76-84)
- `backend/controllers/AuthController.php` → método `getSessionToken()` (línea 194-202)

---

## ✅ Solución Implementada

### 1. Actualización del Esquema

Se ha modificado el archivo `backend/config/Database.php` para incluir:
- Columna `user_id INT NULL` en la tabla `clientes`
- Foreign key constraint hacia `usuarios(id)`
- Índice para mejorar rendimiento
- Migración automática para bases de datos existentes

### 2. Script de Migración SQL

Se ha creado el archivo `migration_add_user_id_to_clientes.sql` que contiene:
- Alteración de tabla para agregar columna
- Constraints de foreign key
- Índices
- Script para vincular clientes existentes con usuarios por email

---

## 📋 Pasos para Desplegar en Producción

### Opción A: Migración Manual (Recomendada)

#### 1. Acceder a phpMyAdmin en el servidor de producción

```
https://tu-servidor.com:2083/cpsess[TOKEN]/3rdparty/phpMyAdmin/
```

O mediante SSH/terminal del hosting.

#### 2. Seleccionar la base de datos

Selecciona la base de datos del portal de clientes (probablemente algo como `araybust_portal_clientes` o similar).

#### 3. Ejecutar el script SQL

Ve a la pestaña **SQL** y ejecuta el siguiente código paso por paso:

**Paso 1: Verificar estructura actual**
```sql
DESCRIBE clientes;
```

**Paso 2: Agregar columna user_id**
```sql
ALTER TABLE clientes
ADD COLUMN user_id INT NULL AFTER id;
```

**Paso 3: Agregar foreign key**
```sql
ALTER TABLE clientes
ADD CONSTRAINT fk_clientes_user_id
FOREIGN KEY (user_id) REFERENCES usuarios(id) ON DELETE SET NULL;
```

**Paso 4: Agregar índice**
```sql
ALTER TABLE clientes
ADD INDEX idx_user_id (user_id);
```

**Paso 5: Vincular clientes existentes con usuarios**
```sql
UPDATE clientes c
INNER JOIN usuarios u ON c.correo_contacto = u.email
SET c.user_id = u.id
WHERE c.user_id IS NULL AND u.role = 'cliente';
```

**Paso 6: Verificar resultado**
```sql
SELECT
    c.id,
    c.user_id,
    c.empresa,
    c.correo_contacto,
    u.username,
    u.email
FROM clientes c
LEFT JOIN usuarios u ON c.user_id = u.id;
```

---

### Opción B: Usando el archivo de migración

#### 1. Subir el archivo de migración

Sube el archivo `migration_add_user_id_to_clientes.sql` al servidor via FTP/SFTP o cPanel File Manager.

#### 2. Ejecutar via SSH (si tienes acceso)

```bash
mysql -u [usuario] -p[password] [nombre_bd] < migration_add_user_id_to_clientes.sql
```

#### 3. O ejecutar via phpMyAdmin

1. Abre el archivo `migration_add_user_id_to_clientes.sql` en un editor de texto
2. Copia todo el contenido
3. Pégalo en la pestaña SQL de phpMyAdmin
4. Ejecuta

---

### Opción C: Dejar que el sistema lo haga automáticamente

#### 1. Subir los archivos actualizados

Sube el archivo `backend/config/Database.php` actualizado al servidor.

#### 2. Forzar recreación de tablas

**⚠️ ADVERTENCIA:** Esto borrará todos los datos. Solo usar en desarrollo o si tienes un respaldo completo.

```php
// Agregar temporalmente en algún archivo PHP público:
<?php
require_once 'backend/config/Database.php';
$db = new Database();
// Esto ejecutará las migraciones automáticas
echo "Migración completada";
?>
```

---

## 🧪 Verificación Post-Migración

### 1. Verificar estructura de la tabla

```sql
SHOW CREATE TABLE clientes;
```

Deberías ver la columna `user_id` con su foreign key.

### 2. Verificar datos vinculados

```sql
SELECT COUNT(*) as clientes_vinculados
FROM clientes
WHERE user_id IS NOT NULL;
```

### 3. Probar el login

1. Ve a la página de login del cliente
2. Ingresa credenciales de un cliente existente
3. El login debería funcionar sin error 500
4. Deberías ser redirigido al dashboard correctamente

---

## 🐛 Troubleshooting

### Error: "Cannot add foreign key constraint"

**Causa:** Ya existe una constraint con ese nombre o hay inconsistencia de datos.

**Solución:**
```sql
-- Ver constraints existentes
SHOW CREATE TABLE clientes;

-- Eliminar constraint si existe
ALTER TABLE clientes DROP FOREIGN KEY fk_clientes_user_id;

-- Intentar de nuevo
ALTER TABLE clientes
ADD CONSTRAINT fk_clientes_user_id
FOREIGN KEY (user_id) REFERENCES usuarios(id) ON DELETE SET NULL;
```

### Error: "Column 'user_id' already exists"

**Causa:** La columna ya fue agregada en un intento anterior.

**Solución:**
```sql
-- Verificar si la columna existe
DESCRIBE clientes;

-- Si existe pero sin foreign key, solo agregar la constraint:
ALTER TABLE clientes
ADD CONSTRAINT fk_clientes_user_id
FOREIGN KEY (user_id) REFERENCES usuarios(id) ON DELETE SET NULL;
```

### El login sigue dando error 500

**Posibles causas:**
1. La migración no se ejecutó correctamente
2. Hay otros errores en los logs

**Solución:**
```bash
# Revisar logs de error de PHP
tail -f /home/usuario/logs/error_log

# O en cPanel → Errors
```

---

## 📝 Respaldo (Altamente Recomendado)

**ANTES de ejecutar la migración:**

### 1. Respaldo de la base de datos

```bash
# Via SSH
mysqldump -u [usuario] -p[password] [nombre_bd] > backup_$(date +%Y%m%d_%H%M%S).sql

# Via phpMyAdmin: Exportar → SQL → Ejecutar
```

### 2. Respaldo de archivos

Descarga una copia de los archivos del backend:
```
backend/config/Database.php
backend/models/Cliente.php
backend/config/Auth.php
```

---

## 🎯 Resultado Esperado

Después de ejecutar la migración:

✅ La tabla `clientes` tendrá la columna `user_id`
✅ Los clientes existentes estarán vinculados con sus usuarios
✅ El login funcionará sin error 500
✅ Los usuarios serán redirigidos correctamente al dashboard

---

## 🆘 Soporte

Si encuentras problemas durante la migración:

1. **Revisa los logs:** `/home/usuario/logs/error_log` o cPanel → Errors
2. **Verifica la estructura:** `DESCRIBE clientes;`
3. **Comprueba datos:** Asegúrate de que haya usuarios con role='cliente'
4. **Rollback si es necesario:** Restaura el respaldo de la base de datos

---

## 📦 Archivos Modificados en Este Fix

- ✏️ `backend/config/Database.php` - Esquema actualizado con columna user_id
- ✏️ `client/dashboard/index.php` - Eliminado setupSessionToken, usa checkAuth como admin
- ✏️ `index.php` - Nuevo landing page corporativo
- 🆕 `migration_add_user_id_to_clientes.sql` - Script de migración
- 🆕 `GUIA_DESPLIEGUE_PRODUCCION.md` - Este documento
