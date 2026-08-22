<?php
/* ============================================================
 *  Escritor minimo de .xlsx REAL (Office Open XML), usando
 *  ZipArchive. A diferencia de SpreadsheetML-como-.xls o HTML-
 *  como-.xls, esto es genuinamente el mismo formato binario/ZIP
 *  que produce Excel al guardar, asi que nunca dispara la
 *  advertencia de "el formato y la extension no coinciden".
 *  Sin dependencias externas (no requiere PhpSpreadsheet).
 *
 *  Mismo API que el xls_writer.php anterior (xlsAbrir/xlsCerrar/
 *  xlsFilaInicio/xlsFilaFin/xlsCeldaTxt/xlsCeldaNum/xlsCeldaVacia)
 *  para no tener que tocar la logica de los reportes.
 * ============================================================ */

// Catalogo de estilos: nombre => indice en cellXfs de xl/styles.xml (ver xlsxEstilosXml()).
const XLSX_ESTILOS = [
    'Title'     => 1, 'Sub'       => 2, 'Header'    => 3,
    'Txt'       => 4, 'Num'       => 5, 'Money'     => 6,
    'Ok'        => 7, 'Warn'      => 8, 'Bad'       => 9,
    'Zona'      => 10, 'Region'   => 11,
    'Tot'       => 12, 'TotNum'   => 13, 'TotMoney'  => 14,
    'Gtot'      => 15, 'GtotNum'  => 16, 'GtotMoney' => 17,
];

function &xlsxEstado(): array {
    static $estado = null;
    if ($estado === null) {
        $estado = ['fila' => 0, 'col' => 0, 'filasXml' => '', 'merges' => [], 'archivo' => '', 'hoja' => 'Reporte', 'autoFiltro' => null, 'tabla' => null];
    }
    return $estado;
}

/**
 * Activa los botones de filtro/orden (AutoFilter nativo de Excel) en el rango dado,
 * ej. "A4:O12" (fila de encabezados + filas de datos, SIN las filas de titulo).
 * No la uses junto con xlsTabla() para el mismo rango (la tabla ya trae su propio
 * autofiltro incluido).
 */
function xlsAutoFiltro(string $rangoA1): void {
    $e = &xlsxEstado();
    $e['autoFiltro'] = $rangoA1;
}

/**
 * Convierte el rango dado en una Tabla de Excel real (con autofiltro incluido).
 * Una vez abierto el archivo, el usuario puede seleccionar la tabla → pestaña
 * "Diseño de tabla" → "Insertar Segmentación de datos" → elegir columnas
 * (Zona, Región, Semana, Tipo, etc.) para obtener los botones de segmentación.
 * $columnas = nombres de columna en orden, deben coincidir con el encabezado real.
 */
function xlsTabla(string $rangoA1, string $nombre, array $columnas): void {
    $e = &xlsxEstado();
    $e['tabla'] = ['rango' => $rangoA1, 'nombre' => $nombre, 'columnas' => $columnas];
}

/** Numero de la ultima fila escrita (para que el reporte arme el rango del autofiltro). */
function xlsFilaActual(): int {
    return xlsxEstado()['fila'];
}

function xlsxColLetra(int $n): string {
    $s = '';
    while ($n > 0) {
        $r = ($n - 1) % 26;
        $s = chr(65 + $r) . $s;
        $n = intdiv($n - 1, 26);
    }
    return $s;
}

