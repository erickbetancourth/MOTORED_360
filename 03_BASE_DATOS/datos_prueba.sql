-- MOTORED 360 – Datos de prueba
-- Fase 2. Se ejecuta DESPUÉS de motored360.sql:
--     mysql -u root -p motored360 < datos_prueba.sql
--
-- Credenciales de laboratorio (contraseñas en claro, solo para pruebas locales):
--     administrador / Admin123*
--     vendedor      / Vendedor123*
--     tecnico       / Tecnico123*
--
-- Los hashes son bcrypt ($2y$) generados con password_hash(), compatibles con password_verify().
-- El script es idempotente: vacía las tablas antes de insertar.

SET NAMES utf8mb4;

USE motored360;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE bitacora;
TRUNCATE TABLE mantenimientos;
TRUNCATE TABLE ventas;
TRUNCATE TABLE clientes;
TRUNCATE TABLE motos;
TRUNCATE TABLE usuarios;
SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO usuarios (id, usuario, password_hash, nombre, rol, activo) VALUES
(1, 'administrador', '$2y$12$z/uy288bQNNpCo/y7S7.4egWc3dEF8tEIiRtJTPCjiYhdFrB3nJ.C', 'Administrador del sistema', 'administrador', 1),
(2, 'vendedor',      '$2y$12$626VUq5Zyg7pHSMCj7mj2eUHgWIKE0sS29FKEe1rnmALV.iTH8Rwq', 'Vendedor de mostrador',    'vendedor',      1),
(3, 'tecnico',       '$2y$12$peYt8KnuLqagbi6JWxPpoO07lkrC0YRXA8.gl6S5hmV2eRA/2rUwa', 'Técnico de taller',        'tecnico',       1);

INSERT INTO motos (id, marca, modelo, anio, cilindraje, precio, stock, estado) VALUES
(1, 'Yamaha', 'FZ 2.0',        2024, 149,  8900000.00,  5, 'Disponible'),
(2, 'Bajaj',  'Pulsar NS200',  2023, 199,  7500000.00,  3, 'Disponible'),
(3, 'Honda',  'CB 190R',       2024, 184,  9200000.00,  0, 'Agotada'),
(4, 'Suzuki', 'Gixxer 150',    2022, 155,  6800000.00,  0, 'Inactiva'),
(5, 'KTM',    'Duke 200',      2025, 199, 13500000.00,  2, 'Disponible'),
(6, 'AKT',    'NKD 125',       2023, 124,  4900000.00, 10, 'Disponible');

INSERT INTO clientes (id, documento, nombre, telefono, correo) VALUES
(1, '1112345678', 'Laura Gómez Restrepo',     '3001234567', 'laura.gomez@ejemplo.com'),
(2, '1098765432', 'Andrés Felipe Ospina',     '3109876543', 'andres.ospina@ejemplo.com'),
(3, '43567890',   'Marcela Ríos Cárdenas',    '3157654321', 'marcela.rios@ejemplo.com'),
(4, '1032456789', 'Julián David Marín',       '3204567890', 'julian.marin@ejemplo.com'),
(5, '52987654',   'Carolina Peña Salazar',    '3008765432', 'carolina.pena@ejemplo.com');
