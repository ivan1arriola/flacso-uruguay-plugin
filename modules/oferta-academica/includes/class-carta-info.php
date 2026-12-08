<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Ítems de la sección "Información práctica" de la carta, editables de a uno.
 *
 * Cada ítem es un contenido interno: título (nombre interno), editor (texto
 * visible), orden, ícono y las ofertas donde se muestra. El tema los pide con
 * flacso_carta_info_items().
 */
final class FLACSO_Carta_Info {
    public const POST_TYPE = 'carta_info';
    public const META_ICON = '_carta_info_icono';
    public const META_ALL = '_carta_info_todas';
    public const META_OFFERS = '_carta_info_ofertas';
    public const META_SOURCE = '_carta_info_origen';
    public const MIGRATION_OPTION = 'flacso_carta_info_migrada';
    private const NONCE_ACTION = 'flacso_save_carta_info';
    private const NONCE_NAME = 'flacso_carta_info_nonce';
    private const CAPABILITY = 'edit_others_posts';
    private const DEFAULT_ICON = 'bi-info-circle';

    /** Solo íconos incluidos en el subconjunto de Bootstrap Icons que carga el tema. */
    private const ICONS = [
        'bi-info-circle' => 'Información',
        'bi-exclamation-circle' => 'Atención',
        'bi-currency-dollar' => 'Dólar',
        'bi-currency-exchange' => 'Cambio de moneda',
        'bi-credit-card' => 'Tarjeta de pago',
        'bi-calendar-check' => 'Vencimiento',
        'bi-calendar-event' => 'Fecha',
        'bi-clock' => 'Horario',
        'bi-award' => 'Título o distinción',
        'bi-mortarboard' => 'Graduación',
        'bi-shield-check' => 'Reconocimiento',
        'bi-file-earmark-text' => 'Documento',
        'bi-truck' => 'Envío',
        'bi-globe-americas' => 'Internacional',
        'bi-envelope' => 'Correo',
        'bi-telephone' => 'Teléfono',
        'bi-chat-dots' => 'Consultas',
        'bi-laptop' => 'Cursada virtual',
        'bi-geo-alt' => 'Lugar',
        'bi-people' => 'Personas',
        'bi-book' => 'Estudio',
        'bi-link-45deg' => 'Enlace',
    ];

    public static function init(): void {
        add_action('init', [self::class, 'register_post_type'], 5);
        // Después del registro de este tipo y de las ofertas (prioridad 5).
        add_action('init', [self::class, 'migrate'], 20);
        // Un ítem se ve en muchas cartas: WP Super Cache no lo sabe por ser un tipo no público.
        add_action('clean_post_cache', [self::class, 'purge_page_cache'], 10, 2);
        if (!is_admin()) {
            return;
        }
        add_action('add_meta_boxes_' . self::POST_TYPE, [self::class, 'register_meta_box']);
        add_action('save_post_' . self::POST_TYPE, [self::class, 'save']);
        add_action('admin_enqueue_scripts', [self::class, 'enqueue_admin_assets']);
        add_filter('manage_' . self::POST_TYPE . '_posts_columns', [self::class, 'admin_columns']);
        add_action('manage_' . self::POST_TYPE . '_posts_custom_column', [self::class, 'render_admin_column'], 10, 2);
        add_action('pre_get_posts', [self::class, 'order_admin_list']);
    }

    public static function register_post_type(): void {
        register_post_type(self::POST_TYPE, [
            'labels' => [
                'name' => 'Información práctica de la carta',
                'singular_name' => 'Ítem de información práctica',
                'all_items' => 'Información práctica de la carta',
                'add_new' => 'Añadir ítem',
                'add_new_item' => 'Añadir ítem de información práctica',
                'edit_item' => 'Editar ítem de información práctica',
                'search_items' => 'Buscar ítems',
                'not_found' => 'No hay ítems',
                'not_found_in_trash' => 'No hay ítems en la papelera',
            ],
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => FLACSO_Admin_Menu::parent('edit.php?post_type=oferta-academica'),
            'query_var' => false,
            'rewrite' => false,
            'supports' => ['title', 'editor', 'page-attributes'],
            'map_meta_cap' => true,
            // La misma capacidad que "Textos de la carta".
            'capabilities' => array_fill_keys([
                'edit_posts', 'edit_others_posts', 'edit_published_posts', 'edit_private_posts', 'publish_posts',
                'create_posts', 'read_private_posts', 'delete_posts', 'delete_others_posts',
                'delete_published_posts', 'delete_private_posts',
            ], self::CAPABILITY),
        ]);
    }

