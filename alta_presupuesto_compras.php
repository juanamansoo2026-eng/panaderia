<?php
require_once __DIR__ . '/auth.php';
?>
<?php
if (isset($_REQUEST['enviar'])) {
    $monto = $_REQUEST['monto'];

    if ($monto == '' || $monto <= 0) {
        header('location: presupuesto_compras_alta.php');
        exit();
    }

    require_once("conexion.php");

    // CAPITAL TOTAL: el presupuesto sale de ahí
    $capital = mysqli_fetch_assoc(mysqli_query($conex, "SELECT
        IFNULL(SUM(CASE WHEN tipo = 'INGRESO' THEN monto ELSE 0 END), 0) - IFNULL(SUM(CASE WHEN tipo = 'EGRESO' THEN monto ELSE 0 END), 0) AS total
        FROM registros_financieros"));

    if ($monto > $capital['total']) {
        mysqli_close($conex);
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Presupuesto de Compras - Panadería M</title>
            <link rel="stylesheet" href="css/panaderia-moderna.css">
        </head>
        <body>
            <?php include("menu.php"); ?>
            <main class="container form-container resultado-container">
                <h2>No alcanza el capital total</h2>
                <p style="text-align: center">Capital disponible: $<?php echo number_format($capital['total'], 2, ',', '.'); ?></p>
                <div class="resultado-acciones">
                    <a class="button button-outline" href="presupuesto_compras_alta.php">Volver</a>
                </div>
            </main>
            <?php include("footer.php"); ?>
        </body>
        </html>
        <?php
        exit();
    }

    // SALE DEL CAPITAL Y QUEDA COMO PRESUPUESTO DE COMPRAS
    mysqli_query($conex, "INSERT INTO registros_financieros (tipo, monto, desripcion, fecha)
    VALUE ('EGRESO','$monto','Presupuesto de compras', NOW())")
    or die ("Problema en la consulta: " . mysqli_error($conex));

    mysqli_close($conex);
    header('location: pedido_compra_panel.php');
    exit();
}
?>
