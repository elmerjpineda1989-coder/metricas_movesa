<!DOCTYPE html>
<html lang="es" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Metricas' ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/metricas/public/css/main.css?v=<?= time() ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
</head>
<body>
    <div class="app-container">
        <aside class="sidebar glass-panel">
            <div class="logo">
                <h2>📊 Metricas</h2>
            </div>
            <nav class="nav-menu">
                <a href="/metricas/index.php?url=dashboard/index" class="nav-item <?= strpos($_GET['url'] ?? '', 'index') !== false || empty($_GET['url']) ? 'active' : '' ?>">Resumen Ejecutivo</a>
                <a href="/metricas/index.php?url=dashboard/zonas" class="nav-item <?= strpos($_GET['url'] ?? '', 'zonas') !== false ? 'active' : '' ?>">Zonas</a>
                <a href="/metricas/index.php?url=dashboard/tiendas" class="nav-item <?= strpos($_GET['url'] ?? '', 'tiendas') !== false ? 'active' : '' ?>">Tiendas</a>
                <a href="/metricas/index.php?url=dashboard/asesores" class="nav-item <?= strpos($_GET['url'] ?? '', 'asesores') !== false ? 'active' : '' ?>">Asesores</a>
                <div style="border-top:1px solid rgba(255,255,255,.08);margin:8px 0"></div>
                <a href="/metricas/index.php?url=dashboard/incentivos" class="nav-item <?= strpos($_GET['url'] ?? '', 'incentivos') !== false ? 'active' : '' ?>" style="display:flex;align-items:center;justify-content:space-between">
                    🏆 Incentivos
                    <span style="font-size:9px;background:rgba(255,179,0,.18);border:1px solid rgba(255,179,0,.4);color:var(--warning, #FFB300);padding:1px 7px;border-radius:8px;font-weight:700">JUN</span>
                </a>
                <a href="/metricas/index.php?url=dashboard/mundial_movesa" class="nav-item <?= strpos($_GET['url'] ?? '', 'mundial_movesa') !== false ? 'active' : '' ?>" style="display:flex;align-items:center;justify-content:space-between">
                    ⚽ Mundial Movesa
                    <span style="font-size:9px;background:rgba(204,0,0,.18);border:1px solid rgba(204,0,0,.4);color:#ff6666;padding:1px 7px;border-radius:8px;font-weight:700">JUN</span>
                </a>
            </nav>
        </aside>
        
        <main class="main-content">
            <header class="topbar glass-panel">
                <div class="filters">
                    <select id="granularity" class="glass-input" style="font-weight: bold; background: rgba(139, 92, 246, 0.2);">
                        <option value="day">📅 Día</option>
                        <option value="week">🗓️ Semana</option>
                        <option value="month">📆 Mes</option>
                    </select>
                    <select id="metricToggle" class="glass-input" style="font-weight: bold; background: rgba(59, 130, 246, 0.2);">
                        <option value="usd">💲 USD</option>
                        <option value="unidades">🏍️ UNIDADES</option>
                    </select>
                    <input type="date" id="startDate" class="glass-input" value="<?= date('Y-m-01') ?>">
                    <input type="date" id="endDate" class="glass-input" value="<?= date('Y-m-t') ?>">
                    <select id="tipoVentaFilter" class="glass-input">
                        <option value="TODOS">Todos los Tipos</option>
                        <option value="CONTADO">Contado</option>
                        <option value="CREDITO">Crédito</option>
                    </select>
                    <select id="brandFilter" class="glass-input">
                        <option value="TODAS">Todas las Marcas</option>
                        <option value="HERO">HERO</option>
                        <option value="ZMOTO">ZMOTO</option>
                        <option value="SHINERAY">SHINERAY</option>
                        <option value="KTM">KTM</option>
                        <option value="CFMOTO">CFMOTO</option>
                    </select>
                    <select id="regionFilter" class="glass-input">
                        <option value="TODAS">Todas las Regiones</option>
                    </select>
                    <select id="zoneFilter" class="glass-input">
                        <option value="TODAS">Todas las Zonas</option>
                    </select>
                    <select id="modelFilter" class="glass-input">
                        <option value="TODOS">Todos los Modelos</option>
                    </select>
                    <button id="btnFilter" class="btn-primary">Filtrar</button>
                </div>
            </header>

            <div class="content-area">
                <?= $content ?? '' ?>
            </div>
        </main>
    </div>
    
    <script src="/metricas/public/js/dashboard.js?v=<?= time() ?>"></script>
</body>
</html>
