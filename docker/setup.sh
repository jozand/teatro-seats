#!/bin/bash
set -e

echo "=== Teatro WP Setup ==="
cd /var/www/html

# 1. Esperar wp-config.php
echo "Esperando wp-config.php..."
until [ -f /var/www/html/wp-config.php ]; do
  echo "  wp-config.php no existe aún, esperando 5s..."
  sleep 5
done
echo "wp-config.php listo."

# 2. Esperar MySQL
echo "Esperando MySQL..."
until wp db check --allow-root 2>/dev/null; do
  echo "  MySQL no responde, esperando 5s..."
  sleep 5
done
echo "MySQL listo."

# 3. Instalar WordPress
if ! wp core is-installed --allow-root 2>/dev/null; then
  echo "Instalando WordPress..."
  wp core install \
    --url="http://localhost:8080" \
    --title="Teatro Municipal" \
    --admin_user="admin" \
    --admin_password="admin123" \
    --admin_email="admin@teatro.local" \
    --skip-email \
    --allow-root
  echo "WordPress instalado."
else
  echo "WordPress ya instalado."
fi

# 4. Activar tema y plugin
wp theme activate teatro-theme --allow-root 2>/dev/null || echo "Usando tema default."
wp plugin activate teatro-seats --allow-root

# 5. Crear tablas
wp eval 'teatro_crear_tablas(); echo "Tablas OK\n";' --allow-root

# 6. Crear páginas
wp post delete 2 --force --allow-root 2>/dev/null || true

INICIO_ID=$(wp post create \
  --post_type=page --post_title="Inicio" \
  --post_content='[teatro_inicio]' \
  --post_status=publish --porcelain --allow-root 2>/dev/null || echo "")

wp post create \
  --post_type=page --post_title="Mapa de Asientos" \
  --post_content='[teatro_mapa]' \
  --post_status=publish --allow-root 2>/dev/null || true

if [ -n "$INICIO_ID" ]; then
  wp option update show_on_front page --allow-root
  wp option update page_on_front "$INICIO_ID" --allow-root
fi

# 7. Demo data
wp eval '
global $wpdb;
if ($wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}teatro_funciones") > 0) {
  echo "Demo ya existe.\n"; return;
}
$wpdb->insert($wpdb->prefix."teatro_funciones", [
  "nombre"=>"La Traviata — Giuseppe Verdi",
  "fecha"=>"2025-08-15 20:00:00",
  "descripcion"=>"Ópera en tres actos. Orquesta Sinfónica Nacional.",
  "activa"=>1,
]);
$fid = $wpdb->insert_id;
$zonas=[["Platea","#1D9E75",250,6,12],["Balcón 1","#378ADD",180,3,10],["Balcón 2","#7F77DD",120,3,10],["Galería","#D85A30",80,2,14]];
$letras=["A","B","C","D","E","F","G","H"];
foreach($zonas as $z){
  $wpdb->insert($wpdb->prefix."teatro_zonas",["funcion_id"=>$fid,"nombre"=>$z[0],"color"=>$z[1],"precio"=>$z[2],"filas"=>$z[3],"asientos_por_fila"=>$z[4]]);
  $zid=$wpdb->insert_id;
  for($f=0;$f<$z[3];$f++){
    for($a=1;$a<=$z[4];$a++){
      $wpdb->insert($wpdb->prefix."teatro_asientos",["zona_id"=>$zid,"funcion_id"=>$fid,"fila"=>$letras[$f],"numero"=>$a,"estado"=>(rand(1,10)<=2?"ocupado":"disponible")]);
    }
  }
}
echo "Demo OK, funcion_id=$fid\n";
' --allow-root

wp rewrite flush --allow-root 2>/dev/null || true

echo ""
echo "=============================================="
echo "  Teatro WP listo!"
echo "  Sitio:  http://localhost:8080"
echo "  Admin:  http://localhost:8080/wp-admin"
echo "  User:   admin  |  Pass: admin123"
echo "=============================================="
