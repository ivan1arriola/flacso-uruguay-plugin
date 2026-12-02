<?php
/**
 * Script de un solo uso: quita el prefijo "convenio-" del slug de los convenios publicados.
 * El 301 desde la URL vieja lo da WordPress core con la meta _wp_old_slug.
 *
 * Uso:
 *   wp eval-file migrar-slugs-convenios.php                        (simulacro, no escribe)
 *   wp eval-file migrar-slugs-convenios.php apply --user=<admin>   (escribe)
 *
 * El modo va como argumento posicional porque `wp eval-file` rechaza banderas que no declara.
 */

if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;

$apply = (bool) array_intersect(['apply', '--apply'], (array) ($args ?? []));

// Sin este permiso, wp_update_post pasa el contenido por kses y puede recortarlo.
if ($apply && !current_user_can('unfiltered_html')) {
    echo "ERROR: para aplicar hay que indicar un administrador con --user=<id|login>.\n";
    return;
}

$changed = [];
$skipped = [];
$convenios = get_posts([
    'post_type' => 'convenio',
    'post_status' => 'publish',
    'posts_per_page' => -1,
    'orderby' => 'ID',
    'order' => 'ASC',
]);

foreach ($convenios as $convenio) {
    $old = (string) $convenio->post_name;
    if (strpos($old, 'convenio-') !== 0) {
        continue;
    }
    $id = (int) $convenio->ID;
    $new = substr($old, strlen('convenio-'));
    $label = "#{$id} {$old} -> {$new}";

    if ($new === '') {
        $skipped[] = "{$label}: el slug quedaría vacío";
        continue;
    }

    $other = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'convenio' AND post_name = %s AND ID <> %d LIMIT 1",
        $new,
        $id
    ));
    if ($other > 0) {
        $skipped[] = "{$label}: colisión con el convenio #{$other}";
        continue;
    }

    // El módulo pasa a borrador, al guardar, todo convenio publicado sin imagen.
    if (!has_post_thumbnail($id)) {
        $skipped[] = "{$label}: sin imagen destacada (guardarlo lo despublicaría)";
        continue;
    }

    if ($apply) {
        $result = wp_update_post(['ID' => $id, 'post_name' => $new], true);
        if (is_wp_error($result)) {
            $skipped[] = "{$label}: " . $result->get_error_message();
            continue;
        }
        $saved = (string) get_post_field('post_name', $id);
        if ($saved !== $new) {
            $skipped[] = "{$label}: REVISAR, WordPress guardó el slug {$saved}";
            continue;
        }
    }

    $changed[] = $label;
}

echo $apply ? "MODO: aplicar\n" : "MODO: simulacro (no se escribe nada)\n";
foreach ($changed as $line) {
    echo ($apply ? 'CAMBIADO ' : 'CAMBIARÍA ') . $line . "\n";
}
foreach ($skipped as $line) {
    echo 'OMITIDO ' . $line . "\n";
}
printf("Resumen: %d %s, %d omitidos.\n", count($changed), $apply ? 'cambiados' : 'por cambiar', count($skipped));
