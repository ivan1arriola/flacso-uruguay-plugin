<?php
/** Plantilla de "Título y certificación" y texto manual. */
if (!defined('ABSPATH')) define('ABSPATH', dirname(__DIR__) . '/');
function absint($v) { return abs((int) $v); }
function sanitize_key($v) { return strtolower((string) $v); }
function sanitize_text_field($v) { return trim(strip_tags((string) $v)); }
function rest_sanitize_boolean($v) { return !in_array($v, ['false', '0'], true) && (bool) $v; }
function esc_html($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8', false); }
function esc_url($v) { return str_replace('"', '%22', (string) $v); }
function wp_kses_post($v) { return preg_replace('#<script\b.*?</script>#is', '', (string) $v); }
function is_wp_error($v) { return false; }
function get_post($id) { return isset($GLOBALS['offers'][$id]) ? (object) ['post_title' => $GLOBALS['offers'][$id]['title']] : null; }
function get_post_type($id) { return isset($GLOBALS['offers'][$id]) ? 'oferta-academica' : null; }
function get_post_status($id) { return $GLOBALS['offers'][$id]['status'] ?? 'publish'; }
function get_permalink($id) { return "https://example.test/oferta/{$id}/"; }
function wp_get_object_terms($id, $tax) { return [(object) ['slug' => $GLOBALS['offers'][$id]['type']]]; }
function get_post_meta($id, $key, $single = true) { return $GLOBALS['offers'][$id]['meta'][$key] ?? ''; }

require_once dirname(__DIR__) . '/modules/oferta-academica/includes/class-oferta-academica.php';

function offer(string $title, string $type, array $meta = [], string $status = 'publish'): array {
    return compact('title', 'type', 'meta', 'status');
}
function verify_titulacion(array $meta, string $expected, string $text): void {
    $GLOBALS['offers'][1] = offer('Maestría en Educación', 'maestria', $meta);
    $actual = FLACSO_Oferta_Academica::titulacion_html(1);
    if ($actual !== $expected) { fwrite(STDERR, "FAIL: {$text}\n{$actual}\n"); exit(1); }
}

$GLOBALS['offers'] = [
    2 => offer('Especialización en Gestión', 'especializacion', ['titulo_otorgado' => 'Especialista en Gestión', 'menciones' => ['A', 'B']]),
    3 => offer('Diploma en Currículo', 'diploma'),
    4 => offer('Diplomado en borrador', 'diplomado', [], 'draft'),
    5 => offer('Otra maestría', 'maestria'),
];

$base = '<p>Las personas egresadas reciben el título de <strong>Magíster en Educación</strong>';
$meta = ['titulo_otorgado' => '  Magíster en Educación '];
verify_titulacion($meta, $base . '.</p>', 'sin mención');
verify_titulacion($meta + ['menciones' => ['Gestión', '']], $base . ' con mención en Gestión.</p>', 'una mención');
verify_titulacion(
    $meta + ['menciones' => ['Gestión', 'Currículo']],
    '<p>Según lo cursado, las personas egresadas reciben el título de <strong>Magíster en Educación</strong> con mención en:</p><ul><li>Gestión</li><li>Currículo</li></ul>',
    'varias menciones'
);
verify_titulacion(['titulo_otorgado' => '  '], '<p>Las personas egresadas reciben el título de <strong>Maestría en Educación</strong>.</p>', 'usa el nombre de la oferta');

$link2 = '<a href="https://example.test/oferta/2/">Especialista en Gestión</a>';
$link3 = '<a href="https://example.test/oferta/3/">Diploma en Currículo</a>';
$invalid = [['oferta_id' => 4], ['oferta_id' => 5], ['oferta_id' => 1], ['oferta_id' => 99]];
verify_titulacion($meta + ['titulos_intermedios' => $invalid], $base . '.</p>', 'descarta borrador, mismo nivel, propia e inexistente');
verify_titulacion(
    $meta + ['titulos_intermedios' => array_merge($invalid, [['oferta_id' => 3, 'menciones' => ['Inventada']]])],
    $base . '.</p><p>Título intermedio: ' . $link3 . '.</p>',
    'un título intermedio'
);
verify_titulacion(
    $meta + ['titulos_intermedios' => [['oferta_id' => 2, 'menciones' => ['A', 'B', 'Ajena']]]],
    $base . '.</p><p>Título intermedio: ' . $link2 . ' con mención en A, B.</p>',
    'intermedio con menciones declaradas'
);
verify_titulacion(
    $meta + ['titulos_intermedios' => [['oferta_id' => 2], ['oferta_id' => 3]]],
    $base . '.</p><p>Títulos intermedios:</p><ul><li>' . $link2 . '</li><li>' . $link3 . '</li></ul>',
    'varios títulos intermedios'
);

$manual = "Texto propio\n\n<em>sin autop</em><script>x()</script>";
verify_titulacion($meta + ['titulacion_manual' => '1', 'titulos_certificaciones_html' => $manual], "Texto propio\n\n<em>sin autop</em>", 'texto manual');
verify_titulacion($meta + ['titulacion_manual' => '', 'titulos_certificaciones_html' => $manual], $base . '.</p>', 'casilla desmarcada usa la plantilla');

verify_titulacion(
    ['titulo_otorgado' => 'A & "B" > C', 'menciones' => ['R&D']],
    '<p>Las personas egresadas reciben el título de <strong>A &amp; &quot;B&quot; &gt; C</strong> con mención en R&amp;D.</p>',
    'escapa valores'
);
echo "OK oferta titulacion template\n";
