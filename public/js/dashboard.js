Chart.defaults.color = "#94a3b8";
Chart.defaults.font.family = "'Inter', sans-serif";
Chart.defaults.plugins.tooltip.backgroundColor = "rgba(15, 23, 42, 0.9)";
Chart.defaults.plugins.tooltip.padding = 12;
Chart.defaults.plugins.tooltip.cornerRadius = 8;
Chart.defaults.plugins.tooltip.titleFont = { size: 14, weight: "bold" };
Chart.defaults.plugins.tooltip.bodyFont = { size: 13 };

let charts = {};
window.currentData = null;

document.addEventListener("DOMContentLoaded", () => {
  const btnFilter = document.getElementById("btnFilter");
  btnFilter.addEventListener("click", fetchData);

  const toggle = document.getElementById("metricToggle");
  if (toggle) {
    toggle.addEventListener("change", () => {
      if (window.currentData) {
        if (document.getElementById("kpi-venta-usd"))
          renderCharts(window.currentData.charts);
        if (document.getElementById("tableZonas"))
          renderZonas(
            window.currentData.charts.zonas,
            window.currentData.charts.zonas_prev,
          );
        if (document.getElementById("tableTiendas"))
          renderTiendas(
            window.currentData.tiendas,
            window.currentData.diasRestantes,
          );
        if (document.getElementById("tableAsesores"))
          renderAsesores(
            window.currentData.asesores,
            window.currentData.diasRestantes,
          );
      }
    });
  }

  const granularity = document.getElementById("granularity");
  if (granularity) {
    granularity.addEventListener("change", () => {
      // Ajusta el rango de fechas en función de la granularidad seleccionada.
      //   - Día:    mes actual (Y-m-01 → Y-m-t)
      //   - Semana: año en curso (Y-01-01 → Y-12-31)
      //   - Mes:    año en curso (Y-01-01 → Y-12-31)
      // Luego refetch para que KPIs, charts y tablas (incluida "Detalle por Zona") se actualicen.
      const gran = granularity.value;
      const startEl = document.getElementById("startDate");
      const endEl = document.getElementById("endDate");
      const now = new Date();
      const yyyy = now.getFullYear();
      const pad = (n) => String(n).padStart(2, "0");

      if (gran === "day") {
        const mm = pad(now.getMonth() + 1);
        const lastDay = new Date(yyyy, now.getMonth() + 1, 0).getDate();
        if (startEl) startEl.value = `${yyyy}-${mm}-01`;
        if (endEl) endEl.value = `${yyyy}-${mm}-${pad(lastDay)}`;
      } else {
        // 'week' o 'month' → año en curso completo
        if (startEl) startEl.value = `${yyyy}-01-01`;
        if (endEl) endEl.value = `${yyyy}-12-31`;
      }

      fetchData();
    });
  }

  loadFilterOptions().finally(fetchData);
});

/**
 * ISO week number for a given date (Mon-Sun weeks).
 */
function getIsoWeek(date) {
  const d = new Date(
    Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()),
  );
  const dayNum = d.getUTCDay() || 7;
  d.setUTCDate(d.getUTCDate() + 4 - dayNum);
  const yearStart = new Date(Date.UTC(d.getUTCFullYear(), 0, 1));
  return Math.ceil(((d - yearStart) / 86400000 + 1) / 7);
}

const MONTH_NAMES_ES = [
  "Ene",
  "Feb",
  "Mar",
  "Abr",
  "May",
  "Jun",
  "Jul",
  "Ago",
  "Sep",
  "Oct",
  "Nov",
  "Dic",
];

/**
 * Plugin Chart.js: dibuja el porcentaje de cada porción dentro del donut.
 * Reusable para cualquier doughnut (zonas, segmentos, etc).
 */
const DoughnutPercentPlugin = {
  id: "doughnutPercentLabels",
  afterDatasetsDraw(chart) {
    const { ctx } = chart;
    const meta = chart.getDatasetMeta(0);
    if (!meta || !meta.data) return;
    const ds = chart.data.datasets[0];
    const total = ds.data.reduce((s, v) => s + (v || 0), 0);
    if (total <= 0) return;

    ctx.save();
    ctx.fillStyle = "#ffffff";
    ctx.font = "600 12px Inter, sans-serif";
    ctx.textAlign = "center";
    ctx.textBaseline = "middle";
    ctx.shadowColor = "rgba(0,0,0,0.6)";
    ctx.shadowBlur = 3;

    meta.data.forEach((arc, i) => {
      const val = ds.data[i] || 0;
      const pct = (val / total) * 100;
      if (pct < 4) return; // evita apilar texto en porciones pequeñas
      const { x, y } = arc.tooltipPosition();
      ctx.fillText(pct.toFixed(1) + "%", x, y);
    });
    ctx.restore();
  },
};

const DOUGHNUT_PALETTE = [
  "#3b82f6",
  "#10b981",
  "#f59e0b",
  "#ef4444",
  "#8b5cf6",
  "#06b6d4",
  "#ec4899",
  "#84cc16",
  "#f97316",
  "#a855f7",
];

/**
 * Crea un donut con labels de % dentro, leyenda con % al lado del nombre,
 * y tooltip con valor + %. Destruye el chart previo si existía.
 *
 * @param {string} chartKey   Clave en el registry `charts` (ej: 'segmentos', 'zonasPart')
 * @param {string} canvasId   ID del <canvas>
 * @param {string[]} labels
 * @param {number[]} values
 * @param {boolean} isUSD     Si el valor es monetario
 */
