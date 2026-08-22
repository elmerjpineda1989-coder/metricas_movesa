<?php
/* ============================================================
 *  Lector minimo de .xlsx (sin PhpSpreadsheet): abre la primera
 *  hoja con ZipArchive, resuelve sharedStrings y devuelve los
 *  valores de una columna identificada por su encabezado.
 * ============================================================ */

class XlsxLiteException extends Exception {}

function xlsx_leerColumna(string $rutaArchivo, string $nombreColumna): array {
    $zip = new ZipArchive();
    if ($zip->open($rutaArchivo) !== true) {
        throw new XlsxLiteException('No se pudo abrir el archivo. ¿Es un .xlsx valido?');
    }

    $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
    $sheetXml  = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();

    if ($sheetXml === false) {
        throw new XlsxLiteException('El archivo no tiene una hoja legible.');
    }

    $strings = [];
    if ($sharedXml !== false) {
        $ss = xlsx_cargarXmlSinNamespace($sharedXml);
        foreach ($ss->xpath('//si') as $si) {
            $t = $si->xpath('t');
            if ($t) {
                $strings[] = (string)$t[0];
            } else {
                $runs = $si->xpath('r/t');
                $strings[] = implode('', array_map('strval', $runs ?: []));
            }
        }
    }

    $sheet = xlsx_cargarXmlSinNamespace($sheetXml);
    $filas = [];
    foreach ($sheet->xpath('//row') as $row) {
        $celdas = [];
        foreach ($row->c as $c) {
            $col = preg_replace('/[0-9]/', '', (string)$c['r']);
            $t = (string)$c['t'];
            $v = (string)$c->v;
            $celdas[$col] = ($t === 's' && $v !== '') ? ($strings[(int)$v] ?? '') : $v;
        }
        $filas[] = $celdas;
    }

    if (!$filas) { throw new XlsxLiteException('El archivo esta vacio.'); }

    // Fila 1 = encabezados. Busca la columna por nombre (sin distinguir mayusculas/acentos/espacios).
    $buscado = xlsx_normalizar($nombreColumna);
    $colEncontrada = null;
    foreach ($filas[0] as $col => $valor) {
        if (xlsx_normalizar($valor) === $buscado) { $colEncontrada = $col; break; }
    }
    if ($colEncontrada === null) {
        throw new XlsxLiteException('No se encontro una columna llamada "' . $nombreColumna . '" en la primera fila del archivo.');
    }

    $valores = [];
    for ($i = 1; $i < count($filas); $i++) {
        $v = trim((string)($filas[$i][$colEncontrada] ?? ''));
        if ($v !== '') { $valores[] = $v; }
    }
    return $valores;
}

function xlsx_cargarXmlSinNamespace(string $xml): SimpleXMLElement {
    $xml = preg_replace('/xmlns(:\w+)?="[^"]*"/', '', $xml);
    $xml = preg_replace('/(<\/?)\w+:/', '$1', $xml);
    $xml = preg_replace('/\s\w+:\w+="[^"]*"/', '', $xml);
    $el = simplexml_load_string($xml);
    if ($el === false) { throw new XlsxLiteException('El archivo tiene un formato XML invalido.'); }
    return $el;
}

function xlsx_normalizar(string $s): string {
    $s = trim(mb_strtolower($s, 'UTF-8'));
    $s = str_replace(['á','é','í','ó','ú','ñ'], ['a','e','i','o','u','n'], $s);
    return $s;
}
