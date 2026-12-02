<?php
/**
 * Migración de slugs de convenios: simulacro por defecto, colisiones y convenios sin imagen se omiten.
 * Ejecutable sin WordPress: php tests/convenios-slug-migration-test.php
 */
define('ABSPATH', __DIR__ . '/');

function slug_check(bool $ok, string $message): void {
    if (!$ok) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

$GLOBALS['slugs'] = [1 => 'convenio-smu', 2 => 'convenio-anep', 3 => 'anep', 4 => 'convenio-sin-logo', 5 => 'otro'];
$GLOBALS['writes'] = [];
$GLOBALS['can'] = true;

function current_user_can($cap) { return $GLOBALS['can']; }
function get_posts($query) {
    $posts = [];
    foreach ($GLOBALS['slugs'] as $id => $slug) {
        $posts[] = (object) ['ID' => $id, 'post_name' => $slug];
    }
    return $posts;
}
function has_post_thumbnail($id) { return $id !== 4; }
function wp_update_post($data, $wp_error = false) {
    $GLOBALS['writes'][] = $data;
    $GLOBALS['slugs'][$data['ID']] = $data['post_name'];
    return $data['ID'];
}
function is_wp_error($value) { return false; }
function get_post_field($field, $id) { return $GLOBALS['slugs'][$id]; }

$GLOBALS['wpdb'] = new class {
    public $posts = 'wp_posts';
    public function prepare($sql, $slug, $id) { return [$slug, $id]; }
    public function get_var($query) {
        foreach ($GLOBALS['slugs'] as $id => $slug) {
            if ($slug === $query[0] && $id !== $query[1]) {
                return $id;
            }
        }
        return null;
    }
};

function run_migration(array $args): string {
    ob_start();
    include dirname(__DIR__) . '/scripts/migrar-slugs-convenios.php';
    return (string) ob_get_clean();
}

$dry = run_migration([]);
slug_check($GLOBALS['writes'] === [], 'el simulacro no escribe');
slug_check(strpos($dry, 'CAMBIARÍA #1 convenio-smu -> smu') !== false, 'el simulacro lista ID, slug viejo y nuevo');
slug_check(strpos($dry, 'colisión con el convenio #3') !== false, 'el simulacro informa la colisión');

$GLOBALS['can'] = false;
run_migration(['apply']);
slug_check($GLOBALS['writes'] === [], 'sin unfiltered_html no se escribe');

$GLOBALS['can'] = true;
$out = run_migration(['apply']);
slug_check($GLOBALS['writes'] === [['ID' => 1, 'post_name' => 'smu']], 'solo se cambia el convenio sin colisión y con imagen');
slug_check(strpos($out, 'sin imagen destacada') !== false && strpos($out, 'Resumen: 1 cambiados, 2 omitidos.') !== false, 'el resumen explica lo omitido');

echo "OK migración de slugs de convenios\n";
