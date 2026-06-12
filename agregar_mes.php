<?php
// Inicializar variables
$resultado = '';
$tipoResultado = '';

// Si se envía el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ejecutar'])) {

    $fechaInicio = $_POST['fecha_inicio'] ?? '';
    $fechaFin = $_POST['fecha_fin'] ?? '';

    // Validar que se hayan ingresado fechas
    if (empty($fechaInicio) || empty($fechaFin)) {
        $resultado = '❌ Debes seleccionar ambas fechas';
        $tipoResultado = 'error';
    } else {
        // Validar que fecha fin >= fecha inicio
        if (strtotime($fechaFin) < strtotime($fechaInicio)) {
            $resultado = '❌ La fecha final debe ser igual o mayor a la fecha inicial';
            $tipoResultado = 'error';
        } else {
            // Intentar ejecutar el SP
            try {
                // ====== CONFIGURAR TU CONEXIÓN SQL SERVER AQUÍ ======
                $serverName = "TU_SERVIDOR";    // Ej: localhost\SQLEXPRESS
                $userName = "TU_USUARIO";        // Ej: sa
                $userPassword = "TU_PASSWORD";   // Tu contraseña
                $dbName = "MOVESA";

                // Crear conexión
                $conn = new PDO(
                    "sqlsrv:Server={$serverName};Database={$dbName}",
                    $userName,
                    $userPassword
                );
                $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                // Preparar el SP
                $sql = "EXEC [dbo].[usp_InvDashboard_CargarHistorico]
                        @FechaInicio = :fechaInicio,
                        @FechaFin = :fechaFin";

                $stmt = $conn->prepare($sql);
                $stmt->bindParam(':fechaInicio', $fechaInicio, PDO::PARAM_STR);
                $stmt->bindParam(':fechaFin', $fechaFin, PDO::PARAM_STR);

                // Ejecutar
                $stmt->execute();

                // Éxito
                $resultado = "✅ Carga completada correctamente<br>";
                $resultado .= "<strong>Período:</strong> {$fechaInicio} a {$fechaFin}<br>";
                $resultado .= "<em>Revisa los logs de SQL Server para más detalles</em>";
                $tipoResultado = 'success';

                $conn = null;

            } catch (PDOException $e) {
                $resultado = '❌ Error en la base de datos:<br>' . htmlspecialchars($e->getMessage());
                $tipoResultado = 'error';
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
    <title>Agregar Mes - BI Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            padding: 20px;
            min-height: 100vh;
        }

        .container {
            max-width: 500px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
        }

        h1 {
            color: #333;
            margin-bottom: 8px;
            font-size: 24px;
        }

        .subtitle {
            color: #999;
            font-size: 13px;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 6px;
            color: #555;
            font-weight: 600;
            font-size: 14px;
        }

        input[type="date"] {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            background-color: #fafafa;
            cursor: pointer;
            transition: border-color 0.3s;
        }

        input[type="date"]:hover {
            border-color: #4CAF50;
        }

        input[type="date"]:focus {
            outline: none;
            border-color: #4CAF50;
            background-color: white;
            box-shadow: 0 0 5px rgba(76, 175, 80, 0.3);
        }

        .btn-container {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }

        button {
            flex: 1;
            padding: 11px 20px;
            font-size: 15px;
            font-weight: 600;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-ejecutar {
            background-color: #4CAF50;
            color: white;
        }

        .btn-ejecutar:hover {
            background-color: #45a049;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(76, 175, 80, 0.3);
        }

        .btn-ejecutar:active {
            transform: translateY(0);
        }

        .btn-limpiar {
            background-color: #f0f0f0;
            color: #333;
        }

        .btn-limpiar:hover {
            background-color: #e0e0e0;
        }

        .resultado {
            margin-top: 25px;
            padding: 15px;
            border-radius: 5px;
            font-size: 14px;
            line-height: 1.6;
            display: none;
        }

        .resultado.show {
            display: block;
        }

        .resultado.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            border-left: 4px solid #28a745;
        }

        .resultado.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            border-left: 4px solid #dc3545;
        }

        .resultado strong {
            display: block;
            margin-bottom: 8px;
        }

        .resultado em {
            font-size: 12px;
            opacity: 0.8;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📅 Agregar Mes</h1>
        <p class="subtitle">Cargar datos históricos de inventario</p>

        <form method="POST" action="">
            <!-- Fecha Inicio -->
            <div class="form-group">
                <label for="fecha_inicio">📌 Fecha Inicio</label>
                <input
                    type="date"
                    id="fecha_inicio"
                    name="fecha_inicio"
                    value="<?php echo $_POST['fecha_inicio'] ?? ''; ?>"
                    required>
            </div>

            <!-- Fecha Fin -->
            <div class="form-group">
                <label for="fecha_fin">📌 Fecha Fin</label>
                <input
                    type="date"
                    id="fecha_fin"
                    name="fecha_fin"
                    value="<?php echo $_POST['fecha_fin'] ?? ''; ?>"
                    required>
            </div>

            <!-- Botones -->
            <div class="btn-container">
                <button type="submit" name="ejecutar" class="btn-ejecutar">
                    ▶ Ejecutar
                </button>
                <button type="reset" class="btn-limpiar">
                    🔄 Limpiar
                </button>
            </div>
        </form>

        <!-- Área de Resultado -->
        <?php if (!empty($resultado)): ?>
            <div class="resultado show <?php echo $tipoResultado; ?>">
                <?php echo $resultado; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
