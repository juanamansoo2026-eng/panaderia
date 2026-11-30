-- ANULACIÓN DE VENTAS: fecha, motivo y usuario que anuló
ALTER TABLE `ventas`
  ADD `fecha_anulacion` DATETIME NULL DEFAULT NULL,
  ADD `motivo_anulacion` VARCHAR(255) NULL DEFAULT NULL,
  ADD `usuario_anulacion` VARCHAR(50) NULL DEFAULT NULL;

-- las ventas que ya existen quedan confirmadas
UPDATE `ventas` SET `estado_venta` = 'Confirmado' WHERE `estado_venta` = '';
