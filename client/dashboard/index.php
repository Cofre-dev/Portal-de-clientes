<?php
// Client Dashboard Page
require_once __DIR__ . '/../../backend/config/Auth.php';
require_once __DIR__ . '/../../backend/models/User.php';
require_once __DIR__ . '/../../backend/models/Cliente.php';

$auth = new Auth();

// DEBUG: Ver estado de sesión
error_log("Client Dashboard - Session status: " . (session_status() === PHP_SESSION_ACTIVE ? 'ACTIVE' : 'INACTIVE'));
error_log("Client Dashboard - isLoggedIn: " . ($auth->isLoggedIn() ? 'YES' : 'NO'));
error_log("Client Dashboard - Session data: " . print_r($_SESSION, true));

// NOTA: La verificación de autenticación se hace en JavaScript (checkAuth)
// Esto permite que el usuario con token JWT válido pueda acceder
// La sesión PHP se sincroniza en el checkAuth() mediante /api/auth/session-token

$csrfToken = $auth->getCSRFToken();

// Obtener información del usuario para el mensaje de bienvenida
$welcomeMessage = '';
$displayName = 'Usuario';

try {
    if (isset($_SESSION['user_id']) && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'cliente') {
        $userModel = new User();
        $clienteModel = new Cliente();

        $user = $userModel->findById($_SESSION['user_id']);
        if ($user) {
            $displayName = $user['username'];

            // Si es cliente, obtener información de la empresa
            if ($user['role'] === 'cliente') {
                $cliente = $clienteModel->findByUserId($user['id']);
                if ($cliente && !empty($cliente['razon_social'])) {
                    $displayName = $cliente['razon_social'];
                }
            }
        }
    }
} catch (Exception $e) {
    // Si hay algún error, usar el nombre por defecto
    error_log("Error obteniendo información del usuario: " . $e->getMessage());
}

// Generar token JWT para las peticiones AJAX
$jwtToken = null;
$userData = null;
if (isset($_SESSION['user_id']) && isset($_SESSION['user_role'])) {
    try {
        $userModel = new User();
        $clienteModel = new Cliente();

        $user = $userModel->findById($_SESSION['user_id']);
        if ($user && $user['role'] === 'cliente') {
            // Agregar información del cliente si existe
            $cliente = $clienteModel->findByUserId($user['id']);
            if ($cliente) {
                $user['cliente_id'] = $cliente['id'];
                $user['razon_social'] = $cliente['razon_social'];
                $user['rut_empresa'] = $cliente['rut_empresa'];
                $user['email'] = $cliente['email'] ?? $user['email'];
            }

            // Generar token JWT directamente (ahora es método público)
            $jwtToken = $auth->generateToken($user);

            $userData = $user;
            // Limpiar password del array
            unset($userData['password']);
        }
    } catch (Exception $e) {
        error_log("Error generando token JWT: " . $e->getMessage());
    }
}

$title = 'Dashboard Cliente - ARA & Bustamante';
$favicon = '🏢';
$bodyClass = '';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?></title>

    <link rel="icon" type="image/x-icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'><?= $favicon ?></text></svg>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

    <link rel="stylesheet" href="/assets/styles.css">
    <!-- Estilos del Dashboard Cliente centralizados en /assets/styles.css - Sección: CLIENT DASHBOARD STYLES -->
</head>