    /**
     * Ítems publicados que se muestran en una oferta, en orden.
     *
     * @param array<string,string> $replacements Ej.: ['{anio}' => '2027'].
     * @return array<int,array{icono:string,html:string}>
     */
    public static function items(int $offer_id, array $replacements = []): array {
        $posts = get_posts([
            'post_type' => self::POST_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => ['menu_order' => 'ASC', 'ID' => 'ASC'],
        ]);

        $items = [];
        foreach ($posts as $post) {
            if (!get_post_meta($post->ID, self::META_ALL, true) && !in_array($offer_id, self::offer_ids($post->ID), true)) {
                continue;
            }
            // Solo marcado en línea: el ítem es una frase junto a un ícono.
            $html = trim(wp_kses((string) $post->post_content, [
                'a' => ['href' => true, 'title' => true, 'target' => true, 'rel' => true],
                'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'br' => [],
            ]));
            if ($html === '') {
                continue;
            }
            $icon = (string) get_post_meta($post->ID, self::META_ICON, true);
            $items[] = [
                'icono' => isset(self::ICONS[$icon]) ? $icon : self::DEFAULT_ICON,
                'html' => nl2br(strtr($html, array_map('esc_html', $replacements))),
            ];
        }
        return $items;
    }

    /** @return int[] */
    private static function offer_ids(int $post_id): array {
        $ids = get_post_meta($post_id, self::META_OFFERS, true);
        return is_array($ids) ? array_map('intval', $ids) : [];
    }

    /** Todas las ofertas fuera de la papelera. */
    private static function offers(): array {
        return get_posts([
            'post_type' => 'oferta-academica',
            'post_status' => 'any',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ]);
    }

    /** Crea una única vez los ítems a partir de los textos "practica" vigentes. */
    public static function migrate(): void {
        global $wpdb;
        if (get_option(self::MIGRATION_OPTION) || !post_type_exists('oferta-academica') || !class_exists('FLACSO_Carta_Settings')) {
            return;
        }
        // Bloqueo de MySQL: se libera solo si la petición muere, así no queda trabado.
        $lock = $wpdb->prefix . 'flacso_carta_info';
        if ((string) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 0)', $lock)) !== '1') {
            return;
        }

        $with_apostille = [];
        $without_apostille = [];
        foreach (self::offers() as $offer) {
            if (get_post_meta($offer->ID, 'reconocimiento_internacional', true)) {
                $with_apostille[] = (int) $offer->ID;
            } else {
                $without_apostille[] = (int) $offer->ID;
            }
        }

        // clave => [ícono, ofertas (null = todas)]
        $plan = [
            'carta_pago_dolares' => ['bi-currency-dollar', null],
            'carta_pago_pesos' => ['bi-currency-exchange', null],
            'carta_vencimiento_cuotas' => ['bi-calendar-check', null],
            'carta_titulo_exterior' => ['bi-award', $with_apostille],
            'carta_titulo_sin_costo' => ['bi-award', $without_apostille],
            'carta_envio_titulos' => ['bi-truck', null],
            'carta_financiacion_label' => ['bi-envelope', null],
        ];

        $done = true;
        $order = 0;
        foreach ($plan as $key => [$icon, $offers]) {
            $order++;
            $text = trim(FLACSO_Carta_Settings::get($key));
            if ($text === '' || get_posts([
                'post_type' => self::POST_TYPE,
                'post_status' => ['publish', 'draft', 'pending', 'private', 'future', 'trash'],
                'posts_per_page' => 1,
                'fields' => 'ids',
                'meta_key' => self::META_SOURCE,
                'meta_value' => $key,
            ])) {
                continue;
            }
            $content = esc_html($text);
            if ($key === 'carta_financiacion_label') {
                $label = rtrim((string) preg_replace('/\s+en$/u', '', $text), ' :');
                $content = '<strong>' . esc_html($label) . ':</strong> <a href="mailto:inscripciones@flacso.edu.uy">inscripciones@flacso.edu.uy</a>';
            }
            $result = wp_insert_post(wp_slash([
                'post_type' => self::POST_TYPE,
                'post_status' => 'publish',
                'post_title' => $key === 'carta_financiacion_label' ? 'Planes de financiación' : FLACSO_Carta_Settings::describe($key)['label'],
                'post_content' => $content,
                'menu_order' => $order,
                'meta_input' => [
                    self::META_SOURCE => $key,
                    self::META_ICON => $icon,
                    self::META_ALL => $offers === null ? '1' : '',
                    self::META_OFFERS => $offers ?? [],
                ],
            ]), true);
            if (is_wp_error($result) || !$result) {
                $done = false;
            }
        }

