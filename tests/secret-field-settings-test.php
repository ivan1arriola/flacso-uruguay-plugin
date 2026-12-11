<?php
/** Campos de secreto del panel (token Meta CAPI y secreto GA4): el HTML nunca lleva el valor; vacío conserva; nuevo reemplaza. */
$root = dirname(__DIR__);
define('ABSPATH', __DIR__ . '/');
$GLOBALS['opts'] = [];
function get_option($k, $d = '') { return $GLOBALS['opts'][$k] ?? $d; }
function add_settings_error() {}
function __($t) { return $t; }
function esc_attr($t) { return htmlspecialchars((string) $t, ENT_QUOTES); }
function esc_html($t) { return htmlspecialchars((string) $t, ENT_QUOTES); }
function esc_html_e($t) { echo esc_html($t); }
function is_admin() { return false; }
function secret_assert(bool $c, string $m): void { if (!$c) { fwrite(STDERR, "FAIL: {$m}\n"); exit(1); } }

require_once $root . '/includes/core/class-flacso-integrations-settings.php';

function render_secret(string $option, string $label, string $placeholder = '', string $desc = ''): string {
    $m = new ReflectionMethod('FLACSO_Integrations_Settings', 'render_secret_field');
    ob_start();
    $m->invoke(null, $option, $label, $placeholder, $desc);
    return (string) ob_get_clean();
}

$token = 'EAAGsecretTOKEN123';
$ga4 = 'sec_RET-1';

// Sin token guardado: input vacío simple.
$html = render_secret('flacso_meta_access_token', 'Meta CAPI Access Token', 'EAAG...', 'ayuda');
secret_assert(strpos($html, '<details') === false, 'sin token no hay details');
secret_assert(strpos($html, 'value=""') !== false && strpos($html, 'autocomplete="new-password"') !== false, 'input vacío y new-password');
secret_assert(strpos($html, 'placeholder="EAAG..."') !== false, 'placeholder sin token');

// Con token guardado: nunca aparece el valor; details con aviso.
$GLOBALS['opts'] = ['flacso_meta_access_token' => $token, 'flacso_ga4_api_secret' => $ga4];
$html = render_secret('flacso_meta_access_token', 'Meta CAPI Access Token', 'EAAG...', 'ayuda');
secret_assert(strpos($html, $token) === false, 'el HTML no contiene el token guardado');
secret_assert(strpos($html, 'Configurado · Reemplazar') !== false && strpos($html, '<details') !== false, 'details Configurado · Reemplazar');
secret_assert(strpos($html, 'se sobrescribe el actual') !== false, 'aviso de sobrescritura');
secret_assert(strpos($html, 'value=""') !== false && strpos($html, 'autocomplete="new-password"') !== false, 'input vacío dentro del details');

$html = render_secret('flacso_ga4_api_secret', 'GA4 API secret');
secret_assert(strpos($html, $ga4) === false, 'el HTML no contiene el secreto GA4');
secret_assert(strpos($html, 'Configurado · Reemplazar') !== false && strpos($html, 'placeholder') === false, 'GA4 sin cambios (details, sin placeholder)');

// Sanitize Meta.
secret_assert(FLACSO_Integrations_Settings::sanitize_meta_access_token('') === $token, 'vacío conserva el token');
secret_assert(FLACSO_Integrations_Settings::sanitize_meta_access_token(null) === $token, 'null conserva el token');
secret_assert(FLACSO_Integrations_Settings::sanitize_meta_access_token('   ') === $token, 'solo espacios conserva el token');
secret_assert(FLACSO_Integrations_Settings::sanitize_meta_access_token(" EAAGnuevo \n") === 'EAAGnuevo', 'token nuevo recortado reemplaza');

// Sanitize GA4 sigue igual.
secret_assert(FLACSO_Integrations_Settings::sanitize_ga4_api_secret('') === $ga4, 'GA4 vacío conserva');
secret_assert(FLACSO_Integrations_Settings::sanitize_ga4_api_secret(' nuevo_1 ') === 'nuevo_1', 'GA4 nuevo reemplaza');

// capi_enabled sigue dependiendo del token guardado.
secret_assert(FLACSO_Integrations_Settings::get_meta_settings()['capi_enabled'] === true, 'capi_enabled con token');
echo "OK secret fields\n";
