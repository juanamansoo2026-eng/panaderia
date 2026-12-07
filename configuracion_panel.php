<?php
require_once __DIR__ . '/auth.php';

// SI TODAVÍA NO SE CORRIÓ sql/notificaciones.sql
require_once __DIR__ . '/notificaciones.php';
if (!hayTablasAvisos($conex)) {
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><link rel="stylesheet" href="css/panaderia-moderna.css"><title>Avisos - Panadería M</title></head><body>';
    include("menu.php");
    echo '<main class="container form-container resultado-container"><h2>Avisos sin activar</h2><p style="text-align: center">Falta correr sql/notificaciones.sql en la base.</p><div class="resultado-acciones"><a class="button" href="page1.php">Volver</a></div></main>';
    include("footer.php");
    echo '</body></html>';
    exit();
}
?>
<?php
    require_once("conexion.php");

    // CONFIGURACIÓN DE LOS AVISOS (solo Administrador): los umbrales de las reglas se guardan acá
    $guardado = false;
    if (isset($_POST['guardar'])) {
        foreach ($_POST['valor'] as $id => $valor) {
            $id = (int) $id;
            $valor = mysqli_real_escape_string($conex, trim($valor));
            mysqli_query($conex, "UPDATE configuracion SET valor = '$valor' WHERE id = '$id'")
                or die ("Ocurrió un error. Volvé e intentá de nuevo.");
        }
        $guardado = true;
    }

    // PROBAR TELEGRAM
    $prueba = '';
    if (isset($_POST['probar'])) {
        require_once("notificaciones.php");
        $prueba = enviarTelegram($conex, 'Mensaje de prueba') ? 'Mensaje enviado.' : 'No se pudo enviar. Revisá el token y el chat.';
    }

    $registros = mysqli_query($conex, "SELECT id, clave, valor, descripcion FROM configuracion ORDER BY id")
        or die ("Ocurrió un error. Volvé e intentá de nuevo.");
    mysqli_close($conex);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/panaderia-moderna.css">
    <title>Configurar avisos - Panadería M</title>
</head>
<body>
    <?php include("menu.php"); ?>

    <div class="table-container">
        <div style="text-align: center; margin-bottom: 20px;">
            <h2>Configurar avisos</h2>
            <?php if ($guardado) { ?><p>Cambios guardados.</p><?php } ?>
            <?php if ($prueba != '') { ?><p><?php echo $prueba; ?></p><?php } ?>
        </div>

        <form method="POST" action="configuracion_panel.php">
            <table>
                <thead>
                    <tr>
                        <th>Valor</th>
                        <th>Descripción</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($row = mysqli_fetch_assoc($registros)) {
                    // los umbrales son números; token y chat son texto
                    $es_numero = (strpos($row['clave'], 'telegram') === false);
                ?>
                    <tr align="center">
                        <td>
                            <input type="<?php echo $es_numero ? 'number' : 'text'; ?>" name="valor[<?php echo $row['id']; ?>]"
                                value="<?php echo htmlspecialchars($row['valor']); ?>" <?php if ($es_numero) echo 'min="0" step="any" required'; ?>>
                        </td>
                        <td style="text-align: left;"><?php echo htmlspecialchars($row['descripcion']); ?></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>

            <div class="div-mayor">
                <div class="b1">
                    <button type="submit" name="guardar" class="button">Guardar</button>
                    <button type="submit" name="probar" class="button" formnovalidate>Probar Telegram</button>
                </div>
                <div class="b1">
                    <a class="button button-outline" href="notificacion_panel.php">Volver</a>
                </div>
            </div>
        </form>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
