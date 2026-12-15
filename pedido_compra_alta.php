<?php
require_once __DIR__ . '/auth.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva Compra - Panadería M</title>
    <link rel="stylesheet" href="css/panaderia-moderna.css">
</head>
<body>
    <?php include("menu.php"); ?>
    <div class="container" style="max-width: 900px;">
        <h2 style="display: block; text-align: center;">Registrar Nueva Compra - Panadería M</h2>
        <?php
            include_once ('conexion.php');
            // LA COMPRA SE PAGA CON EL CAPITAL TOTAL
            $caja = mysqli_fetch_assoc(mysqli_query($conex, "SELECT id_turno FROM turno_caja ORDER BY id_turno DESC LIMIT 1"));
            // PLATA PARA COMPRAR: sale del capital total, sin pasarse del capital ni del tope de compras del mes
            $capital = mysqli_fetch_assoc(mysqli_query($conex, "SELECT
                IFNULL(SUM(CASE WHEN tipo = 'INGRESO' THEN monto ELSE 0 END), 0) - IFNULL(SUM(CASE WHEN tipo = 'EGRESO' THEN monto ELSE 0 END), 0) AS total
                FROM registros_financieros"));
            $comprado_mes = mysqli_fetch_assoc(mysqli_query($conex, "SELECT IFNULL(SUM(total), 0) AS total FROM pedido_compra
                WHERE estado_compra <> 'Anulado' AND DATE_FORMAT(fecha, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')"));
            $tope = 0; // 0 = sin tope
            if (mysqli_num_rows(mysqli_query($conex, "SHOW TABLES LIKE 'configuracion'")) > 0) {
                $fila_tope = mysqli_fetch_assoc(mysqli_query($conex, "SELECT valor FROM configuracion WHERE clave = 'compras_tope_mes'"));
                if ($fila_tope) { $tope = (float) $fila_tope['valor']; }
            }
            $queda_tope = $tope - $comprado_mes['total'];
            $disponible = $capital['total'];
            if ($tope > 0 && $queda_tope < $disponible) { $disponible = $queda_tope; }
            if ($disponible < 0) { $disponible = 0; }
        ?>
        <?php if (!$caja) { ?>
            <p style="text-align: center;">Todavía no hay ninguna caja registrada. Abrí una caja primero.</p>
            <div class="resultado-acciones"><a class="button" href="turno_caja_panel.php">Ir a Caja</a></div>
        <?php } else { ?>
        <p style="text-align: center;">Disponible para comprar: <strong>$<?php echo number_format($disponible, 2, ',', '.'); ?></strong><?php if ($tope > 0) { echo ' (tope del mes: $' . number_format($tope, 2, ',', '.') . ')'; } ?></p>

        <form action="alta_pedido_compra.php" method="post" autocomplete="off">

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px;">
                <div>
                    <label>Fecha:</label>
                    <input type="text" value="<?php echo date('d/m/Y H:i'); ?>" readonly style="background:#F0E6D8;">
                </div>

                <div>
                    <label>Empleado:</label>
                    <div style="padding:11px 16px; background:#F0E6D8; border-radius:8px; font-weight:600;"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
                </div>

                <div>
                    <label for="proveedor">Proveedor:</label>
                    <select name="id_proveedor" id="proveedor" onchange="filtrarProductos()" required>
                        <?php
                            $resultado = mysqli_query($conex,"SELECT id_proveedor, nombre, apellido FROM proveedor WHERE baja = 1 ORDER BY apellido"); 
                        ?>
                        <option value="">Seleccione..</option>
                        <?php while ($row = mysqli_fetch_assoc($resultado)) { ?> 
                            <option value="<?php echo $row['id_proveedor'];?>"> <?php echo $row['apellido'] . ' ' . $row['nombre'];?></option> 
                        <?php } ?>
                    </select>
                </div>
            </div>

            <h3 style="color: var(--bakery-dark); margin-top: 25px;">Detalle de la Compra</h3>
            <table id="tablaCompra" style="margin-top: 10px;">
                <thead>
                    <tr>
                        <th>Materia Prima</th>
                        <th style="width: 120px;">Cantidad</th>
                        <th style="width: 120px;">P. Unitario</th>
                        <th style="width: 130px;">Subtotal</th>
                        <th style="width: 100px;">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="materia-row">
                        <td>
                            <select name="id_materia_prima[]" class="materia" required style="margin-bottom:0;">
                                <?php
                                $resultado = mysqli_query($conex, "SELECT id_materia_prima, nombre_mp, precio, nombre_marca, proveedor_id FROM materia_prima
                                                                            INNER JOIN marca_mp ON marca_mp.id_marca = materia_prima.marca_id
                                                                            ORDER BY nombre_mp" );
                                ?>
                                <option value="">Primero elegí el proveedor</option>
                                <?php while ($row = mysqli_fetch_assoc($resultado)) { ?>
                                    <option value="<?php echo $row['id_materia_prima']; ?>" data-proveedor="<?php echo $row['proveedor_id']; ?>" hidden data-precio="<?php echo $row['precio']; ?>"><?php echo $row['nombre_mp'] . " - " . $row['nombre_marca']; ?></option>
                                <?php } ?>
                            </select>
                        </td>
                        <td><input type="number" name="cantidad[]" class="cantidad" value="1" min="1" required style="margin-bottom:0;"></td>
                        <td><input type="text" class="precio" value="0" readonly style="margin-bottom:0; background:#F0E6D8;"></td>
                        <td><input type="text" class="subtotal" value="0" readonly style="margin-bottom:0; background:#F0E6D8; font-weight:600;"></td>
                        <td align="center"><button type="button" class="eliminar button-danger" style="padding: 5px 12px; margin:0;">Eliminar</button></td>
                    </tr>
                    <tr>
                        <th colspan="3" style="text-align: right;">Total Compra ($):</th>
                        <td colspan="2"><input type="text" id="total" value="0" readonly style="margin-bottom:0; font-weight:bold; color:var(--bakery-primary); font-size:1.1rem; background:#FFF8EE;"></td>
                    </tr>
                </tbody>
            </table>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 25px;">
                <button type="button" id="agregarMateria" class="button-outline">+ Agregar Otra Materia Prima</button>
                <div>
                    <button type="submit" name="enviar"><svg class="ui-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M5 3h12l4 4v14H3V3zM7 3v6h10V3M7 21v-8h10v8"/></svg>Confirmar Compra</button>
                    <a class="button button-outline" href="pedido_compra_panel.php">Cancelar</a>
                </div>
            </div>
        </form>
        <?php } ?>
        <?php mysqli_close($conex); ?>
    </div>
    <?php if ($caja) { ?>
    <script>
    // Muestra en cada fila solo las materias primas del proveedor elegido
    function filtrarProductos() {
        var proveedor = document.getElementById("proveedor").value;
        var selects = document.querySelectorAll(".materia");
        selects.forEach(function (select) {
            select.value = "";
        });
        ocultarRepetidas();
        calcularTotales();
    }

    // En cada fila oculta las materias primas de otro proveedor y las que ya se eligieron en otra fila
    function ocultarRepetidas() {
        var proveedor = document.getElementById("proveedor").value;
        var selects = document.querySelectorAll(".materia");
        selects.forEach(function (select) {
            for (var i = 1; i < select.options.length; i++) {
                var opcion = select.options[i];
                var usada = false;
                selects.forEach(function (otro) {
                    if (otro !== select && otro.value == opcion.value) {
                        usada = true;
                    }
                });
                opcion.hidden = (opcion.getAttribute("data-proveedor") != proveedor) || usada;
            }
        });
    }

    // Precio, subtotal de cada fila y total de la compra
    function calcularTotales() {
        var total = 0;
        document.querySelectorAll(".materia-row").forEach(function (fila) {
            var select = fila.querySelector(".materia");
            var precio = parseFloat(select.options[select.selectedIndex].getAttribute("data-precio")) || 0;
            var cantidad = parseFloat(fila.querySelector(".cantidad").value) || 0;
            fila.querySelector(".precio").value = precio.toFixed(2);
            fila.querySelector(".subtotal").value = (precio * cantidad).toFixed(2);
            total += precio * cantidad;
        });
        document.getElementById("total").value = total.toFixed(2);
    }

    document.getElementById("tablaCompra").addEventListener("change", function () {
        ocultarRepetidas();
        calcularTotales();
    });
    document.getElementById("tablaCompra").addEventListener("input", calcularTotales);

    // Agregar otra fila igual a la primera
    document.getElementById("agregarMateria").addEventListener("click", function () {
        // No deja agregar más filas que materias primas tiene el proveedor
        var proveedor = document.getElementById("proveedor").value;
        var disponibles = document.querySelector(".materia").querySelectorAll("option[data-proveedor='" + proveedor + "']").length;
        if (proveedor == "") {
            alert("Primero elegí el proveedor.");
            return;
        }
        if (document.querySelectorAll(".materia-row").length >= disponibles) {
            alert("Ya agregaste todas las materias primas de este proveedor.");
            return;
        }
        var nuevaFila = document.querySelector(".materia-row").cloneNode(true);
        nuevaFila.querySelector(".materia").value = "";
        nuevaFila.querySelector(".cantidad").value = 1;
        var filaTotal = document.getElementById("total").closest("tr");
        filaTotal.parentNode.insertBefore(nuevaFila, filaTotal);
        ocultarRepetidas();
        calcularTotales();
    });

    // Eliminar una fila (siempre queda una)
    document.getElementById("tablaCompra").addEventListener("click", function (e) {
        if (e.target.classList.contains("eliminar")) {
            if (document.querySelectorAll(".materia-row").length > 1) {
                e.target.closest("tr").remove();
                ocultarRepetidas();
                calcularTotales();
            }
        }
    });
    </script>
    <?php } ?>
    <?php include("footer.php"); ?>
</body>
</html>