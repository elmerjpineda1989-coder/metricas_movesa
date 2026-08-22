<?php
$page = 'dash';
require_once __DIR__ . '/includes/header.php';

// ---------- Filtros ----------
$fZona   = $_GET['zona']   ?? '';
$fRegion = $_GET['region'] ?? '';
$fTienda = $_GET['tienda'] ?? '';
$fTipo   = $_GET['tipo']   ?? '';
$fSemana = ($_GET['semana'] ?? '') !== '' ? (int)$_GET['semana'] : '';
$fAnio   = ($_GET['anio']   ?? '') !== '' ? (int)$_GET['anio']   : (int)date('o');

$where = ['anio = :anio'];
$par   = [':anio' => $fAnio];
if ($fZona   !== ''){ $where[] = 'zona = :zona';       $par[':zona']=$fZona; }
if ($fRegion !== ''){ $where[] = 'region = :region';   $par[':region']=$fRegion; }
if ($fTienda !== ''){ $where[] = 'tienda_id = :tienda'; $par[':tienda']=$fTienda; }
if ($fTipo   !== ''){ $where[] = 'tipo_actividad = :tipo'; $par[':tipo']=$fTipo; }
if ($fSemana !== ''){ $where[] = 'semana = :semana';   $par[':semana']=$fSemana; }
$sqlW = implode(' AND ', $where);

$st = $pdo->prepare("SELECT * FROM actividades WHERE $sqlW ORDER BY semana, region, tienda_nombre");
$st->execute($par);
$rows = $st->fetchAll();

// KPIs
$k = ['mc'=>0,'mi'=>0,'mv'=>0,'oc'=>0,'oi'=>0,'ov'=>0];
foreach ($rows as $r){
  $k['mc']+=$r['meta_cotizaciones']; $k['oc']+=$r['obt_cotizaciones'];
  $k['mi']+=$r['meta_ingresos'];     $k['oi']+=$r['obt_ingresos'];
  $k['mv']+=$r['meta_venta'];        $k['ov']+=$r['obt_venta'];
}

