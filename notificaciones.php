<?php
/*
 * NOTIFICACIONES Y ALERTAS - Panadería M
 * Reglas:
 *   1) Stock bajo de materia prima      -> Administrador y Depósito
 *   2) Venta de monto inusual (> N desvíos sobre el promedio) -> Administrador
 *   3) Caja abierta hace más de N horas -> Administrador
 * Los umbrales se leen de la tabla configuracion (no están escritos en el código).
 * No se repite un aviso: si ya hay uno sin leer con la misma referencia, no se crea otro.
 * Además del aviso en el sistema, se manda un mensaje por Telegram (si está configurado).
 */

// ¿YA SE CORRIÓ sql/notificaciones.sql? (si no, las reglas no hacen nada)
function hayTablasAvisos($conex)
{
    $a = mysqli_num_rows(mysqli_query($conex, "SHOW TABLES LIKE 'notificacion'"));
    $b = mysqli_num_rows(mysqli_query($conex, "SHOW TABLES LIKE 'configuracion'"));
    return $a > 0 && $b > 0;
}

// LEER UN VALOR DE LA TABLA configuracion
function leerConfiguracion($conex, $clave)
{
    $clave = mysqli_real_escape_string($conex, $clave);
    $consulta = mysqli_query($conex, "SELECT valor FROM configuracion WHERE clave = '$clave'");
    $fila = mysqli_fetch_assoc($consulta);
    return $fila ? $fila['valor'] : '';
}

// GUARDAR UN AVISO (si no hay otro igual sin leer) y mandarlo por Telegram
function crearNotificacion($conex, $tipo, $mensaje, $perfiles, $referencia)
{
    $tipo = mysqli_real_escape_string($conex, $tipo);
    $mensaje_sql = mysqli_real_escape_string($conex, $mensaje);
    $referencia = mysqli_real_escape_string($conex, $referencia);

    // ¿ya hay un aviso sin leer de lo mismo?
    $consulta = mysqli_query($conex, "SELECT COUNT(*) AS cant FROM notificacion
        WHERE referencia = '$referencia' AND leida = 0");
    $repetido = mysqli_fetch_assoc($consulta);
    if ($repetido['cant'] > 0) {
        return false;
    }

    foreach ($perfiles as $perfil) {
        $perfil = (int) $perfil;
        mysqli_query($conex, "INSERT INTO notificacion (fecha, tipo, mensaje, destino_perfil, leida, referencia)
            VALUE (NOW(), '$tipo', '$mensaje_sql', '$perfil', 0, '$referencia')");
    }

    enviarTelegram($conex, $tipo . ': ' . $mensaje);
    return true;
}

// CANAL EXTERNO: mensaje por Telegram con el bot configurado
function enviarTelegram($conex, $texto)
{
    $token = leerConfiguracion($conex, 'telegram_token');
    $chat = leerConfiguracion($conex, 'telegram_chat_id');
    if ($token == '' || $chat == '') {
        return false;
    }
    $url = 'https://api.telegram.org/bot' . $token . '/sendMessage?chat_id=' . urlencode($chat) . '&text=' . urlencode('Panadería M - ' . $texto);
    // @ para que, si no hay internet, la página siga funcionando
    $respuesta = @file_get_contents($url);
    return $respuesta !== false;
}

// REGLA 1: STOCK BAJO (se revisa al sacar stock, al anular una compra y en la revisión diaria)
function revisarStockBajo($conex)
{
    if (!hayTablasAvisos($conex)) { return; }
    $minimo = (int) leerConfiguracion($conex, 'stock_minimo');
    $registros = mysqli_query($conex, "SELECT materia_prima.id_materia_prima, nombre_mp, nombre_marca,
        (SELECT IFNULL(SUM(stock_total), 0) FROM inventario
            WHERE inventario.materia_prima_id = materia_prima.id_materia_prima AND inventario.baja = 1) AS stock
        FROM materia_prima
        INNER JOIN marca_mp ON marca_mp.id_marca = materia_prima.marca_id
        WHERE EXISTS (SELECT 1 FROM inventario WHERE inventario.materia_prima_id = materia_prima.id_materia_prima AND inventario.baja = 1)");
    while ($row = mysqli_fetch_assoc($registros)) {
        if ($row['stock'] < $minimo) {
            crearNotificacion($conex, 'Stock bajo',
                $row['nombre_mp'] . ' (' . $row['nombre_marca'] . ') tiene ' . $row['stock'] . ' en stock. Mínimo: ' . $minimo . '.',
                [ROL_ADMINISTRADOR, ROL_DEPOSITO], 'stock_' . $row['id_materia_prima']);
        }
    }
}

// REGLA 2: VENTA INUSUAL (se revisa al registrar la venta)
function revisarVentaInusual($conex, $id_venta)
{
    if (!hayTablasAvisos($conex)) { return; }
    $id_venta = (int) $id_venta;
    $desvios = (float) leerConfiguracion($conex, 'venta_desvios');
    $minimo_historial = (int) leerConfiguracion($conex, 'venta_minimo_historial');

    $venta = mysqli_fetch_assoc(mysqli_query($conex, "SELECT total FROM ventas WHERE id_venta = '$id_venta'"));
    if (!$venta) {
        return;
    }

    // promedio y desvío de las demás ventas confirmadas
    $datos = mysqli_fetch_assoc(mysqli_query($conex, "SELECT COUNT(*) AS cant, AVG(total) AS promedio, STDDEV_POP(total) AS desvio
        FROM ventas WHERE estado_venta <> 'Anulado' AND id_venta <> '$id_venta'"));
    if ($datos['cant'] < $minimo_historial) {
        return; // pocas ventas, no se puede comparar
    }

    $limite = $datos['promedio'] + $desvios * $datos['desvio'];
    if ($venta['total'] > $limite) {
        crearNotificacion($conex, 'Venta inusual',
            'La venta N° ' . $id_venta . ' es de $' . number_format($venta['total'], 2, ',', '.') .
            '. El límite es $' . number_format($limite, 2, ',', '.') . ' (promedio + ' . $desvios . ' desvíos).',
            [ROL_ADMINISTRADOR], 'venta_' . $id_venta);
    }
}

// REGLA 3: CAJA ABIERTA HACE MUCHO (se revisa al entrar al inicio y en la revisión diaria)
function revisarCajaAbierta($conex)
{
    if (!hayTablasAvisos($conex)) { return; }
    $horas = (int) leerConfiguracion($conex, 'caja_horas');
    $registros = mysqli_query($conex, "SELECT id_turno, fecha_apertura FROM turno_caja
        WHERE estado = 'ABIERTO' AND fecha_apertura < DATE_SUB(NOW(), INTERVAL $horas HOUR)");
    while ($row = mysqli_fetch_assoc($registros)) {
        crearNotificacion($conex, 'Caja abierta',
            'La caja N° ' . $row['id_turno'] . ' está abierta desde el ' . date('d/m/Y H:i', strtotime($row['fecha_apertura'])) . ' (más de ' . $horas . ' horas).',
            [ROL_ADMINISTRADOR], 'caja_' . $row['id_turno']);
    }
}
