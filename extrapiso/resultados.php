<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/tiendas.php';
require_once __DIR__ . '/includes/functions.php';

if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) { header('Location: index.php'); exit; }
$id = (int)$_GET['id'];

// Guardar resultados
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $pdo->prepare('UPDATE actividades SET obt_cotizaciones=?, obt_ingresos=?, obt_venta=?, observaciones=?, estado=? WHERE id=?')
        ->execute([
            (int)($_POST['obt_cotizaciones'] ?? 0),
            (int)($_POST['obt_ingresos'] ?? 0),
            (float)($_POST['obt_venta'] ?? 0),
            trim($_POST['observaciones'] ?? ''),
            $_POST['estado'] ?? 'Finalizada',
            $id
        ]);
    header('Location: index.php?msg=res'); exit;
}

$st = $pdo->prepare('SELECT * FROM actividades WHERE id=?');
$st->execute([$id]);
$r = $st->fetch();
if (!$r) { die('Actividad no encontrada.'); }

$stF = $pdo->prepare('SELECT * FROM facturas_actividad WHERE actividad_id=? ORDER BY cargado_en DESC, documento');
$stF->execute([$id]);
$facturas = $stF->fetchAll();

$totContado = 0; $totCredito = 0; $totGeneral = 0;
foreach ($facturas as $f) {
    if ($f['valor_usd'] === null) continue;
    $totGeneral += (float)$f['valor_usd'];
    if ($f['tipo_venta'] === 'CONTADO') $totContado += (float)$f['valor_usd'];
    if ($f['tipo_venta'] === 'CREDITO') $totCredito += (float)$f['valor_usd'];
}

$mensajesFact = [
    'fact'           => ['ok', 'Facturas procesadas.'],
    'factsinarchivo' => ['err', 'No se recibio ningun archivo.'],
    'facttipo'       => ['err', 'El archivo debe ser .xlsx.'],
    'factparse'      => ['err', 'No se pudo leer el archivo. Verifica que tenga una columna "Documento".'],
    'factvacio'      => ['err', 'El archivo no tiene numeros de documento.'],
];

$page='dash';
require_once __DIR__ . '/includes/header.php';
?>
<h1>Registrar resultados</h1>
<div class="card">
  <p><b><?= h($r['tienda_nombre']) ?></b> · <?= h($r['region']) ?> (<?= h($r['zona']) ?>) · Semana <?= (int)$r['semana'] ?><br>
  <?= h($r['tipo_actividad']) ?> — <?= h($r['lugar_nombre']) ?><br>
  <small><?= h($r['fecha_inicio']) ?><?= horaFmt($r['hora_inicio']) ? ' '.h(horaFmt($r['hora_inicio'])) : '' ?> al <?= h($r['fecha_fin']) ?><?= horaFmt($r['hora_fin']) ? ' '.h(horaFmt($r['hora_fin'])) : '' ?></small></p>
</div>

<?php if (isset($_GET['msg']) && isset($mensajesFact[$_GET['msg']])): [$clase, $texto] = $mensajesFact[$_GET['msg']]; ?>
  <div class="msg <?= $clase==='ok'?'ok':'bad' ?>"><?= h($texto) ?></div>
<?php endif; ?>

<div class="card" style="overflow-x:auto">
  <h2>Facturas de la actividad</h2>
  <form action="facturas_subir.php" method="post" enctype="multipart/form-data" class="search-row">
    <input type="hidden" name="actividad_id" value="<?= (int)$r['id'] ?>">
    <input type="file" name="excel" accept=".xlsx" required>
    <button class="btn sec" type="submit">Subir Excel</button>
  </form>
  <div class="hint">El archivo debe tener una columna "Documento" con los números de factura. Se valida cada uno contra el sistema para traer el tipo de venta y el valor en dólares.</div>

  <?php if ($facturas): ?>
    <table style="margin-top:14px">
      <tr><th>Documento</th><th>Encontrado</th><th>Tipo venta</th><th>Fecha</th><th>Moneda</th><th>Valor USD</th><th>Descripción</th><th>N° Serie</th></tr>
      <?php foreach ($facturas as $f): ?>
        <tr>
          <td><?= h($f['documento']) ?></td>
          <td><?php if ($f['encontrado']): ?><span class="tag" style="background:#e7f7ee;color:var(--ok)">Sí</span><?php else: ?><span class="tag" style="background:#fbeae7;color:var(--bad)">No</span><?php endif; ?></td>
          <td><?= h($f['tipo_venta'] ?? '—') ?></td>
          <td><?= h($f['fecha_factura'] ?? '—') ?></td>
          <td><?= h($f['moneda'] ?? '—') ?></td>
          <td><?= $f['valor_usd'] !== null ? money($f['valor_usd']) : '—' ?></td>
          <td><?= h($f['descripcion'] ?? '—') ?></td>
          <td><?= h($f['numero_serie'] ?? '—') ?></td>
        </tr>
      <?php endforeach; ?>
      <tr class="tot" style="font-weight:700">
        <td colspan="5">Total contado: <?= money($totContado) ?> · Total crédito: <?= money($totCredito) ?></td>
        <td colspan="3"><?= money($totGeneral) ?></td>
      </tr>
    </table>
  <?php endif; ?>
</div>

<form method="post" class="card">
  <h2>Obtenido vs Meta</h2>
  <div class="grid cols-3">
    <div>
      <label>Cotizaciones — meta <?= (int)$r['meta_cotizaciones'] ?></label>
      <input type="number" min="0" name="obt_cotizaciones" value="<?= (int)$r['obt_cotizaciones'] ?>">
    </div>
    <div>
      <label>Ingresos crédito — meta <?= (int)$r['meta_ingresos'] ?></label>
      <input type="number" min="0" name="obt_ingresos" value="<?= (int)$r['obt_ingresos'] ?>">
    </div>
    <div>
      <label>Venta (unidades) — meta <?= (int)$r['meta_venta'] ?></label>
      <input type="number" min="0" step="1" name="obt_venta" value="<?= (int)$r['obt_venta'] ?>">
    </div>
  </div>
  <div class="grid cols-2" style="margin-top:12px">
    <div>
      <label>Estado</label>
      <select name="estado">
        <?php foreach (['Programada','En ejecucion','Finalizada'] as $e): ?>
          <option value="<?= $e ?>" <?= $r['estado']===$e?'selected':'' ?>><?= $e ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label>Observaciones</label>
      <textarea name="observaciones"><?= h($r['observaciones']) ?></textarea>
    </div>
  </div>
  <div style="margin-top:16px">
    <button class="btn" type="submit">Guardar resultados</button>
    <a class="btn sec" href="index.php">Volver</a>
  </div>
</form>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
