<div class="dashboard-grid">
    <div class="glass-panel" style="padding: 24px; --animation-order: 1; animation: fadeInUp 0.5s ease-out forwards; opacity: 0; animation-delay: 0.1s;">
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:16px; flex-wrap:wrap; gap:12px;">
            <h3 style="margin:0;">Ranking de Asesores</h3>
            <div style="display:flex; align-items:center; gap:10px;">
                <div style="position:relative;">
                    <span style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:#64748b;pointer-events:none;">🔍</span>
                    <input
                        type="text"
                        id="filterAsesores"
                        placeholder="Buscar vendedor o tienda..."
                        oninput="filterTable('tableAsesores', this.value)"
                        style="padding:7px 12px 7px 32px; background:rgba(255,255,255,0.07); border:1px solid rgba(255,255,255,0.12); border-radius:8px; color:#f1f5f9; font-size:0.85rem; outline:none; width:240px; transition:border-color 0.2s;"
                        onfocus="this.style.borderColor='#3b82f6'"
                        onblur="this.style.borderColor='rgba(255,255,255,0.12)'"
                    />
                </div>
                <button
                    onclick="exportAsesorestoExcel()"
                    style="display:flex; align-items:center; gap:6px; padding:7px 14px; background:rgba(16,185,129,0.15); border:1px solid rgba(16,185,129,0.35); border-radius:8px; color:#10b981; font-size:0.85rem; font-weight:600; cursor:pointer; transition:background 0.2s;"
                    onmouseover="this.style.background='rgba(16,185,129,0.28)'"
                    onmouseout="this.style.background='rgba(16,185,129,0.15)'">
                    📥 Exportar Excel
                </button>
            </div>
        </div>
        <table class="data-table" id="tableAsesores">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Vendedor</th>
                    <th>Tienda</th>
                    <th>Zona</th>
                    <th>Venta (USD)</th>
                    <th>Unidades Mes</th>
                    <th>Unidades 3M</th>
                    <th>% Carga Tienda</th>
                    <th>Unid. Asignadas</th>
                    <th>Req. Diario (Unid.)</th>
                </tr>
            </thead>
            <tbody>
                <!-- Dinámico -->
            </tbody>
        </table>
    </div>
</div>
