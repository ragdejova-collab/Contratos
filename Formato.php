<?php
session_start();

// Verificar si hay sesión activa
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

// Filtrar sucursales por Gerenteid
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
$datos_existentes = null;
$procesar_confirmacion = false;

// Procesar confirmación de actualización
if (isset($_POST['confirmar_update']) && isset($_SESSION['temp_upload'])) {
    $procesar_confirmacion = true;
    $datos = $_SESSION['temp_upload'];
    
    if (!isset($datos['temp_file']) || !file_exists($datos['temp_file'])) {
        $mensaje = "Error: El archivo temporal ya no está disponible. Por favor, intente subir el archivo nuevamente.";
        $tipo_mensaje = "danger";
        unset($_SESSION['temp_upload']);
    } else {
        $nuevo_nombre = uniqid('pdf_', true) . '.pdf';
        
        $rutas_posibles = array(
            '../Pdf/' . $nuevo_nombre,
            'Pdf/' . $nuevo_nombre,
            './Pdf/' . $nuevo_nombre,
            '../../Pdf/' . $nuevo_nombre
        );
        
        $subido = false;
        $ruta_guardada = '';
        $archivo_temp = $datos['temp_file'];
        
        foreach ($rutas_posibles as $destino) {
            $carpeta = dirname($destino);
            
            if (!file_exists($carpeta)) {
                @mkdir($carpeta, 0777, true);
            }
            
            if (@copy($archivo_temp, $destino)) {
                $ruta_guardada = $destino;
                $subido = true;
                break;
            }
        }
        
        if ($subido) {
            // --- Pasar todas las variables necesarias a Accionformato.php vía $_POST ---
            $_POST['accion'] = 'UPDATE';
            $_POST['upload'] = true;
            $_POST['registro_id'] = $datos['registro_id'];
            $_POST['nombre_archivo'] = $nuevo_nombre;
            $_POST['ruta_archivo'] = $ruta_guardada;
            $_POST['nombre_original'] = $datos['nombre_original'];
            $_POST['sucursal'] = $datos['sucursal_id'];
            $_POST['nsucursal'] = $datos['nsucursal'];
            $_POST['tipo_documento'] = $datos['tipo_documento'];
            $_POST['arrendamiento'] = $datos['arrendamiento'];
            $_POST['persona'] = $datos['persona'];
            $_POST['fecha_inicio'] = $datos['fecha_inicio'];
            $_POST['fecha_fin'] = $datos['fecha_fin'];
            $_POST['incremento'] = $datos['incremento'];
            $_POST['adendum'] = $datos['adendum'];
            // campo antiguo de depósito en contrato (radio)
            $_POST['deposito_garantia'] = isset($datos['deposito_garantia']) ? $datos['deposito_garantia'] : '';
            // comentario general
            $_POST['comentario'] = isset($datos['comentario']) ? $datos['comentario'] : '';

            // --- NUEVOS campos para "Deposito en garantia" (solo meses y monto) ---
            $_POST['deposito_meses'] = isset($datos['deposito_meses']) ? $datos['deposito_meses'] : '';
            $_POST['deposito_monto'] = isset($datos['deposito_monto']) ? $datos['deposito_monto'] : '';

            $_POST['archivo_viejo'] = $datos['archivo_viejo'];
            
            include('Accionformato.php');
            
            @unlink($archivo_temp);
            unset($_SESSION['temp_upload']);
            $procesar_confirmacion = false;
            
        } else {
            $mensaje = "Error al guardar el nuevo archivo.";
            $tipo_mensaje = "danger";
        }
    }
}

// Cancelar actualización
if (isset($_POST['cancelar_update'])) {
    if (isset($_SESSION['temp_upload']['temp_file'])) {
        @unlink($_SESSION['temp_upload']['temp_file']);
    }
    unset($_SESSION['temp_upload']);
    $mensaje = "Operación cancelada. No se realizaron cambios.";
    $tipo_mensaje = "info";
}

