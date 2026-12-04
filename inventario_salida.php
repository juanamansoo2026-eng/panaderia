<?php
require_once __DIR__ . '/auth.php';
?>
<?php
$fecha_actual = date('Y-m-d H:i:s');
$materia = isset($_GET['materia']) ? $_GET['materia'] : '';
$marca = isset($_GET['marca']) ? $_GET['marca'] : '';

require_once("conexion.php");

// STOCK ACTUAL DE ESA MATERIA PRIMA Y MARCA (suma de los registros activos)
$registro = mysqli_query($conex, "SELECT materia_prima.nombre_mp, marca_mp.nombre_marca, SUM(inventario.stock_total) AS stock
FROM inventario
INNER JOIN materia_prima ON materia_prima.id_materia_prima = inventario.materia_prima_id
INNER JOIN marca_mp ON marca_mp.id_marca = inventario.marca_id
WHERE inventario.materia_prima_id = '$materia' AND inventario.marca_id = '$marca' AND inventario.baja = 1
GROUP BY materia_prima.nombre_mp, marca_mp.nombre_marca")
or die("Problema en la consulta " . mysqli_error($conex));
$row_registro = mysqli_fetch_assoc($registro);
mysqli_close($conex);

if (!$row_registro) {
    header('location: inventario_panel.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <title>Registrar Salida - Panadería M</title>
    <script>
        // CALCULA EL STOCK QUE VA A QUEDAR MIENTRAS SE ESCRIBE LA SALIDA
        function actualizarStock() {
            var stockActual = parseInt('<?php echo $row_registro['stock']; ?>') || 0;
            var salida = parseInt(document.getElementsByName('cant_salida')[0].value) || 0;
            document.getElementsByName('stock_total')[0].value = stockActual - salida;
        }
    </script>
</head>
<body>
    <?php include("menu.php"); ?>

    <div class="container" style="max-width: 650px;">
        <h2 style="text-align: center;">Registrar Salida</h2>
        <form action="salida_inventario.php" method="post" autocomplete="off">
            <input type="hidden" name="materia" value="<?php echo htmlspecialchars($materia); ?>">
            <input type="hidden" name="marca" value="<?php echo htmlspecialchars($marca); ?>">

            <label>Materia Prima:</label>
            <input style="background:#F0E6D8;" type="text" value="<?php echo htmlspecialchars($row_registro['nombre_mp'] . ' - ' . $row_registro['nombre_marca']); ?>" readonly>

            <label>Stock Actual:</label>
            <input style="background:#F0E6D8;" type="number" value="<?php echo $row_registro['stock']; ?>" readonly>

            <label>Cantidad de Salida (-):</label>
            <input type="number" step="1" min="1" max="<?php echo $row_registro['stock']; ?>" name="cant_salida" oninput="actualizarStock()" required autofocus>

            <label>Stock que queda:</label>
            <input type="number" name="stock_total" value="<?php echo $row_registro['stock']; ?>" readonly style="background:#F0E6D8; font-weight:bold; color:var(--bakery-primary);">

            <label>Fecha Última Modificación:</label>
            <input type="datetime-local" name="fecha_modi" value="<?php echo $fecha_actual; ?>" readonly style="background:#F0E6D8;">

            <div style="text-align: center; margin-top: 20px;">
                <button type="submit" name="enviar">
                    <svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M5 3h12l4 4v14H3V3zM7 3v6h10V3M7 21v-8h10v8"/></svg>    
                    Guardar Salida
                </button>
                <a class="button button-outline" href="inventario_panel.php">Cancelar</a>
            </div>
        </form>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
