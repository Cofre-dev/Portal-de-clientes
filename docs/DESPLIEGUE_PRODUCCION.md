# 🚀 Guía de Despliegue a Producción

## Resumen del Problema Encontrado

El sistema estaba configurado para usar **JsonDatabase** (archivos JSON) en lugar de MySQL, lo que causaba errores 401 al intentar login en producción porque no encontraba los usuarios en la base de datos real.

---

## ✅ Cambios Realizados (Ya Aplicados)

### 1. **Database.php** - Corregido para usar MySQL
**Archivo:** `backend/config/Database.php`
**Línea:** 195-203

**Cambio:**
```php
// ANTES (❌ INCORRECTO)
self::$instance = JsonDatabase::getInstance();

// AHORA (✅ CORRECTO)
self::$instance = new self();
```

Este cambio hace que el sistema use MySQL en producción en lugar de archivos JSON.

---

## 📋 Pasos para Desplegar

### Paso 1: Verificar Credenciales de Base de Datos

Abre `backend/config/Database.php` y verifica las líneas 48-54:

```php
// Configuración de producción
$this->host = 'localhost';
$this->port = '3306';
$this->dbname = 'araybust_documentos';
$this->username = 'araybust_mcofre';
$this->password = 'Mat.FVC965';
```

**Verifica que:**
- ✅ El nombre de la base de datos existe en tu servidor
- ✅ El usuario MySQL existe y tiene permisos
- ✅ La contraseña es correcta

### Paso 2: Subir Archivos Modificados

Sube estos archivos a tu servidor en `https://clientes.araybustamante.cl/`:

```
backend/config/Database.php          (OBLIGATORIO - Fix principal)
client/dashboard/index.php           (Fix de redirect loop)
test_db_connection.php               (Script de diagnóstico)
```

### Paso 3: Ejecutar Script de Diagnóstico

Una vez subido `test_db_connection.php`, accede a:

```
https://clientes.araybustamante.cl/test_db_connection.php
```

Este script te mostrará:
- ✅ Si PHP puede conectarse a MySQL
- ✅ Si la extensión PDO está habilitada
- ✅ Si la base de datos existe
- ✅ Si las tablas están creadas
- ✅ Lista de usuarios en la base de datos

### Paso 4: Resolver Problemas (Si los hay)

#### ❌ Error: "Base de datos no existe"
```sql
CREATE DATABASE araybust_documentos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

#### ❌ Error: "Usuario o contraseña incorrectos"
```sql
CREATE USER 'araybust_mcofre'@'localhost' IDENTIFIED BY 'Mat.FVC965';
GRANT ALL PRIVILEGES ON araybust_documentos.* TO 'araybust_mcofre'@'localhost';
FLUSH PRIVILEGES;
```

#### ❌ Error: "Tablas no existen"
Ejecuta `setup_database.php` o crea las tablas manualmente.

### Paso 5: Probar el Login

Una vez que el script de diagnóstico muestre ✅ todo en verde:

1. Ve a `https://clientes.araybustamante.cl/`
2. Intenta hacer login con un usuario válido
3. Debería funcionar correctamente

### Paso 6: ELIMINAR el Script de Diagnóstico

**⚠️ IMPORTANTE:** Por seguridad, elimina el archivo de diagnóstico:

```bash
rm test_db_connection.php
```

O elimínalo manualmente desde tu panel de hosting/FTP.

---

## 🔍 Verificación de la Base de Datos

### Conectarse a MySQL en el servidor

```bash
mysql -u araybust_mcofre -p'Mat.FVC965'
```

### Verificar que la base de datos existe

```sql
SHOW DATABASES;
USE araybust_documentos;
SHOW TABLES;
```

### Verificar usuarios

```sql
SELECT id, username, email, role, is_active FROM usuarios;
```

Deberías ver todos tus usuarios listados. Si no hay usuarios, necesitas crearlos.

### Crear un usuario admin de prueba (si no existe)

```sql
INSERT INTO usuarios (username, password, email, role, is_active, debe_cambiar_password)
VALUES (
    'admin',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',  -- password: "password"
    'admin@araybustamante.cl',
    'admin',
    1,
    0
);
```

O con una contraseña personalizada, primero genera el hash en PHP:

```php
<?php
echo password_hash('tu_contraseña_aqui', PASSWORD_DEFAULT);
?>
```

---

## 🔐 Configuraciones de Seguridad (Revisar después)

### 1. CORS en Producción
**Archivo:** `api/index.php` línea 25

Actualmente permite cualquier origen:
```php
header('Access-Control-Allow-Origin: *');
```

**Recomendación:** Cambiar a tu dominio específico:
```php
header('Access-Control-Allow-Origin: https://clientes.araybustamante.cl');
```

### 2. Display Errors
**Archivo:** `api/index.php` línea 3

Ya está deshabilitado correctamente para producción:
```php
ini_set('display_errors', 0);
```

### 3. Secret Key para JWT
**Archivo:** `backend/config/Auth.php` línea 21

Actualmente usa una clave por defecto. **Recomendación:** Usar variable de entorno:

En tu servidor, crea un archivo `.env` o configura la variable:
```bash
export APP_SECRET="tu_clave_super_secreta_aleatoria_aqui"
```

---

## 📊 Detección Automática de Entorno

El sistema detecta automáticamente si está en local o producción mediante `Database.php` líneas 62-79.

**Indicadores de entorno local:**
- Ruta contiene `xampp`
- HTTP_HOST es `localhost`
- SERVER_ADDR es `127.0.0.1` o `::1`

**Si estás en producción, usará:**
- Host: localhost
- Database: araybust_documentos
- User: araybust_mcofre
- Password: Mat.FVC965

---

## ✅ Checklist Final

Antes de considerar el despliegue completo:

- [ ] Archivo `Database.php` subido con el fix
- [ ] Script `test_db_connection.php` ejecutado y muestra todo ✅
- [ ] Puedes hacer login correctamente
- [ ] Script `test_db_connection.php` eliminado del servidor
- [ ] Base de datos tiene usuarios activos
- [ ] Todas las tablas necesarias existen
- [ ] Credenciales de BD son correctas

---

## 🆘 Troubleshooting

### Login sigue dando 401

1. Verifica logs de PHP en el servidor: `tail -f /var/log/php_errors.log`
2. Verifica logs de Apache/Nginx: `tail -f /var/log/apache2/error.log`
3. Ejecuta `test_db_connection.php` y revisa qué dice
4. Verifica que el usuario que intentas usar existe en la BD

### Base de datos no se conecta

1. Verifica que MySQL esté corriendo: `systemctl status mysql`
2. Verifica firewall no bloquee puerto 3306
3. Verifica permisos del usuario: `SHOW GRANTS FOR 'araybust_mcofre'@'localhost';`

### Todo funciona pero es muy lento

1. Verifica índices en las tablas
2. Revisa queries lentas: `SHOW PROCESSLIST;`
3. Considera optimizar tablas: `OPTIMIZE TABLE usuarios;`

---

## 📞 Contacto

Si después de seguir todos estos pasos sigues teniendo problemas, necesitaré:

1. ✅ Confirmación de que `test_db_connection.php` muestra todo verde
2. ✅ El error exacto que aparece en la consola del navegador
3. ✅ Los logs de PHP del servidor (últimas 20 líneas)
4. ✅ Confirmación de que subiste el archivo `Database.php` modificado

---

**Fecha de esta guía:** 2025-12-01
**Versión del sistema:** Portal Clientes ARA & Bustamante v1.0
