-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 06-09-2025 a las 23:49:52
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `pizzeria`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detallepedido`
--

CREATE TABLE `detallepedido` (
  `DetalleID` int(11) NOT NULL,
  `PedidoID` int(11) NOT NULL,
  `MenuID` int(11) NOT NULL,
  `Cantidad` int(11) NOT NULL DEFAULT 1,
  `PrecioUnitario` decimal(8,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `empleado`
--

CREATE TABLE `empleado` (
  `EmpleadoID` int(11) NOT NULL,
  `Nombre` varchar(60) DEFAULT NULL,
  `Apellido` varchar(60) DEFAULT NULL,
  `Correo` varchar(100) DEFAULT NULL,
  `Telefono` varchar(20) DEFAULT NULL,
  `FechaContratacion` date DEFAULT NULL,
  `Posicion` varchar(60) DEFAULT NULL,
  `Salario` decimal(10,2) NOT NULL,
  `SucursalID` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `factura`
--

CREATE TABLE `factura` (
  `FacturaID` int(11) NOT NULL,
  `PedidoID` int(11) NOT NULL,
  `FechaFactura` datetime NOT NULL DEFAULT current_timestamp(),
  `MontoTotal` decimal(10,2) NOT NULL,
  `Impuestos` decimal(10,2) NOT NULL,
  `MetodoPago` enum('Efectivo','Tarjeta','Transferencia') NOT NULL,
  `SucursalID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `horastrabajadas`
--