function xlsxEsc($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

function xlsAbrir(string $nombreArchivo, string $nombreHoja = 'Reporte'): void {
    $e = &xlsxEstado();
    $e['archivo'] = $nombreArchivo;
    $e['hoja']    = $nombreHoja;
    $e['fila']    = 0;
    $e['col']     = 0;
    $e['filasXml']= '';
    $e['merges']  = [];
    $e['autoFiltro'] = null;
    $e['tabla']   = null;
}

function xlsFilaInicio(?string $style = null): void {
    $e = &xlsxEstado();
    $e['fila']++;
    $e['col'] = 0;
    $sAttr = ($style && isset(XLSX_ESTILOS[$style])) ? ' s="' . XLSX_ESTILOS[$style] . '" customFormat="1"' : '';
    $e['filasXml'] .= '<row r="' . $e['fila'] . '"' . $sAttr . '>';
}

function xlsFilaFin(): void {
    $e = &xlsxEstado();
    $e['filasXml'] .= '</row>';
}

function xlsxAvanzarCol(?int $mergeAcross): string {
    $e = &xlsxEstado();
    $e['col']++;
    $refInicio = xlsxColLetra($e['col']) . $e['fila'];
    if ($mergeAcross) {
        $colFin = $e['col'] + $mergeAcross;
        $e['merges'][] = $refInicio . ':' . xlsxColLetra($colFin) . $e['fila'];
        $e['col'] = $colFin;
    }
    return $refInicio;
}

function xlsCeldaTxt(string $v, ?string $style = null, ?int $mergeAcross = null): void {
    $e = &xlsxEstado();
    $ref = xlsxAvanzarCol($mergeAcross);
    $sAttr = ($style && isset(XLSX_ESTILOS[$style])) ? ' s="' . XLSX_ESTILOS[$style] . '"' : '';
    $e['filasXml'] .= '<c r="' . $ref . '"' . $sAttr . ' t="inlineStr"><is><t xml:space="preserve">' . xlsxEsc($v) . '</t></is></c>';
}

function xlsCeldaNum($v, ?string $style = null): void {
    $e = &xlsxEstado();
    $ref = xlsxAvanzarCol(null);
    $sAttr = ($style && isset(XLSX_ESTILOS[$style])) ? ' s="' . XLSX_ESTILOS[$style] . '"' : '';
    $n = is_numeric($v) ? $v : 0;
    $e['filasXml'] .= '<c r="' . $ref . '"' . $sAttr . '><v>' . $n . '</v></c>';
}

function xlsCeldaVacia(?string $style = null, ?int $mergeAcross = null): void {
    $e = &xlsxEstado();
    $ref = xlsxAvanzarCol($mergeAcross);
    $sAttr = ($style && isset(XLSX_ESTILOS[$style])) ? ' s="' . XLSX_ESTILOS[$style] . '"' : '';
    $e['filasXml'] .= '<c r="' . $ref . '"' . $sAttr . '/>';
}

function xlsxStylesXml(): string {
    $borde = '<border><left style="thin"><color rgb="FFB7C0D0"/></left><right style="thin"><color rgb="FFB7C0D0"/></right>'
           . '<top style="thin"><color rgb="FFB7C0D0"/></top><bottom style="thin"><color rgb="FFB7C0D0"/></bottom><diagonal/></border>';

    // fonts: 0 normal, 1 title, 2 sub, 3 header/gtot (blanco bold 11), 4 zona (blanco bold 12), 5 region/tot (negro bold)
    $fonts = '<fonts count="6">'
        . '<font><sz val="11"/><name val="Calibri"/></font>'
        . '<font><sz val="16"/><b/><color rgb="FF0B3D91"/><name val="Calibri"/></font>'
        . '<font><sz val="11"/><color rgb="FF555555"/><name val="Calibri"/></font>'
        . '<font><sz val="11"/><b/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
        . '<font><sz val="12"/><b/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
        . '<font><sz val="11"/><b/><color rgb="FF000000"/><name val="Calibri"/></font>'
        . '</fonts>';

    // fills: 0 none, 1 gray125 (reservados), 2 azul, 3 verde, 4 ambar, 5 rojo, 6 azul claro, 7 gris claro
    $fills = '<fills count="8">'
        . '<fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF0B3D91"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFE7F7EE"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFFDF5E2"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFFBEAE7"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFD7E2F7"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFEEF2FA"/></patternFill></fill>'
        . '</fills>';

    // borders: 0 ninguno (reservado), 1 delgado gris
    $borders = '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>' . $borde . '</borders>';

    $numFmts = '<numFmts count="1"><numFmt numFmtId="164" formatCode="&quot;$&quot;#,##0.00"/></numFmts>';

    $alignR = '<alignment horizontal="right"/>';
    $alignHdr = '<alignment horizontal="center" vertical="center" wrapText="1"/>';

    // cellXfs: indice 0 = default obligatorio, 1..17 = catalogo de XLSX_ESTILOS
    $xfs = [];
    $xfs[] = '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'; // 0 Default
    $xfs[] = '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'; // 1 Title
    $xfs[] = '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'; // 2 Sub
    $xfs[] = '<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">' . $alignHdr . '</xf>'; // 3 Header
    $xfs[] = '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>'; // 4 Txt
    $xfs[] = '<xf numFmtId="1" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1">' . $alignR . '</xf>'; // 5 Num
    $xfs[] = '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1">' . $alignR . '</xf>'; // 6 Money
    $xfs[] = '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1">' . $alignR . '</xf>'; // 7 Ok
    $xfs[] = '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1">' . $alignR . '</xf>'; // 8 Warn
    $xfs[] = '<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1">' . $alignR . '</xf>'; // 9 Bad
    $xfs[] = '<xf numFmtId="0" fontId="4" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'; // 10 Zona
    $xfs[] = '<xf numFmtId="0" fontId="5" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'; // 11 Region
    $xfs[] = '<xf numFmtId="0" fontId="5" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'; // 12 Tot
    $xfs[] = '<xf numFmtId="1" fontId="5" fillId="7" borderId="1" xfId="0" applyFont="1" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1">' . $alignR . '</xf>'; // 13 TotNum
    $xfs[] = '<xf numFmtId="164" fontId="5" fillId="7" borderId="1" xfId="0" applyFont="1" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1">' . $alignR . '</xf>'; // 14 TotMoney
    $xfs[] = '<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'; // 15 Gtot
    $xfs[] = '<xf numFmtId="1" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1">' . $alignR . '</xf>'; // 16 GtotNum
    $xfs[] = '<xf numFmtId="164" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1">' . $alignR . '</xf>'; // 17 GtotMoney

    $cellXfs = '<cellXfs count="' . count($xfs) . '">' . implode('', $xfs) . '</cellXfs>';

    return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . $numFmts . $fonts . $fills . $borders
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . $cellXfs
        . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
        . '</styleSheet>';
}

/** Arma el .xlsx en un archivo temporal y lo envia como descarga. */
function xlsCerrar(): void {
    $e = &xlsxEstado();
    $tabla = $e['tabla'];

    $wsNs = 'xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
          . ($tabla ? ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"' : '');

    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet ' . $wsNs . '>'
        . '<sheetData>' . $e['filasXml'] . '</sheetData>';
    if ($e['autoFiltro'] && !$tabla) {
        // El schema exige autoFilter ANTES de mergeCells. Si hay tabla, su propio
        // autofiltro interno cubre esto (no se duplica a nivel de hoja).
        $sheetXml .= '<autoFilter ref="' . xlsxEsc($e['autoFiltro']) . '"/>';
    }
    if ($e['merges']) {
        $sheetXml .= '<mergeCells count="' . count($e['merges']) . '">';
        foreach ($e['merges'] as $m) { $sheetXml .= '<mergeCell ref="' . $m . '"/>'; }
        $sheetXml .= '</mergeCells>';
    }
    if ($tabla) {
        // tableParts va casi al final del worksheet (despues de mergeCells).
        $sheetXml .= '<tableParts count="1"><tablePart r:id="rIdTabla1"/></tableParts>';
    }
    $sheetXml .= '</worksheet>';

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . ($tabla ? '<Override PartName="/xl/tables/table1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.table+xml"/>' : '')
        . '</Types>';

    $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';

    $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
        . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="' . xlsxEsc(substr($e['hoja'], 0, 31)) . '" sheetId="1" r:id="rId1"/></sheets>'
        . '</workbook>';

    $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';

    $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
    $zip = new ZipArchive();
    $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rootRels);
    $zip->addFromString('xl/workbook.xml', $workbook);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
    $zip->addFromString('xl/styles.xml', xlsxStylesXml());
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);

    if ($tabla) {
        $nombreTabla = preg_replace('/[^A-Za-z0-9_]/', '_', $tabla['nombre']);
        if (!preg_match('/^[A-Za-z_]/', $nombreTabla)) { $nombreTabla = 'T_' . $nombreTabla; }

        $colsXml = '';
        foreach ($tabla['columnas'] as $i => $nombreCol) {
            $colsXml .= '<tableColumn id="' . ($i + 1) . '" name="' . xlsxEsc($nombreCol) . '"/>';
        }
        $tableXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<table xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" id="1"'
            . ' name="' . xlsxEsc($nombreTabla) . '" displayName="' . xlsxEsc($nombreTabla) . '"'
            . ' ref="' . xlsxEsc($tabla['rango']) . '" totalsRowShown="0">'
            . '<autoFilter ref="' . xlsxEsc($tabla['rango']) . '"/>'
            . '<tableColumns count="' . count($tabla['columnas']) . '">' . $colsXml . '</tableColumns>'
            . '<tableStyleInfo name="TableStyleMedium2" showFirstColumn="0" showLastColumn="0" showRowStripes="1" showColumnStripes="0"/>'
            . '</table>';

        $sheetRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rIdTabla1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/table" Target="../tables/table1.xml"/>'
            . '</Relationships>';

        $zip->addFromString('xl/tables/table1.xml', $tableXml);
        $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', $sheetRels);
    }

    $zip->close();

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $e['archivo'] . '"');
    header('Content-Length: ' . filesize($tmp));
    header('Pragma: no-cache'); header('Expires: 0'); header('Cache-Control: no-store');
    readfile($tmp);
    unlink($tmp);
}
