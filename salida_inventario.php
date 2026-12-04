<?php
require_once __DIR__ . '/auth.php';
?>
<?php

if (isset($_REQUEST['enviar'])){

    $materia = $_REQUEST['materia'];
    $marca = $_REQUEST['marca'];
    $cant_salida = $_REQUEST['cant_salida'];
    $fecha_modi = date('Y-m-d H:i:s');

    require_once("conexion.php");

    // STOCK ACTUAL (se vuelve a calcular acá, no se usa el que viene del formulario)
    $row_stock = mysqli_fetch_assoc(mysqli_query($conex, "SELECT SUM(stock_total) AS stock FROM inventario
    WHERE materia_prima_id = '$materia' AND marca_id = '$marca' AND baja = 1"));
    $stock_actual = $row_stock['stock'];

    // NO SE PUEDE SACAR MÁS DE LO QUE HAY
    if ($cant_salida <= 0 || $cant_salida > $stock_actual) {
        echo '<h2>No hay stock suficiente para esa salida.</h2>';
        ?>
        <form action="inventario_panel.php">
            <input type="submit" value="Volver">
        </form>
        <?php
        mysqli_close($conex);
        exit();
    }

    // SE DESCUENTA DE LOS REGISTROS ACTIVOS QUE TENGAN STOCK, DEL MÁS VIEJO AL MÁS NUEVO
    $falta = $cant_salida;
    $registros = mysqli_query($conex, "SELECT id_inventario, stock_total FROM inventario
    WHERE materia_prima_id = '$materia' AND marca_id = '$marca' AND baja = 1 AND stock_total > 0
    ORDER BY id_inventario ASC")
    or die("Problema en la consulta " . mysqli_error($conex));
    while ($row = mysqli_fetch_assoc($registros)) {
        if ($falta > 0) {
            $sacar = $falta;
            if ($sacar > $row['stock_total']) {
                $sacar = $row['stock_total'];
            }
            mysqli_query($conex, "UPDATE inventario SET cantidad_salida_mp = cantidad_salida_mp + '$sacar', stock_total = stock_total - '$sacar', fecha_modi = '$fecha_modi'
            WHERE id_inventario = " . $row['id_inventario'])
            or die("Problema en la consulta " . mysqli_error($conex));
            $falta = $falta - $sacar;
        }
    }

    mysqli_close($conex);
    header('location: inventario_panel.php');
}

?>
