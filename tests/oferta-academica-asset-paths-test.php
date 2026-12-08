<?php
/**
 * Las constantes de ruta de Oferta Académica las define solo el módulo.
 */
$root = dirname(__DIR__);
$main = (string) file_get_contents($root . '/flacso-uruguay.php');

function oferta_asset_paths_assert(bool $condition, string $message): void {
    if (!$condition) {
        fwrite(STDERR, 'FAIL: ' . $message . PHP_EOL);
        exit(1);
    }
}

foreach (['FLACSO_OFERTA_ACADEMICA_PATH', 'FLACSO_OFERTA_ACADEMICA_URL'] as $constant) {
    oferta_asset_paths_assert(strpos($main, $constant) === false, "flacso-uruguay.php no debe definir {$constant}");
}

foreach (['css/academic-workspace-admin.css', 'js/academic-workspace-admin.js', 'articulaciones-admin.css', 'articulaciones-admin.js'] as $asset) {
    oferta_asset_paths_assert(is_file($root . '/modules/oferta-academica/assets/' . $asset), "falta el asset {$asset} en el módulo");
}

echo 'OK: rutas de assets de Oferta Académica' . PHP_EOL;
