<?php
require_once __DIR__ . '/auth.php';
?>
<?php

if (isset($_REQUEST['enviar'])){

    $id_producto = $_REQUEST['id_producto'];
    $nombre = $_REQUEST['nombre'];
    $tipo = $_REQUEST['tipo'];
    $precio = $_REQUEST['precio'];

    require_once("conexion.php");
    
    // NO SE PUEDE REPETIR: el mismo nombre de producto
    $repetido = mysqli_query($conex, "SELECT id_producto FROM productos WHERE nombre = '$nombre' AND id_producto <> '$id_producto'");
    if (mysqli_num_rows($repetido) > 0) {
        mysqli_close($conex);
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Dato repetido - Panadería M</title>
            <link rel="stylesheet" href="css/panaderia-moderna.css">
        </head>
        <body>
            <?php include("menu.php"); ?>
            <main class="container form-container resultado-container">
                <h2>No se pudo guardar</h2>
                <div class="mensaje error" role="alert">Ya existe un producto con ese nombre.</div>
                <div class="resultado-acciones">
                    <a class="button button-outline" href="javascript:history.back()">Volver al formulario</a>
                </div>
            </main>
            <?php include("footer.php"); ?>
        </body>
        </html>
        <?php
        exit();
    }

    $resultado_modi = mysqli_query($conex,"UPDATE productos SET nombre = '$nombre', tipo = '$tipo', precio = '$precio' 
    WHERE id_producto = $id_producto ") // acordarse de poner where id con su id para que se cambia el id o usuario seleccionado, pq si no lo tiene se cambia y guardad todo los registros/usuarios de la bd
    or die ("Ocurrió un error. Volvé e intentá de nuevo.");
    if ($resultado_modi){
        header('location: productos_panel.php');
    } else {
        echo 'se produjo un error al modificar';
    }      
    mysqli_close($conex);
}

?>