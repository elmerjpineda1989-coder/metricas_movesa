<?php
/**
 * BI Dashboard - Cargar Histórico
 * Template para agregar dropdowns de fecha y botón de carga
 */

// Inicializar variables
$mesActual = date('m');
$anoActual = date('Y');
$fechaInicio = null;
$fechaFin = null;
$mensaje = '';
$tipoMensaje = '';

// Si se envía el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cargar_historico'])) {

    // Validar que se hayan seleccionado fechas
    if (empty($_POST['mes_inicio']) || empty($_POST['ano_inicio']) ||
        empty($_POST['mes_fin']) || empty($_POST['ano_fin'])) {
        $mensaje = 'Por favor selecciona las fechas de inicio y fin';
        $tipoMensaje = 'error';
    } else {
        // Construir fechas
        $mesInicio = str_pad($_POST['mes_inicio'], 2, '0', STR_PAD_LEFT);
        $anoInicio = $_POST['ano_inicio'];
        $mesFin = str_pad($_POST['mes_fin'], 2, '0', STR_PAD_LEFT);
        $anoFin = $_POST['ano_fin'];

        $fechaInicio = "{$anoInicio}-{$mesInicio}-01";
        $fechaFin = "{$anoFin}-{$mesFin}-" . date('t', mktime(0, 0, 0, $mesFin, 1, $anoFin));

        // Validar que fecha fin >= fecha inicio
        if (strtotime($fechaFin) < strtotime($fechaInicio)) {
            $mensaje = 'La fecha final debe ser igual o mayor a la fecha inicial';
            $tipoMensaje = 'error';
        } else {
            // Ejecutar el stored procedure
            try {
                // Aquí va tu conexión SQL Server
                // $conn = new PDO('sqlsrv:Server=YOUR_SERVER;Database=MOVESA', 'user', 'password');

                // Preparar y ejecutar el SP
                // $stmt = $conn->prepare("EXEC [dbo].[usp_InvDashboard_CargarHistorico] @FechaInicio = ?, @FechaFin = ?");
                // $stmt->execute([$fechaInicio, $fechaFin]);

                // Por ahora, mostrar mensaje de éxito
                $mensaje = "✓ Carga iniciada para el período {$fechaInicio} a {$fechaFin}. Revisando logs del servidor...";
                $tipoMensaje = 'success';

                // IMPORTANTE: Implementar manejo de errores y logging adecuado

            } catch (Exception $e) {
                $mensaje = 'Error al procesar: ' . $e->getMessage();
                $tipoMensaje = 'error';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BI Dashboard - Cargar Histórico</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            padding: 40px;
        }

        h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 28px;
        }

        .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 14px;
        }

        .mensaje {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 25px;
            font-weight: 500;
        }

        .mensaje.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .mensaje.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 14px;
        }

        select {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            font-size: 14px;
            background-color: #f9f9f9;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        select:hover {
            border-color: #667eea;
            background-color: #fff;
        }

        select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.3);
            background-color: #fff;
        }

        .section-title {
            font-size: 12px;
            font-weight: 700;
            color: #667eea;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 15px;
            margin-top: 10px;
        }

        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 35px;
        }

        button {
            flex: 1;
            padding: 12px 20px;
            font-size: 15px;
            font-weight: 600;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-cargar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-cargar:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-cargar:active {
            transform: translateY(0);
        }

        .btn-limpiar {
            background-color: #f0f0f0;
            color: #333;
        }

        .btn-limpiar:hover {
            background-color: #e0e0e0;
        }

        .info-box {
            background-color: #f0f4ff;
            border-left: 4px solid #667eea;
            padding: 15px;
            border-radius: 5px;
            font-size: 13px;
            color: #555;
            margin-top: 25px;
            line-height: 1.6;
        }

        .info-box strong {
            color: #667eea;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📊 BI Dashboard</h1>
        <p class="subtitle">Cargar datos históricos de inventario</p>

        <?php if (!empty($mensaje)): ?>
            <div class="mensaje <?php echo $tipoMensaje; ?>">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <!-- FECHA INICIO -->
            <div class="section-title">Período de Inicio</div>
            <div class="form-row">
                <div class="form-group">
                    <label for="mes_inicio">Mes</label>
                    <select id="mes_inicio" name="mes_inicio" required>
                        <option value="">Seleccionar mes...</option>
                        <option value="01" <?php echo $_POST['mes_inicio'] ?? '' == '01' ? 'selected' : ''; ?>>Enero</option>
                        <option value="02" <?php echo $_POST['mes_inicio'] ?? '' == '02' ? 'selected' : ''; ?>>Febrero</option>
                        <option value="03" <?php echo $_POST['mes_inicio'] ?? '' == '03' ? 'selected' : ''; ?>>Marzo</option>
                        <option value="04" <?php echo $_POST['mes_inicio'] ?? '' == '04' ? 'selected' : ''; ?>>Abril</option>
                        <option value="05" <?php echo $_POST['mes_inicio'] ?? '' == '05' ? 'selected' : ''; ?>>Mayo</option>
                        <option value="06" <?php echo $_POST['mes_inicio'] ?? '' == '06' ? 'selected' : ''; ?>>Junio</option>
                        <option value="07" <?php echo $_POST['mes_inicio'] ?? '' == '07' ? 'selected' : ''; ?>>Julio</option>
                        <option value="08" <?php echo $_POST['mes_inicio'] ?? '' == '08' ? 'selected' : ''; ?>>Agosto</option>
                        <option value="09" <?php echo $_POST['mes_inicio'] ?? '' == '09' ? 'selected' : ''; ?>>Septiembre</option>
                        <option value="10" <?php echo $_POST['mes_inicio'] ?? '' == '10' ? 'selected' : ''; ?>>Octubre</option>
                        <option value="11" <?php echo $_POST['mes_inicio'] ?? '' == '11' ? 'selected' : ''; ?>>Noviembre</option>
                        <option value="12" <?php echo $_POST['mes_inicio'] ?? '' == '12' ? 'selected' : ''; ?>>Diciembre</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="ano_inicio">Año</label>
                    <select id="ano_inicio" name="ano_inicio" required>
                        <option value="">Seleccionar año...</option>
                        <?php
                        $anoActual = (int)date('Y');
                        for ($ano = $anoActual - 5; $ano <= $anoActual + 1; $ano++):
                        ?>
                            <option value="<?php echo $ano; ?>" <?php echo $_POST['ano_inicio'] ?? '' == $ano ? 'selected' : ''; ?>>
                                <?php echo $ano; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>

            <!-- FECHA FIN -->
            <div class="section-title" style="margin-top: 25px;">Período de Fin</div>
            <div class="form-row">
                <div class="form-group">
                    <label for="mes_fin">Mes</label>
                    <select id="mes_fin" name="mes_fin" required>
                        <option value="">Seleccionar mes...</option>
                        <option value="01" <?php echo $_POST['mes_fin'] ?? '' == '01' ? 'selected' : ''; ?>>Enero</option>
                        <option value="02" <?php echo $_POST['mes_fin'] ?? '' == '02' ? 'selected' : ''; ?>>Febrero</option>
                        <option value="03" <?php echo $_POST['mes_fin'] ?? '' == '03' ? 'selected' : ''; ?>>Marzo</option>
                        <option value="04" <?php echo $_POST['mes_fin'] ?? '' == '04' ? 'selected' : ''; ?>>Abril</option>
                        <option value="05" <?php echo $_POST['mes_fin'] ?? '' == '05' ? 'selected' : ''; ?>>Mayo</option>
                        <option value="06" <?php echo $_POST['mes_fin'] ?? '' == '06' ? 'selected' : ''; ?>>Junio</option>
                        <option value="07" <?php echo $_POST['mes_fin'] ?? '' == '07' ? 'selected' : ''; ?>>Julio</option>
                        <option value="08" <?php echo $_POST['mes_fin'] ?? '' == '08' ? 'selected' : ''; ?>>Agosto</option>
                        <option value="09" <?php echo $_POST['mes_fin'] ?? '' == '09' ? 'selected' : ''; ?>>Septiembre</option>
                        <option value="10" <?php echo $_POST['mes_fin'] ?? '' == '10' ? 'selected' : ''; ?>>Octubre</option>
                        <option value="11" <?php echo $_POST['mes_fin'] ?? '' == '11' ? 'selected' : ''; ?>>Noviembre</option>
                        <option value="12" <?php echo $_POST['mes_fin'] ?? '' == '12' ? 'selected' : ''; ?>>Diciembre</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="ano_fin">Año</label>
                    <select id="ano_fin" name="ano_fin" required>
                        <option value="">Seleccionar año...</option>
                        <?php
                        for ($ano = $anoActual - 5; $ano <= $anoActual + 1; $ano++):
                        ?>
                            <option value="<?php echo $ano; ?>" <?php echo $_POST['ano_fin'] ?? '' == $ano ? 'selected' : ''; ?>>
                                <?php echo $ano; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>

            <!-- BOTONES -->
            <div class="button-group">
                <button type="submit" name="cargar_historico" class="btn-cargar">
                    🚀 Cargar Histórico
                </button>
                <button type="reset" class="btn-limpiar">
                    🔄 Limpiar
                </button>
            </div>
        </form>

        <div class="info-box">
            <strong>⚠️ Nota importante:</strong><br>
            El sistema validará si existen datos en las fechas especificadas, eliminará duplicados automáticamente
            y procederá con la inserción. Este proceso puede tomar algunos minutos dependiendo del volumen de datos.
        </div>
    </div>
</body>
</html>
