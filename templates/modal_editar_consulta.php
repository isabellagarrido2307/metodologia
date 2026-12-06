<!-- MODAL EDITAR CONSULTA -->
<div class="modal fade" id="modalEditarConsulta" tabindex="-1" aria-labelledby="tituloModalEditarConsulta" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4 overflow-hidden">
            <form action="procedures/actualizarConsulta.php" method="POST" class="d-flex flex-column overflow-hidden" style="max-height: 100%;">
                <div class="modal-header border-light-subtle flex-shrink-0">
                    <div>
                        <h5 class="modal-title fw-bold" id="tituloModalEditarConsulta">Editar consulta</h5>
                        <small class="text-muted" id="subtituloModalEditarConsulta"></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body overflow-y-auto" style="max-height: calc(85vh - 140px);">
                    <input type="hidden" name="id_consulta" id="edit_cons_id">
                    <input type="hidden" name="id_paciente" id="edit_cons_paciente_id">
                    <input type="hidden" name="origen" id="edit_cons_origen" value="expediente">

                    <div class="row g-3">
                        <div class="col-md-5">
                            <label for="edit_cons_fecha" class="form-label fw-semibold text-secondary small">Fecha y hora</label>
                            <input type="datetime-local" class="form-control" id="edit_cons_fecha" name="fecha_consulta" required style="border-color: #eaf4fe; background-color: #f9fcfe;">
                        </div>
                        <div class="col-md-7">
                            <label for="edit_cons_motivo" class="form-label fw-semibold text-secondary small">Motivo de consulta</label>
                            <input type="text" class="form-control" id="edit_cons_motivo" name="motivo_consulta" required style="border-color: #eaf4fe; background-color: #f9fcfe;">
                        </div>

                        <div class="col-md-4">
                            <label for="edit_cons_peso" class="form-label fw-semibold text-secondary small">Peso (kg)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="edit_cons_peso" name="peso" style="border-color: #eaf4fe; background-color: #f9fcfe;">
                        </div>
                        <div class="col-md-4">
                            <label for="edit_cons_talla" class="form-label fw-semibold text-secondary small">Talla (cm)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="edit_cons_talla" name="talla" style="border-color: #eaf4fe; background-color: #f9fcfe;">
                        </div>
                        <div class="col-md-4">
                            <label for="edit_cons_cc" class="form-label fw-semibold text-secondary small">Circunferencia cefálica (cm)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="edit_cons_cc" name="circunferencia_cefalica" style="border-color: #eaf4fe; background-color: #f9fcfe;">
                        </div>

                        <div class="col-12">
                            <label for="edit_cons_examen" class="form-label fw-semibold text-secondary small">Examen físico</label>
                            <textarea class="form-control" id="edit_cons_examen" name="examen_fisico" rows="2" style="border-color: #eaf4fe; background-color: #f9fcfe;"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_cons_diagnostico" class="form-label fw-semibold text-secondary small">Diagnóstico</label>
                            <textarea class="form-control" id="edit_cons_diagnostico" name="diagnostico" rows="3" style="border-color: #eaf4fe; background-color: #f9fcfe;"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_cons_tratamiento" class="form-label fw-semibold text-secondary small">Indicaciones y tratamiento</label>
                            <textarea class="form-control" id="edit_cons_tratamiento" name="tratamiento" rows="3" style="border-color: #eaf4fe; background-color: #f9fcfe;"></textarea>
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
    const btn = e.target.closest('.btn-editar-consulta');
    if (!btn) return;
    const modalEl = document.getElementById('modalEditarConsulta');
    if (!modalEl) return;

    document.getElementById('edit_cons_id').value = btn.dataset.idConsulta || '';
    document.getElementById('edit_cons_paciente_id').value = btn.dataset.idPaciente || '';
    document.getElementById('edit_cons_origen').value = btn.dataset.origen || 'expediente';
    document.getElementById('edit_cons_fecha').value = btn.dataset.fechaConsulta || '';
    document.getElementById('edit_cons_motivo').value = btn.dataset.motivoConsulta || '';
    document.getElementById('edit_cons_peso').value = btn.dataset.peso || '';
    document.getElementById('edit_cons_talla').value = btn.dataset.talla || '';
    document.getElementById('edit_cons_cc').value = btn.dataset.circunferenciaCefalica || '';
    document.getElementById('edit_cons_examen').value = btn.dataset.examenFisico || '';
    document.getElementById('edit_cons_diagnostico').value = btn.dataset.diagnostico || '';
    document.getElementById('edit_cons_tratamiento').value = btn.dataset.tratamiento || '';

    const nombrePaciente = btn.dataset.nombrePaciente || '';
    document.getElementById('subtituloModalEditarConsulta').textContent = nombrePaciente ? 'Paciente: ' + nombrePaciente : '';

    bootstrap.Modal.getOrCreateInstance(modalEl).show();
});
</script>
