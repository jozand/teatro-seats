<?php
/**
 * Plugin Name: Teatro Seats
 * Description: Sistema de gestión de asientos para teatro
 * Version: 1.0.0
 * Author: Teatro Municipal
 */

if (!defined('ABSPATH')) exit;

define('TEATRO_VERSION', '1.0.0');
define('TEATRO_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('TEATRO_PLUGIN_URL', plugin_dir_url(__FILE__));

// ── Activación: crear tablas ──────────────────────────────────────────────────
register_activation_hook(__FILE__, 'teatro_crear_tablas');

function teatro_crear_tablas() {
    global $wpdb;
    $charset = $wpdb->get_charset_collate();

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    dbDelta("CREATE TABLE IF NOT EXISTS {$wpdb->prefix}teatro_funciones (
        id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nombre        VARCHAR(255) NOT NULL,
        fecha         DATETIME NOT NULL,
        descripcion   TEXT,
        imagen_url    VARCHAR(500),
        activa        TINYINT(1) DEFAULT 1,
        creado_en     DATETIME DEFAULT CURRENT_TIMESTAMP
    ) $charset;");

    dbDelta("CREATE TABLE IF NOT EXISTS {$wpdb->prefix}teatro_zonas (
        id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        funcion_id          BIGINT UNSIGNED NOT NULL,
        nombre              VARCHAR(100) NOT NULL,
        color               VARCHAR(20) DEFAULT '#378ADD',
        precio              DECIMAL(10,2) NOT NULL DEFAULT 0,
        filas               INT NOT NULL DEFAULT 1,
        asientos_por_fila   INT NOT NULL DEFAULT 10,
        creado_en           DATETIME DEFAULT CURRENT_TIMESTAMP
    ) $charset;");

    dbDelta("CREATE TABLE IF NOT EXISTS {$wpdb->prefix}teatro_asientos (
        id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        zona_id     BIGINT UNSIGNED NOT NULL,
        funcion_id  BIGINT UNSIGNED NOT NULL,
        fila        VARCHAR(5) NOT NULL,
        numero      INT NOT NULL,
        estado      ENUM('disponible','bloqueado','ocupado') DEFAULT 'disponible',
        UNIQUE KEY asiento_unico (zona_id, funcion_id, fila, numero)
    ) $charset;");

    dbDelta("CREATE TABLE IF NOT EXISTS {$wpdb->prefix}teatro_bloqueos_temp (
        id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        asiento_id  BIGINT UNSIGNED NOT NULL,
        funcion_id  BIGINT UNSIGNED NOT NULL,
        session_id  VARCHAR(100) NOT NULL,
        expira_en   DATETIME NOT NULL,
        UNIQUE KEY bloqueo_unico (asiento_id, funcion_id)
    ) $charset;");

    dbDelta("CREATE TABLE IF NOT EXISTS {$wpdb->prefix}teatro_reservas (
        id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        asiento_id  BIGINT UNSIGNED NOT NULL,
        funcion_id  BIGINT UNSIGNED NOT NULL,
        user_id     BIGINT UNSIGNED,
        nombre      VARCHAR(200),
        email       VARCHAR(200),
        fecha       DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY reserva_unica (asiento_id, funcion_id)
    ) $charset;");
}

// Asegurar tablas si ya está activado
add_action('init', function() {
    global $wpdb;
    if (!$wpdb->get_var("SHOW TABLES LIKE '{$wpdb->prefix}teatro_funciones'")) {
        teatro_crear_tablas();
    }
});

// ── Encolar assets ────────────────────────────────────────────────────────────
add_action('wp_enqueue_scripts', function() {
    wp_enqueue_style('teatro-style', TEATRO_PLUGIN_URL . 'assets/teatro.css', [], TEATRO_VERSION);
    wp_enqueue_script('teatro-script', TEATRO_PLUGIN_URL . 'assets/teatro.js', ['jquery'], TEATRO_VERSION, true);
    wp_localize_script('teatro-script', 'teatroAjax', [
        'ajax_url'   => admin_url('admin-ajax.php'),
        'nonce'      => wp_create_nonce('teatro_nonce'),
        'session_id' => session_id() ?: uniqid('s_', true),
    ]);
});

// ── Admin assets ──────────────────────────────────────────────────────────────
add_action('admin_enqueue_scripts', function($hook) {
    if (strpos($hook, 'teatro') === false) return;
    wp_enqueue_style('teatro-admin-style', TEATRO_PLUGIN_URL . 'assets/admin.css', [], TEATRO_VERSION);
});

// ── Shortcodes ────────────────────────────────────────────────────────────────
add_shortcode('teatro_mapa', 'teatro_shortcode_mapa');
add_shortcode('teatro_inicio', 'teatro_shortcode_inicio');

function teatro_shortcode_mapa($atts) {
    global $wpdb;
    $atts = shortcode_atts(['funcion_id' => 0], $atts);

    $funciones = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}teatro_funciones WHERE activa=1 ORDER BY fecha ASC");
    if (empty($funciones)) return '<p class="teatro-aviso">No hay funciones disponibles.</p>';

    $funcion_sel = $atts['funcion_id'] ? $atts['funcion_id'] : $funciones[0]->id;

    ob_start();
    include TEATRO_PLUGIN_DIR . 'templates/mapa.php';
    return ob_get_clean();
}

