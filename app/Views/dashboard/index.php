<div class="dashboard-grid">
    <!-- KPI Cards -->
    <div class="kpi-cards">
        <div class="kpi-card glass-panel" style="--animation-order: 1">
            <h3>Venta USD</h3>
            <div class="kpi-value" id="kpi-venta-usd">$0.00</div>
            <div class="yoy-badge" id="yoy-venta-usd">0% vs AA</div>
            <div class="kpi-prev" id="prev-venta-usd"></div>
        </div>
        <div class="kpi-card glass-panel" style="--animation-order: 2">
            <h3>Unidades Netas</h3>
            <div class="kpi-value" id="kpi-unidades">0</div>
            <div class="yoy-badge" id="yoy-unidades">0% vs AA</div>
            <div class="kpi-prev" id="prev-unidades"></div>
        </div>
        <div class="kpi-card glass-panel" style="--animation-order: 3">
            <h3>Ticket Promedio</h3>
            <div class="kpi-value" id="kpi-ticket">$0.00</div>
            <div class="yoy-badge" id="yoy-ticket">0% vs AA</div>
            <div class="kpi-prev" id="prev-ticket"></div>
        </div>
        <div class="kpi-card glass-panel" style="--animation-order: 4">
            <h3>Participación HERO</h3>
            <div class="kpi-value highlight-hero" id="kpi-hero">0%</div>
            <div class="yoy-badge" id="yoy-hero">0 pp vs AA</div>
            <div class="kpi-prev" id="prev-hero"></div>
        </div>
    </div>

    <!-- Charts Area -->
    <div class="charts-container">
        <div class="chart-wrapper glass-panel main-chart" style="--animation-order: 5">
            <h3 id="chartEvolucionTitle">Evolución de Ventas Diarias</h3>
            <canvas id="chartEvolucion"></canvas>
        </div>

        <div class="chart-wrapper glass-panel region-chart" style="--animation-order: 6">
            <h3>% Participación por Región</h3>
            <canvas id="chartRegionesParticipacion"></canvas>
        </div>

        <div class="chart-wrapper glass-panel side-chart" style="--animation-order: 7">
            <h3 id="chartZonasTitle">Ventas por Zona</h3>
            <canvas id="chartZonas"></canvas>
        </div>

        <div class="chart-wrapper glass-panel side-chart" style="--animation-order: 8">
            <h3>% Participación por Zona</h3>
            <canvas id="chartZonasParticipacion"></canvas>
        </div>

        <div class="chart-wrapper glass-panel side-chart" style="--animation-order: 9">
            <h3 id="chartSegmentosTitle">Mix por Segmento</h3>
            <canvas id="chartSegmentos"></canvas>
        </div>
    </div>
</div>
