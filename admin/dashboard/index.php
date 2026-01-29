<?php

require_once __DIR__ . '/../../backend/config/Auth.php';
require_once __DIR__ . '/../../backend/models/User.php';

$auth = new Auth();

if (!$auth->isLoggedIn() || !$auth->checkSessionTimeout() || $auth->getCurrentUserRole() !== 'admin') {
    header('Location: /');
    exit;
}

$jwtToken = null;
$userData = null;
if (isset($_SESSION['user_id']) && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    try {
        $userModel = new User();
        $user = $userModel->findById($_SESSION['user_id']);

        if ($user && $user['role'] === 'admin') {
            $jwtToken = $auth->generateToken($user);

            $userData = $user;
            unset($userData['password']);
        }
    } catch (Exception $e) {
        error_log("Error generando token para admin: " . $e->getMessage());
    }
}

$title = 'Dashboard Admin - ARA & Bustamante';
$favicon = '🛡️';
$bodyClass = 'admin-body';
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
    <!-- Estilos específicos del admin dashboard centralizados en styles.css -->
</head>

<body class="<?= $bodyClass ?>">
    <div class="admin-dashboard">
        <nav class="navbar">
            <div class="nav-brand">
                <div class="brand-logo">
                    <i class="fas fa-user-shield"></i>
                    <span>ARA & BUSTAMANTE - ADMIN</span>
                </div>
            </div>
            <div class="nav-user">
                <button id="notificacionesBtn" class="btn-notification">
                    <i class="fas fa-bell"></i>
                    <!-- Badge unificado para todas las notificaciones -->
                    <span id="notificationBadge" class="notification-badge" style="display: none;"></span>
                </button>
                <div class="user-info">
                    <span>Panel Administrativo</span>
                    <h3> Usuario: <?=htmlspecialchars($userData['username'] ?? 'administrador') ?></h3>
                </div>
                <button id="cambiarPasswordVoluntarioBtn" class="btn btn-outline" style="margin-right: 1rem;">
                    <i class="fas fa-key"></i>
                    Cambiar Contraseña
                </button>
                <button id="logoutBtn" class="btn btn-outline">
                    <i class="fas fa-sign-out-alt"></i>
                    Salir
                </button>
            </div>
        </nav>

        <div class="dashboard-container">
            <div class="dashboard-header">
                <h2><i class="fas fa-tachometer-alt"></i> Panel de Administración</h2>
                <p>Gestión y administración del sistema</p>
            </div>

            <!-- Estadísticas Siempre Visibles -->
            <div class="stats-section" style="margin-bottom: 2rem;">
                <h3 style="margin-bottom: 1rem; color: #333; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fas fa-chart-line"></i> Estadísticas del Sistema
                    <button id="runStatsBotBtn" class="btn btn-primary btn-sm" style="margin-left: auto;" title="Generar reporte automático">
                        <i class="fas fa-robot"></i> Hacer Reporte
                    </button>
                    <button id="refreshStatsBtn" class="btn btn-outline btn-sm">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                </h3>
                <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem;">
                    <div class="stat-card" style="background: linear-gradient(135deg, #bdbfe4ff 0%, #6a81ffff 100%); color: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                        <div style="display: flex; align-items: center; gap: 1rem;">
                            <div class="stat-icon" style="font-size: 3rem; opacity: 0.9;"><i class="fas fa-users"></i></div>
                            <div class="stat-content">
                                <h3 id="totalUsuarios" style="margin: 0; font-size: 2rem; font-weight: 700;">-</h3>
                                <p style="margin: 0; opacity: 0.9;">Total Usuarios</p>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #bdbfe4ff 0%, #6a81ffff 100%); color: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 4px 6px rgba(255, 255, 255, 0.1);">
                        <div style="display: flex; align-items: center; gap: 1rem;">
                            <div class="stat-icon" style="font-size: 3rem; opacity: 0.9;"><i class="fas fa-building"></i></div>
                            <div class="stat-content">
                                <h3 id="totalClientes" style="margin: 0; font-size: 2rem; font-weight: 700;">-</h3>
                                <p style="margin: 0; opacity: 0.9;">Total Clientes</p>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #bdbfe4ff 0%, #6a81ffff 100%); color: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                        <div style="display: flex; align-items: center; gap: 1rem;">
                            <div class="stat-icon" style="font-size: 3rem; opacity: 0.9;"><i class="fas fa-file-alt"></i></div>
                            <div class="stat-content">
                                <h3 id="totalDocumentos" style="margin: 0; font-size: 2rem; font-weight: 700;">-</h3>
                                <p style="margin: 0; opacity: 0.9;">Documentos</p>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #bdbfe4ff 0%, #6a81ffff 100%); color: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                        <div style="display: flex; align-items: center; gap: 1rem;">
                            <div class="stat-icon" style="font-size: 3rem; opacity: 0.9;"><i class="fas fa-tags"></i></div>
                            <div class="stat-content">
                                <h3 id="totalCategorias" style="margin: 0; font-size: 2rem; font-weight: 700;">-</h3>
                                <p style="margin: 0; opacity: 0.9;">Categorías</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="admin-grid">
                <div class="admin-card">
                    <div class="card-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3>Gestión de Clientes</h3>
                    <p>Administrar clientes y empresas registradas</p>
                    <button id="clientesBtn" class="btn btn-primary">Gestionar</button>
                </div>

                <div class="admin-card">
                    <div class="card-icon">
                        <i class="fas fa-folder"></i>
                    </div>
                    <h3>Gestión de Documentos</h3>
                    <p>Administrar categorías y documentos</p>
                    <button id="documentosBtn" class="btn btn-primary">Gestionar</button>
                </div>

                <div class="admin-card">
                    <div class="card-icon">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <h3>Administradores</h3>
                    <p>Gestionar usuarios administradores</p>
                    <button id="administradoresBtn" class="btn btn-primary">Gestionar</button>
                </div>

                <div class="admin-card">
                    <div class="card-icon">
                        <i class="fas fa-question-circle"></i>
                    </div>
                    <h3>Consultas de Clientes</h3>
                    <p>Ver y responder consultas</p>
                    <button id="consultasBtn" class="btn btn-primary">Ver Consultas</button>
                </div>
            </div>
        </div>
    </div>

    <div id="notification" class="notification">
        <div class="notification-content">
            <span id="notificationText"></span>
            <button class="notification-close" onclick="hideNotification()">×</button>
        </div>
    </div>

    <div id="chatConsultaModal" class="modal" style="display: none;">
        <div class="modal-content" style="max-width: 900px; height: 80vh; display: flex; flex-direction: column;">
            <div class="modal-header" style="flex-shrink: 0;">
                <div style="flex: 1;">
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <h3 style="margin: 0;"><i class="fas fa-comments"></i> <span id="chatConsultaTitulo"></span></h3>
                        <span id="chatConsultaEstadoBadge"></span>
                    </div>
                    <p style="margin: 0.5rem 0 0 0; font-size: 0.9rem; color: #666;"><span id="chatConsultaCliente"></span></p>
                </div>
                <button class="modal-close" onclick="adminDashboard.cerrarChatConsulta()">&times;</button>
            </div>
            <div class="modal-body" style="flex: 1; overflow-y: auto; padding: 1.5rem; background: #f5f5f5;">
                <div id="chatMensajes" style="display: flex; flex-direction: column; gap: 1rem;">
                </div>

            </div>
            <div id="chatConsultaResueltaAviso" style="display: none; padding: 1rem; background: linear-gradient(135deg, #0ba360 0%, #3cba92 100%); color: white; text-align: center; font-weight: 600; border-top: 2px solid #0ba360;">
                <i class="fas fa-check-circle"></i> Esta consulta está marcada como resuelta. No se pueden enviar más mensajes.
            </div>
            <div class="modal-footer" id="chatConsultaFormulario" style="flex-shrink: 0; display: flex; gap: 0.5rem; padding: 1rem; border-top: 2px solid #eee;">
                <textarea id="chatNuevoMensaje" placeholder="Escribe tu respuesta..." style="flex: 1; padding: 0.75rem; border: 1px solid #ddd; border-radius: 6px; resize: none; font-family: inherit;" rows="2"></textarea>
                <button onclick="adminDashboard.enviarMensajeChat()" id="chatEnviarBtn" class="btn btn-primary" style="align-self: flex-end;">
                    <i class="fas fa-paper-plane"></i> Enviar
                </button>
            </div>
        </div>
    </div>

    <div id="notificacionesModal" class="modal" style="display: none;">
        <div class="modal-content" style="max-width: 700px;">
            <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h3><i class="fas fa-bell"></i> Notificaciones</h3>

                <div style="display: flex; gap: 1rem; align-items: center;">

                    <button class="btn btn-sm" onclick="adminDashboard.marcarTodasNotificacionesLeidas()" style="background: #28a745; color: white;">
                        <i class="fas fa-check-double"></i> Marcar todas leídas 
                    </button>

                    <button class="modal-close" onclick="adminDashboard.cerrarModalNotificaciones()">
                        &times;
                    </button>
                </div>
                
            </div>
            <div class="modal-body" style="padding: 0;">
                <div id="notificacionesList" style="max-height: 500px; overflow-y: auto;">
                </div>
            </div>
        </div>
    </div>

    <div id="categoriasModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-tags"></i> Gestión de Categorías</h3>
                <span class="modal-close" onclick="adminDashboard.closeModal('categoriasModal')">&times;</span>
            </div>
            <div class="modal-body">

                <div class="modal-section">
                    <h4 id="clienteNameCategorias">Cliente: </h4>
                    <p>Gestiona las categorías de documentos disponibles para este cliente.</p>
                </div>

                <div class="modal-section">
                    <h5>Crear Nueva Categoría</h5>

                    <div class="form-group">
                        <label>Nombre *</label>
                        <input type="text" id="nombreCategoria" class="form-control" placeholder="Ej: Facturas">
                    </div>

                    <div class="form-group">
                        <label>Código</label>
                        <input type="text" id="codigoCategoria" class="form-control" placeholder="Ej: FACT-2024 (opcional)">
                    </div>

                    <div class="form-group">
                        <label>Descripción</label>
                        <textarea id="descripcionCategoria" class="form-control" rows="2" placeholder="Descripción opcional"></textarea>
                    </div>

                    <button id="agregarCategoriaBtn" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Crear Categoría
                    </button>

                </div>

                <div class="modal-section">
                    <h5>Categorías Asignadas</h5>
                    <div id="categoriasAsignadas" class="categorias-list">
                        <p class="text-muted">Cargando categorías...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <div id="documentosModal" class="modal">
        <div class="modal-content large">
            <div class="modal-header">
                <h3><i class="fas fa-folder"></i> Gestión de Documentos</h3>
                <span class="modal-close" onclick="adminDashboard.closeModal('documentosModal')">&times;</span>
            </div>
            <div class="modal-body">
                <div class="modal-section">
                    <h4 id="clienteNameDocumentos">Cliente: </h4>
                    <p>Gestiona los documentos por categoría para este cliente.</p>
                    <button id="crearCategoriaDesdeDocumentosBtn" class="btn btn-primary" onclick="adminDashboard.abrirModalCrearCategoria()" style="margin-bottom: 1rem;">
                        <i class="fas fa-plus"></i> Crear Nueva Categoría
                    </button>
                </div>

                <div class="categorias-grid" id="categoriasDocumentosGrid">
                    <p class="text-muted">Cargando categorías...</p>
                </div>
            </div>
        </div>
    </div>

    <div id="documentosCategoriaModal" class="modal">
        <div class="modal-content large">
            <div class="modal-header">
                <h3><i class="fas fa-file-alt"></i> Documentos - <span id="categoriaNombre"></span></h3>
                <span class="modal-close" onclick="adminDashboard.closeModal('documentosCategoriaModal')">&times;</span>
            </div>
            <div class="modal-body">
                <div class="modal-section">

                    <div id="breadcrumbNav" style="margin-bottom: 1rem; padding: 0.5rem; background: #f8f9fa; border-radius: 4px; display: none;">
                        <small style="color: #666;">Ubicación:</small>
                        <span id="breadcrumbContent"></span>
                    </div>

                    <div class="form-row">
                        <button id="crearCarpetaBtn" class="btn btn-success">
                            <i class="fas fa-folder-plus"></i> Nueva Carpeta
                        </button>

                        <button id="subirDocumentoBtn" class="btn btn-primary">
                            <i class="fas fa-upload"></i> Subir Documento
                        </button>

                        <button id="volverAtrasBtn" class="btn btn-secondary"
                             style="display: none;">
                            <i class="fas fa-arrow-left"></i> Volver
                        </button>

                        <button id="eliminarCategoriaClienteBtn" class="btn btn-danger">
                            <i class="fas fa-trash"></i> Eliminar Categoría
                        </button>
                    </div>
                </div>

                <div id="crearCarpetaSection" class="modal-section" style="display: none;">
                    <h5>Nueva Carpeta</h5>
                    <form id="crearCarpetaForm">

                        <div class="form-group">
                            <label>
                                Nombre de la carpeta *
                            </label>

                            <input type="text" id="nombreCarpeta" class="form-control" placeholder="Ej: Contratos 2024" required>
                        </div>

                        <div class="form-group">
                            <label>Descripción (opcional)</label>
                            <textarea id="descripcionCarpeta" class="form-control" placeholder="Descripción de la carpeta" rows="2"></textarea>
                        </div>

                        <div class="form-row">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-check"></i> Crear
                            </button>
                            
                            <button type="button" onclick="adminDashboard.cancelarCrearCarpeta()" class="btn btn-secondary">
                                Cancelar y Volver
                            </button>
                        </div>
                    </form>
                </div>

                <div id="uploadSection" class="modal-section" style="display: none;">
                    <h5>Subir Nuevo Documento o Carpeta</h5>

                    <div id="adminDropZone" style="border: 2px dashed #ccc; border-radius: 8px; padding: 2rem; text-align: center; cursor: pointer; margin-bottom: 1rem; transition: all 0.3s;">
                        <i class="fas fa-cloud-upload-alt" style="font-size: 2.5rem; color: #007cba; margin-bottom: 0.5rem;"></i>
                        <p style="margin: 0.5rem 0; color: #333; font-weight: 500;">Arrastra archivos o carpetas aquí</p>
                        <p style="margin: 0; color: #666; font-size: 0.9rem;">o haz clic para seleccionar archivos</p>
                        <small style="display: block; margin-top: 0.5rem; color: #999;">PDF, DOC, XLS, JPG, PNG (máx. 10MB) - Carpetas se comprimen en ZIP</small>
                    </div>

                    <input type="file" id="adminFileInput" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.zip" style="display: none;">
                </div>

                <div class="modal-section">
                    <h5 id="contenidoTitulo">Contenido</h5>
                    <div id="carpetasLista" class="carpetas-list" style="margin-bottom: 1rem;">
                    </div>
                    <div id="documentosLista" class="documentos-list">
                        <p class="text-muted">Cargando...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="eliminarCategoriaModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-exclamation-triangle"></i> Confirmar Eliminación</h3>
                <span class="modal-close" onclick="adminDashboard.closeModal('eliminarCategoriaModal')">&times;</span>
            </div>
            <div class="modal-body">
                <p>¿Estás seguro de que deseas eliminar la categoría <strong id="categoriaEliminarNombre"></strong> para este cliente?</p>
                <p class="text-warning"><i class="fas fa-warning"></i> Esta acción no se puede deshacer.</p>
                <div class="form-row">
                    <button id="confirmarEliminarCategoriaBtn" class="btn btn-danger">
                        <i class="fas fa-trash"></i> Sí, Eliminar
                    </button>
                    <button onclick="adminDashboard.closeModal('eliminarCategoriaModal')" class="btn btn-secondary">
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div id="eliminarDocumentoModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-exclamation-triangle"></i> Confirmar Eliminación</h3>
                <span class="modal-close" onclick="adminDashboard.closeModal('eliminarDocumentoModal')">&times;</span>
            </div>
            <div class="modal-body">
                <p>¿Estás seguro de que deseas eliminar el documento <strong id="documentoEliminarNombre"></strong>?</p>
                <p class="text-warning"><i class="fas fa-warning"></i> Esta acción no se puede deshacer y el archivo se eliminará permanentemente.</p>
                <div class="form-row">
                    <button id="confirmarEliminarDocumentoBtn" class="btn btn-danger">
                        <i class="fas fa-trash"></i> Sí, Eliminar
                    </button>
                    <button onclick="adminDashboard.closeModal('eliminarDocumentoModal')" class="btn btn-secondary">
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>


    <div id="editarCategoriaModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Editar Categoría</h3>
                <span class="modal-close" onclick="adminDashboard.closeModal('editarCategoriaModal')">&times;</span>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Nombre *</label>
                    <input type="text" id="editarCategoriaNombre" class="form-control" placeholder="Nombre de la categoría">
                </div>
                <div class="form-group">
                    <label>Código</label>
                    <input type="text" id="editarCategoriaCodigo" class="form-control" placeholder="Código">
                </div>
                <div class="form-group">
                    <label>Descripción</label>
                    <textarea id="editarCategoriaDescripcion" class="form-control" rows="2" placeholder="Descripción opcional"></textarea>
                </div>
                <div class="form-row">
                    <button onclick="adminDashboard.confirmarEditarCategoria()" class="btn btn-primary">
                        <i class="fas fa-save"></i> Guardar Cambios
                    </button>
                    <button onclick="adminDashboard.closeModal('editarCategoriaModal')" class="btn btn-secondary">
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>



    <div id="agregarClienteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-plus"></i> Agregar Nuevo Cliente</h3>
                <span class="modal-close" onclick="adminDashboard.confirmarCerrarAgregarCliente()">&times;</span>
            </div>
            <div class="modal-body">
                <form id="agregarClienteForm">
                    <div class="modal-section">
                        <h5>Información de la Empresa</h5>

                        <div class="form-group">
                            <label for="clienteRazonSocial">Razón Social *</label>
                            <input type="text" id="clienteRazonSocial" class="form-control" required
                                   placeholder="Ej: Empresa Demo S.A.">
                        </div>

                        <div class="form-group">
                            <label for="clienteRut">RUT Empresa *</label>
                            <input type="text" id="clienteRut" class="form-control" required
                                   placeholder="Ej: 76.123.456-7">
                        </div>

                        <div class="form-group">
                            <label for="clienteEmail">Email *</label>
                            <input type="email" id="clienteEmail" class="form-control" required
                                   placeholder="contacto@empresa.com">
                        </div>

                        <div class="form-group">
                            <label for="clienteTelefono">Teléfono *</label>
                            <input type="text" id="clienteTelefono" class="form-control" required
                                   placeholder="+56 9 1234 5678">
                        </div>

                        <div class="form-group">
                            <label for="clienteDireccion">Dirección *</label>
                            <textarea id="clienteDireccion" class="form-control" rows="2" required
                                      placeholder="Calle, número, ciudad"></textarea>
                        </div>

                        <div class="form-group">
                            <label for="clienteNombre">Nombre de Contacto *</label>
                            <input type="text" id="clienteNombre" class="form-control" required
                                   placeholder="Nombre del contacto principal">
                        </div>
                    </div>

                    <div class="modal-section">
                        <h5>Datos de Acceso al Sistema</h5>
                        <p class="text-muted">Todos los campos son obligatorios para crear el usuario de acceso al portal.</p>

                        <div class="form-group">
                            <label for="clienteUsername">Usuario *</label>
                            <input type="text" id="clienteUsername" class="form-control" required
                                   placeholder="Ej: empresa_demo">
                        </div>

                        <div class="form-group">
                            <label for="clientePassword">Contraseña *</label>
                            <input type="password" id="clientePassword" class="form-control" required
                                   placeholder="Mínimo 6 caracteres">
                        </div>

                        <div class="form-group">
                            <label for="clientePasswordConfirm">Confirmar Contraseña *</label>
                            <input type="password" id="clientePasswordConfirm" class="form-control" required
                                   placeholder="Repite la contraseña">
                        </div>
                    </div>

                    <div class="form-row">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> Guardar Cliente
                        </button>
                        <button type="button" onclick="adminDashboard.closeModal('agregarClienteModal')" class="btn btn-secondary">
                            Cancelar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="detalleClienteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-info-circle"></i> Detalle del Cliente</h3>
                <span class="modal-close" onclick="adminDashboard.closeModal('detalleClienteModal')">&times;</span>
            </div>
            <div class="modal-body">
                <div class="modal-section">
                    <h5>Información de la Empresa</h5>
                    <div class="info-grid">
                        <div class="info-item">
                            <strong>ID:</strong>
                            <span id="detalleId">-</span>
                        </div>
                        <div class="info-item">
                            <strong>Razón Social:</strong>
                            <span id="detalleRazonSocial">-</span>
                        </div>
                        <div class="info-item">
                            <strong>RUT:</strong>
                            <span id="detalleRut">-</span>
                        </div>
                        <div class="info-item">
                            <strong>Email:</strong>
                            <span id="detalleEmail">-</span>
                        </div>
                        <div class="info-item">
                            <strong>Teléfono:</strong>
                            <span id="detalleTelefono">-</span>
                        </div>
                        <div class="info-item">
                            <strong>Dirección:</strong>
                            <span id="detalleDireccion">-</span>
                        </div>
                        <div class="info-item">
                            <strong>Nombre Contacto:</strong>
                            <span id="detalleNombre">-</span>
                        </div>
                        <div class="info-item">
                            <strong>Usuario Asociado:</strong>
                            <span id="detalleUsername">-</span>
                        </div>
                        <div class="info-item">
                            <strong>Fecha Creación:</strong>
                            <span id="detalleFecha">-</span>
                        </div>
                    </div>
                </div>
                <div class="form-row">
                    <button onclick="adminDashboard.closeModal('detalleClienteModal')" class="btn btn-secondary">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div id="editarClienteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Editar Cliente</h3>
                <span class="modal-close" onclick="adminDashboard.closeModal('editarClienteModal')">&times;</span>
            </div>
            <div class="modal-body">
                <form id="editarClienteForm">
                    <input type="hidden" id="editClienteId">

                    <div class="modal-section">
                        <h5>Información de la Empresa</h5>

                        <div class="form-group">
                            <label for="editClienteRazonSocial">Razón Social *</label>
                            <input type="text" id="editClienteRazonSocial" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label for="editClienteRut">RUT Empresa *</label>
                            <input type="text" id="editClienteRut" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label for="editClienteEmail">Email *</label>
                            <input type="email" id="editClienteEmail" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label for="editClienteTelefono">Teléfono</label>
                            <input type="text" id="editClienteTelefono" class="form-control">
                        </div>

                        <div class="form-group">
                            <label for="editClienteDireccion">Dirección</label>
                            <textarea id="editClienteDireccion" class="form-control" rows="2"></textarea>
                        </div>

                        <div class="form-group">
                            <label for="editClienteNombre">Nombre de Contacto</label>
                            <input type="text" id="editClienteNombre" class="form-control">
                        </div>
                    </div>

                    <div class="form-row">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> Guardar Cambios
                        </button>
                        <button type="button" onclick="adminDashboard.closeModal('editarClienteModal')" class="btn btn-secondary">
                            Cancelar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="eliminarClienteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-exclamation-triangle"></i> Confirmar Eliminación</h3>
                <span class="modal-close" onclick="adminDashboard.closeModal('eliminarClienteModal')">&times;</span>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>¡Advertencia!</strong> Esta acción no se puede deshacer.
                </div>

                <p>¿Estás seguro de que deseas eliminar el cliente <strong id="eliminarClienteNombre"></strong>?</p>

                <p class="text-muted">Se eliminarán también:</p>
                <ul class="text-muted">
                    <li>Todos los documentos asociados</li>
                    <li>Las categorías asignadas</li>
                    <li>El historial del cliente</li>
                </ul>

                <div class="form-group">
                    <label for="eliminarClientePassword">Para confirmar, ingresa tu contraseña de administrador:</label>
                    <input type="password" id="eliminarClientePassword" class="form-control"
                           placeholder="Contraseña de administrador" required>
                </div>

                <div class="form-row">
                    <button id="confirmarEliminarClienteBtn" class="btn btn-danger">
                        <i class="fas fa-trash"></i> Sí, Eliminar Cliente
                    </button>
                    <button onclick="adminDashboard.closeModal('eliminarClienteModal')" class="btn btn-secondary">
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div id="crearAdminModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-shield"></i> Crear Nuevo Administrador</h3>
                <span class="modal-close" onclick="adminDashboard.closeModal('crearAdminModal')">&times;</span>
            </div>
            <div class="modal-body">
                <form id="crearAdminForm">
                    <div class="modal-section">
                        <h5>Información del Administrador</h5>

                        <div class="form-group">
                            <label for="adminUsername">Nombre de Usuario *</label>
                            <input type="text" id="adminUsername" class="form-control" required
                                   placeholder="Ej: admin2" pattern="[a-zA-Z0-9_]{3,20}">
                            <small class="text-muted">Solo letras, números y guiones bajos (3-20 caracteres)</small>
                        </div>

                        <div class="form-group">
                            <label for="adminEmail">Email *</label>
                            <input type="email" id="adminEmail" class="form-control" required
                                   placeholder="admin@araybustamante.com">
                        </div>

                        <div class="form-group">
                            <label for="adminPassword">Contraseña *</label>
                            <input type="password" id="adminPassword" class="form-control" required
                                   placeholder="Mínimo 6 caracteres" minlength="6">
                        </div>

                        <div class="form-group">
                            <label for="adminPasswordConfirm">Confirmar Contraseña *</label>
                            <input type="password" id="adminPasswordConfirm" class="form-control" required
                                   placeholder="Repite la contraseña">
                        </div>
                    </div>

                    <div class="form-row">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-user-plus"></i> Crear Administrador
                        </button>
                        <button type="button" onclick="adminDashboard.closeModal('crearAdminModal')" class="btn btn-secondary">
                            Cancelar
                        </button>
                    </div>
                </form>

                <div class="modal-section" style="margin-top: 2rem; border-top: 2px solid #e0e0e0; padding-top: 1.5rem;">
                    <h5><i class="fas fa-users-cog"></i> Administradores Actuales</h5>
                    <div id="listaAdministradores" class="administradores-list">
                        <p class="text-muted">Cargando administradores...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Atributos del Archivo -->
    <div id="fileAttributesModal" class="modal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header" style="border-bottom: 2px solid #28a745;">
                <h3><i class="fas fa-file-alt"></i> Detalles del Archivo Subido</h3>
                <span class="modal-close" onclick="adminDashboard.closeModal('fileAttributesModal')">&times;</span>
            </div>
            <div class="modal-body">
                <div style="padding: 20px;">
                    <div class="file-attribute-grid" style="display: grid; gap: 15px;">
                        <div class="attribute-item" style="border-bottom: 1px solid #eee; padding-bottom: 10px;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <i class="fas fa-file" style="color: #007cba; font-size: 1.2rem;"></i>
                                <strong style="color: #555; min-width: 140px;">Nombre del archivo:</strong>
                                <span id="attrNombreArchivoAdmin" style="color: #333; word-break: break-word;">-</span>
                            </div>
                        </div>

                        <div class="attribute-item" style="border-bottom: 1px solid #eee; padding-bottom: 10px;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <i class="fas fa-hdd" style="color: #007cba; font-size: 1.2rem;"></i>
                                <strong style="color: #555; min-width: 140px;">Tamaño:</strong>
                                <span id="attrTamanoAdmin" style="color: #333;">-</span>
                            </div>
                        </div>

                        <div class="attribute-item" style="border-bottom: 1px solid #eee; padding-bottom: 10px;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <i class="fas fa-file-code" style="color: #007cba; font-size: 1.2rem;"></i>
                                <strong style="color: #555; min-width: 140px;">Tipo:</strong>
                                <span id="attrTipoMimeAdmin" style="color: #333;">-</span>
                            </div>
                        </div>

                        <div class="attribute-item" style="border-bottom: 1px solid #eee; padding-bottom: 10px;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <i class="fas fa-user" style="color: #007cba; font-size: 1.2rem;"></i>
                                <strong style="color: #555; min-width: 140px;">Subido por:</strong>
                                <span id="attrSubidoPorAdmin" style="color: #333;">-</span>
                            </div>
                        </div>

                        <div class="attribute-item" style="border-bottom: 1px solid #eee; padding-bottom: 10px;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <i class="fas fa-calendar" style="color: #007cba; font-size: 1.2rem;"></i>
                                <strong style="color: #555; min-width: 140px;">Fecha de subida:</strong>
                                <span id="attrFechaSubidaAdmin" style="color: #333;">-</span>
                            </div>
                        </div>

                        <div class="attribute-item" style="padding-bottom: 10px;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <i class="fas fa-shield-alt" style="color: #007cba; font-size: 1.2rem;"></i>
                                <strong style="color: #555; min-width: 140px;">Rol del usuario:</strong>
                                <span id="attrRolSubidorAdmin" style="color: #333;">-</span>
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
                <button type="button" class="btn btn-primary" onclick="adminDashboard.closeModal('fileAttributesModal')">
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
            <div class="modal-footer">
                <button type="submit" form="cambiarPasswordForm" class="btn btn-danger">
                    <i class="fas fa-key"></i> Cambiar Contraseña
                </button>
            </div>
        </div>
    </div>

    <!-- Modal de Cambio de Contraseña Voluntario -->
    <div id="cambiarPasswordVoluntarioModal" class="modal">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header" style="border-bottom: 2px solid #007cba;">
                <h3><i class="fas fa-key"></i> Cambiar Contraseña</h3>
                <span class="modal-close" onclick="adminDashboard.closeModal('cambiarPasswordVoluntarioModal')">&times;</span>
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

                    <form id="cambiarPasswordVoluntarioForm">
                        <div class="form-group">
                            <label for="passwordActualVoluntario"><i class="fas fa-lock"></i> Contraseña Actual *</label>
                            <input type="password" id="passwordActualVoluntario" class="form-control" placeholder="Ingresa tu contraseña actual" required>
                        </div>

                        <div class="form-group">
                            <label for="passwordNuevaVoluntario"><i class="fas fa-key"></i> Nueva Contraseña *</label>
                            <input type="password" id="passwordNuevaVoluntario" class="form-control" placeholder="Mínimo 6 caracteres" required minlength="6">
                            <small class="form-text" style="color: #666;">La contraseña debe tener al menos 6 caracteres</small>
                        </div>

                        <div class="form-group">
                            <label for="passwordConfirmarVoluntario"><i class="fas fa-check-circle"></i> Confirmar Nueva Contraseña *</label>
                            <input type="password" id="passwordConfirmarVoluntario" class="form-control" placeholder="Confirma tu nueva contraseña" required minlength="6">
                        </div>

                        <div id="passwordErrorVoluntario" style="display: none; margin-top: 10px; padding: 10px; background: #f8d7da; border-left: 4px solid #dc3545; border-radius: 4px;">
                            <i class="fas fa-exclamation-circle" style="color: #721c24;"></i>
                            <span id="passwordErrorTextVoluntario" style="color: #721c24; margin-left: 5px;"></span>
                        </div>
                    </form>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="adminDashboard.closeModal('cambiarPasswordVoluntarioModal')" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button type="submit" form="cambiarPasswordVoluntarioForm" class="btn btn-primary">
                    <i class="fas fa-key"></i> Cambiar Contraseña
                </button>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="/assets/js/app.js"></script>
    <script>
    class AdminDashboard {
        constructor() {
            this.baseURL = '/api';
            this.userInfo = JSON.parse(localStorage.getItem('admin_userInfo') || '{}');
            this.currentCarpetaId = null;
            this.carpetaStack = [];
            this.fileToUpload = null;
            this.init();
        }

        async init() {
            const authValid = await this.checkAuth();
            if (!authValid) return;

            this.bindEvents();
            this.loadStats();
            this.cargarNotificaciones();

            setInterval(() => {
                this.loadStats();
                this.cargarNotificaciones();
            }, 30000);
        }

        async checkAuth() {
            const token = localStorage.getItem('admin_token');
            const userInfo = JSON.parse(localStorage.getItem('admin_userInfo') || '{}');

            // Verificación básica
            if (!token || !userInfo.username || userInfo.role !== 'admin') {
                this.redirectToLogin();
                return false;
            }

            // Verificar que el token es válido haciendo una llamada al servidor
            try {
                const response = await fetch('/api/auth/session-token', {
                    method: 'GET',
                    credentials: 'include',
                    headers: {
                        'Authorization': `Bearer ${token}`
                    }
                });

                if (!response.ok) {
                    console.error('Token inválido o expirado');
                    this.redirectToLogin();
                    return false;
                }

                const data = await response.json();

                // Actualizar userInfo con los datos frescos del servidor
                if (data.user && data.user.role === 'admin') {
                    // Limpiar tokens de cliente para evitar conflictos
                    localStorage.removeItem('token');
                    localStorage.removeItem('userInfo');

                    // Guardar tokens de admin
                    localStorage.setItem('admin_userInfo', JSON.stringify(data.user));
                    localStorage.setItem('admin_token', data.token);
                    this.userInfo = data.user;
                    return true;
                } else {
                    this.redirectToLogin();
                    return false;
                }
            } catch (error) {
                this.redirectToLogin();
                return false;
            }
        }

        redirectToLogin() {
            // Limpiar todo el localStorage relacionado con admin
            localStorage.removeItem('admin_token');
            localStorage.removeItem('admin_userInfo');
            // También limpiar tokens de cliente por si acaso
            localStorage.removeItem('token');
            localStorage.removeItem('userInfo');
            window.location.href = '/admin/login/';
        }

        bindEvents() {
            document.getElementById('logoutBtn').addEventListener('click', () => {
                // Confirmar antes de cerrar sesión
                confirmLogout(() => this.logout());
            });

            document.getElementById('notificacionesBtn').addEventListener('click', () => {
                this.abrirModalNotificaciones();
            });

            document.getElementById('cambiarPasswordVoluntarioBtn').addEventListener('click', () => {
                this.abrirModalCambiarPasswordVoluntario();
            });

            document.getElementById('clientesBtn').addEventListener('click', () => {
                this.loadClientesManagement();
            });

            document.getElementById('documentosBtn').addEventListener('click', () => {
                this.loadDocumentosManagement();
            });

            document.getElementById('administradoresBtn').addEventListener('click', () => {
                this.mostrarModalCrearAdmin();
            });

            document.getElementById('consultasBtn').addEventListener('click', () => {
                this.loadConsultasManagement();
            });

            document.getElementById('refreshStatsBtn').addEventListener('click', () => {
                this.loadStats();
                showNotification('Estadísticas actualizadas', 'success');
            });

            // Botón para ejecutar el bot de estadísticas
            document.getElementById('runStatsBotBtn').addEventListener('click', async () => {
                try {
                    showLoading();
                    showNotification('Iniciando bot de estadísticas...', 'info');

                    const response = await makeRequest('/api/stats-bot');

                    if (response.success) {
                        showNotification(response.message, 'success');

                        // Abrir la interfaz del bot en una nueva pestaña
                        setTimeout(() => {
                            window.open(response.url, '_blank');
                        }, 1000);
                    } else {
                        showNotification(response.message || 'Error al iniciar el bot', 'error');
                    }
                } catch (error) {
                    showNotification('Error al ejecutar el bot: ' + error.message, 'error');
                } finally {
                    hideLoading();
                }
            });
        }

        loadClientesManagement() {
            document.querySelector('.admin-grid').style.display = 'none';
            document.querySelector('.dashboard-header h2').innerHTML = '<i class="fas fa-users"></i> Gestión de Clientes';
            document.querySelector('.dashboard-header p').textContent = 'Administrar clientes y empresas registradas';

            const container = document.querySelector('.dashboard-container');
            let clientesSection = document.getElementById('clientes-section');

            if (!clientesSection) {
                clientesSection = document.createElement('div');
                clientesSection.id = 'clientes-section';
                clientesSection.innerHTML = `
                    <div class="management-header">
                        <button id="backToDashboard" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Volver al Dashboard
                        </button>
                        <button id="addClienteBtn" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Agregar Cliente
                        </button>
                    </div>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Razón Social</th>
                                    <th>RUT</th>
                                    <th>Email</th>
                                    <th>Usuario</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="clientesTableBody">
                                <tr><td colspan="6">Cargando...</td></tr>
                            </tbody>
                        </table>
                    </div>
                `;
                container.appendChild(clientesSection);
            }

            clientesSection.style.display = 'block';
            this.loadClientes();
            this.bindClientesEvents();
        }

        loadDocumentosManagement() {
            document.querySelector('.admin-grid').style.display = 'none';
            document.querySelector('.dashboard-header h2').innerHTML = '<i class="fas fa-folder"></i> Gestión de Documentos';
            document.querySelector('.dashboard-header p').textContent = 'Administrar documentos y categorías por cliente';

            const container = document.querySelector('.dashboard-container');
            let documentosSection = document.getElementById('documentos-section');

            if (!documentosSection) {
                documentosSection = document.createElement('div');
                documentosSection.id = 'documentos-section';
                documentosSection.innerHTML = `
                    <div class="management-header">
                        <button id="backToDashboard2" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Volver al Dashboard
                        </button>
                    </div>
                    <div class="table-container">
                        <h4 style="margin-bottom: 1rem;">Selecciona un Cliente</h4>
                        <p class="text-muted" style="margin-bottom: 1.5rem;">Haz click en un cliente para ver sus categorías y documentos</p>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Razón Social</th>
                                    <th>RUT</th>
                                    <th>Email</th>
                                    <th>Usuario</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>
                            <tbody id="clientesDocumentosTableBody">
                                <tr><td colspan="6">Cargando clientes...</td></tr>
                            </tbody>
                        </table>
                    </div>
                `;
                container.appendChild(documentosSection);
            }

            documentosSection.style.display = 'block';

            const clientesSection = document.getElementById('clientes-section');
            const statsSection = document.getElementById('stats-section');

            if (clientesSection) clientesSection.style.display = 'none';
            if (statsSection) statsSection.style.display = 'none';

            this.loadClientesForDocumentos();
            this.bindDocumentosManagementEvents();
        }

        bindDocumentosManagementEvents() {
            document.getElementById('backToDashboard2')?.addEventListener('click', () => {
                this.showDashboard();
            });
        }

        async loadClientesForDocumentos() {
            const tbody = document.getElementById('clientesDocumentosTableBody');
            
            // Mostrar skeleton loading en la tabla
            if (tbody && typeof generateTableSkeleton === 'function') {
                tbody.innerHTML = `<tr><td colspan="6">${generateTableSkeleton(5, 6)}</td></tr>`;
            }

            try {
                // Usar caché para clientes (2 minutos)
                const cacheKey = 'admin_clientes_list';
                let response;
                
                if (typeof DataCache !== 'undefined' && DataCache.has(cacheKey)) {
                    response = DataCache.get(cacheKey);
                } else {
                    response = await makeRequest(`${this.baseURL}/admin/clientes`);
                    if (typeof DataCache !== 'undefined') {
                        DataCache.set(cacheKey, response, 2 * 60 * 1000); // 2 minutos
                    }
                }

                if (response.success && response.data && response.data.length > 0) {
                    tbody.innerHTML = response.data.map(cliente => {
                        const razonSocial = (cliente.razon_social || 'N/A').replace(/'/g, "\\'");
                        return `
                        <tr>
                            <td>${cliente.id}</td>
                            <td>${cliente.razon_social || 'N/A'}</td>
                            <td>${cliente.rut_empresa || 'N/A'}</td>
                            <td>${cliente.email || 'N/A'}</td>
                            <td>${cliente.username || 'Sin usuario'}</td>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick="adminDashboard.verCategoriasCliente(${cliente.id}, '${razonSocial}')" title="Ver Categorías y Documentos">
                                    <i class="fas fa-folder-open"></i> Ver Documentos
                                </button>
                            </td>
                        </tr>
                    `;
                    }).join('');
                } else {
                    tbody.innerHTML = '<tr><td colspan="6">No hay clientes registrados</td></tr>';
                }
            } catch (error) {
                showNotification('Error al cargar clientes: ' + error.message, 'error');
                if (tbody) tbody.innerHTML = '<tr><td colspan="6">Error al cargar clientes</td></tr>';
            }
        }

        verCategoriasCliente(clienteId, clienteNombre) {
            this.currentClienteId = clienteId;
            this.currentClienteNombre = clienteNombre;

            document.getElementById('clienteNameDocumentos').textContent = `Cliente: ${clienteNombre}`;
            this.showModal('documentosModal');
            this.loadCategoriasParaDocumentos();
        }

        abrirModalCrearCategoria() {
            this.closeModal('documentosModal');

            document.getElementById('clienteNameCategorias').textContent = `Cliente: ${this.currentClienteNombre}`;
            this.showModal('categoriasModal');
            this.loadCategoriasAsignadas();

            document.getElementById('agregarCategoriaBtn').onclick = () => this.asignarCategoria();
        }

        loadEstadisticas() {
            document.querySelector('.admin-grid').style.display = 'none';
            document.querySelector('.dashboard-header h2').innerHTML = '<i class="fas fa-chart-line"></i> Estadísticas del Sistema';
            document.querySelector('.dashboard-header p').textContent = 'Métricas y estadísticas generales';

            const container = document.querySelector('.dashboard-container');
            let statsSection = document.getElementById('stats-section');

            if (!statsSection) {
                statsSection = document.createElement('div');
                statsSection.id = 'stats-section';
                statsSection.innerHTML = `
                    <div class="management-header">
                        <button id="backToDashboard3" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Volver al Dashboard
                        </button>
                    </div>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-users"></i></div>
                            <div class="stat-content">
                                <h3 id="totalUsuarios">-</h3>
                                <p>Total Usuarios</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-building"></i></div>
                            <div class="stat-content">
                                <h3 id="totalClientes">-</h3>
                                <p>Total Clientes</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-exchange-alt"></i></div>
                            <div class="stat-content">
                                <h3 id="totalDocumentos">-</h3>
                                <p>Documentos Transados</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-tags"></i></div>
                            <div class="stat-content">
                                <h3 id="totalCategorias">-</h3>
                                <p>Total Categorías</p>
                            </div>
                        </div>
                    </div>
                `;
                container.appendChild(statsSection);
            }

            statsSection.style.display = 'block';
            this.loadStats();
            this.bindStatsEvents();
        }

        loadConsultasManagement() {
            document.querySelector('.admin-grid').style.display = 'none';
            document.querySelector('.dashboard-header h2').innerHTML = '<i class="fas fa-question-circle"></i> Consultas de Clientes';
            document.querySelector('.dashboard-header p').textContent = 'Ver y gestionar consultas de clientes';

            const container = document.querySelector('.dashboard-container');
            let consultasSection = document.getElementById('consultas-section');

            if (!consultasSection) {
                consultasSection = document.createElement('div');
                consultasSection.id = 'consultas-section';
                consultasSection.innerHTML = `
                    <div class="management-header">
                        <button id="backToDashboard4" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Volver al Dashboard
                        </button>
                    </div>

                    <!-- Filtros de consulta -->
                    <div style="margin-bottom: 1.5rem; display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
                        <button class="btn btn-sm btn-outline filtro-consulta active" data-filtro="todas">
                            Todas
                        </button>
                        <button class="btn btn-sm btn-outline filtro-consulta" data-filtro="tecnica">
                            <i class="fas fa-code"></i> Técnicas
                        </button>
                        <button class="btn btn-sm btn-outline filtro-consulta" data-filtro="usabilidad">
                            <i class="fas fa-lightbulb"></i> Usabilidad
                        </button>
                        <button class="btn btn-sm btn-outline filtro-consulta" data-filtro="pendiente">
                            <i class="fas fa-clock"></i> Pendientes
                        </button>
                        <button class="btn btn-sm btn-outline filtro-consulta" data-filtro="resuelto">
                            <i class="fas fa-check-circle"></i> Resueltas
                        </button>
                    </div>

                    <div id="consultasContainer" class="consultas-list">
                        <!-- Las consultas se cargarán aquí -->
                    </div>
                `;
                container.appendChild(consultasSection);
            }

            consultasSection.style.display = 'block';
            this.loadConsultas();
            this.bindConsultasEvents();
        }

        bindClientesEvents() {
            document.getElementById('backToDashboard')?.addEventListener('click', () => {
                this.showDashboard();
            });

            document.getElementById('addClienteBtn')?.addEventListener('click', () => {
                this.mostrarModalAgregarCliente();
            });
        }

        bindStatsEvents() {
            document.getElementById('backToDashboard3')?.addEventListener('click', () => {
                this.showDashboard();
            });
        }

        bindConsultasEvents() {
            document.getElementById('backToDashboard4')?.addEventListener('click', () => {
                this.showDashboard();
            });

            // Bind filtros
            document.querySelectorAll('.filtro-consulta').forEach(btn => {
                btn.addEventListener('click', () => {
                    // Remover active de todos
                    document.querySelectorAll('.filtro-consulta').forEach(b => {
                        b.classList.remove('active');
                        b.style.background = '';
                        b.style.color = '';
                    });

                    // Agregar active al clickeado
                    btn.classList.add('active');
                    btn.style.background = 'var(--primary-color)';
                    btn.style.color = 'white';

                    // Aplicar filtro
                    this.filtrarConsultas(btn.dataset.filtro);
                });
            });
        }

        filtrarConsultas(filtro) {
            if (!this.todasConsultas) return;

            let consultasFiltradas = this.todasConsultas;

            if (filtro === 'tecnica' || filtro === 'usabilidad') {
                consultasFiltradas = this.todasConsultas.filter(c => c.tipo === filtro);
            } else if (filtro === 'pendiente' || filtro === 'resuelto') {
                consultasFiltradas = this.todasConsultas.filter(c => c.estado === filtro);
            }

            this.renderizarConsultas(consultasFiltradas);
        }

        renderizarConsultas(consultas) {
            const container = document.getElementById('consultasContainer');
            if (!container) return;

            if (!consultas || consultas.length === 0) {
                container.innerHTML = `
                    <div style="text-align: center; padding: 3rem; color: #666;">
                        <i class="fas fa-inbox" style="font-size: 4rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                        <h3>No hay consultas</h3>
                        <p>No se encontraron consultas con los filtros seleccionados.</p>
                    </div>
                `;
                return;
            }

            const consultasConRespuestas = this.consultasConRespuestas || [];

            container.innerHTML = consultas.map(consulta => {
                const consultaConRespuesta = consultasConRespuestas.find(c => c.consulta_id == consulta.id);
                const tieneRespuestas = consultaConRespuesta && consultaConRespuesta.total_no_leidos > 0;

                return `
                <div class="consulta-card" style="background: white; border: 1px solid ${tieneRespuestas ? '#28a745' : '#e0e0e0'}; border-radius: 8px; padding: 1.5rem; margin-bottom: 1rem; cursor: pointer; transition: all 0.3s; position: relative;" onclick="adminDashboard.abrirChatConsulta(${consulta.id}, '${escapeHtml(consulta.asunto).replace(/'/g, "\\'")}', '${escapeHtml(consulta.cliente_razon_social || 'Sin cliente').replace(/'/g, "\\'")}')">
                    ${tieneRespuestas ? `
                        <div style="position: absolute; top: 10px; right: 10px; background: #28a745; color: white; border-radius: 50%; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 0.9rem;">
                            ${consultaConRespuesta.total_no_leidos}
                        </div>
                    ` : ''}
                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                        <div style="flex: 1;">
                            <h3 style="margin: 0 0 0.5rem 0; color: #333;">
                                <i class="fas fa-comments"></i> ${escapeHtml(consulta.asunto)}
                                ${tieneRespuestas ? '<span style="color: #28a745; font-size: 0.9rem; margin-left: 0.5rem;"><i class="fas fa-circle" style="font-size: 0.6rem;"></i> Nueva respuesta</span>' : ''}
                            </h3>
                            <div style="display: flex; gap: 1rem; font-size: 0.9rem; color: #666; flex-wrap: wrap; align-items: center;">
                                <span><i class="fas fa-building"></i> ${escapeHtml(consulta.cliente_razon_social || 'Sin cliente')}</span>
                                <span><i class="fas fa-calendar"></i> ${formatDate(consulta.fecha)}</span>
                                ${consulta.tipo ? `
                                    <span class="badge" style="background: ${consulta.tipo === 'tecnica' ? 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)' : 'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)'}; color: white; padding: 0.4rem 0.8rem; border-radius: 20px; font-weight: 600; font-size: 0.85rem; box-shadow: 0 2px 4px ${consulta.tipo === 'tecnica' ? 'rgba(102, 126, 234, 0.3)' : 'rgba(245, 87, 108, 0.3)'};">
                                        <i class="fas ${consulta.tipo === 'tecnica' ? 'fa-code' : 'fa-lightbulb'}"></i> ${consulta.tipo === 'tecnica' ? 'Técnica' : 'Usabilidad'}
                                    </span>
                                ` : ''}
                                <span class="badge" style="background: ${consulta.estado === 'pendiente' ? 'linear-gradient(135deg, #fa709a 0%, #fee140 100%)' : consulta.estado === 'resuelto' ? 'linear-gradient(135deg, #0ba360 0%, #3cba92 100%)' : 'linear-gradient(135deg, #30cfd0 0%, #330867 100%)'}; color: white; padding: 0.4rem 0.8rem; border-radius: 20px; font-weight: 600; font-size: 0.85rem; box-shadow: 0 2px 4px ${consulta.estado === 'pendiente' ? 'rgba(250, 112, 154, 0.3)' : consulta.estado === 'resuelto' ? 'rgba(11, 163, 96, 0.3)' : 'rgba(48, 207, 208, 0.3)'};">
                                    <i class="fas ${consulta.estado === 'pendiente' ? 'fa-clock' : consulta.estado === 'resuelto' ? 'fa-check-circle' : 'fa-spinner'}"></i> ${consulta.estado === 'pendiente' ? 'Pendiente' : consulta.estado === 'resuelto' ? 'Resuelto' : 'En Proceso'}
                                </span>
                            </div>
                        </div>
                        <div style="display: flex; gap: 0.5rem;" onclick="event.stopPropagation();">
                            ${consulta.estado !== 'resuelto' ? `
                                <button class="btn btn-sm btn-success" onclick="adminDashboard.cambiarEstadoConsulta(${consulta.id}, 'resuelto')">
                                    <i class="fas fa-check"></i> Resuelto
                                </button>
                            ` : ''}
                        </div>
                    </div>
                    <p style="color: #666; margin: 0; font-size: 0.95rem;">${escapeHtml(consulta.mensaje).substring(0, 200)}${consulta.mensaje.length > 200 ? '...' : ''}</p>
                </div>
                `;
            }).join('');
        }

        showDashboard() {
            document.getElementById('clientes-section')?.style.setProperty('display', 'none');
            document.getElementById('documentos-section')?.style.setProperty('display', 'none');
            document.getElementById('stats-section')?.style.setProperty('display', 'none'); // El viejo stats-section
            document.getElementById('consultas-section')?.style.setProperty('display', 'none');

            // Mostrar la sección de estadísticas permanente y el grid de administración
            document.querySelector('.stats-section').style.display = 'block';
            document.querySelector('.admin-grid').style.display = 'grid';
            document.querySelector('.dashboard-header h2').innerHTML = '<i class="fas fa-tachometer-alt"></i> Panel de Administración';
            document.querySelector('.dashboard-header p').textContent = 'Gestión y administración del sistema';

            // Actualizar estadísticas al volver al dashboard
            this.loadStats();
        }

        switchTab(tabName) {
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));

            document.querySelector(`[data-tab="${tabName}"]`).classList.add('active');
            document.getElementById(`${tabName}-tab`).classList.add('active');

            if (tabName === 'categorias') {
                this.loadCategorias();
            } else if (tabName === 'documentos') {
                this.loadAllDocumentos();
            }
        }

        async loadClientes() {
            try {
                showLoading();
                const response = await makeRequest(`${this.baseURL}/admin/clientes`);
                const tbody = document.getElementById('clientesTableBody');

                if (!tbody) {
                    console.error('No se encontró el elemento clientesTableBody');
                    return;
                }

                let clientes = [];
                if (response && response.success && response.data) {
                    clientes = response.data;
                } else if (Array.isArray(response)) {
                    clientes = response;
                }

                if (clientes && clientes.length > 0) {
                    tbody.innerHTML = clientes.map(cliente => {
                        const email = cliente.email || cliente.cliente_email || cliente.correo_contacto || 'N/A';
                        const razonSocial = (cliente.razon_social || cliente.empresa || 'Sin nombre').replace(/'/g, "\\'");

                        return `
                        <tr>
                            <td>${cliente.id}</td>
                            <td>${cliente.razon_social || cliente.empresa || 'Sin nombre'}</td>
                            <td>${cliente.rut_empresa || 'N/A'}</td>
                            <td>${email}</td>
                            <td>${cliente.username || 'N/A'}</td>
                            <td>
                                <button class="btn btn-sm btn-info" onclick="adminDashboard.verDetalleCliente(${cliente.id})" title="Ver Detalle">
                                    <i class="fas fa-eye"></i>
                                </button>

                                <button class="btn btn-sm btn-primary" onclick="adminDashboard.editarCliente(${cliente.id})" title="Editar Cliente">
                                    <i class="fas fa-edit"></i>
                                </button>

                                <button class="btn btn-sm btn-danger" onclick="adminDashboard.eliminarCliente(${cliente.id}, '${razonSocial}')" title="Eliminar Cliente">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    `;
                    }).join('');
                } else {
                    tbody.innerHTML = '<tr><td colspan="6">No hay clientes registrados</td></tr>';
                }
            } catch (error) {
                showNotification('Error al cargar clientes: ' + error.message, 'error');
            } finally {
                hideLoading();
            }
        }

        async loadStats() {
            try {
                showLoading();
                
                // Usar caché para estadísticas (1 minuto)
                const cacheKey = 'admin_stats';
                let response;
                
                if (typeof DataCache !== 'undefined' && DataCache.has(cacheKey)) {
                    response = DataCache.get(cacheKey);
                } else {
                    response = await makeRequest(`${this.baseURL}/admin/stats`);
                    if (typeof DataCache !== 'undefined') {
                        DataCache.set(cacheKey, response, 1 * 60 * 1000); // 1 minuto
                    }
                }

                if (response) {
                    document.getElementById('totalUsuarios').textContent = response.usuarios || 0;
                    document.getElementById('totalClientes').textContent = response.clientes || 0;
                    document.getElementById('totalDocumentos').textContent = response.documentos || 0;
                    document.getElementById('totalCategorias').textContent = response.categorias || 0;
                }
            } catch (error) {
                showNotification('Error al cargar estadísticas', 'error');
            } finally {
                hideLoading();
            }
        }

        async loadConsultas() {
            // Mostrar skeleton loading mientras se cargan las consultas
            const container = document.getElementById('consultasContainer');
            if (container && typeof generateCardSkeleton === 'function') {
                container.innerHTML = generateCardSkeleton(4);
            }

            try {
                const response = await makeRequest(`${this.baseURL}/consultas`);

                if (!response || !response.data || response.data.length === 0) {
                    this.todasConsultas = [];
                    this.renderizarConsultas([]);
                    return;
                }

                // Guardar todas las consultas y ordenarlas por fecha (más reciente primero)
                this.todasConsultas = response.data.sort((a, b) => {
                    return new Date(b.fecha) - new Date(a.fecha);
                });

                // Renderizar todas por defecto
                this.renderizarConsultas(this.todasConsultas);

            } catch (error) {
                showNotification('Error al cargar consultas', 'error');
                if (container) {
                    container.innerHTML = `
                        <div style="text-align: center; padding: 3rem; color: #dc3545;">
                            <i class="fas fa-exclamation-triangle" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                            <h3>Error al cargar consultas</h3>
                            <p>${error.message}</p>
                        </div>
                    `;
                }
            }
        }

        async cambiarEstadoConsulta(consultaId, nuevoEstado) {
            try {
                showLoading();
                await makeRequest(`${this.baseURL}/consultas/${consultaId}/estado`, {
                    method: 'PUT',
                    body: JSON.stringify({ estado: nuevoEstado })
                });

                showNotification('Estado actualizado correctamente', 'success');
                this.loadConsultas();
                this.cargarNotificaciones(); 
            } catch (error) {
                showNotification('Error al cambiar estado', 'error');
            } finally {
                hideLoading();
            }
        }

        async abrirChatConsulta(consultaId, asunto, clienteNombre) {
            this.currentConsultaId = consultaId;
            document.getElementById('chatConsultaTitulo').textContent = asunto;
            document.getElementById('chatConsultaCliente').textContent = `Cliente: ${clienteNombre}`;
            const modal = document.getElementById('chatConsultaModal');
            modal.style.display = 'flex';
            modal.classList.add('show');
            document.getElementById('chatNuevoMensaje').value = '';

            try {
                // Obtener los detalles de la consulta desde la API
                const response = await makeRequest(`${this.baseURL}/consultas/${consultaId}`);

                if (response && response.success && response.data) {
                    const consulta = response.data;

                    // Generar el badge de estado con los mismos estilos de gradiente
                    const estadoBadgeHTML = consulta.estado === 'pendiente'
                        ? '<span class="badge" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); color: white; padding: 0.4rem 0.8rem; border-radius: 20px; font-weight: 600; font-size: 0.85rem; box-shadow: 0 2px 4px rgba(250, 112, 154, 0.3);"><i class="fas fa-clock"></i> Pendiente</span>'
                        : consulta.estado === 'resuelto'
                        ? '<span class="badge" style="background: linear-gradient(135deg, #0ba360 0%, #3cba92 100%); color: white; padding: 0.4rem 0.8rem; border-radius: 20px; font-weight: 600; font-size: 0.85rem; box-shadow: 0 2px 4px rgba(11, 163, 96, 0.3);"><i class="fas fa-check-circle"></i> Resuelto</span>'
                        : '<span class="badge" style="background: linear-gradient(135deg, #30cfd0 0%, #330867 100%); color: white; padding: 0.4rem 0.8rem; border-radius: 20px; font-weight: 600; font-size: 0.85rem; box-shadow: 0 2px 4px rgba(48, 207, 208, 0.3);"><i class="fas fa-spinner"></i> En Proceso</span>';

                    document.getElementById('chatConsultaEstadoBadge').innerHTML = estadoBadgeHTML;

                    // Si la consulta está resuelta, ocultar el formulario y mostrar el aviso
                    if (consulta.estado === 'resuelto') {
                        document.getElementById('chatConsultaFormulario').style.display = 'none';
                        document.getElementById('chatConsultaResueltaAviso').style.display = 'block';
                    } else {
                        document.getElementById('chatConsultaFormulario').style.display = 'flex';
                        document.getElementById('chatConsultaResueltaAviso').style.display = 'none';
                    }
                }
            } catch (error) {
                console.error('Error al obtener detalles de consulta:', error);
                // Mostrar formulario por defecto si hay error
                document.getElementById('chatConsultaFormulario').style.display = 'flex';
                document.getElementById('chatConsultaResueltaAviso').style.display = 'none';
            }

            await this.cargarMensajesChat();

            setTimeout(() => {
                this.cargarNotificaciones();
            }, 500);
        }

        cerrarChatConsulta() {
            const modal = document.getElementById('chatConsultaModal');
            modal.style.display = 'none';
            modal.classList.remove('show');
            this.currentConsultaId = null;
        }

        abrirModalNotificaciones() {
            const modal = document.getElementById('notificacionesModal');
            modal.style.display = 'flex';
            modal.classList.add('show');
            this.cargarListaNotificaciones();
        }

        cerrarModalNotificaciones() {
            const modal = document.getElementById('notificacionesModal');
            modal.style.display = 'none';
            modal.classList.remove('show');
        }

        async marcarTodasNotificacionesLeidas() {
            try {
                showLoading(); //TODO: Investigar que es esto
                //Esperando la respuesta de MakeRequest
                await makeRequest(`${this.baseURL}/notificaciones/marcar-todas-leidas`, {
                    method: 'PUT'
                });

                showNotification('Notificaciones marcadas como leídas', 'success');
                this.cargarNotificaciones();
                this.cargarListaNotificaciones();

            } catch (error) {
                console.error('Error marcando notificaciones:', error); //para depurar por consola
                showNotification('Error al marcar notificaciones', 'error');
            } finally {
                hideLoading();
            }
        }

        async cargarListaNotificaciones() {
            try {
                const container = document.getElementById('notificacionesList');

                const response = await makeRequest(`${this.baseURL}/notificaciones/no-leidas`);

                if (!response || !response.success || !response.data || response.data.length === 0) {
                    container.innerHTML = `
                        <div style="padding: 3rem; text-align: center; color: #000000ff;">
                            <i class="fas fa-bell-slash" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                            <p>No hay notificaciones nuevas</p>
                        </div>
                    `;
                    return;
                }

                const notificaciones = response.data;

                container.innerHTML = notificaciones.map(notif => {
                    // Parsear data JSON si existe
                    let notifData = {};
                    try {
                        notifData = typeof notif.data === 'string' ? JSON.parse(notif.data) : notif.data || {};
                    } catch (e) {
                        notifData = {};
                    }

                    // Determinar icono y color según el tipo
                    let iconClass = 'fa-bell';
                    let bgColor = '#007bff';

                    if (notif.tipo === 'nueva_consulta') {
                        iconClass = 'fa-comments';
                        bgColor = '#28a745';
                    } else if (notif.tipo === 'documento_subido') {
                        iconClass = 'fa-file-upload';
                        bgColor = '#17a2b8';
                    } else if (notif.tipo === 'carpeta_creada') {
                        iconClass = 'fa-folder-plus';
                        bgColor = '#ffc107';
                    }

                    const consultaId = notifData.consulta_id || '';

                    return `
                    <div class="notificacion-item"
                         data-notif-id="${notif.id}"
                         data-consulta-id="${consultaId}"
                         style="padding: 1.25rem; border-bottom: 1px solid #e0e0e0; cursor: pointer; transition: background 0.2s; display: flex; gap: 1rem; align-items: start;">
                        <div style="flex-shrink: 0; width: 45px; height: 45px; background: ${bgColor}; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.2rem;">
                            <i class="fas ${iconClass}"></i>
                        </div>
                        <div style="flex: 1;">
                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 0.5rem;">
                                <h4 style="margin: 0; font-size: 1rem; color: #333;">
                                    ${escapeHtml(notif.titulo)}
                                </h4>
                            </div>
                            <p style="margin: 0 0 0.5rem 0; color: #666; font-size: 0.9rem;">
                                ${escapeHtml(notif.mensaje)}
                            </p>
                            <div style="display: flex; gap: 1rem; font-size: 0.85rem; color: #999;">
                                <span><i class="fas fa-clock"></i> ${formatDate(notif.fecha)}</span>
                            </div>
                        </div>
                        <div style="flex-shrink: 0; color: ${bgColor}; font-size: 1.25rem;">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </div>
                `}).join('');

                // Agregar event listeners después de renderizar
                const items = container.querySelectorAll('.notificacion-item');
                items.forEach(item => {
                    // Click handler
                    item.addEventListener('click', () => {
                        const notifId = parseInt(item.dataset.notifId);
                        const consultaId = item.dataset.consultaId;

                        if (consultaId) {
                            this.abrirConsultaDesdeNotificacion(parseInt(consultaId), notifId);
                        } else {
                            this.marcarNotificacionLeida(notifId);
                        }
                    });

                    // Hover effects
                    item.addEventListener('mouseenter', () => {
                        item.style.background = '#f8f9fa';
                    });
                    item.addEventListener('mouseleave', () => {
                        item.style.background = 'white';
                    });
                });

            } catch (error) {
                console.error('Error cargando notificaciones:', error);
                document.getElementById('notificacionesList').innerHTML = `
                    <div style="padding: 2rem; text-align: center; color: #dc3545;">
                        <i class="fas fa-exclamation-triangle"></i>
                        <p>Error al cargar las notificaciones</p>
                    </div>
                `;
            }
        }

        async abrirConsultaDesdeNotificacion(consultaId, notificacionId) {
            try {
                // Marcar notificación como leída
                if (notificacionId) {
                    await this.marcarNotificacionLeida(notificacionId);
                }

                this.cerrarModalNotificaciones();

                const response = await makeRequest(`${this.baseURL}/consultas`);

                if (response && response.success) {
                    const consulta = response.data.find(c => c.id == consultaId);
                    if (consulta) {
                        this.abrirChatConsulta(
                            consulta.id,
                            consulta.asunto,
                            consulta.cliente_razon_social || 'Sin cliente'
                        );
                    }
                }

            } catch (error) {
                console.error('Error abriendo consulta desde notificación:', error);
                showNotification('Error al abrir la consulta', 'error');
            }
        }

        async marcarNotificacionLeida(notificacionId) {
            try {
                await makeRequest(`${this.baseURL}/notificaciones/${notificacionId}/marcar-leida`, {
                    method: 'PUT'
                });
                // Actualizar tanto el badge como la lista de notificaciones
                this.cargarNotificaciones();
                this.cargarListaNotificaciones();
            } catch (error) {
                console.error('Error marcando notificación como leída:', error);
            }
        }

        async cargarNotificaciones() {
            try {
                let totalNotificaciones = 0;

                // Cargar notificaciones del nuevo sistema
                const notifResponse = await makeRequest(`${this.baseURL}/notificaciones/count`);
                if (notifResponse && notifResponse.success) {
                    totalNotificaciones += notifResponse.total || 0;
                }

                // Cargar mensajes de consultas
                const respuestasResponse = await makeRequest(`${this.baseURL}/consultas/con-respuestas`);
                if (respuestasResponse && respuestasResponse.success) {
                    const consultasConRespuestas = respuestasResponse.data || [];
                    const totalMensajes = consultasConRespuestas.reduce((sum, item) => sum + (item.total_no_leidos || 0), 0);
                    totalNotificaciones += totalMensajes;
                    this.consultasConRespuestas = consultasConRespuestas;
                }

                // Actualizar badge único con el total combinado
                const badge = document.getElementById('notificationBadge');
                if (badge) {
                    if (totalNotificaciones > 0) {
                        badge.textContent = totalNotificaciones;
                        badge.style.display = 'flex';
                    } else {
                        badge.style.display = 'none';
                        badge.textContent = '';
                    }
                }
            } catch (error) {
                console.error('Error cargando notificaciones:', error);
                // En caso de error, ocultar el badge
                const badge = document.getElementById('notificationBadge');
                if (badge) {
                    badge.style.display = 'none';
                    badge.textContent = '';
                }
            }
        }
            

        async cargarMensajesChat() {
            try {
                const response = await makeRequest(`${this.baseURL}/consultas/${this.currentConsultaId}/mensajes`);

                const container = document.getElementById('chatMensajes');

                if (!response || !response.data || response.data.length === 0) {
                    container.innerHTML = `
                        <div style="text-align: center; padding: 2rem; color: #999;">
                            <i class="fas fa-comments" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                            <p>No hay mensajes aún. Sé el primero en responder.</p>
                        </div>
                    `;
                    return;
                }

                const mensajes = response.data;
                container.innerHTML = mensajes.map(mensaje => this.crearMensajeBurbuja(mensaje)).join('');

                container.parentElement.scrollTop = container.parentElement.scrollHeight;

            } catch (error) {
                showNotification('Error al cargar mensajes', 'error');
            }
        }

        crearMensajeBurbuja(mensaje) {
            const esAdmin = mensaje.es_admin == 1 || mensaje.es_admin === true;
            const alignment = esAdmin ? 'flex-end' : 'flex-start';
            const bgColor = esAdmin ? '#007cba' : '#e0e0e0';
            const textColor = esAdmin ? 'white' : '#333';
            const labelColor = esAdmin ? 'rgba(255,255,255,0.9)' : '#666';

            return `
                <div style="display: flex; flex-direction: column; align-items: ${alignment};">
                    <div style="max-width: 70%; background: ${bgColor}; color: ${textColor}; padding: 0.75rem 1rem; border-radius: 12px; ${esAdmin ? 'border-bottom-right-radius: 4px;' : 'border-bottom-left-radius: 4px;'}">
                        <div style="font-size: 0.85rem; color: ${labelColor}; margin-bottom: 0.25rem; font-weight: 500;">
                            ${esAdmin ? '<i class="fas fa-user-shield"></i> Admin' : '<i class="fas fa-user"></i> Cliente'} ${mensaje.username ? `(${escapeHtml(mensaje.username)})` : ''}
                        </div>
                        <div style="white-space: pre-wrap; line-height: 1.4;">${escapeHtml(mensaje.mensaje)}</div>
                        <div style="font-size: 0.75rem; color: ${labelColor}; margin-top: 0.5rem; text-align: right;">
                            ${formatDate(mensaje.fecha)}
                        </div>
                    </div>
                </div>
            `;
        }

        async enviarMensajeChat() {
            const textarea = document.getElementById('chatNuevoMensaje');
            const mensaje = textarea.value.trim();

            if (!mensaje) {
                showNotification('Escribe un mensaje', 'warning');
                return;
            }

            try {
                showLoading();
                const response = await makeRequest(`${this.baseURL}/consultas/${this.currentConsultaId}/mensajes`, {
                    method: 'POST',
                    body: JSON.stringify({ mensaje })
                });

                textarea.value = '';

                if (response.success && response.data) {
                    const container = document.getElementById('chatMensajes');
                    const mensajeHTML = this.crearMensajeBurbuja(response.data);
                    container.insertAdjacentHTML('beforeend', mensajeHTML);

                    container.parentElement.scrollTop = container.parentElement.scrollHeight;
                }

                showNotification('Mensaje enviado', 'success');
                this.cargarNotificaciones();
                hideLoading();
            } catch (error) {
                console.error('Error al enviar mensaje:', error);
                showNotification('Error al enviar mensaje', 'error');
                hideLoading();
            }
        }

        formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        async downloadDocument(ruta) {
            try {
                showLoading();

                const verifyResponse = await makeRequest(`${this.baseURL}/documentos/verify-download?file=${encodeURIComponent(ruta)}`);

                if (verifyResponse.success) {
                    const token = localStorage.getItem('admin_token');
                    window.open(`${this.baseURL}/documentos/download?file=${encodeURIComponent(ruta)}&token=${encodeURIComponent(token)}`, '_blank');
                    showNotification('Descarga iniciada', 'success');
                } else {
                    showNotification('No tienes permisos para descargar este archivo', 'error');
                }
            } catch (error) {s
                showNotification('Error al iniciar descarga: ' + error.message, 'error');
            } finally {
                hideLoading();
            }
        }

        async logout() {
            await makeRequest(`${this.baseURL}/auth/logout`, { method: 'POST' });

            localStorage.removeItem('admin_token');
            localStorage.removeItem('admin_userInfo');
            showNotification('Sesión cerrada correctamente');

            setTimeout(() => {
                window.location.href = '/admin/login/';
            }, 1000);
        }

        gestionarCategorias(clienteId, clienteNombre) {
            this.currentClienteId = clienteId;
            this.currentClienteNombre = clienteNombre;

            document.getElementById('clienteNameCategorias').textContent = `Cliente: ${clienteNombre}`;
            this.showModal('categoriasModal');
            this.loadCategoriasAsignadas();

            document.getElementById('agregarCategoriaBtn').onclick = () => this.asignarCategoria();
        }

        gestionarDocumentos(clienteId, clienteNombre) {
            this.currentClienteId = clienteId;
            this.currentClienteNombre = clienteNombre;

            document.getElementById('clienteNameDocumentos').textContent = `Cliente: ${clienteNombre}`;
            this.showModal('documentosModal');
            this.loadCategoriasParaDocumentos();
        }

        async loadCategoriasAsignadas() {
            try {
                const response = await makeRequest(`${this.baseURL}/clientes/${this.currentClienteId}/categorias`);
                const container = document.getElementById('categoriasAsignadas');

                if (response.success && response.data && response.data.length > 0) {
                    container.innerHTML = response.data.map(categoria => {
                        const nombreEscaped = (categoria.nombre || '').replace(/'/g, "\\'");
                        return `
                        <div class="categoria-item">
                            <div class="categoria-info">
                                <h6>${categoria.nombre}</h6>
                                <p>${categoria.descripcion || 'Sin descripción'}</p>
                                <small class="text-muted">Código: ${categoria.codigo || 'N/A'}</small>
                            </div>
                            <div class="categoria-actions">
                                <button class="btn btn-sm btn-primary" onclick="adminDashboard.editarCategoria(${categoria.id}, '${nombreEscaped}', '${categoria.descripcion || ''}', '${categoria.codigo || ''}')" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-danger" onclick="adminDashboard.eliminarCategoriaCliente(${categoria.id}, '${nombreEscaped}')" title="Eliminar">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    `;
                    }).join('');
                } else {
                    container.innerHTML = '<p class="text-muted">Este cliente no tiene categorías. Crea una nueva categoría usando el botón de abajo.</p>';
                }

            } catch (error) {
                console.error('Error loading categorías asignadas:', error);
                showNotification('Error al cargar categorías asignadas', 'error');
            }
        }

        async asignarCategoria() {
            const nombre = document.getElementById('nombreCategoria').value.trim();
            const codigo = document.getElementById('codigoCategoria').value.trim();
            const descripcion = document.getElementById('descripcionCategoria').value.trim();

            if (!nombre) {
                showNotification('El nombre de la categoría es requerido', 'warning');
                return;
            }

            try {
                showLoading();
                const response = await makeRequest(`${this.baseURL}/clientes/${this.currentClienteId}/categorias`, {
                    method: 'POST',
                    body: JSON.stringify({
                        nombre,
                        codigo: codigo || null,
                        descripcion: descripcion || null
                    })
                });

                if (response.success) {
                    showNotification('Categoría creada exitosamente', 'success');
                    this.loadCategoriasAsignadas();
                    this.closeModal('categoriasModal');
                    document.getElementById('nombreCategoria').value = '';
                    document.getElementById('codigoCategoria').value = '';
                    document.getElementById('descripcionCategoria').value = '';
                } else {
                    showNotification(response.message || 'Error al crear categoría', 'error');
                }

            } catch (error) {s
                showNotification('Error al crear categoría', 'error');
            } finally {
                hideLoading();
            }
        }

        editarCategoria(categoriaId, nombre, descripcion) {
            this.currentCategoriaId = categoriaId;
            document.getElementById('editarCategoriaNombre').value = nombre;
            document.getElementById('editarCategoriaDescripcion').value = descripcion || '';
            this.showModal('editarCategoriaModal');
        }

        async confirmarEditarCategoria() {
            const nombre = document.getElementById('editarCategoriaNombre').value.trim();
            const descripcion = document.getElementById('editarCategoriaDescripcion').value.trim();

            if (!nombre) {
                showNotification('El nombre de la categoría es requerido', 'warning');
                return;
            }

            try {
                showLoading();
                const response = await makeRequest(`${this.baseURL}/categorias/${this.currentCategoriaId}`, {
                    method: 'PUT',
                    body: JSON.stringify({
                        nombre,
                        descripcion: descripcion || null
                    })
                });

                if (response.success) {
                    showNotification('Categoría actualizada exitosamente', 'success');
                    this.loadCategoriasAsignadas();
                    this.closeModal('editarCategoriaModal');
                } else {
                    showNotification(response.message || 'Error al actualizar categoría', 'error');
                }

            } catch (error) {
                showNotification('Error al actualizar categoría', 'error');
            } finally {
                hideLoading();
            }
        }

        eliminarCategoriaCliente(categoriaId, categoriaNombre) {
            this.currentCategoriaId = categoriaId;
            document.getElementById('categoriaEliminarNombre').textContent = categoriaNombre;
            this.showModal('eliminarCategoriaModal');

            document.getElementById('confirmarEliminarCategoriaBtn').onclick = () => this.confirmarEliminarCategoria();
        }

        async confirmarEliminarCategoria() {
            try {
                console.log('Eliminando categoría con ID:', this.currentCategoriaId);
                console.log('URL de eliminación:', `${this.baseURL}/categorias/${this.currentCategoriaId}`);
                showLoading();
                const response = await makeRequest(
                    `${this.baseURL}/categorias/${this.currentCategoriaId}`,
                    { method: 'DELETE' }
                );

                if (response.success) {
                    showNotification('Categoría eliminada exitosamente', 'success');
                    this.loadCategoriasAsignadas();
                    this.closeModal('eliminarCategoriaModal');
                } else {
                    showNotification(response.message || 'Error al eliminar categoría', 'error');
                }

            } catch (error) {
                // Mostrar mensaje específico del backend si está disponible
                const errorMessage = error.message || 'Error al eliminar categoría';

                // Si el error es sobre documentos asociados, mostrar mensaje amigable
                if (errorMessage.includes('documentos asociados')) {
                    showNotification('No es posible eliminar esta categoría porque tiene documentos asociados. Por favor, elimine o mueva los documentos primero.', 'error');
                } else {
                    showNotification(errorMessage, 'error');
                }
            } finally {
                hideLoading();
            }
        }

        async loadCategoriasParaDocumentos() {
            try {
                const response = await makeRequest(`${this.baseURL}/clientes/${this.currentClienteId}/categorias`);
                const container = document.getElementById('categoriasDocumentosGrid');

                if (response.success && response.data && response.data.length > 0) {
                    container.innerHTML = response.data.map(categoria => {
                        const nombreEscaped = (categoria.nombre || '').replace(/'/g, "\\'");
                        return `
                        <div class="categoria-card" onclick="adminDashboard.abrirDocumentosCategoria(${categoria.id}, '${nombreEscaped}')" style="cursor: pointer;">
                            <div class="categoria-icon">
                                <i class="fas fa-folder"></i>
                            </div>
                            <h5>${categoria.nombre}</h5>
                            <p>${categoria.descripcion || 'Sin descripción'}</p>
                            <div class="categoria-stats">
                                <small class="text-muted"><i class="fas fa-mouse-pointer"></i> Click para ver documentos</small>
                            </div>
                        </div>
                    `;
                    }).join('');
                } else {
                    container.innerHTML = '<p class="text-muted">Este cliente no tiene categorías. Crea una categoría primero en la gestión de categorías.</p>';
                }

            } catch (error) {
                showNotification('Error al cargar categorías', 'error');
            }
        }

        async abrirDocumentosCategoria(categoriaId, categoriaNombre) {
            this.currentCategoriaId = categoriaId;
            this.currentCategoriaNombre = categoriaNombre;
            this.currentCarpetaId = null;
            this.carpetaStack = [];

            document.getElementById('categoriaNombre').textContent = categoriaNombre;
            this.showModal('documentosCategoriaModal');
            this.loadContenidoCategoria();

            // Asignar eventos solo a elementos que existen
            const crearCarpetaBtn = document.getElementById('crearCarpetaBtn');
            if (crearCarpetaBtn) crearCarpetaBtn.onclick = () => this.mostrarFormularioCrearCarpeta();

            const subirDocumentoBtn = document.getElementById('subirDocumentoBtn');
            if (subirDocumentoBtn) subirDocumentoBtn.onclick = () => this.mostrarFormularioSubida();

            const volverAtrasBtn = document.getElementById('volverAtrasBtn');
            if (volverAtrasBtn) volverAtrasBtn.onclick = () => this.volverCarpetaAnterior();

            const volverACategoriasBtn = document.getElementById('volverACategoriasBtn');
            if (volverACategoriasBtn) volverACategoriasBtn.onclick = () => this.volverAModalCategorias();

            const eliminarCategoriaClienteBtn = document.getElementById('eliminarCategoriaClienteBtn');
            if (eliminarCategoriaClienteBtn) eliminarCategoriaClienteBtn.onclick = () => this.eliminarCategoriaClienteFromDocs();

            const crearCarpetaForm = document.getElementById('crearCarpetaForm');
            if (crearCarpetaForm) crearCarpetaForm.onsubmit = (e) => this.crearCarpeta(e);

            const adminUploadForm = document.getElementById('adminUploadForm');
            if (adminUploadForm) adminUploadForm.onsubmit = (e) => this.subirDocumentoAdmin(e);

            // Setup drag and drop for admin
            this.setupAdminDropZone();
        }

        volverAModalCategorias() {
            // Cerrar el modal actual
            this.closeModal('documentosCategoriaModal');
            // Abrir el modal de categorías
            this.showModal('documentosModal');
            // Recargar las categorías
            this.loadCategoriasParaDocumentos();
        }

        setupAdminDropZone() {
            const dropZone = document.getElementById('adminDropZone');
            const fileInput = document.getElementById('adminFileInput');

            if (!dropZone || !fileInput) return;

            // Drag over
            dropZone.addEventListener('dragover', (e) => {
                e.preventDefault();
                dropZone.style.borderColor = '#007cba';
                dropZone.style.background = '#f0f8ff';
            });

            // Drag leave
            dropZone.addEventListener('dragleave', (e) => {
                e.preventDefault();
                dropZone.style.borderColor = '#ccc';
                dropZone.style.background = 'transparent';
            });

            // Drop
            dropZone.addEventListener('drop', async (e) => {
                e.preventDefault();
                dropZone.style.borderColor = '#ccc';
                dropZone.style.background = 'transparent';

                const items = e.dataTransfer.items;
                if (items) {
                    const files = await this.getAllDroppedFiles(items);
                    await this.handleDroppedFiles(files);
                } else {
                    const files = e.dataTransfer.files;
                    await this.handleDroppedFiles(Array.from(files));
                }
            });

            // Click to select
            dropZone.addEventListener('click', () => {
                fileInput.click();
            });

            // File input change
            fileInput.addEventListener('change', async (e) => {
                if (e.target.files.length > 0) {
                    await this.handleDroppedFiles(Array.from(e.target.files));
                    e.target.value = '';
                }
            });
        }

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

        async traverseFileTree(item, path, files) {
            if (item.isFile) {
                return new Promise((resolve) => {
                    item.file((file) => {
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

        async readAllDirectoryEntries(dirReader) {
            const entries = [];
            let readEntries = await this.readEntriesPromise(dirReader);
            while (readEntries.length > 0) {
                entries.push(...readEntries);
                readEntries = await this.readEntriesPromise(dirReader);
            }
            return entries;
        }

        readEntriesPromise(dirReader) {
            return new Promise((resolve, reject) => {
                dirReader.readEntries(resolve, reject);
            });
        }

        async handleDroppedFiles(filesArray) {
            // Detectar si son archivos de una carpeta
            const hasFolder = filesArray.some(file => file.webkitRelativePath);

            if (hasFolder) {
                // Agrupar archivos por carpeta raíz
                const folderGroups = this.groupFilesByRootFolder(filesArray);

                // Comprimir y subir cada carpeta
                for (const [folderName, folderFiles] of Object.entries(folderGroups)) {
                    await this.compressAndUploadFolder(folderName, folderFiles);
                }
            } else {
                // Subir archivos individuales
                for (const file of filesArray) {
                    await this.uploadSingleFile(file);
                }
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
                showNotification(`Comprimiendo carpeta: ${folderName}...`, 'info');

                const zip = new JSZip();
                for (const file of files) {
                    const relativePath = file.webkitRelativePath || file.name;
                    const pathInZip = relativePath.split('/').slice(1).join('/') || file.name;
                    const fileData = await this.readFileAsArrayBuffer(file);
                    zip.file(pathInZip, fileData);
                }

                const zipBlob = await zip.generateAsync({
                    type: 'blob',
                    compression: 'DEFLATE',
                    compressionOptions: { level: 6 }
                });

                const zipFile = new File([zipBlob], `${folderName}.zip`, { type: 'application/zip' });

                showNotification(`Subiendo: ${folderName}.zip...`, 'info');
                await this.uploadSingleFile(zipFile);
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

        async uploadSingleFile(file) {
            try {
                validateFile(file);

                const formData = new FormData();
                formData.append('archivo', file);
                formData.append('categoria_id', this.currentCategoriaId);
                formData.append('cliente_id', this.currentClienteId);
                if (this.currentCarpetaId) {
                    formData.append('carpeta_id', this.currentCarpetaId);
                }

                const response = await fetch(`${this.baseURL}/documentos/upload`, {
                    method: 'POST',
                    headers: {
                        'Authorization': `Bearer ${localStorage.getItem('admin_token')}`
                    },
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    showNotification('Documento subido exitosamente', 'success');

                    // Mostrar modal con atributos del archivo
                    if (result.documento) {
                        this.showFileAttributesModal(result.documento);
                    }

                    this.loadDocumentosCategoria();
                } else {
                    showNotification(result.error || 'Error al subir documento', 'error');
                }
            } catch (error) {
                showNotification(`Error al subir archivo: ${error.message}`, 'error');
            }
        }

        async loadDocumentosCategoria() {
            try {
                const carpetaId = this.currentCarpetaId !== null && this.currentCarpetaId !== undefined
                    ? this.currentCarpetaId
                    : 'root';

                const response = await makeRequest(
                    `${this.baseURL}/admin/clientes/${this.currentClienteId}/documentos/${this.currentCategoriaId}?carpeta_id=${carpetaId}`
                );
                const container = document.getElementById('documentosLista');

                if (response.success && response.data && response.data.length > 0) {
                    container.innerHTML = response.data.map(doc => {
                        const nombreEscaped = (doc.nombre_archivo || '').replace(/'/g, "\\'");
                        return `
                        <div class="documento-item">
                            <div class="documento-info">
                                <i class="fas ${this.getFileIcon(doc.nombre_archivo)}"></i>
                                <div class="documento-details">
                                    <h6>${doc.nombre_archivo}</h6>
                                    <small>Subido: ${new Date(doc.created_at).toLocaleDateString()}</small>
                                    <small>Tamaño: ${this.formatFileSize(doc.tamano)}</small>
                                </div>
                            </div>
                            <div class="documento-actions">
                                <button class="btn btn-sm btn-secondary" onclick="adminDashboard.downloadDocument('${doc.ruta_archivo}')" title="Descargar">
                                    <i class="fas fa-download"></i>
                                </button>
                                <button class="btn btn-sm btn-danger" onclick="adminDashboard.confirmarEliminarDocumento(${doc.id}, '${nombreEscaped}')" title="Eliminar">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    `;
                    }).join('');
                } else {
                    container.innerHTML = '<p class="text-muted">No hay documentos en esta categoría.</p>';
                }

            } catch (error) {
                showNotification('Error al cargar documentos', 'error');
            }
        }

        mostrarFormularioSubida() {
            document.getElementById('uploadSection').style.display = 'block';
            document.getElementById('subirDocumentoBtn').style.display = 'none';
        }

        cancelarSubida() {
            document.getElementById('uploadSection').style.display = 'none';
            document.getElementById('subirDocumentoBtn').style.display = 'inline-block';
            document.getElementById('adminUploadForm').reset();
            document.getElementById('selectedFileInfo').style.display = 'none';
            document.getElementById('adminUploadButton').style.display = 'none';
            this.fileToUpload = null;
        }

        selectFiles() {
            document.getElementById('adminFileInput').click();
        }

        selectFolder() {
            document.getElementById('adminFolderInput').click();
        }

        handleFileSelection(event) {
            const files = event.target.files;
            if (files.length > 0) {
                this.fileToUpload = files[0];
                document.getElementById('selectedFileName').textContent = files[0].name;
                document.getElementById('selectedFileInfo').style.display = 'block';
                document.getElementById('adminUploadButton').style.display = 'inline-block';
            }
        }

        async handleFolderSelection(event) {
            const files = event.target.files;
            if (files.length === 0) {
                showNotification('No se seleccionaron archivos', 'warning');
                return;
            }

            const firstFile = files[0];
            const pathParts = firstFile.webkitRelativePath.split('/');
            const folderName = pathParts[0];

            showNotification(`Comprimiendo carpeta "${folderName}"...`, 'info');

            try {
                this.fileToUpload = await this.compressFolderFiles(files, folderName);
                document.getElementById('selectedFileName').textContent = `${folderName} (comprimido)`;
                document.getElementById('selectedFileInfo').style.display = 'block';
                document.getElementById('adminUploadButton').style.display = 'inline-block';
                showNotification('Carpeta comprimida y lista para subir', 'success');
            } catch (error) {
                showNotification(`Error al comprimir carpeta: ${error.message}`, 'error');
                console.log(error); //LOG para debugear
            }
        }

        async compressFolderFiles(files, folderName) {
            if (typeof JSZip === 'undefined') {
                throw new Error('JSZip library not loaded');
                console.log('JSZip library not loaded'); //LOG para debugear
            }

            const zip = new JSZip();
            const folder = zip.folder(folderName);

            for (const file of files) {
                const relativePath = file.webkitRelativePath.split('/').slice(1).join('/');
                if (relativePath) {
                    folder.file(relativePath, file);
                }
            }

            const compressedBlob = await zip.generateAsync({
                type: 'blob',
                compression: 'DEFLATE',
                compressionOptions: { level: 6 }
            });

            const timestamp = Date.now();
            const fileName = `${folderName}_${timestamp}.zip`;
            const compressedFile = new File([compressedBlob], fileName, {
                type: 'application/zip',
                lastModified: Date.now()
            });

            return compressedFile;
        }

        async subirDocumentoAdmin(event) {
            event.preventDefault();

            const file = this.fileToUpload;

            if (!file) {
                showNotification('Selecciona un archivo', 'warning');
                return;
            }

            try {
                showLoading();

                const formData = new FormData();
                formData.append('archivo', file);
                formData.append('categoria_id', this.currentCategoriaId);
                formData.append('cliente_id', this.currentClienteId);
                if (this.currentCarpetaId) {
                    formData.append('carpeta_id', this.currentCarpetaId);
                }

                const response = await fetch(`${this.baseURL}/documentos/upload`, {
                    method: 'POST',
                    headers: {
                        'Authorization': `Bearer ${localStorage.getItem('admin_token')}`
                    },
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    showNotification('Documento subido exitosamente', 'success');

                    // Mostrar modal con atributos del archivo si está disponible
                    if (result.documento) {
                        this.showFileAttributesModal(result.documento);
                    }

                    this.loadDocumentosCategoria();
                    this.cancelarSubida();
                } else {
                    showNotification(result.error || 'Error al subir documento', 'error');
                }

            } catch (error) {
                showNotification('Error al subir documento', 'error');
            } finally {
                hideLoading();
            }
        }

        eliminarCategoriaClienteFromDocs() {
            console.log('eliminarCategoriaClienteFromDocs - ID:', this.currentCategoriaId, 'Nombre:', this.currentCategoriaNombre);
            this.eliminarCategoriaCliente(this.currentCategoriaId, this.currentCategoriaNombre);
        }

        confirmarEliminarDocumento(documentoId, documentoNombre) {
            this.currentDocumentoId = documentoId;
            document.getElementById('documentoEliminarNombre').textContent = documentoNombre;
            this.showModal('eliminarDocumentoModal');

            document.getElementById('confirmarEliminarDocumentoBtn').onclick = () => this.eliminarDocumento();
        }

        async eliminarDocumento() {
            try {
                showLoading();
                const response = await makeRequest(
                    `${this.baseURL}/documentos/delete/${this.currentDocumentoId}`,
                    { method: 'DELETE' }
                );

                if (response.success) {
                    showNotification('Documento eliminado exitosamente', 'success');
                    this.loadDocumentosCategoria();
                    this.closeModal('eliminarDocumentoModal');
                } else {
                    showNotification(response.error || 'Error al eliminar documento', 'error');
                }

            } catch (error) {
                showNotification('Error al eliminar documento', 'error');
            } finally {
                hideLoading();
            }
        }

        getFileIcon(filename) {
            const extension = filename.split('.').pop().toLowerCase();
            const iconMap = {
                'pdf': 'fa-file-pdf',
                'doc': 'fa-file-word',
                'docx': 'fa-file-word',
                'xls': 'fa-file-excel',
                'xlsx': 'fa-file-excel',
                'jpg': 'fa-file-image',
                'jpeg': 'fa-file-image',
                'png': 'fa-file-image'
            };
            return iconMap[extension] || 'fa-file';
        }

        showModal(modalId) {
            const modal = document.getElementById(modalId);
            modal.style.display = 'flex';
            modal.classList.add('show');
        }

        closeModal(modalId) {
            const modal = document.getElementById(modalId);
            modal.style.display = 'none';
            modal.classList.remove('show');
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
            document.getElementById('attrNombreArchivoAdmin').textContent = documento.nombre_archivo || '-';
            document.getElementById('attrTamanoAdmin').textContent = formatFileSize(documento.tamano || 0);
            document.getElementById('attrTipoMimeAdmin').textContent = documento.tipo_mime || '-';
            document.getElementById('attrSubidoPorAdmin').textContent = documento.subido_por || '-';
            document.getElementById('attrFechaSubidaAdmin').textContent = formatDate(documento.fecha_subida);
            document.getElementById('attrRolSubidorAdmin').textContent = getRoleName(documento.rol_subidor || '-');

            // Mostrar el modal
            this.showModal('fileAttributesModal');
        }

        mostrarModalAgregarCliente() {
            document.getElementById('agregarClienteForm').reset();
            this.showModal('agregarClienteModal');

            document.getElementById('agregarClienteForm').onsubmit = (e) => this.guardarCliente(e);
        }

        async guardarCliente(event) {
            event.preventDefault();

            const razonSocial = document.getElementById('clienteRazonSocial').value.trim();
            const rut = document.getElementById('clienteRut').value.trim();
            const email = document.getElementById('clienteEmail').value.trim();
            const telefono = document.getElementById('clienteTelefono').value.trim();
            const direccion = document.getElementById('clienteDireccion').value.trim();
            const nombreCliente = document.getElementById('clienteNombre').value.trim();
            const username = document.getElementById('clienteUsername').value.trim();
            const password = document.getElementById('clientePassword').value;
            const passwordConfirm = document.getElementById('clientePasswordConfirm').value;

            if (!razonSocial || !rut || !email || !telefono || !direccion || !nombreCliente) {
                showNotification('Completa todos los campos obligatorios de información de la empresa', 'error');
                return;
            }

            if (!username || !password || !passwordConfirm) {
                showNotification('Completa todos los datos de acceso al sistema', 'error');
                return;
            }

            if (password !== passwordConfirm) {
                showNotification('Las contraseñas no coinciden', 'error');
                return;
            }

            if (password.length < 6) {
                showNotification('La contraseña debe tener al menos 6 caracteres', 'error');
                return;
            }

            try {
                showLoading();

                const clienteData = {
                    razon_social: razonSocial,
                    rut_empresa: rut,
                    email: email,
                    telefono: telefono,
                    direccion: direccion,
                    nombre_cliente: nombreCliente,
                    empresa: razonSocial,
                    correo_contacto: email,
                    crear_usuario: true,
                    username: username,
                    password: password
                };

                const response = await makeRequest(`${this.baseURL}/admin/clientes/create`, {
                    method: 'POST',
                    body: JSON.stringify(clienteData)
                });

                if (response.success) {
                    showNotification(response.message || 'Cliente creado exitosamente', 'success');
                    this.closeModal('agregarClienteModal');
                    this.loadClientes(); 
                } else {
                    showNotification(response.message || 'Error al crear cliente', 'error');
                }

            } catch (error) {
                console.error('Error guardando cliente:', error);
                showNotification('Error al guardar el cliente: ' + error.message, 'error');
            } finally {
                hideLoading();
            }
        }

        async confirmarCerrarAgregarCliente() {
            // Verificar si hay campos con contenido
            const form = document.getElementById('agregarClienteForm');
            if (!form) {
                this.closeModal('agregarClienteModal');
                return;
            }

            const inputs = form.querySelectorAll('input:not([type="hidden"]), textarea');
            let hasContent = false;
            
            for (const input of inputs) {
                if (input.value.trim() !== '') {
                    hasContent = true;
                    break;
                }
            }

            if (!hasContent) {
                this.closeModal('agregarClienteModal');
                return;
            }

            const confirmar = await customConfirm(
                '¿Estás seguro que deseas salir? Todos los datos ingresados se perderán.',
                'Confirmar Salida',
                {
                    type: 'warning',
                    confirmText: 'Sí, salir',
                    cancelText: 'Continuar editando'
                }
            );

            if (confirmar) {
                this.closeModal('agregarClienteModal');
            }
        }

        async verDetalleCliente(clienteId) {
            try {
                showLoading();
                const response = await makeRequest(`${this.baseURL}/admin/clientes/${clienteId}`);

                let cliente;
                if (response.success && response.data) {
                    cliente = response.data;
                } else if (response && !response.error) {
                    cliente = response;
                } else {
                    throw new Error(response.message || 'Cliente no encontrado');
                }

                document.getElementById('detalleId').textContent = cliente.id || '-';
                document.getElementById('detalleRazonSocial').textContent = cliente.razon_social || cliente.empresa || '-';
                document.getElementById('detalleRut').textContent = cliente.rut_empresa || '-';
                document.getElementById('detalleEmail').textContent = cliente.email || cliente.correo_contacto || cliente.cliente_email || '-';
                document.getElementById('detalleTelefono').textContent = cliente.telefono || '-';
                document.getElementById('detalleDireccion').textContent = cliente.direccion || '-';
                document.getElementById('detalleNombre').textContent = cliente.nombre_cliente || '-';
                document.getElementById('detalleUsername').textContent = cliente.username || '-';
                document.getElementById('detalleFecha').textContent = cliente.created_at ? new Date(cliente.created_at).toLocaleDateString() : '-';

                this.showModal('detalleClienteModal');

            } catch (error) {
                showNotification('Error al cargar detalle: ' + error.message, 'error');
            } finally {
                hideLoading();
            }
        }

        async editarCliente(clienteId) {
            try {
                showLoading();
                const response = await makeRequest(`${this.baseURL}/admin/clientes/${clienteId}`);

                let cliente;
                if (response.success && response.data) {
                    cliente = response.data;
                } else if (response && !response.error) {
                    cliente = response;
                } else {
                    throw new Error(response.message || 'Cliente no encontrado');
                }

                document.getElementById('editClienteId').value = cliente.id;
                document.getElementById('editClienteRazonSocial').value = cliente.razon_social || cliente.empresa || '';
                document.getElementById('editClienteRut').value = cliente.rut_empresa || '';
                document.getElementById('editClienteEmail').value = cliente.email || cliente.correo_contacto || cliente.cliente_email || '';
                document.getElementById('editClienteTelefono').value = cliente.telefono || '';
                document.getElementById('editClienteDireccion').value = cliente.direccion || '';
                document.getElementById('editClienteNombre').value = cliente.nombre_cliente || '';

                this.showModal('editarClienteModal');

                document.getElementById('editarClienteForm').onsubmit = (e) => this.guardarEdicionCliente(e);

            } catch (error) {
                showNotification('Error al cargar cliente: ' + error.message, 'error');
            } finally {
                hideLoading();
            }
        }

        async guardarEdicionCliente(event) {
            event.preventDefault();

            const clienteId = document.getElementById('editClienteId').value;
            const razonSocial = document.getElementById('editClienteRazonSocial').value.trim();
            const rut = document.getElementById('editClienteRut').value.trim();
            const email = document.getElementById('editClienteEmail').value.trim();
            const telefono = document.getElementById('editClienteTelefono').value.trim();
            const direccion = document.getElementById('editClienteDireccion').value.trim();
            const nombreCliente = document.getElementById('editClienteNombre').value.trim();

            if (!razonSocial || !rut || !email) {
                showNotification('Completa todos los campos obligatorios', 'error');
                return;
            }

            try {
                showLoading();

                const clienteData = {
                    razon_social: razonSocial,
                    rut_empresa: rut,
                    email: email,
                    telefono: telefono || null,
                    direccion: direccion || null,
                    nombre_cliente: nombreCliente || null,
                    empresa: razonSocial,
                    correo_contacto: email
                };

                const response = await makeRequest(`${this.baseURL}/admin/clientes/${clienteId}`, {
                    method: 'PUT',
                    body: JSON.stringify(clienteData)
                });

                if (response.success) {
                    showNotification(response.message || 'Cliente actualizado exitosamente', 'success');
                    this.closeModal('editarClienteModal');
                    this.loadClientes();
                } else {
                    showNotification(response.message || 'Error al actualizar cliente', 'error');
                }

            } catch (error) {
                showNotification('Error al actualizar: ' + error.message, 'error');
            } finally {
                hideLoading();
            }
        }

        eliminarCliente(clienteId, clienteNombre) {
            this.currentClienteEliminarId = clienteId;
            document.getElementById('eliminarClienteNombre').textContent = clienteNombre;
            document.getElementById('eliminarClientePassword').value = '';
            this.showModal('eliminarClienteModal');

            document.getElementById('confirmarEliminarClienteBtn').onclick = () => this.confirmarEliminarCliente();
        }

        async confirmarEliminarCliente() {
            const password = document.getElementById('eliminarClientePassword').value;

            if (!password) {
                showNotification('Ingresa tu contraseña de administrador', 'warning');
                return;
            }

            try {
                showLoading();

                const url = `${this.baseURL}/admin/clientes/${this.currentClienteEliminarId}`;

                const payload = { admin_password: password };
                console.log('Payload:', payload);

                const token = localStorage.getItem('admin_token');
                const fetchResponse = await fetch(url, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${token}`,
                        'X-Access-Token': token
                    },
                    body: JSON.stringify(payload)
                });

                const responseText = await fetchResponse.text();

                let response;
                try {
                    response = JSON.parse(responseText);
                } catch (e) {
                    throw new Error('Respuesta inválida del servidor: ' + responseText);
                }

                if (response.success) {
                    showNotification(response.message || 'Cliente eliminado exitosamente', 'success');
                    this.closeModal('eliminarClienteModal');
                    this.loadClientes();
                } else {
                    showNotification(response.message || response.error || 'Error al eliminar cliente', 'error');
                }

            } catch (error) {
                showNotification('Error al eliminar: ' + error.message, 'error');
            } finally {
                hideLoading();
            }
        }

        mostrarModalCrearAdmin() {
            document.getElementById('crearAdminForm').reset();
            this.showModal('crearAdminModal');

            document.getElementById('crearAdminForm').onsubmit = (e) => this.crearAdministrador(e);

            this.loadAdministradores();
        }

        async loadAdministradores() {
            try {
                const response = await makeRequest(`${this.baseURL}/admin/usuarios`);
                const container = document.getElementById('listaAdministradores');

                if (response.success && response.data && response.data.length > 0) {
                    const admins = response.data.filter(user => user.role === 'admin');

                    if (admins.length > 0) {
                        container.innerHTML = admins.map(admin => {
                            const isActive = admin.is_active;
                            const statusClass = isActive ? 'success' : 'danger';
                            const statusText = isActive ? 'Activo' : 'Inactivo';

                            return `
                            <div class="admin-item" style="padding: 1rem; border: 1px solid #e0e0e0; border-radius: 6px; margin-bottom: 0.75rem; background: #f9f9f9;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <div>
                                        <h6 style="margin: 0 0 0.25rem 0; color: #1a365d;">
                                            <i class="fas fa-user-shield"></i> ${admin.username}
                                        </h6>
                                        <small style="color: #666; display: block;">
                                            <i class="fas fa-envelope"></i> ${admin.email || 'Sin email'}
                                        </small>
                                        <small style="color: #999; display: block; margin-top: 0.25rem;">
                                            <i class="fas fa-calendar"></i> Creado: ${new Date(admin.created_at).toLocaleDateString()}
                                        </small>
                                    </div>
                                    <div>
                                        <span class="badge badge-${statusClass}" style="padding: 0.5rem 1rem; border-radius: 20px; background: ${isActive ? '#28a745' : '#dc3545'}; color: white; font-size: 0.85rem;">
                                            ${statusText}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        `;
                        }).join('');
                    } else {
                        container.innerHTML = '<p class="text-muted">No hay otros administradores en el sistema.</p>';
                    }
                } else {
                    container.innerHTML = '<p class="text-muted">No se pudieron cargar los administradores.</p>';
                }
            } catch (error) {
                document.getElementById('listaAdministradores').innerHTML = '<p class="text-danger">Error al cargar administradores.</p>';
            }
        }

        async crearAdministrador(event) {
            event.preventDefault();

            const username = document.getElementById('adminUsername').value.trim();
            const email = document.getElementById('adminEmail').value.trim();
            const password = document.getElementById('adminPassword').value;
            const passwordConfirm = document.getElementById('adminPasswordConfirm').value;

            if (!username || !email || !password) {
                showNotification('Completa todos los campos obligatorios', 'error');
                return;
            }

            const usernameRegex = /^[a-zA-Z0-9_]{3,20}$/;
            if (!usernameRegex.test(username)) {
                showNotification('El nombre de usuario debe tener entre 3-20 caracteres (solo letras, números y guiones bajos)', 'error');
                return;
            }

            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                showNotification('El email no es válido', 'error');
                return;
            }

            if (password.length < 6) {
                showNotification('La contraseña debe tener al menos 6 caracteres', 'error');
                return;
            }

            if (password !== passwordConfirm) {
                showNotification('Las contraseñas no coinciden', 'error');
                return;
            }

            try {
                showLoading();

                const adminData = {
                    username: username,
                    email: email,
                    password: password,
                    role: 'admin'
                };

                const response = await makeRequest(`${this.baseURL}/admin/usuarios/create`, {
                    method: 'POST',
                    body: JSON.stringify(adminData) 
                });

                if (response.success) {
                    showNotification('Administrador creado exitosamente', 'success');

                    this.loadAdministradores();

                    document.getElementById('crearAdminForm').reset();

                    setTimeout(() => {
                        showNotification(`Usuario: ${username} creado con éxito. Ya puede iniciar sesión.`, 'success');
                    }, 2000);
                } else {
                    showNotification(response.message || 'Error al crear administrador', 'error');
                }

            } catch (error) {
                showNotification('Error al crear administrador: ' + error.message, 'error');
            } finally {
                hideLoading();
            }
        }

        abrirModalCambiarPasswordVoluntario() {
            // Resetear formulario
            document.getElementById('cambiarPasswordVoluntarioForm').reset();

            // Ocultar errores previos
            document.getElementById('passwordErrorVoluntario').style.display = 'none';

            // Abrir modal
            this.showModal('cambiarPasswordVoluntarioModal');

            // Configurar evento submit
            const form = document.getElementById('cambiarPasswordVoluntarioForm');
            form.onsubmit = (e) => this.cambiarPasswordVoluntario(e);
        }

        async cambiarPasswordVoluntario(event) {
            event.preventDefault();

            const passwordActual = document.getElementById('passwordActualVoluntario').value;
            const passwordNueva = document.getElementById('passwordNuevaVoluntario').value;
            const passwordConfirmar = document.getElementById('passwordConfirmarVoluntario').value;

            // Ocultar errores previos
            document.getElementById('passwordErrorVoluntario').style.display = 'none';

            // Validaciones
            if (passwordNueva !== passwordConfirmar) {
                this.mostrarErrorPasswordVoluntario('Las contraseñas nuevas no coinciden');
                return;
            }

            if (passwordNueva.length < 6) {
                this.mostrarErrorPasswordVoluntario('La nueva contraseña debe tener al menos 6 caracteres');
                return;
            }

            if (passwordActual === passwordNueva) {
                this.mostrarErrorPasswordVoluntario('La nueva contraseña debe ser diferente a la actual');
                return;
            }

            try {
                showLoading();

                const token = localStorage.getItem('admin_token');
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
                    this.closeModal('cambiarPasswordVoluntarioModal');

                    // Limpiar el formulario
                    document.getElementById('cambiarPasswordVoluntarioForm').reset();

                    hideLoading();

                    // Mostrar mensaje de éxito
                    showNotification('¡Contraseña cambiada exitosamente!', 'success');

                } else {
                    hideLoading();
                    this.mostrarErrorPasswordVoluntario(data.error || 'Error al cambiar la contraseña');
                }
            } catch (error) {
                hideLoading();
                this.mostrarErrorPasswordVoluntario('Error de conexión. Intenta nuevamente.');
                console.error('Error:', error);
            }
        }

        mostrarErrorPasswordVoluntario(mensaje) {
            const errorDiv = document.getElementById('passwordErrorVoluntario');
            const errorText = document.getElementById('passwordErrorTextVoluntario');

            if (errorDiv && errorText) {
                errorText.textContent = mensaje;
                errorDiv.style.display = 'block';
            }
        }

        async loadContenidoCategoria() {
            await this.loadCarpetas();
            await this.loadDocumentosCategoria();
            this.actualizarBreadcrumb();
        }

        async loadCarpetas() {
            try {
                const params = new URLSearchParams({
                    categoria_id: this.currentCategoriaId,
                    cliente_id: this.currentClienteId,
                    parent_id: this.currentCarpetaId || 'null'
                });

                const response = await makeRequest(`${this.baseURL}/carpetas?${params}`);
                const container = document.getElementById('carpetasLista');

                if (response.success && response.data && response.data.length > 0) {
                    container.innerHTML = response.data.map(carpeta => {
                        const nombreEscaped = (carpeta.nombre || '').replace(/'/g, "\\'");
                        const puedeCrearSubcarpeta = carpeta.puede_crear_subcarpeta;

                        return `
                            <div class="carpeta-item" style="padding: 1rem; margin-bottom: 0.5rem; background: #f8f9fa; border-radius: 6px; border-left: 4px solid #4CAF50; cursor: pointer; transition: all 0.2s;" onmouseenter="this.style.background='#e9ecef'" onmouseleave="this.style.background='#f8f9fa'">
                                <div style="display: flex; align-items: center; justify-content: space-between;">
                                    <div style="display: flex; align-items: center; gap: 1rem; flex: 1;" onclick="adminDashboard.abrirCarpeta(${carpeta.id}, '${nombreEscaped}')">
                                        <i class="fas fa-folder" style="font-size: 2rem; color: #FFC107;"></i>
                                        <div>
                                            <h6 style="margin: 0; font-weight: 600;">${carpeta.nombre}</h6>
                                            <small style="color: #666;">${carpeta.descripcion || 'Sin descripción'}</small>
                                            <br>
                                            <small style="color: #999;">
                                                <i class="fas fa-folder"></i> ${carpeta.num_subcarpetas} subcarpetas |
                                                <i class="fas fa-file"></i> ${carpeta.num_documentos} archivos
                                            </small>
                                        </div>
                                    </div>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <button class="btn btn-sm btn-danger" onclick="event.stopPropagation(); adminDashboard.confirmarEliminarCarpeta(${carpeta.id}, '${nombreEscaped}');" title="Eliminar carpeta">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        `;
                    }).join('');
                } else {
                    container.innerHTML = '';
                }
            } catch (error) {
                showNotification('Error al cargar carpetas', 'error');
            }
        }

        abrirCarpeta(carpetaId, carpetaNombre) {
            if (this.currentCarpetaId !== null) {
                this.carpetaStack.push(this.currentCarpetaId);
            }

            this.currentCarpetaId = carpetaId;
            this.loadContenidoCategoria();

            document.getElementById('volverAtrasBtn').style.display = 'inline-block';
        }

        volverCarpetaAnterior() {
            if (this.carpetaStack.length > 0) {
                this.currentCarpetaId = this.carpetaStack.pop();
            } else {
                this.currentCarpetaId = null;
            }

            this.loadContenidoCategoria();

            if (this.currentCarpetaId === null && this.carpetaStack.length === 0) {
                document.getElementById('volverAtrasBtn').style.display = 'none';
            }
        }

        actualizarBreadcrumb() {
            const breadcrumbNav = document.getElementById('breadcrumbNav');
            const breadcrumbContent = document.getElementById('breadcrumbContent');

            if (this.currentCarpetaId === null) {
                breadcrumbNav.style.display = 'none';
            } else {
                breadcrumbNav.style.display = 'block';
                breadcrumbContent.innerHTML = `
                    <i class="fas fa-folder"></i> ${this.currentCategoriaNombre}
                    ${this.carpetaStack.length > 0 ? ' / ...' : ''}
                    / <strong>Carpeta actual</strong>
                `;
            }
        }

        mostrarFormularioCrearCarpeta() {
            document.getElementById('crearCarpetaSection').style.display = 'block';
            document.getElementById('crearCarpetaBtn').style.display = 'none';
            document.getElementById('subirDocumentoBtn').style.display = 'none';
            document.getElementById('eliminarCategoriaClienteBtn').style.display = 'none';
            document.getElementById('volverACategoriasBtn').style.display = 'none';
        }

        cancelarCrearCarpeta() {
            document.getElementById('crearCarpetaSection').style.display = 'none';
            document.getElementById('crearCarpetaBtn').style.display = 'inline-block';
            document.getElementById('subirDocumentoBtn').style.display = 'inline-block';
            document.getElementById('eliminarCategoriaClienteBtn').style.display = 'inline-block';
            document.getElementById('volverACategoriasBtn').style.display = 'inline-block';
            document.getElementById('crearCarpetaForm').reset();
        }

        async crearCarpeta(event) {
            event.preventDefault();

            const nombre = document.getElementById('nombreCarpeta').value.trim();
            const descripcion = document.getElementById('descripcionCarpeta').value.trim();

            if (!nombre) {
                showNotification('El nombre de la carpeta es requerido', 'warning');
                return;
            }

            try {
                showLoading();

                const carpetaData = {
                    nombre: nombre,
                    descripcion: descripcion,
                    categoria_id: this.currentCategoriaId,
                    cliente_id: this.currentClienteId,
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
                    this.cancelarCrearCarpeta();
                    this.loadContenidoCategoria();
                } else {
                    showNotification(response.error || 'Error al crear carpeta', 'error');
                }

            } catch (error) {
                showNotification('Error al crear carpeta', 'error');
            } finally {
                hideLoading();
            }
        }

        async confirmarEliminarCarpeta(carpetaId, carpetaNombre) {
            const confirmado = await customConfirm(
                `¿Estás seguro de que deseas eliminar la carpeta "${carpetaNombre}"?\n\nLa carpeta debe estar vacía para poder eliminarla.`,
                'Confirmar eliminación',
                { type: 'danger', confirmText: 'Eliminar', cancelText: 'Cancelar' }
            );

            if (confirmado) {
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


    async function setupAdminSessionToken() {
        try {
            <?php if ($jwtToken && $userData): ?>
            localStorage.setItem('admin_token', '<?= $jwtToken ?>');
            localStorage.setItem('admin_userInfo', '<?= addslashes(json_encode($userData)) ?>');
            return true;
            <?php endif; ?>

            const response = await fetch('/api/auth/session-token', {
                method: 'GET',
                credentials: 'include', 
                headers: {
                    'Content-Type': 'application/json'
                }
            });

            if (response.ok) {
                const data = await response.json();
                if (data.success && data.token && data.user && data.user.role === 'admin') {
                    localStorage.setItem('admin_token', data.token);
                    localStorage.setItem('admin_userInfo', JSON.stringify(data.user));
                    return true;
                }
            }

            return false;
        } catch (error) {
            return false;
        }
    }

    setupAdminSessionToken().then(tokenReady => {
        if (!tokenReady) {
            window.location.href = '/';
            return;
        }

        const adminDashboard = new AdminDashboard();

        window.adminDashboard = adminDashboard;
    }).catch(error => {
        window.location.href = '/';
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

    </div> <!-- Cerrar dashboard-container o admin-dashboard según corresponda -->
</body>
</html>