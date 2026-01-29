# Cambio de Contraseña Voluntario - Guía de Pruebas con CURL

## Resumen

Se ha implementado la funcionalidad para que tanto **administradores** como **clientes** puedan cambiar su contraseña cuando quieran (no solo en el primer login obligatorio).

---

## Nuevas Características

### ✅ Para Administradores

1. **Botón en el navbar**: "Cambiar Contraseña" (con icono de llave)
2. **Modal cerrable**: El usuario puede cancelar si quiere
3. **Validaciones**:
   - Password actual debe ser correcta
   - Nueva password mínimo 6 caracteres
   - Debe confirmar la nueva password
   - Nueva password debe ser diferente a la actual
4. **Sin recarga**: El modal se cierra y muestra notificación de éxito

### ✅ Para Clientes

1. **Botón en el navbar**: "Cambiar Contraseña" (con icono de llave)
2. **Modal cerrable**: El usuario puede cancelar si quiere
3. **Mismas validaciones** que administradores
4. **Sin recarga**: El modal se cierra y muestra notificación de éxito

---

## Endpoint Utilizado

Ambos (admin y cliente) usan el mismo endpoint:

```
POST /api/auth/cambiar-password
```

**Headers requeridos:**
- `Content-Type: application/json`
- `Authorization: Bearer {TOKEN}`

**Body JSON:**
```json
{
  "password_actual": "contraseña_actual",
  "password_nueva": "nueva_contraseña"
}
```

**Respuesta exitosa:**
```json
{
  "success": true,
  "message": "Contraseña cambiada exitosamente"
}
```

**Respuesta de error:**
```json
{
  "error": "La contraseña actual es incorrecta"
}
```

---

## Pruebas con CURL

### 🔹 Test 1: Cambiar contraseña de Admin

```bash
# 1. Login como admin
TOKEN=$(curl -s -X POST http://localhost/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"admin123"}' \
  | grep -o '"token":"[^"]*' | grep -o '[^"]*$')

echo "Token obtenido: $TOKEN"

# 2. Cambiar contraseña voluntariamente
curl -X POST http://localhost/api/auth/cambiar-password \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{
    "password_actual": "admin123",
    "password_nueva": "nuevoAdmin456"
  }'

# Respuesta esperada:
# {"success":true,"message":"Contraseña cambiada exitosamente"}

# 3. Verificar que la nueva contraseña funciona
curl -X POST http://localhost/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"nuevoAdmin456"}'

# Debería retornar token y user info

# 4. Revertir al password original
NEW_TOKEN=$(curl -s -X POST http://localhost/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"nuevoAdmin456"}' \
  | grep -o '"token":"[^"]*' | grep -o '[^"]*$')

curl -X POST http://localhost/api/auth/cambiar-password \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $NEW_TOKEN" \
  -d '{
    "password_actual": "nuevoAdmin456",
    "password_nueva": "admin123"
  }'
```

---

### 🔹 Test 2: Cambiar contraseña de Cliente

```bash
# 1. Login como cliente
TOKEN=$(curl -s -X POST http://localhost/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"cliente1","password":"cliente123"}' \
  | grep -o '"token":"[^"]*' | grep -o '[^"]*$')

echo "Token obtenido: $TOKEN"

# 2. Cambiar contraseña voluntariamente
curl -X POST http://localhost/api/auth/cambiar-password \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{
    "password_actual": "cliente123",
    "password_nueva": "nuevoCliente789"
  }'

# Respuesta esperada:
# {"success":true,"message":"Contraseña cambiada exitosamente"}

# 3. Verificar que la nueva contraseña funciona
curl -X POST http://localhost/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"cliente1","password":"nuevoCliente789"}'

# Debería retornar token y user info
```

---

### 🔹 Test 3: Validación - Password actual incorrecta

```bash
# Login
TOKEN=$(curl -s -X POST http://localhost/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"admin123"}' \
  | grep -o '"token":"[^"]*' | grep -o '[^"]*$')

# Intentar cambiar con password actual incorrecta
curl -X POST http://localhost/api/auth/cambiar-password \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{
    "password_actual": "passwordIncorrecta",
    "password_nueva": "nuevaPassword123"
  }'

# Respuesta esperada:
# {"error":"La contraseña actual es incorrecta"}
```