<body class="<?= $bodyClass ?>">
    <div class="client-dashboard">
        <!-- Welcome Message -->
        <div id="welcomeMessage" class="welcome-message">
            <div class="welcome-content">
                <div class="welcome-icon">
                    <i class="fas fa-rocket"></i>
                </div>
                <div class="welcome-text">
                    <h2><span id="dynamicGreeting"></span>, <?= htmlspecialchars($displayName) ?>!</h2>
                </div>
                <button class="welcome-close" onclick="hideWelcomeMessage()" title="Cerrar mensaje">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        <nav class="navbar">
            <div class="nav-brand">
                <div
                 class="brand-logo">
                    <i class="fas fa-calculator"></i>
                    <span>ARA & BUSTAMANTE CONSULTORES</span>
                </div>
            </div>
            <div class="nav-center">
                <div class="nav-tabs">
                    <button class="nav-tab active" data-tab="documents">
                        <i class="fas fa-folder-open"></i>
                        Documentos
                    </button>
                    <button class="nav-tab" data-tab="consultas">
                        <i class="fas fa-comments"></i>
                        Consultas
                    </button>
                    <button class="nav-tab" data-tab="profile">
                        <i class="fas fa-user-circle"></i>
                        Mi Perfil
                    </button>
                </div>
            </div>
            <div class="nav-user">
                <button id="notificacionesClienteBtn" class="btn-notification">
                    <i class="fas fa-bell"></i>
                    <span id="notificationClienteBadge" class="notification-badge" style="display: none;">0</span>
                </button>
                <div class="user-info">
                    <span id="userInfo"></span>
                    <div class="user-role">Portal Cliente</div>
                </div>

                <!-- Boton para cambiar contraseña -->
                <!-- <button id="cambiarPasswordClienteBtn" class="btn btn-outline" style="margin-right: 1rem;">
                    <i class="fas fa-key"></i>
                    Cambiar Contraseña
                </button> -->
                
                <button id="logoutBtn" class="btn btn-outline">
                    <i class="fas fa-sign-out-alt"></i>
                    Salir
                </button>
            </div>
        </nav>

        <!-- Documents Tab -->
        <div id="documentsTab" class="tab-content active">
            <div class="dashboard-container">
                <div class="dashboard-header">
                    <div class="header-left">
                        <h2><i class="fas fa-folder-open"></i> Gestión de Documentos</h2>
                        <div class="help-text" style="margin-top: 10px; padding: 10px; background: rgba(0,123,186,0.1); border-radius: 6px; border-left: 4px solid #007cba;">
                            <small style="color: #005a8b;">
                                <i class="fas fa-info-circle"></i>
                                <strong>¿Cómo subir archivos?</strong> Haz clic en cualquier categoría abajo para abrir su gestión de documentos.
                            </small>
                        </div>
                    </div>
                    <div class="header-actions">
                        <button id="createCategoryBtn" class="btn btn-secondary">
                            <i class="fas fa-plus"></i>
                            Nueva Categoría
                        </button>
                        <!-- <button id="refreshBtn" class="btn btn-outline">
                            <i class="fas fa-sync-alt"></i>
                            Actualizar
                        </button> -->
                    </div>
                </div>

                <div class="categories-container">
                    <div id="categoriesGrid" class="categories-grid">
                        <!-- Las categorías se cargarán aquí dinámicamente -->
                    </div>
                </div>
            </div>
        </div>

        <!-- Profile Tab -->
        <div id="profileTab" class="tab-content">
            <div class="dashboard-container">
                <div class="profile-container">
                    <div class="profile-header">
                        <h2><i class="fas fa-user-circle"></i> Información de la Empresa</h2>
                    </div>
                    <div class="profile-content">
                        <div class="profile-card">
                            <div class="profile-info">
                                <div class="info-group">
                                    <label>Razón Social:</label>
                                    <span id="profileRazonSocial">-</span>
                                </div>
                                <div class="info-group">
                                    <label>RUT:</label>
                                    <span id="profileRut">-</span>
                                </div>
                                <div class="info-group">
                                    <label>Email:</label>
                                    <span id="profileEmail">-</span> 
                                </div>
                                <div class="info-group">
                                    <label>Usuario:</label>
                                    <span id="profileUsername">-</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Consultas Tab -->
        <div id="consultasTab" class="tab-content">
            <div class="dashboard-container">
                <div class="dashboard-header">
                    <h2><i class="fas fa-comments"></i> Mis Consultas</h2>
                    <button id="nuevaConsultaBtn" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Nueva Consulta
                    </button>
                </div>

                <!-- Filtros de consulta -->
                <div style="margin-bottom: 1.5rem; display: flex; gap: 1rem; align-items: center;">
                    <button class="btn btn-sm btn-outline" id="filtroTodasConsultas" style="background: var(--primary-color); color: white;">
                        Todas
                    </button>
                    <button class="btn btn-sm btn-outline" id="filtroTecnicas">
                        <i class="fas fa-code"></i> Técnicas
                    </button>
                    <button class="btn btn-sm btn-outline" id="filtroUsabilidad">
                        <i class="fas fa-lightbulb"></i> Usabilidad
                    </button>
                </div>

                <!-- Lista de Consultas -->
                <div id="consultasLista" class="consultas-container">
                    <div style="text-align: center; padding: 3rem; color: #666;">
                        <i class="fas fa-comments" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                        <p>No tienes consultas aún</p>
                        <button onclick="document.getElementById('nuevaConsultaBtn').click()" class="btn btn-primary" style="margin-top: 1rem;">
                            <i class="fas fa-plus"></i> Crear Primera Consulta
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Nueva Consulta -->
        <div id="nuevaConsultaModal" class="modal">
            <div class="modal-content" style="max-width: 600px;">
                <div class="modal-header">
                    <h3><i class="fas fa-comments"></i> Nueva Consulta</h3>
                    <button class="modal-close">&times;</button>
                </div>
                <div class="modal-body">
                    <form id="nuevaConsultaForm">
                        <div class="form-group">
                            <label for="consultaTipo">Tipo de Consulta *</label>
                            <select id="consultaTipo" class="form-control" required>
                                <option value="usabilidad">Usabilidad - Dudas sobre cómo usar el sistema</option>
                                <option value="tecnica">Técnica - Problemas técnicos o errores</option>
                            </select>
                            <small class="form-text" style="color: #666;">
                                Selecciona "Usabilidad" para preguntas sobre cómo funciona algo, o "Técnica" para reportar problemas o errores.
                            </small>
                        </div>

                        <div class="form-group">
                            <label for="consultaAsunto">Asunto *</label>
                            <input type="text" id="consultaAsunto" class="form-control" placeholder="Ej: ¿Cómo subo múltiples archivos?" required maxlength="200">
                        </div>

                        <div class="form-group">
                            <label for="consultaMensaje">Mensaje *</label>
                            <textarea id="consultaMensaje" class="form-control" placeholder="Describe tu consulta con el mayor detalle posible..." rows="6" required maxlength="1000"></textarea>
                            <small class="form-text" style="color: #666;">
                                <span id="consultaMensajeCount">0</span>/1000 caracteres
                            </small>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" data-action="cancel">Cancelar</button>
                    <button type="submit" form="nuevaConsultaForm" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Enviar Consulta
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Ver Consulta -->
        <div id="verConsultaModal" class="modal">
            <div class="modal-content" style="max-width: 800px;">
                <div class="modal-header">
                    <h3><i class="fas fa-comments"></i> <span id="consultaDetalleAsunto">Consulta</span></h3>
                    <button class="modal-close" id="verConsultaModalCloseX">&times;</button>
                </div>
                <div class="modal-body">
                    <div id="consultaDetalle">
                        <!-- Detalles de la consulta -->
                        <div style="background: #f8f9fa; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                <span style="font-weight: 600; color: #333;">
                                    <i class="fas fa-tag"></i> <span id="consultaDetalleTipo"></span>
                                </span>
                                <span id="consultaDetalleEstado" class="badge"></span>
                            </div>
                            <div style="color: #666; font-size: 0.9rem;">
                                <i class="fas fa-calendar"></i> <span id="consultaDetalleFecha"></span>
                            </div>
                        </div>

                        <div style="margin-bottom: 1rem;">
                            <strong style="color: #333;">Mensaje inicial:</strong>
                            <p id="consultaDetalleMensaje" style="margin: 0.5rem 0; padding: 1rem; background: white; border-left: 4px solid var(--primary-color); border-radius: 4px;"></p>
                        </div>

                        <!-- Mensajes de la conversación -->
                        <div style="margin-top: 1.5rem;">
                            <h4 style="margin-bottom: 1rem; color: #333;"><i class="fas fa-comments"></i> Conversación</h4>
                            <div id="consultaMensajes" style="max-height: 400px; overflow-y: auto; padding: 1rem; background: #f8f9fa; border-radius: 8px;">
                                <!-- Mensajes se cargarán aquí -->
                            </div>
                        </div>

                        <!-- Responder -->
                        <div style="margin-top: 1.5rem;">
                            <form id="responderConsultaForm">
                                <div class="form-group">
                                    <label for="respuestaMensaje"><i class="fas fa-reply"></i> Responder</label>
                                    <textarea id="respuestaMensaje" class="form-control" placeholder="Escribe tu respuesta..." rows="4" required maxlength="1000"></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-paper-plane"></i> Enviar Respuesta
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" id="verConsultaModalCloseBtn">Cerrar</button>
                </div>
            </div>
        </div>

        <!-- Modal Notificaciones -->
        <div id="notificacionesClienteModal" class="modal">
            <div class="modal-content" style="max-width: 600px;">
                <div class="modal-header">
                    <h3><i class="fas fa-bell"></i> Notificaciones</h3>
                    <button class="modal-close">&times;</button>
                </div>
                <div class="modal-body">
                    <div style="margin-bottom: 1rem; display: flex; justify-content: space-between; align-items: center;">
                        <span style="color: #666; font-size: 0.9rem;">
                            <span id="notifClienteCount">0</span> notificaciones
                        </span>
                        <button id="marcarTodasLeidasClienteBtn" class="btn btn-sm btn-outline">
                            <i class="fas fa-check-double"></i> Marcar todas como leídas
                        </button>
                    </div>
                    <div id="notificacionesClienteLista" style="max-height: 400px; overflow-y: auto;">
                        <!-- Notificaciones se cargarán aquí -->
                    </div>
                </div>
            </div>
        </div>

        <!-- Category Modal -->
        <div id="categoryModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3><i class="fas fa-folder-plus"></i> Nueva Categoría de Documentos</h3>
                    <button class="modal-close">&times;</button>
                </div>
                <div class="modal-body">
                    <form id="categoryForm">
                        <input type="hidden" id="categoryCsrfToken" value="<?= htmlspecialchars($csrfToken) ?>">
                        <div class="form-group">
                            <label for="categoryName">Nombre de la Categoría *</label>
                            <input type="text" id="categoryName" placeholder="Ej: Cartola Bancaria, Facturas, Boletas, etc."
                                   required maxlength="100">
                        </div>
                        <div class="form-group">
                            <label for="categoryDescription">Descripción</label>
                            <textarea id="categoryDescription" placeholder="Descripción opcional de la categoría"
                                      rows="3" maxlength="500"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" data-action="cancel">Cancelar</button>
                    <button type="submit" form="categoryForm" class="btn btn-primary">
                        <i class="fas fa-plus"></i>
                        Crear Categoría
                    </button>
                </div>
            </div>
        </div>

        <!-- Enhanced Document Modal -->
        <div id="documentModal" class="modal">
            <div class="modal-content large">
                <div class="modal-header">
                    <h3><i class="fas fa-folder-open"></i> <span id="modalCategoryName">Documentos</span></h3>
                    <div class="modal-actions">
                        <button id="refreshDocumentsBtn" class="btn btn-outline btn-sm">
                            <i class="fas fa-sync-alt"></i> Actualizar
                        </button>
                        <button class="modal-close">&times;</button>
                    </div>
                </div>
                <div class="modal-body">

                    <!-- Navegación de carpetas -->
                    <div id="clientBreadcrumbNav" style="margin-bottom: 1rem; padding: 0.5rem;  background: #f8f9fa; border-radius: 4px; display: none;">
                        <small style="color: #666;">Ubicación:</small>
                        <span id="clientBreadcrumbContent"></span>
                    </div>

                    <!-- Botones de acción -->
                    <div style="display: flex; gap: 0.5rem; margin-bottom: 1rem;">
                        <button id="crearCarpetaClienteBtn" class="btn btn-success btn-sm">
                            <i class="fas fa-folder-plus"></i> Agregar Carpeta
                        </button>

                        <button id="volverAtrasClienteBtn" class="btn btn-secondary btn-sm" style="display: none;">
                            <i class="fas fa-arrow-left"></i> Volver
                        </button>
                    </div>

                    <!-- Upload Area -->
                    <div class="upload-section">
                        <div class="upload-area" id="uploadArea">
                            <div class="upload-content">
                                <i class="fas fa-cloud-upload-alt" style="font-size: 3rem; color: #007cba; margin-bottom: 1rem;"></i>
                                <h4>Subir Archivos o Carpetas</h4>
                                <p>Arrastra archivos/carpetas aquí o haz clic para seleccionar</p>
                                <span class="upload-formats" style="display: block; margin-top: 1rem;">PDF, DOC, XLS, JPG, PNG (máx. 10MB por archivo) - Las carpetas se comprimen automáticamente en ZIP</span>
                                <input type="file" id="fileInput" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.zip" style="display: none;">
                            </div>
                            <div class="upload-overlay">
                                <i class="fas fa-download"></i>
                                <p>Suelta los archivos/carpetas aquí</p>
                            </div>
                        </div>

                        <!-- Upload Progress -->
                        <div id="uploadProgress" class="upload-progress" style="display: none;">
                            <div class="progress-bar">
                                <div class="progress-fill"></div>
                            </div>
                            <span class="progress-text">Subiendo archivo...</span>
                        </div>
                    </div>

                    <!-- Lista de carpetas -->
                    <div id="carpetasClienteLista" style="margin-bottom: 1rem;">
                        <!-- Las carpetas se cargarán aquí -->
                    </div>

                    <!-- Documents List -->
                    <div class="documents-section">
                        <div class="documents-header">
                            <h4><i class="fas fa-file-alt"></i> Archivos</h4>
                            <div class="documents-stats" id="documentsStats">
                                <span>0 archivos</span>
                            </div>
                        </div>
                        <div class="documents-list" id="documentsList">
                            <!-- Los documentos se cargarán aquí -->
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Rename Modal -->
        <div id="renameModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3><i class="fas fa-edit"></i> Renombrar Archivo</h3>
                    <button class="modal-close">&times;</button>
                </div>
                <div class="modal-body">
                    <form id="renameForm">
                        <div class="form-group">
                            <label for="newFileName">Nuevo nombre:</label>
                            <input type="text" id="newFileName" class="form-control" required maxlength="255">
                            <small class="form-text">Ingrese el nombre sin la extensión</small>
                        </div>
                        <div class="current-name">
                            <strong>Nombre actual:</strong> <span id="currentFileName"></span>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" data-action="cancel">Cancelar</button>
                    <button type="submit" form="renameForm" class="btn btn-primary">
                        <i class="fas fa-save"></i> Guardar
                    </button>
                </div>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div id="deleteConfirmModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3><i class="fas fa-exclamation-triangle"></i> Confirmar eliminación</h3>
                    <button class="modal-close">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="delete-warning">
                        <div class="warning-icon">
                            <i class="fas fa-trash-alt"></i>
                        </div>
                        <div class="warning-text">
                            <h4>¿Estás seguro de que deseas eliminar este documento?</h4>
                            <p>Esta acción no se puede deshacer. El archivo será eliminado permanentemente.</p>
                            <div class="file-info">
                                <strong>Archivo:</strong> <span id="deleteFileName">-</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" data-action="cancel">Cancelar</button>
                    <button type="button" id="confirmDeleteBtn" class="btn btn-danger">
                        <i class="fas fa-trash"></i> Eliminar archivo
                    </button>
                </div>
            </div>
        </div>

        <!-- Create Folder Modal -->
        <div id="createFolderModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3><i class="fas fa-folder-plus"></i> Nueva Carpeta</h3>
                    <button class="modal-close">&times;</button>
                </div>
                <div class="modal-body">
                    <form id="crearCarpetaClienteForm">
                        <div class="form-group">
                            <label for="nombreCarpetaCliente">Nombre de la carpeta *</label>
                            <input type="text" id="nombreCarpetaCliente" class="form-control" placeholder="Ej: Facturas 2024" required maxlength="100">
                        </div>
                        <div class="form-group">
                            <label for="descripcionCarpetaCliente">Descripción (opcional)</label>
                            <textarea id="descripcionCarpetaCliente" class="form-control" placeholder="Descripción de la carpeta" rows="3" maxlength="500"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" data-action="cancel">Cancelar</button>
                    <button type="submit" form="crearCarpetaClienteForm" class="btn btn-success">
                        <i class="fas fa-folder-plus"></i> Crear Carpeta
                    </button>
                </div>
            </div>
        </div>


        <!-- Modal de Atributos del Archivo -->
        <div id="fileAttributesModal" class="modal">
            <div class="modal-content" style="max-width: 600px;">
                <div class="modal-header" style="border-bottom: 2px solid #28a745;">
                    <h3><i class="fas fa-file-alt"></i> Detalles del Archivo Subido</h3>
                    <button class="modal-close">&times;</button>
                </div>
                <div class="modal-body">
                    <div style="padding: 20px;">
                        <div class="file-attribute-grid" style="display: grid; gap: 15px;">
                            <div class="attribute-item" style="border-bottom: 1px solid #eee; padding-bottom: 10px;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <i class="fas fa-file" style="color: #007cba; font-size: 1.2rem;"></i>
                                    <strong style="color: #555; min-width: 140px;">Nombre del archivo:</strong>
                                    <span id="attrNombreArchivo" style="color: #333; word-break: break-word;">-</span>
                                </div>
                            </div>

                            <div class="attribute-item" style="border-bottom: 1px solid #eee; padding-bottom: 10px;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <i class="fas fa-hdd" style="color: #007cba; font-size: 1.2rem;"></i>
                                    <strong style="color: #555; min-width: 140px;">Tamaño:</strong>
                                    <span id="attrTamano" style="color: #333;">-</span>
                                </div>
                            </div>

                            <div class="attribute-item" style="border-bottom: 1px solid #eee; padding-bottom: 10px;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <i class="fas fa-file-code" style="color: #007cba; font-size: 1.2rem;"></i>
                                    <strong style="color: #555; min-width: 140px;">Tipo:</strong>
                                    <span id="attrTipoMime" style="color: #333;">-</span>
                                </div>
                            </div>

                            <div class="attribute-item" style="border-bottom: 1px solid #eee; padding-bottom: 10px;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <i class="fas fa-user" style="color: #007cba; font-size: 1.2rem;"></i>
                                    <strong style="color: #555; min-width: 140px;">Subido por:</strong>
                                    <span id="attrSubidoPor" style="color: #333;">-</span>
                                </div>
                            </div>

                            <div class="attribute-item" style="border-bottom: 1px solid #eee; padding-bottom: 10px;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <i class="fas fa-calendar" style="color: #007cba; font-size: 1.2rem;"></i>
                                    <strong style="color: #555; min-width: 140px;">Fecha de subida:</strong>
                                    <span id="attrFechaSubida" style="color: #333;">-</span>
                                </div>
                            </div>

                            <div class="attribute-item" style="padding-bottom: 10px;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <i class="fas fa-shield-alt" style="color: #007cba; font-size: 1.2rem;"></i>
                                    <strong style="color: #555; min-width: 140px;">Rol del usuario:</strong>
                                    <span id="attrRolSubidor" style="color: #333;">-</span>
                                </div>
                            </div>
                        </div>

                        <div style="margin-top: 20px; padding: 15px; background: #f0f8ff; border-left: 4px solid #28a745; border-radius: 4px;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <i class="fas fa-check-circle" style="color: #28a745; font-size: 1.5rem;"></i>
                                <span style="color: #333; font-weight: 500;">El archivo se ha subido correctamente</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" id="closeFileAttributesBtn">
                        <i class="fas fa-check"></i> Aceptar
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal de Cambio de Contraseña -->
        <div id="cambiarPasswordModal" class="modal">
            <div class="modal-content" style="max-width: 500px;">
                <div class="modal-header" style="border-bottom: 2px solid #dc3545;">
                    <h3><i class="fas fa-key"></i> Cambio de Contraseña Obligatorio</h3>
                </div>
                <div class="modal-body">
                    <div style="padding: 20px;">
                        <div style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin-bottom: 20px; border-radius: 4px;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <i class="fas fa-exclamation-triangle" style="color: #ffc107; font-size: 1.5rem;"></i>
                                <div>
                                    <p style="margin: 0; color: #856404; font-weight: 500;">Por políticas de seguridad</p>
                                    <p style="margin: 0; color: #856404; font-size: 0.9rem;">Debes cambiar tu contraseña antes de continuar</p>
                                </div>
                            </div>
                        </div>

                        <form id="cambiarPasswordForm">
                            <div class="form-group">
                                <label for="passwordActual"><i class="fas fa-lock"></i> Contraseña Actual *</label>
                                <input type="password" id="passwordActual" class="form-control" placeholder="Ingresa tu contraseña actual" required>
                            </div>

                            <div class="form-group">
                                <label for="passwordNueva"><i class="fas fa-key"></i> Nueva Contraseña *</label>
                                <input type="password" id="passwordNueva" class="form-control" placeholder="Mínimo 6 caracteres" required minlength="6">
                                <small class="form-text" style="color: #666;">La contraseña debe tener al menos 6 caracteres</small>
                            </div>

                            <div class="form-group">
                                <label for="passwordConfirmar"><i class="fas fa-check-circle"></i> Confirmar Nueva Contraseña *</label>
                                <input type="password" id="passwordConfirmar" class="form-control" placeholder="Confirma tu nueva contraseña" required minlength="6">
                            </div>

                            <div id="passwordError" style="display: none; margin-top: 10px; padding: 10px; background: #f8d7da; border-left: 4px solid #dc3545; border-radius: 4px;">
                                <i class="fas fa-exclamation-circle" style="color: #721c24;"></i>
                                <span id="passwordErrorText" style="color: #721c24; margin-left: 5px;"></span>
                            </div>
                        </form>
                    </div>
                </div>
                <!-- Boton para cambiar la contraseña -->
                <div class="modal-footer">
                    <button type="submit" form="cambiarPasswordForm" class="btn btn-danger">
                        <i class="fas fa-key"></i> Cambiar Contraseña
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal de Cambio de Contraseña Voluntario -->
        <!-- <div id="cambiarPasswordClienteModal" class="modal">
            <div class="modal-content" style="max-width: 500px;">
                <div class="modal-header" style="border-bottom: 2px solid #007cba;">
                    <h3><i class="fas fa-key"></i> Cambiar Contraseña</h3>
                    <span class="modal-close" onclick="clientDashboard.closeModal('cambiarPasswordClienteModal')">&times;</span>
                </div>
                <div class="modal-body">
                    <div style="padding: 20px;">
                        <div style="background: #e7f3ff; border-left: 4px solid #007cba; padding: 15px; margin-bottom: 20px; border-radius: 4px;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <i class="fas fa-info-circle" style="color: #007cba; font-size: 1.5rem;"></i>
                                <div>
                                    <p style="margin: 0; color: #004085; font-weight: 500;">Actualiza tu contraseña</p>
                                    <p style="margin: 0; color: #004085; font-size: 0.9rem;">Ingresa tu contraseña actual y elige una nueva contraseña segura</p>
                                </div>
                            </div>
                        </div>

                        <form id="cambiarPasswordClienteForm">
                            <div class="form-group">
                                <label for="passwordActualCliente"><i class="fas fa-lock"></i> Contraseña Actual *</label>
                                <input type="password" id="passwordActualCliente" class="form-control" placeholder="Ingresa tu contraseña actual" required>
                            </div>

                            <div class="form-group">
                                <label for="passwordNuevaCliente"><i class="fas fa-key"></i> Nueva Contraseña *</label>
                                <input type="password" id="passwordNuevaCliente" class="form-control" placeholder="Mínimo 6 caracteres" required minlength="6">
                                <small class="form-text" style="color: #666;">La contraseña debe tener al menos 6 caracteres</small>
                            </div>

                            <div class="form-group">
                                <label for="passwordConfirmarCliente"><i class="fas fa-check-circle"></i> Confirmar Nueva Contraseña *</label>
                                <input type="password" id="passwordConfirmarCliente" class="form-control" placeholder="Confirma tu nueva contraseña" required minlength="6">
                            </div>

                            <div id="passwordErrorCliente" style="display: none; margin-top: 10px; padding: 10px; background: #f8d7da; border-left: 4px solid #dc3545; border-radius: 4px;">
                                <i class="fas fa-exclamation-circle" style="color: #721c24;"></i>
                                <span id="passwordErrorTextCliente" style="color: #721c24; margin-left: 5px;"></span>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="clientDashboard.closeModal('cambiarPasswordClienteModal')" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                    <button type="submit" form="cambiarPasswordClienteForm" class="btn btn-primary">
                        <i class="fas fa-key"></i> Cambiar Contraseña
                    </button>
                </div>
            </div>
        </div> -->

    </div>

    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="loading-overlay">
        <div class="loading-spinner">
            <div class="spinner"></div>
            <p>Cargando...</p>
        </div>
    </div>

    <!-- Notification -->
    <div id="notification" class="notification">
        <div class="notification-content">
            <span id="notificationText"></span>
            <button class="notification-close" onclick="hideNotification()">×</button>
        </div>
    </div>

    <!-- Scripts -->
    <script src="/assets/js/app.js"></script>
    <script>
    // Cliente Dashboard App
    class ClientDashboard {
        constructor() {
            this.baseURL = '/api';
            this.userInfo = JSON.parse(localStorage.getItem('userInfo') || '{}');
            this.categories = [];
            this.currentCategory = null;
            this.currentCarpetaId = null;
            this.currentCarpetaNombre = null;
            this.carpetaStack = [];
            this.carpetaStackNombres = [];
            this.isDownloading = false;
            this.init();
        }

        async init() {
            const authValid = await this.checkAuth();
            if (!authValid) return;

            // Inicializar saludo dinámico
            this.initDynamicGreeting();
            
            this.bindEvents();
            this.updateUserInfo();
            this.loadCategories();
            this.loadProfile();
        }

        initDynamicGreeting() {
            const greetingEl = document.getElementById('dynamicGreeting');
            if (greetingEl && typeof getGreeting === 'function') {
                greetingEl.textContent = getGreeting();
            }
        }

        async checkAuth() {
            const token = localStorage.getItem('token');
            const userInfoRaw = localStorage.getItem('userInfo');

            if (!token || !userInfoRaw) {
                this.redirectToLogin();
                return false;
            }

            try {
                this.userInfo = JSON.parse(userInfoRaw);
            } catch (e) {
                this.redirectToLogin();
                return false;
            }

            if (!this.userInfo.username || this.userInfo.role !== 'cliente') {
                this.redirectToLogin();
                return false;
            }

            return true;
        }

        redirectToLogin() {
            localStorage.removeItem('token');
            localStorage.removeItem('userInfo');
            localStorage.removeItem('admin_token');
            localStorage.removeItem('admin_userInfo');
            window.location.href = '/client/login/';
        }

        abrirModalCambiarPasswordCliente() {
            // Resetear formulario
            document.getElementById('cambiarPasswordClienteForm').reset();

            // Ocultar errores previos
            document.getElementById('passwordErrorCliente').style.display = 'none';

            // Abrir modal
            // this.showModal('cambiarPasswordClienteModal');

            // Configurar evento submit
            const form = document.getElementById('cambiarPasswordClienteForm');
            form.onsubmit = (e) => this.cambiarPasswordCliente(e);
        }

        async cambiarPasswordCliente(event) {
            event.preventDefault();

            const passwordActual = document.getElementById('passwordActualCliente').value;
            const passwordNueva = document.getElementById('passwordNuevaCliente').value;
            const passwordConfirmar = document.getElementById('passwordConfirmarCliente').value;

            // Ocultar errores previos
            document.getElementById('passwordErrorCliente').style.display = 'none';

            // Validaciones
            if (passwordNueva !== passwordConfirmar) {
                this.mostrarErrorPasswordCliente('Las contraseñas nuevas no coinciden');
                return;
            }

            if (passwordNueva.length < 6) {
                this.mostrarErrorPasswordCliente('La nueva contraseña debe tener al menos 6 caracteres');
                return;
            }

            if (passwordActual === passwordNueva) {
                this.mostrarErrorPasswordCliente('La nueva contraseña debe ser diferente a la actual');
                return;
            }

            try {
                showLoading();

                const token = localStorage.getItem('token');
                const response = await fetch('/api/auth/cambiar-password', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${token}`
                    },
                    body: JSON.stringify({
                        password_actual: passwordActual,
                        password_nueva: passwordNueva
                    })
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    // Cerrar el modal
                    // this.closeModal('cambiarPasswordClienteModal');

                    // Limpiar el formulario
                    document.getElementById('cambiarPasswordClienteForm').reset();

                    hideLoading();

                    // Mostrar mensaje de éxito
                    showNotification('¡Contraseña cambiada exitosamente!', 'success');

                } else {
                    hideLoading();
                    this.mostrarErrorPasswordCliente(data.error || 'Error al cambiar la contraseña');
                }
            } catch (error) {
                hideLoading();
                this.mostrarErrorPasswordCliente('Error de conexión. Intenta nuevamente.');
                console.error('Error:', error);
            }
        }

        mostrarErrorPasswordCliente(mensaje) {
            const errorDiv = document.getElementById('passwordErrorCliente');
            const errorText = document.getElementById('passwordErrorTextCliente');

            if (errorDiv && errorText) {
                errorText.textContent = mensaje;
                errorDiv.style.display = 'block';
            }
        }

        bindEvents() {
            document.getElementById('logoutBtn').addEventListener('click', () => {
                // Confirmar antes de cerrar sesión
                confirmLogout(() => this.logout());
            });

            // document.getElementById('cambiarPasswordClienteBtn').addEventListener('click', () => {
            //     this.abrirModalCambiarPasswordCliente();
            // });

            document.querySelectorAll('.nav-tab').forEach(tab => {
                tab.addEventListener('click', () => {
                    this.switchTab(tab.dataset.tab);
                });
            });

            document.getElementById('createCategoryBtn').addEventListener('click', () => {
                this.showCategoryModal();
            });

            // Refresh - Comentado porque el boton ('refreshBtn') no se muestra y esta comentado en el html
            // document.getElementById('refreshBtn').addEventListener('click', () => {
            //     this.loadCategories();
            // });

            // Category form
            document.getElementById('categoryForm').addEventListener('submit', (e) => {
                e.preventDefault();
                this.createCategory();
            });

            // Modals
            this.bindModalEvents();

            // File upload
            this.bindFileUploadEvents();

            // Refresh documents button
            document.getElementById('refreshDocumentsBtn').addEventListener('click', () => {
                if (this.currentCategory) {
                    this.loadDocumentsForCategory(this.currentCategory.id);
                }
            });

            // Rename form
            document.getElementById('renameForm').addEventListener('submit', (e) => {
                e.preventDefault();
                this.saveRename();
            });

            // Rename modal
            document.getElementById('renameModal').addEventListener('click', (e) => {
                if (e.target.classList.contains('modal') || e.target.classList.contains('modal-close') || e.target.dataset.action === 'cancel') {
                    this.hideRenameModal();
                }
            });

            // Delete confirmation modal
            document.getElementById('deleteConfirmModal').addEventListener('click', (e) => {
                if (e.target.classList.contains('modal') || e.target.classList.contains('modal-close') || e.target.dataset.action === 'cancel') {
                    this.hideDeleteConfirmModal();
                }
            });

            // Confirm delete button
            document.getElementById('confirmDeleteBtn').addEventListener('click', () => {
                if (this.currentDeleteId) {
                    this.deleteDocument(this.currentDeleteId);
                }
            });
        }

        bindModalEvents() {
            // Category modal
            document.getElementById('categoryModal').addEventListener('click', (e) => {
                if (e.target.classList.contains('modal') || e.target.classList.contains('modal-close') || e.target.dataset.action === 'cancel') {
                    this.hideCategoryModal();
                }
            });

            // Document modal
            document.getElementById('documentModal').addEventListener('click', (e) => {
                if (e.target.classList.contains('modal') || e.target.classList.contains('modal-close')) {
                    this.hideDocumentModal();
                }
            });

            // Create folder modal
            document.getElementById('createFolderModal').addEventListener('click', (e) => {
                if (e.target.classList.contains('modal') || e.target.classList.contains('modal-close') || e.target.dataset.action === 'cancel') {
                    this.hideCreateFolderModal();
                }
            });
        }

        bindFileUploadEvents() {
            const uploadArea = document.getElementById('uploadArea');
            const fileInput = document.getElementById('fileInput');

            // Enhanced drag and drop with visual feedback
            uploadArea.addEventListener('dragover', (e) => {
                e.preventDefault();
                uploadArea.classList.add('drag-over');
            });

            uploadArea.addEventListener('dragleave', (e) => {
                e.preventDefault();
                if (!uploadArea.contains(e.relatedTarget)) {
                    uploadArea.classList.remove('drag-over');
                }
            });

            uploadArea.addEventListener('drop', async (e) => {
                e.preventDefault();
                uploadArea.classList.remove('drag-over');

                // Manejar tanto archivos como carpetas arrastradas
                const items = e.dataTransfer.items;
                if (items) {
                    const files = await this.getAllDroppedFiles(items);
                    this.handleFileSelection(files);
                } else {
                    const files = e.dataTransfer.files;
                    this.handleFileSelection(files);
                }
            });

            // Click en el área para abrir selector de archivos
            uploadArea.addEventListener('click', (e) => {
                fileInput.click();
            });

            // Evento de change para el input de archivos
            fileInput.addEventListener('change', (e) => {
                if (e.target.files.length > 0) {
                    this.handleFileSelection(e.target.files);
                    e.target.value = '';
                }
            });
        }

        updateUserInfo() {
            document.getElementById('userInfo').textContent = this.userInfo.razon_social || this.userInfo.username;
        }

        switchTab(tabName) {
            switchTab(tabName);

            if (tabName === 'documents') {
                this.loadCategories();
            } else if (tabName === 'profile') {
                this.loadProfile();
            }

            //Quien escribio esta wea??

            // else if (tabName === 'consultas') {
            //     if (window.clienteConsultasManager) {
            //         window.clienteConsultasManager.cargarConsultas();
            //     }
            // }
        }

        async logout() {
            try {
                await makeRequest(`${this.baseURL}/auth/logout`, { method: 'POST' });
            } catch (error) {
                console.error('Logout error:', error);
            }

            localStorage.removeItem('token');
            localStorage.removeItem('userInfo');
            showNotification('Sesión cerrada correctamente');

            setTimeout(() => {
                window.location.href = '/client/login/';
            }, 1000);
        }

        async loadCategories() {
            // Mostrar skeleton loading mientras se cargan las categorías
            const container = document.getElementById('categoriesGrid');
            if (container && typeof generateFolderSkeleton === 'function') {
                container.innerHTML = generateFolderSkeleton(4);
            }

            try {
                const clienteId = this.userInfo.cliente_id;
                if (!clienteId) {
                    throw new Error('No se pudo obtener el ID del cliente');
                }

                // Usar caché para categorías (5 minutos)
                const cacheKey = `categories_${clienteId}`;
                let response;
                
                if (typeof DataCache !== 'undefined' && DataCache.has(cacheKey)) {
                    response = DataCache.get(cacheKey);
                } else {
                    response = await makeRequest(`${this.baseURL}/clientes/${clienteId}/categorias`);
                    if (typeof DataCache !== 'undefined') {
                        DataCache.set(cacheKey, response, 5 * 60 * 1000); // 5 minutos
                    }
                }
                
                const categories = response.data || response;
                this.categories = categories;
                this.renderCategories(categories);

            } catch (error) {
                showNotification(error.message, 'error');
                this.renderCategories([]);
            }
        }

        renderCategories(categories) {
            const container = document.getElementById('categoriesGrid');

            if (categories.length === 0) {
                container.innerHTML = `
                    <div style="grid-column: 1 / -1; text-align: center; padding: 3rem;">
                        <i class="fas fa-folder-plus" style="font-size: 4rem; color: var(--text-muted); margin-bottom: 1rem;"></i>
                        <h3 style="color: var(--text-secondary);">No hay categorías disponibles</h3>
                        <p style="color: var(--text-muted);">Crea tu primera categoría para organizar tus documentos.</p>
                    </div>
                `;
                return;
            }

            container.innerHTML = categories.map(category => this.createCategoryCard(category)).join('');

            // Add event listeners to category cards
            this.bindCategoryCardEvents();
        }

        bindCategoryCardEvents() {
            const categoryCards = document.querySelectorAll('.category-card');
            categoryCards.forEach(card => {
                card.addEventListener('click', (e) => {
                    e.preventDefault();
                    const categoryData = JSON.parse(card.getAttribute('data-category'));
                    this.showDocumentModal(categoryData);
                });
            });
        }

        createCategoryCard(category) {
            return `
                <div class="category-card" data-category-id="${category.id}" data-category='${JSON.stringify(category).replace(/'/g, '&#39;')}' style="cursor: pointer; transition: all 0.3s ease;">
                    <div class="category-icon">
                        <i class="fas fa-folder-open"></i>
                    </div>
                    <h3>${escapeHtml(category.nombre)}</h3>
                    <p>${escapeHtml(category.descripcion || 'Sin descripción')}</p>
                    <div class="category-stats">
                        <div class="stat-item">
                            <i class="fas fa-file"></i>
                            <span>${category.total_documentos || 0} documentos</span>
                        </div>
                    </div>
                    <div style="margin-top: 10px; padding: 8px; background: rgba(0,123,186,0.1); border-radius: 4px; text-align: center;">
                        <small style="color: #007cba; font-weight: 500;">
                            <i class="fas fa-mouse-pointer"></i> Clic para gestionar documentos
                        </small>
                    </div>
                </div>
            `;
        }

        async createCategory() {
            const nombre = document.getElementById('categoryName').value.trim();
            const descripcion = document.getElementById('categoryDescription').value.trim();
            const csrfToken = document.getElementById('categoryCsrfToken').value;

            if (!nombre) {
                showNotification('El nombre de la categoría es requerido', 'error');
                return;
            }

            showLoading();

            try {
                const clienteId = this.userInfo.cliente_id;
                if (!clienteId) {
                    throw new Error('No se pudo obtener el ID del cliente');
                }

                await makeRequest(`${this.baseURL}/clientes/${clienteId}/categorias`, {
                    method: 'POST',
                    body: JSON.stringify({
                        nombre,
                        descripcion: descripcion || null,
                        codigo: nombre.toUpperCase().replace(/\s+/g, '_'),
                        csrf_token: csrfToken
                    })
                });

                showNotification('Categoría creada exitosamente');
                this.hideCategoryModal();
                this.loadCategories();
            } catch (error) {
                showNotification(error.message, 'error');
            }
            finally {
                hideLoading();
            }
        }

        showCategoryModal() {
            showModal('categoryModal');
        }

        hideCategoryModal() {
            hideModal('categoryModal');
        }

        showDocumentModal(category) {
            this.currentCategory = category;
            this.currentCarpetaId = null; 
            this.currentCarpetaNombre = null;
            this.carpetaStack = []; 
            this.carpetaStackNombres = [];

            document.getElementById('modalCategoryName').textContent = category.nombre;
            showModal('documentModal');

            // Bind eventos de carpetas
            document.getElementById('crearCarpetaClienteBtn').onclick = () => this.showCreateFolderModal();
            document.getElementById('volverAtrasClienteBtn').onclick = () => this.volverCarpetaAnterior();
            document.getElementById('crearCarpetaClienteForm').onsubmit = (e) => this.crearCarpeta(e);

            this.loadContenidoCategoria();
        }

        hideDocumentModal() {
            hideModal('documentModal');
            this.currentCategory = null;
            this.currentCarpetaId = null;
            this.currentCarpetaNombre = null;
            this.carpetaStack = [];
            this.carpetaStackNombres = [];
            document.getElementById('documentsList').innerHTML = '';
            document.getElementById('carpetasClienteLista').innerHTML = '';
        }

        async loadDocumentsForCategory(categoryId) {
            // Mostrar skeleton loading mientras se cargan los documentos
            const container = document.getElementById('documentsList');
            if (container && typeof generateDocumentSkeleton === 'function') {
                container.innerHTML = generateDocumentSkeleton(5);
            }

            try {
                // SIEMPRE enviar carpeta_id (null = raíz, number = dentro de carpeta)
                const carpetaId = this.currentCarpetaId !== null && this.currentCarpetaId !== undefined
                    ? this.currentCarpetaId
                    : 'root';

                let url = `${this.baseURL}/documentos?categoria_id=${categoryId}&carpeta_id=${carpetaId}`;

                const documents = await makeRequest(url);
                this.renderDocuments(documents);
            } catch (error) {
                showNotification(error.message, 'error');
                this.renderDocuments([]);
            }
        }

        renderDocuments(documents) {
            const container = document.getElementById('documentsList');
            const statsContainer = document.getElementById('documentsStats');

            // Update stats
            const fileCount = documents.length;
            const totalSize = documents.reduce((sum, doc) => sum + (doc.tamano || 0), 0);
            statsContainer.innerHTML = `
                <span><i class="fas fa-file"></i> ${fileCount} archivo${fileCount !== 1 ? 's' : ''}</span>
                <span><i class="fas fa-weight-hanging"></i> ${formatFileSize(totalSize)}</span>
            `;

            if (documents.length === 0) {
                container.innerHTML = `
                    <div class="empty-documents">
                        <i class="fas fa-file-plus"></i>
                        <h4>No hay documentos</h4>
                        <p>Sube tu primer archivo usando el área de arriba</p>
                    </div>
                `;
                return;
            }

            container.innerHTML = documents.map(doc => this.createDocumentItem(doc)).join('');

            // Add event listeners to document actions
            this.bindDocumentActionEvents();
        }

        bindDocumentActionEvents() {
            const container = document.getElementById('documentsList');
            container.addEventListener('click', (e) => {
                if (e.target.closest('.btn-icon')) {
                    e.preventDefault();
                    const button = e.target.closest('.btn-icon');
                    const action = button.getAttribute('data-action');
                    const documentId = button.getAttribute('data-document-id');

                    switch (action) {
                        case 'download':
                            const filePath = button.getAttribute('data-file-path');
                            this.downloadDocument(filePath);
                            break;
                        case 'rename':
                            const fileName = button.getAttribute('data-file-name');
                            this.showRenameModal(documentId, fileName);
                            break;
                        case 'delete':
                            const deleteFileName = button.getAttribute('data-file-name');
                            this.showDeleteConfirmModal(documentId, deleteFileName);
                            break;
                    }
                }
            });
        }

        createDocumentItem(document) {
            // Try multiple conditions to handle different data types
            const isSubidoPorCliente = document.subido_por_cliente === true ||
                                     document.subido_por_cliente === 1 ||
                                     document.subido_por_cliente === "1" ||
                                     document.subido_por_cliente === "true";

            const clienteIdsMatch = document.cliente_id == this.userInfo.cliente_id ||
                                  String(document.cliente_id) === String(this.userInfo.cliente_id);

            const canEdit = isSubidoPorCliente && clienteIdsMatch && this.userInfo.cliente_id;

            const fileIcon = getFileIcon(document.nombre_archivo);
            const fileSize = formatFileSize(document.tamano);

            return `
                <div class="document-item" data-document-id="${document.id}">
                    <div class="document-icon">
                        <i class="fas ${fileIcon}"></i>
                    </div>
                    <div class="document-info">
                        <div class="document-name" title="${escapeHtml(document.nombre_archivo)}">${escapeHtml(document.nombre_archivo)}</div>
                        <div class="document-meta">
                            <span><i class="fas fa-weight-hanging"></i> ${fileSize}</span>
                            <span><i class="fas fa-calendar"></i> ${formatDate(document.fecha_subida)}</span>
                            <span><i class="fas fa-user"></i> ${document.subido_por_cliente ? 'Cliente' : 'Consultora'}</span>
                        </div>
                    </div>
                    <div class="document-actions">
                        <button class="btn-icon" data-action="download" data-document-id="${document.id}" data-file-path="${document.ruta_archivo}" title="Descargar">
                            <i class="fas fa-download"></i>
                        </button>
                        ${canEdit ? `
                            <button class="btn-icon" data-action="rename" data-document-id="${document.id}" data-file-name="${escapeHtml(document.nombre_archivo)}" title="Renombrar">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn-icon danger" data-action="delete" data-document-id="${document.id}" data-file-name="${escapeHtml(document.nombre_archivo)}" title="Eliminar">
                                <i class="fas fa-trash"></i>
                            </button>
                        ` : ''}
                    </div>
                </div>
            `;
        }

        async handleFileSelection(files) {
            if (!this.currentCategory) {
                showNotification('Error: No hay categoría seleccionada', 'error');
                return;
            }

            const filesArray = Array.from(files);

            // Detectar si son archivos de una carpeta (tienen webkitRelativePath)
            const hasFolder = filesArray.some(file => file.webkitRelativePath);

            if (hasFolder) {
                // Agrupar archivos por carpeta raíz
                const folderGroups = this.groupFilesByRootFolder(filesArray);

                // Comprimir cada carpeta y subirla
                for (const [folderName, folderFiles] of Object.entries(folderGroups)) {
                    await this.compressAndUploadFolder(folderName, folderFiles);
                }
            } else {
                // Subir archivos individuales
                filesArray.forEach(file => {
                    this.uploadFile(file);
                });
            }
        }

        groupFilesByRootFolder(files) {
            const groups = {};

            files.forEach(file => {
                const path = file.webkitRelativePath || file.name;
                const parts = path.split('/');
                const rootFolder = parts.length > 1 ? parts[0] : 'archivos';

                if (!groups[rootFolder]) {
                    groups[rootFolder] = [];
                }
                groups[rootFolder].push(file);
            });

            return groups;
        }

        async compressAndUploadFolder(folderName, files) {
            try {
                // Calcular tamaño total de archivos
                const totalSize = files.reduce((sum, file) => sum + file.size, 0);
                const totalSizeMB = (totalSize / (1024 * 1024)).toFixed(2);
                const fileCount = files.length;

                showNotification(`Comprimiendo carpeta: ${folderName}...`, 'info');

                const zip = new JSZip();

                // Agregar cada archivo al ZIP manteniendo la estructura de carpetas
                for (const file of files) {
                    const relativePath = file.webkitRelativePath || file.name;
                    // Remover el nombre de la carpeta raíz para evitar duplicación
                    const pathInZip = relativePath.split('/').slice(1).join('/') || file.name;

                    const fileData = await this.readFileAsArrayBuffer(file);
                    zip.file(pathInZip, fileData);
                }

                // Generar el archivo ZIP
                const zipBlob = await zip.generateAsync({
                    type: 'blob',
                    compression: 'DEFLATE',
                    compressionOptions: { level: 6 }
                });

                // Crear un archivo File del blob para subirlo
                const zipFile = new File([zipBlob], `${folderName}.zip`, { type: 'application/zip' });

                showNotification(`Subiendo: ${folderName}.zip...`, 'info');
                await this.uploadFile(zipFile);

            } catch (error) {
                showNotification(`Error al comprimir carpeta ${folderName}: ${error.message}`, 'error');
            }
        }

        readFileAsArrayBuffer(file) {
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onload = (e) => resolve(e.target.result);
                reader.onerror = (e) => reject(new Error('Error al leer archivo'));
                reader.readAsArrayBuffer(file);
            });
        }

        // Función para obtener todos los archivos de items arrastrados (incluyendo carpetas)
        async getAllDroppedFiles(items) {
            const files = [];

            for (let i = 0; i < items.length; i++) {
                const item = items[i].webkitGetAsEntry();
                if (item) {
                    await this.traverseFileTree(item, '', files);
                }
            }

            return files;
        }

        // Recorre el árbol de archivos/carpetas
        async traverseFileTree(item, path, files) {
            if (item.isFile) {
                return new Promise((resolve) => {
                    item.file((file) => {
                        // Agregar la propiedad webkitRelativePath para mantener la estructura
                        Object.defineProperty(file, 'webkitRelativePath', {
                            value: path + file.name,
                            writable: false
                        });
                        files.push(file);
                        resolve();
                    });
                });
            } else if (item.isDirectory) {
                const dirReader = item.createReader();
                const entries = await this.readAllDirectoryEntries(dirReader);

                for (const entry of entries) {
                    await this.traverseFileTree(entry, path + item.name + '/', files);
                }
            }
        }

        // Lee todas las entradas de un directorio (maneja paginación de la API)
        async readAllDirectoryEntries(dirReader) {
            const entries = [];
            let readEntries = await this.readEntriesPromise(dirReader);

            while (readEntries.length > 0) {
                entries.push(...readEntries);
                readEntries = await this.readEntriesPromise(dirReader);
            }

            return entries;
        }

        // Promisifica la lectura de entradas de directorio
        readEntriesPromise(dirReader) {
            return new Promise((resolve, reject) => {
                dirReader.readEntries(resolve, reject);
            });
        }

        async uploadFile(file) {
            try {
                validateFile(file);

                const formData = new FormData();
                formData.append('archivo', file);
                formData.append('categoria_id', this.currentCategory.id);
                if (this.currentCarpetaId) {
                    formData.append('carpeta_id', this.currentCarpetaId);
                }

                this.showUploadProgress(file.name);

                const xhr = new XMLHttpRequest();

                // Upload progress
                xhr.upload.addEventListener('progress', (e) => {
                    if (e.lengthComputable) {
                        const percentComplete = (e.loaded / e.total) * 100;
                        this.updateUploadProgress(percentComplete);
                    }
                });

                // Upload complete
                xhr.addEventListener('load', () => {
                    if (xhr.status === 200) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            showNotification('Archivo subido exitosamente');

                            // Mostrar modal con atributos del archivo si está disponible
                            if (response.documento) {
                                this.showFileAttributesModal(response.documento);
                            }

                            this.loadDocumentsForCategory(this.currentCategory.id);
                        } catch (error) {
                            showNotification('Error procesando respuesta del servidor', 'error');
                        }
                    } else {
                        try {
                            const error = JSON.parse(xhr.responseText);
                            showNotification(error.error || 'Error al subir archivo', 'error');
                        } catch (e) {
                            showNotification('Error al subir archivo', 'error');
                        }
                    }
                    this.hideUploadProgress();
                });

                // Upload error
                xhr.addEventListener('error', () => {
                    showNotification('Error de conexión al subir archivo', 'error');
                    this.hideUploadProgress();
                });

                // Send request
                xhr.open('POST', `${this.baseURL}/documentos/upload`);
                xhr.setRequestHeader('Authorization', `Bearer ${localStorage.getItem('token')}`);
                xhr.send(formData);

            } catch (error) {
                showNotification(error.message, 'error');
                this.hideUploadProgress();
            }
        }

        showUploadProgress(fileName) {
            const progressContainer = document.getElementById('uploadProgress');
            const progressText = progressContainer.querySelector('.progress-text');
            progressText.textContent = `Subiendo: ${fileName}`;
            progressContainer.style.display = 'block';
            this.updateUploadProgress(0);
        }

        updateUploadProgress(percent) {
            const progressFill = document.querySelector('.progress-fill');
            progressFill.style.width = `${percent}%`;

            if (percent === 100) {
                const progressText = document.querySelector('.progress-text');
                progressText.textContent = 'Procesando archivo...';
            }
        }

        hideUploadProgress() {
            const progressContainer = document.getElementById('uploadProgress');
            progressContainer.style.display = 'none';
        }

        showFileAttributesModal(documento) {
            // Formatear el tamaño del archivo
            const formatFileSize = (bytes) => {
                if (bytes === 0) return '0 Bytes';
                const k = 1024;
                const sizes = ['Bytes', 'KB', 'MB', 'GB'];
                const i = Math.floor(Math.log(bytes) / Math.log(k));
                return Math.round((bytes / Math.pow(k, i)) * 100) / 100 + ' ' + sizes[i];
            };

            // Formatear la fecha
            const formatDate = (dateString) => {
                const date = new Date(dateString);
                return date.toLocaleString('es-ES', {
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                });
            };

            // Obtener nombre del rol en español
            const getRoleName = (rol) => {
                return rol === 'cliente' ? 'Cliente' : rol === 'admin' ? 'Administrador' : rol;
            };

            // Llenar los datos en el modal
            document.getElementById('attrNombreArchivo').textContent = documento.nombre_archivo || '-';
            document.getElementById('attrTamano').textContent = formatFileSize(documento.tamano || 0);
            document.getElementById('attrTipoMime').textContent = documento.tipo_mime || '-';
            document.getElementById('attrSubidoPor').textContent = documento.subido_por || '-';
            document.getElementById('attrFechaSubida').textContent = formatDate(documento.fecha_subida);
            document.getElementById('attrRolSubidor').textContent = getRoleName(documento.rol_subidor || '-');

            // Mostrar el modal
            showModal('fileAttributesModal');

            // Agregar evento al botón de cerrar si no existe
            const closeBtn = document.getElementById('closeFileAttributesBtn');
            if (closeBtn && !closeBtn.hasAttribute('data-listener')) {
                closeBtn.setAttribute('data-listener', 'true');
                closeBtn.addEventListener('click', () => {
                    hideModal('fileAttributesModal');
                });
            }
        }

        async deleteDocument(documentId) {
            // Prevent multiple clicks
            if (this.isDeleting) {
                return;
            }

            this.isDeleting = true;
            showLoading();

            try {
                await makeRequest(`${this.baseURL}/documentos/delete/${documentId}`, {
                    method: 'DELETE'
                });

                showNotification('Documento eliminado exitosamente');
                this.hideDeleteConfirmModal();
                this.loadDocumentsForCategory(this.currentCategory.id);
            } catch (error) {
                showNotification(error.message, 'error');
            } finally {
                hideLoading();
                this.isDeleting = false;
            }
        }

        async downloadDocument(filePath) {
            // Prevenir múltiples descargas simultáneas
            if (this.isDownloading) {
                return;
            }

            this.isDownloading = true;

            try {
                showLoading();

                // Primero verificar que la descarga está autorizada
                const verifyResponse = await makeRequest(`${this.baseURL}/documentos/verify-download?file=${encodeURIComponent(filePath)}`);

                if (verifyResponse.success) {
                    // Si está autorizada, proceder con la descarga
                    const token = localStorage.getItem('token');
                    const link = document.createElement('a');
                    link.href = `${this.baseURL}/documentos/download?file=${encodeURIComponent(filePath)}&token=${encodeURIComponent(token)}`;
                    link.download = verifyResponse.filename || '';
                    link.target = '_blank'; // Abre en nueva pestaña para evitar interferencias
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);

                    showNotification('Descarga iniciada', 'success');
                } else {
                    showNotification('No tienes permisos para descargar este archivo', 'error');
                }
            } catch (error) {
                showNotification('Error al iniciar descarga: ' + error.message, 'error');
            } finally {
                hideLoading();
                // Permitir nuevas descargas después de un breve delay
                setTimeout(() => {
                    this.isDownloading = false;
                }, 1000);
            }
        }

        showRenameModal(documentId, currentFileName) {
            this.currentRenameId = documentId;

            // Extract filename without extension
            const lastDot = currentFileName.lastIndexOf('.');
            const nameWithoutExt = lastDot > 0 ? currentFileName.substring(0, lastDot) : currentFileName;

            document.getElementById('currentFileName').textContent = currentFileName;
            document.getElementById('newFileName').value = nameWithoutExt;

            showModal('renameModal');

            // Focus on input after modal is shown
            setTimeout(() => {
                document.getElementById('newFileName').focus();
                document.getElementById('newFileName').select();
            }, 100);
        }

        hideRenameModal() {
            hideModal('renameModal');
            this.currentRenameId = null;
            document.getElementById('renameForm').reset();
        }

        async saveRename() {
            const newName = document.getElementById('newFileName').value.trim();

            if (!newName) {
                showNotification('El nombre del archivo no puede estar vacío', 'error');
                return;
            } else if (!this.currentRenameId){
                showNotification('Error: No hay archivo seleccionado para renombrar', 'error')
                return;
            }

            showLoading();

            try {
                await makeRequest(`${this.baseURL}/documentos/${this.currentRenameId}/rename`, {
                    method: 'PUT',
                    body: JSON.stringify({
                        nuevo_nombre: newName
                    })
                });

                showNotification('Archivo renombrado exitosamente');
                this.hideRenameModal();
                this.loadDocumentsForCategory(this.currentCategory.id);
            } catch (error) {
                showNotification(error.message, 'error');
            } finally {
                hideLoading();
            }
        }

        loadProfile() {
            if (!this.userInfo || !this.userInfo.id) return;

            document.getElementById('profileRazonSocial').textContent = this.userInfo.razon_social || '-';
            document.getElementById('profileRut').textContent = this.userInfo.rut_empresa || '-';
            document.getElementById('profileEmail').textContent = this.userInfo.email || '-';
            document.getElementById('profileUsername').textContent = this.userInfo.username || '-';
        }

        showDeleteConfirmModal(documentId, fileName) {
            this.currentDeleteId = documentId;
            document.getElementById('deleteFileName').textContent = fileName;
            showModal('deleteConfirmModal');
        }

        hideDeleteConfirmModal() {
            hideModal('deleteConfirmModal');
            this.currentDeleteId = null;
        }

        // ========== FUNCIONES DE CARPETAS ==========

        async loadContenidoCategoria() {
            await this.loadCarpetas();
            await this.loadDocumentsForCategory(this.currentCategory.id);
            this.actualizarBreadcrumb();
        }

        async loadCarpetas() {
            try {
                const params = new URLSearchParams({
                    categoria_id: this.currentCategory.id,
                    parent_id: this.currentCarpetaId || 'null'
                });

                const response = await makeRequest(`${this.baseURL}/carpetas?${params}`);

                const container = document.getElementById('carpetasClienteLista');

                if (response.success && response.data && response.data.length > 0) {
                    container.innerHTML = response.data.map(carpeta => {
                        const nombreEscaped = (carpeta.nombre || '').replace(/'/g, "\\'");

                        return `
                            <h4><i class="fas fa-file-alt"></i> Subcarpetas</h4>

                            <div class="carpeta-item" style="padding: 1rem; margin-bottom: 0.5rem; background: #f8f9fa; border-radius: 6px; border-left: 4px solid #4CAF50; cursor: pointer; transition: all 0.2s;" onmouseenter="this.style.background='#e9ecef'" onmouseleave="this.style.background='#f8f9fa'" onclick="clientDashboard.abrirCarpeta(${carpeta.id}, '${nombreEscaped}')">
                                <div style="display: flex; align-items: center; gap: 1rem;">
                                    <i class="fas fa-folder" style="font-size: 2rem; color: #FFC107;"></i>
                                    <div style="flex: 1;">
                                        <h6 style="margin: 0; font-weight: 600;">${carpeta.nombre}</h6>
                                        <small style="color: #666;">${carpeta.descripcion || 'Sin descripción'}</small>
                                        <br>
                                        <small style="color: #999;">
                                            <i class="fas fa-folder"></i> ${carpeta.num_subcarpetas} subcarpetas |
                                            <i class="fas fa-file"></i> ${carpeta.num_documentos} archivos
                                        </small>
                                    </div>
                                    <button class="btn btn-danger btn-sm" onclick="event.stopPropagation(); clientDashboard.confirmarEliminarCarpeta(${carpeta.id}, '${nombreEscaped}');" title="Eliminar carpeta">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        `;
                    }).join('');
                } else {
                    container.innerHTML = '';
                }
            } catch (error) {
                console.error('Error loading carpetas:', error);
                showNotification('Error al cargar carpetas', 'error');
            }
        }

        abrirCarpeta(carpetaId, carpetaNombre) {
            // Guardar carpeta actual en el stack antes de navegar
            if (this.currentCarpetaId !== null) {
                this.carpetaStack.push(this.currentCarpetaId);
                this.carpetaStackNombres.push(this.currentCarpetaNombre);
            }

            this.currentCarpetaId = carpetaId;
            this.currentCarpetaNombre = carpetaNombre;
            this.loadContenidoCategoria();

            // Mostrar botón volver
            document.getElementById('volverAtrasClienteBtn').style.display = 'inline-block';
        }

        volverCarpetaAnterior() {
            if (this.carpetaStack.length > 0) {
                this.currentCarpetaId = this.carpetaStack.pop();
                this.currentCarpetaNombre = this.carpetaStackNombres.pop();
            } else {
                this.currentCarpetaId = null;
                this.currentCarpetaNombre = null;
            }

            this.loadContenidoCategoria();

            // Ocultar botón volver si estamos en la raíz
            if (this.currentCarpetaId === null && this.carpetaStack.length === 0) {
                document.getElementById('volverAtrasClienteBtn').style.display = 'none';
            }
        }

        actualizarBreadcrumb() {
            const breadcrumbNav = document.getElementById('clientBreadcrumbNav');
            const breadcrumbContent = document.getElementById('clientBreadcrumbContent');

            if (this.currentCarpetaId === null) {
                breadcrumbNav.style.display = 'none';
            } else {
                breadcrumbNav.style.display = 'block';

                // Construir la ruta completa con todos los nombres
                let rutaCompleta = `<i class="fas fa-folder-open"></i> ${this.currentCategory.nombre}`;

                // Agregar todas las carpetas del stack
                if (this.carpetaStackNombres.length > 0) {
                    rutaCompleta += ' / ' + this.carpetaStackNombres.join(' / ');
                }

                // Agregar la carpeta actual
                if (this.currentCarpetaNombre) {
                    rutaCompleta += ` / <strong>${this.currentCarpetaNombre}</strong>`;
                }

                breadcrumbContent.innerHTML = rutaCompleta;
            }
        }

        showCreateFolderModal() {
            showModal('createFolderModal');
            // Limpiar el formulario
            document.getElementById('crearCarpetaClienteForm').reset();
            // Focus en el campo de nombre
            setTimeout(() => {
                document.getElementById('nombreCarpetaCliente').focus();
            }, 100);
        }

        hideCreateFolderModal() {
            hideModal('createFolderModal');
            document.getElementById('crearCarpetaClienteForm').reset();
        }

        async crearCarpeta(event) {
            event.preventDefault();

            const nombre = document.getElementById('nombreCarpetaCliente').value.trim();
            const descripcion = document.getElementById('descripcionCarpetaCliente').value.trim();

            if (!nombre) {
                showNotification('El nombre de la carpeta es requerido', 'warning');
                return;
            }

            try {
                showLoading();

                const carpetaData = {
                    nombre: nombre,
                    descripcion: descripcion,
                    categoria_id: this.currentCategory.id,
                    parent_id: this.currentCarpetaId
                };

                const response = await makeRequest(
                    `${this.baseURL}/carpetas`,
                    {
                        method: 'POST',
                        body: JSON.stringify(carpetaData)
                    }
                );

                if (response.success) {
                    showNotification('Carpeta creada exitosamente', 'success');
                    this.hideCreateFolderModal();
                    await this.loadContenidoCategoria();
                } else {
                    showNotification(response.error || 'Solo se permiten 3 niveles de carpetas', 'error');
                }

            } catch (error) {
                console.log("Error de usuario")
                showNotification('Solo se permiten 3 capas de carpetas', 'error');
            } finally {
                hideLoading();
            }
        }

        async confirmarEliminarCarpeta(carpetaId, carpetaNombre) {
            const confirmed = await customConfirm(
                `¿Estás seguro de que deseas eliminar la carpeta "${carpetaNombre}"?\n\nLa carpeta debe estar vacía para poder eliminarla.`,
                'Eliminar Carpeta',
                {
                    type: 'danger',
                    confirmText: 'Sí, eliminar',
                    cancelText: 'Cancelar'
                }
            );

            if (confirmed) {
                this.eliminarCarpeta(carpetaId);
            }
        }

        async eliminarCarpeta(carpetaId) {
            try {
                showLoading();

                const response = await makeRequest(
                    `${this.baseURL}/carpetas/${carpetaId}`,
                    { method: 'DELETE' }
                );

                if (response.success) {
                    showNotification('Carpeta eliminada exitosamente', 'success');
                    this.loadContenidoCategoria();
                } else {
                    showNotification(response.error || 'Error al eliminar carpeta', 'error');
                }

            } catch (error) {
                showNotification('Error al eliminar carpeta', 'error');
            } finally {
                hideLoading();
            }
        }
    }

    // Sincronizar token de sesión PHP con localStorage si existe
    <?php if ($jwtToken && $userData): ?>
    // Si hay sesión PHP activa, sincronizar con localStorage
    localStorage.setItem('token', '<?= $jwtToken ?>');
    localStorage.setItem('userInfo', '<?= addslashes(json_encode($userData)) ?>');
    localStorage.setItem('app_version', '1.1.0');
    <?php endif; ?>

    // Initialize client dashboard directamente (como lo hace el admin)
    const clientDashboard = new ClientDashboard();

    // Make clientDashboard globally available
    window.clientDashboard = clientDashboard;

    // Initialize consultas manager
    // window.clienteConsultasManager = new ClienteConsultasManager('/api');
    // window.clienteConsultasManager.cargarNotificaciones();

    // Welcome message auto-hide functionality
    function hideWelcomeMessage() {
        const welcomeMsg = document.getElementById('welcomeMessage');
        if (welcomeMsg) {
            welcomeMsg.classList.add('fade-out');
            setTimeout(() => {
                welcomeMsg.style.display = 'none';
            }, 500);
        }
    }

    // Auto-hide welcome message after 5 seconds
    document.addEventListener('DOMContentLoaded', function() {
        const welcomeMsg = document.getElementById('welcomeMessage');
        if (welcomeMsg) {
            // Auto-hide after 5 seconds
            setTimeout(() => {
                hideWelcomeMessage();
            }, 5000);
        }
    });
    </script>

        <!-- Main Footer -->
        <footer class="main-footer">
            <div class="footer-container">
                <div class="footer-copy">
                    &copy; <?= date('Y') ?> ARA & BUSTAMANTE CONSULTORES. Todos los derechos reservados.
                </div>
                <div class="footer-dev">
                    Creado por: 
                    <a href="https://www.linkedin.com/in/matias-cofre-dev/" target="_blank">
                        Matías Cofré <i class="fab fa-linkedin"></i>
                    </a>
                </div>
            </div>
        </footer>

    </div> <!-- Cerrar dashboard-container o client-dashboard según corresponda -->
</body>
</html>