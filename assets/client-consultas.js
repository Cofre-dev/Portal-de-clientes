// Funcionalidad de Consultas y Notificaciones para Clientes
// Este script se debe incluir en el dashboard del cliente

class ClienteConsultasManager {
    constructor(baseURL) {
        this.baseURL = baseURL;
        this.consultaActual = null;
        this.filtroActual = 'todas';
        this.init();
    }

    init() {
        this.bindEvents();
        this.cargarNotificaciones();
        // Actualizar notificaciones cada 30 segundos
        setInterval(() => this.cargarNotificaciones(), 30000);
    }

    bindEvents() {
        // Botón nueva consulta
        const nuevaConsultaBtn = document.getElementById('nuevaConsultaBtn');
        if (nuevaConsultaBtn) {
            nuevaConsultaBtn.addEventListener('click', () => this.mostrarModalNuevaConsulta());
        }

        // Formulario nueva consulta
        const nuevaConsultaForm = document.getElementById('nuevaConsultaForm');
        if (nuevaConsultaForm) {
            nuevaConsultaForm.addEventListener('submit', (e) => this.crearConsulta(e));
        }

        // Contador de caracteres
        const consultaMensaje = document.getElementById('consultaMensaje');
        if (consultaMensaje) {
            consultaMensaje.addEventListener('input', (e) => {
                document.getElementById('consultaMensajeCount').textContent = e.target.value.length;
            });
        }

        // Filtros de consulta
        document.getElementById('filtroTodasConsultas')?.addEventListener('click', () => this.filtrarConsultas('todas'));
        document.getElementById('filtroTecnicas')?.addEventListener('click', () => this.filtrarConsultas('tecnica'));
        document.getElementById('filtroUsabilidad')?.addEventListener('click', () => this.filtrarConsultas('usabilidad'));

        // Responder consulta
        const responderForm = document.getElementById('responderConsultaForm');
        if (responderForm) {
            responderForm.addEventListener('submit', (e) => this.responderConsulta(e));
        }

        // Botón de notificaciones
        document.getElementById('notificacionesClienteBtn')?.addEventListener('click', () => this.mostrarNotificaciones());

        // Marcar todas como leídas
        document.getElementById('marcarTodasLeidasClienteBtn')?.addEventListener('click', () => this.marcarTodasNotificacionesLeidas());

        // Cerrar modales con botón de cancelar
        document.querySelectorAll('.btn[data-action="cancel"]').forEach(btn => {
            btn.addEventListener('click', function() {
                const modal = this.closest('.modal');
                if (modal) {
                    modal.style.display = 'none';
                    modal.classList.remove('show');
                }
            });
        });

        // Cerrar modales con X
        document.querySelectorAll('.modal-close').forEach(closeBtn => {
            closeBtn.addEventListener('click', function() {
                const modal = this.closest('.modal');
                if (modal) {
                    modal.style.display = 'none';
                    modal.classList.remove('show');
                }
            });
        });
    }

    async cargarConsultas() {
        try {
            const response = await makeRequest(`${this.baseURL}/consultas`);
            if (response.success && response.data) {
                this.renderizarConsultas(response.data);
            }
        } catch (error) {
            console.error('Error cargando consultas:', error);
            showNotification('Error al cargar las consultas', 'error');
        }
    }

    renderizarConsultas(consultas) {
        const container = document.getElementById('consultasLista');
        if (!container) return;

        // Filtrar según el filtro actual
        let consultasFiltradas = consultas;
        if (this.filtroActual !== 'todas') {
            consultasFiltradas = consultas.filter(c => c.tipo === this.filtroActual);
        }

        if (consultasFiltradas.length === 0) {
            container.innerHTML = `
                <div style="text-align: center; padding: 3rem; color: #666;">
                    <i class="fas fa-comments" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                    <p>No hay consultas ${this.filtroActual !== 'todas' ? 'de tipo ' + this.filtroActual : ''}</p>
                </div>
            `;
            return;
        }

        container.innerHTML = consultasFiltradas.map(consulta => {
            const estadoBadge = this.getEstadoBadge(consulta.estado);
            const tipoBadge = consulta.tipo === 'tecnica'
                ? '<span class="badge" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 0.4rem 0.8rem; border-radius: 20px; font-weight: 600; font-size: 0.85rem; box-shadow: 0 2px 4px rgba(102, 126, 234, 0.3);"><i class="fas fa-code"></i> Técnica</span>'
                : '<span class="badge" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; padding: 0.4rem 0.8rem; border-radius: 20px; font-weight: 600; font-size: 0.85rem; box-shadow: 0 2px 4px rgba(245, 87, 108, 0.3);"><i class="fas fa-lightbulb"></i> Usabilidad</span>';

            return `
                <div class="consulta-card" data-consulta-id="${consulta.id}" style="background: white; border: 1px solid #ddd; border-radius: 8px; padding: 1.5rem; margin-bottom: 1rem; cursor: pointer; transition: all 0.3s;">
                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 0.5rem;">
                        <h4 style="margin: 0; color: #333; flex: 1;">${consulta.asunto}</h4>
                        <div style="display: flex; gap: 0.5rem;">
                            ${tipoBadge}
                            ${estadoBadge}
                        </div>
                    </div>
                    <p style="color: #666; margin: 0.5rem 0; font-size: 0.9rem;">${consulta.mensaje.substring(0, 150)}${consulta.mensaje.length > 150 ? '...' : ''}</p>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1rem; font-size: 0.85rem; color: #999;">
                        <span><i class="fas fa-calendar"></i> ${formatDate(consulta.fecha)}</span>
                        <span><i class="fas fa-comments"></i> Ver detalles</span>
                    </div>
                </div>
            `;
        }).join('');

        // Agregar event listeners después de renderizar
        container.querySelectorAll('.consulta-card').forEach(card => {
            card.addEventListener('click', () => {
                const consultaId = parseInt(card.dataset.consultaId);
                this.verConsulta(consultaId);
            });
        });
    }

