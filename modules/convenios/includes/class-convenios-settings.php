<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Textos públicos de Convenios. Sin texto por defecto: un campo vacío oculta su bloque en el tema.
 */
final class FLACSO_Convenios_Settings {
    public const PAGE_SLUG = 'flacso-convenios-settings';
    private const SETTINGS_GROUP = 'flacso_convenios_settings_group';

    public static function init(): void {
        if (!is_admin()) {
            return;
        }

        add_action('admin_menu', [self::class, 'register_menu'], 20);
        add_action('admin_init', [self::class, 'register_settings']);
    }

    /** @return array<string, array{label: string, sanitize: string}> */
    private static function fields(): array {
        return [
            'flacso_convenios_lede' => [
                'label' => __('Bajada de la página', 'flacso-uruguay'),
                'sanitize' => 'sanitize_text_field',
            ],
            'flacso_convenios_beneficio' => [
                'label' => __('Beneficio', 'flacso-uruguay'),
                'sanitize' => 'sanitize_textarea_field',
            ],
            'flacso_convenios_como_pedirlo' => [
                'label' => __('Cómo pedirlo', 'flacso-uruguay'),
                'sanitize' => 'sanitize_text_field',
            ],
        ];
    }

    public static function register_menu(): void {
        add_submenu_page(
            FLACSO_Admin_Menu::parent('edit.php?post_type=convenio'),
            __('Ajustes de convenios', 'flacso-uruguay'),
            __('Ajustes', 'flacso-uruguay'),
            'manage_options',
            self::PAGE_SLUG,
            [self::class, 'render_page']
        );
    }

    public static function register_settings(): void {
        foreach (self::fields() as $option => $field) {
            register_setting(self::SETTINGS_GROUP, $option, [
                'type' => 'string',
                'sanitize_callback' => $field['sanitize'],
                'default' => '',
            ]);
        }
    }

    public static function render_page(): void {
        if (!current_user_can('manage_options')) {
            return;
        }
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Ajustes de convenios', 'flacso-uruguay'); ?></h1>
            <form method="post" action="options.php">
                <?php settings_fields(self::SETTINGS_GROUP); ?>
                <table class="form-table" role="presentation">
                    <?php foreach (self::fields() as $option => $field) : ?>
                        <?php $value = (string) get_option($option, ''); ?>
                        <tr>
                            <th scope="row"><label for="<?php echo esc_attr($option); ?>"><?php echo esc_html($field['label']); ?></label></th>
                            <td>
                                <?php if ($field['sanitize'] === 'sanitize_textarea_field') : ?>
                                    <textarea class="large-text" rows="3" id="<?php echo esc_attr($option); ?>" name="<?php echo esc_attr($option); ?>"><?php echo esc_textarea($value); ?></textarea>
                                <?php else : ?>
                                    <input class="large-text" type="text" id="<?php echo esc_attr($option); ?>" name="<?php echo esc_attr($option); ?>" value="<?php echo esc_attr($value); ?>">
                                <?php endif; ?>
                                <p class="description"><?php esc_html_e('Si queda vacío, el bloque no se muestra.', 'flacso-uruguay'); ?></p>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
                <?php submit_button(__('Guardar ajustes', 'flacso-uruguay')); ?>
            </form>
        </div>
        <?php
    }
}