function teatro_shortcode_inicio($atts) {
    global $wpdb;
    $funciones = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}teatro_funciones WHERE activa=1 ORDER BY fecha ASC LIMIT 6");
    ob_start();
    include TEATRO_PLUGIN_DIR . 'templates/inicio.php';
    return ob_get_clean();
}

// ── AJAX: obtener asientos ────────────────────────────────────────────────────
add_action('wp_ajax_teatro_get_asientos',        'teatro_ajax_get_asientos');
add_action('wp_ajax_nopriv_teatro_get_asientos', 'teatro_ajax_get_asientos');

function teatro_ajax_get_asientos() {
    check_ajax_referer('teatro_nonce', 'nonce');
    global $wpdb;
    $funcion_id = intval($_POST['funcion_id'] ?? 0);
    if (!$funcion_id) wp_send_json_error('Función inválida');

    // Limpiar bloqueos expirados
    $wpdb->query("DELETE FROM {$wpdb->prefix}teatro_bloqueos_temp WHERE expira_en < NOW()");

    $zonas = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}teatro_zonas WHERE funcion_id = %d ORDER BY id ASC",
        $funcion_id
    ));

    $data = [];
    foreach ($zonas as $zona) {
        $asientos = $wpdb->get_results($wpdb->prepare(
            "SELECT a.id, a.fila, a.numero, a.estado,
                    (SELECT 1 FROM {$wpdb->prefix}teatro_bloqueos_temp b
                     WHERE b.asiento_id = a.id AND b.funcion_id = %d AND b.expira_en > NOW() LIMIT 1) AS bloqueado_temp
             FROM {$wpdb->prefix}teatro_asientos a
             WHERE a.zona_id = %d AND a.funcion_id = %d
             ORDER BY a.fila ASC, a.numero ASC",
            $funcion_id, $zona->id, $funcion_id
        ));
        $data[] = [
            'zona'     => $zona,
            'asientos' => $asientos,
        ];
    }

    $funcion = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}teatro_funciones WHERE id = %d",
        $funcion_id
    ));

    wp_send_json_success(['zonas' => $data, 'funcion' => $funcion]);
}

// ── AJAX: bloquear asiento temporalmente ─────────────────────────────────────
add_action('wp_ajax_teatro_bloquear',        'teatro_ajax_bloquear');
add_action('wp_ajax_nopriv_teatro_bloquear', 'teatro_ajax_bloquear');

function teatro_ajax_bloquear() {
    check_ajax_referer('teatro_nonce', 'nonce');
    global $wpdb;

    $asiento_id = intval($_POST['asiento_id'] ?? 0);
    $funcion_id = intval($_POST['funcion_id'] ?? 0);
    $session_id = sanitize_text_field($_POST['session_id'] ?? uniqid());

    if (!$asiento_id || !$funcion_id) wp_send_json_error('Datos inválidos');

    $wpdb->query("DELETE FROM {$wpdb->prefix}teatro_bloqueos_temp WHERE expira_en < NOW()");

    $asiento = $wpdb->get_row($wpdb->prepare(
        "SELECT estado FROM {$wpdb->prefix}teatro_asientos WHERE id = %d AND funcion_id = %d",
        $asiento_id, $funcion_id
    ));

    if (!$asiento || $asiento->estado === 'ocupado') {
        wp_send_json_error('Asiento no disponible');
    }

    $resultado = $wpdb->replace(
        "{$wpdb->prefix}teatro_bloqueos_temp",
        [
            'asiento_id' => $asiento_id,
            'funcion_id' => $funcion_id,
            'session_id' => $session_id,
            'expira_en'  => date('Y-m-d H:i:s', strtotime('+5 minutes')),
        ]
    );

    if ($resultado) {
        wp_send_json_success(['msg' => 'Asiento reservado temporalmente (5 min)']);
    } else {
        wp_send_json_error('Asiento ya seleccionado por otro usuario');
    }
}

