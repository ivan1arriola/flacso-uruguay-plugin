<?php
/**
 * Información práctica de la carta: visibilidad por oferta y migración desde los textos anteriores.
 * Ejecutable sin WordPress: php tests/carta-info-test.php
 */
define('ABSPATH', __DIR__ . '/../');

$GLOBALS['options'] = [];
$GLOBALS['posts'] = [];
$GLOBALS['meta'] = [];
$GLOBALS['fail_insert'] = false;

function get_option($n, $d = false) { return $GLOBALS['options'][$n] ?? $d; }
function update_option($n, $v) { $GLOBALS['options'][$n] = $v; return true; }
function post_type_exists($t) { return true; }
function get_post_meta($id, $k, $s = false) { return $GLOBALS['meta'][$id][$k] ?? ''; }
function esc_html($s) { return htmlspecialchars((string) $s, ENT_QUOTES); }
function wp_kses($s, $allowed) { return strip_tags((string) $s, '<' . implode('><', array_keys($allowed)) . '>'); }
function wp_slash($v) { return $v; }
function is_wp_error($v) { return false; }
function get_posts($args) {
    $found = array_filter($GLOBALS['posts'], static function ($p) use ($args) {
        return $p->post_type === $args['post_type']
            && ($args['post_status'] === 'any' ? $p->post_status !== 'trash' : in_array($p->post_status, (array) $args['post_status'], true))
            && (!isset($args['meta_key']) || get_post_meta($p->ID, $args['meta_key']) === $args['meta_value']);
    });
    usort($found, static fn($a, $b) => [$a->menu_order, $a->ID] <=> [$b->menu_order, $b->ID]);
    return $found;
}
function add_post(array $data, array $meta = []): int {
    $id = count($GLOBALS['posts']) + 1;
    $GLOBALS['posts'][$id] = (object) ($data + ['ID' => $id, 'menu_order' => 0, 'post_content' => '', 'post_status' => 'publish']);
    $GLOBALS['meta'][$id] = $meta;
    return $id;
}
function wp_insert_post($data, $wp_error = false) {
    if ($GLOBALS['fail_insert']) { return 0; }
    $meta = $data['meta_input'];
    unset($data['meta_input']);
    return add_post($data, $meta);
}
$wpdb = new class {
    public $prefix = 'wp_';
    public function prepare($q, ...$a) { return $q; }
    public function get_var($q) { return '1'; }
};

require_once __DIR__ . '/../modules/oferta-academica/includes/class-carta-settings.php';
require_once __DIR__ . '/../modules/oferta-academica/includes/class-carta-info.php';

function carta_info_assert(bool $condition, string $message): void {
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}
function carta_info_posts(): array {
    $by_source = [];
    foreach ($GLOBALS['posts'] as $p) {
        if ($p->post_type === 'carta_info') { $by_source[get_post_meta($p->ID, '_carta_info_origen')] = $p; }
    }
    return $by_source;
}

$apostille = add_post(['post_type' => 'oferta-academica'], ['reconocimiento_internacional' => '1']);
$plain = add_post(['post_type' => 'oferta-academica', 'post_status' => 'draft'], ['reconocimiento_internacional' => '0']);
$trashed = add_post(['post_type' => 'oferta-academica', 'post_status' => 'trash']);
$GLOBALS['options']['flacso_carta_vencimiento_cuotas'] = '';
$GLOBALS['options']['flacso_carta_envio_titulos'] = 'Envío editado';

$GLOBALS['fail_insert'] = true;
FLACSO_Carta_Info::migrate();
carta_info_assert(!get_option('flacso_carta_info_migrada'), 'si falla la creación no se marca como migrada');
$GLOBALS['fail_insert'] = false;

FLACSO_Carta_Info::migrate();
$items = carta_info_posts();
carta_info_assert(count($items) === 6 && !isset($items['carta_vencimiento_cuotas']), 'un ítem por texto no vacío');
carta_info_assert(get_option('flacso_carta_info_migrada') === '1', 'marca la migración');
carta_info_assert($items['carta_envio_titulos']->post_content === 'Envío editado', 'conserva los textos editados');
carta_info_assert(get_post_meta($items['carta_titulo_exterior']->ID, '_carta_info_ofertas') === [$apostille], 'título con costo: ofertas con Apostillado');
carta_info_assert(get_post_meta($items['carta_titulo_sin_costo']->ID, '_carta_info_ofertas') === [$plain], 'título sin costo: el resto, sin la papelera');
carta_info_assert(
    $items['carta_financiacion_label']->post_content === '<strong>Consultá por otros planes de financiación:</strong> <a href="mailto:inscripciones@flacso.edu.uy">inscripciones@flacso.edu.uy</a>',
    'texto de financiación'
);

unset($GLOBALS['options']['flacso_carta_info_migrada']);
FLACSO_Carta_Info::migrate();
carta_info_assert(count(carta_info_posts()) === 6 && count($GLOBALS['posts']) === 9, 'volver a correr no duplica');

$visible = flacso_carta_info_items($apostille, ['{anio}' => '2027']);
carta_info_assert(
    array_column($visible, 'icono') === ['bi-currency-dollar', 'bi-currency-exchange', 'bi-award', 'bi-truck', 'bi-envelope'],
    'orden e íconos de la oferta con Apostillado'
);
carta_info_assert(strpos($visible[1]['html'], 'todo 2027,') !== false, 'reemplaza {anio}');
carta_info_assert(strpos($visible[2]['html'], 'Apostilla') !== false, 'la lista explícita aplica a su oferta');
carta_info_assert(count(flacso_carta_info_items(999)) === 4, 'una oferta nueva solo recibe los ítems de todas');

$items['carta_envio_titulos']->menu_order = 0;
$items['carta_pago_dolares']->post_status = 'draft';
carta_info_assert(flacso_carta_info_items(999)[0]['icono'] === 'bi-truck' && count(flacso_carta_info_items(999)) === 3, 'respeta el orden y solo muestra publicados');

echo "OK carta info\n";
