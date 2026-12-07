-- 07/12/2026: LAS COMPRAS SE PAGAN DIRECTO DEL CAPITAL (se saca el presupuesto de compras)
-- Correr una sola vez, DESPUÉS de sql/notificaciones.sql.

-- 1) Tope de compras por mes (0 = sin tope). Se cambia en Avisos > Configurar avisos.
INSERT INTO configuracion (clave, valor, descripcion) VALUES
('compras_tope_mes', '0', 'Tope de compras por mes en $ (0 = sin tope)');

-- 2) Lo que quedó cargado en el presupuesto de compras vuelve al capital
INSERT INTO registros_financieros (tipo, monto, desripcion, fecha)
SELECT 'INGRESO', x.disponible, 'Devolución de presupuesto de compras', NOW() FROM (SELECT
    (SELECT IFNULL(SUM(monto), 0) FROM registros_financieros WHERE tipo = 'EGRESO' AND desripcion = 'Presupuesto de compras') -
    (SELECT IFNULL(SUM(monto), 0) FROM registros_financieros WHERE tipo = 'INGRESO' AND desripcion = 'Devolución de presupuesto de compras') -
    (SELECT IFNULL(SUM(total), 0) FROM pedido_compra WHERE estado_compra <> 'Anulado'
        AND EXISTS (SELECT 1 FROM registros_financieros WHERE tipo = 'COMPRA' AND pedido_compra_id = pedido_compra.id_pedido_compra)) AS disponible
) x WHERE x.disponible > 0;
