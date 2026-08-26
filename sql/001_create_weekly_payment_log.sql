-- ============================================================================
-- Weekly Payment Log — Histórico de bonos semanales (BSC v2)
-- Base: MOVESAWEB
-- Fecha: agosto 2026
-- Ejecutar UNA sola vez en SQL Server.
-- ============================================================================

USE MOVESAWEB;
GO

IF OBJECT_ID('dbo.WEEKLY_PAYMENT_LOG', 'U') IS NOT NULL
BEGIN
    PRINT 'La tabla WEEKLY_PAYMENT_LOG ya existe. Se conserva.';
END
ELSE
BEGIN
    CREATE TABLE dbo.WEEKLY_PAYMENT_LOG (
        id                   INT IDENTITY(1,1) PRIMARY KEY,
        anio                 INT           NOT NULL,
        semana               INT           NOT NULL,   -- ISO week (1..53)
        fecha_ini            DATE          NOT NULL,   -- lunes ISO
        fecha_fin            DATE          NOT NULL,   -- domingo ISO
        tipo                 VARCHAR(10)   NOT NULL,   -- 'JEFE' | 'ASESOR'
        suc_code             VARCHAR(30)   NOT NULL,   -- código de sucursal
        suc_nombre           VARCHAR(150)  NOT NULL,
        zona                 VARCHAR(50)   NULL,
        categoria            VARCHAR(4)    NULL,       -- A4/A3/B3/B2 (jefe) / NULL asesor
        cod_colaborador      VARCHAR(30)   NULL,       -- código de asesor; NULL si es jefe
        nombre_colaborador   VARCHAR(150)  NULL,

        -- Metas semanales
        meta_credito_usd     DECIMAL(18,2) NOT NULL DEFAULT 0,
        meta_contado_usd     DECIMAL(18,2) NOT NULL DEFAULT 0,
        meta_unidades        INT           NOT NULL DEFAULT 0,
        meta_hero            INT           NOT NULL DEFAULT 0,

        -- Reales semanales
        real_credito_usd     DECIMAL(18,2) NOT NULL DEFAULT 0,
        real_contado_usd     DECIMAL(18,2) NOT NULL DEFAULT 0,
        real_unidades        INT           NOT NULL DEFAULT 0,
        real_hero            INT           NOT NULL DEFAULT 0,

        -- Cumplimientos individuales (0..N)
        cump_credito         DECIMAL(9,4)  NOT NULL DEFAULT 0,
        cump_contado         DECIMAL(9,4)  NOT NULL DEFAULT 0,
        cump_unidades        DECIMAL(9,4)  NOT NULL DEFAULT 0,
        cump_hero            DECIMAL(9,4)  NOT NULL DEFAULT 0,

        -- BSC final (suma ponderada)
        bsc_pct              DECIMAL(9,4)  NOT NULL DEFAULT 0,
        bsc_efectivo         DECIMAL(9,4)  NOT NULL DEFAULT 0, -- con techo aplicado

        -- Variable
        variable_100         DECIMAL(18,2) NOT NULL DEFAULT 0,
        bono_bsc             DECIMAL(18,2) NOT NULL DEFAULT 0,

        -- CF moto
        unidades_cf_moto     INT           NOT NULL DEFAULT 0,
        bono_cf_moto         DECIMAL(18,2) NOT NULL DEFAULT 0,

        total_semanal        DECIMAL(18,2) NOT NULL DEFAULT 0,
        clasificacion        VARCHAR(30)   NULL,        -- Estrella / Punto Negro / Naranja / Rojo

        created_at           DATETIME      NOT NULL DEFAULT GETDATE(),
        updated_at           DATETIME      NOT NULL DEFAULT GETDATE(),

        CONSTRAINT UQ_WPL_semana_tipo_colab UNIQUE (anio, semana, tipo, suc_code, cod_colaborador)
    );

    CREATE INDEX IX_WPL_anio_semana ON dbo.WEEKLY_PAYMENT_LOG (anio, semana);
    CREATE INDEX IX_WPL_tipo         ON dbo.WEEKLY_PAYMENT_LOG (tipo);
    CREATE INDEX IX_WPL_suc          ON dbo.WEEKLY_PAYMENT_LOG (suc_code);

    PRINT 'Tabla WEEKLY_PAYMENT_LOG creada exitosamente.';
