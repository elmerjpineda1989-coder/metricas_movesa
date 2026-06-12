<div class="dashboard-grid">
    <div class="charts-container" style="grid-template-columns: repeat(2, 1fr);">
        <div class="chart-wrapper glass-panel" style="--animation-order: 1; height: 400px;">
            <h3>Ventas por Zona</h3>
            <canvas id="chartZonasDetail"></canvas>
        </div>

        <div class="chart-wrapper glass-panel" style="--animation-order: 2; height: 400px;">
            <h3>% Participación por Zona</h3>
            <canvas id="chartZonasParticipacion"></canvas>
        </div>
    </div>

    <div class="glass-panel" style="padding: 24px; --animation-order: 3; animation: fadeInUp 0.5s ease-out forwards; opacity: 0; animation-delay: 0.2s;">
        <h3>Detalle por Zona</h3>
        <table class="data-table" id="tableZonas">
            <thead>
                <tr>
                    <th>Zona</th>
                    <th>Meta Crédito</th>
                    <th>Venta Crédito</th>
                    <th>% Crédito</th>
                    <th>Meta Contado</th>
                    <th>Venta Contado</th>
                    <th>% Contado</th>
                    <th>Meta Total</th>
                    <th>Venta Total</th>
                    <th>% General</th>
                    <th>Meta Unidades</th>
                    <th>Unidades Mes</th>
                    <th>% Unidades</th>
                </tr>
            </thead>
            <tbody>
                <!-- Dinámico -->
            </tbody>
        </table>
    </div>
</div>