<?php
/* ============================================================
 *  Conexion de SOLO LECTURA a SQL Server (MOVESA), usada para
 *  validar facturas (OINV) y tipo de cambio (ORTT) contra el
 *  documento que sube el jefe de tienda en resultados.php.
 *  Nunca se escribe en MOVESA desde extrapiso.
 * ============================================================ */

function conectarMovesa(): ?PDO {
    $cfgFile = file_exists(__DIR__ . '/../config/sqlserver.local.php')
        ? __DIR__ . '/../config/sqlserver.local.php'
        : __DIR__ . '/../config/sqlserver.example.php';
    $cfg = require $cfgFile;

    try {
        $dsn = "sqlsrv:Server={$cfg['host']};Database={$cfg['db_name']};TrustServerCertificate=1";
        $pdo = new PDO($dsn, $cfg['username'], $cfg['password']);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
        return $pdo;
    } catch (PDOException $e) {
        return null;
    }
}

/**
 * Busca una factura por numero de documento (DocNum) en OINV.
 * DocNum NO es unico en SAP B1 (se puede repetir entre series/anios distintos;
 * DocEntry si lo es), asi que toma la mas reciente por DocEntry.
 */
function buscarFacturaOinv(PDO $movesa, string $docNum): ?array {
    $st = $movesa->prepare('SELECT TOP 1 DocEntry, DocNum, CardCode, DocDate, DocCur, DocTotal, DocTotalFC FROM OINV WHERE DocNum = ? ORDER BY DocEntry DESC');
    $st->execute([$docNum]);
    $r = $st->fetch(PDO::FETCH_ASSOC);
    return $r ?: null;
}

/**
 * Lineas del documento (INV1, join por DocEntry): descripcion del articulo y
 * numero de serie vendido (motos). Devuelve ['descripcion'=>str, 'numero_serie'=>str]
 * con las lineas concatenadas (una factura puede tener varios articulos).
 */
function lineasFacturaInv1(PDO $movesa, int $docEntry): array {
    $st = $movesa->prepare('SELECT Dscription, U_MSERIE FROM INV1 WHERE DocEntry = ?');
    $st->execute([$docEntry]);
    $descripciones = [];
    $series = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $linea) {
        $desc = trim((string)$linea['Dscription']);
        if ($desc !== '') { $descripciones[] = $desc; }
        $serie = trim((string)$linea['U_MSERIE']);
        if ($serie !== '') { $series[] = $serie; }
    }
    return [
        'descripcion'  => $descripciones ? implode('; ', $descripciones) : null,
        'numero_serie' => $series ? implode(', ', $series) : null,
    ];
}

/** Tasa de cambio USD vigente a una fecha (la mas reciente <= esa fecha), o null si no hay. */
function tasaUsdEnFecha(PDO $movesa, string $fecha, array &$cache = []): ?float {
    if (array_key_exists($fecha, $cache)) return $cache[$fecha];
    $st = $movesa->prepare("SELECT TOP 1 Rate FROM ORTT WHERE Currency='USD' AND RateDate <= ? ORDER BY RateDate DESC");
    $st->execute([$fecha]);
    $rate = $st->fetchColumn();
    $cache[$fecha] = $rate !== false ? (float)$rate : null;
    return $cache[$fecha];
}

/** Valor en USD de una factura de OINV, convirtiendo desde LPS si hace falta. */
function valorUsdDeFactura(PDO $movesa, array $factura, array &$tasaCache = []): ?float {
    if (strtoupper($factura['DocCur']) === 'USD') {
        return (float)$factura['DocTotalFC'];
    }
    $fecha = substr((string)$factura['DocDate'], 0, 10);
    $tasa = tasaUsdEnFecha($movesa, $fecha, $tasaCache);
    if (!$tasa || $tasa <= 0) return null;
    return round(((float)$factura['DocTotal']) / $tasa, 2);
}

/** CONTADO si CardCode empieza con CL, CREDITO si empieza con SK, si no OTRO. */
function tipoVentaDeCardCode(string $cardCode): string {
    $cc = strtoupper($cardCode);
    if (strpos($cc, 'CL') === 0) return 'CONTADO';
    if (strpos($cc, 'SK') === 0) return 'CREDITO';
    return 'OTRO';
}
