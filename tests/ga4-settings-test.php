<?php
/** Ajustes GA4 desde el panel: opción usada sin constante, secreto vacío conserva, ID inválido se rechaza. */
$root = dirname(__DIR__);
define('ABSPATH', __DIR__ . '/');
$GLOBALS['opts'] = [];
$GLOBALS['errors'] = 0;
function get_option($k, $d = '') { return $GLOBALS['opts'][$k] ?? $d; }
function add_settings_error() { $GLOBALS['errors']++; }
function __($t) { return $t; }
function is_admin() { return false; }
function ga4_assert(bool $c, string $m): void { if (!$c) { fwrite(STDERR, "FAIL: {$m}\n"); exit(1); } }

require_once $root . '/includes/core/class-flacso-ga4-measurement-protocol.php';
require_once $root . '/includes/core/class-flacso-integrations-settings.php';

ga4_assert(!FLACSO_GA4_Measurement_Protocol::is_enabled(), 'sin config queda apagado');
$GLOBALS['opts'] = ['flacso_ga4_measurement_id' => 'G-ABC12345', 'flacso_ga4_api_secret' => 'sec_RET-1'];
$s = FLACSO_GA4_Measurement_Protocol::settings();
ga4_assert($s['measurement_id'] === 'G-ABC12345' && $s['api_secret'] === 'sec_RET-1', 'usa las opciones sin constante');
ga4_assert(FLACSO_GA4_Measurement_Protocol::is_enabled(), 'activo con opciones');

ga4_assert(FLACSO_Integrations_Settings::sanitize_ga4_api_secret('') === 'sec_RET-1', 'secreto vacío conserva el guardado');
ga4_assert(FLACSO_Integrations_Settings::sanitize_ga4_api_secret(' nuevo_1 ') === 'nuevo_1', 'secreto nuevo reemplaza');

ga4_assert(FLACSO_Integrations_Settings::sanitize_ga4_measurement_id(' g-xyz98765 ') === 'G-XYZ98765', 'ID en mayúsculas y recortado');
ga4_assert(FLACSO_Integrations_Settings::sanitize_ga4_measurement_id('') === '', 'ID vacío permitido');
ga4_assert(FLACSO_Integrations_Settings::sanitize_ga4_measurement_id('UA-123') === 'G-ABC12345' && $GLOBALS['errors'] === 1, 'ID inválido conserva el anterior y avisa');
echo "OK ga4 settings\n";
