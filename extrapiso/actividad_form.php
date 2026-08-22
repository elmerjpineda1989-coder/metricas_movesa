<?php
$page = 'form';
require_once __DIR__ . '/includes/header.php';

// ---- Cargar registro si es edicion ----
$edit = null;
if (isset($_GET['id']) && ctype_digit($_GET['id'])) {
    $st = $pdo->prepare('SELECT * FROM actividades WHERE id = ?');
    $st->execute([(int)$_GET['id']]);
    $edit = $st->fetch();
}
$v = function($k, $def='') use ($edit){ return $edit[$k] ?? $def; };
?>
<h1><?= $edit ? 'Editar actividad' : 'Nueva actividad extrapiso' ?></h1>

<form action="guardar.php" method="post" class="card" id="frm">
  <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>

  <div class="grid cols-3">
    <div>
      <label>Tienda *</label>
      <select name="tienda_id" required>
        <option value="">— Selecciona tienda —</option>
        <?php foreach ($TIENDAS as $region => $tiendas): ?>
          <optgroup label="<?= h($region) ?> · <?= h(zonaDeRegion($region)) ?>">
            <?php foreach ($tiendas as $tid => $tnom): ?>
              <option value="<?= h($tid) ?>" <?= $v('tienda_id')===$tid?'selected':'' ?>><?= h($tnom) ?></option>
            <?php endforeach; ?>
          </optgroup>
        <?php endforeach; ?>
      </select>
      <div class="hint">La zona (NOL/CSO) y región se asignan automáticamente.</div>
    </div>

    <div>
      <label>Jefe de tienda</label>
      <input type="text" name="jefe_tienda" value="<?= h($v('jefe_tienda')) ?>" placeholder="Nombre del responsable">
    </div>

    <div>
      <label>Tipo de actividad *</label>
      <select name="tipo_actividad" required>
        <option value="">— Selecciona —</option>
        <?php foreach ($TIPOS_ACTIVIDAD as $t): ?>
          <option value="<?= h($t) ?>" <?= $v('tipo_actividad')===$t?'selected':'' ?>><?= h($t) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <h2>Lugar (búsqueda en mapa)</h2>
  <div class="search-row">
    <div class="autocomplete-wrap">
      <input type="text" id="buscar" autocomplete="off" placeholder="Escribe un lugar, colonia, dirección… y presiona Buscar">
      <ul id="sugerencias" class="autocomplete-list"></ul>
    </div>
    <button type="button" class="btn sec" id="btnBuscar">Buscar</button>
  </div>
  <div id="map"></div>
  <div class="grid cols-3" style="margin-top:10px">
    <div style="grid-column:span 3">
      <label>Lugar seleccionado *</label>
      <input type="text" name="lugar_nombre" id="lugar_nombre" required value="<?= h($v('lugar_nombre')) ?>"
             placeholder="Se llena al buscar o hacer clic en el mapa (puedes editarlo)">
      <div class="hint">Haz clic en el mapa para colocar el punto exacto, o selecciona un resultado de búsqueda.</div>
    </div>
  </div>
  <input type="hidden" name="lugar_lat" id="lugar_lat" value="<?= h($v('lugar_lat')) ?>">
  <input type="hidden" name="lugar_lng" id="lugar_lng" value="<?= h($v('lugar_lng')) ?>">

  <h2>Calendario</h2>
  <div class="grid cols-3">
    <div>
      <label>Fecha y hora inicio *</label>
      <div class="field-row">
        <input type="date" name="fecha_inicio" id="fi" required value="<?= h($v('fecha_inicio')) ?>">
        <input type="time" name="hora_inicio" value="<?= h(substr($v('hora_inicio'), 0, 5)) ?>">
      </div>
    </div>
    <div>
      <label>Fecha y hora fin *</label>
      <div class="field-row">
        <input type="date" name="fecha_fin" id="ff" required value="<?= h($v('fecha_fin')) ?>">
        <input type="time" name="hora_fin" value="<?= h(substr($v('hora_fin'), 0, 5)) ?>">
      </div>
    </div>
    <div>
      <label>Semana (automática, Lun–Sáb)</label>
      <input type="text" id="semLbl" readonly placeholder="Se calcula con la fecha de inicio">
    </div>
  </div>

  <h2>Metas / objetivos</h2>
  <div class="grid cols-3">
    <div>
      <label>Meta cotizaciones</label>
      <input type="number" min="0" name="meta_cotizaciones" value="<?= h($v('meta_cotizaciones','0')) ?>">
    </div>
    <div>
      <label>Meta ingresos de crédito</label>
      <input type="number" min="0" name="meta_ingresos" value="<?= h($v('meta_ingresos','0')) ?>">
    </div>
    <div>
      <label>Meta venta (unidades)</label>
      <input type="number" min="0" step="1" name="meta_venta" value="<?= h($v('meta_venta','0')) ?>">
    </div>
  </div>
  <div style="margin-top:12px">
    <label>Objetivo específico de la actividad</label>
    <textarea name="objetivo" placeholder="Describe el objetivo puntual de esta actividad…"><?= h($v('objetivo')) ?></textarea>
  </div>

  <div style="margin-top:18px">
    <button type="submit" class="btn">Guardar actividad</button>
    <a href="index.php" class="btn sec">Cancelar</a>
  </div>
