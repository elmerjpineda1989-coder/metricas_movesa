<?php
/* ============================================================
 *  Funciones utilitarias
 * ============================================================ */

/**
 *  Numero de semana segun la fecha.
 *  Se usa la semana ISO-8601: cada semana va de LUNES a DOMINGO,
 *  por lo que los dias habiles Lunes-Sabado caen en la misma semana.
 *  Devuelve ['semana' => int, 'anio' => int].
 */
function semanaDeFecha(string $fecha): array {
    $ts = strtotime($fecha);
    return [
        'semana' => (int) date('W', $ts),   // 01..53 (ISO, lunes)
        'anio'   => (int) date('o', $ts),   // anio ISO asociado a la semana
    ];
}

/** Rango de fechas (Lun-Sab) de una semana ISO dada. */
function rangoSemana(int $anio, int $semana): array {
    $dto = new DateTime();
    $dto->setISODate($anio, $semana);          // lunes de esa semana
    $lunes = $dto->format('Y-m-d');
    $dto->modify('+5 days');                    // sabado
    $sabado = $dto->format('Y-m-d');
    return ['inicio' => $lunes, 'fin' => $sabado];
}

/** Escape corto para HTML. */
function h($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

/** Formatea dinero. */
function money($v): string {
    return '$' . number_format((float)$v, 2);
}

/** % de cumplimiento evitando division por cero. */
function pct($obtenido, $meta): string {
    $meta = (float)$meta;
    if ($meta <= 0) return '—';
    return number_format(($obtenido / $meta) * 100, 1) . '%';
}

/** Formatea una hora TIME de BD ('HH:MM:SS' o null) a 'HH:MM'. */
function horaFmt($v): string {
    return $v ? substr((string)$v, 0, 5) : '';
}

/** Clase de color segun cumplimiento. */
function pctClase($obtenido, $meta): string {
    $meta = (float)$meta;
    if ($meta <= 0) return '';
    $p = ($obtenido / $meta) * 100;
    if ($p >= 100) return 'ok';
    if ($p >= 70)  return 'warn';
    return 'bad';
}
