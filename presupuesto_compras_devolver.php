<?php
require_once __DIR__ . '/auth.php';
require_once("conexion.php");
// PRESUPUESTO DE COMPRAS DISPONIBLE
$presupuesto = mysqli_fetch_assoc(mysqli_query($conex, "SELECT
        (SELECT IFNULL(SUM(monto), 0) FROM registros_financieros WHERE tipo = 'EGRESO' AND desripcion = 'Presupuesto de compras') -
        (SELECT IFNULL(SUM(monto), 0) FROM registros_financieros WHERE tipo = 'INGRESO' AND desripcion = 'Devolución de presupuesto de compras') -
        (SELECT IFNULL(SUM(total), 0) FROM pedido_compra WHERE estado_compra <> 'Anulado'
            AND EXISTS (SELECT 1 FROM registros_financieros WHERE tipo = 'COMPRA' AND desripcion = CONCAT('Compra #', pedido_compra.id_pedido_compra))) AS disponible"));
mysqli_close($conex);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Devolver Presupuesto de Compras - Panadería M</title>
    <link rel="stylesheet" href="css/panaderia-moderna.css">
</head>
<body>
    <?php include("menu.php"); ?>
    <div class="container form-container" style="width: 600px">
        <h2 style="text-align: center">Devolver Presupuesto de Compras</h2>
        <p style="text-align: center">Disponible: <strong>$<?php echo number_format($presupuesto['disponible'], 2, ',', '.'); ?></strong>. Lo que devuelvas vuelve al capital total.</p>
        <form action="devolver_presupuesto_compras.php" method="post" autocomplete="off">
            <label>Monto a devolver:</label>
            <input type="number" step="0.01" min="0.01" max="<?php echo $presupuesto['disponible']; ?>" name="monto" value="<?php echo $presupuesto['disponible']; ?>" required>

            <div style="text-align: center; margin-top: 20px;">
                <button type="submit" name="enviar"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M5 3h12l4 4v14H3V3zM7 3v6h10V3M7 21v-8h10v8"/></svg>Devolver</button>
                <a class="button button-outline" href="pedido_compra_panel.php">Cancelar</a>
            </div>
        </form>
    </div>
    <?php include("footer.php"); ?>
</body>
</html>
