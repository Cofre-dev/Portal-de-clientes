<?php
session_start();

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Session</title>
    <style>
        body {
            font-family: 'Courier New', monospace;
            max-width: 1000px;
            margin: 20px auto;
            padding: 20px;
            background: #1e1e1e;
            color: #d4d4d4;
        }
        h1 { color: #4ec9b0; }
        h2 { color: #dcdcaa; margin-top: 30px; }
        .box {
            background: #252526;
            border: 1px solid #3e3e42;
            border-radius: 4px;
            padding: 15px;
            margin: 10px 0;
        }
        .success { border-left: 4px solid #4ec9b0; }
        .error { border-left: 4px solid #f48771; }
        .warning { border-left: 4px solid #dcdcaa; }
        pre {
            background: #1e1e1e;
            padding: 10px;
            border-radius: 4px;
            overflow-x: auto;
            white-space: pre-wrap;
            word-wrap: break-word;
        }
        .label { color: #9cdcfe; font-weight: bold; }
        .value { color: #ce9178; }
        button {
            background: #0e639c;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            margin: 5px;
        }
        button:hover { background: #1177bb; }
    </style>
</head>
<body>
    <h1>🔍 Diagnóstico de Sesión PHP</h1>

    <div class="box <?php echo isset($_SESSION['user_id']) ? 'success' : 'error'; ?>">
        <h2>Estado de la Sesión</h2>
        <p><span class="label">Session ID:</span> <span class="value"><?php echo session_id(); ?></span></p>
        <p><span class="label">Session Status:</span> <span class="value"><?php echo session_status() === PHP_SESSION_ACTIVE ? '✅ ACTIVE' : '❌ INACTIVE'; ?></span></p>
        <p><span class="label">Logged In:</span> <span class="value"><?php echo isset($_SESSION['user_id']) ? '✅ YES' : '❌ NO'; ?></span></p>
    </div>

    <div class="box">
        <h2>Contenido de $_SESSION</h2>
        <?php if (empty($_SESSION)): ?>
            <p class="error">⚠️ $_SESSION está vacía</p>
        <?php else: ?>
            <pre><?php print_r($_SESSION); ?></pre>
        <?php endif; ?>
    </div>

    <div class="box">
        <h2>Cookies del Navegador</h2>
        <?php if (empty($_COOKIE)): ?>
            <p class="warning">⚠️ No hay cookies</p>
        <?php else: ?>
            <pre><?php
            foreach ($_COOKIE as $key => $value) {
                if ($key === 'PHPSESSID') {
                    echo "$key => $value\n";
                } else {
                    echo "$key => " . (strlen($value) > 50 ? substr($value, 0, 50) . '...' : $value) . "\n";
                }
            }
            ?></pre>
        <?php endif; ?>
    </div>

    <?php
    // Intentar cargar Auth y verificar
    require_once __DIR__ . '/backend/config/Auth.php';
    require_once __DIR__ . '/backend/models/User.php';
    require_once __DIR__ . '/backend/models/Cliente.php';

    $auth = new Auth();
    $isLoggedIn = $auth->isLoggedIn();
    $userRole = $auth->getCurrentUserRole();
    ?>

    <div class="box <?php echo $isLoggedIn ? 'success' : 'error'; ?>">
        <h2>Auth Class - Verificación</h2>
        <p><span class="label">isLoggedIn():</span> <span class="value"><?php echo $isLoggedIn ? '✅ TRUE' : '❌ FALSE'; ?></span></p>
        <p><span class="label">getCurrentUserRole():</span> <span class="value"><?php echo $userRole ? $userRole : '❌ NULL'; ?></span></p>
    </div>

    <?php if (isset($_SESSION['user_id'])): ?>
        <div class="box success">
            <h2>Datos del Usuario</h2>
            <?php
            try {
                $userModel = new User();
                $user = $userModel->findById($_SESSION['user_id']);

                if ($user) {
                    // No mostrar password
                    unset($user['password']);
                    echo '<pre>';
                    print_r($user);
                    echo '</pre>';

                    // Si es cliente, mostrar info del cliente
                    if ($user['role'] === 'cliente') {
                        $clienteModel = new Cliente();
                        $cliente = $clienteModel->findByUserId($user['id']);
                        if ($cliente) {
                            echo '<h3 style="color: #4ec9b0;">Info del Cliente:</h3>';
                            echo '<pre>';
                            print_r($cliente);
                            echo '</pre>';
                        }
                    }
                } else {
                    echo '<p class="error">❌ Usuario no encontrado en base de datos</p>';
                }
            } catch (Exception $e) {
                echo '<p class="error">❌ Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
            }
            ?>
        </div>
    <?php endif; ?>

    <div class="box">
        <h2>localStorage (JavaScript)</h2>
        <div id="localStorage-content"></div>
        <button onclick="verLocalStorage()">Ver localStorage</button>
        <button onclick="localStorage.clear(); alert('localStorage limpiado'); verLocalStorage();">Limpiar localStorage</button>
    </div>

    <div class="box">
        <h2>Acciones</h2>
        <button onclick="window.location.href='/'">Ir al Login Cliente</button>
        <button onclick="window.location.href='/client/dashboard/'">Ir al Dashboard Cliente</button>
        <button onclick="window.location.href='/admin/login/'">Ir al Login Admin</button>
        <button onclick="cerrarSesion()">Cerrar Sesión</button>
    </div>

    <script>
        function verLocalStorage() {
            const div = document.getElementById('localStorage-content');

            if (localStorage.length === 0) {
                div.innerHTML = '<p style="color: #dcdcaa;">⚠️ localStorage está vacío</p>';
                return;
            }

            let html = '<pre>';
            html += 'Total items: ' + localStorage.length + '\n\n';

            for (let i = 0; i < localStorage.length; i++) {
                const key = localStorage.key(i);
                const value = localStorage.getItem(key);

                if (key === 'token' || key === 'admin_token') {
                    html += key + ' => ' + value.substring(0, 50) + '...\n';
                } else if (key === 'userInfo' || key === 'admin_userInfo') {
                    try {
                        const parsed = JSON.parse(value);
                        html += key + ' => ' + JSON.stringify(parsed, null, 2) + '\n';
                    } catch (e) {
                        html += key + ' => ' + value + '\n';
                    }
                } else {
                    html += key + ' => ' + value + '\n';
                }
            }
            html += '</pre>';

            div.innerHTML = html;
        }

        function cerrarSesion() {
            localStorage.clear();
            window.location.href = '/api/auth/logout';
        }

        // Mostrar localStorage al cargar
        verLocalStorage();
    </script>
</body>
</html>
