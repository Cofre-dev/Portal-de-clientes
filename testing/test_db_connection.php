<?php
/**
 * Script de Diagnóstico de Conexión a Base de Datos
 * Prueba la conexión MySQL en producción y muestra información útil
 *
 * IMPORTANTE: ELIMINAR ESTE ARCHIVO DESPUÉS DE USARLO POR SEGURIDAD
 */

// Configuración de producción (debe coincidir con Database.php)
$host = 'localhost';
$port = '3306';
$dbname = 'araybust_documentos';
$username = 'araybust_mcofre';
$password = 'Mat.FVC965';
$charset = 'utf8mb4';

echo '<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Conexión BD - ARA & Bustamante</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 900px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .box {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .success { border-left: 4px solid #4CAF50; }
        .error { border-left: 4px solid #f44336; }
        .warning { border-left: 4px solid #ff9800; }
        .info { border-left: 4px solid #2196F3; }
        h1 { color: #333; margin-top: 0; }
        h2 { color: #555; font-size: 1.2em; margin-top: 0; }
        .code {
            background: #f5f5f5;
            padding: 10px;
            border-radius: 4px;
            font-family: monospace;
            margin: 10px 0;
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
        }
        th, td {
            padding: 8px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #f5f5f5;
            font-weight: bold;
        }
        .icon { margin-right: 8px; }
        .warning-text {
            color: #ff9800;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <h1>🔧 Test de Conexión a Base de Datos</h1>';

// Información del entorno
echo '<div class="box info">
    <h2><span class="icon">ℹ️</span>Información del Entorno</h2>
    <table>
        <tr><td><strong>Host:</strong></td><td>' . htmlspecialchars($_SERVER['HTTP_HOST'] ?? 'N/A') . '</td></tr>
        <tr><td><strong>Server Name:</strong></td><td>' . htmlspecialchars($_SERVER['SERVER_NAME'] ?? 'N/A') . '</td></tr>
        <tr><td><strong>Server IP:</strong></td><td>' . htmlspecialchars($_SERVER['SERVER_ADDR'] ?? 'N/A') . '</td></tr>
        <tr><td><strong>PHP Version:</strong></td><td>' . PHP_VERSION . '</td></tr>
        <tr><td><strong>Script Path:</strong></td><td>' . __DIR__ . '</td></tr>
    </table>
</div>';

// Test 1: Verificar extensión PDO MySQL
echo '<div class="box ' . (extension_loaded('pdo_mysql') ? 'success' : 'error') . '">
    <h2><span class="icon">' . (extension_loaded('pdo_mysql') ? '✅' : '❌') . '</span>Test 1: Extensión PDO MySQL</h2>';

if (extension_loaded('pdo_mysql')) {
    echo '<p><strong>Estado:</strong> Extensión PDO MySQL está instalada y disponible.</p>';
} else {
    echo '<p><strong>Estado:</strong> ❌ Extensión PDO MySQL NO está disponible.</p>';
    echo '<p class="warning-text">Solución: Habilita la extensión pdo_mysql en php.ini</p>';
}
echo '</div>';

// Test 2: Intentar conexión a MySQL
echo '<div class="box">';
echo '<h2><span class="icon">🔌</span>Test 2: Conexión a MySQL</h2>';
echo '<p><strong>Intentando conectar con:</strong></p>';
echo '<div class="code">
Host: ' . htmlspecialchars($host) . ':' . htmlspecialchars($port) . '<br>
Database: ' . htmlspecialchars($dbname) . '<br>
Username: ' . htmlspecialchars($username) . '<br>
Password: ' . (strlen($password) > 0 ? str_repeat('*', strlen($password)) : '(vacía)') . '
</div>';

try {
    $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$charset}",
        PDO::ATTR_TIMEOUT            => 5
    ];

    $pdo = new PDO($dsn, $username, $password, $options);

    echo '</div><div class="box success">';
    echo '<h2><span class="icon">✅</span>¡Conexión Exitosa!</h2>';
    echo '<p>Se conectó correctamente a la base de datos MySQL.</p>';
    echo '</div>';

    // Test 3: Verificar tabla usuarios
    echo '<div class="box">';
    echo '<h2><span class="icon">📋</span>Test 3: Tabla "usuarios"</h2>';

    try {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM usuarios");
        $result = $stmt->fetch();
        $totalUsers = $result['total'];

        echo '</div><div class="box success">';
        echo '<h2><span class="icon">✅</span>Tabla "usuarios" encontrada</h2>';
        echo '<p><strong>Total de usuarios:</strong> ' . $totalUsers . '</p>';
        echo '</div>';

        // Test 4: Listar usuarios (sin passwords)
        if ($totalUsers > 0) {
            echo '<div class="box info">';
            echo '<h2><span class="icon">👥</span>Test 4: Usuarios en la Base de Datos</h2>';
            echo '<table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Activo</th>
                    </tr>
                </thead>
                <tbody>';

            $stmt = $pdo->query("SELECT id, username, email, role, is_active FROM usuarios ORDER BY id");
            while ($user = $stmt->fetch()) {
                echo '<tr>
                    <td>' . htmlspecialchars($user['id']) . '</td>
                    <td>' . htmlspecialchars($user['username']) . '</td>
                    <td>' . htmlspecialchars($user['email']) . '</td>
                    <td>' . htmlspecialchars($user['role']) . '</td>
                    <td>' . ($user['is_active'] ? '✅ Sí' : '❌ No') . '</td>
                </tr>';
            }

            echo '</tbody></table></div>';
        }

        // Test 5: Verificar tabla clientes
        echo '<div class="box">';
        echo '<h2><span class="icon">🏢</span>Test 5: Tabla "clientes"</h2>';

        try {
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM clientes");
            $result = $stmt->fetch();
            $totalClientes = $result['total'];

            echo '</div><div class="box success">';
            echo '<h2><span class="icon">✅</span>Tabla "clientes" encontrada</h2>';
            echo '<p><strong>Total de clientes:</strong> ' . $totalClientes . '</p>';
            echo '</div>';

        } catch (PDOException $e) {
            echo '</div><div class="box warning">';
            echo '<h2><span class="icon">⚠️</span>Tabla "clientes" no encontrada</h2>';
            echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
            echo '</div>';
        }

    } catch (PDOException $e) {
        echo '</div><div class="box error">';
        echo '<h2><span class="icon">❌</span>Error: Tabla "usuarios" no existe</h2>';
        echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
        echo '<p class="warning-text">Solución: Ejecuta el script de instalación setup_database.php o crea las tablas manualmente.</p>';
        echo '</div>';
    }

} catch (PDOException $e) {
    echo '</div><div class="box error">';
    echo '<h2><span class="icon">❌</span>Error de Conexión</h2>';
    echo '<p><strong>Mensaje de error:</strong></p>';
    echo '<div class="code">' . htmlspecialchars($e->getMessage()) . '</div>';

    echo '<h3>Posibles soluciones:</h3>';
    echo '<ul>
        <li><strong>SQLSTATE[HY000] [1045]:</strong> Usuario o contraseña incorrectos. Verifica las credenciales en Database.php</li>
        <li><strong>SQLSTATE[HY000] [2002]:</strong> No se puede conectar al servidor MySQL. Verifica que MySQL esté corriendo.</li>
        <li><strong>SQLSTATE[HY000] [1049]:</strong> Base de datos no existe. Crea la base de datos "' . htmlspecialchars($dbname) . '"</li>
        <li><strong>SQLSTATE[HY000] [2003]:</strong> No se puede conectar al puerto. Verifica que el puerto ' . htmlspecialchars($port) . ' sea correcto.</li>
    </ul>';
    echo '</div>';
}

// Advertencia de seguridad
echo '<div class="box warning">
    <h2><span class="icon">⚠️</span>IMPORTANTE: Seguridad</h2>
    <p class="warning-text">Este archivo contiene credenciales de base de datos y debe ser ELIMINADO después de usarlo.</p>
    <div class="code">rm test_db_connection.php</div>
    <p>O elimínalo manualmente desde el servidor.</p>
</div>';

echo '</body></html>';
?>
