<?php
require_once __DIR__ . '/auth.php';
?>
<?php

if (isset($_REQUEST['enviar'])){

    $id_inventario = $_REQUEST['id_inventario'];
    $nombre_mp = $_REQUEST['nombre_mp'];
    $cant_ingreso = $_REQUEST['cant_ingreso'];
    $cant_salida = $_REQUEST['cant_salida'];
    $stock_total = $_REQUEST['stock_total'];
    $fecha_modi = $_REQUEST['fecha_modi'];

    require_once("conexion.php");

    // LA MARCA SALE DE LA MATERIA PRIMA ELEGIDA
    $row_mp = mysqli_fetch_assoc(mysqli_query($conex, "SELECT marca_id FROM materia_prima WHERE id_materia_prima = '$nombre_mp'"));
    $nombre_marca = $row_mp['marca_id'];

    // EL STOCK SE CALCULA ACÁ: stock que había + ingreso - salida
    $row_actual = mysqli_fetch_assoc(mysqli_query($conex, "SELECT stock_total FROM inventario WHERE id_inventario = '$id_inventario'"));
    $stock_total = $row_actual['stock_total'] + $cant_ingreso - $cant_salida;

    // NO SE PUEDE SACAR MÁS DE LO QUE HAY
    if ($stock_total < 0) {
        echo '<h2>No hay stock suficiente para esa salida.</h2>';
        ?>
        <form action="inventario_panel.php">
            <input type="submit" value="Volver">
        </form>
        <?php
        mysqli_close($conex);
        exit();
    }
    
    $resultado_modi = mysqli_query($conex,"UPDATE inventario SET materia_prima_id = '$nombre_mp', marca_id = '$nombre_marca', cantidad_ingreso_mp = cantidad_ingreso_mp + '$cant_ingreso', cantidad_salida_mp = cantidad_salida_mp + '$cant_salida', stock_total = '$stock_total', fecha_modi = '$fecha_modi'
    WHERE id_inventario = $id_inventario") 
    or die ("problema en la consulta".mysqli_error($conex));
    if ($resultado_modi){
        header('location: inventario_panel.php');
    } else {
        echo 'se produjo un error al modificar';
    }      
    mysqli_close($conex);
}

?>