function renderPercentDoughnut(chartKey, canvasId, labels, values, isUSD) {
  const ctx = document.getElementById(canvasId);
  if (!ctx) return;
  if (charts[chartKey]) charts[chartKey].destroy();

  const total = values.reduce((s, v) => s + (v || 0), 0);
  const pctOf = (v) => (total > 0 ? (v / total) * 100 : 0);

  charts[chartKey] = new Chart(ctx.getContext("2d"), {
    type: "doughnut",
    data: {
      labels,
      datasets: [
        {
          data: values,
          backgroundColor: DOUGHNUT_PALETTE,
          borderWidth: 0,
          hoverOffset: 4,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: "70%",
      plugins: {
        legend: {
          position: "bottom",
          labels: {
            usePointStyle: true,
            padding: 16,
            color: "#ffffff",
            font: { weight: "600" },
            generateLabels(chart) {
              const d = chart.data;
              if (!d.labels.length || !d.datasets.length) return [];
              const ds = d.datasets[0];
              const t = ds.data.reduce((s, v) => s + (v || 0), 0);
              return d.labels.map((lbl, i) => {
                const v = ds.data[i] || 0;
                const p = t > 0 ? (v / t) * 100 : 0;
                const color = ds.backgroundColor[i % ds.backgroundColor.length];
                return {
                  text: `${lbl} ${p.toFixed(1)}%`,
                  fillStyle: color,
                  strokeStyle: color,
                  pointStyle: "circle",
                  hidden: !chart.getDataVisibility(i),
                  index: i,
                  fontColor: "#ffffff",
                  color: "#ffffff",
                };
              });
            },
          },
        },
        tooltip: {
          callbacks: {
            label(context) {
              const val = context.parsed || 0;
              const p = pctOf(val);
              const formatted = isUSD ? formatUSD(val) : formatNum(val);
              return `${context.label}: ${formatted} (${p.toFixed(1)}%)`;
            },
          },
        },
      },
    },
    plugins: [DoughnutPercentPlugin],
  });
}

/**
 * Re-agrega el objeto de evolución diaria (indexado por MM-DD) a nivel
 * semana o mes. Devuelve un objeto ordenado con la misma forma
 * { key: { usd, unidades, is_sunday: false } }
 */
function aggregateEvolucion(evoObj, granularity, refYear) {
  if (!evoObj) return {};
  if (granularity === "day") return evoObj;

  const buckets = {};
  const order = {};

  Object.entries(evoObj).forEach(([mmdd, val]) => {
    const [mm, dd] = mmdd.split("-").map(Number);
    const date = new Date(refYear, mm - 1, dd);
    let key, sortKey;

    if (granularity === "month") {
      key = MONTH_NAMES_ES[date.getMonth()];
      sortKey = date.getMonth();
    } else if (granularity === "week") {
      const wk = getIsoWeek(date);
      key = "Sem " + wk;
      sortKey = wk;
    }

    if (!buckets[key]) {
      buckets[key] = { usd: 0, unidades: 0, is_sunday: false };
      order[key] = sortKey;
    }
    buckets[key].usd += val.usd || 0;
    buckets[key].unidades += val.unidades || 0;
  });

  // Retornar ordenado por sortKey
  const sortedKeys = Object.keys(buckets).sort((a, b) => order[a] - order[b]);
  const sorted = {};
  sortedKeys.forEach((k) => {
    sorted[k] = buckets[k];
  });
  return sorted;
}

/**
 * Fetch zones and models from the server and populate the dropdowns.
 * Runs once on page load.
 */
async function loadFilterOptions() {
  const regionSel = document.getElementById("regionFilter");
  const zoneSel   = document.getElementById("zoneFilter");
  const modelSel  = document.getElementById("modelFilter");
  if (!regionSel && !zoneSel && !modelSel) return;

  try {
    const response = await fetch(
      "/metricas/index.php?url=dashboard/api_filters",
    );
    const data = await response.json();

    if (regionSel && Array.isArray(data.regiones)) {
      data.regiones.forEach((r) => {
        const opt = document.createElement("option");
        opt.value = r;
        opt.textContent = r;
        regionSel.appendChild(opt);
      });
    }

    if (zoneSel && Array.isArray(data.zonas)) {
      data.zonas.forEach((z) => {
        const opt = document.createElement("option");
        opt.value = z;
        opt.textContent = z;
        zoneSel.appendChild(opt);
      });
    }

    if (modelSel && Array.isArray(data.modelos)) {
      data.modelos.forEach((m) => {
        const opt = document.createElement("option");
        opt.value = m;
        opt.textContent = m;
        modelSel.appendChild(opt);
      });
    }
  } catch (err) {
    console.error("No se pudieron cargar las opciones de filtros:", err);
  }
}

const formatUSD = (val) =>
  new Intl.NumberFormat("en-US", { style: "currency", currency: "USD" }).format(
    val,
  );
const formatNum = (val) => new Intl.NumberFormat("en-US").format(val);

/**
 * Live-filter any data-table by matching the query against all visible text in each row.
 * Skips the TOTAL GENERAL footer row. Re-numbers the # column after filtering.
 */
function filterTable(tableId, query) {
  const table = document.getElementById(tableId);
  if (!table) return;

  const term = query.trim().toLowerCase();
  const rows = table.querySelectorAll("tbody tr");
  let visibleCount = 0;

  rows.forEach((row) => {
    // Skip the totals footer row
    if (row.querySelector("td[colspan]")) {
      row.style.display = "";
      return;
    }

    const text = row.innerText.toLowerCase();
    const match = term === "" || text.includes(term);
    row.style.display = match ? "" : "none";

    if (match) {
      visibleCount++;
      // Re-number the first td if it's a rank cell
      const rankCell = row.querySelector("td:first-child");
      if (rankCell && !rankCell.getAttribute("colspan")) {
        rankCell.innerText = visibleCount;
      }
    }
  });
}

async function fetchData() {
  const start = document.getElementById("startDate").value;
  const end = document.getElementById("endDate").value;
  const tipoVenta = document.getElementById("tipoVentaFilter")
    ? document.getElementById("tipoVentaFilter").value
    : "TODOS";
  const brand  = document.getElementById("brandFilter").value;
  const region = document.getElementById("regionFilter")
    ? document.getElementById("regionFilter").value
    : "TODAS";
  const zone   = document.getElementById("zoneFilter")
    ? document.getElementById("zoneFilter").value
    : "TODAS";
  const model  = document.getElementById("modelFilter")
    ? document.getElementById("modelFilter").value
    : "TODOS";

  const btn = document.getElementById("btnFilter");
  btn.innerHTML = "Cargando...";
  btn.disabled = true;

  try {
    const params = new URLSearchParams({
      url: "dashboard/api_data",
      start,
      end,
      tipoVenta,
      brand,
      region,
      zone,
      model,
    });
    const response = await fetch(`/metricas/index.php?${params.toString()}`);
    const data = await response.json();

    window.currentData = data; // Store globally for toggle

    // Vista: Resumen Ejecutivo
    if (document.getElementById("kpi-venta-usd")) {
      updateKPIs(data.kpis);
      renderCharts(data.charts);
    }

    // Vista: Zonas
    if (document.getElementById("tableZonas")) {
      renderZonas(data.charts.zonas, data.charts.zonas_prev);
    }

    // Vista: Tiendas
    if (document.getElementById("tableTiendas")) {
      renderTiendas(data.tiendas, data.diasRestantes);
    }

    // Vista: Asesores
    if (document.getElementById("tableAsesores")) {
      renderAsesores(data.asesores, data.diasRestantes);
    }
  } catch (error) {
    console.error("Error fetching data:", error);
    alert(
      "Ocurrió un error al cargar los datos. Verifica la conexión a la base de datos.",
    );
  } finally {
    btn.innerHTML = "Filtrar";
    btn.disabled = false;
  }
}

function updateKPIs(kpis) {
  document.getElementById("kpi-venta-usd").innerText = formatUSD(
    kpis.venta_total_usd,
  );
  document.getElementById("kpi-unidades").innerText = formatNum(kpis.unidades);
  document.getElementById("kpi-ticket").innerText = formatUSD(
    kpis.ticket_promedio,
  );
  document.getElementById("kpi-hero").innerText =
    kpis.porcentaje_hero.toFixed(1) + "%";

  const badgeVenta = document.getElementById("yoy-venta-usd");
  const badgeUnidades = document.getElementById("yoy-unidades");
  const badgeTicket = document.getElementById("yoy-ticket");
  const badgeHero = document.getElementById("yoy-hero");

  // Elementos para mostrar valores previos absolutos
  const prevVenta = document.getElementById("prev-venta-usd");
  const prevUnidades = document.getElementById("prev-unidades");
  const prevTicket = document.getElementById("prev-ticket");
  const prevHero = document.getElementById("prev-hero");

  if (badgeVenta) {
    const yoyVenta = kpis.yoy_usd;
    badgeVenta.innerText = `${yoyVenta > 0 ? "+" : ""}${yoyVenta.toFixed(1)}% vs Año Anterior`;
    badgeVenta.className = `yoy-badge ${yoyVenta >= 0 ? "yoy-positive" : "yoy-negative"}`;
    if (prevVenta)
      prevVenta.innerText = `Año Anterior: ${formatUSD(kpis.venta_total_usd_prev)}`;
  }

  if (badgeUnidades) {
    const yoyUni = kpis.yoy_unidades;
    badgeUnidades.innerText = `${yoyUni > 0 ? "+" : ""}${yoyUni.toFixed(1)}% vs Año Anterior`;
    badgeUnidades.className = `yoy-badge ${yoyUni >= 0 ? "yoy-positive" : "yoy-negative"}`;
    if (prevUnidades)
      prevUnidades.innerText = `Año Anterior: ${formatNum(kpis.unidades_prev)}`;
  }

  if (badgeTicket) {
    const yoyTicket = kpis.yoy_ticket;
    badgeTicket.innerText = `${yoyTicket > 0 ? "+" : ""}${yoyTicket.toFixed(1)}% vs Año Anterior`;
    badgeTicket.className = `yoy-badge ${yoyTicket >= 0 ? "yoy-positive" : "yoy-negative"}`;
    if (prevTicket)
      prevTicket.innerText = `Año Anterior: ${formatUSD(kpis.ticket_prev)}`;
  }

  if (badgeHero) {
    const yoyHero = kpis.yoy_hero_pp;
    badgeHero.innerText = `${yoyHero > 0 ? "+" : ""}${yoyHero.toFixed(1)} pp vs Año Anterior`;
    badgeHero.className = `yoy-badge ${yoyHero >= 0 ? "yoy-positive" : "yoy-negative"}`;
    if (prevHero)
      prevHero.innerText = `Año Anterior: ${kpis.porcentaje_hero_prev.toFixed(1)}%`;
  }
}

function renderCharts(data) {
  const metricType = document.getElementById("metricToggle")
    ? document.getElementById("metricToggle").value
    : "usd";
  const isUSD = metricType === "usd";
  const granEl = document.getElementById("granularity");
  const granularity = granEl ? granEl.value : "day";

  // Ajustar título del chart de evolución
  const titleEl = document.getElementById("chartEvolucionTitle");
  if (titleEl) {
    const titleMap = {
      day: "Evolución de Ventas Diarias",
      week: "Evolución de Ventas Semanales",
      month: "Evolución de Ventas Mensuales",
    };
    titleEl.innerText = titleMap[granularity] || titleMap.day;
  }

  // Año de referencia tomado del input de fecha de inicio
  const startInput = document.getElementById("startDate");
  const refYear =
    startInput && startInput.value
      ? parseInt(startInput.value.substring(0, 4), 10)
      : new Date().getFullYear();

  // Agregar evolución al nivel de granularidad solicitado
  const evoAgg = aggregateEvolucion(data.evolucion, granularity, refYear);
  const evoAggPrev = aggregateEvolucion(
    data.evolucion_prev,
    granularity,
    refYear,
  );

  // Evolución
  const evCtx = document.getElementById("chartEvolucion").getContext("2d");
  let gradient = evCtx.createLinearGradient(0, 0, 0, 400);
  gradient.addColorStop(0, "rgba(59, 130, 246, 0.5)");
  gradient.addColorStop(1, "rgba(59, 130, 246, 0.0)");

  if (charts.evolucion) charts.evolucion.destroy();

  const labelsEvo = Object.keys(evoAgg);
  const valuesCurr = labelsEvo.map((label) => evoAgg[label][metricType]);
  const valuesPrev = labelsEvo.map((label) =>
    evoAgg[label] && evoAggPrev[label] ? evoAggPrev[label][metricType] : 0,
  );
  // Sólo marcamos domingos en la vista diaria; en semana/mes no aplica
  const bgColors = labelsEvo.map((label) =>
    granularity === "day" && evoAgg[label].is_sunday ? "#ef4444" : "#0f172a",
  );
  const borderColors = labelsEvo.map((label) =>
    granularity === "day" && evoAgg[label].is_sunday ? "#ef4444" : "#3b82f6",
  );
  const radius = labelsEvo.map((label) =>
    granularity === "day" && evoAgg[label].is_sunday ? 6 : 4,
  );

  // --- Linear regression trend line (only over days with actual sales) ---
  const linReg = (values) => {
    const pts = values.map((y, x) => ({ x, y })).filter((p) => p.y > 0);
    if (pts.length < 2) return values.map(() => null);
    const n = pts.length;
    const sumX = pts.reduce((s, p) => s + p.x, 0);
    const sumY = pts.reduce((s, p) => s + p.y, 0);
    const sumXY = pts.reduce((s, p) => s + p.x * p.y, 0);
    const sumX2 = pts.reduce((s, p) => s + p.x * p.x, 0);
    const slope = (n * sumXY - sumX * sumY) / (n * sumX2 - sumX * sumX);
    const intercept = (sumY - slope * sumX) / n;
    // Project over ALL x positions (including future zeros) for a full-width line
    return values.map((_, x) => {
      const projected = slope * x + intercept;
      return projected > 0 ? Math.round(projected) : null;
    });
  };
  const trendValues = linReg(valuesCurr);

  charts.evolucion = new Chart(evCtx, {
    type: "line",
    data: {
      labels: labelsEvo,
      datasets: [
        {
          label: isUSD ? "Ventas USD (Año Actual)" : "Unidades (Año Actual)",
          data: valuesCurr,
          borderColor: "#3b82f6",
          backgroundColor: gradient,
          borderWidth: 3,
          tension: 0.4,
          fill: true,
          pointBackgroundColor: bgColors,
          pointBorderColor: borderColors,
          pointBorderWidth: 2,
          pointRadius: radius,
          pointHoverRadius: 8,
        },
        {
          label: isUSD
            ? "Ventas USD (Año Anterior)"
            : "Unidades (Año Anterior)",
          data: valuesPrev,
          borderColor: "#64748b",
          borderDash: [5, 5],
          borderWidth: 2,
          tension: 0.4,
          fill: false,
          pointBackgroundColor: "#0f172a",
          pointBorderColor: "#64748b",
          pointBorderWidth: 2,
          pointRadius: 3,
        },
        {
          label: "Tendencia (Año Actual)",
          data: trendValues,
          borderColor: "#f59e0b",
          borderDash: [8, 4],
          borderWidth: 2,
          tension: 0,
          fill: false,
          pointRadius: 0,
          pointHoverRadius: 0,
          spanGaps: true,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: {
        mode: "index",
        intersect: false,
      },
      plugins: {
        legend: {
          display: true,
          position: "top",
          labels: { color: "#f8fafc", usePointStyle: true },
        },
        tooltip: {
          callbacks: {
            label: function (context) {
              let label = context.dataset.label || "";
              if (label) {
                label += ": ";
              }
              if (context.parsed.y !== null) {
                label += isUSD
                  ? formatUSD(context.parsed.y)
                  : formatNum(context.parsed.y);
              }
              return label;
            },
          },
        },
      },
      scales: {
        y: {
          beginAtZero: true,
          grid: { color: "rgba(255, 255, 255, 0.05)" },
          ticks: { callback: (val) => (isUSD ? "$" + val / 1000 + "k" : val) },
        },
        x: {
          grid: { display: false },
          ticks: {
            color: function (context) {
              const label = labelsEvo[context.index];
              if (
                granularity === "day" &&
                label &&
                evoAgg[label] &&
                evoAgg[label].is_sunday
              ) {
                return "#ef4444";
              }
              return "#94a3b8";
            },
            font: function (context) {
              const label = labelsEvo[context.index];
              if (
                granularity === "day" &&
                label &&
                evoAgg[label] &&
                evoAgg[label].is_sunday
              ) {
                return { weight: "bold" };
              }
              return {};
            },
          },
        },
      },
    },
  });

  // Zonas
  const zonasCtx = document.getElementById("chartZonas").getContext("2d");
  if (charts.zonas) charts.zonas.destroy();

  // Extraer las zonas del año actual. Asumimos que las zonas principales existen en el actual
  const zonasLabels = Object.keys(data.zonas);
  const zonasValuesCurr = zonasLabels.map(
    (label) => data.zonas[label][metricType],
  );
  const zonasValuesPrev = zonasLabels.map((label) =>
    data.zonas_prev && data.zonas_prev[label]
      ? data.zonas_prev[label][metricType]
      : 0,
  );

  charts.zonas = new Chart(zonasCtx, {
    type: "bar",
    data: {
      labels: zonasLabels,
      datasets: [
        {
          type: "bar",
          label: isUSD ? "Venta USD (Año Actual)" : "Unidades (Año Actual)",
          data: zonasValuesCurr,
          backgroundColor: "#8b5cf6",
          borderRadius: 6,
          order: 2,
        },
        {
          type: "line",
          label: isUSD ? "Venta USD (Año Anterior)" : "Unidades (Año Anterior)",
          data: zonasValuesPrev,
          borderColor: "#f59e0b",
          borderWidth: 2,
          borderDash: [5, 5],
          fill: false,
          pointBackgroundColor: "#0f172a",
          pointBorderColor: "#f59e0b",
          pointBorderWidth: 2,
          pointRadius: 4,
          order: 1,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: {
        mode: "index",
        intersect: false,
      },
      plugins: {
        legend: {
          display: true,
          position: "top",
          labels: { color: "#f8fafc", usePointStyle: true },
        },
        tooltip: {
          callbacks: {
            label: function (context) {
              let label = context.dataset.label || "";
              if (label) {
                label += ": ";
              }
              if (context.parsed.y !== null) {
                label += isUSD
                  ? formatUSD(context.parsed.y)
                  : formatNum(context.parsed.y);
              }
              return label;
            },
          },
        },
      },
      scales: {
        y: {
          grid: { color: "rgba(255, 255, 255, 0.05)" },
          ticks: { callback: (val) => (isUSD ? "$" + val / 1000 + "k" : val) },
        },
        x: { grid: { display: false } },
      },
    },
  });

  // Donut de % participación por zona (usa los mismos valores del bar chart de zonas)
  renderPercentDoughnut(
    "zonasParticipacion",
    "chartZonasParticipacion",
    zonasLabels,
    zonasValuesCurr,
    isUSD,
  );

  // Donut de % participación por región
  if (data.regiones && document.getElementById("chartRegionesParticipacion")) {
    const regLabels = Object.keys(data.regiones);
    const regValues = regLabels.map((r) => data.regiones[r][metricType]);
    renderPercentDoughnut(
      "regionesParticipacion",
      "chartRegionesParticipacion",
      regLabels,
      regValues,
      isUSD,
    );
  }

  // Segmentos (donut con % participación)
  const segLabels = Object.keys(data.segmentos);
  const segValues = segLabels.map((label) => data.segmentos[label][metricType]);
  renderPercentDoughnut(
    "segmentos",
    "chartSegmentos",
    segLabels,
    segValues,
    isUSD,
  );
}

function renderZonas(zonasData, zonasPrevData) {
  const metricType = document.getElementById("metricToggle")
    ? document.getElementById("metricToggle").value
    : "usd";
  const isUSD = metricType === "usd";

  // 1. Chart detail (Bar + Line)
  const ctx = document.getElementById("chartZonasDetail");
  if (ctx) {
    if (charts.zonasDetail) charts.zonasDetail.destroy();

    const labels = Object.keys(zonasData);
    const valuesCurr = labels.map((label) => zonasData[label][metricType]);
    const valuesPrev = labels.map((label) =>
      zonasPrevData && zonasPrevData[label]
        ? zonasPrevData[label][metricType]
        : 0,
    );

    charts.zonasDetail = new Chart(ctx.getContext("2d"), {
      type: "bar",
      data: {
        labels: labels,
        datasets: [
          {
            type: "bar",
            label: isUSD ? "Venta USD (Año Actual)" : "Unidades (Año Actual)",
            data: valuesCurr,
            backgroundColor: "#8b5cf6", // Color morado como en la imagen
            borderRadius: 6,
            order: 2,
          },
          {
            type: "line",
            label: isUSD
              ? "Venta USD (Año Anterior)"
              : "Unidades (Año Anterior)",
            data: valuesPrev,
            borderColor: "#f59e0b",
            borderWidth: 2,
            borderDash: [5, 5],
            fill: false,
            pointBackgroundColor: "#0f172a",
            pointBorderColor: "#f59e0b",
            pointBorderWidth: 2,
            pointRadius: 4,
            order: 1,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
          mode: "index",
          intersect: false,
        },
        plugins: {
          legend: {
            display: true,
            position: "top",
            labels: { color: "#f8fafc", usePointStyle: true },
          },
          tooltip: {
            callbacks: {
              label: function (context) {
                let label = context.dataset.label || "";
                if (label) {
                  label += ": ";
                }
                if (context.parsed.y !== null) {
                  label += isUSD
                    ? formatUSD(context.parsed.y)
                    : formatNum(context.parsed.y);
                }
                return label;
              },
            },
          },
        },
        scales: {
          y: {
            grid: { color: "rgba(255, 255, 255, 0.05)" },
            ticks: { callback: (v) => (isUSD ? "$" + v / 1000 + "k" : v) },
          },
          x: { grid: { display: false } },
        },
      },
    });

    // 2. Donut de % participación por zona (vista detalle)
    renderPercentDoughnut(
      "zonasParticipacionDetail",
      "chartZonasParticipacion",
      labels,
      valuesCurr,
      isUSD,
    );
  }

  // 3. Table
  const tbody = document.querySelector("#tableZonas tbody");
  if (tbody) {
    tbody.innerHTML = "";

    // Sort alphabetically by zone name
    let sorted = Object.entries(zonasData).sort((a, b) =>
      a[0].localeCompare(b[0]),
    );

    sorted.forEach(([zona, data]) => {
      let metaCredito = data.meta_credito || 0;
      let metaContado = data.meta_contado || 0;
      let metaTotal = metaCredito + metaContado;
      let metaUnidades = data.meta_unidades || 0;

      let logroCredito =
        metaCredito > 0 ? ((data.credito || 0) / metaCredito) * 100 : 0;
      let logroContado =
        metaContado > 0 ? ((data.contado || 0) / metaContado) * 100 : 0;
      let logroTotal = metaTotal > 0 ? (data.usd / metaTotal) * 100 : 0;
      let logroUnidades =
        metaUnidades > 0 ? (data.unidades / metaUnidades) * 100 : 0;

      let getBadge = (val) =>
        `<span class="badge ${val >= 100 ? "yoy-positive" : "yoy-negative"}">${val.toFixed(2)}%</span>`;

      let tr = document.createElement("tr");
      tr.innerHTML = `
                <td><strong>${zona}</strong></td>
                <td>${formatUSD(metaCredito)}</td>
                <td>${formatUSD(data.credito || 0)}</td>
                <td>${getBadge(logroCredito)}</td>
                <td>${formatUSD(metaContado)}</td>
                <td>${formatUSD(data.contado || 0)}</td>
                <td>${getBadge(logroContado)}</td>
                <td>${formatUSD(metaTotal)}</td>
                <td><span class="highlight-hero">${formatUSD(data.usd)}</span></td>
                <td>${getBadge(logroTotal)}</td>
                <td>${formatNum(metaUnidades)}</td>
                <td>${formatNum(data.unidades)}</td>
                <td>${getBadge(logroUnidades)}</td>
            `;
      tbody.appendChild(tr);
    });
  }
}

function renderTiendas(tiendasData, diasRestantes) {
  const tbody = document.querySelector("#tableTiendas tbody");
  tbody.innerHTML = "";

  const dias = diasRestantes || 0;
  const getBadge = (val) =>
    `<span class="badge ${val >= 100 ? "yoy-positive" : "yoy-negative"}">${val.toFixed(1)}%</span>`;
  const getReqDiario = (metaUnid, vendidas) => {
    const faltante = Math.max(0, metaUnid - vendidas);
    if (dias <= 0 || faltante <= 0)
      return `<span class="badge yoy-positive">✓ Meta OK</span>`;
    const req = faltante / dias;
    const color = req <= 3 ? "yoy-positive" : req <= 6 ? "" : "yoy-negative";
    return `<span class="badge ${color}" title="${faltante} unid. en ${dias} días hábiles">${req.toFixed(1)}/día</span>`;
  };

  // Sort by venta total descending (ranking comercial)
  let sorted = Object.entries(tiendasData).sort(
    (a, b) => b[1].ventas - a[1].ventas,
  );

  sorted.forEach(([sucCode, data], i) => {
    let metaCredito = data.meta_credito || 0;
    let metaContado = data.meta_contado || 0;
    let metaTotal = metaCredito + metaContado;
    let metaUnidades = data.meta_unidades || 0;

    let logroCredito =
      metaCredito > 0 ? ((data.credito || 0) / metaCredito) * 100 : 0;
    let logroContado =
      metaContado > 0 ? ((data.contado || 0) / metaContado) * 100 : 0;
    let logroTotal = metaTotal > 0 ? (data.ventas / metaTotal) * 100 : 0;
    let logroUnidades =
      metaUnidades > 0 ? (data.unidades / metaUnidades) * 100 : 0;

    let tr = document.createElement("tr");
    tr.innerHTML = `
            <td style="color:#64748b;font-size:0.8rem;">${i + 1}</td>
            <td><strong>${data.nombre || sucCode}</strong></td>
            <td><span style="color:#64748b;font-size:0.8rem;">${data.zona}</span></td>
            <td>${formatUSD(metaCredito)}</td>
            <td>${formatUSD(data.credito || 0)}</td>
            <td>${getBadge(logroCredito)}</td>
            <td>${formatUSD(metaContado)}</td>
            <td>${formatUSD(data.contado || 0)}</td>
            <td>${getBadge(logroContado)}</td>
            <td>${formatUSD(metaTotal)}</td>
            <td><span class="highlight-hero">${formatUSD(data.ventas)}</span></td>
            <td>${getBadge(logroTotal)}</td>
            <td>${formatNum(metaUnidades)}</td>
            <td>${formatNum(data.unidades)}</td>
            <td>${getBadge(logroUnidades)}</td>
            <td>${getReqDiario(metaUnidades, data.unidades)}</td>
        `;
    tbody.appendChild(tr);
  });

  // Fila de totales al final
  const totales = sorted.reduce(
    (acc, [, d]) => {
      acc.credito += d.credito || 0;
      acc.contado += d.contado || 0;
      acc.ventas += d.ventas || 0;
      acc.unidades += d.unidades || 0;
      acc.metaCredito += d.meta_credito || 0;
      acc.metaContado += d.meta_contado || 0;
      acc.metaUnidades += d.meta_unidades || 0;
      return acc;
    },
    {
      credito: 0,
      contado: 0,
      ventas: 0,
      unidades: 0,
      metaCredito: 0,
      metaContado: 0,
      metaUnidades: 0,
    },
  );

  const metaTotal = totales.metaCredito + totales.metaContado;
  const lCredito =
    totales.metaCredito > 0 ? (totales.credito / totales.metaCredito) * 100 : 0;
  const lContado =
    totales.metaContado > 0 ? (totales.contado / totales.metaContado) * 100 : 0;
  const lTotal = metaTotal > 0 ? (totales.ventas / metaTotal) * 100 : 0;
  const lUnidades =
    totales.metaUnidades > 0
      ? (totales.unidades / totales.metaUnidades) * 100
      : 0;

  const tfooter = document.createElement("tr");
  tfooter.style.cssText =
    "border-top: 2px solid rgba(255,255,255,0.15); font-weight: 700; background: rgba(255,255,255,0.04);";
  tfooter.innerHTML = `
        <td colspan="3" style="color:#94a3b8;">TOTAL GENERAL</td>
        <td>${formatUSD(totales.metaCredito)}</td>
        <td>${formatUSD(totales.credito)}</td>
        <td>${getBadge(lCredito)}</td>
        <td>${formatUSD(totales.metaContado)}</td>
        <td>${formatUSD(totales.contado)}</td>
        <td>${getBadge(lContado)}</td>
        <td>${formatUSD(metaTotal)}</td>
        <td><span class="highlight-hero">${formatUSD(totales.ventas)}</span></td>
        <td>${getBadge(lTotal)}</td>
        <td>${formatNum(totales.metaUnidades)}</td>
        <td>${formatNum(totales.unidades)}</td>
        <td>${getBadge(lUnidades)}</td>
        <td>—</td>
    `;
  tbody.appendChild(tfooter);
}

function renderAsesores(asesoresData, diasRestantes) {
  const tbody = document.querySelector("#tableAsesores tbody");
  tbody.innerHTML = "";

  const dias = diasRestantes || 0;

  const getReqBadge = (req, faltante) => {
    if (faltante <= 0)
      return `<span class="badge yoy-positive">✓ Meta OK</span>`;
    if (dias <= 0) return `<span class="badge" style="color:#64748b">—</span>`;
    const color = req <= 2 ? "yoy-positive" : req <= 4 ? "" : "yoy-negative";
    return `<span class="badge ${color}" title="${faltante} unid. asignadas / ${dias} días">${req.toFixed(1)}/día</span>`;
  };

  // Sort: 1st by store name, 2nd by req_diario desc (higher burden = more important to track)
  let sorted = Object.entries(asesoresData).sort((a, b) => {
    const storeA = a[1].tienda || "";
    const storeB = b[1].tienda || "";
    if (storeA !== storeB) return storeA.localeCompare(storeB);
    return (b[1].req_diario || 0) - (a[1].req_diario || 0);
  });

  let lastStore = null;
  let rowNum = 0;

  sorted.forEach(([codigo, data]) => {
    rowNum++;
    const isNewStore = data.tienda !== lastStore;
    lastStore = data.tienda;

    const req = data.req_diario || 0;
    const faltante = data.faltante_asignado || 0;
    const prop = data.proporcion || 0;
    const u3m = data.unidades_3m || 0;

    let tr = document.createElement("tr");
    if (isNewStore) {
      tr.style.borderTop = "2px solid rgba(255,255,255,0.12)";
    }
    tr.innerHTML = `
            <td style="color:#64748b;font-size:0.8rem;">${rowNum}</td>
            <td>
                <span style="font-weight:700;display:block;">${data.nombre || codigo}</span>
                <span style="color:#64748b;font-size:0.75rem;">${codigo}</span>
            </td>
            <td style="font-size:0.85rem;">${data.tienda || "—"}</td>
            <td><span style="color:#64748b;font-size:0.8rem;">${data.zona || "—"}</span></td>
            <td><span style="color:#3b82f6;font-weight:600;">${formatUSD(data.ventas)}</span></td>
            <td>${formatNum(data.unidades)}</td>
            <td style="color:#94a3b8;">${formatNum(u3m)}</td>
            <td>
                <div style="display:flex;align-items:center;gap:6px;">
                    <div style="flex:1;height:6px;border-radius:3px;background:rgba(255,255,255,0.08);">
                        <div style="height:100%;border-radius:3px;background:#3b82f6;width:${Math.min(prop, 100)}%;"></div>
                    </div>
                    <span style="font-size:0.8rem;white-space:nowrap;">${prop.toFixed(1)}%</span>
                </div>
            </td>
            <td>${faltante > 0 ? formatNum(faltante) : '<span class="badge yoy-positive">✓</span>'}</td>
            <td>${getReqBadge(req, faltante)}</td>
        `;
    tbody.appendChild(tr);
  });
}

// ─── Exportar tabla de Tiendas a Excel ───────────────────────────────────────
function exportTiendasToExcel() {
  if (!window.currentData || !window.currentData.tiendas) {
    alert("No hay datos cargados para exportar.");
    return;
  }

  const tiendas = window.currentData.tiendas;
  const diasRestantes = window.currentData.diasRestantes || 0;

  // Ordenar igual que la tabla: por venta total descendente
  const sorted = Object.entries(tiendas).sort((a, b) => b[1].ventas - a[1].ventas);

  const headers = [
    "#", "Tienda", "Zona",
    "Meta Crédito", "Venta Crédito", "% Crédito",
    "Meta Contado", "Venta Contado", "% Contado",
    "Meta Total", "Venta Total", "% General",
    "Meta Unidades", "Unidades Mes", "% Unidades",
    "Req. Diario (Unid.)"
  ];

  const rows = sorted.map(([, d], i) => {
    const metaCred  = d.meta_credito  || 0;
    const metaCont  = d.meta_contado  || 0;
    const metaTotal = metaCred + metaCont;
    const metaUnid  = d.meta_unidades || 0;
    const faltante  = Math.max(0, metaUnid - (d.unidades || 0));
    const reqDiario = diasRestantes > 0 && faltante > 0
      ? parseFloat((faltante / diasRestantes).toFixed(1))
      : 0;

    return [
      i + 1,
      d.nombre || "",
      d.zona   || "",
      metaCred,
      d.credito  || 0,
      metaCred  > 0 ? parseFloat(((d.credito  || 0) / metaCred  * 100).toFixed(1)) : 0,
      metaCont,
      d.contado  || 0,
      metaCont  > 0 ? parseFloat(((d.contado  || 0) / metaCont  * 100).toFixed(1)) : 0,
      metaTotal,
      d.ventas   || 0,
      metaTotal > 0 ? parseFloat(((d.ventas   || 0) / metaTotal * 100).toFixed(1)) : 0,
      metaUnid,
      d.unidades || 0,
      metaUnid  > 0 ? parseFloat(((d.unidades || 0) / metaUnid  * 100).toFixed(1)) : 0,
      reqDiario
    ];
  });

  // Fila TOTAL GENERAL
  const tot = sorted.reduce((acc, [, d]) => {
    acc.credito  += d.credito  || 0;
    acc.contado  += d.contado  || 0;
    acc.ventas   += d.ventas   || 0;
    acc.unidades += d.unidades || 0;
    acc.metaCred += d.meta_credito  || 0;
    acc.metaCont += d.meta_contado  || 0;
    acc.metaUnid += d.meta_unidades || 0;
    return acc;
  }, { credito:0, contado:0, ventas:0, unidades:0, metaCred:0, metaCont:0, metaUnid:0 });
  const totMeta = tot.metaCred + tot.metaCont;
  rows.push([
    "", "TOTAL GENERAL", "",
    tot.metaCred,
    tot.credito,
    tot.metaCred > 0 ? parseFloat((tot.credito  / tot.metaCred  * 100).toFixed(1)) : 0,
    tot.metaCont,
    tot.contado,
    tot.metaCont > 0 ? parseFloat((tot.contado  / tot.metaCont  * 100).toFixed(1)) : 0,
    totMeta,
    tot.ventas,
    totMeta      > 0 ? parseFloat((tot.ventas    / totMeta       * 100).toFixed(1)) : 0,
    tot.metaUnid,
    tot.unidades,
    tot.metaUnid > 0 ? parseFloat((tot.unidades / tot.metaUnid  * 100).toFixed(1)) : 0,
    ""
  ]);

  // Construir hoja
  const wsData = [headers, ...rows];
  const wb = XLSX.utils.book_new();
  const ws = XLSX.utils.aoa_to_sheet(wsData);

  // Anchos de columna
  ws["!cols"] = [
    { wch: 4 },  // #
    { wch: 38 }, // Tienda
    { wch: 12 }, // Zona
    { wch: 14 }, { wch: 14 }, { wch: 10 }, // Crédito
    { wch: 14 }, { wch: 14 }, { wch: 10 }, // Contado
    { wch: 14 }, { wch: 14 }, { wch: 10 }, // Total
    { wch: 13 }, { wch: 13 }, { wch: 10 }, // Unidades
    { wch: 16 }  // Req. Diario
  ];

  XLSX.utils.book_append_sheet(wb, ws, "Tiendas");

  // Nombre del archivo con fecha
  const today = new Date();
  const dd   = String(today.getDate()).padStart(2, "0");
  const mm   = String(today.getMonth() + 1).padStart(2, "0");
  const yyyy = today.getFullYear();
  XLSX.writeFile(wb, `Tiendas_${yyyy}${mm}${dd}.xlsx`);
}

// ─── Exportar tabla de Asesores a Excel ──────────────────────────────────────
function exportAsesorestoExcel() {
  if (!window.currentData || !window.currentData.asesores) {
    alert("No hay datos cargados para exportar.");
    return;
  }

  const asesores = window.currentData.asesores;
  const diasRestantes = window.currentData.diasRestantes || 0;

  // Ordenar por tienda, luego por unidades desc (igual que la tabla)
  const sorted = Object.entries(asesores).sort((a, b) => {
    const tA = a[1].tienda || "";
    const tB = b[1].tienda || "";
    if (tA !== tB) return tA.localeCompare(tB);
    return (b[1].unidades || 0) - (a[1].unidades || 0);
  });

  const headers = [
    "#", "Vendedor", "Código", "Tienda", "Zona",
    "Venta (USD)", "Unidades Mes", "Unidades 3M",
    "% Carga Tienda", "Unid. Asignadas", "Req. Diario (Unid.)"
  ];

  const rows = sorted.map(([codigo, d], i) => {
    const faltante = d.faltante_asignado || 0;
    const req = diasRestantes > 0 && faltante > 0
      ? parseFloat((faltante / diasRestantes).toFixed(1))
      : (d.req_diario || 0);

    return [
      i + 1,
      d.nombre   || "",
      codigo,
      d.tienda   || "",
      d.zona     || "",
      parseFloat((d.ventas   || 0).toFixed(2)),
      d.unidades || 0,
      d.unidades_3m || 0,
      parseFloat((d.proporcion || 0).toFixed(1)),
      parseFloat(faltante.toFixed(1)),
      req
    ];
  });

  const wsData = [headers, ...rows];
  const wb = XLSX.utils.book_new();
  const ws = XLSX.utils.aoa_to_sheet(wsData);

  ws["!cols"] = [
    { wch: 4 },  // #
    { wch: 30 }, // Vendedor
    { wch: 10 }, // Código
    { wch: 35 }, // Tienda
    { wch: 12 }, // Zona
    { wch: 14 }, // Venta USD
    { wch: 13 }, // Unidades Mes
    { wch: 12 }, // Unidades 3M
    { wch: 14 }, // % Carga
    { wch: 14 }, // Unid. Asignadas
    { wch: 16 }  // Req. Diario
  ];

  XLSX.utils.book_append_sheet(wb, ws, "Asesores");

  const today = new Date();
  const dd   = String(today.getDate()).padStart(2, "0");
  const mm   = String(today.getMonth() + 1).padStart(2, "0");
  const yyyy = today.getFullYear();
  XLSX.writeFile(wb, `Asesores_${yyyy}${mm}${dd}.xlsx`);
}
