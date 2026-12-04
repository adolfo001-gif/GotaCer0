-- SIMCRA · esquema de base de datos (única fuente: install.php también lo usa).
-- No uses ";" dentro de comentarios ni de textos: install.php separa las sentencias por ";" al final de línea.

CREATE DATABASE IF NOT EXISTS simcra
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE simcra;

CREATE TABLE IF NOT EXISTS usuarios (
  id_usuario INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  correo VARCHAR(120) NOT NULL UNIQUE,
  contrasena VARCHAR(255) NOT NULL,
  rol ENUM('admin','direccion','administracion','mantenimiento','docente','alumno') NOT NULL,
  estado TINYINT(1) NOT NULL DEFAULT 1,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cisternas (
  id_cisterna INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  ubicacion VARCHAR(150),
  capacidad_litros INT NOT NULL,
  nivel_minimo DECIMAL(5,2) NOT NULL DEFAULT 20.00,
  estado TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lecturas (
  id_lectura INT AUTO_INCREMENT PRIMARY KEY,
  id_cisterna INT NOT NULL,
  fecha DATETIME NOT NULL,
  nivel_porcentaje DECIMAL(5,2) NOT NULL,
  id_usuario INT NULL,
  INDEX idx_lecturas_cisterna_fecha (id_cisterna, fecha),
  FOREIGN KEY (id_cisterna) REFERENCES cisternas(id_cisterna),
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS consumo (
  id_consumo INT AUTO_INCREMENT PRIMARY KEY,
  fecha DATE NOT NULL,
  litros DECIMAL(10,2) NOT NULL,
  periodo ENUM('diario','semanal','mensual') NOT NULL DEFAULT 'diario',
  observaciones VARCHAR(255),
  id_usuario INT NULL,
  INDEX idx_consumo_fecha (fecha),
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pipas (
  id_pipa INT AUTO_INCREMENT PRIMARY KEY,
  fecha DATE NOT NULL,
  litros INT NOT NULL,
  costo DECIMAL(10,2) NOT NULL,
  proveedor VARCHAR(100),
  responsable VARCHAR(100),
  id_usuario INT NULL,
  INDEX idx_pipas_fecha (fecha),
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fugas (
  id_fuga INT AUTO_INCREMENT PRIMARY KEY,
  ubicacion VARCHAR(150) NOT NULL,
  descripcion TEXT,
  fotografia VARCHAR(255),
  fecha_reporte DATETIME NOT NULL,
  prioridad ENUM('baja','media','alta') NOT NULL DEFAULT 'media',
  estado ENUM('pendiente','en_proceso','atendida') NOT NULL DEFAULT 'pendiente',
  fecha_atencion DATETIME NULL,
  id_usuario INT NULL,
  INDEX idx_fugas_estado (estado),
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS alertas (
  id_alerta INT AUTO_INCREMENT PRIMARY KEY,
  tipo ENUM('nivel_bajo','consumo_alto') NOT NULL,
  mensaje VARCHAR(255) NOT NULL,
  fecha DATETIME NOT NULL,
  leida TINYINT(1) NOT NULL DEFAULT 0,
  INDEX idx_alertas_leida_fecha (leida, fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS metas (
  id_meta INT AUTO_INCREMENT PRIMARY KEY,
  periodo CHAR(7) NOT NULL,
  porcentaje_reduccion DECIMAL(5,2) NOT NULL,
  consumo_objetivo DECIMAL(12,2) NOT NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_metas_periodo (periodo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bitacora (
  id_bitacora INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT NULL,
  accion VARCHAR(255) NOT NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_bitacora_fecha (fecha),
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO cisternas (id_cisterna, nombre, ubicacion, capacidad_litros, nivel_minimo)
VALUES (1, 'Cisterna Principal', 'Patio central', 20000, 20.00),
       (2, 'Cisterna Edificio B', 'Edificio B', 10000, 25.00)
ON DUPLICATE KEY UPDATE id_cisterna = id_cisterna;