// Procesar subida de PDF
if (isset($_POST['upload']) && isset($_FILES['pdf_file']) && !$procesar_confirmacion) {
    $file = $_FILES['pdf_file'];
    $nombre_original = $file['name'];
    $tipo_archivo = $file['type'];
    $tamano = $file['size'];
    $tmp_name = $file['tmp_name'];
    $error = $file['error'];
    
    $sucursal_id = isset($_POST['sucursal']) ? $_POST['sucursal'] : '';
    $nsucursal = isset($_POST['nsucursal']) ? $_POST['nsucursal'] : '';
    $tipo_documento = isset($_POST['tipo_documento']) ? $_POST['tipo_documento'] : '';
    $arrendamiento = isset($_POST['arrendamiento']) ? $_POST['arrendamiento'] : '';
    $persona = isset($_POST['persona']) ? $_POST['persona'] : '';
    $fecha_inicio = isset($_POST['fecha_inicio']) ? $_POST['fecha_inicio'] : '';
    $fecha_fin = isset($_POST['fecha_fin']) ? $_POST['fecha_fin'] : '';
    $incremento = isset($_POST['incremento']) ? $_POST['incremento'] : '';
    $adendum = isset($_POST['adendum']) ? $_POST['adendum'] : '';
    $deposito_garantia = isset($_POST['deposito_garantia']) ? $_POST['deposito_garantia'] : '';
    $comentario = isset($_POST['comentario']) ? $_POST['comentario'] : '';

    // --- NUEVOS campos de Depósito en garantía (solo meses y monto) ---
    $deposito_meses = isset($_POST['deposito_meses']) ? intval($_POST['deposito_meses']) : '';
    $deposito_monto = isset($_POST['deposito_monto']) ? floatval($_POST['deposito_monto']) : '';

    $errores_upload = array(
        UPLOAD_ERR_INI_SIZE => 'El archivo excede el tamaño máximo permitido en php.ini',
        UPLOAD_ERR_FORM_SIZE => 'El archivo excede el tamaño máximo permitido en el formulario',
        UPLOAD_ERR_PARTIAL => 'El archivo se subió parcialmente',
        UPLOAD_ERR_NO_FILE => 'No se subió ningún archivo',
        UPLOAD_ERR_NO_TMP_DIR => 'Falta la carpeta temporal',
        UPLOAD_ERR_CANT_WRITE => 'Error al escribir el archivo en el disco',
        UPLOAD_ERR_EXTENSION => 'Una extensión de PHP detuvo la subida del archivo'
    );
    
    if ($error === 0) {
            $extension = strtolower(pathinfo($nombre_original, PATHINFO_EXTENSION));
            
            if ($extension === 'pdf') {
                if ($tamano <= 5000000) {
                    
                    $sql_check = "SELECT ID, Nombrepdf, Ruta, Nombreorigen, Fregistro FROM RContratos 
                                  WHERE Idsucursal = ? AND TipArch = ? LIMIT 1";
                    $stmt_check = mysqli_prepare($conn, $sql_check);
                    
                    if ($stmt_check) {
                        mysqli_stmt_bind_param($stmt_check, "is", $sucursal_id, $tipo_documento);
                        mysqli_stmt_execute($stmt_check);
                        $result_check = mysqli_stmt_get_result($stmt_check);
                        
                        if ($row_check = mysqli_fetch_assoc($result_check)) {
                            
                            $temp_file_name = 'temp_' . uniqid() . '.pdf';
                            $temp_paths = array(
                                '../Pdf/' . $temp_file_name,
                                'Pdf/' . $temp_file_name,
                                './Pdf/' . $temp_file_name
                            );
                            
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
                                // Guardamos en session para confirmación, incluyendo los nuevos campos
                                $_SESSION['temp_upload'] = array(
                                    'temp_file' => $temp_ruta_final,
                                    'nombre_original' => $nombre_original,
                                    'sucursal_id' => $sucursal_id,
                                    'nsucursal' => $nsucursal,
                                    'tipo_documento' => $tipo_documento,
                                    'arrendamiento' => $arrendamiento,
                                    'persona' => $persona,
                                    'fecha_inicio' => $fecha_inicio,
                                    'fecha_fin' => $fecha_fin,
                                    'incremento' => $incremento,
                                    'adendum' => $adendum,
                                    'deposito_garantia' => $deposito_garantia,
                                    'comentario' => $comentario,
                                    // --- Nuevos campos deposito ---
                                    'deposito_meses' => $deposito_meses,
                                    'deposito_monto' => $deposito_monto,
                                    'registro_id' => $row_check['ID'],
                                    'archivo_viejo' => $row_check['Ruta']
                                );
                                
                                $mostrar_confirmacion = true;
                                $datos_existentes = $row_check;
                                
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
                            
                            $rutas_posibles = array(
                                '../Pdf/' . $nuevo_nombre,
                                'Pdf/' . $nuevo_nombre,
                                './Pdf/' . $nuevo_nombre,
                                '../../Pdf/' . $nuevo_nombre
                            );
                            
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
                                // Antes de incluir Accionformato.php, pasar los nuevos campos vía $_POST
                                $_POST['nombre_archivo'] = $nuevo_nombre;
                                $_POST['ruta_archivo'] = $ruta_guardada;
                                $_POST['nombre_original'] = $nombre_original;
                                $_POST['sucursal'] = $sucursal_id;
                                $_POST['nsucursal'] = $nsucursal;
                                $_POST['tipo_documento'] = $tipo_documento;
                                $_POST['arrendamiento'] = $arrendamiento;
                                $_POST['persona'] = $persona;
                                $_POST['fecha_inicio'] = $fecha_inicio;
                                $_POST['fecha_fin'] = $fecha_fin;
                                $_POST['incremento'] = $incremento;
                                $_POST['adendum'] = $adendum;
                                $_POST['deposito_garantia'] = $deposito_garantia;
                                $_POST['comentario'] = $comentario;
                                // nuevos campos deposito
                                $_POST['deposito_meses'] = $deposito_meses;
                                $_POST['deposito_monto'] = $deposito_monto;

                                include('Accionformato.php');
                                
                            } else {
                                $mensaje = "Error al subir el archivo. Verifica los permisos de la carpeta Pdf.";
                                $tipo_mensaje = "danger";
                            }
                        }
                        
                        mysqli_stmt_close($stmt_check);
                    }
                    
                } else {
                    $mensaje = "El archivo es demasiado grande. Tamaño: " . round($tamano/1024/1024, 2) . "MB. Máximo: 5MB";
                    $tipo_mensaje = "warning";
                }
            } else {
                $mensaje = "Solo se permiten archivos PDF. Extensión detectada: " . $extension;
                $tipo_mensaje = "warning";
            }
        } else {
            $mensaje = "Error al procesar el archivo: " . (isset($errores_upload[$error]) ? $errores_upload[$error] : "Error desconocido (código: $error)");
            $tipo_mensaje = "danger";
        }
    }


