-- Migración: Añadir Teléfono y Sucursal a users y relacionar con Sucursal
-- Ejecutar en la base de datos `pizzeria`

-- 1) Agregar columna Telefono si no existe
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS Telefono VARCHAR(50) NULL;

-- 2) Agregar columna SucursalID si no existe
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS SucursalID INT NULL;

-- 3) Crear índice para SucursalID
CREATE INDEX IF NOT EXISTS idx_users_sucursal ON users(SucursalID);

-- 4) Agregar clave foránea hacia Sucursal(SucursalID)
ALTER TABLE users
  ADD CONSTRAINT IF NOT EXISTS fk_users_sucursal
  FOREIGN KEY (SucursalID) REFERENCES Sucursal(SucursalID)
  ON UPDATE CASCADE
  ON DELETE SET NULL;





