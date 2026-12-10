<?php
require_once __DIR__ . '/auth.php';
?>
<?php
$id_gasto = (int) $_REQUEST['id_gasto'];
require_once("conexion.php");

$gasto = mysqli_fetch_assoc(mysqli_query($conex, "SELECT gastos_administrativos.*, categoria_gasto.nombre_categoria
    FROM gastos_administrativos
    INNER JOIN categoria_gasto ON categoria_gasto.id_categoria_gasto = gastos_administrativos.categoria_gasto_id
    WHERE id_gasto = '$id_gasto'"));

// SI ESTÁ ANULADO: la anulación quedó en el capital ("Anulación gasto #N - quién - motivo")
$anulacion = mysqli_fetch_assoc(mysqli_query($conex, "SELECT desripcion, fecha FROM registros_financieros
    WHERE gasto_id = '$id_gasto' AND tipo = 'INGRESO' ORDER BY id_registro_financiero DESC LIMIT 1"));

mysqli_close($conex);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle de Gasto - Panadería M</title>
    <link rel="stylesheet" href="css/panaderia-moderna.css">
</head>
<body>
    <?php include("menu.php"); ?>
    <div class="container form-container" style="width: 700px; max-width: 96%;">

    <?php if (!$gasto) { ?>
        <h2 style="text-align: center">Gasto no encontrado</h2>
    <?php } else {
        $estado_gasto = ($gasto['baja'] == 1) ? 'Confirmado' : 'Anulado'; ?>

        <h2 style="text-align: center">Gasto N° <?php echo $gasto['id_gasto']; ?></h2>
        <p style="text-align: center">
            <span class="bakery-badge"><?php echo $estado_gasto; ?></span><br>
            Fecha: <?php echo date('d/m/Y H:i', strtotime($gasto['fecha'])); ?><br>
            Registró: <?php echo htmlspecialchars($gasto['empleado']); ?>
        </p>

        <?php if ($estado_gasto == 'Anulado' && $anulacion) {
            // "Anulación gasto #N - quién - motivo"
            $resto = substr($anulacion['desripcion'], strlen('Anulación gasto #' . $gasto['id_gasto'] . ' - '));
            $quien = '';
            $motivo = $resto;
            if (strpos($resto, ' - ') !== false) {
                $quien = substr($resto, 0, strpos($resto, ' - '));
                $motivo = substr($resto, strpos($resto, ' - ') + 3);
            } ?>
            <p style="text-align: center">
                Anulado el <?php echo date('d/m/Y H:i', strtotime($anulacion['fecha'])); ?>
                <?php if ($quien != '') { echo 'por ' . htmlspecialchars($quien); } ?><br>
                Motivo: <?php echo htmlspecialchars($motivo); ?>
            </p>
        <?php } ?>

        <table>
            <thead><tr><th>Descripción</th><th>Categoría</th><th>Monto</th></tr></thead>
            <tbody>
                <tr>
                    <td><?php echo htmlspecialchars($gasto['descripcion']); ?></td>
                    <td><?php echo htmlspecialchars($gasto['nombre_categoria']); ?></td>
                    <td>$<?php echo number_format($gasto['monto'], 2, ',', '.'); ?></td>
                </tr>
                <tr><td colspan="2" style="text-align: right;"><b>Total:</b></td><td><b>$<?php echo number_format($gasto['monto'], 2, ',', '.'); ?></b></td></tr>
            </tbody>
        </table>

        <div class="resultado-acciones" style="margin-top: 20px;">
            <a class="button" href="gastos_administrativos_pdf.php?id_gasto=<?php echo $gasto['id_gasto']; ?>" target="_blank">Comprobante PDF</a>
            <?php if ($estado_gasto == 'Confirmado' && puedeAbrirPagina($_SESSION['id_rol'], 'gastos_administrativos_anular.php')) { ?>
                <a class="button button-outline" href="gastos_administrativos_anular.php?id_gasto=<?php echo $gasto['id_gasto']; ?>">Anular</a>
            <?php } ?>
        </div>
    <?php } ?>

        <div class="resultado-acciones" style="margin-top: 10px;">
            <a class="button button-outline" href="gastos_administrativos_panel.php">Volver</a>
        </div>
    </div>
    <?php include("footer.php"); ?>
</body>
</html>