    getEstadoBadge(estado) {
        const badges = {
            'pendiente': '<span class="badge" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); color: white; padding: 0.4rem 0.8rem; border-radius: 20px; font-weight: 600; font-size: 0.85rem; box-shadow: 0 2px 4px rgba(250, 112, 154, 0.3);"><i class="fas fa-clock"></i> Pendiente</span>',
            'en_proceso': '<span class="badge" style="background: linear-gradient(135deg, #30cfd0 0%, #330867 100%); color: white; padding: 0.4rem 0.8rem; border-radius: 20px; font-weight: 600; font-size: 0.85rem; box-shadow: 0 2px 4px rgba(48, 207, 208, 0.3);"><i class="fas fa-spinner"></i> En Proceso</span>',
            'resuelto': '<span class="badge" style="background: linear-gradient(135deg, #0ba360 0%, #3cba92 100%); color: white; padding: 0.4rem 0.8rem; border-radius: 20px; font-weight: 600; font-size: 0.85rem; box-shadow: 0 2px 4px rgba(11, 163, 96, 0.3);"><i class="fas fa-check-circle"></i> Resuelto</span>'
        };
        return badges[estado] || badges['pendiente'];
    }

    mostrarModalNuevaConsulta() {
        const modal = document.getElementById('nuevaConsultaModal');
        if (modal) {
            modal.style.display = 'flex';
            modal.classList.add('show');
            document.getElementById('nuevaConsultaForm').reset();
            document.getElementById('consultaMensajeCount').textContent = '0';
        }
    }

    async crearConsulta(event) {
        event.preventDefault();

        const tipo = document.getElementById('consultaTipo').value;
        const asunto = document.getElementById('consultaAsunto').value.trim();
        const mensaje = document.getElementById('consultaMensaje').value.trim();

        if (!asunto || !mensaje) {
            showNotification('Completa todos los campos', 'error');
            return;
        }

        try {
            showLoading();
            const response = await makeRequest(`${this.baseURL}/consultas/crear`, {
                method: 'POST',
                body: JSON.stringify({ tipo, asunto, mensaje })
            });

            if (response.success) {
                showNotification('Consulta enviada exitosamente', 'success');
                document.getElementById('nuevaConsultaModal').style.display = 'none';
                this.cargarConsultas();
            }
        } catch (error) {
            console.error('Error creando consulta:', error);
            showNotification('Error al enviar la consulta: ' + error.message, 'error');
        } finally {
            hideLoading();
        }
    }

    async verConsulta(consultaId) {
        try {
            showLoading();

            // Cargar detalles de la consulta
            const response = await makeRequest(`${this.baseURL}/consultas`);
            const consulta = response.data.find(c => c.id === consultaId);

            if (!consulta) {
                showNotification('Consulta no encontrada', 'error');
                return;
            }

            this.consultaActual = consulta;

            // Cargar mensajes
            const mensajesResponse = await makeRequest(`${this.baseURL}/consultas/${consultaId}/mensajes`);

            // Mostrar modal
            document.getElementById('consultaDetalleAsunto').textContent = consulta.asunto;
            document.getElementById('consultaDetalleTipo').textContent = consulta.tipo === 'tecnica' ? 'Consulta Técnica' : 'Consulta de Usabilidad';
            document.getElementById('consultaDetalleEstado').innerHTML = this.getEstadoBadge(consulta.estado);
            document.getElementById('consultaDetalleFecha').textContent = formatDate(consulta.fecha);
            document.getElementById('consultaDetalleMensaje').textContent = consulta.mensaje;

            // Renderizar mensajes
            this.renderizarMensajes(mensajesResponse.data || []);

            document.getElementById('verConsultaModal').style.display = 'flex';
            document.getElementById('verConsultaModal').classList.add('show');

        } catch (error) {
            console.error('Error cargando consulta:', error);
            showNotification('Error al cargar la consulta', 'error');
        } finally {
            hideLoading();
        }
    }

