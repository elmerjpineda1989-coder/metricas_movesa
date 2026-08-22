<?php
$page = 'tiendas';
require_once __DIR__ . '/includes/header.php';

$rows = $pdo->query('SELECT id, nombre, region, gps_lat, gps_lng, activo FROM tiendas ORDER BY region, nombre')->fetchAll();
$porRegion = [];
foreach ($rows as $r) { $porRegion[$r['region']][] = $r; }
?>
<h1>Tiendas</h1>

<?php if (isset($_GET['msg'])): ?>
  <div class="msg ok"><?= $_GET['msg']==='new' ? 'Tienda creada correctamente.' : ($_GET['msg']==='upd' ? 'Tienda actualizada.' : ($_GET['msg']==='toggle' ? 'Estado actualizado.' : 'Listo.')) ?></div>
<?php endif; ?>

<p><a class="btn" href="tienda_form.php">+ Nueva tienda</a></p>

<?php foreach ($ZONAS as $zona => $regiones): foreach ($regiones as $region):
  if (empty($porRegion[$region])) continue; ?>
  <div class="card" style="overflow-x:auto">
    <h2><?= h($region) ?> · <?= h($zona) ?></h2>
    <table>
      <tr><th>Clave</th><th>Nombre</th><th>GPS</th><th>Estado</th><th></th></tr>
      <?php foreach ($porRegion[$region] as $t): ?>
        <tr>
          <td><?= h($t['id']) ?></td>
          <td><?= h($t['nombre']) ?></td>
          <td><?php if ($t['gps_lat'] !== null && $t['gps_lng'] !== null): ?>
            <a href="https://www.openstreetmap.org/?mlat=<?= h($t['gps_lat']) ?>&mlon=<?= h($t['gps_lng']) ?>#map=16/<?= h($t['gps_lat']) ?>/<?= h($t['gps_lng']) ?>" target="_blank"><?= h($t['gps_lat']) ?>, <?= h($t['gps_lng']) ?></a>
          <?php else: ?><span class="hint">Sin GPS</span><?php endif; ?></td>
          <td><?php if ($t['activo']): ?><span class="tag" style="background:#e7f7ee;color:var(--ok)">Activa</span><?php else: ?><span class="tag" style="background:#fbeae7;color:var(--bad)">Inactiva</span><?php endif; ?></td>
          <td style="white-space:nowrap">
            <a class="btn sec sm" href="tienda_form.php?id=<?= h($t['id']) ?>">Editar</a>
            <a class="btn sec sm" href="tienda_guardar.php?toggle=<?= h($t['id']) ?>"
               onclick="return confirm('<?= $t['activo'] ? '¿Desactivar' : '¿Activar' ?> esta tienda?')"><?= $t['activo'] ? 'Desactivar' : 'Activar' ?></a>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
<?php endforeach; endforeach; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
