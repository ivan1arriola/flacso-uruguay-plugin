<?php
/** El formulario principal de Ofertas y Cohortes siempre vuelve a la columna central. */
if (!defined('ABSPATH')) define('ABSPATH', dirname(__DIR__) . '/');
$GLOBALS['filters'] = [];
function is_admin() { return true; }
function add_action(...$args) {}
function add_filter($hook, $callback, $priority = 10, $args = 1) { $GLOBALS['filters'][$hook] = [$callback, $args]; }

require_once dirname(__DIR__) . '/modules/oferta-academica/includes/class-academic-workspace-admin.php';
FLACSO_Academic_Workspace_Admin::init();

function verify_order(bool $value, string $text): void {
    if (!$value) { fwrite(STDERR, "FAIL: {$text}\n"); exit(1); }
}
function apply_order(string $type, $value) {
    $option = 'meta-box-order_' . $type;
    [$callback, $args] = $GLOBALS['filters']['get_user_option_' . $option];
    verify_order($args === 2, 'recibe el nombre de la opción');
    return $callback($value, $option);
}

verify_order(apply_order('oferta-academica', [
    'side' => 'submitdiv,flacso_oferta_academica_fields,postimagediv',
    'normal' => 'slugdiv',
    'advanced' => '',
]) === [
    'side' => 'submitdiv,postimagediv',
    'normal' => 'flacso_oferta_academica_fields,slugdiv',
    'advanced' => '',
], 'saca la caja del costado y la pone primera');
verify_order(apply_order('cohorte', ['side' => 'flacso_cohorte_meta']) === [
    'side' => '',
    'normal' => 'flacso_cohorte_meta',
], 'crea normal si no existe');
verify_order(apply_order('cohorte', ['normal' => 'slugdiv,flacso_cohorte_meta']) === [
    'normal' => 'flacso_cohorte_meta,slugdiv',
], 'la reordena dentro de normal sin duplicarla');
verify_order(apply_order('oferta-academica', false) === false, 'sin orden guardado no cambia nada');
verify_order(apply_order('cohorte', '') === '', 'valor no array pasa sin cambios');
echo "OK academic metabox order\n";
