<?php

$root = dirname(__DIR__);
$cpt_file = $root . '/modules/oferta-academica/includes/class-cpt-tabla-precio.php';
$admin_mode_file = $root . '/includes/core/class-flacso-editor-admin-mode.php';

function price_table_editor_assert(bool $condition, string $message): void {
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

price_table_editor_assert(file_exists($cpt_file), 'debe existir el CPT de tablas de precios');
price_table_editor_assert(file_exists($admin_mode_file), 'debe existir la capa de modo editor');

$cpt = (string) file_get_contents($cpt_file);
$schema = (string) file_get_contents($root . '/modules/oferta-academica/includes/class-tabla-precio-schema.php');
$css = (string) file_get_contents($root . '/modules/oferta-academica/assets/css/tabla-precio-admin.css');
$js = (string) file_get_contents($root . '/modules/oferta-academica/assets/js/tabla-precio-admin.js');
$admin_mode = (string) file_get_contents($admin_mode_file);

price_table_editor_assert(strpos($cpt, 'filter_edit_post_link') === false, 'editar una tabla no debe reemplazar el enlace de WordPress');
price_table_editor_assert(strpos($cpt, 'redirect_add_new') === false, 'crear una tabla no debe redirigir al editor externo');
price_table_editor_assert(strpos($cpt, 'flacso_external_editor_url') === false, 'las tablas no deben depender del editor externo');
price_table_editor_assert(strpos($cpt, "'supports' => ['title', 'revisions']") !== false, 'el CPT debe ocultar custom-fields crudos');

price_table_editor_assert(strpos($cpt, "add_action('add_meta_boxes'") !== false, 'debe registrar una interfaz de edición propia');
price_table_editor_assert(strpos($cpt, 'render_editor_box') !== false, 'debe renderizar el editor de precios');
price_table_editor_assert(strpos($cpt, 'save_price_table') !== false, 'debe guardar desde WordPress');
price_table_editor_assert(strpos($cpt, 'wp_nonce_field') !== false && strpos($cpt, 'wp_verify_nonce') !== false, 'el guardado debe estar protegido por nonce');
price_table_editor_assert(strpos($cpt, "current_user_can('edit_post'") !== false, 'el guardado debe validar permisos');

foreach (['tabla_precios_tipo', 'precios_filas', 'precios_nota', 'mostrar_precios_dolares'] as $field) {
    price_table_editor_assert(strpos($cpt, $field) !== false, "el editor debe gestionar {$field}");
}

price_table_editor_assert(strpos($cpt, 'data-add-price-row') !== false, 'debe permitir añadir filas');
price_table_editor_assert(strpos($cpt, 'data-remove-price-row') !== false, 'debe permitir eliminar filas');
price_table_editor_assert(strpos($cpt, 'data-move-row="up"') !== false && strpos($cpt, 'data-move-row="down"') !== false, 'debe permitir reordenar filas');
price_table_editor_assert(strpos($cpt, 'flacso_price_featured') !== false, 'debe permitir elegir una fila principal');
price_table_editor_assert(strpos($cpt, 'data-usd-toggle') !== false, 'debe permitir mostrar u ocultar USD sin borrar datos');
price_table_editor_assert(strpos($css, '@media (max-width: 782px)') !== false, 'el editor debe ser usable en móvil');
price_table_editor_assert(strpos($cpt, 'FLACSO_Price_Table_Repository::linked_uses') !== false, 'debe mostrar y proteger los usos de la tabla');
price_table_editor_assert(
    strpos($cpt, 'FLACSO_OFERTA_ACADEMICA_URL .') === false && strpos($cpt, 'plugin_dir_url(__DIR__)') !== false,
    'los assets del editor deben resolverse desde el módulo con plugin_dir_url(__DIR__)'
);
price_table_editor_assert(stripos($cpt, 'aranceles') === false, 'la interfaz debe hablar de tablas de precios, no de aranceles');

// Ámbito: cada tabla se marca y se identifica bajo su título en el listado.
price_table_editor_assert(strpos($cpt, 'name="flacso_price_ambito"') !== false && strpos($cpt, "'tabla_precios_ambito'") !== false, 'debe elegir y guardar el ámbito');
price_table_editor_assert(
    strpos($cpt, "'flacso_price_scope'") === false
    && strpos($cpt, "add_filter('post_states_html'") !== false
    && strpos($cpt, 'flacso-price-flag--title') !== false
    && strpos($cpt, "'flacso_price_offers'") !== false,
    'el listado debe mostrar el ámbito bajo el título y las ofertas vinculadas'
);
price_table_editor_assert(strpos($cpt, 'views_edit-tabla-precio') !== false, 'el listado debe filtrar por ámbito');
price_table_editor_assert(strpos($css, 'td.column-flacso_price_offers') !== false, 'las ofertas vinculadas deben verse en móvil sin expandir');

// Columnas propias y formato sin HTML.
price_table_editor_assert(strpos($cpt, 'data-add-column') !== false && strpos($js, 'syncCells') !== false, 'debe permitir columnas propias');
price_table_editor_assert(strpos($cpt, "'precios_columnas'") !== false, 'debe guardar las columnas propias');
price_table_editor_assert(strpos($cpt, '[detalle]') !== false, 'cada fila debe tener letra chica separada del concepto');
price_table_editor_assert(strpos($cpt, 'wp_editor(') === false, 'la nota no debe editarse como HTML');
price_table_editor_assert(strpos($cpt, 'flacso_price_note_fine_print') !== false && strpos($schema, 'function note_html') !== false, 'la nota debe tener letra chica y generar el HTML público');
price_table_editor_assert(strpos($schema, 'split_legacy_concept') !== false, 'los conceptos en HTML existentes deben convertirse');
price_table_editor_assert(strpos($js, 'textContent') !== false && strpos($js, 'innerHTML = text') === false, 'la vista previa no debe interpretar texto como HTML');

preg_match('/private const MANAGED_POST_TYPES = \[(.*?)\];/s', $admin_mode, $managed_match);
$managed_types = $managed_match[1] ?? '';
price_table_editor_assert(strpos($managed_types, "'tabla-precio'") === false, 'el modo editor externo no debe ocultar tabla-precio en wp-admin');

define('ABSPATH', $root . '/');
function sanitize_text_field($value) { return trim(strip_tags((string) $value)); }
function wp_strip_all_tags($value) { return strip_tags($value); }

require_once $root . '/modules/oferta-academica/includes/class-cohorte.php';
require_once $root . '/modules/oferta-academica/includes/class-tabla-precio-schema.php';

$rows = Tabla_Precio_Schema::sanitize_rows([
    ['concepto' => 'Promoción', 'vigente_desde' => '2028-02-29', 'vigente_hasta' => '2028-03-31'],
    ['concepto' => 'Precio anterior', 'destacada' => true],
    ['concepto' => 'Precio futuro', 'vigente_desde' => '2027-02-29', 'vigente_hasta' => ['no es una fecha']],
    ['vigente_desde' => '2028-04-01'],
]);
price_table_editor_assert(count($rows) === 3, 'una fila con solo fechas no representa un precio');
price_table_editor_assert(($rows[0]['vigente_desde'] ?? null) === '2028-02-29' && ($rows[0]['vigente_hasta'] ?? null) === '2028-03-31', 'las fechas de vigencia válidas se conservan');
price_table_editor_assert($rows[1]['destacada'] && empty($rows[1]['vigente_desde']) && empty($rows[1]['vigente_hasta']), 'la fila principal histórica conserva su formato sin vigencia');
price_table_editor_assert(empty($rows[2]['vigente_desde']) && empty($rows[2]['vigente_hasta']), 'las fechas imposibles y los valores no escalares se limpian');
foreach (['vigente_desde', 'vigente_hasta'] as $field) {
    price_table_editor_assert(strpos($cpt, '[' . $field . ']') !== false, "cada fila permite editar y guardar {$field}");
}

echo "OK price-table-wordpress-editor-contract-test\n";