        if ($done) {
            update_option(self::MIGRATION_OPTION, '1');
        }
        $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
    }

    public static function purge_page_cache($post_id, $post): void {
        if ($post->post_type === self::POST_TYPE && class_exists('FLACSO_Page_Cache')) {
            add_action('shutdown', ['FLACSO_Page_Cache', 'purge']);
        }
    }

    public static function register_meta_box(): void {
        add_meta_box('flacso-carta-info', 'Ícono y ofertas donde se muestra', [self::class, 'render_meta_box'], self::POST_TYPE, 'normal', 'high');
    }

    public static function render_meta_box(WP_Post $post): void {
        $icon = (string) get_post_meta($post->ID, self::META_ICON, true);
        $icon = isset(self::ICONS[$icon]) ? $icon : self::DEFAULT_ICON;
        $selected = self::offer_ids($post->ID);
        wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME);
        ?>
        <p class="description">El texto de arriba es lo que se ve en la carta (admite negritas y enlaces; {anio} se reemplaza por el año de inicio de la cohorte). El título es solo un nombre interno y el campo “Orden” define la posición.</p>
        <fieldset>
            <legend><strong>Ícono</strong></legend>
            <div style="display:flex;flex-wrap:wrap;gap:8px 18px;margin:8px 0 16px">
                <?php foreach (self::ICONS as $class => $label) : ?>
                    <label>
                        <input type="radio" name="carta_info_icono" value="<?php echo esc_attr($class); ?>" <?php checked($icon, $class); ?>>
                        <i class="bi <?php echo esc_attr($class); ?>" aria-hidden="true"></i>
                        <?php echo esc_html($label); ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <fieldset>
            <legend><strong>Dónde se muestra</strong></legend>
            <p><label>
                <input type="checkbox" name="carta_info_todas" value="1" <?php checked((bool) get_post_meta($post->ID, self::META_ALL, true)); ?>>
                Todas las ofertas académicas (incluye las que se creen después)
            </label></p>
            <p class="description">Si no marcás la casilla anterior, se muestra solo en las ofertas elegidas:</p>
            <div style="max-height:280px;overflow:auto;border:1px solid #dcdcde;padding:8px 12px">
                <?php foreach (self::offers() as $offer) : ?>
                    <label style="display:block;margin:4px 0">
                        <input type="checkbox" name="carta_info_ofertas[]" value="<?php echo esc_attr((string) $offer->ID); ?>" <?php checked(in_array((int) $offer->ID, $selected, true)); ?>>
                        <?php echo esc_html($offer->post_title . ($offer->post_status === 'publish' ? '' : ' (no publicada)')); ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <?php
    }

    public static function save(int $post_id): void {
        if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
            || !isset($_POST[self::NONCE_NAME])
            || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[self::NONCE_NAME])), self::NONCE_ACTION)
            || !current_user_can(self::CAPABILITY)) {
            return;
        }
        $icon = sanitize_key(wp_unslash($_POST['carta_info_icono'] ?? ''));
        $offers = array_map('absint', (array) wp_unslash($_POST['carta_info_ofertas'] ?? []));
        $offers = array_values(array_filter($offers, static function (int $id): bool {
            return get_post_type($id) === 'oferta-academica';
        }));

        update_post_meta($post_id, self::META_ICON, isset(self::ICONS[$icon]) ? $icon : self::DEFAULT_ICON);
        update_post_meta($post_id, self::META_ALL, empty($_POST['carta_info_todas']) ? '' : '1');
        update_post_meta($post_id, self::META_OFFERS, $offers);
    }

    public static function enqueue_admin_assets(string $hook): void {
        if (in_array($hook, ['post.php', 'post-new.php'], true) && (get_current_screen()->post_type ?? '') === self::POST_TYPE) {
            wp_enqueue_style('bootstrap-icons', 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css', [], '1.13.1');
        }
    }

    public static function admin_columns(array $columns): array {
        $date = $columns['date'] ?? null;
        unset($columns['date']);
        $columns['carta_info_visible'] = 'Se muestra en';
        if ($date !== null) {
            $columns['date'] = $date;
        }
        return $columns;
    }

    public static function render_admin_column(string $column, int $post_id): void {
        if ($column !== 'carta_info_visible') {
            return;
        }
        $count = count(self::offer_ids($post_id));
        echo esc_html(get_post_meta($post_id, self::META_ALL, true) ? 'Todas' : sprintf($count === 1 ? '%d oferta' : '%d ofertas', $count));
    }

    public static function order_admin_list(WP_Query $query): void {
        if (is_admin() && $query->is_main_query() && $query->get('post_type') === self::POST_TYPE && !$query->get('orderby')) {
            $query->set('orderby', ['menu_order' => 'ASC', 'ID' => 'ASC']);
        }
    }
}

/**
 * @param array<string,string> $replacements
 * @return array<int,array{icono:string,html:string}>
 */
function flacso_carta_info_items(int $offer_id, array $replacements = []): array {
    return FLACSO_Carta_Info::items($offer_id, $replacements);
}