---

### 🔹 Test 4: Validación - Nueva password igual a la actual

```bash
# Login
TOKEN=$(curl -s -X POST http://localhost/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"admin123"}' \
  | grep -o '"token":"[^"]*' | grep -o '[^"]*$')

# Intentar cambiar a la misma password
curl -X POST http://localhost/api/auth/cambiar-password \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{
    "password_actual": "admin123",
    "password_nueva": "admin123"
  }'

# Respuesta esperada:
# {"error":"La nueva contraseña debe ser diferente a la actual"}
```

---

### 🔹 Test 5: Validación - Password muy corta

```bash
# Login
TOKEN=$(curl -s -X POST http://localhost/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"admin123"}' \
  | grep -o '"token":"[^"]*' | grep -o '[^"]*$')

# Intentar cambiar a una password de menos de 6 caracteres
curl -X POST http://localhost/api/auth/cambiar-password \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{
    "password_actual": "admin123",
    "password_nueva": "abc"
  }'

# Respuesta esperada:
# {"error":"La nueva contraseña debe tener al menos 6 caracteres"}
```

---

### 🔹 Test 6: Validación - Token inválido o expirado

```bash
# Intentar cambiar password sin token válido
curl -X POST http://localhost/api/auth/cambiar-password \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer tokenInvalido123" \
  -d '{
    "password_actual": "admin123",
    "password_nueva": "nuevaPassword456"
  }'

# Respuesta esperada:
# {"error":"Token inválido o expirado"}
```

---

## Script de Prueba Completo (Bash/Git Bash)

```bash
#!/bin/bash

echo "=== PRUEBAS DE CAMBIO DE PASSWORD VOLUNTARIO ==="
echo ""

# Test 1: Admin cambia password
echo "Test 1: Admin cambia password"
TOKEN=$(curl -s -X POST http://localhost/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"admin123"}' \
  | grep -o '"token":"[^"]*' | grep -o '[^"]*$')

RESULT=$(curl -s -X POST http://localhost/api/auth/cambiar-password \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"password_actual":"admin123","password_nueva":"nuevoAdmin456"}')

echo "Resultado: $RESULT"
echo ""

# Test 2: Verificar que funciona el nuevo password
echo "Test 2: Login con nuevo password"
RESULT=$(curl -s -X POST http://localhost/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"nuevoAdmin456"}')

if echo "$RESULT" | grep -q "token"; then
    echo "✓ Login exitoso con nuevo password"
else
    echo "✗ Error en login con nuevo password"
fi
echo ""

# Test 3: Revertir password
echo "Test 3: Revertir password original"
TOKEN=$(curl -s -X POST http://localhost/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"nuevoAdmin456"}' \
  | grep -o '"token":"[^"]*' | grep -o '[^"]*$')

RESULT=$(curl -s -X POST http://localhost/api/auth/cambiar-password \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"password_actual":"nuevoAdmin456","password_nueva":"admin123"}')

echo "Resultado: $RESULT"
echo ""

# Test 4: Validación - Password incorrecta
echo "Test 4: Validación - Password actual incorrecta"
TOKEN=$(curl -s -X POST http://localhost/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"admin123"}' \
  | grep -o '"token":"[^"]*' | grep -o '[^"]*$')

RESULT=$(curl -s -X POST http://localhost/api/auth/cambiar-password \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"password_actual":"passwordIncorrecta","password_nueva":"nuevaPass123"}')

if echo "$RESULT" | grep -q "incorrecta"; then
    echo "✓ Validación funcionando correctamente"
else
    echo "✗ Error en validación"
fi
echo ""

# Test 5: Validación - Password muy corta
echo "Test 5: Validación - Password muy corta"
RESULT=$(curl -s -X POST http://localhost/api/auth/cambiar-password \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"password_actual":"admin123","password_nueva":"abc"}')

if echo "$RESULT" | grep -q "6 caracteres"; then
    echo "✓ Validación de longitud funcionando"
else
    echo "✗ Error en validación de longitud"
fi
echo ""

echo "=== PRUEBAS COMPLETADAS ==="
```

---

## Pruebas desde la Interfaz Web

### Para Administradores:

1. Inicia sesión en `/admin/login/` con tus credenciales
2. En el navbar, verás el botón "Cambiar Contraseña" (con icono de llave)
3. Click en el botón
4. Se abrirá un modal con un formulario
5. Completa:
   - Contraseña Actual
   - Nueva Contraseña (mínimo 6 caracteres)
   - Confirmar Nueva Contraseña
6. Click en "Cambiar Contraseña"
7. Si todo es correcto, verás notificación de éxito y el modal se cerrará
8. Puedes cancelar en cualquier momento

### Para Clientes:

1. Inicia sesión en `/client/login/` con tus credenciales
2. En el navbar, verás el botón "Cambiar Contraseña" (con icono de llave)
3. Sigue los mismos pasos que para administradores

---

## Diferencias entre Modal Obligatorio y Voluntario

| Característica | Modal Obligatorio | Modal Voluntario |
|----------------|-------------------|------------------|
| **Cuándo aparece** | Primer login después de ser creado | Al hacer clic en el botón del navbar |
| **Se puede cerrar** | ❌ No | ✅ Sí (botón X y botón Cancelar) |
| **Click fuera** | ❌ No cierra | ✅ Cierra normalmente |
| **Recarga página** | ✅ Sí, después de cambiar | ❌ No, solo cierra el modal |
| **Color del header** | 🔴 Rojo (peligro) | 🔵 Azul (informativo) |
| **Mensaje** | "Obligatorio por seguridad" | "Actualiza tu contraseña" |
| **Campo en DB** | `debe_cambiar_password = true` | No afecta este campo |

---

## Validaciones Implementadas

### Frontend (JavaScript):
1. ✅ Passwords nuevas deben coincidir
2. ✅ Mínimo 6 caracteres
3. ✅ Nueva password diferente a la actual
4. ✅ Todos los campos obligatorios

### Backend (PHP):
1. ✅ Token JWT válido y no expirado
2. ✅ Usuario existe en la base de datos
3. ✅ Password actual es correcta (bcrypt verify)
4. ✅ Nueva password diferente a la actual
5. ✅ Mínimo 6 caracteres
6. ✅ Password se hashea con bcrypt antes de guardar

---

## Archivos Modificados

### Admin Dashboard:
- **Ubicación**: `/admin/dashboard/index.php`
- **Cambios**:
  - Línea 75-78: Botón "Cambiar Contraseña" en navbar
  - Línea 892-944: Modal voluntario de cambio de password
  - Línea 1032-1034: Evento del botón en `bindEvents()`
  - Línea 3093-3183: Funciones `abrirModalCambiarPasswordVoluntario()`, `cambiarPasswordVoluntario()`, `mostrarErrorPasswordVoluntario()`

### Client Dashboard:
- **Ubicación**: `/client/dashboard/index.php`
- **Cambios**:
  - Línea 688-691: Botón "Cambiar Contraseña" en navbar
  - Línea 1303-1355: Modal voluntario de cambio de password
  - Línea 1458-1460: Evento del botón en `bindEvents()`
  - Línea 1453-1543: Funciones `abrirModalCambiarPasswordCliente()`, `cambiarPasswordCliente()`, `mostrarErrorPasswordCliente()`

### Backend:
- **No se modificó**: Se reutiliza el endpoint existente `/api/auth/cambiar-password`
- **Ubicación**: `/backend/controllers/AuthController.php` (líneas 222-296)

---

## Resumen

✅ **Administradores** pueden cambiar su contraseña cuando quieran desde el navbar
✅ **Clientes** pueden cambiar su contraseña cuando quieran desde el navbar
✅ **Validaciones robustas** en frontend y backend
✅ **Reutilización del endpoint** existente (DRY principle)
✅ **Experiencia de usuario mejorada** con modal cerrable y sin recarga de página
✅ **Totalmente funcional** y listo para producción

---

## Futuras Mejoras Sugeridas

1. 📧 **Confirmación por email**: Enviar email al cambiar contraseña
2. 🔐 **Validación de fortaleza**: Requerir mayúsculas, números, símbolos
3. 📊 **Historial de passwords**: Prevenir reutilización de passwords recientes
4. ⏰ **Expiración de passwords**: Forzar cambio cada X días
5. 🔔 **Notificaciones de seguridad**: Alertar sobre cambios de password
6. 📱 **2FA**: Autenticación de dos factores

¡Todo listo para usar! 🎉