$fecha_actual = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Subir PDF - Ajustes de Inventario</title>
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/business-casual.css" rel="stylesheet">
    <style>
        .upload-zone {
            border: 3px dashed #ccc;
            border-radius: 10px;
            padding: 40px;
            text-align: center;
            background-color: #f9f9f9;
            transition: all 0.3s;
            cursor: pointer;
        }
        .upload-zone:hover {
            border-color: #337ab7;
            background-color: #f0f8ff;
        }
        .upload-zone.dragover {
            border-color: #5cb85c;
            background-color: #e8f5e9;
        }
        .file-icon {
            font-size: 60px;
            color: #777;
            margin-bottom: 20px;
        }
        .checkbox-group {
            margin: 10px 0;
        }
        .checkbox-group label {
            margin-right: 20px;
            font-weight: normal;
        }
        .section-title {
            font-weight: bold;
            margin-top: 20px;
            margin-bottom: 10px;
            color: #333;
        }
        .required-field::after {
            content: " *";
            color: red;
        }
        .confirmation-box {
            background-color: #fff3cd;
            border: 2px solid #ffc107;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        .btn-confirm {
            margin: 10px 5px;
        }
        .error-feedback {
            color: #d9534f;
            font-size: 13px;
            margin-top: 5px;
            display: none;
        }
        .has-error .form-control {
            border-color: #d9534f;
        }
        .conditional-field {
            display: none;
        }
        .conditional-field.visible {
            display: block;
        }

        /* Estilos para sección depósito en garantía */
        #deposito-section {
            display: none;
            margin-top: 15px;
            padding: 10px;
            border: 1px solid #e3e3e3;
            border-radius: 6px;
            background: #fafafa;
        }
    </style>
</head>

