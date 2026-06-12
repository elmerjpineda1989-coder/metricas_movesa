<?php
/**
 * Vista: Mundial Movesa — Taqueada Mundialista Junio 2026
 * Embebe taqueada_mundial.php en un iframe sin filtros de encabezado
 */
?>
<style>
/* Ocultar el topbar de filtros solo en esta vista */
.topbar { display: none !important; }
.content-area { padding: 0 !important; }
.main-content { overflow: hidden; }

.mundo-wrap {
    width: 100%;
    height: calc(100vh - 56px); /* altura total menos el sidebar header */
}
.mundo-wrap iframe {
    width: 100%;
    height: 100%;
    border: none;
    display: block;
    background: #0a0a0a;
}
</style>

<div class="mundo-wrap">
    <iframe
        src="/metricas/taqueada_mundial.php"
        title="Mundial Movesa — Taqueada Mundialista 2026"
        allowfullscreen
    ></iframe>
</div>