</form>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
// ---- Mapa Leaflet + búsqueda Nominatim (OpenStreetMap, sin API key) ----
var startLat = <?= $v('lugar_lat') !== '' ? json_encode((float)$v('lugar_lat')) : '13.7942' ?>;
var startLng = <?= $v('lugar_lng') !== '' ? json_encode((float)$v('lugar_lng')) : '-88.8965' ?>; // Centro El Salvador por defecto
var map = L.map('map').setView([startLat, startLng], <?= $v('lugar_lat') !== '' ? 15 : 8 ?>);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
  maxZoom: 19, attribution: '© OpenStreetMap'
}).addTo(map);

var marker = null;
<?php if ($v('lugar_lat') !== ''): ?>
marker = L.marker([startLat, startLng]).addTo(map);
<?php endif; ?>

function setPunto(lat, lng, nombre){
  if (marker) map.removeLayer(marker);
  marker = L.marker([lat, lng]).addTo(map);
  document.getElementById('lugar_lat').value = lat.toFixed(7);
  document.getElementById('lugar_lng').value = lng.toFixed(7);
  if (nombre) document.getElementById('lugar_nombre').value = nombre;
  map.setView([lat, lng], 16);
}

map.on('click', function(e){
  setPunto(e.latlng.lat, e.latlng.lng, null);
  reverseGeocode(e.latlng.lat, e.latlng.lng);
});

// Al mover manualmente el pin, resuelve la direccion (geocodificacion inversa)
// y la muestra tanto en el buscador como en "Lugar seleccionado" (editable despues).
function reverseGeocode(lat, lng){
  fetch('https://nominatim.openstreetmap.org/reverse?format=json&lat=' + lat + '&lon=' + lng)
    .then(function(r){ return r.json(); })
    .then(function(d){
      if (d && d.display_name){
        document.getElementById('buscar').value = d.display_name;
        document.getElementById('lugar_nombre').value = d.display_name;
      }
    })
    .catch(function(){ /* si falla, el usuario puede escribir el lugar a mano */ });
}

// ---- Pin "Usted está aquí" en la sucursal seleccionada + centrar el mapa ----
// El pin de la tienda es un circulo (distinto del pin normal del lugar de la
// actividad) para no confundirlos. Recentra la vista solo al crear (sin lugar
// aun elegido); si se esta editando, la ubicacion ya guardada tiene prioridad.
var TIENDA_GPS = <?= json_encode($TIENDAS_GPS) ?>;
var tiendaMarker = null;
var busquedaCentro = null; // {lat,lng} de la sucursal elegida, para priorizar resultados cercanos
function mostrarTienda(tiendaId, recentrar){
  var g = TIENDA_GPS[tiendaId];
  if (tiendaMarker) { map.removeLayer(tiendaMarker); tiendaMarker = null; }
  busquedaCentro = g || null;
  if (!g) return;
  tiendaMarker = L.circleMarker([g.lat, g.lng], {
    radius: 9, color: '#0b3d91', weight: 2, fillColor: '#1657c9', fillOpacity: 0.9
  }).addTo(map).bindTooltip('Usted está aquí', { permanent: true, direction: 'top', offset: [0, -8] }).openTooltip();
  if (recentrar) map.setView([g.lat, g.lng], 15);
}

var selTienda = document.querySelector('select[name="tienda_id"]');
selTienda.addEventListener('change', function(){ mostrarTienda(this.value, true); });

<?php if ($v('tienda_id') !== ''): ?>
mostrarTienda(<?= json_encode($v('tienda_id')) ?>, <?= $v('lugar_lat') === '' ? 'true' : 'false' ?>);
<?php endif; ?>

