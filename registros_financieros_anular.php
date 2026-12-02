<?php
require_once __DIR__ . '/auth.php';
?>
<?php
$id = (int) $_REQUEST['id'];
require_once("conexion.php");
$registro = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_registro_financiero, tipo, monto, desripcion, fecha,
    (SELECT COUNT(*) FROM registros_financieros a WHERE a.desripcion LIKE CONCAT('Anulación ingreso #', registros_financieros.id_registro_financiero, ' -%')) AS anulado,
    (SELECT COUNT(*) FROM registros_financieros u WHERE u.tipo = 'EGRESO' AND u.id_registro_financiero > registros_financieros.id_registro_financiero) AS usado
    FROM registros_financieros WHERE id_registro_financiero = '$id'"));
mysqli_close($conex);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anular Ingreso - Panadería M</title>
    <link rel="stylesheet" href="css/panaderia-moderna.css">
</head>
<body>
    <?php include("menu.php"); ?>
    <div class="container form-container" style="width: 600px; text-align: center;">
    <h2>Anular Ingreso de Dinero - Panadería M</h2>

    <?php if (!$registro || $registro['tipo'] != 'INGRESO' || $registro['anulado'] > 0) { ?>
        <p>El ingreso no existe o ya está anulado.</p>
    <?php } elseif ($registro['usado'] > 0) { ?>
        <p>Después de este ingreso ya salió plata del capital: no se puede anular.</p>
    <?php } else { ?>
        <p>
            <b><?php echo htmlspecialchars($registro['desripcion']); ?></b><br>
            Monto: <b>$<?php echo number_format($registro['monto'], 2, ',', '.'); ?></b><br>
            Fecha: <?php echo date('d/m/Y H:i', strtotime($registro['fecha'])); ?><br>
            Se descuenta del capital total.
        </p>
        <form action="anular_registros_financieros.php" method="post" autocomplete="off">
            <input type="hidden" name="id" value="<?php echo $registro['id_registro_financiero']; ?>">
            <label>Motivo:</label>
            <input type="text" name="motivo" maxlength="150" required>
            <input type="submit" name="anular" value="Anular">
            <input type="submit" value="Cancelar" form="volver">
        </form>
    <?php } ?>
    <form action="registros_financieros_panel.php" id="volver"></form>
    </div>
    <?php include("footer.php"); ?>
</body>
</html>
