<?php
require_once __DIR__ . '/auth.php';
?>
<?php

if (isset($_REQUEST['enviar'])){

    $id_proveedor = $_REQUEST['id_proveedor'];
    $nombre = $_REQUEST['nombre'];
    $apellido = $_REQUEST['apellido'];
    $telefono = $_REQUEST['telefono'];
    $razon_social = $_REQUEST['razon_social'];
    $cuil = $_REQUEST['cuil'];
    $provincia = $_REQUEST['provincia'];

    require_once("conexion.php");
    
    // NO SE PUEDE REPETIR: el mismo CUIL/CUIT
    $repetido = mysqli_query($conex, "SELECT id_proveedor FROM proveedor WHERE cuil = '$cuil' AND id_proveedor <> '$id_proveedor'");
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
                <div class="mensaje error" role="alert">Ya existe un proveedor con ese CUIL/CUIT.</div>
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

    $resultado_modi = mysqli_query($conex,"UPDATE proveedor SET nombre = '$nombre', apellido = '$apellido', 
    telefono = '$telefono', razon_social = '$razon_social', cuil = '$cuil', provincia = '$provincia' 
    WHERE id_proveedor = $id_proveedor ") 
    or die ("Ocurrió un error. Volvé e intentá de nuevo.");
    if ($resultado_modi){
        header('location: proveedores_panel.php');
    } else {
        echo 'se produjo un error al modificar';
    }      
    mysqli_close($conex);
}

?>