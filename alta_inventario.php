<?php
require_once __DIR__ . '/auth.php';
?>
<?php

if (isset($_REQUEST['enviar'])) { 
    // Obtiene los valores del formulario
    $nombre_mp = $_REQUEST['nombre_mp'];
    $cant_ingreso = $_REQUEST['cant_ingreso']; 
    $cant_salida = $_REQUEST['cant_salida'];
    $fecha_modi = $_REQUEST['fecha_modi'];

    require_once("conexion.php"); 
    mysqli_query($conex, "SET NAMES 'UTF8'");

    // LA MARCA SALE DE LA MATERIA PRIMA ELEGIDA
    $row_mp = mysqli_fetch_assoc(mysqli_query($conex, "SELECT marca_id FROM materia_prima WHERE id_materia_prima = '$nombre_mp'"));
    $nombre_marca = $row_mp['marca_id'];

    // SI YA HAY UN REGISTRO ACTIVO DE ESA MATERIA PRIMA, SE SUMA AHÍ (un solo registro por materia prima)
    $row_inv = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_inventario, stock_total FROM inventario
    WHERE materia_prima_id = '$nombre_mp' AND marca_id = '$nombre_marca' AND baja = 1 ORDER BY id_inventario DESC LIMIT 1"));
    if ($row_inv) {
        $stock_total = $row_inv['stock_total'] + $cant_ingreso - $cant_salida;
    } else {
        $stock_total = $cant_ingreso - $cant_salida;
    }

    // NO SE PUEDE SACAR MÁS DE LO QUE HAY
    if ($stock_total < 0) {
        echo '<h2>No hay stock suficiente para esa salida.</h2>';
        ?>
        <form action="inventario_alta.php">
            <input type="submit" value="Volver">
        </form>
        <?php
        mysqli_close($conex);
        exit();
    }

    if ($row_inv) {
        $id_inventario = $row_inv['id_inventario'];
        $resultado_alta = mysqli_query($conex, "UPDATE inventario SET cantidad_ingreso_mp = cantidad_ingreso_mp + '$cant_ingreso',
        cantidad_salida_mp = cantidad_salida_mp + '$cant_salida', stock_total = '$stock_total', fecha_modi = '$fecha_modi'
        WHERE id_inventario = '$id_inventario'")
        or die ("Problema en la consulta: ".mysqli_error($conex));
    } else {
        $resultado_alta = mysqli_query($conex, "INSERT INTO inventario (materia_prima_id, marca_id, cantidad_ingreso_mp, cantidad_salida_mp, stock_total, fecha_modi, baja) 
        VALUES ('$nombre_mp', '$nombre_marca', '$cant_ingreso', '$cant_salida', '$stock_total', '$fecha_modi',1)") 
        or die ("Problema en la consulta: ".mysqli_error($conex));
    }

    if ($resultado_alta) {
        // Obtiene el ID del último registro insertado
        $ingreso_salida_mp_grabado = mysqli_insert_id($conex); 
        
        // Obtener el nombre de la materia prima a partir del ID
        $query_nombre_mp = "SELECT nombre_mp FROM materia_prima WHERE id_materia_prima = '$nombre_mp'";
        $resultado_nombre_mp = mysqli_query($conex, $query_nombre_mp);
        $row_nombre_mp = mysqli_fetch_assoc($resultado_nombre_mp);
        $nombre_producto = $row_nombre_mp['nombre_mp']; // Nombre de la materia prima

        $query_marca = "SELECT nombre_marca FROM marca_mp WHERE id_marca = '$nombre_marca'";
        $resultado_marca = mysqli_query($conex, $query_marca);
        $row_marca = mysqli_fetch_assoc($resultado_marca);
        $nombre_de_la_marca = $row_marca['nombre_marca']; // Nombre de la materia prima

        // Mostrar mensaje de confirmación
        echo '<h2>La Materia Prima:</h2> ' . "<b>" . $nombre_producto . "</b>" .
        '<br> <h2>Marca:</h2> ' . "<b>" . $nombre_de_la_marca . "</b>" . 
        '<br> <h2>Cantidad de Ingreso:</h2> ' . "<b>" . $cant_ingreso . "</b>" . 
        '<br> <h2>Cantidad de Salida: </h2>' . "<b>" . $cant_salida . "</b>" . 
        '<br> <h2>Stock Total: </h2>' . "<b>" . $stock_total . "</b>" . 
        '<br> <h2>Fecha Modificación: </h2>' . "<b>" . $fecha_modi . "</b>" . 
        '<br> <h2>Se guardó correctamente.</h2>';
        
        // Mostrar botón para continuar
        ?>
        <form action="inventario_panel.php">
            <input type="submit" value="Continuar">
        </form>
        <?php
    } else {
        echo 'Error en el proceso';
    }

    // Cerrar la conexión
    mysqli_close($conex);
}
?>