-- MOTORED 360 – Esquema de la base de datos
-- Fase 2. MariaDB 10.4+ (XAMPP), InnoDB, utf8mb4.
-- Importar con:  mysql -u root -p < motored360.sql
--                o desde phpMyAdmin > Importar
--
-- El script es idempotente: se puede volver a ejecutar y recrea las tablas vacías.

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS motored360
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE motored360;

-- Se eliminan en orden inverso a las dependencias.
DROP TABLE IF EXISTS bitacora;
DROP TABLE IF EXISTS mantenimientos;
DROP TABLE IF EXISTS ventas;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS motos;
DROP TABLE IF EXISTS usuarios;

-- Usuarios del sistema. Solo el administrador los crea (RF09).
CREATE TABLE usuarios (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario       VARCHAR(50)  NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    nombre        VARCHAR(100) NOT NULL,
    rol           ENUM('administrador', 'vendedor', 'tecnico') NOT NULL,
    activo        TINYINT(1)   NOT NULL DEFAULT 1,
    creado_en     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuarios_usuario (usuario)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Inventario por referencia, con cantidad. No hay chasis individual (SDD, sección 8.1).
CREATE TABLE motos (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    marca      VARCHAR(50)  NOT NULL,
    modelo     VARCHAR(50)  NOT NULL,
    anio       SMALLINT UNSIGNED NOT NULL,
    cilindraje SMALLINT UNSIGNED NOT NULL,
    precio     DECIMAL(10, 2) NOT NULL,
    stock      INT NOT NULL DEFAULT 0,
    estado     ENUM('Disponible', 'Agotada', 'Inactiva') NOT NULL DEFAULT 'Disponible',
    PRIMARY KEY (id),
    KEY ix_motos_marca_modelo (marca, modelo),
    CONSTRAINT chk_motos_stock CHECK (stock >= 0),
    CONSTRAINT chk_motos_precio CHECK (precio > 0),
    CONSTRAINT chk_motos_anio CHECK (anio BETWEEN 1950 AND 2100),
    CONSTRAINT chk_motos_estado_stock CHECK (estado <> 'Disponible' OR stock > 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE clientes (
    id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    documento VARCHAR(20)  NOT NULL,
    nombre    VARCHAR(100) NOT NULL,
    telefono  VARCHAR(20)  NOT NULL,
    correo    VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_clientes_documento (documento)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Una moto por venta, con cantidad. Sin tabla de detalle (SDD, sección 7).
CREATE TABLE ventas (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cliente_id      INT UNSIGNED NOT NULL,
    moto_id         INT UNSIGNED NOT NULL,
    cantidad        INT UNSIGNED NOT NULL,
    precio_unitario DECIMAL(10, 2) NOT NULL,
    total           DECIMAL(12, 2) NOT NULL,
    estado          ENUM('Pendiente', 'Confirmada', 'Cancelada') NOT NULL DEFAULT 'Pendiente',
    fecha           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    usuario_id      INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    KEY ix_ventas_cliente (cliente_id),
    KEY ix_ventas_moto (moto_id),
    KEY ix_ventas_fecha (fecha),
    CONSTRAINT chk_ventas_cantidad CHECK (cantidad > 0),
    CONSTRAINT chk_ventas_total CHECK (total > 0),
    CONSTRAINT fk_ventas_cliente FOREIGN KEY (cliente_id) REFERENCES clientes (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_ventas_moto FOREIGN KEY (moto_id) REFERENCES motos (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_ventas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE mantenimientos (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    moto_id       INT UNSIGNED NOT NULL,
    tipo_servicio VARCHAR(100) NOT NULL,
    fecha_cita    DATETIME NOT NULL,
    estado        ENUM('Programada', 'Finalizada', 'Cancelada') NOT NULL DEFAULT 'Programada',
    observaciones TEXT NULL,
    usuario_id    INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    KEY ix_mantenimientos_moto (moto_id),
    KEY ix_mantenimientos_fecha (fecha_cita),
    CONSTRAINT fk_mantenimientos_moto FOREIGN KEY (moto_id) REFERENCES motos (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_mantenimientos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Registro de actividad. usuario_id es nulo cuando el inicio de sesión falla.
CREATE TABLE bitacora (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id INT UNSIGNED NULL,
    accion     VARCHAR(100) NOT NULL,
    recurso    VARCHAR(100) NOT NULL,
    resultado  VARCHAR(50)  NOT NULL,
    detalle    TEXT NULL,
    fecha      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_bitacora_fecha (fecha),
    KEY ix_bitacora_usuario (usuario_id),
    CONSTRAINT fk_bitacora_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
