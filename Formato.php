<?php
session_start();

if (!isset($_SESSION["ID"]) || empty($_SESSION["ID"])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

$user_id = intval($_SESSION["ID"]);
$conn = mysqli_connect("localhost:3306", "INTCOM", "R@gdejova04", "Ajustes_");
if (!$conn) {
    die("Error en la conexión: " . mysqli_connect_error());
}

$result_sucursales = null;
$sql_sucursales = "SELECT Nombre, ID, Nsucursal FROM RTiendas WHERE Gerenteid = ? ORDER BY Nombre";
$stmt = mysqli_prepare($conn, $sql_sucursales);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result_sucursales = mysqli_stmt_get_result($stmt);
    mysqli_stmt_close($stmt);
}

$mensaje = "";
$tipo_mensaje = "";
$mostrar_confirmacion = false;
$procesar_confirmacion = false;

if (isset($_POST['confirmar_update']) && isset($_SESSION['temp_upload'])) {
    $procesar_confirmacion = true;
    $datos = $_SESSION['temp_upload'];

    if (!isset($datos['temp_file']) || !file_exists($datos['temp_file'])) {
        $mensaje = "Error: El archivo temporal ya no está disponible. Por favor, intente subir el archivo nuevamente.";
        $tipo_mensaje = "danger";
        unset($_SESSION['temp_upload']);
    } else {
        $nuevo_nombre = uniqid('pdf_', true) . '.pdf';
        $rutas_posibles = ['../Pdf/' . $nuevo_nombre, 'Pdf/' . $nuevo_nombre, './Pdf/' . $nuevo_nombre, '../../Pdf/' . $nuevo_nombre];

        $subido = false;
        $ruta_guardada = '';
        foreach ($rutas_posibles as $destino) {
            $carpeta = dirname($destino);
            if (!file_exists($carpeta)) {
                @mkdir($carpeta, 0777, true);
            }
            if (@copy($datos['temp_file'], $destino)) {
                $ruta_guardada = $destino;
                $subido = true;
                break;
            }
        }

        if ($subido) {
            $_POST['accion'] = 'UPDATE';
            $_POST['upload'] = true;
            $_POST['registro_id'] = $datos['registro_id'];
            $_POST['nombre_archivo'] = $nuevo_nombre;
            $_POST['ruta_archivo'] = $ruta_guardada;
            $_POST['nombre_original'] = $datos['nombre_original'];
            $_POST['sucursal'] = $datos['sucursal_id'];
            $_POST['nsucursal'] = $datos['nsucursal'];
            $_POST['tipo_documento'] = $datos['tipo_documento'];
            $_POST['nombre_empleado'] = $datos['nombre_empleado'];
            $_POST['numero_empleado'] = $datos['numero_empleado'];
            $_POST['fecha_pagare'] = $datos['fecha_pagare'];
            $_POST['aval'] = $datos['aval'];
            $_POST['nombre_aval'] = $datos['nombre_aval'];
            $_POST['monto_pagare'] = $datos['monto_pagare'];
            $_POST['comentario'] = $datos['comentario'];

            include('Accionformato.php');

            @unlink($datos['temp_file']);
            unset($_SESSION['temp_upload']);
            $procesar_confirmacion = false;
        } else {
            $mensaje = "Error al guardar el nuevo archivo.";
            $tipo_mensaje = "danger";
        }
    }
}

if (isset($_POST['cancelar_update'])) {
    if (isset($_SESSION['temp_upload']['temp_file'])) {
        @unlink($_SESSION['temp_upload']['temp_file']);
    }
    unset($_SESSION['temp_upload']);
    $mensaje = "Operación cancelada. No se realizaron cambios.";
    $tipo_mensaje = "info";
}

