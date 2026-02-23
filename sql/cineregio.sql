-- ============================================================
--  CINE REGIO - Script de Base de Datos
--  Compatible con MySQL 5.7+ / MariaDB 10.x
-- ============================================================

CREATE DATABASE IF NOT EXISTS cineregio
  CHARACTER SET utf8
  COLLATE utf8_general_ci;

USE cineregio;

-- ------------------------------------------------------------
-- Tabla: users
-- Usuarios del sistema (admin y usuario regular)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nombre     VARCHAR(100)              NOT NULL,
  email      VARCHAR(100)  UNIQUE      NOT NULL,
  password   VARCHAR(255)              NOT NULL,
  rol        ENUM('admin','usuario')   DEFAULT 'usuario',
  created_at TIMESTAMP                 DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ------------------------------------------------------------
-- Tabla: boletas
-- Boletas/tickets generados por el administrador
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS boletas (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  codigo           VARCHAR(20)   UNIQUE NOT NULL,
  numero_serie     VARCHAR(10)          NOT NULL,
  estado           ENUM('pendiente','pagado') DEFAULT 'pendiente',
  ingreso_estado   TINYINT(1)           DEFAULT 0,
  nombre_cliente   VARCHAR(100)         DEFAULT NULL,
  cedula_cliente   VARCHAR(20)          DEFAULT NULL,
  sala             VARCHAR(20)          DEFAULT NULL,
  fila             VARCHAR(10)          DEFAULT NULL,
  asiento          VARCHAR(10)          DEFAULT NULL,
  fecha_asignacion DATETIME             DEFAULT NULL,
  fecha_ingreso    DATETIME             DEFAULT NULL,
  created_at       TIMESTAMP            DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ------------------------------------------------------------
-- Tabla: configuracion
-- Configuración global del ticket (siempre 1 fila con id=1)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS configuracion (
  id            INT          PRIMARY KEY DEFAULT 1,
  nombre_cine   VARCHAR(100) DEFAULT 'CINE REGIO',
  titulo_evento VARCHAR(200) DEFAULT 'TICKET DE PELÍCULA',
  pelicula      VARCHAR(200) DEFAULT 'NOMBRE DE LA PELÍCULA',
  fecha_funcion VARCHAR(50)  DEFAULT '12 DE AGOSTO',
  hora_funcion  VARCHAR(20)  DEFAULT '8:00 P.M.',
  costo         VARCHAR(30)  DEFAULT '$50 MXN',
  direccion     VARCHAR(300) DEFAULT 'CENTRO CULTURAL, CALLE PRINCIPAL 123'
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ------------------------------------------------------------
-- Datos iniciales
-- ------------------------------------------------------------

-- Admin por defecto  (password: admin123 en MD5)
INSERT INTO users (nombre, email, password, rol)
VALUES ('Administrador', 'admin@cineregio.com', MD5('admin123'), 'admin')
ON DUPLICATE KEY UPDATE id = id;

-- Configuración inicial
INSERT INTO configuracion (id)
VALUES (1)
ON DUPLICATE KEY UPDATE id = id;

-- Boletas de ejemplo para pruebas rápidas
INSERT IGNORE INTO boletas (codigo, numero_serie, estado) VALUES
  ('12345678', 'A001', 'pendiente'),
  ('87654321', 'A002', 'pendiente'),
  ('11223344', 'A003', 'pagado');

-- ============================================================
-- FIN DEL SCRIPT
-- ============================================================