CREATE TABLE `horastrabajadas` (
  `RegistroID` int(11) NOT NULL,
  `EmpleadoID` int(11) NOT NULL,
  `Fecha` date NOT NULL,
  `HorasTrabajadas` decimal(4,2) NOT NULL,
  `HorasExtras` decimal(4,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `inventario`
--

CREATE TABLE `inventario` (
  `InventarioID` int(11) NOT NULL,
  `NombreProducto` varchar(100) NOT NULL,
  `Cantidad` int(11) NOT NULL DEFAULT 0,
  `CantidadMinima` int(11) NOT NULL DEFAULT 10,
  `FechaIngreso` date NOT NULL,
  `FechaVencimiento` date DEFAULT NULL,
  `SucursalID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `inventario`
--

INSERT INTO `inventario` (`InventarioID`, `NombreProducto`, `Cantidad`, `CantidadMinima`, `FechaIngreso`, `FechaVencimiento`, `SucursalID`) VALUES
(1, 'Harina para pizza', 50, 10, '2025-01-01', '2025-12-31', 1),
(2, 'Queso mozzarella', 15, 5, '2025-01-01', '2025-02-15', 1),
(3, 'Salsa de tomate', 30, 8, '2025-01-01', '2025-06-30', 1),
(4, 'Pepperoni', 15, 3, '2025-01-01', '2025-02-28', 1),
(5, 'champiñones', 300, 10, '2025-08-05', NULL, 2),
(6, 'chorizos', 200, 10, '2025-08-05', NULL, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `menu`
--

CREATE TABLE `menu` (
  `MenuID` int(11) NOT NULL,
  `Nombre` varchar(100) NOT NULL,
  `Descripcion` text DEFAULT NULL,
  `Precio` decimal(8,2) NOT NULL,
  `Disponible` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `menu`
--

INSERT INTO `menu` (`MenuID`, `Nombre`, `Descripcion`, `Precio`, `Disponible`) VALUES
(1, 'Pizza Margarita', 'Pizza clásica con tomate, mozzarella y albahaca fresca', 45.00, 1),
(2, 'Pizza Pepperoni', 'Pizza con salsa de tomate, mozzarella y pepperoni', 50.00, 1),
(3, 'Pizza Hawaiana', 'Pizza con jamón, piña y queso mozzarella', 48.00, 1),
(4, 'Pizza Vegetariana', 'Pizza con verduras frescas y queso mozzarella', 52.00, 1),
(5, 'Refresco', 'Bebida gaseosa 500ml', 8.00, 1),
(6, 'don calzone', 'pizza especial', 35.00, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `movimientoinventario`
--

CREATE TABLE `movimientoinventario` (
  `MovimientoID` int(11) NOT NULL,
  `InventarioID` int(11) NOT NULL,
  `FechaMovimiento` timestamp NOT NULL DEFAULT current_timestamp(),
  `TipoMovimiento` enum('Entrada','Salida') NOT NULL,
  `Cantidad` int(11) NOT NULL,
  `Motivo` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `movimientoinventario`
--

INSERT INTO `movimientoinventario` (`MovimientoID`, `InventarioID`, `FechaMovimiento`, `TipoMovimiento`, `Cantidad`, `Motivo`) VALUES
(1, 1, '2025-08-06 05:18:49', 'Entrada', 25, NULL),
(2, 1, '2025-08-06 05:19:04', 'Salida', 25, NULL),
(3, 1, '2025-08-06 05:19:44', 'Entrada', 30, NULL),
(4, 2, '2025-08-06 05:20:16', 'Salida', 10, NULL),
(5, 1, '2025-08-07 03:50:41', 'Salida', 30, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pedido`
--

CREATE TABLE `pedido` (
  `PedidoID` int(11) NOT NULL,
  `FechaPedido` datetime NOT NULL DEFAULT current_timestamp(),
  `EmpleadoID` int(11) NOT NULL,
  `SucursalID` int(11) NOT NULL,
  `EstadoPedido` enum('Pendiente','En Preparación','Listo','Entregado','Cancelado') NOT NULL DEFAULT 'Pendiente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sesionestrabajos`
--

CREATE TABLE `sesionestrabajos` (
  `SesionID` int(11) NOT NULL,
  `EmpleadoID` int(11) NOT NULL,
  `FechaEntrada` datetime NOT NULL,
  `FechaSalida` datetime DEFAULT NULL,
  `HorasTrabajadas` decimal(5,2) DEFAULT NULL,
  `Estado` enum('activa','finalizada') DEFAULT 'activa'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sucursal`
--

CREATE TABLE `sucursal` (
  `SucursalID` int(11) NOT NULL,
  `Nombre` varchar(100) NOT NULL,
  `Direccion` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `sucursal`
--

INSERT INTO `sucursal` (`SucursalID`, `Nombre`, `Direccion`) VALUES
(1, 'PizzaDelight Centro', 'Av. Central 123, Ciudad'),
(2, 'PizzaDelight Norte', 'Calle Norte 456, Ciudad'),
(3, 'PizzaDelight Sur', 'Boulevard Sur 789, Ciudad'),
(4, 'pizzeria villa nueva', 'zona 1 villa nueva');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `users`
--

CREATE TABLE `users` (
  `UserID` int(11) NOT NULL,
  `username` varchar(60) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `role` enum('admin','manager','employee') NOT NULL DEFAULT 'employee',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `rol` enum('admin','empleado','gerente') NOT NULL DEFAULT 'empleado',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `Telefono` varchar(50) DEFAULT NULL,
  `SucursalID` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `users`
--

INSERT INTO `users` (`UserID`, `username`, `password`, `email`, `role`, `created_at`, `last_login`, `active`, `rol`, `fecha_creacion`, `activo`, `Telefono`, `SucursalID`) VALUES
(1, 'admin', '1234', 'admin@pizzadelight.com', 'admin', '2025-08-06 04:26:47', NULL, 1, 'admin', '2025-08-06 05:52:46', 1, '52625225', 1),
(2, 'prueba', '1234', 'manager@pizzadelight.com', 'employee', '2025-08-06 04:26:47', NULL, 1, 'empleado', '2025-08-06 05:52:46', 1, '52665225', 2),
(5, 'adrian', '1234', 'adrianesteban1603@gmail.com', 'employee', '2025-08-06 06:23:09', NULL, 1, 'admin', '2025-08-06 06:23:09', 1, '78956532', 3);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `detallepedido`
--
ALTER TABLE `detallepedido`
  ADD PRIMARY KEY (`DetalleID`),
  ADD KEY `PedidoID` (`PedidoID`),
  ADD KEY `MenuID` (`MenuID`);

--
-- Indices de la tabla `empleado`
--
ALTER TABLE `empleado`
  ADD PRIMARY KEY (`EmpleadoID`),
  ADD UNIQUE KEY `Correo` (`Correo`),
  ADD KEY `SucursalID` (`SucursalID`);

--
-- Indices de la tabla `factura`
--
ALTER TABLE `factura`
  ADD PRIMARY KEY (`FacturaID`),
  ADD KEY `PedidoID` (`PedidoID`),
  ADD KEY `SucursalID` (`SucursalID`);

--
-- Indices de la tabla `horastrabajadas`
--
ALTER TABLE `horastrabajadas`
  ADD PRIMARY KEY (`RegistroID`),
  ADD KEY `EmpleadoID` (`EmpleadoID`);

--
-- Indices de la tabla `inventario`
--
ALTER TABLE `inventario`
  ADD PRIMARY KEY (`InventarioID`),
  ADD KEY `SucursalID` (`SucursalID`);

--
-- Indices de la tabla `menu`
--
ALTER TABLE `menu`
  ADD PRIMARY KEY (`MenuID`);

--
-- Indices de la tabla `movimientoinventario`
--
ALTER TABLE `movimientoinventario`
  ADD PRIMARY KEY (`MovimientoID`),
  ADD KEY `InventarioID` (`InventarioID`);

--
-- Indices de la tabla `pedido`
--
ALTER TABLE `pedido`
  ADD PRIMARY KEY (`PedidoID`),
  ADD KEY `EmpleadoID` (`EmpleadoID`),
  ADD KEY `SucursalID` (`SucursalID`);

--
-- Indices de la tabla `sesionestrabajos`
--
ALTER TABLE `sesionestrabajos`
  ADD PRIMARY KEY (`SesionID`),
  ADD KEY `EmpleadoID` (`EmpleadoID`);

--
-- Indices de la tabla `sucursal`
--
ALTER TABLE `sucursal`
  ADD PRIMARY KEY (`SucursalID`);

--
-- Indices de la tabla `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`UserID`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `idx_users_rol` (`rol`),
  ADD KEY `idx_users_activo` (`activo`),
  ADD KEY `idx_users_email` (`email`),
  ADD KEY `idx_users_sucursal` (`SucursalID`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `detallepedido`
--
ALTER TABLE `detallepedido`
  MODIFY `DetalleID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `empleado`
--
ALTER TABLE `empleado`
  MODIFY `EmpleadoID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `factura`
--
ALTER TABLE `factura`
  MODIFY `FacturaID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `horastrabajadas`
--
ALTER TABLE `horastrabajadas`
  MODIFY `RegistroID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `inventario`
--
ALTER TABLE `inventario`
  MODIFY `InventarioID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `menu`
--
ALTER TABLE `menu`
  MODIFY `MenuID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `movimientoinventario`
--
ALTER TABLE `movimientoinventario`
  MODIFY `MovimientoID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `pedido`
--
ALTER TABLE `pedido`
  MODIFY `PedidoID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `sesionestrabajos`
--
ALTER TABLE `sesionestrabajos`
  MODIFY `SesionID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `sucursal`
--
ALTER TABLE `sucursal`
  MODIFY `SucursalID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `users`
--
ALTER TABLE `users`
  MODIFY `UserID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `detallepedido`
--
ALTER TABLE `detallepedido`
  ADD CONSTRAINT `detallepedido_ibfk_1` FOREIGN KEY (`PedidoID`) REFERENCES `pedido` (`PedidoID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `detallepedido_ibfk_2` FOREIGN KEY (`MenuID`) REFERENCES `menu` (`MenuID`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `empleado`
--
ALTER TABLE `empleado`
  ADD CONSTRAINT `empleado_ibfk_1` FOREIGN KEY (`SucursalID`) REFERENCES `sucursal` (`SucursalID`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `factura`
--
ALTER TABLE `factura`
  ADD CONSTRAINT `factura_ibfk_1` FOREIGN KEY (`PedidoID`) REFERENCES `pedido` (`PedidoID`) ON UPDATE CASCADE,
  ADD CONSTRAINT `factura_ibfk_2` FOREIGN KEY (`SucursalID`) REFERENCES `sucursal` (`SucursalID`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `horastrabajadas`
--
ALTER TABLE `horastrabajadas`
  ADD CONSTRAINT `horastrabajadas_ibfk_1` FOREIGN KEY (`EmpleadoID`) REFERENCES `empleado` (`EmpleadoID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `inventario`
--
ALTER TABLE `inventario`
  ADD CONSTRAINT `inventario_ibfk_1` FOREIGN KEY (`SucursalID`) REFERENCES `sucursal` (`SucursalID`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `movimientoinventario`
--
ALTER TABLE `movimientoinventario`
  ADD CONSTRAINT `movimientoinventario_ibfk_1` FOREIGN KEY (`InventarioID`) REFERENCES `inventario` (`InventarioID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `pedido`
--
ALTER TABLE `pedido`
  ADD CONSTRAINT `pedido_ibfk_1` FOREIGN KEY (`EmpleadoID`) REFERENCES `empleado` (`EmpleadoID`) ON UPDATE CASCADE,
  ADD CONSTRAINT `pedido_ibfk_2` FOREIGN KEY (`SucursalID`) REFERENCES `sucursal` (`SucursalID`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `sesionestrabajos`
--
ALTER TABLE `sesionestrabajos`
  ADD CONSTRAINT `sesionestrabajos_ibfk_1` FOREIGN KEY (`EmpleadoID`) REFERENCES `empleado` (`EmpleadoID`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
