# Fix de Error 500 en Producción - Sistema JSON

**Fecha:** 2025-12-04
**Sistema:** Almacenamiento basado en archivos JSON
**Problema:** Error 500 - Column not found: 'user_id'

---

## 🔍 Diagnóstico del Problema

El sistema usa **archivos JSON** en lugar de MySQL. El error ocurre porque:

1. ✅ El archivo `data/usuarios.json` tiene un usuario cliente (id=2, username='cliente1')
2. ❌ El archivo `data/clientes.json` estaba **VACÍO**
3. ⚠️ Al hacer login, el código busca el cliente asociado usando `Cliente::findByUserId()`
4. 💥 Como no hay registros en `clientes.json`, falla y da error 500

---

## ✅ Solución Aplicada (Desarrollo)

He creado el registro faltante en `data/clientes.json`:

```json
[
    {
        "id": 1,
        "user_id": 2,
        "razon_social": "Empresa Demo S.A.",
        "rut_empresa": "99999999-9",
        "email": "cliente1@empresa.com",
        "telefono": null,
        "direccion": null,
        "created_at": "2024-01-01 00:00:00",
        "updated_at": "2024-01-01 00:00:00"
    }
]
```

**Nota importante:** El campo `user_id: 2` vincula este cliente con el usuario de id=2 en `usuarios.json`.

---

## 🚀 Pasos para Aplicar en Producción

### Opción A: Crear el archivo clientes.json manualmente (Recomendada)

#### 1. Conectarse al servidor via FTP/SFTP o cPanel File Manager

#### 2. Navegar al directorio `data/`

```
/home/araybust/public_html/clientes.araybustamante.cl/data/
```

#### 3. Verificar archivos existentes

Deberías ver:
- `usuarios.json`
- `clientes.json` (probablemente vacío o con `[]`)
- `documentos.json`
- `notificaciones.json`
- etc.

#### 4. Identificar los usuarios cliente en `usuarios.json`

Descarga y abre `usuarios.json` para ver qué usuarios tienen `"role": "cliente"`.

Ejemplo:
```json
[
    {
        "id": 1,
        "username": "admin",
        "role": "admin",
        ...
    },
    {
        "id": 5,
        "username": "empresa_abc",
        "email": "contacto@empresa-abc.cl",
        "role": "cliente",  ← Este es un cliente
        ...
    }
]
```

#### 5. Crear/Actualizar `clientes.json`

Para cada usuario con role='cliente', crea un registro en `clientes.json`:

```json
[
    {
        "id": 1,
        "user_id": 5,  ← Mismo ID que el usuario en usuarios.json
        "razon_social": "Empresa ABC Ltda",  ← Nombre de la empresa
        "rut_empresa": "12345678-9",  ← RUT de la empresa
        "email": "contacto@empresa-abc.cl",  ← Email del cliente
        "telefono": "+56912345678",  ← Opcional
        "direccion": "Santiago, Chile",  ← Opcional
        "created_at": "2024-01-01 00:00:00",
        "updated_at": "2024-01-01 00:00:00"
    }
]
```

**Si tienes MÚLTIPLES clientes:**

```json
[
    {
        "id": 1,
        "user_id": 5,
        "razon_social": "Empresa ABC Ltda",
        "rut_empresa": "12345678-9",
        "email": "contacto@empresa-abc.cl",
        "telefono": null,
        "direccion": null,
        "created_at": "2024-01-01 00:00:00",
        "updated_at": "2024-01-01 00:00:00"
    },
    {
        "id": 2,
        "user_id": 7,
        "razon_social": "Comercial XYZ S.A.",
        "rut_empresa": "98765432-1",
        "email": "admin@xyz.cl",
        "telefono": "+56987654321",
        "direccion": "Valparaíso, Chile",
        "created_at": "2024-01-01 00:00:00",
        "updated_at": "2024-01-01 00:00:00"
    }
]
```

#### 6. Guardar y dar permisos correctos

```bash
# Permisos del archivo (via SSH o File Manager)
chmod 644 data/clientes.json

# Verificar que el propietario sea correcto
chown usuario:usuario data/clientes.json
```

#### 7. Probar el login

1. Ve a la página de login del cliente
2. Ingresa las credenciales
3. Deberías ser redirigido al dashboard correctamente

---

### Opción B: Usar un script PHP para generar el archivo

Crea un archivo temporal `fix_clientes.php` en el servidor:

```php
<?php
// fix_clientes.php - Ejecutar UNA vez y luego borrar

// Leer usuarios
$usuariosJson = file_get_contents(__DIR__ . '/data/usuarios.json');
$usuarios = json_decode($usuariosJson, true);

// Crear clientes para todos los usuarios con role='cliente'
$clientes = [];
$clienteId = 1;

foreach ($usuarios as $usuario) {
    if ($usuario['role'] === 'cliente') {
        $clientes[] = [
            'id' => $clienteId++,
            'user_id' => $usuario['id'],
            'razon_social' => 'Empresa de ' . $usuario['username'],
            'rut_empresa' => '99999999-' . $usuario['id'],
            'email' => $usuario['email'],
            'telefono' => null,
            'direccion' => null,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
    }
}

// Guardar en clientes.json
$clientesJson = json_encode($clientes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__ . '/data/clientes.json', $clientesJson);

echo "✅ Se crearon " . count($clientes) . " clientes\n";
echo "<pre>" . $clientesJson . "</pre>";
?>
```