// KPIs de facturas reales (OINV) cargadas en resultados.php, para las actividades filtradas
$fUsd = ['CONTADO'=>0.0,'CREDITO'=>0.0];
if ($rows){
  $ids = array_column($rows, 'id');
  $ph = implode(',', array_fill(0, count($ids), '?'));
  $stF = $pdo->prepare("SELECT tipo_venta, SUM(valor_usd) AS total FROM facturas_actividad
                         WHERE actividad_id IN ($ph) AND encontrado=1 AND valor_usd IS NOT NULL
                         GROUP BY tipo_venta");
  $stF->execute($ids);
  foreach ($stF->fetchAll() as $f){
    if (isset($fUsd[$f['tipo_venta']])) $fUsd[$f['tipo_venta']] = (float)$f['total'];
  }
}
$fUsdTotal = $fUsd['CONTADO'] + $fUsd['CREDITO'];
?>
<h1>Actividades extrapiso programadas</h1>

<?php if (isset($_GET['msg'])): ?>
  <div class="msg ok"><?= $_GET['msg']==='new'?'Actividad creada correctamente.':($_GET['msg']==='upd'?'Actividad actualizada.':($_GET['msg']==='res'?'Resultados registrados.':($_GET['msg']==='del'?'Actividad eliminada.':'Listo.'))) ?></div>
<?php endif; ?>

<form class="card filters" method="get">
  <div class="f">
    <label>Zona</label>
    <select name="zona" onchange="this.form.submit()">
      <option value="">Todas</option>
      <?php foreach ($ZONAS as $z=>$_): ?><option value="<?= h($z) ?>" <?= $fZona===$z?'selected':'' ?>><?= h($z) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="f">
    <label>Región</label>
    <select name="region" onchange="this.form.submit()">
      <option value="">Todas</option>
      <?php foreach ($ZONAS as $z=>$regs):
        if ($fZona !== '' && $fZona !== $z) continue;
        foreach ($regs as $rg): ?>
        <option value="<?= h($rg) ?>" <?= $fRegion===$rg?'selected':'' ?>><?= h($rg) ?> (<?= h($z) ?>)</option>
      <?php endforeach; endforeach; ?>
    </select>
  </div>
  <div class="f">
    <label>Tienda</label>
    <?php
      $tiendaOpts = $TIENDAS;
      if ($fRegion !== '') {
          $tiendaOpts = isset($TIENDAS[$fRegion]) ? [$fRegion => $TIENDAS[$fRegion]] : [];
      } elseif ($fZona !== '') {
          $tiendaOpts = array_intersect_key($TIENDAS, array_flip($ZONAS[$fZona] ?? []));
      }
    ?>
    <select name="tienda" onchange="this.form.submit()">
      <option value="">Todas</option>
      <?php foreach ($tiendaOpts as $rg=>$ts): ?><optgroup label="<?= h($rg) ?>">
        <?php foreach ($ts as $tid=>$tn): ?><option value="<?= h($tid) ?>" <?= $fTienda===$tid?'selected':'' ?>><?= h($tn) ?></option><?php endforeach; ?>
      </optgroup><?php endforeach; ?>
    </select>
  </div>
  <div class="f">
    <label>Tipo</label>
    <select name="tipo" onchange="this.form.submit()">
      <option value="">Todos</option>
      <?php foreach ($TIPOS_ACTIVIDAD as $t): ?><option value="<?= h($t) ?>" <?= $fTipo===$t?'selected':'' ?>><?= h($t) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="f" style="min-width:110px">
    <label>Semana</label>
    <select name="semana" onchange="this.form.submit()">
      <option value="">Todas</option>
      <?php for ($w=1;$w<=53;$w++): ?><option value="<?= $w ?>" <?= $fSemana===$w?'selected':'' ?>><?= $w ?></option><?php endfor; ?>
    </select>
  </div>
  <div class="f" style="min-width:90px">
    <label>Año</label>
    <input type="number" name="anio" value="<?= (int)$fAnio ?>" onchange="this.form.submit()">
  </div>
  <div class="f">
    <button class="btn sm" type="submit">Filtrar</button>
    <a class="btn sec sm" href="index.php">Limpiar</a>
  </div>
</form>

<div class="kpi">
  <div class="box"><b><?= count($rows) ?></b><span>Actividades</span></div>
  <div class="box"><b><?= $k['oc'] ?>/<?= $k['mc'] ?></b><span>Cotizaciones</span></div>
  <div class="box"><b><?= $k['oi'] ?>/<?= $k['mi'] ?></b><span>Ingresos créd.</span></div>
  <div class="box"><b><?= (int)$k['ov'] ?>/<?= (int)$k['mv'] ?></b><span>Venta (uds)</span></div>
  <div class="box"><b><?= money($fUsd['CONTADO']) ?></b><span>Vtas. contado</span></div>
  <div class="box"><b><?= money($fUsd['CREDITO']) ?></b><span>Vtas. crédito</span></div>
  <div class="box"><b><?= money($fUsdTotal) ?></b><span>Total USD</span></div>
</div>

<div class="card" style="overflow-x:auto">
<table>
  <tr>
    <th>Sem</th><th>Zona</th><th>Región</th><th>Tienda</th><th>Tipo</th><th>Lugar</th>
    <th>Fechas</th><th>Cotiz.</th><th>Ingresos</th><th>Venta</th><th>Estado</th><th></th>
  </tr>
  <?php if (!$rows): ?>
    <tr><td colspan="12" style="text-align:center;color:#8a94a6">Sin actividades para el filtro seleccionado.</td></tr>
  <?php endif; ?>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><span class="tag"><?= (int)$r['semana'] ?></span></td>
      <td><?= h($r['zona']) ?></td>
      <td><?= h($r['region']) ?></td>
      <td><?= h($r['tienda_nombre']) ?></td>
      <td><?= h($r['tipo_actividad']) ?></td>
      <td><?php if($r['lugar_lat']): ?><a href="https://www.openstreetmap.org/?mlat=<?= h($r['lugar_lat']) ?>&mlon=<?= h($r['lugar_lng']) ?>#map=16/<?= h($r['lugar_lat']) ?>/<?= h($r['lugar_lng']) ?>" target="_blank"><?= h($r['lugar_nombre']) ?></a><?php else: ?><?= h($r['lugar_nombre']) ?><?php endif; ?></td>
      <td><?= h($r['fecha_inicio']) ?><?php if(horaFmt($r['hora_inicio'])): ?> <?= h(horaFmt($r['hora_inicio'])) ?><?php endif; ?><br><small><?= h($r['fecha_fin']) ?><?php if(horaFmt($r['hora_fin'])): ?> <?= h(horaFmt($r['hora_fin'])) ?><?php endif; ?></small></td>
      <td class="<?= pctClase($r['obt_cotizaciones'],$r['meta_cotizaciones']) ?>"><?= (int)$r['obt_cotizaciones'] ?>/<?= (int)$r['meta_cotizaciones'] ?><br><small><?= pct($r['obt_cotizaciones'],$r['meta_cotizaciones']) ?></small></td>
      <td class="<?= pctClase($r['obt_ingresos'],$r['meta_ingresos']) ?>"><?= (int)$r['obt_ingresos'] ?>/<?= (int)$r['meta_ingresos'] ?><br><small><?= pct($r['obt_ingresos'],$r['meta_ingresos']) ?></small></td>
      <td class="<?= pctClase($r['obt_venta'],$r['meta_venta']) ?>"><?= (int)$r['obt_venta'] ?>/<?= (int)$r['meta_venta'] ?><br><small><?= pct($r['obt_venta'],$r['meta_venta']) ?></small></td>
      <td><?= h($r['estado']) ?></td>
      <td style="white-space:nowrap">
        <a class="btn sec sm" href="resultados.php?id=<?= (int)$r['id'] ?>">Resultados</a>
        <a class="btn sec sm" href="actividad_form.php?id=<?= (int)$r['id'] ?>">Editar</a>
        <a class="btn sec sm" href="eliminar.php?id=<?= (int)$r['id'] ?>" onclick="return confirm('¿Eliminar esta actividad?')">✕</a>
      </td>
    </tr>
  <?php endforeach; ?>
</table>
</div>

<p>
  <a class="btn" href="actividad_form.php">+ Nueva actividad</a>
  <a class="btn sec" href="reporte_excel.php?<?= h($_SERVER['QUERY_STRING'] ?? '') ?>">Descargar reporte Excel (con filtros)</a>
  <a class="btn sec" href="reporte_semanal_excel.php?<?= h($_SERVER['QUERY_STRING'] ?? '') ?>">Reporte semanal de indicadores (Excel)</a>
</p>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
