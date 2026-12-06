<?php
session_start();
include('bddConexion.php');
require_once __DIR__ . '/utilidades.php';

function limpiar_campo_edicion($valor): string
{
    return trim((string) $valor);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pacientes.php');
    exit();
}

$id_paciente = (int) ($_POST['id_paciente'] ?? 0);
$origen = ($_POST['origen'] ?? '') === 'pacientes' ? 'pacientes' : 'expediente';
$destino = $origen === 'pacientes'
    ? '../pacientes.php'
    : '../ver_paciente.php?id=' . $id_paciente;

if ($id_paciente <= 0) {
    $_SESSION['swal_message'] = [
        'icon' => 'error',
        'title' => 'Paciente no válido',
        'text' => 'No se indicó un paciente válido para actualizar.',
    ];
    header('Location: ../pacientes.php');
    exit();
}

$primer_nombre          = limpiar_campo_edicion($_POST['primer_nombre'] ?? '');
$segundo_nombre         = limpiar_campo_edicion($_POST['segundo_nombre'] ?? '');
$primer_apellido        = limpiar_campo_edicion($_POST['primer_apellido'] ?? '');
$segundo_apellido       = limpiar_campo_edicion($_POST['segundo_apellido'] ?? '');
$fecha_nacimiento       = limpiar_campo_edicion($_POST['fecha_nacimiento'] ?? '');
$sexo                   = normalizar_sexo($_POST['sexo'] ?? '');
$lugar_nacimiento       = limpiar_campo_edicion($_POST['lugar_nacimiento'] ?? '');
$activo                 = isset($_POST['activo']) && (string) $_POST['activo'] === '0' ? 0 : 1;

$nombre_representante   = limpiar_campo_edicion($_POST['nombre_representante'] ?? '');
$apellido_representante = limpiar_campo_edicion($_POST['apellido_representante'] ?? '');
$cedula_representante   = limpiar_campo_edicion($_POST['cedula_representante'] ?? '');
$parentesco             = limpiar_campo_edicion($_POST['parentesco'] ?? 'Madre');
$telefono_contacto      = limpiar_campo_edicion($_POST['telefono_contacto'] ?? '');
$direccion              = limpiar_campo_edicion($_POST['direccion'] ?? '');

$errores = [];

if ($primer_nombre === '' || $primer_apellido === '') {
    $errores[] = 'El primer nombre y el primer apellido son obligatorios.';
}

if ($fecha_nacimiento === '' || !strtotime($fecha_nacimiento)) {
    $errores[] = 'Indique una fecha de nacimiento válida.';
} elseif (strtotime($fecha_nacimiento) > strtotime(date('Y-m-d'))) {
    $errores[] = 'La fecha de nacimiento no puede estar en el futuro.';
}

if ($sexo === null) {
    $errores[] = 'Seleccione el sexo del paciente.';
}

if ($nombre_representante === '' || $apellido_representante === '') {
    $errores[] = 'El nombre y apellido del representante son obligatorios.';
}

if ($cedula_representante === '' || $telefono_contacto === '') {
    $errores[] = 'La cédula y el teléfono del representante son obligatorios.';
}

if (!empty($errores)) {
    $_SESSION['swal_message'] = [
        'icon' => 'error',
        'title' => 'Datos incompletos',
        'text' => implode(' ', $errores),
    ];
    header('Location: ' . $destino);
    exit();
}

try {
    $mysqli->begin_transaction();

    $stmt_actual = $mysqli->prepare('SELECT representante_id FROM pacientes WHERE id = ? LIMIT 1');
    if (!$stmt_actual) {
        throw new RuntimeException('No se pudo consultar el paciente.');
    }
    $stmt_actual->bind_param('i', $id_paciente);
    $stmt_actual->execute();
    $fila_actual = $stmt_actual->get_result()->fetch_assoc();
    $stmt_actual->close();

    if (!$fila_actual) {
        throw new RuntimeException('El paciente seleccionado no existe.');
    }

    $representante_id = (int) ($fila_actual['representante_id'] ?? 0);

    if ($representante_id > 0) {
        $stmt_rep = $mysqli->prepare('UPDATE representantes
                                      SET nombre = ?, apellido = ?, cedula = ?, parentesco = ?, direccion = ?, telefono = ?
                                      WHERE id = ?');
        if (!$stmt_rep) {
            throw new RuntimeException('No se pudo preparar la actualización del representante.');
        }
        $stmt_rep->bind_param(
            'ssssssi',
            $nombre_representante,
            $apellido_representante,
            $cedula_representante,
            $parentesco,
            $direccion,
            $telefono_contacto,
            $representante_id
        );
        if (!$stmt_rep->execute()) {
            throw new RuntimeException('No se pudo actualizar el representante: ' . $stmt_rep->error);
        }
        $stmt_rep->close();
    } else {
        $stmt_rep = $mysqli->prepare('INSERT INTO representantes (nombre, apellido, cedula, parentesco, direccion, telefono)
                                      VALUES (?, ?, ?, ?, ?, ?)');
        if (!$stmt_rep) {
            throw new RuntimeException('No se pudo preparar el registro del representante.');
        }
        $stmt_rep->bind_param(
            'ssssss',
            $nombre_representante,
            $apellido_representante,
            $cedula_representante,
            $parentesco,
            $direccion,
            $telefono_contacto
        );
        if (!$stmt_rep->execute()) {
            throw new RuntimeException('No se pudo guardar el representante: ' . $stmt_rep->error);
        }
        $representante_id = (int) $stmt_rep->insert_id;
        $stmt_rep->close();
    }

    $segundo_nombre_val = $segundo_nombre === '' ? null : $segundo_nombre;
    $segundo_apellido_val = $segundo_apellido === '' ? null : $segundo_apellido;
    $lugar_nacimiento_val = $lugar_nacimiento === '' ? null : $lugar_nacimiento;
    $fecha_nacimiento_sql = date('Y-m-d', strtotime($fecha_nacimiento));

    $stmt_pac = $mysqli->prepare('UPDATE pacientes
                                  SET primer_nombre = ?, segundo_nombre = ?, primer_apellido = ?, segundo_apellido = ?,
                                      fecha_nacimiento = ?, sexo = ?, lugar_nacimiento = ?, representante_id = ?, activo = ?
                                  WHERE id = ?');
    if (!$stmt_pac) {
        throw new RuntimeException('No se pudo preparar la actualización del paciente.');
    }
    $stmt_pac->bind_param(
        'sssssssiii',
        $primer_nombre,
        $segundo_nombre_val,
        $primer_apellido,
        $segundo_apellido_val,
        $fecha_nacimiento_sql,
        $sexo,
        $lugar_nacimiento_val,
        $representante_id,
        $activo,
        $id_paciente
    );

    if (!$stmt_pac->execute()) {
        throw new RuntimeException('No se pudo actualizar el paciente: ' . $stmt_pac->error);
    }
    $stmt_pac->close();

    $mysqli->commit();

    $_SESSION['swal_message'] = [
        'icon' => 'success',
        'title' => 'Datos actualizados',
        'text' => 'Los datos del paciente se actualizaron correctamente.',
    ];
} catch (Throwable $e) {
    $mysqli->rollback();
    $_SESSION['swal_message'] = [
        'icon' => 'error',
        'title' => 'Error al actualizar',
        'text' => $e->getMessage(),
    ];
}

header('Location: ' . $destino);
exit();
