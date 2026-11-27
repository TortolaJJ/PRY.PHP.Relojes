
-- Activar la generación de UUID
CREATE EXTENSION IF NOT EXISTS pgcrypto;

-- TABLA DE USUARIOS
CREATE TABLE usuarios (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    rol VARCHAR(20) NOT NULL DEFAULT 'usuario'
);

-- TABLA DE CATEGORIAS
CREATE TABLE categorias (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    nombre VARCHAR(100) NOT NULL UNIQUE
);

-- TABLA DE PRODUCTOS (RELOJES)
CREATE TABLE productos (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    marca VARCHAR(100) NOT NULL,
    modelo VARCHAR(100) NOT NULL,
    precio DECIMAL(10,2) NOT NULL,
    stock INTEGER NOT NULL DEFAULT 0,
    imagen VARCHAR(255),
    categoria_id UUID REFERENCES categorias(id)
);

-- CATEGORIAS DE EJEMPLO
INSERT INTO categorias (nombre) VALUES
('Deportivo'),
('Clasico'),
('Elegante'),
('Automatico');

-- CUATRO RELOJES DE EJEMPLO
INSERT INTO productos (marca, modelo, precio, stock, categoria_id)
VALUES
(
    'Casio G-Shock',
    'GA-2100',
    99.99,
    5,
    (SELECT id FROM categorias WHERE nombre = 'Deportivo')
),
(
    'Hamilton',
    'Khaki Field',
    595.00,
    3,
    (SELECT id FROM categorias WHERE nombre = 'Clasico')
),
(
    'Tissot',
    'PRX',
    675.00,
    4,
    (SELECT id FROM categorias WHERE nombre = 'Elegante')
),
(
    'Oris',
    'Aquis Date',
    2200.00,
    2,
    (SELECT id FROM categorias WHERE nombre = 'Automatico')
);

    INSERT INTO usuarios (nombre, email, password, rol)
    VALUES (
    'user',
    'user@relojes.local',
    '$2y$10$qeNOppMNMjTbLwQz20n6ueF.97sc844q4URwiTqHWPIUc7hi/wYp.',
    'user'
);
