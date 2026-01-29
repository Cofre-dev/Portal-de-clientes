<?php
// Test completo del flujo de login
require_once __DIR__ . '/backend/config/Auth.php';
require_once __DIR__ . '/backend/models/User.php';

$auth = new Auth();
$userModel = new User();

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Login Flow</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        h1 { color: #007cba; }
        h2 { color: #005a8b; margin-top: 30px; }
        .box {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin: 15px 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .success { border-left: 4px solid #4CAF50; }
        .error { border-left: 4px solid #f44336; }
        .warning { border-left: 4px solid #ff9800; }
        .info { border-left: 4px solid #2196F3; }
        pre {
            background: #f5f5f5;
            padding: 10px;
            border-radius: 4px;
            overflow-x: auto;
            font-size: 12px;
        }
        button {
            background: #007cba;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            margin: 5px;
            font-size: 14px;
        }
        button:hover { background: #005a8b; }
        .step { margin: 10px 0; padding: 10px; background: #f9f9f9; border-radius: 4px; }
        .step-number {
            display: inline-block;
            width: 30px;
            height: 30px;
            background: #007cba;
            color: white;
            border-radius: 50%;
            text-align: center;
            line-height: 30px;
            margin-right: 10px;
        }
        #results { margin-top: 20px; }
        .log { padding: 5px; margin: 2px 0; border-left: 3px solid #ddd; }
        .log.success { border-color: #4CAF50; background: #f1f8f4; }
        .log.error { border-color: #f44336; background: #fef1f0; }
        .log.info { border-color: #2196F3; background: #e3f2fd; }
        input[type="text"], input[type="password"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin: 5px 0;
            font-size: 14px;
        }
        label { font-weight: bold; display: block; margin-top: 10px; }
    </style>
</head>
<body>
    <h1>🧪 Test Completo del Flujo de Login</h1>

    <div class="box info">
        <h2>📋 Estado Actual del Sistema</h2>
        <p><strong>Sesión PHP:</strong> <?php echo session_status() === PHP_SESSION_ACTIVE ? '✅ Activa' : '⚠️ Inactiva'; ?></p>
        <p><strong>Session ID:</strong> <?php echo session_id() ?: 'No hay'; ?></p>
        <p><strong>Logged In:</strong> <?php echo $auth->isLoggedIn() ? '✅ Sí' : '❌ No'; ?></p>
        <?php if ($auth->isLoggedIn()): ?>
            <p><strong>User ID:</strong> <?php echo $_SESSION['user_id'] ?? 'N/A'; ?></p>
            <p><strong>Role:</strong> <?php echo $_SESSION['user_role'] ?? 'N/A'; ?></p>
        <?php endif; ?>
    </div>

    <div class="box">
        <h2>🔐 Paso 1: Simular Login</h2>
        <p>Ingresa las credenciales de un usuario cliente:</p>

        <label>Usuario:</label>
        <input type="text" id="username" placeholder="cliente1" value="cliente1">

        <label>Contraseña:</label>
        <input type="password" id="password" placeholder="cliente123" value="cliente123">

        <button onclick="testLogin()">🚀 Ejecutar Test de Login</button>
        <button onclick="limpiarTodo()">🧹 Limpiar Todo</button>
    </div>

    <div id="results"></div>

    <div class="box info">
        <h2>📊 Información Técnica</h2>
        <div class="step">
            <span class="step-number">1</span>
            <strong>Login Request</strong> - POST /api/auth/login
        </div>
        <div class="step">
            <span class="step-number">2</span>
            <strong>Backend crea sesión PHP</strong> - user_id, user_role, token JWT
        </div>
        <div class="step">
            <span class="step-number">3</span>
            <strong>Frontend guarda en localStorage</strong> - token, userInfo, app_version
        </div>
        <div class="step">
            <span class="step-number">4</span>
            <strong>Redirect a dashboard</strong> - window.location.href
        </div>
        <div class="step">
            <span class="step-number">5</span>
            <strong>Dashboard verifica sesión</strong> - setupSessionToken() + checkAuth()
        </div>
    </div>

    <script>
        function log(message, type = 'info') {
            const resultsDiv = document.getElementById('results');
            const logDiv = document.createElement('div');
            logDiv.className = 'log ' + type;
            logDiv.innerHTML = `[${new Date().toLocaleTimeString()}] ${message}`;
            resultsDiv.appendChild(logDiv);
            resultsDiv.scrollTop = resultsDiv.scrollHeight;
        }

        async function testLogin() {
            const resultsDiv = document.getElementById('results');
            resultsDiv.innerHTML = '<div class="box"><h2>📝 Resultados del Test</h2></div>';

            const username = document.getElementById('username').value;
            const password = document.getElementById('password').value;

            if (!username || !password) {
                log('❌ ERROR: Ingresa usuario y contraseña', 'error');
                return;
            }

            try {
                // Paso 1: Test de login
                log('🔵 PASO 1: Enviando request de login...', 'info');
                log(`   Username: ${username}`, 'info');

                const response = await fetch('/api/auth/login', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    credentials: 'include',
                    body: JSON.stringify({
                        username: username,
                        password: password,
                        csrf_token: '<?php echo $auth->getCSRFToken(); ?>'
                    })
                });

                log(`   Response status: ${response.status}`, response.ok ? 'success' : 'error');

                if (!response.ok) {
                    const errorData = await response.json();
                    log(`❌ ERROR en login: ${errorData.error || 'Error desconocido'}`, 'error');
                    return;
                }

                const data = await response.json();
                log('✅ Login exitoso!', 'success');
                log(`   User: ${data.user.username} (${data.user.role})`, 'success');
                log(`   Token recibido: ${data.token.substring(0, 50)}...`, 'success');

                // Paso 2: Guardar en localStorage
                log('🔵 PASO 2: Guardando datos en localStorage...', 'info');
                localStorage.setItem('token', data.token);
                localStorage.setItem('userInfo', JSON.stringify(data.user));
                localStorage.setItem('app_version', '1.1.0');
                log('✅ Datos guardados en localStorage', 'success');

                // Paso 3: Verificar que se guardó
                log('🔵 PASO 3: Verificando localStorage...', 'info');
                const savedToken = localStorage.getItem('token');
                const savedUserInfo = localStorage.getItem('userInfo');
                const savedVersion = localStorage.getItem('app_version');

                log(`   token: ${savedToken ? 'EXISTS' : 'MISSING'}`, savedToken ? 'success' : 'error');
                log(`   userInfo: ${savedUserInfo ? 'EXISTS' : 'MISSING'}`, savedUserInfo ? 'success' : 'error');
                log(`   app_version: ${savedVersion ? savedVersion : 'MISSING'}`, savedVersion ? 'success' : 'error');

                if (savedUserInfo) {
                    const parsed = JSON.parse(savedUserInfo);
                    log(`   userInfo.username: ${parsed.username}`, 'success');
                    log(`   userInfo.role: ${parsed.role}`, 'success');
                }

                // Paso 4: Verificar sesión PHP
                log('🔵 PASO 4: Verificando sesión PHP...', 'info');
                const sessionCheck = await fetch('/debug_session.php');
                const sessionHtml = await sessionCheck.text();

                if (sessionHtml.includes('Logged In:</span> <span class="value">✅ YES')) {
                    log('✅ Sesión PHP activa y válida', 'success');
                } else {
                    log('⚠️ Sesión PHP no está activa', 'error');
                }

                // Paso 5: Test de limpiarTokensAntiguos
                log('🔵 PASO 5: Verificando que limpiarTokensAntiguos NO borre los tokens...', 'info');

                // Simular lo que hace limpiarTokensAntiguos
                const version = localStorage.getItem('app_version');
                const CURRENT_VERSION = '1.1.0';

                if (version !== CURRENT_VERSION) {
                    log(`❌ ERROR: app_version es "${version}" pero debería ser "${CURRENT_VERSION}"`, 'error');
                    log('   limpiarTokensAntiguos() BORRARÁ los tokens!', 'error');
                } else {
                    log('✅ app_version correcto - tokens NO serán borrados', 'success');
                }

                // Resultado final
                log('', 'info');
                log('═══════════════════════════════════════', 'info');
                log('🎯 RESULTADO FINAL:', 'info');

                const finalToken = localStorage.getItem('token');
                const finalUserInfo = localStorage.getItem('userInfo');

                if (finalToken && finalUserInfo) {
                    log('✅ TODO CORRECTO - El login debería funcionar!', 'success');
                    log('', 'info');
                    log('🚀 Ahora puedes ir a: http://localhost/client/dashboard/', 'info');
                    log('   El dashboard debería cargar sin problemas.', 'info');
                } else {
                    log('❌ HAY UN PROBLEMA - Los tokens no persisten', 'error');
                }

            } catch (error) {
                log(`❌ ERROR EXCEPTION: ${error.message}`, 'error');
                console.error('Error completo:', error);
            }
        }

        function limpiarTodo() {
            localStorage.clear();
            window.location.href = '/api/auth/logout';
        }
    </script>
</body>
</html>
