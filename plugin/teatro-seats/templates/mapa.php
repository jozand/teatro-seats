<?php
global $wpdb;
$funciones = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}teatro_funciones WHERE activa=1 ORDER BY fecha ASC");
if (empty($funciones)) {
    echo '<p style="color:#7a7870;padding:2rem;">No hay funciones activas.</p>';
    return;
}
$funcion_sel = $funciones[0];
?>
<div class="teatro-wrap">

  <div class="teatro-selector">
    <label for="teatro-funcion-select">Función:</label>
    <select id="teatro-funcion-select">
      <?php foreach ($funciones as $f): ?>
        <option value="<?= esc_attr($f->id) ?>">
          <?= esc_html($f->nombre) ?> — <?= esc_html(date('d/m/Y H:i', strtotime($f->fecha))) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="teatro-funcion-header">
    <div>
      <h1 id="teatro-funcion-nombre"><?= esc_html($funcion_sel->nombre) ?></h1>
      <div class="fecha" id="teatro-funcion-fecha"><?= esc_html(date('l j \d\e F, Y — H:i', strtotime($funcion_sel->fecha))) ?></div>
    </div>
  </div>

  <div class="teatro-layout">

    <!-- Mapa -->
    <div class="teatro-mapa-container">
      <div id="teatro-mapa"></div>
    </div>

    <!-- Panel de reserva -->
    <div class="teatro-panel">
      <div class="teatro-panel-header">
        <h3>Tu selección</h3>
        <p>Los asientos se reservan por 5 minutos</p>
      </div>

      <div class="teatro-seleccion-lista" id="teatro-seleccion-lista">
        <div class="teatro-seleccion-vacia">Haz clic en un asiento para seleccionarlo</div>
      </div>

      <div class="teatro-total">
        <span class="label">Total</span>
        <span class="monto" id="teatro-total-monto">Q 0.00</span>
      </div>

      <div class="teatro-form">
        <div class="campo">
          <label>Nombre completo</label>
          <input type="text" id="teatro-nombre" placeholder="Tu nombre">
        </div>
        <div class="campo">
          <label>Correo electrónico</label>
          <input type="email" id="teatro-email" placeholder="tu@correo.com">
        </div>
        <button class="teatro-btn-confirmar" id="teatro-btn-confirmar" disabled>
          Confirmar reserva
        </button>
      </div>
    </div>

  </div>

  <div class="teatro-leyenda">
    <div class="teatro-leyenda-item"><div class="teatro-leyenda-dot disponible"></div> Disponible</div>
    <div class="teatro-leyenda-item"><div class="teatro-leyenda-dot seleccionado"></div> Seleccionado</div>
    <div class="teatro-leyenda-item"><div class="teatro-leyenda-dot ocupado"></div> Ocupado</div>
  </div>

</div>
