-- CAPITAL RELACIONADO POR ID: cada movimiento de registros_financieros guarda el id de lo que lo generó
-- (antes solo se sabía por el texto de la descripción, por ejemplo 'Gasto #5').
-- No borra nada: agrega columnas (vacías = NULL cuando el movimiento no viene de otra tabla) y las completa.

-- 1) columnas nuevas
ALTER TABLE `registros_financieros`
  ADD `turno_caja_id` int(2) UNSIGNED NULL DEFAULT NULL,
  ADD `venta_id` int(10) UNSIGNED NULL DEFAULT NULL,
  ADD `pedido_compra_id` int(5) UNSIGNED NULL DEFAULT NULL,
  ADD `gasto_id` int(5) UNSIGNED NULL DEFAULT NULL,
  ADD `registro_anulado_id` bigint(20) UNSIGNED NULL DEFAULT NULL;

-- 2) completar los movimientos que ya están, leyendo el número que viene después del '#'
-- aperturas y cierres de caja
UPDATE `registros_financieros` r
  JOIN `turno_caja` t ON t.`id_turno` = CAST(SUBSTRING_INDEX(SUBSTRING(r.`desripcion`, LOCATE('#', r.`desripcion`) + 1), ' ', 1) AS UNSIGNED)
  SET r.`turno_caja_id` = t.`id_turno`
  WHERE r.`desripcion` LIKE 'Apertura de caja #%' OR r.`desripcion` LIKE 'Cierre de caja #%';

-- anulaciones de ventas
UPDATE `registros_financieros` r
  JOIN `ventas` v ON v.`id_venta` = CAST(SUBSTRING_INDEX(SUBSTRING(r.`desripcion`, LOCATE('#', r.`desripcion`) + 1), ' ', 1) AS UNSIGNED)
  SET r.`venta_id` = v.`id_venta`
  WHERE r.`desripcion` LIKE 'Anulación venta #%';

-- compras y sus anulaciones
UPDATE `registros_financieros` r
  JOIN `pedido_compra` p ON p.`id_pedido_compra` = CAST(SUBSTRING_INDEX(SUBSTRING(r.`desripcion`, LOCATE('#', r.`desripcion`) + 1), ' ', 1) AS UNSIGNED)
  SET r.`pedido_compra_id` = p.`id_pedido_compra`
  WHERE r.`desripcion` LIKE 'Compra #%' OR r.`desripcion` LIKE 'Anulación compra #%';

-- gastos y sus anulaciones
UPDATE `registros_financieros` r
  JOIN `gastos_administrativos` g ON g.`id_gasto` = CAST(SUBSTRING_INDEX(SUBSTRING(r.`desripcion`, LOCATE('#', r.`desripcion`) + 1), ' ', 1) AS UNSIGNED)
  SET r.`gasto_id` = g.`id_gasto`
  WHERE r.`desripcion` LIKE 'Gasto #%' OR r.`desripcion` LIKE 'Anulación gasto #%';

-- anulaciones de ingresos cargados a mano (apuntan al ingreso que anulan)
UPDATE `registros_financieros` r
  JOIN `registros_financieros` o ON o.`id_registro_financiero` = CAST(SUBSTRING_INDEX(SUBSTRING(r.`desripcion`, LOCATE('#', r.`desripcion`) + 1), ' ', 1) AS UNSIGNED)
  SET r.`registro_anulado_id` = o.`id_registro_financiero`
  WHERE r.`desripcion` LIKE 'Anulación ingreso #%';

-- 3) relaciones (claves foráneas): no deja guardar un id que no existe ni borrar algo que tiene movimientos de plata
ALTER TABLE `registros_financieros`
  ADD CONSTRAINT `registros_financieros_ibfk_1` FOREIGN KEY (`turno_caja_id`) REFERENCES `turno_caja` (`id_turno`) ON UPDATE CASCADE,
  ADD CONSTRAINT `registros_financieros_ibfk_2` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id_venta`) ON UPDATE CASCADE,
  ADD CONSTRAINT `registros_financieros_ibfk_3` FOREIGN KEY (`pedido_compra_id`) REFERENCES `pedido_compra` (`id_pedido_compra`) ON UPDATE CASCADE,
  ADD CONSTRAINT `registros_financieros_ibfk_4` FOREIGN KEY (`gasto_id`) REFERENCES `gastos_administrativos` (`id_gasto`) ON UPDATE CASCADE,
  ADD CONSTRAINT `registros_financieros_ibfk_5` FOREIGN KEY (`registro_anulado_id`) REFERENCES `registros_financieros` (`id_registro_financiero`) ON UPDATE CASCADE;

-- 4) para revisar: movimientos con '#' que quedaron sin relacionar (debería no traer nada)
SELECT `id_registro_financiero`, `tipo`, `monto`, `desripcion`, `fecha` FROM `registros_financieros`
WHERE `desripcion` LIKE '%#%' AND `turno_caja_id` IS NULL AND `venta_id` IS NULL AND `pedido_compra_id` IS NULL
  AND `gasto_id` IS NULL AND `registro_anulado_id` IS NULL;
