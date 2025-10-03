-- Agregar columna UsuarioID a Pedido para identificar al usuario creador
ALTER TABLE Pedido
  ADD COLUMN IF NOT EXISTS UsuarioID INT NULL;

ALTER TABLE Pedido
  ADD INDEX IF NOT EXISTS idx_pedido_usuario (UsuarioID);

-- Asegurar FK hacia users(UserID)
ALTER TABLE Pedido
  ADD CONSTRAINT IF NOT EXISTS fk_pedido_usuario
  FOREIGN KEY (UsuarioID) REFERENCES users(UserID)
  ON UPDATE CASCADE
  ON DELETE SET NULL;

-- Agregar Nombre y Apellido a users
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS Nombre VARCHAR(60) NULL,
  ADD COLUMN IF NOT EXISTS Apellido VARCHAR(60) NULL;
-- Recetas: relación Menu -> Inventario con cantidad requerida por unidad de menú
CREATE TABLE IF NOT EXISTS Receta (
  RecetaID INT AUTO_INCREMENT PRIMARY KEY,
  MenuID INT NOT NULL,
  InventarioID INT NOT NULL,
  CantidadRequerida DECIMAL(10,2) NOT NULL,
  UNIQUE KEY uq_menu_inventario (MenuID, InventarioID),
  CONSTRAINT fk_receta_menu FOREIGN KEY (MenuID) REFERENCES Menu(MenuID) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_receta_inventario FOREIGN KEY (InventarioID) REFERENCES Inventario(InventarioID) ON DELETE CASCADE ON UPDATE CASCADE
);

-- Columna para referenciar pedido en movimientos
ALTER TABLE MovimientoInventario
  ADD COLUMN IF NOT EXISTS PedidoID INT NULL,
  ADD CONSTRAINT IF NOT EXISTS fk_mov_inv_pedido FOREIGN KEY (PedidoID) REFERENCES Pedido(PedidoID) ON DELETE SET NULL ON UPDATE CASCADE;
-- Script SQL para actualizar la tabla users y añadir sistema de roles
-- Ejecutar este script en la base de datos pizzeria

-- Verificar si las columnas ya existen antes de agregarlas
-- (Opcional: puedes verificar manualmente primero)

-- Primero, agregar la columna id como clave primaria auto-incremental si no existe
-- Esto es necesario para el sistema de gestión de usuarios
SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_NAME = 'users' AND COLUMN_NAME = 'id' AND TABLE_SCHEMA = 'pizzeria');
SET @sqlstmt := IF(@exist = 0, 'ALTER TABLE users ADD COLUMN id INT AUTO_INCREMENT PRIMARY KEY FIRST', 'SELECT "Column id already exists"');
PREPARE stmt FROM @sqlstmt;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Agregar columnas para el sistema de roles si no existen
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS email VARCHAR(255) NULL,
ADD COLUMN IF NOT EXISTS rol ENUM('admin', 'empleado', 'gerente') NOT NULL DEFAULT 'empleado',
ADD COLUMN IF NOT EXISTS fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
ADD COLUMN IF NOT EXISTS activo TINYINT(1) NOT NULL DEFAULT 1;

-- Crear un usuario administrador por defecto si no existe
-- Cambiar 'admin' y 'admin123' por las credenciales que desees
INSERT IGNORE INTO users (username, Password, email, rol, activo, fecha_creacion) 
VALUES ('admin', 'admin123', 'admin@pizzeria.com', 'admin', 1, NOW());

-- Actualizar usuarios existentes para que tengan rol 'empleado' por defecto
UPDATE users SET rol = 'empleado' WHERE rol IS NULL OR rol = '';
UPDATE users SET activo = 1 WHERE activo IS NULL;

-- Opcional: Crear índices para mejorar el rendimiento
CREATE INDEX IF NOT EXISTS idx_users_rol ON users(rol);
CREATE INDEX IF NOT EXISTS idx_users_activo ON users(activo);
CREATE INDEX IF NOT EXISTS idx_users_email ON users(email);

-- Mostrar información sobre los cambios
SELECT 'Script ejecutado exitosamente. Tabla users actualizada con sistema de roles.' as mensaje;