# ANALISIS EXHAUSTIVO: SISTEMA DE CAMBIO DE PASSWORDS Y AUTENTICACION

## 1. FUNCIONES DE CAMBIO DE PASSWORD

### 1.1 Funcion Principal: cambiarPassword()
Ubicacion: C:\xampp\htdocs\backend\controllers\AuthController.php (lineas 222-296)

Endpoint POST /api/auth/cambiar-password que permite cambiar contraseña.

Caracteristicas:
- Requiere validacion de Bearer Token JWT
- Solicita password_actual y password_nueva en body JSON
- Valida longitud minima (6 caracteres)
- Verifica que nueva password sea diferente a la actual
- Llama a User::cambiarPassword() para ejecutar el cambio
- Retorna JSON con exito o error

### 1.2 Funcion de Modelo: User::cambiarPassword()
Ubicacion: C:\xampp\htdocs\backend\models\User.php (lineas 210-242)

Validaciones implementadas:
1. Verifica que el usuario exista
2. Valida que password_actual sea correcta (usa password_verify con bcrypt)
3. Previene que nueva contraseña sea igual a la actual
4. Actualiza password hasheando con bcrypt PASSWORD_DEFAULT
5. Desactiva flag debe_cambiar_password
6. Actualiza timestamp updated_at

