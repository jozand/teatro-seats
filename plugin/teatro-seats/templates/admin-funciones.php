<?php
global $wpdb;
$msg = '';

if (isset($_POST['accion'])) {
    check_admin_referer('teatro_admin');
    if ($_POST['accion'] === 'crear') {
        $wpdb->insert("{$wpdb->prefix}teatro_funciones", [
            'nombre'      => sanitize_text_field($_POST['nombre']),
            'fecha'       => sanitize_text_field($_POST['fecha']),
            'descripcion' => sanitize_textarea_field($_POST['descripcion']),
            'activa'      => 1,
        ]);
        $funcion_id = $wpdb->insert_id;

        // Crear zonas
        $zonas_nombres = $_POST['zona_nombre'] ?? [];
        $zonas_colores = $_POST['zona_color'] ?? [];
        $zonas_precios = $_POST['zona_precio'] ?? [];
        $zonas_filas   = $_POST['zona_filas'] ?? [];
        $zonas_asientos= $_POST['zona_asientos'] ?? [];
        $letras = ['A','B','C','D','E','F','G','H','I','J'];

        foreach ($zonas_nombres as $i => $znombre) {
            if (empty($znombre)) continue;
            $filas_count  = max(1, intval($zonas_filas[$i] ?? 1));
            $asientos_num = max(1, intval($zonas_asientos[$i] ?? 10));
            $wpdb->insert("{$wpdb->prefix}teatro_zonas", [
                'funcion_id'        => $funcion_id,
                'nombre'            => sanitize_text_field($znombre),
                'color'             => sanitize_hex_color($zonas_colores[$i] ?? '#378ADD'),
                'precio'            => floatval($zonas_precios[$i] ?? 0),
                'filas'             => $filas_count,
                'asientos_por_fila' => $asientos_num,
            ]);
            $zona_id = $wpdb->insert_id;
            for ($f = 0; $f < $filas_count; $f++) {
                for ($a = 1; $a <= $asientos_num; $a++) {
                    $wpdb->insert("{$wpdb->prefix}teatro_asientos", [
                        'zona_id'    => $zona_id,
                        'funcion_id' => $funcion_id,
                        'fila'       => $letras[$f] ?? chr(65 + $f),
                        'numero'     => $a,
                        'estado'     => 'disponible',
                    ]);
                }
            }
        }
        $msg = '<div class="notice notice-success"><p>Función creada correctamente.</p></div>';
    }
    if ($_POST['accion'] === 'eliminar') {
        $id = intval($_POST['funcion_id']);
        $wpdb->delete("{$wpdb->prefix}teatro_funciones",     ['id' => $id]);
        $wpdb->delete("{$wpdb->prefix}teatro_zonas",         ['funcion_id' => $id]);
        $wpdb->delete("{$wpdb->prefix}teatro_asientos",      ['funcion_id' => $id]);
        $wpdb->delete("{$wpdb->prefix}teatro_reservas",      ['funcion_id' => $id]);
        $wpdb->delete("{$wpdb->prefix}teatro_bloqueos_temp", ['funcion_id' => $id]);
        $msg = '<div class="notice notice-warning"><p>Función eliminada.</p></div>';
    }
}