    renderizarMensajes(mensajes) {
        const container = document.getElementById('consultaMensajes');
        if (!container) return;

        if (mensajes.length === 0) {
            container.innerHTML = '<p style="text-align: center; color: #999; padding: 2rem;">Aún no hay respuestas</p>';
            return;
        }

        container.innerHTML = mensajes.map(mensaje => {
            const esAdmin = mensaje.es_admin || mensaje.user_role === 'admin';
            const backgroundColor = esAdmin ? '#e3f2fd' : '#f8f9fa';
            const borderColor = esAdmin ? '#2196f3' : '#6c757d';
            const icon = esAdmin ? 'fa-user-shield' : 'fa-user';

            return `
                <div style="margin-bottom: 1rem; padding: 1rem; background: ${backgroundColor}; border-left: 4px solid ${borderColor}; border-radius: 4px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                        <strong style="color: #333;">
                            <i class="fas ${icon}"></i> ${esAdmin ? 'Administrador' : 'Tú'}
                        </strong>
                        <small style="color: #999;">${formatDate(mensaje.fecha)}</small>
                    </div>
                    <p style="margin: 0; color: #555;">${mensaje.mensaje}</p>
                </div>
            `;
        }).join('');

        // Scroll al último mensaje
        container.scrollTop = container.scrollHeight;
    }

    async responderConsulta(event) {
        event.preventDefault();

        if (!this.consultaActual) return;

        const mensaje = document.getElementById('respuestaMensaje').value.trim();

        if (!mensaje) {
            showNotification('Escribe un mensaje', 'error');
            return;
        }

        try {
            showLoading();
            const response = await makeRequest(`${this.baseURL}/consultas/${this.consultaActual.id}/mensajes`, {
                method: 'POST',
                body: JSON.stringify({ mensaje })
            });

            if (response.success) {
                showNotification('Respuesta enviada', 'success');
                document.getElementById('respuestaMensaje').value = '';
                this.verConsulta(this.consultaActual.id);
                this.cargarConsultas();
            }
        } catch (error) {
            console.error('Error enviando respuesta:', error);
            showNotification('Error al enviar la respuesta: ' + error.message, 'error');
        } finally {
            hideLoading();
        }
    }

    filtrarConsultas(tipo) {
        this.filtroActual = tipo;

        // Actualizar botones
        document.querySelectorAll('#filtroTodasConsultas, #filtroTecnicas, #filtroUsabilidad').forEach(btn => {
            btn.style.background = '';
            btn.style.color = '';
        });

        const btnActivo = tipo === 'todas' ? document.getElementById('filtroTodasConsultas')
            : tipo === 'tecnica' ? document.getElementById('filtroTecnicas')
            : document.getElementById('filtroUsabilidad');

        if (btnActivo) {
            btnActivo.style.background = 'var(--primary-color)';
            btnActivo.style.color = 'white';
        }

        this.cargarConsultas();
    }

    closeConsultaModal() {
        document.getElementById('verConsultaModal').style.display = 'none';
        document.getElementById('verConsultaModal').classList.remove('show');
        this.consultaActual = null;
    }

    // NOTIFICACIONES
    async cargarNotificaciones() {
        try {
            const response = await makeRequest(`${this.baseURL}/notificaciones/count`);
            if (response.success) {
                this.actualizarBadgeNotificaciones(response.total);
            }
        } catch (error) {
            console.error('Error cargando notificaciones:', error);
        }
    }

    actualizarBadgeNotificaciones(total) {
        const badge = document.getElementById('notificationClienteBadge');
        if (badge) {
            if (total > 0) {
                badge.textContent = total;
                badge.style.display = 'flex';
            } else {
                badge.style.display = 'none';
            }
        }
    }

    async mostrarNotificaciones() {
        try {
            showLoading();
            const response = await makeRequest(`${this.baseURL}/notificaciones/no-leidas`);

            if (response.success) {
                this.renderizarNotificaciones(response.data);
                document.getElementById('notifClienteCount').textContent = response.total || 0;
                document.getElementById('notificacionesClienteModal').style.display = 'flex';
                document.getElementById('notificacionesClienteModal').classList.add('show');
            }
        } catch (error) {
            console.error('Error cargando notificaciones:', error);
            showNotification('Error al cargar notificaciones', 'error');
        } finally {
            hideLoading();
        }
    }

