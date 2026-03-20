<?php
global $wpdb;
$funcion_id = intval($_GET['funcion_id'] ?? 0);
$funciones  = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}teatro_funciones ORDER BY fecha DESC");

$query = "SELECT r.*, a.fila, a.numero, z.nombre AS zona, z.color, z.precio, f.nombre AS funcion_nombre
          FROM {$wpdb->prefix}teatro_reservas r
          JOIN {$wpdb->prefix}teatro_asientos a ON a.id = r.asiento_id
          JOIN {$wpdb->prefix}teatro_zonas z    ON z.id = a.zona_id
          JOIN {$wpdb->prefix}teatro_funciones f ON f.id = r.funcion_id";
if ($funcion_id) $query .= $wpdb->prepare(" WHERE r.funcion_id = %d", $funcion_id);
$query .= " ORDER BY r.fecha DESC";

$reservas = $wpdb->get_results($query);
$total_ingresos = array_sum(array_column($reservas, 'precio'));
?>
<div class="wrap">
  <h1>🎟 Reservas</h1>

  <div style="display:flex;gap:1rem;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;">
    <form method="get">
      <input type="hidden" name="page" value="teatro-reservas">
      <select name="funcion_id" onchange="this.form.submit()" style="font-size:0.875rem;">
        <option value="">— Todas las funciones —</option>
        <?php foreach ($funciones as $f): ?>
          <option value="<?= $f->id ?>" <?= selected($f->id, $funcion_id, false) ?>><?= esc_html($f->nombre) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
    <strong style="color:#c9a84c;">
      <?= count($reservas) ?> reservas · Total: Q <?= number_format($total_ingresos, 2) ?>
    </strong>
  </div>

  <?php if (empty($reservas)): ?>
    <p style="color:#7a7870;">No hay reservas registradas.</p>
  <?php else: ?>
  <table class="wp-list-table widefat fixed striped">
    <thead>
      <tr>
        <th>#</th><th>Función</th><th>Zona</th><th>Asiento</th>
        <th>Nombre</th><th>Email</th><th>Precio</th><th>Fecha</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($reservas as $r): ?>
      <tr>
        <td><?= $r->id ?></td>
        <td><?= esc_html($r->funcion_nombre) ?></td>
        <td><span style="display:inline-block;width:10px;height:10px;background:<?= esc_attr($r->color) ?>;border-radius:50%;margin-right:5px;"></span><?= esc_html($r->zona) ?></td>
        <td>Fila <?= esc_html($r->fila) ?> · <?= esc_html($r->numero) ?></td>
        <td><?= esc_html($r->nombre) ?></td>
        <td><?= esc_html($r->email) ?></td>
        <td>Q <?= number_format($r->precio, 2) ?></td>
        <td><?= esc_html(date('d/m/Y H:i', strtotime($r->fecha))) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>
