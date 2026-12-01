
-- Activar la generacion de UUID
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

-- TABLA DE PRODUCTOS
CREATE TABLE productos (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    marca VARCHAR(100) NOT NULL,
    modelo VARCHAR(100) NOT NULL,
    precio DECIMAL(10,2) NOT NULL,
    stock INTEGER NOT NULL DEFAULT 0,
    imagen VARCHAR(255),
    categoria_id UUID REFERENCES categorias(id)
);

-- CATEGORIAS
INSERT INTO categorias (id, nombre) VALUES
('5f9052e3-8ffa-4a34-970b-f2aefb47705c', 'Automatico'),
('2492d3c7-f6e9-4cf6-82c7-666e654bafcb', 'Clasico'),
('6f604890-3468-4d10-a0de-21e455882394', 'Deportivo'),
('d6001935-47c3-43ca-aa38-af54c907252a', 'Elegante');

-- PRODUCTOS
INSERT INTO productos (id, marca, modelo, precio, stock, imagen, categoria_id) VALUES
(
    '32bd11bb-4a49-44d4-b847-1a6c141547a9',
    'Casio G-Shock', 'GA-2100', 125.00, 5,
    '32bd11bb-4a49-44d4-b847-1a6c141547a9_f7beb237.jpg',
    '6f604890-3468-4d10-a0de-21e455882394'
),
(
    '7b92beba-6af5-4838-b8a1-5dd2d42ecb81',
    'Festina', 'Carrera', 50.00, 19,
    '3da06247b517aba11b15da778bf00c42.webp',
    '6f604890-3468-4d10-a0de-21e455882394'
),
(
    '9c5256a0-63a0-4ad6-9c9f-194338634757',
    'Haiku', 'spirit', 300.00, 3,
    '3c8a65c8f298c650666ad74c79e782e2.webp',
    '2492d3c7-f6e9-4cf6-82c7-666e654bafcb'
),
(
    '31ff0564-1189-47d5-9d59-f2bd0e8852d7',
    'Hamilton', 'Khaki Field', 595.00, 3,
    '31ff0564-1189-47d5-9d59-f2bd0e8852d7_85b6cf6b.jpg',
    '2492d3c7-f6e9-4cf6-82c7-666e654bafcb'
),
(
    '81b61902-5b87-4fd4-bea4-55f09440f5db',
    'Hublot', 'aventure', 100000.00, 3,
    '7e43b61aa4fba5e988eb0841e469838b.webp',
    '6f604890-3468-4d10-a0de-21e455882394'
),
(
    'c58c170c-6e2a-4d3b-8a85-63716ab8e93c',
    'Oris', 'Aquis Date', 2200.00, 2,
    'c58c170c-6e2a-4d3b-8a85-63716ab8e93c_863cb1ab.jpg',
    '5f9052e3-8ffa-4a34-970b-f2aefb47705c'
),
(
    '2550f31d-36f3-49d2-a79a-478d5be829fe',
    'Patek', 'Nautilius', 1500000.00, 1,
    'a70f9d1f8d4a54c0bac460b616eb7585.webp',
    'd6001935-47c3-43ca-aa38-af54c907252a'
),
(
    '4c38d532-e8c4-46bc-8952-9573ba83fd0c',
    'Pulsar', 'racin', 600.00, 2,
    'f1d27ae3bd6adc12f37b609db9460f06.jpg',
    '6f604890-3468-4d10-a0de-21e455882394'
),
(
    '1d625f3e-2752-49b4-b3ed-452b5b9ab8ff',
    'SpeedMaster', 'Conquer', 6000.00, 6,
    'dc476dc4f062d4b9c13bad2fa42ef9a7.webp',
    '6f604890-3468-4d10-a0de-21e455882394'
),
(
    '14ac3699-4c40-4dd5-9910-058048cd7a9d',
    'Tissot', 'PRX', 675.00, 4,
    '14ac3699-4c40-4dd5-9910-058048cd7a9d_bcab9d3c.jpg',
    'd6001935-47c3-43ca-aa38-af54c907252a'
);

-- USUARIOS
-- Administrador: admin / Relojes2026
-- Usuario normal: user / User1
INSERT INTO usuarios (nombre, email, password, rol) VALUES
(
    'admin',
    'admin@relojes.local',
    '$2y$10$NyT7HZwcUzOMk8CyjySXz.A0J6UQPyLM4GpCt.RRHdfl2JRcSuSRq',
    'admin'
),
(
    'user',
    'user@relojes.local',
    '$2y$10$qeNOppMNMjTbLwQz20n6ueF.97sc844q4URwiTqHWPIUc7hi/wYp.',
    'user'
);