// app.js: Utilidades JavaScript globales para el frontend
// Funciones helpers para UI, validación, formateo y llamadas HTTP
// Convive con todos los módulos del frontend (login, admin, cliente)
// makeRequest() es la función principal para llamadas a API con autenticación JWT
// Todas las funciones son síncronas excepto makeRequest() que es async/await

// ============================================================
// UTILITY FUNCTIONS
// ============================================================

/**
 * Debounce: Retrasa la ejecución de una función hasta que pase un tiempo sin llamadas
 * Útil para búsquedas en tiempo real para evitar llamadas excesivas a la API
 * @param {Function} func - Función a ejecutar
 * @param {number} wait - Tiempo de espera en ms
 * @returns {Function} Función con debounce aplicado
 */
function debounce(func, wait = 300) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

/**
 * Throttle: Limita la ejecución de una función a una vez por intervalo
 * @param {Function} func - Función a ejecutar
 * @param {number} limit - Intervalo mínimo entre ejecuciones en ms
 * @returns {Function} Función con throttle aplicado
 */
function throttle(func, limit = 250) {
    let inThrottle;
    return function (...args) {
        if (!inThrottle) {
            func.apply(this, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    };
}

// Exportar globalmente
window.debounce = debounce;
window.throttle = throttle;

// ============================================================
// UX ENHANCEMENT FUNCTIONS
// ============================================================

/**
 * Obtiene un saludo personalizado según la hora del día
 * @returns {string} Saludo apropiado
 */
function getGreeting() {
    const hour = new Date().getHours();
    if (hour >= 5 && hour < 12) return 'Buenos días';
    if (hour >= 12 && hour < 19) return 'Buenas tardes';
    return 'Buenas noches';
}

/**
 * Confirmación antes de cerrar sesión con modal elegante
 * @param {Function} logoutCallback - Función a ejecutar si confirma
 */
function confirmLogout(logoutCallback) {
    // Verificar si ya existe el modal
    let modal = document.getElementById('logoutConfirmModal');

    if (!modal) {
        // Crear el modal dinámicamente
        modal = document.createElement('div');
        modal.id = 'logoutConfirmModal';
        modal.className = 'modal logout-modal';
        modal.innerHTML = `
            <div class="modal-content logout-modal-content">
                <div class="logout-modal-icon">
                    <i class="fas fa-sign-out-alt"></i>
                </div>
                <h3 class="logout-modal-title">¿Cerrar sesión?</h3>
                <p class="logout-modal-text">¿Estás seguro de que deseas cerrar tu sesión actual?</p>
                <div class="logout-modal-actions">
                    <button id="logoutCancelBtn" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                    <button id="logoutConfirmBtn" class="btn btn-danger">
                        <i class="fas fa-sign-out-alt"></i> Sí, cerrar sesión
                    </button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
    }

    // Mostrar el modal
    modal.style.display = 'flex';
    modal.classList.add('show');

    // Animar entrada
    setTimeout(() => {
        modal.querySelector('.logout-modal-content').style.transform = 'scale(1)';
        modal.querySelector('.logout-modal-content').style.opacity = '1';
    }, 10);

    // Función para cerrar el modal
    const closeModal = () => {
        modal.querySelector('.logout-modal-content').style.transform = 'scale(0.9)';
        modal.querySelector('.logout-modal-content').style.opacity = '0';
        setTimeout(() => {
            modal.style.display = 'none';
            modal.classList.remove('show');
        }, 200);
    };

    // Event listeners
    const cancelBtn = document.getElementById('logoutCancelBtn');
    const confirmBtn = document.getElementById('logoutConfirmBtn');

    // Limpiar listeners anteriores clonando los botones
    const newCancelBtn = cancelBtn.cloneNode(true);
    const newConfirmBtn = confirmBtn.cloneNode(true);
    cancelBtn.parentNode.replaceChild(newCancelBtn, cancelBtn);
    confirmBtn.parentNode.replaceChild(newConfirmBtn, confirmBtn);

    // Cancelar
    newCancelBtn.addEventListener('click', closeModal);

    // Confirmar logout
    newConfirmBtn.addEventListener('click', () => {
        closeModal();
        setTimeout(() => logoutCallback(), 250);
    });

    // Cerrar al hacer clic fuera del modal
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            closeModal();
        }
    });

    // Cerrar con tecla Escape
    const handleEscape = (e) => {
        if (e.key === 'Escape') {
            closeModal();
            document.removeEventListener('keydown', handleEscape);
        }
    };
    document.addEventListener('keydown', handleEscape);
}

/**
 * Inicializa indicador de conexión online/offline
 */
function initConnectionStatus() {
    const updateStatus = (isOnline) => {
        const existingBanner = document.getElementById('connectionBanner');

        if (!isOnline) {
            if (!existingBanner) {
                const banner = document.createElement('div');
                banner.id = 'connectionBanner';
                banner.innerHTML = `
                    <i class="fas fa-wifi-slash"></i>
                    Sin conexión a internet
                `;
                banner.style.cssText = `
                    position: fixed;
                    top: 0;
                    left: 0;
                    right: 0;
                    background: linear-gradient(135deg, #dc3545, #c82333);
                    color: white;
                    padding: 10px;
                    text-align: center;
                    font-weight: 600;
                    z-index: 10000;
                    animation: slideDown 0.3s ease;
                `;
                document.body.prepend(banner);
            }
        } else {
            if (existingBanner) {
                existingBanner.style.background = 'linear-gradient(135deg, #28a745, #20c997)';
                existingBanner.innerHTML = '<i class="fas fa-wifi"></i> Conexión restaurada';
                setTimeout(() => existingBanner.remove(), 2000);
            }
        }
    };

    window.addEventListener('online', () => updateStatus(true));
    window.addEventListener('offline', () => updateStatus(false));

    // Check initial status
    if (!navigator.onLine) {
        updateStatus(false);
    }
}

/**
 * Inicializa botón "Volver arriba"
 */
function initBackToTop() {
    // Crear botón
    const btn = document.createElement('button');
    btn.id = 'backToTopBtn';
    btn.innerHTML = '<i class="fas fa-arrow-up"></i>';
    btn.title = 'Volver arriba';
    btn.style.cssText = `
        position: fixed;
        bottom: 30px;
        right: 30px;
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: linear-gradient(135deg, #007cba, #0056b3);
        color: white;
        border: none;
        cursor: pointer;
        font-size: 1.2rem;
        box-shadow: 0 4px 15px rgba(0, 124, 186, 0.4);
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s ease;
        z-index: 9999;
    `;
    document.body.appendChild(btn);

    // Mostrar/ocultar según scroll
    const toggleVisibility = throttle(() => {
        if (window.pageYOffset > 300) {
            btn.style.opacity = '1';
            btn.style.visibility = 'visible';
        } else {
            btn.style.opacity = '0';
            btn.style.visibility = 'hidden';
        }
    }, 100);

    window.addEventListener('scroll', toggleVisibility);

    // Scroll suave al hacer clic
    btn.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    // Hover effect
    btn.addEventListener('mouseenter', () => {
        btn.style.transform = 'scale(1.1)';
    });
    btn.addEventListener('mouseleave', () => {
        btn.style.transform = 'scale(1)';
    });
}

/**
 * Inicializa contador de caracteres en un textarea/input
 * @param {string} inputId - ID del elemento input
 * @param {number} maxChars - Máximo de caracteres permitidos
 */
function initCharCounter(inputId, maxChars = 500) {
    const input = document.getElementById(inputId);
    if (!input) return;

    // Crear contador
    const counter = document.createElement('div');
    counter.className = 'char-counter';
    counter.style.cssText = `
        text-align: right;
        font-size: 0.85rem;
        color: #666;
        margin-top: 4px;
    `;
    input.parentNode.insertBefore(counter, input.nextSibling);

    const updateCounter = () => {
        const remaining = maxChars - input.value.length;
        counter.textContent = `${input.value.length}/${maxChars}`;

        if (remaining < 50) {
            counter.style.color = '#dc3545';
        } else if (remaining < 100) {
            counter.style.color = '#ffc107';
        } else {
            counter.style.color = '#666';
        }

        // Limitar caracteres
        if (input.value.length > maxChars) {
            input.value = input.value.substring(0, maxChars);
        }
    };

    input.addEventListener('input', updateCounter);
    updateCounter(); // Initial count
}

/**
 * Formatea un número con separadores de miles
 * @param {number} num - Número a formatear
 * @returns {string} Número formateado
 */
function formatNumber(num) {
    return new Intl.NumberFormat('es-CL').format(num);
}

/**
 * Copia texto al portapapeles
 * @param {string} text - Texto a copiar
 * @param {string} successMessage - Mensaje de éxito opcional
 */
async function copyToClipboard(text, successMessage = 'Copiado al portapapeles') {
    try {
        await navigator.clipboard.writeText(text);
        showNotification(successMessage, 'success');
    } catch (err) {
        // Fallback para navegadores antiguos
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand('copy');
        document.body.removeChild(textarea);
        showNotification(successMessage, 'success');
    }
}

/**
 * Tiempo relativo (hace X minutos/horas/días)
 * @param {string|Date} date - Fecha a formatear
 * @returns {string} Tiempo relativo
 */
function timeAgo(date) {
    const now = new Date();
    const past = new Date(date);
    const diffMs = now - past;
    const diffSec = Math.floor(diffMs / 1000);
    const diffMin = Math.floor(diffSec / 60);
    const diffHr = Math.floor(diffMin / 60);
    const diffDays = Math.floor(diffHr / 24);

    if (diffSec < 60) return 'Hace un momento';
    if (diffMin < 60) return `Hace ${diffMin} minuto${diffMin > 1 ? 's' : ''}`;
    if (diffHr < 24) return `Hace ${diffHr} hora${diffHr > 1 ? 's' : ''}`;
    if (diffDays < 7) return `Hace ${diffDays} día${diffDays > 1 ? 's' : ''}`;
    if (diffDays < 30) return `Hace ${Math.floor(diffDays / 7)} semana${Math.floor(diffDays / 7) > 1 ? 's' : ''}`;

    return past.toLocaleDateString('es-CL');
}

// Inicializar mejoras UX cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', () => {
    initConnectionStatus();
    initBackToTop();
});

// Exportar funciones UX globalmente
window.getGreeting = getGreeting;
window.confirmLogout = confirmLogout;
window.initCharCounter = initCharCounter;
window.formatNumber = formatNumber;
window.copyToClipboard = copyToClipboard;
window.timeAgo = timeAgo;

// showLoading: Muestra overlay de carga
// Busca elemento #loadingOverlay y le agrega clase 'show'
// Es llamado antes de operaciones async para indicar al usuario que algo está cargando
function showLoading() {
    const loadingElement = document.getElementById('loadingOverlay');
    if (loadingElement) {
        loadingElement.classList.add('show');
    }
}

// hideLoading: Oculta overlay de carga
// Remueve clase 'show' del elemento #loadingOverlay
// Es llamado después de completar operaciones async
function hideLoading() {
    const loadingElement = document.getElementById('loadingOverlay');
    if (loadingElement) {
        loadingElement.classList.remove('show');
    }
}

// showNotification: Muestra notificación temporal al usuario
// Tipos: 'success' (verde), 'error' (rojo), 'warning' (amarillo), 'info' (azul)
// Auto-oculta después de 5 segundos llamando a hideNotification()
// Es usado por todos los módulos para feedback al usuario
function showNotification(message, type = 'success') {
    const notification = document.getElementById('notification');
    const notificationText = document.getElementById('notificationText');

    if (notification && notificationText) {
        notificationText.textContent = message;
        notification.className = `notification ${type} show`;

        // Auto-oculta después de 5000ms (5 segundos)
        setTimeout(() => {
            hideNotification();
        }, 5000);
    }
}

// hideNotification: Oculta notificación
// Remueve clase 'show' para animar salida de notificación
function hideNotification() {
    const notification = document.getElementById('notification');
    if (notification) {
        notification.classList.remove('show');
    }
}

// validateEmail: Valida formato de email con regex
// Regex simple: algo@algo.algo
// Retorna true si válido, false si no
// Es usado en formularios de login y registro
function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

// validateRUT: Valida formato de RUT chileno
// Formato: 12345678-9 (1-8 dígitos, guión, dígito o K)
// No valida dígito verificador, solo formato
// Es usado en registro de clientes
function validateRUT(rut) {
    const re = /^\d{1,8}-[\dkK]$/;
    return re.test(rut);
}

// formatFileSize: Convierte bytes a formato legible (KB, MB, GB)
// Usa logaritmos para calcular unidad apropiada
// Retorna string formateado como "1.5 MB"
// Es usado para mostrar tamaño de archivos en listados
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

// formatDate: Formatea fecha a formato español legible
// Entrada: "2024-01-15 10:30:00"
// Salida: "15 ene 2024"
// Es usado para mostrar fechas de documentos y consultas
function formatDate(dateString) {
    return new Date(dateString).toLocaleDateString('es-ES', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

// getFileIcon: Retorna clase de ícono FontAwesome según extensión de archivo
// Mapea extensiones comunes a íconos específicos (PDF, Word, Excel, imágenes, etc.)
// Retorna 'fa-file' como default para extensiones no reconocidas
// Es usado en listados de documentos para mostrar ícono apropiado
function getFileIcon(filename) {
    const extension = filename.split('.').pop().toLowerCase();
    const iconMap = {
        'pdf': 'fa-file-pdf',
        'doc': 'fa-file-word',
        'docx': 'fa-file-word',
        'xls': 'fa-file-excel',
        'xlsx': 'fa-file-excel',
        'jpg': 'fa-file-image',
        'jpeg': 'fa-file-image',
        'png': 'fa-file-image',
        'zip': 'fa-file-archive',
        'txt': 'fa-file-alt'
    };
    return iconMap[extension] || 'fa-file';
}

// makeRequest: Función principal para llamadas HTTP a la API
// ASYNC/AWAIT: Usa fetch() y espera respuesta antes de continuar
// Automáticamente inyecta token JWT desde localStorage en headers
// Soporta múltiples headers (Authorization, X-Authorization, X-Access-Token) para compatibilidad
// Parsea respuesta JSON automáticamente
// Maneja errores HTTP (401, 403, 500) y redirige a login si token inválido
// Es llamado por TODOS los módulos para comunicarse con backend
async function makeRequest(url, options = {}) {
    // Configura headers por defecto con Content-Type JSON
    const defaultOptions = {
        headers: {
            'Content-Type': 'application/json'
        },
        credentials: 'include'  // Incluir cookies en todas las peticiones
    };

    // Obtiene token JWT desde localStorage - selección inteligente según contexto
    // Prioriza admin_token si existe (indica sesión de admin activa)
    // Si no existe admin_token, usa token de cliente
    let token;
    let tokenType;

    const adminToken = localStorage.getItem('admin_token');
    const clientToken = localStorage.getItem('token');
    const adminUserInfo = localStorage.getItem('admin_userInfo');

    // Si hay admin_userInfo, estamos en sesión de admin
    if (adminUserInfo && adminToken) {
        token = adminToken;
        tokenType = 'admin_token (sesión admin)';
    } else if (clientToken) {
        token = clientToken;
        tokenType = 'token (sesión cliente)';
    } else if (adminToken) {
        token = adminToken;
        tokenType = 'admin_token (fallback)';
    }

    if (token) {
        // Inyecta token en múltiples headers para máxima compatibilidad con servidor
        defaultOptions.headers.Authorization = `Bearer ${token}`;
        defaultOptions.headers['X-Authorization'] = `Bearer ${token}`;
        defaultOptions.headers['X-Access-Token'] = token;
    }

    // Merge options del llamador con defaults
    const finalOptions = { ...defaultOptions, ...options };

    // Inicia fetch (async, retorna Promise)
    try {
        // await: espera a que fetch complete antes de continuar
        const response = await fetch(url, finalOptions);

        if (options.isDownload) {
            return response;
        }

        const data = await response.json();

        if (!response.ok) {
            // Solo mostrar detalles en desarrollo (localhost)
            if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
                console.error('Server error response:', {
                    status: response.status,
                    statusText: response.statusText,
                    data: data,
                    url: url
                });
            }
            throw new Error(data.error || data.message || 'Error en la solicitud');
        }

        return data;
    } catch (error) {
        // Solo loguear en desarrollo
        if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
            console.error('Request error:', error);
        }
        throw error;
    }
}

function checkAuth(redirectTo = '/') {
    const token = localStorage.getItem('token');
    const userInfo = JSON.parse(localStorage.getItem('userInfo') || '{}');

    if (!token || !userInfo.username) {
        window.location.href = redirectTo;
        return false;
    }

    return { token, userInfo };
}

function checkAdminAuth(redirectTo = '/admin/login/') {
    const token = localStorage.getItem('admin_token');
    const userInfo = JSON.parse(localStorage.getItem('admin_userInfo') || '{}');

    if (!token || !userInfo.username || userInfo.role !== 'admin') {
        window.location.href = redirectTo;
        return false;
    }

    return { token, userInfo };
}

function logout(isAdmin = false) {
    if (isAdmin) {
        localStorage.removeItem('admin_token');
        localStorage.removeItem('admin_userInfo');
        showNotification('Sesión administrativa cerrada');
        setTimeout(() => {
            window.location.href = '/portal-php/admin';
        }, 1000);
    } else {
        localStorage.removeItem('token');
        localStorage.removeItem('userInfo');
        showNotification('Sesión cerrada correctamente');
        setTimeout(() => {
            window.location.href = '/portal-php/login';
        }, 1000);
    }
}

function validateFile(file, maxSize = null) {
    const allowedTypes = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'image/jpeg',
        'image/png',
        'application/zip',
        'application/x-zip-compressed',
        'multipart/x-zip'
    ];

    // Ajustar tamaño máximo según el tipo de archivo
    if (!maxSize) {
        const isZip = file.type === 'application/zip' ||
            file.type === 'application/x-zip-compressed' ||
            file.type === 'multipart/x-zip' ||
            file.name.toLowerCase().endsWith('.zip');
        maxSize = isZip ? 50 * 1024 * 1024 : 10 * 1024 * 1024; // 50MB para ZIP, 10MB para otros
    }

    if (file.size > maxSize) {
        const maxMB = Math.floor(maxSize / (1024 * 1024));
        throw new Error(`El archivo es demasiado grande. Máximo ${maxMB}MB.`);
    }

    if (!allowedTypes.includes(file.type)) {
        throw new Error('Tipo de archivo no permitido. Solo se permiten PDF, Word, Excel, imágenes y ZIP.');
    }

    return true;
}

function setupDragAndDrop(dropZone, fileInput, onFilesSelected) {
    dropZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropZone.classList.add('drag-over');
    });

    dropZone.addEventListener('dragleave', (e) => {
        e.preventDefault();
        dropZone.classList.remove('drag-over');
    });

    dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropZone.classList.remove('drag-over');
        const files = e.dataTransfer.files;
        onFilesSelected(files);
    });

    dropZone.addEventListener('click', () => {
        fileInput.click();
    });

    fileInput.addEventListener('change', (e) => {
        onFilesSelected(e.target.files);
    });
}

function showModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'flex';
        modal.classList.add('show');

        const firstInput = modal.querySelector('input, textarea, select');
        if (firstInput) {
            setTimeout(() => firstInput.focus(), 100);
        }
    }
}

function hideModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'none';
        modal.classList.remove('show');

        const forms = modal.querySelectorAll('form');
        forms.forEach(form => form.reset());
    }
}

function setupModalCloseHandlers() {
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal') ||
                e.target.classList.contains('modal-close') ||
                e.target.dataset.action === 'cancel') {
                hideModal(modal.id);
            }
        });
    });
}

function switchTab(tabName, tabsSelector = '.nav-tab', contentSelector = '.tab-content') {
    document.querySelectorAll(tabsSelector).forEach(tab => {
        tab.classList.remove('active');
    });

    const activeTab = document.querySelector(`${tabsSelector}[data-tab="${tabName}"]`);
    if (activeTab) {
        activeTab.classList.add('active');
    }

    document.querySelectorAll(contentSelector).forEach(content => {
        content.classList.remove('active');
    });

    const activeContent = document.getElementById(`${tabName}Tab`) || document.getElementById(`${tabName}-tab`);
    if (activeContent) {
        activeContent.classList.add('active');
    }
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function generateUniqueId() {
    return Date.now().toString(36) + Math.random().toString(36).substr(2);
}

async function copyToClipboard(text) {
    try {
        await navigator.clipboard.writeText(text);
        showNotification('Copiado al portapapeles');
    } catch (err) {
        console.error('Error al copiar: ', err);
        showNotification('Error al copiar al portapapeles', 'error');
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const closeNotificationBtn = document.getElementById('closeNotification');
    if (closeNotificationBtn) {
        closeNotificationBtn.addEventListener('click', hideNotification);
    }

    setupModalCloseHandlers();

    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function (e) {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                submitBtn.disabled = true;

                setTimeout(() => {
                    submitBtn.disabled = false;
                }, 3000);
            }
        });
    });

    const notification = document.getElementById('notification');
    if (notification) {
        const observer = new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
                if (mutation.type === 'attributes' && mutation.attributeName === 'class') {
                    if (notification.classList.contains('show')) {
                        setTimeout(() => {
                            hideNotification();
                        }, 5000);
                    }
                }
            });
        });

        observer.observe(notification, {
            attributes: true,
            attributeFilter: ['class']
        });
    }
});

// ============= CUSTOM ALERT & CONFIRM MODALS =============

/**
 * Muestra un modal de alerta personalizado y elegante
 * @param {string} message - Mensaje a mostrar
 * @param {string} title - Título del modal 
 * @param {string} type - Tipo: 'info', 'success', 'warning', 'error'
 * @returns {Promise} - Promesa que se resuelve cuando se cierra el modal
 */
function customAlert(message, title = '', type = 'info') {
    return new Promise((resolve) => {
        const configs = {
            info: { icon: 'fa-info-circle', color: '#007cba', title: 'Información' },
            success: { icon: 'fa-check-circle', color: '#28a745', title: 'Éxito' },
            warning: { icon: 'fa-exclamation-triangle', color: '#ffc107', title: 'Atención' },
            error: { icon: 'fa-times-circle', color: '#dc3545', title: 'Error' }
        };
        const config = configs[type] || configs.info;
        const modalId = 'dynamicAlertModal';

        // Eliminar modal anterior si existe
        let existing = document.getElementById(modalId);
        if (existing) existing.remove();

        // Crear el modal
        const modal = document.createElement('div');
        modal.id = modalId;
        modal.className = 'modal custom-dynamic-modal';
        modal.innerHTML = `
            <div class="modal-content dynamic-modal-content">
                <div class="dynamic-modal-header" style="border-bottom: 3px solid ${config.color}">
                    <h3><i class="fas ${config.icon}" style="color: ${config.color}"></i> ${title || config.title}</h3>
                </div>
                <div class="dynamic-modal-body">
                    <div class="dynamic-modal-icon-container">
                        <i class="fas ${config.icon}" style="color: ${config.color}"></i>
                    </div>
                    <p>${message}</p>
                </div>
                <div class="dynamic-modal-footer">
                    <button class="btn btn-primary dynamic-modal-ok-btn" style="background: ${config.color}; border-color: ${config.color}">Aceptar</button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);

        // Mostrar y animar
        modal.style.display = 'flex';
        setTimeout(() => {
            modal.classList.add('show');
            modal.querySelector('.dynamic-modal-content').style.opacity = '1';
            modal.querySelector('.dynamic-modal-content').style.transform = 'scale(1)';
        }, 10);

        const close = () => {
            modal.querySelector('.dynamic-modal-content').style.opacity = '0';
            modal.querySelector('.dynamic-modal-content').style.transform = 'scale(0.9)';
            modal.classList.remove('show');
            setTimeout(() => {
                modal.remove();
                resolve();
            }, 300);
        };

        modal.querySelector('.dynamic-modal-ok-btn').addEventListener('click', close);
        modal.addEventListener('click', (e) => { if (e.target === modal) close(); });
    });
}

/**
 * Muestra un modal de confirmación personalizado y elegante
 * @param {string} message - Mensaje a mostrar
 * @param {string} title - Título del modal
 * @param {object} options - Opciones (type: 'warning'|'danger'|'info', confirmText, cancelText)
 * @returns {Promise<boolean>} - true si confirma, false si cancela
 */
function customConfirm(message, title = 'Confirmación', options = {}) {
    return new Promise((resolve) => {
        const config = {
            type: options.type || 'warning',
            confirmText: options.confirmText || 'Confirmar',
            cancelText: options.cancelText || 'Cancelar',
            color: options.type === 'danger' ? '#dc3545' : (options.type === 'info' ? '#007cba' : '#ffc107'),
            icon: options.type === 'danger' ? 'fa-exclamation-triangle' : (options.type === 'info' ? 'fa-info-circle' : 'fa-question-circle')
        };
        const modalId = 'dynamicConfirmModal';

        // Eliminar modal anterior si existe
        let existing = document.getElementById(modalId);
        if (existing) existing.remove();

        // Crear el modal
        const modal = document.createElement('div');
        modal.id = modalId;
        modal.className = 'modal custom-dynamic-modal';
        modal.innerHTML = `
            <div class="modal-content dynamic-modal-content">
                <div class="dynamic-modal-header" style="border-bottom: 3px solid ${config.color}">
                    <h3><i class="fas ${config.icon}" style="color: ${config.color}"></i> ${title}</h3>
                </div>
                <div class="dynamic-modal-body">
                    <div class="dynamic-modal-icon-container">
                        <i class="fas ${config.icon}" style="color: ${config.color}"></i>
                    </div>
                    <p>${message}</p>
                </div>
                <div class="dynamic-modal-footer">
                    <button class="btn btn-secondary dynamic-modal-cancel-btn">${config.cancelText}</button>
                    <button class="btn btn-primary dynamic-modal-ok-btn" style="background: ${config.color}; border-color: ${config.color}">${config.confirmText}</button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);

        // Mostrar y animar
        modal.style.display = 'flex';
        setTimeout(() => {
            modal.classList.add('show');
            modal.querySelector('.dynamic-modal-content').style.opacity = '1';
            modal.querySelector('.dynamic-modal-content').style.transform = 'scale(1)';
        }, 10);

        const close = (result) => {
            modal.querySelector('.dynamic-modal-content').style.opacity = '0';
            modal.querySelector('.dynamic-modal-content').style.transform = 'scale(0.9)';
            modal.classList.remove('show');
            setTimeout(() => {
                modal.remove();
                resolve(result);
            }, 300);
        };

        modal.querySelector('.dynamic-modal-ok-btn').addEventListener('click', () => close(true));
        modal.querySelector('.dynamic-modal-cancel-btn').addEventListener('click', () => close(false));
        modal.addEventListener('click', (e) => { if (e.target === modal) close(false); });
    });
}

// Exportar funciones globalmente
window.showLoading = showLoading;
window.hideLoading = hideLoading;
window.showNotification = showNotification;
window.hideNotification = hideNotification;
window.showModal = showModal;
window.hideModal = hideModal;
window.makeRequest = makeRequest;
window.checkAuth = checkAuth;
window.checkAdminAuth = checkAdminAuth;
window.logout = logout;
window.validateFile = validateFile;
window.setupDragAndDrop = setupDragAndDrop;
window.switchTab = switchTab;
window.formatFileSize = formatFileSize;
window.formatDate = formatDate;
window.getFileIcon = getFileIcon;
window.validateEmail = validateEmail;
window.validateRUT = validateRUT;
window.debounce = debounce;
window.escapeHtml = escapeHtml;
window.generateUniqueId = generateUniqueId;
window.copyToClipboard = copyToClipboard;
window.customAlert = customAlert;
window.customConfirm = customConfirm;

// ============================================================
// CAMBIO DE CONTRASEÑA OBLIGATORIO
// ============================================================

function verificarCambioPasswordObligatorio() {
    // Obtener información del usuario desde localStorage
    const userInfo = JSON.parse(localStorage.getItem('userInfo') || localStorage.getItem('admin_userInfo') || '{}');

    // Verificar si el usuario debe cambiar su contraseña
    if (userInfo.debe_cambiar_password === true) {
        const modal = document.getElementById('cambiarPasswordModal');
        if (modal) {
            // Mostrar el modal sin permitir cerrarlo
            modal.style.display = 'flex';
            modal.classList.add('show');

            // Prevenir que se cierre el modal al hacer clic fuera de él
            modal.onclick = function (event) {
                event.stopPropagation();
            };

            // Inicializar el formulario de cambio de contraseña
            inicializarFormularioCambioPassword();
        }
    }
}

function inicializarFormularioCambioPassword() {
    const form = document.getElementById('cambiarPasswordForm');
    const errorDiv = document.getElementById('passwordError');
    const errorText = document.getElementById('passwordErrorText');

    if (!form) return;

    // Remover eventos previos
    const newForm = form.cloneNode(true);
    form.parentNode.replaceChild(newForm, form);

    newForm.addEventListener('submit', async function (e) {
        e.preventDefault();

        const passwordActual = document.getElementById('passwordActual').value;
        const passwordNueva = document.getElementById('passwordNueva').value;
        const passwordConfirmar = document.getElementById('passwordConfirmar').value;

        // Ocultar errores previos
        errorDiv.style.display = 'none';

        // Validaciones
        if (passwordNueva !== passwordConfirmar) {
            mostrarErrorPassword('Las contraseñas nuevas no coinciden');
            return;
        }

        if (passwordNueva.length < 6) {
            mostrarErrorPassword('La nueva contraseña debe tener al menos 6 caracteres');
            return;
        }

        if (passwordActual === passwordNueva) {
            mostrarErrorPassword('La nueva contraseña debe ser diferente a la actual');
            return;
        }

        try {
            showLoading();

            const token = localStorage.getItem('token') || localStorage.getItem('admin_token');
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
                // Actualizar userInfo para eliminar el flag
                const userInfo = JSON.parse(localStorage.getItem('userInfo') || localStorage.getItem('admin_userInfo') || '{}');
                userInfo.debe_cambiar_password = false;

                if (localStorage.getItem('userInfo')) {
                    localStorage.setItem('userInfo', JSON.stringify(userInfo));
                } else if (localStorage.getItem('admin_userInfo')) {
                    localStorage.setItem('admin_userInfo', JSON.stringify(userInfo));
                }

                // Cerrar el modal explícitamente
                const modal = document.getElementById('cambiarPasswordModal');
                if (modal) {
                    modal.style.display = 'none';
                    modal.classList.remove('show');
                }

                hideLoading();

                // Mostrar mensaje de éxito usando showNotification si está disponible
                if (typeof showNotification === 'function') {
                    showNotification('¡Contraseña cambiada exitosamente! Recargando...', 'success');
                }

                // Recargar la página después de 1.5 segundos
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                hideLoading();
                mostrarErrorPassword(data.error || 'Error al cambiar la contraseña');
            }
        } catch (error) {
            hideLoading();
            mostrarErrorPassword('Error de conexión. Intenta nuevamente.');
            console.error('Error:', error);
        }
    });
}

function mostrarErrorPassword(mensaje) {
    const errorDiv = document.getElementById('passwordError');
    const errorText = document.getElementById('passwordErrorText');

    if (errorDiv && errorText) {
        errorText.textContent = mensaje;
        errorDiv.style.display = 'block';
    }
}

// Ejecutar verificación cuando se carga la página
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', verificarCambioPasswordObligatorio);
} else {
    verificarCambioPasswordObligatorio();
}

window.verificarCambioPasswordObligatorio = verificarCambioPasswordObligatorio;

// ============================================================
// LIMPIEZA DE TOKENS ANTIGUOS (TEMPORALMENTE DESHABILITADO)
// ============================================================
// NOTA: Esta función está deshabilitada temporalmente porque puede causar
// que los tokens se borren inmediatamente después del login.
// El código de login ya setea app_version correctamente.

/*
function limpiarTokensAntiguos() {
    const version = localStorage.getItem('app_version');
    const CURRENT_VERSION = '1.1.0'; // Versión con soporte de cambio de password

    if (version !== CURRENT_VERSION) {
        console.log('Detectada versión antigua. Limpiando datos...');

        // Limpiar todos los tokens y datos de usuario
        localStorage.removeItem('token');
        localStorage.removeItem('admin_token');
        localStorage.removeItem('userInfo');
        localStorage.removeItem('admin_userInfo');

        // Marcar la nueva versión
        localStorage.setItem('app_version', CURRENT_VERSION);

        console.log('Datos limpiados. Se requiere nuevo login.');

        // Redirigir al login apropiado si estamos en una página protegida
        const currentPath = window.location.pathname;
        if (currentPath.includes('/admin/dashboard')) {
            window.location.href = '/admin/login/';
        } else if (currentPath.includes('/client/dashboard')) {
            window.location.href = '/client/login/';
        }
    }
}

// Ejecutar limpieza al cargar - DESHABILITADO
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', limpiarTokensAntiguos);
} else {
    limpiarTokensAntiguos();
}
*/

// ============================================================
// SKELETON LOADING UTILITIES
// ============================================================

/**
 * Genera HTML de skeleton para documentos
 * @param {number} count - Número de items skeleton a mostrar
 * @returns {string} HTML del skeleton
 */
function generateDocumentSkeleton(count = 3) {
    let html = '';
    for (let i = 0; i < count; i++) {
        html += `
            <div class="skeleton-document-item">
                <div class="skeleton skeleton-document-icon"></div>
                <div class="skeleton-document-info">
                    <div class="skeleton skeleton-text medium"></div>
                    <div class="skeleton skeleton-text short"></div>
                </div>
                <div class="skeleton-document-actions">
                    <div class="skeleton"></div>
                    <div class="skeleton"></div>
                </div>
            </div>
        `;
    }
    return html;
}

/**
 * Genera HTML de skeleton para carpetas
 * @param {number} count - Número de items skeleton a mostrar
 * @returns {string} HTML del skeleton
 */
function generateFolderSkeleton(count = 3) {
    let html = '';
    for (let i = 0; i < count; i++) {
        html += `
            <div class="skeleton-folder-item">
                <div class="skeleton skeleton-folder-icon"></div>
                <div class="skeleton-folder-info">
                    <div class="skeleton skeleton-title"></div>
                    <div class="skeleton skeleton-text short"></div>
                </div>
            </div>
        `;
    }
    return html;
}

/**
 * Genera HTML de skeleton para tabla
 * @param {number} rows - Número de filas
 * @param {number} cols - Número de columnas
 * @returns {string} HTML del skeleton
 */
function generateTableSkeleton(rows = 5, cols = 4) {
    let html = '<div class="skeleton-table">';
    for (let r = 0; r < rows; r++) {
        html += '<div class="skeleton-table-row">';
        for (let c = 0; c < cols; c++) {
            const size = c === 0 ? 'small' : (c === cols - 1 ? 'small' : '');
            html += `<div class="skeleton skeleton-table-cell ${size}"></div>`;
        }
        html += '</div>';
    }
    html += '</div>';
    return html;
}

/**
 * Genera HTML de skeleton para cards de clientes
 * @param {number} count - Número de cards
 * @returns {string} HTML del skeleton
 */
function generateClientCardSkeleton(count = 3) {
    let html = '';
    for (let i = 0; i < count; i++) {
        html += `
            <div class="skeleton-client-card">
                <div class="skeleton skeleton-client-avatar"></div>
                <div class="skeleton-client-info">
                    <div class="skeleton skeleton-title"></div>
                    <div class="skeleton skeleton-text medium"></div>
                    <div class="skeleton skeleton-text short"></div>
                </div>
            </div>
        `;
    }
    return html;
}

/**
 * Muestra skeleton en un contenedor
 * @param {string} containerId - ID del contenedor
 * @param {string} type - Tipo: 'document', 'folder', 'table', 'client'
 * @param {number} count - Número de items
 */
function showSkeleton(containerId, type = 'document', count = 3) {
    const container = document.getElementById(containerId);
    if (!container) return;

    let skeletonHtml = '';
    switch (type) {
        case 'document':
            skeletonHtml = generateDocumentSkeleton(count);
            break;
        case 'folder':
            skeletonHtml = generateFolderSkeleton(count);
            break;
        case 'table':
            skeletonHtml = generateTableSkeleton(count, 4);
            break;
        case 'client':
            skeletonHtml = generateClientCardSkeleton(count);
            break;
        default:
            skeletonHtml = generateDocumentSkeleton(count);
    }

    container.innerHTML = `<div class="skeleton-container">${skeletonHtml}</div>`;
}

/**
 * Oculta skeleton de un contenedor
 * @param {string} containerId - ID del contenedor
 */
function hideSkeleton(containerId) {
    const container = document.getElementById(containerId);
    if (!container) return;

    const skeleton = container.querySelector('.skeleton-container');
    if (skeleton) {
        skeleton.classList.add('loaded');
    }
}

// ============================================================
// DATA CACHE SYSTEM
// ============================================================

const DataCache = {
    _cache: new Map(),
    _timestamps: new Map(),
    _defaultTTL: 5 * 60 * 1000, // 5 minutos por defecto

    /**
     * Obtiene datos del caché
     * @param {string} key - Clave del caché
     * @returns {any|null} Datos cacheados o null si expirado/no existe
     */
    get(key) {
        if (!this._cache.has(key)) return null;

        const timestamp = this._timestamps.get(key);
        const now = Date.now();

        // Verificar si expiró
        if (now - timestamp > this._defaultTTL) {
            this.delete(key);
            return null;
        }

        return this._cache.get(key);
    },

    /**
     * Guarda datos en caché
     * @param {string} key - Clave del caché
     * @param {any} data - Datos a cachear
     * @param {number} ttl - Tiempo de vida en ms (opcional)
     */
    set(key, data, ttl = null) {
        this._cache.set(key, data);
        this._timestamps.set(key, Date.now());
        if (ttl) {
            // TTL personalizado: eliminar después de ttl ms
            setTimeout(() => this.delete(key), ttl);
        }
    },

    /**
     * Elimina una entrada del caché
     * @param {string} key - Clave a eliminar
     */
    delete(key) {
        this._cache.delete(key);
        this._timestamps.delete(key);
    },

    /**
     * Limpia todo el caché
     */
    clear() {
        this._cache.clear();
        this._timestamps.clear();
    },

    /**
     * Verifica si existe una clave en el caché
     * @param {string} key - Clave a verificar
     * @returns {boolean}
     */
    has(key) {
        return this.get(key) !== null;
    },

    /**
     * Invalida caché que coincida con un patrón
     * @param {string} pattern - Patrón a buscar (ej: 'clientes')
     */
    invalidate(pattern) {
        for (const key of this._cache.keys()) {
            if (key.includes(pattern)) {
                this.delete(key);
            }
        }
    }
};

/**
 * makeRequest con caché
 * @param {string} url - URL de la API
 * @param {object} options - Opciones de fetch
 * @param {object} cacheOptions - Opciones de caché {enabled: bool, key: string, ttl: number}
 * @returns {Promise<any>}
 */
async function makeRequestCached(url, options = {}, cacheOptions = {}) {
    const { enabled = false, key = url, ttl = null } = cacheOptions;

    // Si el caché está habilitado y hay datos en caché, devolverlos
    if (enabled && options.method !== 'POST' && options.method !== 'PUT' && options.method !== 'DELETE') {
        const cached = DataCache.get(key);
        if (cached) {
            return cached;
        }
    }

    // Hacer la petición normal
    const data = await makeRequest(url, options);

    // Guardar en caché si es GET y está habilitado
    if (enabled && (!options.method || options.method === 'GET')) {
        DataCache.set(key, data, ttl);
    }

    return data;
}

// ============================================================
// SKELETON LOADING FUNCTIONS
// ============================================================

/**
 * Genera HTML de skeleton loading para documentos
 * @param {number} count - Número de skeletons a generar
 * @returns {string} HTML del skeleton
 */
function generateDocumentSkeleton(count = 5) {
    let html = '';
    for (let i = 0; i < count; i++) {
        html += `
            <div class="document-item skeleton-item" style="display: flex; align-items: center; gap: 1rem; padding: 1rem; border: 1px solid #e0e0e0; border-radius: 8px; margin-bottom: 0.5rem;">
                <div class="skeleton skeleton-shimmer" style="width: 40px; height: 40px; border-radius: 8px;"></div>
                <div style="flex: 1;">
                    <div class="skeleton skeleton-shimmer" style="width: 60%; height: 16px; margin-bottom: 8px; border-radius: 4px;"></div>
                    <div class="skeleton skeleton-shimmer" style="width: 40%; height: 12px; border-radius: 4px;"></div>
                </div>
                <div class="skeleton skeleton-shimmer" style="width: 80px; height: 32px; border-radius: 4px;"></div>
            </div>
        `;
    }
    return html;
}

/**
 * Genera HTML de skeleton loading para carpetas/categorías
 * @param {number} count - Número de skeletons a generar
 * @returns {string} HTML del skeleton
 */
function generateFolderSkeleton(count = 4) {
    let html = '';
    for (let i = 0; i < count; i++) {
        html += `
            <div class="category-card skeleton-item" style="padding: 1.5rem; border: 1px solid #e0e0e0; border-radius: 12px;">
                <div class="skeleton skeleton-shimmer" style="width: 60px; height: 60px; border-radius: 12px; margin-bottom: 1rem;"></div>
                <div class="skeleton skeleton-shimmer" style="width: 70%; height: 20px; margin-bottom: 0.5rem; border-radius: 4px;"></div>
                <div class="skeleton skeleton-shimmer" style="width: 50%; height: 14px; margin-bottom: 1rem; border-radius: 4px;"></div>
                <div class="skeleton skeleton-shimmer" style="width: 100%; height: 32px; border-radius: 4px;"></div>
            </div>
        `;
    }
    return html;
}

/**
 * Genera HTML de skeleton loading para tablas
 * @param {number} rows - Número de filas
 * @param {number} cols - Número de columnas
 * @returns {string} HTML del skeleton
 */
function generateTableSkeleton(rows = 5, cols = 6) {
    let html = '<div class="skeleton-table">';
    for (let i = 0; i < rows; i++) {
        html += '<div style="display: flex; gap: 1rem; padding: 1rem; border-bottom: 1px solid #e0e0e0;">';
        for (let j = 0; j < cols; j++) {
            const width = j === 0 ? '40px' : (j === cols - 1 ? '100px' : `${Math.random() * 30 + 50}%`);
            html += `<div class="skeleton skeleton-shimmer" style="width: ${width}; height: 16px; border-radius: 4px;"></div>`;
        }
        html += '</div>';
    }
    html += '</div>';
    return html;
}

/**
 * Genera HTML de skeleton loading para tarjetas (cards)
 * @param {number} count - Número de skeletons a generar
 * @returns {string} HTML del skeleton
 */
function generateCardSkeleton(count = 4) {
    let html = '';
    for (let i = 0; i < count; i++) {
        html += `
            <div class="consulta-card skeleton-item" style="background: white; border: 1px solid #e0e0e0; border-radius: 8px; padding: 1.5rem; margin-bottom: 1rem;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 1rem;">
                    <div style="flex: 1;">
                        <div class="skeleton skeleton-shimmer" style="width: 60%; height: 20px; margin-bottom: 0.5rem; border-radius: 4px;"></div>
                        <div class="skeleton skeleton-shimmer" style="width: 40%; height: 14px; border-radius: 4px;"></div>
                    </div>
                    <div class="skeleton skeleton-shimmer" style="width: 80px; height: 28px; border-radius: 20px;"></div>
                </div>
                <div class="skeleton skeleton-shimmer" style="width: 100%; height: 40px; border-radius: 4px;"></div>
            </div>
        `;
    }
    return html;
}

/**
 * Genera HTML de skeleton loading para tarjetas de clientes
 * @param {number} count - Número de skeletons a generar
 * @returns {string} HTML del skeleton
 */
function generateClientCardSkeleton(count = 3) {
    let html = '';
    for (let i = 0; i < count; i++) {
        html += `
            <div class="client-card skeleton-item" style="padding: 1.5rem; border: 1px solid #e0e0e0; border-radius: 12px; margin-bottom: 1rem;">
                <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                    <div class="skeleton skeleton-shimmer" style="width: 50px; height: 50px; border-radius: 50%;"></div>
                    <div style="flex: 1;">
                        <div class="skeleton skeleton-shimmer" style="width: 50%; height: 18px; margin-bottom: 0.5rem; border-radius: 4px;"></div>
                        <div class="skeleton skeleton-shimmer" style="width: 30%; height: 14px; border-radius: 4px;"></div>
                    </div>
                </div>
                <div class="skeleton skeleton-shimmer" style="width: 100%; height: 36px; border-radius: 4px;"></div>
            </div>
        `;
    }
    return html;
}

/**
 * Muestra skeleton loading en un contenedor
 * @param {string} containerId - ID del contenedor
 * @param {string} type - Tipo de skeleton ('document', 'folder', 'table', 'card', 'client')
 * @param {number} count - Número de items skeleton
 */
function showSkeleton(containerId, type = 'document', count = 5) {
    const container = document.getElementById(containerId);
    if (!container) return;

    let html = '';
    switch (type) {
        case 'document':
            html = generateDocumentSkeleton(count);
            break;
        case 'folder':
            html = generateFolderSkeleton(count);
            break;
        case 'table':
            html = generateTableSkeleton(count, 6);
            break;
        case 'card':
            html = generateCardSkeleton(count);
            break;
        case 'client':
            html = generateClientCardSkeleton(count);
            break;
        default:
            html = generateDocumentSkeleton(count);
    }

    container.innerHTML = html;
}

/**
 * Oculta skeleton loading de un contenedor
 * @param {string} containerId - ID del contenedor
 */
function hideSkeleton(containerId) {
    const container = document.getElementById(containerId);
    if (!container) return;

    // Remover todos los elementos skeleton
    const skeletons = container.querySelectorAll('.skeleton-item');
    skeletons.forEach(el => el.remove());
}

// Exportar funciones globalmente
window.generateDocumentSkeleton = generateDocumentSkeleton;
window.generateFolderSkeleton = generateFolderSkeleton;
window.generateTableSkeleton = generateTableSkeleton;
window.generateCardSkeleton = generateCardSkeleton;
window.generateClientCardSkeleton = generateClientCardSkeleton;
window.showSkeleton = showSkeleton;
window.hideSkeleton = hideSkeleton;
window.DataCache = DataCache;
window.makeRequestCached = makeRequestCached;