<?php
?>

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