END
GO

-- ============================================================================
-- Tabla de categorías de tienda (A4/A3/B3/B2) para el variable del Jefe de Tienda
-- ============================================================================

IF OBJECT_ID('dbo.WEEKLY_TIENDA_CATEGORIA', 'U') IS NOT NULL
BEGIN
    PRINT 'La tabla WEEKLY_TIENDA_CATEGORIA ya existe. Se conserva.';
END
ELSE
BEGIN
    CREATE TABLE dbo.WEEKLY_TIENDA_CATEGORIA (
        suc_code        VARCHAR(30)  NOT NULL PRIMARY KEY,
        suc_nombre      VARCHAR(150) NOT NULL,
        categoria       VARCHAR(4)   NOT NULL,   -- A4/A3/B3/B2
        meta_und_sem    INT          NOT NULL DEFAULT 0,
        meta_cred_sem   INT          NOT NULL DEFAULT 0,
        meta_hero_sem   INT          NOT NULL DEFAULT 0,
        meta_cred_usd   DECIMAL(18,2) NOT NULL DEFAULT 0,
        meta_cont_usd   DECIMAL(18,2) NOT NULL DEFAULT 0,
        activo          BIT          NOT NULL DEFAULT 1,
        updated_at      DATETIME     NOT NULL DEFAULT GETDATE()
    );

    -- Categorías por sucursal (basado en esquema Junio 2026)
    INSERT INTO dbo.WEEKLY_TIENDA_CATEGORIA (suc_code, suc_nombre, categoria, meta_und_sem, meta_cred_sem, meta_hero_sem, meta_cred_usd, meta_cont_usd)
    VALUES
      -- A4
      ('SPSAC', 'Sucursal Movesa SPS Acacias',        'A4', 22, 12, 4, 72600, 59400),
      ('SPSPR', 'Sucursal Movesa SPS Principal',      'A4', 22, 12, 4, 72600, 59400),
      ('COMAY', 'Sucursal Movesa Comayagua',          'A4', 27, 15, 4, 85800, 70200),
      ('TGUMI', 'Sucursal MOVESA TGU MIRAMONTES',     'A4', 15, 8,  4, 85800, 70200),
      -- A3
      ('LACEI', 'Sucursal MOVESA La ceiba',           'A3', 12, 7,  3, 54450, 44550),
      ('ROATA', 'Sucursal Movesa Roatan',             'A3', 12, 7,  3, 68860, 56240),
      ('DANLI', 'Sucursal Movesa Danli',              'A3', 17, 9,  3, 58575, 47925),
      ('SUYAP', 'Sucursal Movesa Suyapa',             'A3', 10, 6,  3, 62700, 51300),
      ('TROJE', 'Sucursal Movesa Trojes',             'A3', 13, 7,  3, 54450, 44550),
      -- B3
      ('TOCOA', 'Sucursal Movesa TOCOA',              'B3', 10, 6,  3, 49500, 40500),
      ('JUTIC', 'Sucursal Movesa Juticalpa',          'B3', 14, 8,  3, 49500, 40500),
      ('CHOLU', 'Sucursal MOVESA Choluteca',          'B3', 14, 8,  3, 54450, 44550),
      -- B2 (resto)
      ('SABA',  'Sucursal Movesa Saba',               'B2', 9,  5,  2, 33000, 27000),
      ('OLANC', 'Sucursal Movesa Olanchito',          'B2', 9,  5,  2, 33000, 27000),
      ('TELA',  'Sucursal TELA Altantida',            'B2', 7,  4,  2, 33000, 27000),
      ('SNJUA', 'Sucursal Movesa San Juan',           'B2', 6,  3,  2, 33000, 27000),
      ('YORO',  'Sucursal Movesa YORO YORO',          'B2', 9,  5,  2, 33000, 27000),
      ('PENA',  'Sucursal Movesa Peña Blanca',        'B2', 9,  5,  2, 33000, 27000),
      ('MORAZ', 'Sucursal Movesa Morazan Yoro',       'B2', 9,  5,  2, 33000, 27000),
      ('PROG2', 'Sucursal Movesa Progreso #2',        'B2', 7,  4,  2, 33000, 27000),
      ('NEGRI', 'Sucursal Movesa El Negrito',         'B2', 7,  4,  2, 33000, 27000),
      ('PROGR', 'Sucursal Movesa Progreso',           'B2', 9,  5,  2, 33000, 27000),
      ('SCYOJ', 'Sucursal Movesa Santa Cruz Yojoa',   'B2', 6,  3,  2, 33000, 27000),
      ('VILLA', 'Sucursal Movesa Villanueva',         'B2', 7,  4,  2, 33000, 27000),
      ('OMOA',  'Sucursal Movesa Omoa',               'B2', 7,  4,  2, 33000, 27000),
      ('CUYAM', 'Sucursal Movesa Cuyamel',            'B2', 7,  4,  2, 33000, 27000),
      ('KTM',   'Sucursal Movesa KTM',                'B2', 4,  2,  0, 60640, 49614),
      ('CHOLO', 'Sucursal Movesa Choloma',            'B2', 7,  4,  2, 49500, 40500),
      ('TCSPS', 'Sucursal Movesa Towncenter SPS',     'B2', 6,  3,  0, 56000, 40000),
      ('MMSPS', 'Sucursal Movesa MegaMall SPS',       'B2', 9,  5,  2, 36300, 29700),
      ('SMOCO', 'Sucursal Movesa San Marcos Ocotepeque','B2', 9, 5, 2, 33000, 27000),
      ('CUCUY', 'Sucursal Movesa Cucuyagua',          'B2', 9,  5,  2, 33000, 27000),
      ('GRACI', 'Sucursal Movesa Gracias',            'B2', 9,  5,  2, 33000, 27000),
      ('SBRBR', 'Sucursal Movesa Santa Barbara',      'B2', 5,  3,  2, 49500, 40500),
      ('LAENT', 'Sucursal MOVESA La Entrada',         'B2', 9,  5,  2, 49500, 40500),
      ('SNROS', 'Sucursal Movesa Santa Rosa de Copan','B2', 9,  5,  2, 49500, 40500),
      ('CATAC', 'Sucursal Movesa Catacamas',          'B2', 9,  5,  2, 33000, 27000),
      ('LAESP', 'Sucursal Movesa La Esperanza',       'B2', 9,  5,  2, 33000, 27000),
      ('SIGUA', 'Sucursal Movesa Siguatepeque',       'B2', 9,  5,  2, 49500, 40500),
      ('TALAN', 'Sucursal Movesa Talanga',            'B2', 9,  5,  2, 33000, 27000),
      ('COMA2', 'Sucursal Movesa Comayagua #2',       'B2', 9,  5,  2, 37400, 30600),
      ('DANHE', 'Sucursal Danli HERO',                'B2', 8,  4,  0, 27500, 22500),
      ('ELPAR', 'Sucursal Movesa El Paraiso',         'B2', 7,  4,  2, 33000, 27000),
      ('KENNE', 'Sucursal Movesa Kennedy',            'B2', 5,  3,  2, 33000, 27000),
      ('METRO', 'Sucursal Movesa Metromall',          'B2', 7,  4,  2, 33000, 27000),
      ('TGUSF', 'Sucursal MOVESA TGU Santa FE',       'B2', 9,  5,  2, 29700, 24300),
      ('ELTRI', 'Sucursal Movesa El Triunfo Choluteca','B2', 7, 4,  2, 33000, 27000),
      ('LAPAZ', 'Sucursal Movesa La Paz',             'B2', 7,  4,  2, 33000, 27000),
      ('MONJA', 'Sucursal Movesa Monjaras Choluteca', 'B2', 9,  5,  2, 33000, 27000),
      ('SLOR',  'Sucursal Movesa San Lorenzo',        'B2', 7,  4,  2, 33000, 27000),
      ('SMCOL', 'Sucursal Movesa San Marcos de Colon','B2', 7,  4,  2, 33000, 27000),
      ('MARCA', 'Sucursal Movesa Marcala',            'B2', 7,  4,  2, 33000, 27000);

    PRINT 'Tabla WEEKLY_TIENDA_CATEGORIA creada e inicializada con categorías.';
END
GO