<body>

     <div class="brand">Archivo General de Contratos y Permisos</div>
    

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
                    <li><a href="Miscontratos.php">Mis contratos</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="row">
            <div class="box">
                <div class="col-lg-12">
                    <hr>
                    <h2 class="intro-text text-center">Datos sobre el documento</h2>
                    <hr>
                </div>

                <?php if ($mensaje): ?>
                <div class="col-lg-12">
                    <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible" role="alert">
                        <?php if (!$mostrar_confirmacion): ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <?php endif; ?>
                        <?php echo $mensaje; ?>
                    </div>
                    
                    <?php if ($mostrar_confirmacion): ?>
                    <div class="confirmation-box text-center">
                        <form method="POST" style="display: inline;">
                            <button type="submit" name="confirmar_update" class="btn btn-warning btn-lg btn-confirm">
                                <span class="glyphicon glyphicon-refresh"></span> Sí, reemplazar documento
                            </button>
                            <button type="submit" name="cancelar_update" class="btn btn-default btn-lg btn-confirm">
                                <span class="glyphicon glyphicon-remove"></span> No, cancelar
                            </button>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if (!$mostrar_confirmacion): ?>
                <div class="col-lg-12">
                    <form role="form" action="" method="POST" enctype="multipart/form-data" id="uploadForm">
                        
                        <!-- Sucursal -->
                        <div class="form-group">
                            <label for="sucursal" class="required-field">Sucursal:</label>
                            <select class="form-control" id="sucursal" name="sucursal" required>
                                <option value="">-- Seleccione una sucursal --</option>
                                <?php 
                                if ($result_sucursales && mysqli_num_rows($result_sucursales) > 0) {
                                    mysqli_data_seek($result_sucursales, 0);
                                    while ($row = mysqli_fetch_assoc($result_sucursales)) {
                                        echo '<option value="' . htmlspecialchars($row['ID']) . '" data-nsucursal="' . htmlspecialchars($row['Nsucursal']) . '">' . htmlspecialchars($row['Nombre']) . '</option>';
                                    }
                                } else {
                                    echo '<option value="" disabled>No hay sucursales disponibles</option>';
                                }
                                ?>
                            </select>
                            <input type="hidden" id="nsucursal" name="nsucursal" value="">
                        </div>

                        <!-- Tipo de Documento -->
                        <div class="form-group">
                            <label for="tipo_documento" class="required-field">Tipo de documento:</label>
                            <select class="form-control" id="tipo_documento" name="tipo_documento" required>
                                <option value="">-- Seleccione un tipo --</option>
                                <option value="Contrato">Contrato de arrendamiento</option>
                                <option value="Contrato de distribucion">Contrato de distribución</option>
                                <option value="Adendum">Adendum de arrendamiento</option>
                                <option value="Adendum de distribucion">Adendum de distribución</option>
                                <option value="Uso de suelo">Uso de suelo</option>
                                <option value="Licencia de funcionamiento">Licencia de funcionamiento</option>
                                <option value="Predial">Predial</option>

                                <!-- --- NUEVA OPCIÓN: Depósito en garantía --- -->
                                <option value="Deposito en garantia">Depósito en garantía</option>
								<!-- NUEVO -->
                                <option value="Permiso de publicidad">Permiso de publicidad</option>
                                <option value="Vo. Bo. de Protección Civil">Vo. Bo. de Protección Civil</option>
                            </select>
                        </div>

                        <!-- Campos que solo se muestran para Contrato y Contrato de distribución -->

                        <!-- Arrendamiento -->
                        <div class="form-group conditional-field" id="arrendamiento-group">
                            <div class="section-title required-field">Arrendamiento:</div>
                            <div class="checkbox-group">
                                <label>
                                    <input type="radio" name="arrendamiento" value="local"> Intercompañias
                                </label>
                                <label>
                                    <input type="radio" name="arrendamiento" value="externo"> Externo
                                </label>
                            </div>
                        </div>

                        <!-- Persona -->
                        <div class="form-group conditional-field" id="persona-group">
                            <div class="section-title required-field">Persona:</div>
                            <div class="checkbox-group">
                                <label>
                                    <input type="radio" name="persona" value="fisica"> Física
                                </label>
                                <label>
                                    <input type="radio" name="persona" value="moral"> Moral
                                </label>
                            </div>
                        </div>

                        <!-- Depósito en Garantía (NUEVO - solo para Contrato) -->
                        <div class="form-group conditional-field" id="deposito-group">
                            <div class="section-title required-field">¿Cuenta con depósito en garantía?</div>
                            <div class="checkbox-group">
                                <label>
                                    <input type="radio" name="deposito_garantia" value="si"> Sí
                                </label>
                                <label>
                                    <input type="radio" name="deposito_garantia" value="no"> No
                                </label>
                            </div>
                        </div>

                        <!-- NUEVO: Facturable (solo para Permiso de publicidad) -->
                        <div class="form-group conditional-field" id="facturable-group">
                            <div class="section-title required-field">Facturable:</div>
                            <div class="checkbox-group">
                                <label>
                                    <input type="radio" name="facturable" value="si"> Sí
                                </label>
                                <label>
                                    <input type="radio" name="facturable" value="no"> No
                                </label>
                            </div>
                        </div>

                        <!-- Sección específica: Depósito en garantía (Tipo de documento) -->

                        
                        <div id="deposito-section">
                            
                            <div class="form-group">
                                <label for="deposito_meses">Meses</label>
                                <input type="number" class="form-control" id="deposito_meses" name="deposito_meses" min="1" placeholder="Cantidad de meses (entero)">
                            </div>

                            <div class="form-group">
                                <label for="deposito_monto">Monto</label>
                                <input type="number" step="0.01" class="form-control" id="deposito_monto" name="deposito_monto" placeholder="Monto del depósito (decimal)">
                            </div>
                        </div>

                        <!-- Vigencia -->
                        <div class="form-group conditional-field" id="vigencia-group">
                            <div class="section-title required-field">Vigencia:</div>
                            <div class="row">
                                <div class="col-md-6">
                                    <label for="fecha_inicio">Inicio del contrato:</label>
                                    <input type="date" class="form-control" id="fecha_inicio" name="fecha_inicio">
                                </div>
                                <div class="col-md-6">
                                    <div id="fecha_fin_group">
                                        <label for="fecha_fin">Fin del contrato:</label>
                                        <input type="date" 
       class="form-control" 
       id="fecha_fin" 
       name="fecha_fin">
                                       <div class="error-feedback" id="fecha_fin_error">
    ⚠️ La fecha de fin debe ser posterior a la fecha de inicio
