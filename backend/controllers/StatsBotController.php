<?php
/**
 * Controlador para el bot de estadísticas
 * Maneja la ejecución del bot de Node.js
 */

require_once __DIR__ . '/../middleware/Auth.php';

class StatsBotController {
    private $auth;

    public function __construct() {
        $this->auth = new Auth();
    }

    public function run() {
        // Verificar autenticación y rol de administrador
        try {
            $userData = $this->auth->requireAdmin();
        } catch (Exception $e) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Acceso denegado. Solo administradores pueden ejecutar el bot.'
            ]);
            return;
        }

        // Configuración
        $botPath = __DIR__ . '/../../bot';
        $nodePath = 'node'; // o 'C:\\Program Files\\nodejs\\node.exe' en Windows
        $scriptPath = $botPath . '/stats-bot.js';

        // Verificar que Node.js esté instalado
        $nodeCheck = shell_exec($nodePath . ' --version 2>&1');
        if (empty($nodeCheck)) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Node.js no está instalado o no se encuentra en el PATH del sistema.',
                'help' => 'Instala Node.js desde https://nodejs.org/'
            ]);
            return;
        }

        // Verificar que el script del bot exista
        if (!file_exists($scriptPath)) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'El archivo del bot no se encuentra en: ' . $scriptPath
            ]);
            return;
        }

        // Verificar si las dependencias están instaladas
        $nodeModulesPath = $botPath . '/node_modules';
        if (!is_dir($nodeModulesPath)) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Las dependencias del bot no están instaladas.',
                'help' => 'Ejecuta "npm install" en la carpeta: ' . $botPath
            ]);
            return;
        }

        // Verificar si el bot ya está corriendo (Windows)
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $checkCommand = 'tasklist /FI "IMAGENAME eq node.exe" /FO CSV /NH 2>&1';
            $processes = shell_exec($checkCommand);

            if ($processes && stripos($processes, 'node.exe') !== false) {
                // Verificar si el puerto 3000 está en uso
                $checkPort = shell_exec('netstat -ano | findstr :3000 2>&1');
                if ($checkPort && stripos($checkPort, 'LISTENING') !== false) {
                    // Bot ya está corriendo
                    echo json_encode([
                        'success' => true,
                        'message' => 'El bot ya está en ejecución',
                        'url' => 'http://localhost:3000',
                        'already_running' => true
                    ]);
                    return;
                }
            }
        }

        // Ejecutar el bot en segundo plano
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            // Windows
            $command = sprintf(
                'cd /D "%s" && start /B node stats-bot.js',
                $botPath
            );
        } else {
            // Linux/Mac
            $command = sprintf(
                'cd "%s" && nohup node stats-bot.js > /dev/null 2>&1 &',
                $botPath
            );
        }

        // Ejecutar el comando
        pclose(popen($command, 'r'));

        // Esperar un momento para que el servidor se inicie
        sleep(2);

        // Verificar que el servidor se haya iniciado
        $url = 'http://localhost:3000';
        $maxAttempts = 5;
        $attempt = 0;
        $isRunning = false;

        while ($attempt < $maxAttempts && !$isRunning) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 2);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200) {
                $isRunning = true;
            } else {
                $attempt++;
                if ($attempt < $maxAttempts) {
                    sleep(1);
                }
            }
        }

        if ($isRunning) {
            echo json_encode([
                'success' => true,
                'message' => 'Bot iniciado correctamente',
                'url' => $url
            ]);
        } else {
            echo json_encode([
                'success' => true,
                'message' => 'Bot iniciado. Espere unos segundos para acceder.',
                'url' => $url,
                'note' => 'El servidor puede tardar unos segundos en estar disponible'
            ]);
        }
    }
}
?>