if (isset($_POST['upload']) && isset($_FILES['pdf_file']) && !$procesar_confirmacion) {
    $file = $_FILES['pdf_file'];

    $nombre_original = $file['name'];
    $tamano = $file['size'];
    $tmp_name = $file['tmp_name'];
    $error = $file['error'];

    $sucursal_id = $_POST['sucursal'] ?? '';
    $nsucursal = $_POST['nsucursal'] ?? '';
    $tipo_documento = $_POST['tipo_documento'] ?? '';

    $nombre_empleado = trim($_POST['nombre_empleado'] ?? '');
    $numero_empleado = trim($_POST['numero_empleado'] ?? '');
    $fecha_pagare = trim($_POST['fecha_pagare'] ?? '');
    $aval = trim($_POST['aval'] ?? '');
    $nombre_aval = trim($_POST['nombre_aval'] ?? '');
    $monto_pagare = trim($_POST['monto_pagare'] ?? '');
    $comentario = trim($_POST['comentario'] ?? '');

    $errores_upload = [
        UPLOAD_ERR_INI_SIZE => 'El archivo excede el tamaño máximo permitido en php.ini',
        UPLOAD_ERR_FORM_SIZE => 'El archivo excede el tamaño máximo permitido en el formulario',
        UPLOAD_ERR_PARTIAL => 'El archivo se subió parcialmente',
        UPLOAD_ERR_NO_FILE => 'No se subió ningún archivo',
        UPLOAD_ERR_NO_TMP_DIR => 'Falta la carpeta temporal',
        UPLOAD_ERR_CANT_WRITE => 'Error al escribir el archivo en el disco',
        UPLOAD_ERR_EXTENSION => 'Una extensión de PHP detuvo la subida del archivo'
    ];

    if ($error === 0) {
        $extension = strtolower(pathinfo($nombre_original, PATHINFO_EXTENSION));

        if ($extension === 'pdf') {
            if ($tamano <= 5000000) {
                $sql_check = "SELECT ID, Nombreorigen, Fregistro FROM Pagares WHERE Idsucursal = ? AND TipArch = ? LIMIT 1";
                $stmt_check = mysqli_prepare($conn, $sql_check);

                if ($stmt_check) {
                    mysqli_stmt_bind_param($stmt_check, "is", $sucursal_id, $tipo_documento);
                    mysqli_stmt_execute($stmt_check);
                    $result_check = mysqli_stmt_get_result($stmt_check);

                    if ($row_check = mysqli_fetch_assoc($result_check)) {
                        $temp_file_name = 'temp_' . uniqid() . '.pdf';
                        $temp_paths = ['../Pdf/' . $temp_file_name, 'Pdf/' . $temp_file_name, './Pdf/' . $temp_file_name];

                        $temp_guardado = false;
                        $temp_ruta_final = '';
                        foreach ($temp_paths as $temp_path) {
                            $carpeta_temp = dirname($temp_path);
                            if (!file_exists($carpeta_temp)) {
                                @mkdir($carpeta_temp, 0777, true);
                            }
                            if (@move_uploaded_file($tmp_name, $temp_path)) {
                                $temp_guardado = true;
                                $temp_ruta_final = $temp_path;
                                break;
                            }
                        }

                        if ($temp_guardado) {
                            $_SESSION['temp_upload'] = [
                                'temp_file' => $temp_ruta_final,
                                'nombre_original' => $nombre_original,
                                'sucursal_id' => $sucursal_id,
                                'nsucursal' => $nsucursal,
                                'tipo_documento' => $tipo_documento,
                                'nombre_empleado' => $nombre_empleado,
                                'numero_empleado' => $numero_empleado,
                                'fecha_pagare' => $fecha_pagare,
                                'aval' => $aval,
                                'nombre_aval' => $nombre_aval,
                                'monto_pagare' => $monto_pagare,
                                'comentario' => $comentario,
                                'registro_id' => $row_check['ID']
                            ];

                            $mostrar_confirmacion = true;
                            $mensaje = "<strong>⚠️ ATENCIÓN:</strong> Ya existe un documento de tipo <strong>'" . htmlspecialchars($tipo_documento) . "'</strong> para esta sucursal.<br><br>";
                            $mensaje .= "<strong>Documento actual:</strong><br>";
                            $mensaje .= "- Archivo: " . htmlspecialchars($row_check['Nombreorigen']) . "<br>";
                            $mensaje .= "- Fecha de registro: " . date('d/m/Y', strtotime($row_check['Fregistro'])) . "<br><br>";
                            $mensaje .= "¿Desea <strong>reemplazar</strong> el documento existente con el nuevo archivo?";
                            $tipo_mensaje = "warning";
                        } else {
                            $mensaje = "Error al guardar el archivo temporal. Verifica los permisos de la carpeta Pdf.";
                            $tipo_mensaje = "danger";
                        }
                    } else {
                        $nuevo_nombre = uniqid('pdf_', true) . '.pdf';
                        $rutas_posibles = ['../Pdf/' . $nuevo_nombre, 'Pdf/' . $nuevo_nombre, './Pdf/' . $nuevo_nombre, '../../Pdf/' . $nuevo_nombre];

                        $subido = false;
                        $ruta_guardada = '';
                        foreach ($rutas_posibles as $destino) {
                            $carpeta = dirname($destino);
                            if (!file_exists($carpeta)) {
                                @mkdir($carpeta, 0777, true);
                            }
                            if (@move_uploaded_file($tmp_name, $destino)) {
                                $ruta_guardada = $destino;
                                $subido = true;
                                break;
                            }
                        }

                        if ($subido) {
                            $_POST['nombre_archivo'] = $nuevo_nombre;
                            $_POST['ruta_archivo'] = $ruta_guardada;
                            $_POST['nombre_original'] = $nombre_original;
                            $_POST['sucursal'] = $sucursal_id;
                            $_POST['nsucursal'] = $nsucursal;
                            $_POST['tipo_documento'] = $tipo_documento;
                            $_POST['nombre_empleado'] = $nombre_empleado;
                            $_POST['numero_empleado'] = $numero_empleado;
                            $_POST['fecha_pagare'] = $fecha_pagare;
                            $_POST['aval'] = $aval;
                            $_POST['nombre_aval'] = $nombre_aval;
                            $_POST['monto_pagare'] = $monto_pagare;
                            $_POST['comentario'] = $comentario;

                            include('Accionformato.php');
                        } else {
                            $mensaje = "Error al subir el archivo. Verifica los permisos de la carpeta Pdf.";
                            $tipo_mensaje = "danger";
                        }
                    }
                    mysqli_stmt_close($stmt_check);
                }
            } else {
                $mensaje = "El archivo es demasiado grande. Máximo: 5MB";
                $tipo_mensaje = "warning";
            }
        } else {
            $mensaje = "Solo se permiten archivos PDF.";
            $tipo_mensaje = "warning";
        }
    } else {
        $mensaje = "Error al procesar el archivo: " . ($errores_upload[$error] ?? "Error desconocido (código: $error)");
        $tipo_mensaje = "danger";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Control de Pagares</title>
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/business-casual.css" rel="stylesheet">
</head>
<body>
<div class="brand">Control de Pagares</div>

<nav class="navbar navbar-default" role="navigation">
    <div class="container">
        <div class="navbar-header">
            <button type="button" class="navbar-toggle" data-toggle="collapse" data-target="#bs-example-navbar-collapse-1">
                <span class="sr-only">Toggle navigation</span>
                <span class="icon-bar"></span>
                <span class="icon-bar"></span>
                <span class="icon-bar"></span>
            </button>
            <a class="navbar-brand" href="index.html">Grupo Roma</a>
        </div>
        <div class="collapse navbar-collapse" id="bs-example-navbar-collapse-1">
            <ul class="nav navbar-nav">
                <li><a href="Logout.php">Salir</a></li>
                <li><a href="Miscontratos.php">Mis documentos</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container">
    <div class="row">
        <div class="box">
            <div class="col-lg-12">
                <hr>
                <h2 class="intro-text text-center">Carga de documentos</h2>
                <hr>
            </div>

            <?php if ($mensaje): ?>
                <div class="col-lg-12">
                    <div class="alert alert-<?php echo $tipo_mensaje; ?>"><?php echo $mensaje; ?></div>
                    <?php if ($mostrar_confirmacion): ?>
                        <form method="POST" class="text-center" style="margin-bottom:20px;">
                            <button type="submit" name="confirmar_update" class="btn btn-warning">Sí, reemplazar documento</button>
                            <button type="submit" name="cancelar_update" class="btn btn-default">No, cancelar</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!$mostrar_confirmacion): ?>
                <div class="col-lg-12">
                    <form role="form" action="" method="POST" enctype="multipart/form-data" id="uploadForm">
                        <div class="form-group">
                            <label>Sucursal:</label>
                            <select class="form-control" id="sucursal" name="sucursal" required>
                                <option value="">-- Seleccione una sucursal --</option>
                                <?php
                                if ($result_sucursales && mysqli_num_rows($result_sucursales) > 0) {
                                    mysqli_data_seek($result_sucursales, 0);
                                    while ($row = mysqli_fetch_assoc($result_sucursales)) {
                                        echo '<option value="' . htmlspecialchars($row['ID']) . '" data-nsucursal="' . htmlspecialchars($row['Nsucursal']) . '">' . htmlspecialchars($row['Nombre']) . '</option>';
                                    }
                                }
                                ?>
                            </select>
                            <input type="hidden" id="nsucursal" name="nsucursal" value="">
                        </div>

                        <div class="form-group">
                            <label>Tipo de documento:</label>
                            <select class="form-control" id="tipo_documento" name="tipo_documento" required>
                                <option value="">-- Seleccione --</option>
                                <option value="Pagare">Pagaré</option>
                                <option value="INE">INE</option>
                                <option value="Formato Inscripción Caja de Ahorro">Formato Inscripción Caja de Ahorro</option>
                            </select>
                        </div>

                        <div id="pagare_fields" style="display:none;">
                            <div class="form-group"><label>Nombre de Empleado:</label><input type="text" class="form-control" id="nombre_empleado" name="nombre_empleado"></div>
                            <div class="form-group"><label>Número de Empleado:</label><input type="text" class="form-control" id="numero_empleado" name="numero_empleado"></div>
                            <div class="form-group"><label>Fecha Pagaré:</label><input type="date" class="form-control" id="fecha_pagare" name="fecha_pagare"></div>
                            <div class="form-group">
                                <label>Aval:</label>
                                <select class="form-control" id="aval" name="aval">
                                    <option value="">-- Seleccione --</option>
                                    <option value="si">Sí</option>
                                    <option value="no">No</option>
                                </select>
                            </div>
                            <div class="form-group" id="nombre_aval_group" style="display:none;">
                                <label>Nombre del Aval:</label>
                                <input type="text" class="form-control" id="nombre_aval" name="nombre_aval">
                            </div>
                            <div class="form-group"><label>Monto del Pagaré:</label><input type="number" step="0.01" class="form-control" id="monto_pagare" name="monto_pagare"></div>
                        </div>

                        <div class="form-group">
                            <label>Comentario:</label>
                            <textarea class="form-control" id="comentario" name="comentario" rows="3"></textarea>
                        </div>

                        <div class="form-group">
                            <label>Archivo PDF:</label>
                            <input type="file" name="pdf_file" id="pdf_file" accept="application/pdf" required>
                        </div>

                        <button type="submit" name="upload" class="btn btn-primary">Guardar documento</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="js/jquery.js"></script>
<script src="js/bootstrap.min.js"></script>
<script>
    document.getElementById('sucursal').addEventListener('change', function () {
        const selected = this.options[this.selectedIndex];
        document.getElementById('nsucursal').value = selected.getAttribute('data-nsucursal') || '';
    });

    const tipo = document.getElementById('tipo_documento');
    const pagareFields = document.getElementById('pagare_fields');
    const aval = document.getElementById('aval');
    const nombreAvalGroup = document.getElementById('nombre_aval_group');

    function togglePagareFields() {
        const isPagare = tipo.value === 'Pagare';
        pagareFields.style.display = isPagare ? 'block' : 'none';

        ['nombre_empleado', 'numero_empleado', 'fecha_pagare', 'aval', 'monto_pagare'].forEach(id => {
            const el = document.getElementById(id);
            if (isPagare) {
                el.setAttribute('required', 'required');
            } else {
                el.removeAttribute('required');
                el.value = '';
            }
        });

        if (!isPagare) {
            nombreAvalGroup.style.display = 'none';
            document.getElementById('nombre_aval').removeAttribute('required');
            document.getElementById('nombre_aval').value = '';
        }
    }

    function toggleNombreAval() {
        const requiere = tipo.value === 'Pagare' && aval.value === 'si';
        nombreAvalGroup.style.display = requiere ? 'block' : 'none';
        const input = document.getElementById('nombre_aval');
        if (requiere) {
            input.setAttribute('required', 'required');
        } else {
            input.removeAttribute('required');
            input.value = '';
        }
    }

    tipo.addEventListener('change', function() {
        togglePagareFields();
        toggleNombreAval();
    });
    aval.addEventListener('change', toggleNombreAval);

    document.getElementById('uploadForm').addEventListener('submit', function (e) {
        if (tipo.value === 'Pagare' && aval.value === 'si' && !document.getElementById('nombre_aval').value.trim()) {
            e.preventDefault();
            alert('⚠️ Debes capturar el Nombre del Aval cuando seleccionas "Sí" en Aval.');
        }
    });
</script>
</body>
</html>