$funciones = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}teatro_funciones ORDER BY fecha DESC");
?>
<div class="wrap" style="font-family:'DM Sans',sans-serif;">
  <h1 style="font-size:1.6rem;margin-bottom:1.5rem;">🎭 Teatro Seats — Funciones</h1>
  <?= $msg ?>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:2rem;align-items:start;">

    <!-- Crear función -->
    <div style="background:#1a1a24;border:1px solid rgba(255,255,255,0.08);border-radius:10px;padding:1.5rem;">
      <h2 style="font-size:1.1rem;color:#c9a84c;margin-top:0;">Nueva función</h2>
      <form method="post">
        <?php wp_nonce_field('teatro_admin'); ?>
        <input type="hidden" name="accion" value="crear">
        <table class="form-table" style="background:transparent;">
          <tr>
            <th><label>Nombre</label></th>
            <td><input type="text" name="nombre" class="regular-text" required placeholder="La Traviata — G. Verdi"></td>
          </tr>
          <tr>
            <th><label>Fecha y hora</label></th>
            <td><input type="datetime-local" name="fecha" required></td>
          </tr>
          <tr>
            <th><label>Descripción</label></th>
            <td><textarea name="descripcion" rows="2" class="regular-text"></textarea></td>
          </tr>
        </table>

        <h3 style="color:#c9a84c;font-size:1rem;margin:1.25rem 0 0.75rem;">Zonas</h3>
        <div id="zonas-container">
          <div class="zona-row" style="display:grid;grid-template-columns:1.5fr 80px 90px 60px 70px;gap:8px;margin-bottom:8px;font-size:0.8rem;color:#7a7870;">
            <span>Nombre</span><span>Color</span><span>Precio (Q)</span><span>Filas</span><span>Asientos</span>
          </div>
          <?php
          $zonas_default = [
            ['Platea',   '#1D9E75', 250, 6, 12],
            ['Balcón 1', '#378ADD', 180, 3, 10],
            ['Balcón 2', '#7F77DD', 120, 3, 10],
            ['Galería',  '#D85A30',  80, 2, 14],
          ];
          foreach ($zonas_default as $zd): ?>
          <div class="zona-row" style="display:grid;grid-template-columns:1.5fr 80px 90px 60px 70px;gap:8px;margin-bottom:6px;">
            <input type="text"   name="zona_nombre[]"    value="<?= esc_attr($zd[0]) ?>" class="regular-text" style="width:100%;font-size:0.875rem;">
            <input type="color"  name="zona_color[]"     value="<?= esc_attr($zd[1]) ?>" style="width:100%;height:34px;border-radius:4px;">
            <input type="number" name="zona_precio[]"    value="<?= esc_attr($zd[2]) ?>" min="0" step="0.01" style="width:100%;font-size:0.875rem;">
            <input type="number" name="zona_filas[]"     value="<?= esc_attr($zd[3]) ?>" min="1" max="10"   style="width:100%;font-size:0.875rem;">
            <input type="number" name="zona_asientos[]"  value="<?= esc_attr($zd[4]) ?>" min="1" max="30"   style="width:100%;font-size:0.875rem;">
          </div>
          <?php endforeach; ?>
        </div>
        <button type="button" id="add-zona" style="font-size:0.8rem;color:#c9a84c;background:none;border:1px dashed rgba(201,168,76,0.3);padding:0.35rem 0.75rem;border-radius:6px;cursor:pointer;margin-top:0.5rem;">+ Agregar zona</button>

        <p><button type="submit" class="button button-primary">Crear función</button></p>
      </form>
    </div>

    <!-- Lista funciones -->
    <div>
      <h2 style="font-size:1.1rem;color:#c9a84c;margin-top:0;">Funciones existentes</h2>
      <?php if (empty($funciones)): ?>
        <p style="color:#7a7870;">No hay funciones aún.</p>
      <?php else: foreach ($funciones as $f):
        $total_asientos  = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}teatro_asientos WHERE funcion_id=%d", $f->id));
        $total_ocupados  = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}teatro_asientos WHERE funcion_id=%d AND estado='ocupado'", $f->id));
        $pct = $total_asientos ? round($total_ocupados / $total_asientos * 100) : 0;
      ?>
      <div style="background:#1a1a24;border:1px solid rgba(255,255,255,0.08);border-radius:8px;padding:1rem 1.25rem;margin-bottom:0.75rem;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;">
          <div>
            <strong style="color:#e8e6e0;"><?= esc_html($f->nombre) ?></strong><br>
            <small style="color:#7a7870;"><?= esc_html(date('d/m/Y H:i', strtotime($f->fecha))) ?></small>
          </div>
          <div style="text-align:right;">
            <div style="color:#c9a84c;font-size:0.85rem;"><?= $total_ocupados ?>/<?= $total_asientos ?> vendidos</div>
            <div style="background:rgba(255,255,255,0.1);border-radius:4px;height:6px;width:100px;margin:4px 0 0 auto;">
              <div style="background:#c9a84c;height:6px;border-radius:4px;width:<?= $pct ?>%;"></div>
            </div>
          </div>
        </div>
        <form method="post" style="margin-top:0.75rem;display:inline;" onsubmit="return confirm('¿Eliminar esta función y todos sus datos?')">
          <?php wp_nonce_field('teatro_admin'); ?>
          <input type="hidden" name="accion" value="eliminar">
          <input type="hidden" name="funcion_id" value="<?= esc_attr($f->id) ?>">
          <button type="submit" class="button button-small" style="color:#e74c3c;border-color:#e74c3c;">Eliminar</button>
        </form>
      </div>
      <?php endforeach; endif; ?>
    </div>

  </div>
</div>

<script>
document.getElementById('add-zona').addEventListener('click', function() {
  const row = document.createElement('div');
  row.className = 'zona-row';
  row.style.cssText = 'display:grid;grid-template-columns:1.5fr 80px 90px 60px 70px;gap:8px;margin-bottom:6px;';
  row.innerHTML = `
    <input type="text"   name="zona_nombre[]"   placeholder="Nombre" class="regular-text" style="width:100%;font-size:0.875rem;">
    <input type="color"  name="zona_color[]"    value="#888888" style="width:100%;height:34px;border-radius:4px;">
    <input type="number" name="zona_precio[]"   placeholder="0" min="0" step="0.01" style="width:100%;font-size:0.875rem;">
    <input type="number" name="zona_filas[]"    placeholder="1" min="1" max="10"    style="width:100%;font-size:0.875rem;">
    <input type="number" name="zona_asientos[]" placeholder="10" min="1" max="30"  style="width:100%;font-size:0.875rem;">
  `;
  document.getElementById('zonas-container').appendChild(row);
});
</script>