// ── AJAX: liberar asiento ─────────────────────────────────────────────────────
add_action('wp_ajax_teatro_liberar',        'teatro_ajax_liberar');
add_action('wp_ajax_nopriv_teatro_liberar', 'teatro_ajax_liberar');

function teatro_ajax_liberar() {
    check_ajax_referer('teatro_nonce', 'nonce');
    global $wpdb;
    $asiento_id = intval($_POST['asiento_id'] ?? 0);
    $funcion_id = intval($_POST['funcion_id'] ?? 0);
    $session_id = sanitize_text_field($_POST['session_id'] ?? '');
    $wpdb->delete("{$wpdb->prefix}teatro_bloqueos_temp", compact('asiento_id', 'funcion_id', 'session_id'));
    wp_send_json_success();
}

// ── AJAX: confirmar reserva ───────────────────────────────────────────────────
add_action('wp_ajax_teatro_confirmar',        'teatro_ajax_confirmar');
add_action('wp_ajax_nopriv_teatro_confirmar', 'teatro_ajax_confirmar');

function teatro_ajax_confirmar() {
    check_ajax_referer('teatro_nonce', 'nonce');
    global $wpdb;

    $funcion_id  = intval($_POST['funcion_id'] ?? 0);
    $asientos    = array_map('intval', (array)($_POST['asientos'] ?? []));
    $nombre      = sanitize_text_field($_POST['nombre'] ?? '');
    $email       = sanitize_email($_POST['email'] ?? '');
    $session_id  = sanitize_text_field($_POST['session_id'] ?? '');

    if (!$funcion_id || empty($asientos) || !$nombre || !$email) {
        wp_send_json_error('Faltan datos requeridos');
    }

    $reservados = [];
    $errores    = [];

    foreach ($asientos as $asiento_id) {
        $wpdb->query('START TRANSACTION');

        $estado = $wpdb->get_var($wpdb->prepare(
            "SELECT estado FROM {$wpdb->prefix}teatro_asientos WHERE id = %d AND funcion_id = %d FOR UPDATE",
            $asiento_id, $funcion_id
        ));

        if ($estado !== 'disponible') {
            $wpdb->query('ROLLBACK');
            $errores[] = $asiento_id;
            continue;
        }

        $ok1 = $wpdb->insert("{$wpdb->prefix}teatro_reservas", [
            'asiento_id' => $asiento_id,
            'funcion_id' => $funcion_id,
            'user_id'    => get_current_user_id() ?: null,
            'nombre'     => $nombre,
            'email'      => $email,
        ]);

        $ok2 = $wpdb->update(
            "{$wpdb->prefix}teatro_asientos",
            ['estado' => 'ocupado'],
            ['id' => $asiento_id, 'funcion_id' => $funcion_id]
        );

        if ($ok1 && $ok2 !== false) {
            $wpdb->query('COMMIT');
            $wpdb->delete("{$wpdb->prefix}teatro_bloqueos_temp", ['asiento_id' => $asiento_id, 'funcion_id' => $funcion_id]);
            $reservados[] = $asiento_id;
        } else {
            $wpdb->query('ROLLBACK');
            $errores[] = $asiento_id;
        }
    }

    wp_send_json_success([
        'reservados' => $reservados,
        'errores'    => $errores,
        'msg'        => count($reservados) . ' asiento(s) confirmado(s) correctamente.',
    ]);
}

// ── Menú de administración ────────────────────────────────────────────────────
add_action('admin_menu', function() {
    add_menu_page('Teatro Seats', 'Teatro Seats', 'manage_options', 'teatro-seats', 'teatro_admin_page', 'dashicons-tickets-alt', 25);
    add_submenu_page('teatro-seats', 'Funciones', 'Funciones', 'manage_options', 'teatro-seats', 'teatro_admin_page');
    add_submenu_page('teatro-seats', 'Reservas', 'Reservas', 'manage_options', 'teatro-reservas', 'teatro_admin_reservas');
});

function teatro_admin_page() {
    include TEATRO_PLUGIN_DIR . 'templates/admin-funciones.php';
}

function teatro_admin_reservas() {
    include TEATRO_PLUGIN_DIR . 'templates/admin-reservas.php';
}
