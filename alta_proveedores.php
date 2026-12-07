<?php
require_once __DIR__ . '/auth.php';
?>
<?php

if (isset($_REQUEST['enviar'])) { 
    $nombre=$_REQUEST['nombre'];
    $apellido=$_REQUEST['apellido']; 
    $telefono=$_REQUEST['telefono'];
    $razon_social=$_REQUEST['razon_social'];
    $cuil=$_REQUEST['cuil'];
    $provincia=$_REQUEST['provincia'];
    $descripcion=''; // lo que vende ahora se ve en sus materias primas

    require_once("conexion.php"); 
    mysqli_query($conex,"SET NAMES 'UTF8'");

    // NO SE PUEDE REPETIR: el mismo CUIL/CUIT
    $repetido = mysqli_query($conex, "SELECT id_proveedor FROM proveedor WHERE cuil = '$cuil'");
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

    $resultado_alta= mysqli_query($conex,"INSERT INTO proveedor (nombre, apellido, telefono, razon_social, cuil, provincia, descripcion, baja) 
    VALUE ('$nombre','$apellido','$telefono','$razon_social','$cuil','$provincia','$descripcion',1)");

    if ($resultado_alta) { // crea un if para verificar si la consulta se ejecutó correctamente
        $id_grabado= mysqli_insert_id($conex); // Obtiene el ID del último registro insertado en la base de datos, osea el que acabamos de agregar
    ?>
    <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Proveedor guardado - Panadería M</title>
            <link rel="stylesheet" href="css/panaderia-moderna.css">
        </head>
        <body>
            <?php include("menu.php"); ?>
            <main class="container form-container resultado-container">
                <h2>Proveedor registrado</h2>
                <div class="mensaje exito" role="status">
                    <svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg>
                    El proveedor se guardó correctamente.
                </div>
                <div class="resultado-acciones">
                    <a class="button" href="proveedores_panel.php">Continuar</a>
                </div>
            </main>
            <?php include("footer.php"); ?>
        </body>
        </html>
        <?php
    } else {
        ?>
        <!DOCTYPE html>
            <html lang="es">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Error al guardar el proveedor - Panadería M</title>
                <link rel="stylesheet" href="css/panaderia-moderna.css">
            </head>
            <body>
                <?php include("menu.php"); ?>
                <main class="container form-container resultado-container">
                    <h2>No se pudo registrar el proveedor</h2>
                    <div class="mensaje error" role="alert">Ocurrió un error durante el proceso. Revisá los datos e intentá nuevamente.</div>
                    <div class="resultado-acciones">
                        <a class="button button-outline" href="proveedores_alta.php">Volver al formulario</a>
                    </div>
                </main>
                <?php include("footer.php"); ?>
            </body>
            </html>
            <?php
    }
}

?>