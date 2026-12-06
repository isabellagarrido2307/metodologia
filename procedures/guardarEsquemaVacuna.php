<?php
session_start();
include('bddConexion.php');
include('utilidades.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['id_pediatra'])) {
    header('Location: ../vacunacion.php');
    exit();
}

$nombre = trim((string) ($_POST['nombre'] ?? ''));
$edad_recomendada = trim((string) ($_POST['edad_recomendada'] ?? ''));
$descripcion = trim((string) ($_POST['descripcion'] ?? ''));

if ($nombre === '' || $edad_recomendada === '' || $descripcion === '') {
    $_SESSION['swal_message'] = [
        'icon' => 'error',
        'title' => 'Datos incompletos',
        'text' => 'Complete el nombre, la edad recomendada y la descripción de la vacuna.',
    ];
    header('Location: ../vacunacion.php');
    exit();
}

// Asegurar que la tabla exista antes de insertar
obtener_esquema_vacunacion($mysqli);

$stmt_check = $mysqli->prepare('SELECT id_esquema FROM esquema_vacunacion WHERE LOWER(nombre) = LOWER(?) LIMIT 1');
if ($stmt_check) {
    $stmt_check->bind_param('s', $nombre);
    $stmt_check->execute();
    $duplicado = $stmt_check->get_result()->num_rows > 0;
    $stmt_check->close();

    if ($duplicado) {
        $_SESSION['swal_message'] = [
            'icon' => 'warning',
            'title' => 'Vacuna ya registrada',
            'text' => 'Esa vacuna ya se encuentra en el esquema de vacunación.',
        ];
        header('Location: ../vacunacion.php');
        exit();
    }
}

$stmt = $mysqli->prepare('INSERT INTO esquema_vacunacion (nombre, edad_recomendada, descripcion) VALUES (?, ?, ?)');
if ($stmt) {
    $stmt->bind_param('sss', $nombre, $edad_recomendada, $descripcion);
    if ($stmt->execute()) {
        $_SESSION['swal_message'] = [
            'icon' => 'success',
            'title' => 'Vacuna agregada',
            'text' => 'Se añadió “' . $nombre . '” al esquema de vacunación.',
        ];
    } else {
        $_SESSION['swal_message'] = [
            'icon' => 'error',
            'title' => 'Error al guardar',
            'text' => 'No se pudo agregar la vacuna: ' . $stmt->error,
        ];
    }
    $stmt->close();
} else {
    $_SESSION['swal_message'] = [
        'icon' => 'error',
        'title' => 'Error interno',
        'text' => 'No se pudo preparar el registro de la vacuna.',
    ];
}

$mysqli->close();
header('Location: ../vacunacion.php');
exit();
