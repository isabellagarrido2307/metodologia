<?php
session_start();
include('bddConexion.php');
include('utilidades.php');

function limpiar_campo_vacuna_edicion($valor): string
{
    return trim((string) $valor);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../vacunacion.php');
    exit();
}

$id_vacuna = (int) ($_POST['id_vacuna'] ?? 0);
$id_paciente = (int) ($_POST['id_paciente'] ?? 0);
$origen = ($_POST['origen'] ?? '') === 'vacunacion' ? 'vacunacion' : 'expediente';
$destino = $origen === 'vacunacion'
    ? '../vacunacion.php'
    : '../ver_paciente.php?id=' . $id_paciente . '#vacunas';

$nombre_vacuna = limpiar_campo_vacuna_edicion($_POST['nombre_vacuna'] ?? '');
$dosis = limpiar_campo_vacuna_edicion($_POST['dosis'] ?? '');
$fecha_aplicacion = limpiar_campo_vacuna_edicion($_POST['fecha_aplicacion'] ?? '');
$proxima_dosis = limpiar_campo_vacuna_edicion($_POST['proxima_dosis'] ?? '');
$lote = limpiar_campo_vacuna_edicion($_POST['lote'] ?? '');
$observaciones = limpiar_campo_vacuna_edicion($_POST['observaciones'] ?? '');

if ($id_vacuna <= 0 || $nombre_vacuna === '' || $dosis === '' || $fecha_aplicacion === '') {
    $_SESSION['swal_message'] = [
        'icon' => 'error',
        'title' => 'Datos incompletos',
        'text' => 'Indique la vacuna, la dosis y la fecha de aplicación.',
    ];
    header('Location: ' . $destino);
    exit();
}

if (!tabla_existe($mysqli, 'vacunas')) {
    $_SESSION['swal_message'] = [
        'icon' => 'error',
        'title' => 'Esquema incompleto',
        'text' => 'Ejecute database/mediportal.sql para habilitar los registros de vacunación.',
    ];
    header('Location: ' . $destino);
    exit();
}

$fecha_aplicacion_sql = date('Y-m-d', strtotime($fecha_aplicacion));
$proxima_dosis_sql = $proxima_dosis === '' ? null : date('Y-m-d', strtotime($proxima_dosis));

$sql = 'UPDATE vacunas
        SET nombre_vacuna = ?, dosis = ?, fecha_aplicacion = ?, proxima_dosis = ?, lote = ?, observaciones = ?
        WHERE id_vacuna = ?';

try {
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la actualización de la dosis.');
    }

    $stmt->bind_param(
        'ssssssi',
        $nombre_vacuna,
        $dosis,
        $fecha_aplicacion_sql,
        $proxima_dosis_sql,
        $lote,
        $observaciones,
        $id_vacuna
    );

    if ($stmt->execute()) {
        $_SESSION['swal_message'] = [
            'icon' => 'success',
            'title' => 'Dosis actualizada',
            'text' => 'La aplicación de ' . $nombre_vacuna . ' se actualizó correctamente.',
        ];
    } else {
        $_SESSION['swal_message'] = [
            'icon' => 'error',
            'title' => 'Error al actualizar',
            'text' => 'No se pudo actualizar la dosis: ' . $stmt->error,
        ];
    }

    $stmt->close();
} catch (Throwable $e) {
    $_SESSION['swal_message'] = [
        'icon' => 'error',
        'title' => 'Error al actualizar',
        'text' => 'No se pudo actualizar la dosis. Verifique los datos e intente de nuevo.',
    ];
}

header('Location: ' . $destino);
exit();
