<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($conn)) {
    $conn = mysqli_connect("localhost:3306", "INTCOM", "R@gdejova04", "Ajustes_");
    if (!$conn) {
        die("Error en la conexión: " . mysqli_connect_error());
    }
    mysqli_set_charset($conn, "utf8");
}

$accion = $_POST['accion'] ?? 'INSERT';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['upload']) || isset($_POST['accion']))) {
    $tipo_documento = trim($_POST['tipo_documento'] ?? '');

    $campos_requeridos = ['sucursal', 'nsucursal', 'tipo_documento', 'nombre_archivo', 'ruta_archivo'];

    if ($tipo_documento === 'Pagare') {
        $campos_requeridos = array_merge($campos_requeridos, ['nombre_empleado', 'numero_empleado', 'fecha_pagare', 'aval', 'monto_pagare']);

        if (strtolower(trim($_POST['aval'] ?? '')) === 'si') {
            $campos_requeridos[] = 'nombre_aval';
        }
    }

    $errores_validacion = [];
    foreach ($campos_requeridos as $campo) {
        if (!isset($_POST[$campo]) || (is_string($_POST[$campo]) && trim($_POST[$campo]) === '')) {
            $errores_validacion[] = "El campo " . ucfirst(str_replace('_', ' ', $campo)) . " es obligatorio";
        }
    }

    if (!empty($errores_validacion)) {
        $mensaje = "Errores de validación:<br>- " . implode("<br>- ", $errores_validacion);
        $tipo_mensaje = "danger";
        return;
    }

    $sucursal_id = (int)$_POST['sucursal'];
    $nsucursal = trim($_POST['nsucursal']);

    $nombre_archivo = trim($_POST['nombre_archivo']);
    $ruta_archivo = trim($_POST['ruta_archivo']);
    $nombre_original = trim($_POST['nombre_original'] ?? '');
    $comentario = trim($_POST['comentario'] ?? '');

    $fecha_pagare = trim($_POST['fecha_pagare'] ?? '');
    $aval = trim($_POST['aval'] ?? '');
    $nombre_aval = trim($_POST['nombre_aval'] ?? '');
    $nombre_empleado = trim($_POST['nombre_empleado'] ?? '');
    $nempleado = trim($_POST['numero_empleado'] ?? '');
    $monto = (float)($_POST['monto_pagare'] ?? 0);

    if ($tipo_documento !== 'Pagare') {
        $fecha_pagare = '';
        $aval = '';
        $nombre_aval = '';
        $nombre_empleado = '';
        $nempleado = '';
        $monto = 0;
    }

    $fecha_registro = date('Y-m-d');

    $usuario_id = 0;
    if (isset($_SESSION['Username'])) {
        $username = $_SESSION['Username'];
        $sql_user = "SELECT ID FROM RUsuarios WHERE Username = ?";
        $stmt_user = mysqli_prepare($conn, $sql_user);
        mysqli_stmt_bind_param($stmt_user, "s", $username);
        mysqli_stmt_execute($stmt_user);
        $result_user = mysqli_stmt_get_result($stmt_user);
        if ($row_user = mysqli_fetch_assoc($result_user)) {
            $usuario_id = (int)$row_user['ID'];
        }
        mysqli_stmt_close($stmt_user);
    }

    if ($accion === 'UPDATE' && isset($_POST['registro_id'])) {
        $registro_id = (int)$_POST['registro_id'];

        $sql_update = "UPDATE Pagares SET
            Sucursal = ?,
            TipArch = ?,
            FechaPagare = ?,
            Aval = ?,
            NombreAval = ?,
            NombreEmpleado = ?,
            Nempleado = ?,
            Monto = ?,
            Nombrepdf = ?,
            Ruta = ?,
            Nombreorigen = ?,
            Usuario = ?,
            Fregistro = ?,
            Comentario = ?
        WHERE ID = ?";

        $stmt_update = mysqli_prepare($conn, $sql_update);
        mysqli_stmt_bind_param(
            $stmt_update,
            "sssssssdsssissi",
            $nsucursal,
            $tipo_documento,
            $fecha_pagare,
            $aval,
            $nombre_aval,
            $nombre_empleado,
            $nempleado,
            $monto,
            $nombre_archivo,
            $ruta_archivo,
            $nombre_original,
            $usuario_id,
            $fecha_registro,
            $comentario,
            $registro_id
        );

        if (mysqli_stmt_execute($stmt_update)) {
            $mensaje = "✓ Documento actualizado exitosamente";
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Error al actualizar el documento: " . mysqli_error($conn);
            $tipo_mensaje = "danger";
        }

        mysqli_stmt_close($stmt_update);
    } else {
        $sql = "INSERT INTO Pagares (
            Idsucursal,
            Sucursal,
            TipArch,
            FechaPagare,
            Aval,
            NombreAval,
            NombreEmpleado,
            Nempleado,
            Monto,
            Nombrepdf,
            Ruta,
            Nombreorigen,
            Usuario,
            Fregistro,
            Comentario
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param(
            $stmt,
            "isssssssdsssiss",
            $sucursal_id,
            $nsucursal,
            $tipo_documento,
            $fecha_pagare,
            $aval,
            $nombre_aval,
            $nombre_empleado,
            $nempleado,
            $monto,
            $nombre_archivo,
            $ruta_archivo,
            $nombre_original,
            $usuario_id,
            $fecha_registro,
            $comentario
        );

        if (mysqli_stmt_execute($stmt)) {
            $nuevo_id = mysqli_insert_id($conn);
            $mensaje = "✓ Documento agregado exitosamente (ID: {$nuevo_id})";
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Error al agregar el documento: " . mysqli_error($conn);
            $tipo_mensaje = "danger";
        }

        mysqli_stmt_close($stmt);
    }
} else {
    $mensaje = "No se recibieron datos del formulario correctamente";
    $tipo_mensaje = "warning";
}
?>
