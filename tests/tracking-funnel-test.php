<?php
/** Embudo GA4/Meta: código de seguimiento, CTA sin onclick inline y redirect con query string. */
$root = dirname(__DIR__);
define('ABSPATH', __DIR__ . '/');
$GLOBALS['posts'] = [
    1 => ['oferta-academica', 'maestria-genero', 'Maestría en Género', ' MESYP '],
    2 => ['oferta-academica', 'diploma-sin-sigla', 'Diploma', ''],
    3 => ['seminario', 'sem', 'Seminario de Ética y Política', ''],
    4 => ['page', 'x', 'Otra', ''],
];
function get_post_type($id) { return $GLOBALS['posts'][$id][0] ?? false; }
function get_post_field($f, $id) { return $GLOBALS['posts'][$id][1] ?? ''; }
function get_the_title($id) { return $GLOBALS['posts'][$id][2] ?? ''; }
function get_post_meta($id, $key, $single = false) { return $GLOBALS['posts'][$id][3] ?? ''; }
function sanitize_text_field($v) { return trim((string) $v); }
function tracking_assert(bool $c, string $m): void { if (!$c) { fwrite(STDERR, "FAIL: {$m}\n"); exit(1); } }

require_once $root . '/modules/oferta-academica/includes/class-oferta-academica.php';
require_once $root . '/modules/consultas/services/class-flacso-inquiry-tag-factory.php';

$src = file_get_contents($root . '/modules/main-page/includes/flacso-consultas.php');
foreach (['flacso_consultas_offer_code', 'flacso_tracking_offer_code'] as $fn) {
    tracking_assert((bool) preg_match('/^function ' . $fn . '\(.*?^}/ms', $src, $m), "existe {$fn}");
    eval($m[0]);
}
tracking_assert(flacso_tracking_offer_code(1) === 'mesyp', 'oferta con abreviación usa la abreviación');
tracking_assert(flacso_tracking_offer_code(2) === 'diploma-sin-sigla', 'oferta sin abreviación usa el slug del post');
tracking_assert(flacso_tracking_offer_code(3) === 'seminario-de-etica-y-politica', 'seminario usa el slug del título');
tracking_assert(flacso_tracking_offer_code(4) === '', 'otro tipo queda vacío');

tracking_assert(strpos($src, "onclick=\"if(typeof window.flacsoMetaTrack") === false, 'sin onclick inline de InitiateCheckout');
foreach (['formulario_consulta', 'shortcode', 'gracias'] as $placement) {
    tracking_assert(strpos($src, "flacso_tracking_cta_attrs(") !== false && strpos($src, "'{$placement}'") !== false, "placement {$placement}");
}

$redirect = file_get_contents($root . '/includes/core/class-flacso-legacy-redirects.php');
tracking_assert(strpos($redirect, "QUERY_STRING") !== false, 'el redirect conserva la query string');
$metaPhp = file_get_contents($root . '/includes/core/class-flacso-meta-tracking.php');
$metaJs = file_get_contents($root . '/includes/core/assets/meta-tracking.js');
tracking_assert(strpos($metaPhp, 'fbq("set","autoConfig",false,') !== false && strpos($metaPhp, 'fbq("set","autoConfig",false,') < strpos($metaPhp, 'fbq("init",'), 'PHP: autoConfig false antes de init');
tracking_assert(preg_match_all('/"autoConfig", false, config\.pixelId\);\s*(?:if \(fingerprint\) \{\s*)?window\.fbq\("init"/', $metaJs) === 2, 'JS: autoConfig false antes de cada init');
$ga4Js = file_get_contents($root . '/includes/core/assets/ga4-events.js');
tracking_assert(strpos($metaJs, 'window.__flacsoOfferCtx = {') !== false && strpos($metaJs, '"view_item" && payload.offer_code') !== false, 'view_item guarda el contexto de oferta');
tracking_assert(strpos($ga4Js, '"offer_scroll"') !== false && strpos($ga4Js, '[50, 90]') !== false && strpos($ga4Js, 'percent_scrolled') !== false, 'offer_scroll 50 y 90');
tracking_assert(strpos($ga4Js, '{ passive: true }') !== false && strpos($ga4Js, 'removeEventListener("scroll"') !== false && strpos($ga4Js, 'requestAnimationFrame') !== false, 'offer_scroll pasivo, con rAF y se retira');
tracking_assert(strpos($src, "flacsoTrackGA4('info_request_start'") !== false && strpos($src, "\$form.one('input.flacsoStart change.flacsoStart'") !== false, 'info_request_start una vez por formulario');
tracking_assert(strpos($src, "form_type: 'consulta_oferta_academica', offer_type: ctx.offer_type") !== false, 'info_request_start usa el form_type del lead');
echo "OK tracking funnel\n";
