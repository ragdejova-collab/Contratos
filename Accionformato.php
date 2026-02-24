<?php
// Accionformato.php - VERSIÓN COMPLETA ACTUALIZADA CON MENSAJES
// Soporta: Contrato, Contrato de distribución, Adendum, Adendum de distribución,
// Uso de suelo, Licencia, Predial y ahora Deposito en garantia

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

$accion = isset($_POST['accion']) ? $_POST['accion'] : 'INSERT';

error_log("=== ACCIONFORMATO.PHP ===");
error_log("Acción: " . $accion);
error_log("POST completo: " . print_r($_POST, true));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['upload']) || isset($_POST['accion']))) {

    $tipo_documento = isset($_POST['tipo_documento']) ? $_POST['tipo_documento'] : '';

    // Campos siempre requeridos
    $campos_requeridos = ['sucursal', 'nsucursal', 'tipo_documento', 'nombre_archivo', 'ruta_archivo'];

    // TIPOS ESPECIALES
    if ($tipo_documento === 'Contrato' || $tipo_documento === 'Contrato de distribucion') {

        $campos_requeridos = array_merge($campos_requeridos,
            ['fecha_inicio', 'fecha_fin', 'arrendamiento', 'persona', 'incremento', 'adendum']
        );

        if ($tipo_documento === 'Contrato') {
            $campos_requeridos[] = 'deposito_garantia';
        }

    } elseif ($tipo_documento === 'Adendum' || $tipo_documento === 'Adendum de distribucion') {

        // No requieren fechas

    } elseif ($tipo_documento === 'Deposito en garantia') {

        // SOLO Monto y Meses
        $campos_requeridos = array_merge($campos_requeridos, ['deposito_monto', 'deposito_meses']);

    } else {

        // Otros tipos requieren fechas
        $campos_requeridos = array_merge($campos_requeridos, ['fecha_inicio', 'fecha_fin']);
    }


    // ---------- VALIDACIÓN ----------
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


    // ---------- CAPTURA DE CAMPOS ----------
    $sucursal_id = (int)$_POST['sucursal'];
    $nsucursal = trim($_POST['nsucursal']);
    $tipo_documento = trim($_POST['tipo_documento']);

    $fecha_inicio = isset($_POST['fecha_inicio']) ? trim($_POST['fecha_inicio']) : '';
    $fecha_fin = isset($_POST['fecha_fin']) ? trim($_POST['fecha_fin']) : '';

    // Validación fechas en tipos que la necesitan
    if (in_array($tipo_documento, ['Contrato', 'Contrato de distribucion', 'Uso de suelo', 'Licencia de funcionamiento', 'Predial'])) {

        if (empty($fecha_inicio) || empty($fecha_fin)) {
            $mensaje = "Error: Las fechas son obligatorias";
            $tipo_mensaje = "danger";
            return;
        }
    }

    // CAMPOS COMPARTIDOS
    $nombre_archivo = trim($_POST['nombre_archivo']);
    $ruta_archivo = trim($_POST['ruta_archivo']);
    $nombre_original = isset($_POST['nombre_original']) ? trim($_POST['nombre_original']) : '';
    $comentario = isset($_POST['comentario']) ? trim($_POST['comentario']) : '';

    $fecha_registro = date('Y-m-d');


    // ---------- CAMPOS ESPECIALES ----------

    // Contrato / Distribución
    $arrendamiento = '';
    $persona = '';
    $incremento = 0.00;
    $monto_incremento = 0.00;
    $adendum = '';
    $deposito = '';

    if ($tipo_documento === 'Contrato' || $tipo_documento === 'Contrato de distribucion') {
        $arrendamiento = trim($_POST['arrendamiento']);
        $persona = trim($_POST['persona']);
        $incremento = floatval($_POST['incremento']);
        $adendum = trim($_POST['adendum']);

        if ($tipo_documento === 'Contrato') {
            $deposito = trim($_POST['deposito_garantia']);
            $monto_incremento = floatval($_POST['monto_incremento'] ?? 0);
        }
    }

    // Deposito en garantia
    $monto = '';
    $meses = '';

    if ($tipo_documento === 'Deposito en garantia') {
        $monto = floatval($_POST['deposito_monto']);
        $meses = intval($_POST['deposito_meses']);
    }

    // Facturable (Permiso de publicidad y Contrato)
    $facturable = '';
    if ($tipo_documento === 'Permiso de publicidad' || $tipo_documento === 'Contrato') {
        $facturable = trim($_POST['facturable'] ?? '');
    }


    // ---------- OBTENER USUARIO ----------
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


    // ======================================================
    // ===================== ACTUALIZAR ======================
    // ======================================================

    if ($accion === 'UPDATE' && isset($_POST['registro_id'])) {

        $registro_id = (int)$_POST['registro_id'];
        $archivo_viejo = $_POST['archivo_viejo'] ?? '';

        $sql_update = "UPDATE RContratos SET
            Sucursal = ?,
            TipArch = ?,
            Arrendamiento = ?,
            Persona = ?,
            Finicio = ?,
            Ffinal = ?,
            Incremento = ?,
            IncrementoM = ?,
            Adendum = ?,
            Deposito = ?,
            Monto = ?,
            Meses = ?,
            Facturable = ?,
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
            "ssssssddssssssssissi",
            $nsucursal,
            $tipo_documento,
            $arrendamiento,
            $persona,
            $fecha_inicio,
            $fecha_fin,
            $incremento,
            $monto_incremento,
            $adendum,
            $deposito,
            $monto,
            $meses,
            $facturable,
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
            error_log("UPDATE exitoso - ID: " . $registro_id);
        } else {
            $mensaje = "Error al actualizar el documento: " . mysqli_error($conn);
            $tipo_mensaje = "danger";
            error_log("Error en UPDATE: " . mysqli_error($conn));
        }

        mysqli_stmt_close($stmt_update);

    } else {

        // ======================================================
        // ===================== INSERTAR ========================
        // ======================================================

        $sql = "INSERT INTO RContratos (
            Idsucursal,
            Sucursal,
            TipArch,
            Arrendamiento,
            Persona,
            Finicio,
            Ffinal,
            Incremento,
            IncrementoM,
            Adendum,
            Deposito,
            Monto,
            Meses,
            Facturable,
            Nombrepdf,
            Ruta,
            Nombreorigen,
            Usuario,
            Fregistro,
            Comentario
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "issssssddssssssssiss",
            $sucursal_id,
            $nsucursal,
            $tipo_documento,
            $arrendamiento,
            $persona,
            $fecha_inicio,
            $fecha_fin,
            $incremento,
            $monto_incremento,
            $adendum,
            $deposito,
            $monto,
            $meses,
            $facturable,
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
            error_log("INSERT exitoso - Nuevo ID: " . $nuevo_id);
        } else {
            $mensaje = "Error al agregar el documento: " . mysqli_error($conn);
            $tipo_mensaje = "danger";
            error_log("Error en INSERT: " . mysqli_error($conn));
        }

        mysqli_stmt_close($stmt);
    }

} else {
    $mensaje = "No se recibieron datos del formulario correctamente";
    $tipo_mensaje = "warning";
}

error_log("=== FIN ACCIONFORMATO.PHP ===");
?>