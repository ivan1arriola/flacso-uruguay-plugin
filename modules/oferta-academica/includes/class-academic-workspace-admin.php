<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Capa de presentación de los editores de Ofertas y Cohortes.
 *
 * Reutiliza el formulario clásico, sus nonces, metaboxes y permisos:
 * la navegación y el acceso a guardar son exclusivamente visuales.
 */
final class FLACSO_Academic_Workspace_Admin {
    private const POST_TYPES = ['oferta-academica', 'cohorte'];
    private const MAIN_BOXES = [
        'oferta-academica' => 'flacso_oferta_academica_fields',
        'cohorte' => 'flacso_cohorte_meta',
    ];

    public static function init(): void {
        if (!is_admin()) {
            return;
        }

        add_action('admin_enqueue_scripts', [self::class, 'enqueue_assets']);
        add_filter('admin_body_class', [self::class, 'body_class']);
        foreach (self::POST_TYPES as $post_type) {
            add_filter('get_user_option_meta-box-order_' . $post_type, [self::class, 'meta_box_order'], 10, 2);
        }
    }

    /**
     * El formulario principal oculta su cabecera: si el orden guardado del usuario
     * lo deja en otra columna, no hay forma de arrastrarlo de vuelta.
     */
    public static function meta_box_order($order, string $option) {
        $box = self::MAIN_BOXES[str_replace('meta-box-order_', '', $option)] ?? '';
        if (!is_array($order) || $box === '') {
            return $order;
        }
        foreach ($order as $context => $ids) {
            $order[$context] = implode(',', array_diff(array_filter(explode(',', (string) $ids)), [$box]));
        }
        $order['normal'] = implode(',', array_filter([$box, $order['normal'] ?? '']));

        return $order;
    }

    private static function is_editor_screen(): bool {
        $screen = get_current_screen();

        return $screen
            && $screen->base === 'post'
            && in_array($screen->post_type, self::POST_TYPES, true);
    }

    public static function body_class(string $classes): string {
        return self::is_editor_screen()
            ? $classes . ' flacso-academic-workspace-screen'
            : $classes;
    }

    public static function enqueue_assets(): void {
        if (!self::is_editor_screen()) {
            return;
        }

        $url = FLACSO_OFERTA_ACADEMICA_URL . 'assets/';
        $version = defined('FLACSO_URUGUAY_VERSION') ? (string) FLACSO_URUGUAY_VERSION : '1.0.0';

        wp_enqueue_style(
            'flacso-academic-workspace-admin',
            $url . 'css/academic-workspace-admin.css',
            [],
            $version
        );
        wp_enqueue_script(
            'flacso-academic-workspace-admin',
            $url . 'js/academic-workspace-admin.js',
            [],
            $version,
            true
        );
    }
}
