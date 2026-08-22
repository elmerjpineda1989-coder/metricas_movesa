<?php
$page = 'tiendas';
require_once __DIR__ . '/includes/header.php';

$edit = null;
if (isset($_GET['id']) && $_GET['id'] !== '') {
    $st = $pdo->prepare('SELECT * FROM tiendas WHERE id = ?');
    $st->execute([$_GET['id']]);
    $edit = $st->fetch();
    if (!$edit) { header('Location: tiendas.php'); exit; }
}
$v = function($k, $def='') use ($edit){ return $edit[$k] ?? $def; };
?>
<h1><?= $edit ? 'Editar tienda' : 'Nueva tienda' ?></h1>

<form action="tienda_guardar.php" method="post" class="card">
  <div class="grid cols-3">
    <div>
      <label>Clave *</label>
      <?php if ($edit): ?>
        <input type="text" value="<?= h($v('id')) ?>" disabled>
        <input type="hidden" name="id" value="<?= h($v('id')) ?>">
        <input type="hidden" name="modo" value="edit">
      <?php else: ?>
        <input type="text" name="id" required maxlength="10" placeholder="ej. n1-08">
        <div class="hint">Clave única, minúsculas, ej. región-##. No se puede cambiar luego.</div>
      <?php endif; ?>
    </div>
    <div style="grid-column:span 2">
      <label>Nombre *</label>
      <input type="text" name="nombre" required value="<?= h($v('nombre')) ?>" placeholder="Sucursal Movesa ...">
    </div>
  </div>

  <div class="grid cols-3" style="margin-top:14px">
    <div>
      <label>Región *</label>
      <select name="region" required>
        <option value="">— Selecciona —</option>
        <?php foreach ($ZONAS as $zona => $regiones): ?>
          <optgroup label="<?= h($zona) ?>">
            <?php foreach ($regiones as $rg): ?>
              <option value="<?= h($rg) ?>" <?= $v('region')===$rg?'selected':'' ?>><?= h($rg) ?></option>
            <?php endforeach; ?>
          </optgroup>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label>Estado</label>
      <select name="activo">
        <option value="1" <?= $v('activo', '1')=='1'?'selected':'' ?>>Activa</option>
        <option value="0" <?= $v('activo', '1')=='0'?'selected':'' ?>>Inactiva</option>
      </select>
    </div>
  </div>

  <h2>Ubicación GPS</h2>
  <div class="grid cols-3">
    <div>
      <label>Latitud</label>
      <input type="number" step="0.0000001" name="gps_lat" value="<?= h($v('gps_lat')) ?>" placeholder="ej. 15.5032971">
    </div>
    <div>
      <label>Longitud</label>
      <input type="number" step="0.0000001" name="gps_lng" value="<?= h($v('gps_lng')) ?>" placeholder="ej. -88.0056838">
    </div>
    <div>
      <label>&nbsp;</label>
      <?php if ($v('gps_lat') !== '' && $v('gps_lng') !== ''): ?>
        <a class="btn sec sm" target="_blank" href="https://www.openstreetmap.org/?mlat=<?= h($v('gps_lat')) ?>&mlon=<?= h($v('gps_lng')) ?>#map=16/<?= h($v('gps_lat')) ?>/<?= h($v('gps_lng')) ?>">Ver en el mapa</a>
      <?php endif; ?>
    </div>
  </div>
  <div class="hint">Se usa para centrar el mapa automáticamente al elegir esta tienda en "+ Nueva actividad".</div>

  <div style="margin-top:18px">
    <button type="submit" class="btn">Guardar tienda</button>
    <a href="tiendas.php" class="btn sec">Cancelar</a>
  </div>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
