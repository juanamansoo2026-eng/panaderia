<?php
require_once __DIR__ . '/auth.php';
?>
<?php
if (isset($_REQUEST['eliminar'])) { //pregunto si le llego la variable 
    $id_materia_prima= $_REQUEST['id_materia_prima']; //la cargamos en una variable

    require_once("conexion.php"); //conexion a la bd

    // COMPROBAR SI TIENE COMPRAS O INVENTARIO (si se borra, la base borra tambien sus compras e inventario)
    $compras = mysqli_query($conex,"SELECT id_pedido_compra FROM pedido_compra WHERE materia_prima_id = '$id_materia_prima'")
    or die ("problema en la consulta".mysqli_error($conex));
    $inventario = mysqli_query($conex,"SELECT id_inventario FROM inventario WHERE materia_prima_id = '$id_materia_prima'")
    or die ("problema en la consulta".mysqli_error($conex));

    if (mysqli_num_rows($compras) > 0 || mysqli_num_rows($inventario) > 0) { // mysqli_num_rows() cuenta las filas que trajo la consulta
        mysqli_close($conex);
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Eliminar Materia Prima - Panadería M</title>
            <link rel="stylesheet" href="css/panaderia-moderna.css">
        </head>
        <body>
            <?php include("menu.php"); ?>
            <main class="container form-container resultado-container">
                <h2>No se puede eliminar</h2>
                <div class="mensaje error" role="alert">La materia prima tiene compras o inventario cargado.</div>
                <div class="resultado-acciones">
                    <a class="button" href="materia_prima_panel.php">Continuar</a>
                </div>
            </main>
            <?php include("footer.php"); ?>
        </body>
        </html>
        <?php
        exit;
    }

    $resultado_baja= mysqli_query($conex,"DELETE FROM materia_prima WHERE id_materia_prima = '$id_materia_prima'") //busca la coincidencia del id seleccioando con el id de la db
    or die ("problema en la consulta".mysqli_error($conex)); //mysqli_error me muestra un mensaje con el problema y su linea, "or die" es si sale bien no pasa nada, "O die" o te sale el mensaje error
    if ($resultado_baja) {
        mysqli_close($conex);
        header('location: materia_prima_panel.php');
    } else {
        echo "se produjo un error al eliminar";
    }
}
?>
