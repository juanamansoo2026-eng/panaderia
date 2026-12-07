-- PEDIDO DE COMPRA SIN CAJA: las compras ya no dependen de la caja
ALTER TABLE `pedido_compra` DROP FOREIGN KEY `pedido_compra_ibfk_3`;
ALTER TABLE `pedido_compra` DROP COLUMN `turno_id`;
