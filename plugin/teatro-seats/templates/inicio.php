<?php
$mapa_page = get_page_by_title('Mapa de Asientos');
$mapa_url  = $mapa_page ? get_permalink($mapa_page->ID) : '#';
?>
<div class="teatro-inicio">
  <h2>Próximas funciones</h2>
  <p class="subtitulo">Selecciona una función para elegir tus asientos</p>

  <?php if (empty($funciones)): ?>
    <p style="color:#7a7870;">No hay funciones disponibles por el momento.</p>
  <?php else: ?>
    <div class="teatro-funciones-grid">
      <?php foreach ($funciones as $f):
        $fecha_fmt = date('j \d\e F, Y — H:i', strtotime($f->fecha));
        $url = add_query_arg('funcion_id', $f->id, $mapa_url);
      ?>
        <a class="teatro-funcion-card" href="<?= esc_url($url) ?>">
          <div class="card-fecha"><?= esc_html($fecha_fmt) ?></div>
          <div class="card-nombre"><?= esc_html($f->nombre) ?></div>
          <?php if ($f->descripcion): ?>
            <div class="card-desc"><?= esc_html($f->descripcion) ?></div>
          <?php endif; ?>
          <div class="card-btn">Ver asientos →</div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
