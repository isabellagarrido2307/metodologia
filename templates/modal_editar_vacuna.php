<!-- MODAL EDITAR VACUNA -->
<div class="modal fade" id="modalEditarVacuna" tabindex="-1" aria-labelledby="tituloModalEditarVacuna" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4 overflow-hidden">
            <form action="procedures/actualizarVacuna.php" method="POST" class="d-flex flex-column overflow-hidden" style="max-height: 100%;">
                <div class="modal-header border-light-subtle flex-shrink-0">
                    <div>
                        <h5 class="modal-title fw-bold" id="tituloModalEditarVacuna">Editar dosis aplicada</h5>
                        <small class="text-muted" id="subtituloModalEditarVacuna"></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body overflow-y-auto" style="max-height: calc(85vh - 140px);">
                    <input type="hidden" name="id_vacuna" id="edit_vac_id">
                    <input type="hidden" name="id_paciente" id="edit_vac_paciente_id">
                    <input type="hidden" name="origen" id="edit_vac_origen" value="expediente">

                    <div class="row g-3">
                        <div class="col-md-5">
                            <label for="edit_vac_nombre" class="form-label fw-semibold text-secondary small">Vacuna</label>
                            <input type="text" class="form-control" id="edit_vac_nombre" name="nombre_vacuna" required style="border-color: #eaf4fe; background-color: #f9fcfe;">
                        </div>
                        <div class="col-md-3">
                            <label for="edit_vac_dosis" class="form-label fw-semibold text-secondary small">Dosis</label>
                            <select class="form-select" id="edit_vac_dosis" name="dosis" required style="border-color: #eaf4fe; background-color: #f9fcfe;">
                                <option value="">Seleccione...</option>
                                <option value="1ra dosis">1ra dosis</option>
                                <option value="2da dosis">2da dosis</option>
                                <option value="3ra dosis">3ra dosis</option>
                                <option value="4ta dosis">4ta dosis</option>
                                <option value="Refuerzo">Refuerzo</option>
                                <option value="Dosis única">Dosis única</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="edit_vac_fecha" class="form-label fw-semibold text-secondary small">Fecha de aplicación</label>
                            <input type="date" class="form-control" id="edit_vac_fecha" name="fecha_aplicacion" max="<?php echo date('Y-m-d'); ?>" required style="border-color: #eaf4fe; background-color: #f9fcfe;">
                        </div>
                        <div class="col-md-4">
                            <label for="edit_vac_proxima" class="form-label fw-semibold text-secondary small">Próxima dosis (opcional)</label>
                            <input type="date" class="form-control" id="edit_vac_proxima" name="proxima_dosis" style="border-color: #eaf4fe; background-color: #f9fcfe;">
                        </div>
                        <div class="col-md-4">
                            <label for="edit_vac_lote" class="form-label fw-semibold text-secondary small">Lote (opcional)</label>
                            <input type="text" class="form-control" id="edit_vac_lote" name="lote" style="border-color: #eaf4fe; background-color: #f9fcfe;">
                        </div>
                        <div class="col-md-4">
                            <label for="edit_vac_observaciones" class="form-label fw-semibold text-secondary small">Observaciones (opcional)</label>
                            <input type="text" class="form-control" id="edit_vac_observaciones" name="observaciones" style="border-color: #eaf4fe; background-color: #f9fcfe;">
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
    const btn = e.target.closest('.btn-editar-vacuna');
    if (!btn) return;
    const modalEl = document.getElementById('modalEditarVacuna');
    if (!modalEl) return;

    document.getElementById('edit_vac_id').value = btn.dataset.idVacuna || '';
    document.getElementById('edit_vac_paciente_id').value = btn.dataset.idPaciente || '';
    document.getElementById('edit_vac_origen').value = btn.dataset.origen || 'expediente';
    document.getElementById('edit_vac_nombre').value = btn.dataset.nombreVacuna || '';

    const selectDosis = document.getElementById('edit_vac_dosis');
    const dosisVal = btn.dataset.dosis || '';
    if (dosisVal && !Array.from(selectDosis.options).some(function (o) { return o.value === dosisVal; })) {
        const opt = document.createElement('option');
        opt.value = dosisVal;
        opt.textContent = dosisVal;
        selectDosis.appendChild(opt);
    }
    selectDosis.value = dosisVal;

    document.getElementById('edit_vac_fecha').value = btn.dataset.fechaAplicacion || '';
    document.getElementById('edit_vac_proxima').value = btn.dataset.proximaDosis || '';
    document.getElementById('edit_vac_lote').value = btn.dataset.lote || '';
    document.getElementById('edit_vac_observaciones').value = btn.dataset.observaciones || '';

    const nombrePaciente = btn.dataset.nombrePaciente || '';
    document.getElementById('subtituloModalEditarVacuna').textContent = nombrePaciente ? 'Paciente: ' + nombrePaciente : '';

    bootstrap.Modal.getOrCreateInstance(modalEl).show();
});
</script>
