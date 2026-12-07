<?php
session_start();
include('bddConexion.php');
include('utilidades.php');

function limpiar_campo_consulta_edicion($valor): string
{
    return trim((string) $valor);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../historiales.php');
    exit();
}

$id_consulta = (int) ($_POST['id_consulta'] ?? 0);
$id_paciente = (int) ($_POST['id_paciente'] ?? 0);
$origen = ($_POST['origen'] ?? '') === 'historiales' ? 'historiales' : 'expediente';
$destino = $origen === 'historiales'
    ? '../historiales.php'
    : '../ver_paciente.php?id=' . $id_paciente . '#consultas';

if (empty($_SESSION['id_pediatra'])) {
    $_SESSION['swal_message'] = [
        'icon' => 'error',
        'title' => 'Sesión requerida',
        'text' => 'Inicie sesión para editar consultas médicas.',
    ];
    header('Location: ../Index.php');
    exit();
}

$motivo = limpiar_campo_consulta_edicion($_POST['motivo_consulta'] ?? '');
$fecha_consulta = limpiar_campo_consulta_edicion($_POST['fecha_consulta'] ?? '');
$examen_fisico = limpiar_campo_consulta_edicion($_POST['examen_fisico'] ?? '');
$diagnostico = limpiar_campo_consulta_edicion($_POST['diagnostico'] ?? '');
$tratamiento = limpiar_campo_consulta_edicion($_POST['tratamiento'] ?? '');
$peso = limpiar_campo_consulta_edicion($_POST['peso'] ?? '');
$talla = limpiar_campo_consulta_edicion($_POST['talla'] ?? '');
$circunferencia = limpiar_campo_consulta_edicion($_POST['circunferencia_cefalica'] ?? '');

if ($id_consulta <= 0 || $motivo === '') {
    $_SESSION['swal_message'] = [
        'icon' => 'error',
        'title' => 'Datos incompletos',
        'text' => 'Indique una consulta válida y escriba el motivo de la consulta.',
    ];
    header('Location: ' . $destino);
    exit();
}

if (!tabla_existe($mysqli, 'consultas')) {
    $_SESSION['swal_message'] = [
        'icon' => 'error',
        'title' => 'Esquema incompleto',
        'text' => 'Ejecute database/mediportal.sql para habilitar los historiales clínicos.',
    ];
    header('Location: ' . $destino);
    exit();
}

$timestamp_consulta = strtotime($fecha_consulta);
$fecha_consulta_sql = $timestamp_consulta ? date('Y-m-d H:i:s', $timestamp_consulta) : date('Y-m-d H:i:s');
$peso_val = $peso === '' ? 0.0 : (float) str_replace(',', '.', $peso);
$talla_val = $talla === '' ? 0.0 : (float) str_replace(',', '.', $talla);
$circunferencia_val = $circunferencia === '' ? null : (float) str_replace(',', '.', $circunferencia);

$id_pediatra_actual = (int) $_SESSION['id_pediatra'];

$sql = 'UPDATE consultas
        SET fecha_hora = ?, motivo_consulta = ?, peso = ?, talla = ?, circunferencia_cefalica = ?,
            examen_fisico = ?, diagnostico = ?, indicaciones_tratamiento = ?
        WHERE id_consulta = ? AND id_pediatra = ?';

try {
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la actualización de la consulta.');
    }

    $stmt->bind_param(
        'ssdddsssii',
        $fecha_consulta_sql,
        $motivo,
        $peso_val,
        $talla_val,
        $circunferencia_val,
        $examen_fisico,
        $diagnostico,
        $tratamiento,
        $id_consulta,
        $id_pediatra_actual
    );

    if ($stmt->execute()) {
        $_SESSION['swal_message'] = [
            'icon' => 'success',
            'title' => 'Consulta actualizada',
            'text' => 'Los datos de la consulta se actualizaron correctamente.',
        ];
    } else {
        $_SESSION['swal_message'] = [
            'icon' => 'error',
            'title' => 'Error al actualizar',
            'text' => 'No se pudo actualizar la consulta: ' . $stmt->error,
        ];
    }

    $stmt->close();
} catch (Throwable $e) {
    $_SESSION['swal_message'] = [
        'icon' => 'error',
        'title' => 'Error al actualizar',
        'text' => 'No se pudo actualizar la consulta. Verifique los datos e intente de nuevo.',
    ];
}

header('Location: ' . $destino);
exit();