    renderizarNotificaciones(notificaciones) {
        const container = document.getElementById('notificacionesClienteLista');
        if (!container) return;

        if (notificaciones.length === 0) {
            container.innerHTML = `
                <div style="text-align: center; padding: 3rem; color: #666;">
                    <i class="fas fa-bell-slash" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                    <p>No tienes notificaciones nuevas</p>
                </div>
            `;
            return;
        }

        container.innerHTML = notificaciones.map(notif => {
            const tipoIcon = notif.tipo === 'respuesta_consulta' ? 'fa-reply' : 'fa-info-circle';
            const tipoColor = notif.tipo === 'respuesta_consulta' ? '#2196f3' : '#4caf50';

            // Parsear data JSON para obtener consulta_id
            let notifData = {};
            try {
                notifData = typeof notif.data === 'string' ? JSON.parse(notif.data) : notif.data || {};
            } catch (e) {
                notifData = {};
            }

            const consultaId = notifData.consulta_id || '';

            return `
                <div class="notificacion-item"
                     data-notif-id="${notif.id}"
                     data-consulta-id="${consultaId}"
                     style="padding: 1rem; border-bottom: 1px solid #eee; cursor: pointer; transition: background 0.2s;"
                     onmouseover="this.style.background='#f8f9fa'"
                     onmouseout="this.style.background='white'">
                    <div style="display: flex; align-items: start; gap: 1rem;">
                        <div style="background: ${tipoColor}; color: white; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <i class="fas ${tipoIcon}"></i>
                        </div>
                        <div style="flex: 1;">
                            <h4 style="margin: 0 0 0.25rem 0; color: #333; font-size: 0.95rem;">${notif.titulo}</h4>
                            <p style="margin: 0; color: #666; font-size: 0.85rem;">${notif.mensaje}</p>
                            <small style="color: #999; font-size: 0.75rem;">
                                <i class="fas fa-clock"></i> ${formatDate(notif.fecha)}
                            </small>
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        // Agregar event listeners después de renderizar
        container.querySelectorAll('.notificacion-item').forEach(item => {
            item.addEventListener('click', () => {
                const notifId = parseInt(item.dataset.notifId);
                const consultaId = item.dataset.consultaId;

                if (consultaId) {
                    this.abrirConsultaDesdeNotificacion(parseInt(consultaId), notifId);
                } else {
                    this.marcarNotificacionLeida(notifId);
                }
            });
        });
    }

    async marcarNotificacionLeida(notifId) {
        try {
            await makeRequest(`${this.baseURL}/notificaciones/${notifId}/marcar-leida`, {
                method: 'PUT'
            });
            this.cargarNotificaciones();
            this.mostrarNotificaciones();
        } catch (error) {
            console.error('Error marcando notificación:', error);
        }
    }

    async abrirConsultaDesdeNotificacion(consultaId, notifId) {
        try {
            // Marcar notificación como leída
            if (notifId) {
                await makeRequest(`${this.baseURL}/notificaciones/${notifId}/marcar-leida`, {
                    method: 'PUT'
                });
                this.cargarNotificaciones();
            }

            // Cerrar modal de notificaciones
            document.getElementById('notificacionesClienteModal').style.display = 'none';
            document.getElementById('notificacionesClienteModal').classList.remove('show');

            // Abrir la consulta
            await this.verConsulta(consultaId);

        } catch (error) {
            console.error('Error abriendo consulta desde notificación:', error);
            showNotification('Error al abrir la consulta', 'error');
        }
    }

    async marcarTodasNotificacionesLeidas() {
        try {
            showLoading();
            await makeRequest(`${this.baseURL}/notificaciones/marcar-todas-leidas`, {
                method: 'PUT'
            });
            showNotification('Todas las notificaciones marcadas como leídas', 'success');
            this.cargarNotificaciones();
            this.mostrarNotificaciones();
        } catch (error) {
            console.error('Error marcando notificaciones:', error);
            showNotification('Error al marcar notificaciones', 'error');
        } finally {
            hideLoading();
        }
    }
}

// Instancia global
let clienteConsultasManager;

// Inicializar event listeners cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    // Event listeners para cerrar el modal de ver consulta
    const btnCloseX = document.getElementById('verConsultaModalCloseX');
    const btnCloseBtn = document.getElementById('verConsultaModalCloseBtn');

    if (btnCloseX) {
        btnCloseX.addEventListener('click', () => {
            if (clienteConsultasManager) {
                clienteConsultasManager.closeConsultaModal();
            }
        });
    }

    if (btnCloseBtn) {
        btnCloseBtn.addEventListener('click', () => {
            if (clienteConsultasManager) {
                clienteConsultasManager.closeConsultaModal();
            }
        });
    }
});
