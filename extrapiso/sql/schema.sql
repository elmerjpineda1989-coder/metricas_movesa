-- ============================================================
--  MOVESA · Plataforma Extrapiso
--  Esquema de base de datos MySQL / MariaDB (XAMPP)
-- ============================================================
--  Uso:  importar este archivo desde phpMyAdmin
--        o:  mysql -u root < schema.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS movesa_extrapiso
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE movesa_extrapiso;

-- ------------------------------------------------------------
--  Tabla principal: actividades extrapiso programadas
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS actividades (
    id                INT AUTO_INCREMENT PRIMARY KEY,

    -- Ubicacion organizacional (se guardan como texto para el reporte)
    zona              VARCHAR(10)   NOT NULL,          -- NOL / CSO
    region            VARCHAR(30)   NOT NULL,          -- Norte1, Norte2, Litoral, Occidente, CSO1, CSO2, Sur
    tienda_id         VARCHAR(30)   NOT NULL,          -- clave de la tienda (de config/tiendas.php)
    tienda_nombre     VARCHAR(120)  NOT NULL,          -- nombre visible de la tienda

    -- Definicion de la actividad
    jefe_tienda       VARCHAR(120)  DEFAULT NULL,      -- responsable
    tipo_actividad    VARCHAR(50)   NOT NULL,          -- Carpa comercial, Visita empresa amiga, Volanteo, Barrido comercial, Feria de motos
    lugar_nombre      VARCHAR(255)  NOT NULL,          -- lugar seleccionado en el mapa
    lugar_lat         DECIMAL(10,7) DEFAULT NULL,
    lugar_lng         DECIMAL(10,7) DEFAULT NULL,

    -- Calendario
    fecha_inicio      DATE          NOT NULL,
    fecha_fin         DATE          NOT NULL,
    hora_inicio       TIME          DEFAULT NULL,       -- hora de inicio del evento (opcional)
    hora_fin          TIME          DEFAULT NULL,       -- hora de fin del evento (opcional)
    semana            TINYINT       NOT NULL,          -- numero de semana ISO (Lun-Sab) calculado de fecha_inicio
    anio              SMALLINT      NOT NULL,

    -- Metas / objetivos
    meta_cotizaciones INT           NOT NULL DEFAULT 0,
    meta_ingresos     INT           NOT NULL DEFAULT 0,   -- ingresos de credito (cantidad)
    meta_venta        DECIMAL(12,2) NOT NULL DEFAULT 0,   -- venta (monto)
    objetivo          TEXT          DEFAULT NULL,          -- objetivo especifico redactado

    -- Resultado obtenido (se llena despues de ejecutar)
    obt_cotizaciones  INT           NOT NULL DEFAULT 0,
    obt_ingresos      INT           NOT NULL DEFAULT 0,
    obt_venta         DECIMAL(12,2) NOT NULL DEFAULT 0,
    observaciones     TEXT          DEFAULT NULL,

    estado            ENUM('Programada','En ejecucion','Finalizada') NOT NULL DEFAULT 'Programada',

    creado_en         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_zona    (zona),
    INDEX idx_region  (region),
    INDEX idx_tienda  (tienda_id),
    INDEX idx_semana  (anio, semana)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Si la tabla ya existia sin estas columnas (instalaciones previas), agregarlas.
ALTER TABLE actividades ADD COLUMN IF NOT EXISTS hora_inicio TIME DEFAULT NULL AFTER fecha_fin;
ALTER TABLE actividades ADD COLUMN IF NOT EXISTS hora_fin TIME DEFAULT NULL AFTER hora_inicio;

-- ------------------------------------------------------------
--  Facturas reales (OINV, SQL Server MOVESA) asociadas a una
--  actividad. El jefe de tienda sube un Excel con la columna
--  "Documento" en resultados.php; cada numero se valida contra
--  OINV y se guarda aqui con su tipo de venta y valor en USD.
--  Es evidencia/detalle adicional: NO reemplaza obt_venta.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS facturas_actividad (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    actividad_id   INT           NOT NULL,
    documento      VARCHAR(30)   NOT NULL,       -- DocNum de OINV, tal como viene del Excel
    encontrado     TINYINT(1)    NOT NULL DEFAULT 0,
    cardcode       VARCHAR(30)   DEFAULT NULL,
    tipo_venta     ENUM('CONTADO','CREDITO','OTRO') DEFAULT NULL,
    fecha_factura  DATE          DEFAULT NULL,
    moneda         VARCHAR(5)    DEFAULT NULL,
    valor_usd      DECIMAL(12,2) DEFAULT NULL,
    descripcion    VARCHAR(500)  DEFAULT NULL,   -- INV1.Dscription de las lineas del documento (join por DocEntry)
    numero_serie   VARCHAR(255)  DEFAULT NULL,   -- INV1.U_MSERIE de las lineas con serie (motos)
    cargado_en     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uq_actividad_doc (actividad_id, documento),
    INDEX idx_actividad (actividad_id),
    CONSTRAINT fk_factura_actividad FOREIGN KEY (actividad_id)
        REFERENCES actividades(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Si la tabla ya existia sin estas columnas (instalaciones previas), agregarlas.
ALTER TABLE facturas_actividad ADD COLUMN IF NOT EXISTS descripcion VARCHAR(500) DEFAULT NULL AFTER valor_usd;
ALTER TABLE facturas_actividad ADD COLUMN IF NOT EXISTS numero_serie VARCHAR(255) DEFAULT NULL AFTER descripcion;

-- ------------------------------------------------------------
--  Tabla de tiendas (reemplaza el array estatico de
--  config/tiendas.php para poder administrarlas desde la interfaz)
--  La zona (NOL/CSO) NO se guarda aqui: se deriva de `region`
--  via el mapeo $ZONAS en config/tiendas.php, para evitar datos
--  duplicados que se puedan desincronizar.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tiendas (
    id        VARCHAR(10)  PRIMARY KEY,          -- clave: n1-01, li-03, etc.
    nombre    VARCHAR(120) NOT NULL,
    region    VARCHAR(30)  NOT NULL,              -- Norte1, Norte2, Litoral, Occidente, CSO1, CSO2, Sur
    gps_lat   DECIMAL(10,7) DEFAULT NULL,          -- ubicacion real de la sucursal (de UBICACIONES.xlsx),
    gps_lng   DECIMAL(10,7) DEFAULT NULL,          -- usada para centrar el mapa en actividad_form.php
    activo    TINYINT(1)   NOT NULL DEFAULT 1,
    creado_en DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_region (region)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Si la tabla ya existia sin estas columnas (instalaciones previas), agregarlas.
ALTER TABLE tiendas ADD COLUMN IF NOT EXISTS gps_lat DECIMAL(10,7) DEFAULT NULL AFTER region;
ALTER TABLE tiendas ADD COLUMN IF NOT EXISTS gps_lng DECIMAL(10,7) DEFAULT NULL AFTER gps_lat;

-- Seed: 52 tiendas migradas del array $TIENDAS que antes vivia en config/tiendas.php.
-- GPS tomado de UBICACIONES.xlsx (hoja SUCURSALES) y emparejado por nombre.
-- ON DUPLICATE KEY: si la tienda ya existe, solo actualiza el GPS (no pisa nombre/region/activo
-- que pudieron editarse desde tiendas.php).
INSERT INTO tiendas (id, nombre, region, gps_lat, gps_lng) VALUES
    ('n1-01', 'Sucursal Movesa El Negrito', 'Norte1', 15.3121878, -87.6961270),
    ('n1-02', 'Sucursal Movesa Morazan Yoro', 'Norte1', 15.3227200, -87.5952700),
    ('n1-03', 'Sucursal Movesa Peña Blanca', 'Norte1', 14.9674000, -88.0259800),
    ('n1-04', 'Sucursal Movesa Progreso', 'Norte1', 15.3993054, -87.8066268),
    ('n1-05', 'Sucursal Movesa Progreso #2', 'Norte1', 15.4034119, -87.8059082),
    ('n1-06', 'Sucursal Movesa Santa Cruz Yojoa', 'Norte1', 14.9834553, -87.8916714),
    ('n1-07', 'Sucursal Movesa YORO, YORO', 'Norte1', 15.1413433, -87.1278723),

    ('n2-01', 'Sucursal Movesa Choloma', 'Norte2', 15.6114047, -87.9534135),
    ('n2-02', 'Sucursal Movesa Cuyamel', 'Norte2', 15.6598373, -88.1922257),
    ('n2-03', 'Sucursal Movesa KTM', 'Norte2', 15.5039727, -88.0388504),
    ('n2-04', 'Sucursal Movesa Omoa', 'Norte2', 15.7717201, -88.0367837),
    ('n2-05', 'Sucursal Movesa SPS Acacias', 'Norte2', 15.5137826, -88.0236425),
    ('n2-06', 'Sucursal Movesa SPS Principal', 'Norte2', 15.4920595, -88.0259439),
    ('n2-07', 'Sucursal Movesa Villanueva', 'Norte2', 15.3165470, -87.9928163),
    ('n2-08', 'Sucursal Movesa MegaMall, SPS', 'Norte2', 15.5032971, -88.0056838),
    ('n2-09', 'Sucursal Movesa Towncenter, SPS', 'Norte2', 15.5006417, -87.9984303),

    ('li-01', 'Sucursal MOVESA La ceiba', 'Litoral', 15.7696547, -86.7956984),
    ('li-02', 'Sucursal Movesa Olanchito', 'Litoral', 15.4831325, -86.5725477),
    ('li-03', 'Sucursal Movesa Roatan', 'Litoral', 16.3522950, -86.4640761),
    ('li-04', 'Sucursal Movesa Saba', 'Litoral', 15.5166076, -86.2300040),
    ('li-05', 'Sucursal Movesa San Juan', 'Litoral', 15.5993389, -87.2052114),
    ('li-06', 'Sucursal Movesa TOCOA', 'Litoral', 15.6537908, -86.0066766),
    ('li-07', 'Sucursal TELA Altantida', 'Litoral', 15.7829850, -87.4506895),

    ('oc-01', 'Sucursal Movesa Cucuyagua', 'Occidente', 14.6544085, -88.8752899),
    ('oc-02', 'Sucursal Movesa Gracias', 'Occidente', 14.5845366, -88.5859604),
    ('oc-03', 'Sucursal MOVESA La Entrada', 'Occidente', 15.0653348, -88.7476806),
    ('oc-04', 'Sucursal Movesa San Marcos Ocotepeque', 'Occidente', 14.4089365, -88.9539261),
    ('oc-05', 'Sucursal Movesa Santa Barbara', 'Occidente', 14.9168900, -88.2353700),
    ('oc-06', 'Sucursal Movesa Santa Rosa de Copan', 'Occidente', 14.7793666, -88.7797153),

    ('c1-01', 'Sucursal Movesa Catacamas', 'CSO1', 14.8503246, -85.8954818),
    ('c1-02', 'Sucursal Movesa Comayagua', 'CSO1', 14.4580085, -87.6445665),
    ('c1-03', 'Sucursal Movesa Juticalpa', 'CSO1', 14.6564526, -86.2150595),
    ('c1-04', 'Sucursal Movesa La Esperanza', 'CSO1', 14.3119843, -88.1631444),
    ('c1-05', 'Sucursal Movesa Siguatepeque', 'CSO1', 14.5968633, -87.8444701),
    ('c1-06', 'Sucursal Movesa Talanga', 'CSO1', 14.4071253, -87.0774856),
    ('c1-07', 'Sucursal Movesa Comayagua #2', 'CSO1', 14.4453100, -87.6368002),

    ('c2-01', 'Sucursal DANLI HERO', 'CSO2', 14.0309515, -86.5685959),
    ('c2-02', 'Sucursal Movesa Danli', 'CSO2', 14.0299505, -86.5702024),
    ('c2-03', 'Sucursal Movesa El Paraiso, El Paraiso', 'CSO2', 13.8657500, -86.5516300),
    ('c2-04', 'Sucursal Movesa Kennedy', 'CSO2', 14.0658452, -87.1785761),
    ('c2-05', 'Sucursal Movesa Metromall', 'CSO2', 14.0758800, -87.2110100),
    ('c2-06', 'Sucursal Movesa Suyapa', 'CSO2', 14.0848200, -87.1798600),
    ('c2-07', 'Sucursal MOVESA TGU MIRAMONTES', 'CSO2', 14.0876773, -87.1999389),
    ('c2-08', 'Sucursal MOVESA TGU Santa FE', 'CSO2', 14.0998534, -87.2296332),
    ('c2-09', 'Sucursal Movesa Trojes, El Paraiso', 'CSO2', 14.0789751, -85.9948471),

    ('su-01', 'Sucursal MOVESA Choluteca', 'Sur', 13.3044008, -87.1922454),
    ('su-02', 'Sucursal Movesa El Triunfo Choluteca', 'Sur', 13.1215471, -86.9950496),
    ('su-03', 'Sucursal Movesa La Paz, La Paz', 'Sur', 14.3200200, -87.6792037),
    ('su-04', 'Sucursal Movesa Monjaras Choluteca', 'Sur', 13.2011033, -87.3754583),
    ('su-05', 'Sucursal Movesa San Lorenzo', 'Sur', 13.4234508, -87.4471815),
    ('su-06', 'Sucursal Movesa San Marcos de Colon Choluteca', 'Sur', 13.4330150, -86.8070868),
    ('su-07', 'Sucursal Movesa Marcala', 'Sur', 14.1540108, -88.0364038)
ON DUPLICATE KEY UPDATE gps_lat = VALUES(gps_lat), gps_lng = VALUES(gps_lng);
