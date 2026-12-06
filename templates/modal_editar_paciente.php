<!-- MODAL EDITAR PACIENTE -->
<div class="modal fade" id="modalEditarPaciente" tabindex="-1" aria-labelledby="tituloModalEditarPaciente" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4 overflow-hidden">
            <form action="procedures/actualizarPaciente.php" method="POST" class="d-flex flex-column overflow-hidden" style="max-height: 100%;">
                <div class="modal-header border-light-subtle flex-shrink-0">
                    <div>
                        <h5 class="modal-title fw-bold" id="tituloModalEditarPaciente">Editar datos del paciente</h5>
                        <small class="text-muted" id="subtituloModalEditarPaciente"></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body overflow-y-auto" style="max-height: calc(85vh - 140px);">
                    <input type="hidden" name="id_paciente" id="edit_pac_id">
                    <input type="hidden" name="origen" id="edit_pac_origen" value="expediente">

                    <h6 class="fw-bold text-secondary small text-uppercase mb-2">Información del paciente</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="edit_pac_primer_nombre" class="form-label fw-semibold text-secondary small">Primer nombre</label>
                            <input type="text" class="form-control" id="edit_pac_primer_nombre" name="primer_nombre" required style="border-color: #eaf4fe; background-color: #f9fcfe;">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_pac_segundo_nombre" class="form-label fw-semibold text-secondary small">Segundo nombre (opcional)</label>
                            <input type="text" class="form-control" id="edit_pac_segundo_nombre" name="segundo_nombre" style="border-color: #eaf4fe; background-color: #f9fcfe;">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_pac_primer_apellido" class="form-label fw-semibold text-secondary small">Primer apellido</label>
                            <input type="text" class="form-control" id="edit_pac_primer_apellido" name="primer_apellido" required style="border-color: #eaf4fe; background-color: #f9fcfe;">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_pac_segundo_apellido" class="form-label fw-semibold text-secondary small">Segundo apellido (opcional)</label>
                            <input type="text" class="form-control" id="edit_pac_segundo_apellido" name="segundo_apellido" style="border-color: #eaf4fe; background-color: #f9fcfe;">
                        </div>
                        <div class="col-md-4">
                            <label for="edit_pac_fecha_nac" class="form-label fw-semibold text-secondary small">Fecha de nacimiento</label>
                            <input type="date" class="form-control" id="edit_pac_fecha_nac" name="fecha_nacimiento" max="<?php echo date('Y-m-d'); ?>" required style="border-color: #eaf4fe; background-color: #f9fcfe;">
                        </div>
                        <div class="col-md-4">
                            <label for="edit_pac_sexo" class="form-label fw-semibold text-secondary small">Sexo</label>
                            <select class="form-select" id="edit_pac_sexo" name="sexo" required style="border-color: #eaf4fe; background-color: #f9fcfe;">
                                <option value="">Seleccione...</option>
                                <option value="F">Femenino</option>
                                <option value="M">Masculino</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="edit_pac_lugar_nac" class="form-label fw-semibold text-secondary small">Lugar de nacimiento</label>
                            <input type="text" class="form-control" id="edit_pac_lugar_nac" name="lugar_nacimiento" style="border-color: #eaf4fe; background-color: #f9fcfe;">
                        </div>
                    </div>

                    <h6 class="fw-bold text-secondary small text-uppercase mb-2">Datos del representante</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="edit_rep_nombre" class="form-label fw-semibold text-secondary small">Nombre</label>
                            <input type="text" class="form-control" id="edit_rep_nombre" name="nombre_representante" required style="border-color: #eaf4fe; background-color: #f9fcfe;">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_rep_apellido" class="form-label fw-semibold text-secondary small">Apellido</label>
                            <input type="text" class="form-control" id="edit_rep_apellido" name="apellido_representante" required style="border-color: #eaf4fe; background-color: #f9fcfe;">
                        </div>
                        <div class="col-md-4">
                            <label for="edit_rep_cedula" class="form-label fw-semibold text-secondary small">Cédula</label>
                            <input type="text" class="form-control" id="edit_rep_cedula" name="cedula_representante" required style="border-color: #eaf4fe; background-color: #f9fcfe;">
                        </div>
                        <div class="col-md-4">
                            <label for="edit_rep_parentesco" class="form-label fw-semibold text-secondary small">Parentesco</label>
                            <select class="form-select" id="edit_rep_parentesco" name="parentesco" required style="border-color: #eaf4fe; background-color: #f9fcfe;">
                                <option value="Madre">Madre</option>
                                <option value="Padre">Padre</option>
                                <option value="Abuelo/a">Abuelo/a</option>
                                <option value="Tío/a">Tío/a</option>
                                <option value="Tutor legal">Tutor legal</option>
                                <option value="Otro">Otro</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="edit_rep_telefono" class="form-label fw-semibold text-secondary small">Teléfono</label>
                            <input type="text" class="form-control" id="edit_rep_telefono" name="telefono_contacto" required style="border-color: #eaf4fe; background-color: #f9fcfe;">
                        </div>
                        <div class="col-12">
                            <label for="edit_rep_direccion" class="form-label fw-semibold text-secondary small">Dirección</label>
                            <input type="text" class="form-control" id="edit_rep_direccion" name="direccion" style="border-color: #eaf4fe; background-color: #f9fcfe;">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-light-subtle flex-shrink-0">
                    <button type="button" class="btn btn-light border-0" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="boton-revision border-0 px-4">Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.addEventListener('click', function (e) {
    const btn = e.target.closest('.btn-editar-paciente');
    if (!btn) return;
    const modalEl = document.getElementById('modalEditarPaciente');
    if (!modalEl) return;

    document.getElementById('edit_pac_id').value = btn.dataset.id || '';
    document.getElementById('edit_pac_origen').value = btn.dataset.origen || 'expediente';
    document.getElementById('edit_pac_primer_nombre').value = btn.dataset.primerNombre || '';
    document.getElementById('edit_pac_segundo_nombre').value = btn.dataset.segundoNombre || '';
    document.getElementById('edit_pac_primer_apellido').value = btn.dataset.primerApellido || '';
    document.getElementById('edit_pac_segundo_apellido').value = btn.dataset.segundoApellido || '';
    document.getElementById('edit_pac_fecha_nac').value = btn.dataset.fechaNacimiento || '';
    document.getElementById('edit_pac_sexo').value = btn.dataset.sexo || '';
    document.getElementById('edit_pac_lugar_nac').value = btn.dataset.lugarNacimiento || '';
    document.getElementById('edit_rep_nombre').value = btn.dataset.nombreRepresentante || '';
    document.getElementById('edit_rep_apellido').value = btn.dataset.apellidoRepresentante || '';
    document.getElementById('edit_rep_cedula').value = btn.dataset.cedulaRepresentante || '';
    document.getElementById('edit_rep_parentesco').value = btn.dataset.parentesco || 'Madre';
    document.getElementById('edit_rep_telefono').value = btn.dataset.telefonoContacto || '';
    document.getElementById('edit_rep_direccion').value = btn.dataset.direccion || '';

    const nombreCompleto = [btn.dataset.primerNombre, btn.dataset.primerApellido].filter(Boolean).join(' ');
    document.getElementById('subtituloModalEditarPaciente').textContent = nombreCompleto ? 'Paciente: ' + nombreCompleto : '';

    bootstrap.Modal.getOrCreateInstance(modalEl).show();
});
</script>
