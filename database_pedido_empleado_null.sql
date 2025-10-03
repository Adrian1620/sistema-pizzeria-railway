-- Modificar tabla Pedido para permitir EmpleadoID NULL
-- Esto permitirá crear pedidos sin empleado asociado (usando solo usuario)

ALTER TABLE `pedido` 
MODIFY COLUMN `EmpleadoID` int(11) NULL;

-- Actualizar la foreign key constraint para permitir NULL
ALTER TABLE `pedido` 
DROP FOREIGN KEY `pedido_ibfk_1`;

ALTER TABLE `pedido` 
ADD CONSTRAINT `pedido_ibfk_1` 
FOREIGN KEY (`EmpleadoID`) REFERENCES `empleado` (`EmpleadoID`) 
ON UPDATE CASCADE 
ON DELETE SET NULL;