**Pasos:**
1. Sube `fix_clientes.php` a la raíz del proyecto
2. Accede via navegador: `https://clientes.araybustamante.cl/fix_clientes.php`
3. Verifica que se crearon los clientes
4. **BORRA el archivo** `fix_clientes.php` inmediatamente

---

## 🧪 Verificación

### 1. Verificar estructura de archivos JSON

```bash
# Via SSH
ls -lah data/

# Deberías ver:
# - usuarios.json (con datos)
# - clientes.json (con datos) ← Importante
```

### 2. Verificar contenido

```bash
cat data/clientes.json
```

Debería mostrar un array con al menos un cliente con `user_id` válido.

### 3. Verificar vinculación

Para cada cliente en `clientes.json`, debe existir un usuario con ese ID en `usuarios.json`:

```json
// clientes.json
{
    "id": 1,
    "user_id": 5,  ← Debe existir un usuario con id=5
    ...
}

// usuarios.json
{
    "id": 5,  ← Mismo ID
    "username": "empresa_abc",
    "role": "cliente",
    ...
}
```

### 4. Probar el login

1. Abre la página de login del cliente
2. Ingresa credenciales de un usuario con role='cliente'
3. ✅ Debería redirigir al dashboard sin error 500
4. ✅ Debería ver el nombre de la empresa en el dashboard

---

## 🐛 Troubleshooting

### Error: "Ruta no encontrada" para api/auth/login

**Causa:** El .htaccess no está configurado correctamente o no existe.

**Solución:**
```bash
# Verificar que existe
ls -la .htaccess

# Si no existe, asegúrate de que esté en la raíz del proyecto
```

### Login sigue dando error 500

**Posibles causas:**
1. El archivo `clientes.json` tiene sintaxis JSON inválida
2. Los permisos del archivo son incorrectos
3. El `user_id` en clientes no coincide con ningún usuario

**Solución:**
```bash
# Validar sintaxis JSON
php -r "json_decode(file_get_contents('data/clientes.json')); echo json_last_error_msg();"

# Verificar permisos
chmod 644 data/clientes.json

# Ver logs de error
tail -f ~/logs/error_log
```

### El dashboard no muestra el nombre de la empresa

**Causa:** El cliente no tiene el campo `razon_social`.

**Solución:**
Edita `clientes.json` y asegúrate de que cada cliente tenga:
```json
{
    "razon_social": "Nombre de la Empresa S.A."
}
```

---

## 📝 Estructura Completa del Cliente

```json
{
    "id": 1,                    // ID único del cliente (auto-incrementa)
    "user_id": 5,               // ID del usuario en usuarios.json (REQUERIDO)
    "razon_social": "...",      // Nombre legal de la empresa (REQUERIDO)
    "rut_empresa": "12345678-9", // RUT chileno formato XX-X (REQUERIDO)
    "email": "...",             // Email de contacto (REQUERIDO)
    "telefono": "+56912345678", // Teléfono (OPCIONAL)
    "direccion": "...",         // Dirección física (OPCIONAL)
    "created_at": "...",        // Fecha de creación
    "updated_at": "..."         // Fecha última actualización
}
```

---

## 📦 Archivos Modificados

### En Desarrollo:
- ✅ `data/clientes.json` - Agregado cliente de ejemplo
- ✅ `client/dashboard/index.php` - Eliminado setupSessionToken
- ✅ `index.php` - Landing page corporativo

### Para Producción:
- 📤 Subir: `client/dashboard/index.php`
- 📤 Subir: `index.php`
- 📝 Crear/Editar: `data/clientes.json` (según usuarios existentes)

---

## 🎯 Checklist Final

Antes de dar por terminado:

- [ ] Todos los usuarios con role='cliente' tienen un registro en `clientes.json`
- [ ] Cada `user_id` en clientes coincide con un `id` en usuarios
- [ ] Los archivos JSON tienen sintaxis válida (sin comas extras)
- [ ] Los permisos son 644 para archivos JSON
- [ ] El login funciona sin error 500
- [ ] El dashboard muestra correctamente el nombre de la empresa
- [ ] Se eliminó cualquier script temporal de fix

---

## 📞 Notas Importantes

1. **Respaldo:** Siempre respalda `data/` antes de hacer cambios
   ```bash
   tar -czf backup_data_$(date +%Y%m%d).tar.gz data/
   ```

2. **Permisos:** Los archivos JSON deben ser escribibles por PHP
   ```bash
   chmod 755 data/
   chmod 644 data/*.json
   ```

3. **Nuevos clientes:** Cuando un usuario nuevo se registre, automáticamente se creará su registro en `clientes.json` con `user_id` correcto

4. **Sin Base de Datos:** Este sistema NO usa MySQL, ignora cualquier referencia a base de datos en los logs
