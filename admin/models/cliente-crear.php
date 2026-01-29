<?php
    $name = "nombre"; 
?>

    <div id="agregarClienteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-plus"></i> Agregar Nuevo Cliente</h3>
                <span class="modal-close" onclick="adminDashboard.closeModal('agregarClienteModal')">&times;</span>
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

>