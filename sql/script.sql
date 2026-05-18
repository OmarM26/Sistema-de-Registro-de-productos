BEGIN;

CREATE TABLE IF NOT EXISTS bodegas (
    id SERIAL PRIMARY KEY,
    nombre_bodega VARCHAR(100) NOT NULL UNIQUE
);
-- tabla sucursales depende de bodegas
CREATE TABLE IF NOT EXISTS sucursales (
    id SERIAL PRIMARY KEY,
    id_bodega INT NOT NULL REFERENCES bodegas(id) ON DELETE CASCADE,
    nombre_sucursal VARCHAR(100) NOT NULL,
    UNIQUE (id_bodega, nombre_sucursal) -- no puede haber dos sucursales con el mismo nombre en la misma bodega
);

CREATE TABLE IF NOT EXISTS tipo_moneda (
    id SERIAL PRIMARY KEY,
    nombre_moneda VARCHAR(15) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS materiales (
    id SERIAL PRIMARY KEY,
    nombre_material VARCHAR(50) NOT NULL UNIQUE
);

-- tabla principal
CREATE TABLE IF NOT EXISTS productos (
    id SERIAL PRIMARY KEY,
    codigo_producto VARCHAR(15) NOT NULL UNIQUE,
    nombre_producto VARCHAR(50) NOT NULL,
    id_bodega INT NOT NULL REFERENCES bodegas(id),
    id_sucursal INT NOT NULL REFERENCES sucursales(id),
    id_moneda INT NOT NULL REFERENCES tipo_moneda(id),
    precio NUMERIC NOT NULL,
    descripcion TEXT NOT NULL,

    CONSTRAINT chk_codigo_producto CHECK (codigo_producto  ~ '^[a-zA-Z0-9]{5,15}$'),
    CONSTRAINT chk_nombre_producto CHECK (length(trim(nombre_producto)) BETWEEN 2  AND 50),
    CONSTRAINT chk_precio CHECK (precio >= 0),
    CONSTRAINT chk_descripcion CHECK (length(trim(descripcion)) BETWEEN 10 AND 1000)
);

-- tabla relacion productos-materiales
CREATE TABLE IF NOT EXISTS producto_materiales (
    id_productos INT NOT NULL REFERENCES productos(id) ON DELETE CASCADE,
    id_materiales INT NOT NULL REFERENCES materiales(id) ON DELETE CASCADE,

    PRIMARY KEY (id_productos, id_materiales)
);

CREATE INDEX IF NOT EXISTS idx_sucursales_id_bodega ON sucursales(id_bodega);
CREATE INDEX IF NOT EXISTS idx_productos_id_bodega ON productos(id_bodega);
CREATE INDEX IF NOT EXISTS idx_productos_id_sucursal ON productos(id_sucursal);

-- Datos iniciales
INSERT INTO bodegas (nombre_bodega) VALUES
    ('Bodega 1'),
    ('Bodega 2'),
    ('Bodega 3')
ON CONFLICT (nombre_bodega) DO NOTHING; -- Si existe lo ignora, no falla (lo hice porque utilice varias veces el codigo para probar)

INSERT INTO sucursales (id_bodega, nombre_sucursal)
SELECT b.id, s.nombre_sucursal
FROM (VALUES
    ('Bodega 1', 'Sucursal 1A'),
    ('Bodega 1', 'Sucursal 1B'),
    ('Bodega 2', 'Sucursal 2A'),
    ('Bodega 2', 'Sucursal 2B'),
    ('Bodega 3', 'Sucursal 3A'),
    ('Bodega 3', 'Sucursal 3B')
) AS s(nombre_bodega, nombre_sucursal)
JOIN bodegas b ON b.nombre_bodega = s.nombre_bodega
ON CONFLICT (id_bodega, nombre_sucursal) DO NOTHING;

INSERT INTO tipo_moneda (nombre_moneda) VALUES
    ('Peso Chileno'),
    ('Peso Argentino'),
    ('Peso Uruguayo'),
    ('Dolar')
ON CONFLICT (nombre_moneda) DO NOTHING;

INSERT INTO materiales (nombre_material) VALUES
    ('Plastico'),
    ('Metal'),
    ('Madera'),
    ('Vidrio'),
    ('Textil')
ON CONFLICT (nombre_material) DO NOTHING;

COMMIT;