</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Incremento -->
                        <div class="form-group conditional-field" id="incremento-group">
                            <label for="incremento" class="required-field">% Incremento:</label>
                            <input type="number" class="form-control" id="incremento" name="incremento" 
                                   step="0.01" min="0" max="100" placeholder="Ej: 5.50">
                            <small class="help-block">Ingrese el porcentaje con hasta dos decimales</small>
                        </div>

                        <!-- Adendum -->
                        <div class="form-group conditional-field" id="adendum-group">
                            <div class="section-title required-field">Este contrato cuenta con Adendum:</div>
                            <div class="checkbox-group">
                                <label>
                                    <input type="radio" name="adendum" value="si"> Sí
                                </label>
                                <label>
                                    <input type="radio" name="adendum" value="no"> No
                                </label>
                            </div>
                        </div>

                        <!-- Comentarios (opcional) --> 
                        <!-- <-- Este es el único textarea de comentarios: se mantiene como 'comentario' --> 
                        <div class="form-group">
                            <label for="comentario" id="comentario-label">Comentarios <span id="comentario-required-text">(opcional)</span>:</label>
                            <textarea class="form-control" id="comentario" name="comentario" 
                                      rows="4" placeholder="Ingrese comentarios adicionales sobre el contrato..."></textarea>
                            <small class="help-block">Este campo es opcional. Puede agregar notas, observaciones o detalles adicionales.</small>
                        </div>

                        <!-- Subida de PDF -->
                        <div class="form-group">
                            <label for="pdf_file" class="required-field">Seleccionar archivo PDF:</label>
                            <div class="upload-zone" id="uploadZone">
                                <div class="file-icon">📄</div>
                                <h4>Arrastra tu archivo PDF aquí</h4>
                                <p>o haz clic para seleccionar</p>
                                <input type="file" name="pdf_file" id="pdf_file" accept="application/pdf" required style="display: none;">
                            </div>
                            <small class="help-block" style="color: red;">Tamaño máximo: 5MB</small>
                            <div id="fileName" style="margin-top: 10px; font-weight: bold; color: #337ab7;"></div>
                        </div>

                        <div class="form-group text-center">
                            <button type="submit" name="upload" class="btn btn-primary btn-lg">
                                <span class="glyphicon glyphicon-upload"></span> Subir Archivo
                            </button>
                        </div>

                    </form>
                </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script>
        const fechaActual = '<?php echo $fecha_actual; ?>';
        
        // Capturar el Nsucursal cuando se selecciona una sucursal
        document.getElementById('sucursal').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const nsucursal = selectedOption.getAttribute('data-nsucursal');
            document.getElementById('nsucursal').value = nsucursal;
        });

        // Mostrar/ocultar campos condicionales según el tipo de documento
        document.getElementById('tipo_documento').addEventListener('change', function() {
            const tipoDocumento = this.value;
            const camposCondicionales = [
            'arrendamiento-group',
            'persona-group',
            'deposito-group',
            'facturable-group', // NUEVO
            'incremento-group',
            'adendum-group'
          ];
            // Ocultar todos los campos condicionales primero
            camposCondicionales.forEach(campo => {
                document.getElementById(campo).classList.remove('visible');
            });

            // Ocultar sección depósito (tipo) por defecto
            document.getElementById('deposito-section').style.display = 'none';

            // VIGENCIA siempre visible por defecto (se ajusta abajo)
            document.getElementById('vigencia-group').classList.add('visible');

            // Limpiar valores de campos condicionales
            document.querySelectorAll('input[name="arrendamiento"]').forEach(el => el.checked = false);
            document.querySelectorAll('input[name="persona"]').forEach(el => el.checked = false);
            document.querySelectorAll('input[name="deposito_garantia"]').forEach(el => el.checked = false);
            document.querySelectorAll('input[name="adendum"]').forEach(el => el.checked = false);
            document.querySelectorAll('input[name="facturable"]').forEach(el => el.checked = false); // NUEVO
            document.getElementById('incremento').value = '';
            // Resetear requerido en campos de depósito tipo
            document.getElementById('deposito_meses').removeAttribute('required');
            document.getElementById('deposito_monto').removeAttribute('required');
            document.getElementById('comentario').removeAttribute('required');
            document.getElementById('comentario-required-text').textContent = '(opcional)';

            // Si es "Deposito en garantia", mostrar SOLO los 2 inputs de depósito (ocultar todo lo demás)
            if (tipoDocumento === 'Deposito en garantia') {
                // ocultar campos de contrato (si están visibles)
                camposCondicionales.forEach(campo => {
                    document.getElementById(campo).classList.remove('visible');
                });
                // ocultar vigencia
                document.getElementById('vigencia-group').classList.remove('visible');

                // mostrar sección depósito (tipo)
                document.getElementById('deposito-section').style.display = 'block';

                // marcar como requeridos los campos del depósito
                document.getElementById('deposito_meses').setAttribute('required', 'required');
                document.getElementById('deposito_monto').setAttribute('required', 'required');

                // Remover requeridos de otros campos
                document.querySelectorAll('input[name="arrendamiento"]').forEach(el => el.removeAttribute('required'));
                document.querySelectorAll('input[name="persona"]').forEach(el => el.removeAttribute('required'));
                document.querySelectorAll('input[name="deposito_garantia"]').forEach(el => el.removeAttribute('required'));
                document.querySelectorAll('input[name="adendum"]').forEach(el => el.removeAttribute('required'));
                document.getElementById('incremento').removeAttribute('required');
            }
            // Si es "Contrato", mostramos todos los campos condicionles (incluyendo el radio de depósito)
            else if (tipoDocumento === 'Contrato') {
                camposCondicionales.forEach(campo => {
                    document.getElementById(campo).classList.add('visible');
                });

                // Marcar como requeridos
                // (Usamos querySelector para el primer elemento; si no existiera, no rompe)
                let arr = document.querySelector('input[name="arrendamiento"]');
                if (arr) arr.setAttribute('required', 'required');
                let per = document.querySelector('input[name="persona"]');
                if (per) per.setAttribute('required', 'required');
                document.querySelectorAll('input[name="deposito_garantia"]').forEach(el => el.setAttribute('required', 'required'));
                document.querySelectorAll('input[name="adendum"]').forEach(el => el.setAttribute('required', 'required'));
                document.getElementById('fecha_inicio').setAttribute('required', 'required');
                document.getElementById('fecha_fin').setAttribute('required', 'required');
                document.getElementById('incremento').setAttribute('required', 'required');
                document.getElementById('vigencia-group').classList.add('visible');
            } else if (tipoDocumento === 'Contrato de distribucion') {
                // Si es "Contrato de distribución", mostrar campos SIN depósito
                const camposSinDeposito = [
                    'arrendamiento-group',
                    'persona-group',
                    'incremento-group',
                    'adendum-group'
                ];
                
                camposSinDeposito.forEach(campo => {
                    document.getElementById(campo).classList.add('visible');
                });

                // Marcar como requeridos (sin depósito)
                let arr2 = document.querySelector('input[name="arrendamiento"]');
                if (arr2) arr2.setAttribute('required', 'required');
                let per2 = document.querySelector('input[name="persona"]');
                if (per2) per2.setAttribute('required', 'required');
                document.querySelectorAll('input[name="adendum"]').forEach(el => el.setAttribute('required', 'required'));
                document.getElementById('fecha_inicio').setAttribute('required', 'required');
                document.getElementById('fecha_fin').setAttribute('required', 'required');
                document.getElementById('incremento').setAttribute('required', 'required');
                document.getElementById('vigencia-group').classList.add('visible');
                
                // Remover requerido de depósito
                document.querySelectorAll('input[name="deposito_garantia"]').forEach(el => el.removeAttribute('required'));
             } else if (tipoDocumento === 'Permiso de publicidad') { // NUEVO
                // Mostrar solo Facturable y Vigencia
                document.getElementById('facturable-group').classList.add('visible');
                document.getElementById('vigencia-group').classList.add('visible');

                // Marcar como requeridos
                document.querySelectorAll('input[name="facturable"]').forEach(el => el.setAttribute('required', 'required'));
                document.getElementById('fecha_inicio').setAttribute('required', 'required');
                document.getElementById('fecha_fin').setAttribute('required', 'required');

                // Quitar requeridos de campos que no aplican
                document.querySelectorAll('input[name="arrendamiento"]').forEach(el => el.removeAttribute('required'));
                document.querySelectorAll('input[name="persona"]').forEach(el => el.removeAttribute('required'));
                document.querySelectorAll('input[name="deposito_garantia"]').forEach(el => el.removeAttribute('required'));
                document.querySelectorAll('input[name="adendum"]').forEach(el => el.removeAttribute('required'));
                document.getElementById('incremento').removeAttribute('required');
                document.getElementById('deposito_meses').removeAttribute('required');
                document.getElementById('deposito_monto').removeAttribute('required');

            } else if (tipoDocumento === 'Vo. Bo. de Protección Civil') {
                document.getElementById('fecha_inicio').setAttribute('required', 'required');
                document.getElementById('fecha_fin').setAttribute('required', 'required');
                document.getElementById('comentario').setAttribute('required', 'required');
                document.getElementById('comentario-required-text').textContent = '(requerido)';
                document.getElementById('vigencia-group').classList.add('visible');

                document.querySelectorAll('input[name="arrendamiento"]').forEach(el => el.removeAttribute('required'));
                document.querySelectorAll('input[name="persona"]').forEach(el => el.removeAttribute('required'));
                document.querySelectorAll('input[name="deposito_garantia"]').forEach(el => el.removeAttribute('required'));
                document.querySelectorAll('input[name="adendum"]').forEach(el => el.removeAttribute('required'));
                document.querySelectorAll('input[name="facturable"]').forEach(el => el.removeAttribute('required'));
                document.getElementById('incremento').removeAttribute('required');
                document.getElementById('deposito_meses').removeAttribute('required');
                document.getElementById('deposito_monto').removeAttribute('required');
            } else {
                // Otros tipos (Uso de suelo, Licencia, Predial): requieren vigencia pero no campos adicionales
                document.querySelectorAll('input[name="arrendamiento"]').forEach(el => el.removeAttribute('required'));
                document.querySelectorAll('input[name="persona"]').forEach(el => el.removeAttribute('required'));
                document.querySelectorAll('input[name="deposito_garantia"]').forEach(el => el.removeAttribute('required'));
                document.querySelectorAll('input[name="adendum"]').forEach(el => el.removeAttribute('required'));
                document.getElementById('incremento').removeAttribute('required');
                document.getElementById('fecha_inicio').setAttribute('required', 'required');
                document.getElementById('fecha_fin').setAttribute('required', 'required');
                document.getElementById('vigencia-group').classList.add('visible');
            }
        });

        // Funcionalidad de drag and drop
        const uploadZone = document.getElementById('uploadZone');
        const fileInput = document.getElementById('pdf_file');
        const fileName = document.getElementById('fileName');

        if (uploadZone && fileInput) {
            uploadZone.addEventListener('click', () => {
                fileInput.click();
            });

            uploadZone.addEventListener('dragover', (e) => {
                e.preventDefault();
                uploadZone.classList.add('dragover');
            });

            uploadZone.addEventListener('dragleave', () => {
                uploadZone.classList.remove('dragover');
            });

            uploadZone.addEventListener('drop', (e) => {
                e.preventDefault();
                uploadZone.classList.remove('dragover');
                
                const files = e.dataTransfer.files;
                if (files.length > 0) {
                    fileInput.files = files;
                    mostrarNombreArchivo(files[0]);
                }
            });

            fileInput.addEventListener('change', (e) => {
                if (e.target.files.length > 0) {
                    mostrarNombreArchivo(e.target.files[0]);
                }
            });
        }

        function mostrarNombreArchivo(file) {
            if (fileName) {
                fileName.textContent = '✓ Archivo seleccionado: ' + file.name;
            }
        }

        // Validar fechas
        const fechaInicio = document.getElementById('fecha_inicio');
        const fechaFin = document.getElementById('fecha_fin');
        const fechaFinError = document.getElementById('fecha_fin_error');
        const fechaFinGroup = document.getElementById('fecha_fin_group');
        
        if (fechaInicio && fechaFin) {
            fechaInicio.addEventListener('change', function() {
    validarFechas();
    if (this.value) {
        fechaFin.setAttribute('min', this.value);
    }
});
            
            fechaFin.addEventListener('change', validarFechas);
            fechaFin.addEventListener('blur', validarFechas);
        }

        function validarFechas() {
    const inicio = fechaInicio.value;
    const fin = fechaFin.value;
    
    fechaFinGroup.classList.remove('has-error');
    fechaFinError.style.display = 'none';
    
    // Solo validar que fecha fin sea mayor que fecha inicio
    if (fin && inicio && fin < inicio) {
        fechaFinGroup.classList.add('has-error');
        fechaFinError.style.display = 'block';
        alert('⚠️ La fecha de fin del contrato debe ser posterior a la fecha de inicio.\n\nFecha inicio: ' + formatearFecha(inicio) + '\nFecha fin: ' + formatearFecha(fin));
        return false;
    }
    
    return true;
}
        
        function formatearFecha(fecha) {
            const partes = fecha.split('-');
            return partes[2] + '/' + partes[1] + '/' + partes[0];
        }
        
        // Validación antes de enviar el formulario
        document.getElementById('uploadForm').addEventListener('submit', function(e) {
            const tipoDocumento = document.getElementById('tipo_documento').value;
            const fechaInicio = document.getElementById('fecha_inicio').value;
            const fechaFin = document.getElementById('fecha_fin').value;
			
			
			
			
			
			// NUEVO: Validar Permiso de publicidad
            if (tipoDocumento === 'Permiso de publicidad') {
                const facturableChecked = document.querySelector('input[name="facturable"]:checked');

                if (!facturableChecked) {
                    e.preventDefault();
                    alert('⚠️ Por favor, indica si el Permiso de publicidad es Facturable (Sí o No).');
                    return false;
                }

                if (!fechaInicio || !fechaFin) {
                    e.preventDefault();
                    alert('⚠️ Por favor, completa las fechas de vigencia.');
                    return false;
                }

                if (!validarFechas()) {
                    e.preventDefault();
                    return false;
                }

                return true;
            }

           
			
			
			
			
			

            if (tipoDocumento === 'Vo. Bo. de Protección Civil') {
                const comentario = document.getElementById('comentario').value.trim();

                if (!fechaInicio || !fechaFin) {
                    e.preventDefault();
                    alert('⚠️ Por favor, completa las fechas de vigencia.');
                    return false;
                }

                if (!comentario) {
                    e.preventDefault();
                    alert('⚠️ Para Vo. Bo. de Protección Civil, el campo Comentarios es obligatorio.');
                    return false;
                }

                if (!validarFechas()) {
                    e.preventDefault();
                    return false;
                }

                return true;
            }

            // Si es Deposito en garantia, validar solo los 2 campos nuevos
            if (tipoDocumento === 'Deposito en garantia') {
                const meses = document.getElementById('deposito_meses').value;
                const monto = document.getElementById('deposito_monto').value;

                if (!meses || parseInt(meses) <= 0) {
                    e.preventDefault();
                    alert('⚠️ Por favor, indique la cantidad de meses (entero mayor a 0) para el depósito en garantía.');
                    return false;
                }

                if (!monto || parseFloat(monto) <= 0) {
                    e.preventDefault();
                    alert('⚠️ Por favor, indique el monto (decimal mayor a 0) del depósito en garantía.');
                    return false;
                }

                // Ok — no validar vigencia u otros campos
                return true;
            }

            // Validar según el tipo de documento
            if (tipoDocumento === 'Adendum' || tipoDocumento === 'Adendum de distribucion') {
                // Para Adendum no se requieren fechas ni campos adicionales
                return true;
            }

            // Para otros tipos, validar que vigencia esté completa
            if (!fechaInicio || !fechaFin) {
                e.preventDefault();
                alert('⚠️ Por favor, completa las fechas de vigencia.');
                return false;
            }

            // Si es Contrato, validar TODOS los campos incluyendo depósito
            if (tipoDocumento === 'Contrato') {
                const arrendamientoChecked = document.querySelector('input[name="arrendamiento"]:checked');
                const personaChecked = document.querySelector('input[name="persona"]:checked');
                const depositoChecked = document.querySelector('input[name="deposito_garantia"]:checked');
                const adendumChecked = document.querySelector('input[name="adendum"]:checked');
                const incremento = document.getElementById('incremento').value;

                if (!arrendamientoChecked || !personaChecked || !depositoChecked || !adendumChecked || !incremento) {
                    e.preventDefault();
                    alert('⚠️ Por favor, completa todos los campos requeridos para Contrato.');
                    return false;
                }

                if (!validarFechas()) {
                    e.preventDefault();
                    return false;
                }
            } else if (tipoDocumento === 'Contrato de distribucion') {
                // Si es Contrato de distribución, validar campos SIN depósito
                const arrendamientoChecked = document.querySelector('input[name="arrendamiento"]:checked');
                const personaChecked = document.querySelector('input[name="persona"]:checked');
                const adendumChecked = document.querySelector('input[name="adendum"]:checked');
                const incremento = document.getElementById('incremento').value;

                if (!arrendamientoChecked || !personaChecked || !adendumChecked || !incremento) {
                    e.preventDefault();
                    alert('⚠️ Por favor, completa todos los campos requeridos para Contrato de distribución.');
                    return false;
                }

                if (!validarFechas()) {
                    e.preventDefault();
                    return false;
                }
            } else {
                // Para otros tipos de documento, solo validar las fechas
                if (!validarFechas()) {
                    e.preventDefault();
                    return false;
                }
            }
        });
    </script>
     <footer>
        <div class="container">
            <div class="row">
                <div class="col-lg-12 text-center">
                    <p>Diseño © Depto. Inteligencia Comercial</p>
                </div>
            </div>
        </div>
    </footer>

</body>
    
</html>