function buscar(){
  var q = document.getElementById('buscar').value.trim();
  if (!q) return;
  var url = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=hn&q=' + encodeURIComponent(q);
  if (busquedaCentro){
    // Acota la busqueda a ~50km alrededor de la sucursal para priorizar resultados cercanos
    var d = 0.45;
    var left = busquedaCentro.lng - d, right = busquedaCentro.lng + d;
    var top = busquedaCentro.lat + d, bottom = busquedaCentro.lat - d;
    url += '&viewbox=' + left + ',' + top + ',' + right + ',' + bottom + '&bounded=1';
  }
  fetch(url)
    .then(function(r){ return r.json(); })
    .then(function(d){
      if (d && d.length){
        setPunto(parseFloat(d[0].lat), parseFloat(d[0].lon), d[0].display_name);
      } else if (busquedaCentro) {
        // Nada cerca de la sucursal: reintenta en todo Honduras antes de rendirse
        var urlAmplio = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=hn&q=' + encodeURIComponent(q);
        fetch(urlAmplio)
          .then(function(r2){ return r2.json(); })
          .then(function(d2){
            if (d2 && d2.length){
              setPunto(parseFloat(d2[0].lat), parseFloat(d2[0].lon), d2[0].display_name);
            } else { alert('No se encontró el lugar. Intenta con otra búsqueda.'); }
          })
          .catch(function(){ alert('No se pudo conectar al buscador de mapas.'); });
      } else { alert('No se encontró el lugar. Intenta con otra búsqueda.'); }
    })
    .catch(function(){ alert('No se pudo conectar al buscador de mapas.'); });
}
document.getElementById('btnBuscar').addEventListener('click', function(){ ocultarSugerencias(); buscar(); });
document.getElementById('buscar').addEventListener('keydown', function(e){
  if (e.key === 'Enter'){ e.preventDefault(); ocultarSugerencias(); buscar(); }
  if (e.key === 'Escape'){ ocultarSugerencias(); }
});

// ---- Autocompletado de direcciones mientras se escribe ----
var buscarInput = document.getElementById('buscar');
var sugerenciasEl = document.getElementById('sugerencias');
var autocompleteTimer = null;

buscarInput.addEventListener('input', function(){
  var q = this.value.trim();
  clearTimeout(autocompleteTimer);
  if (q.length < 3) { ocultarSugerencias(); return; }
  autocompleteTimer = setTimeout(function(){ autocompletar(q); }, 350);
});

function autocompletar(q){
  var url = 'https://nominatim.openstreetmap.org/search?format=json&limit=6&countrycodes=hn&q=' + encodeURIComponent(q);
  if (busquedaCentro){
    var d = 0.45; // mismo radio ~50km que usa buscar(), solo para priorizar (sin bounded=1)
    var left = busquedaCentro.lng - d, right = busquedaCentro.lng + d;
    var top = busquedaCentro.lat + d, bottom = busquedaCentro.lat - d;
    url += '&viewbox=' + left + ',' + top + ',' + right + ',' + bottom;
  }
  fetch(url)
    .then(function(r){ return r.json(); })
    .then(function(items){ mostrarSugerencias(items || []); })
    .catch(function(){ ocultarSugerencias(); });
}

function mostrarSugerencias(items){
  sugerenciasEl.innerHTML = '';
  if (!items.length) { ocultarSugerencias(); return; }
  items.forEach(function(item){
    var li = document.createElement('li');
    li.textContent = item.display_name;
    li.addEventListener('click', function(){
      setPunto(parseFloat(item.lat), parseFloat(item.lon), item.display_name);
      buscarInput.value = item.display_name;
      ocultarSugerencias();
    });
    sugerenciasEl.appendChild(li);
  });
  sugerenciasEl.style.display = 'block';
}

function ocultarSugerencias(){
  sugerenciasEl.style.display = 'none';
  sugerenciasEl.innerHTML = '';
}

document.addEventListener('click', function(e){
  if (e.target !== buscarInput && !sugerenciasEl.contains(e.target)) ocultarSugerencias();
});

// ---- Número de semana en vivo (ISO, lunes) ----
function isoWeek(dateStr){
  if(!dateStr) return '';
  var d = new Date(dateStr + 'T00:00:00');
  var t = new Date(d.getTime());
  t.setDate(t.getDate() + 4 - (t.getDay()||7));
  var yStart = new Date(t.getFullYear(),0,1);
  var wk = Math.ceil((((t - yStart) / 86400000) + 1)/7);
  return 'Semana ' + wk + ' / ' + t.getFullYear();
}
var fi = document.getElementById('fi');
function updSem(){ document.getElementById('semLbl').value = isoWeek(fi.value); }
fi.addEventListener('change', updSem); updSem();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
