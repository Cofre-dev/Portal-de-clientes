<?php
    //router.php
    // Router: Sistema de enrutamiento HTTP para el portal de documentos
    // Responsable de mapear URLs a controladores y ejecutar las acciones correspondientes
    // Convive con todos los controladores del sistema (AuthController, ClientesController, etc.)
    class Router {
        private $routes = [];

        // addRoute: Registra una nueva ruta en el array de rutas disponibles
        // Recibe método HTTP, patrón URL, nombre del controlador y acción a ejecutar
        // Es llamada por los métodos helpers get(), post(), put(), delete()
        // No retorna nada, solo almacena la ruta en el array interno $routes
        public function addRoute($method, $pattern, $controller, $action) {
            $this->routes[] = [
                'method' => strtoupper($method),
                'pattern' => $pattern,
                'controller' => $controller,
                'action' => $action
            ];
        }

        // get: Helper para registrar rutas GET
        // Internamente llama a addRoute() con método 'GET'
        // Usado para endpoints de lectura (obtener datos)
        public function get($pattern, $controller, $action) {
            $this->addRoute('GET', $pattern, $controller, $action);
        }

        // post: Helper para registrar rutas POST
        // Internamente llama a addRoute() con método 'POST'
        // Usado para endpoints de creación (crear nuevos recursos)
        public function post($pattern, $controller, $action) {
            $this->addRoute('POST', $pattern, $controller, $action);
        }

        // put: Helper para registrar rutas PUT
        // Internamente llama a addRoute() con método 'PUT'
        // Usado para endpoints de actualización (modificar recursos existentes)
        public function put($pattern, $controller, $action) {
            $this->addRoute('PUT', $pattern, $controller, $action);
        }

        // delete: Helper para registrar rutas DELETE
        // Internamente llama a addRoute() con método 'DELETE'
        // Usado para endpoints de eliminación (borrar recursos)
        public function delete($pattern, $controller, $action) {
            $this->addRoute('DELETE', $pattern, $controller, $action);
        }

       // resolve: Función principal del router, procesa la solicitud HTTP entrante
       // Recibe URI y método HTTP (GET, POST, PUT, DELETE)
       // Busca en el array de rutas registradas hasta encontrar una coincidencia
       // Extrae parámetros dinámicos de la URL (ej: /clientes/{id} captura el id)
       // Carga dinámicamente el archivo del controlador correspondiente
       // Instancia el controlador y ejecuta la acción solicitada
       // Maneja errores de archivo no encontrado, clase inexistente o método faltante
       // Retorna el resultado de la acción del controlador o false en caso de error
       public function resolve($uri, $method) {
        $method = strtoupper($method);

        // Itera sobre todas las rutas registradas para encontrar una coincidencia
        foreach ($this->routes as $route) {
            // Salta rutas que no coinciden con el método HTTP
            if ($route['method'] !== $method) {
                continue;
            }

            // Convierte el patrón de ruta en expresión regular
            // Transforma {id} en ([^/]+) para capturar parámetros dinámicos
            $pattern = preg_replace('/\{([^}]+)\}/', '([^/]+)', $route['pattern']);
            $pattern = '/^' . str_replace('/', '\/', $pattern) . '$/';

            // Intenta hacer match de la URI con el patrón
            if (preg_match($pattern, $uri, $matches)) {
                // Elimina la coincidencia completa, deja solo los parámetros capturados
                array_shift($matches);

                $controllerName = $route['controller'];
                $actionName = $route['action'];

                // Normaliza el nombre de la clase del controlador (elimina .php si existe)
                $controllerClass = str_replace('.php', '', $controllerName);

                // Construye la ruta completa al archivo del controlador
                $controllerFile = str_ends_with($controllerName, '.php') ? $controllerName : $controllerName . '.php';
                $controllerFilePath = __DIR__ . "/../controllers/{$controllerFile}";

                // Verifica que el archivo del controlador exista en el filesystem
                if (!file_exists($controllerFilePath)) {
                    http_response_code(500);
                    echo json_encode(['error' => "Controller file not found: {$controllerFile}"]);
                    return false;
                }

                // Carga el archivo del controlador (require_once previene carga duplicada)
                require_once $controllerFilePath;

                // Verifica que la clase PHP esté definida en el archivo
                if (!class_exists($controllerClass)) {
                    http_response_code(500);
                    echo json_encode(['error' => "Class {$controllerClass} not found after loading file"]);
                    return false;
                }

                // Intenta instanciar el controlador
                // El constructor del controlador puede inicializar dependencias (Auth, modelos, etc.)
                try {
                    $controller = new $controllerClass();
                } catch (Exception $e) {
                    http_response_code(500);
                    echo json_encode([
                        'error' => 'Error creating controller instance',
                        'details' => [
                            'message' => $e->getMessage(),
                            'file' => $e->getFile(),
                            'line' => $e->getLine()
                        ]
                    ]);
                    return false;
                }

                // Verifica que el método de acción exista en el controlador
                if (method_exists($controller, $actionName)) {
                    // Ejecuta el método del controlador pasando los parámetros capturados de la URL
                    // call_user_func_array permite pasar un array de parámetros dinámicamente
                    try {
                        return call_user_func_array([$controller, $actionName], $matches);
                    } catch (Exception $e) {
                        http_response_code(500);
                        echo json_encode([
                            'error' => 'Error executing controller method',
                            'details' => [
                                'message' => $e->getMessage(),
                                'file' => $e->getFile(),
                                'line' => $e->getLine()
                            ]
                        ]);
                        return false;
                    }
                } else {
                    http_response_code(500);
                    echo json_encode(['error' => "Method '{$actionName}' not found in controller '{$controllerClass}'"]);
                    return false;
                }
            }
        }

        // Si ninguna ruta coincidió, retorna 404
        http_response_code(404);
        echo json_encode(['error' => 'Ruta no encontrada']);
        return false;
}


        // renderView: Renderiza una vista PHP con un layout wrapper
        // Recibe la ruta de la vista y un array de datos para inyectar en la vista
        // Usa output buffering para capturar el contenido de la vista
        // extract() convierte el array $data en variables individuales accesibles en la vista
        // La vista se incluye primero, luego su contenido se pasa al layout principal
        // No es llamada directamente por el router, sino por controladores que devuelven HTML
        public function renderView($viewPath, $data = []) {
            // Extrae valores con defaults para el layout principal
            $title = $data['title'] ?? 'ARA & Bustamante Consultores';
            $favicon = $data['favicon'] ?? '🏢';
            $bodyClass = $data['bodyClass'] ?? '';
            $extraCSS = $data['extraCSS'] ?? '';
            $extraJS = $data['extraJS'] ?? '';

            // extract() convierte ['nombre' => 'valor'] en $nombre = 'valor'
            // Permite que las vistas accedan a los datos como variables locales
            extract($data);

            // Inicia buffer de salida para capturar el output de la vista
            ob_start();

            // Incluye el archivo de vista, que genera HTML
            // La vista tiene acceso a todas las variables extraídas
            include __DIR__ . "/../views/{$viewPath}";

            // Captura todo el output generado por la vista en $content
            $content = ob_get_clean();

            // Incluye el layout principal que envuelve el contenido de la vista
            // main.php tiene acceso a $content y las variables del layout
            include __DIR__ . '/../views/layouts/main.php';
        }
    }

?>