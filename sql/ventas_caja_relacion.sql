-- VENTAS RELACIONADAS CON LA CAJA: todas las ventas tienen caja y ventas.turno_caja_id pasa a ser clave foránea de turno_caja

-- 1) caja cerrada para las ventas viejas que quedaron con 0 (antes de que existiera la caja)
INSERT INTO `turno_caja` (`empleado_id`, `tipo_caja`, `turno`, `fecha_apertura`, `monto_inicial`, `fecha_cierre`, `total_recaudado`, `monto_final`, `estado`, `observaciones`)
SELECT 3, 'VENTAS', 'CAJA', MIN(`fecha`), 0, MAX(`fecha`),
       SUM(IF(`estado_venta` <> 'Anulado', `total`, 0)),
       SUM(IF(`estado_venta` <> 'Anulado' AND `forma_pago` = 'efectivo', `total`, 0)),
       'CERRADO', 'Ventas anteriores a la caja'
FROM `ventas` WHERE `turno_caja_id` NOT IN (SELECT `id_turno` FROM `turno_caja`);

-- 2) esas ventas pasan a esa caja
UPDATE `ventas` SET `turno_caja_id` = LAST_INSERT_ID() WHERE `turno_caja_id` NOT IN (SELECT `id_turno` FROM `turno_caja`);

-- 3) relación: no deja guardar una venta sin caja o con una caja que no existe, ni borrar una caja con ventas
ALTER TABLE `ventas`
  ADD CONSTRAINT `ventas_ibfk_2` FOREIGN KEY (`turno_caja_id`) REFERENCES `turno_caja` (`id_turno`) ON UPDATE CASCADE;
