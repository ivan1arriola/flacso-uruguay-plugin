<?php
/**
 * Menú FLACSO unificado: un solo menú de primer nivel con todo lo que introduce el plugin.
 *
 * Apagado por defecto (opción en Ajustes → Sistema). Encendido, los tipos de contenido y las
 * pantallas de ajustes cuelgan de `flacso-panel` en vez de mezclarse con los menús nativos.
 * No toca los menús de WordPress ni de otros plugins.
 */

if (!defined('ABSPATH')) {
    exit;
}

class FLACSO_Admin_Menu {
    public const PARENT = 'flacso-panel';
    public const OPTION = 'flacso_unified_admin_menu';
    private const TAXONOMY_SLUG = 'edit-tags.php?taxonomy=tipo-oferta-academica&post_type=oferta-academica';

    private const POST_TYPES = [
        'oferta-academica', 'plan-articulacion', 'seminario', 'docente', 'programa-academico',
        'tabla-precio', 'convenio', 'evento', 'pregunta-frecuente', 'carta_info',
    ];

    // shortcut: etiquetas sin i18n, pasar a __() si el sitio se traduce.
    /** Secciones del submenú: encabezado => [slug => etiqueta]. Lo no listado queda al final. */
    private const SECTIONS = [
        '' => ['flacso-panel' => 'Resumen'],
        'Académico' => [
            'edit.php?post_type=oferta-academica' => 'Ofertas',
            'post-new.php?post_type=oferta-academica' => 'Añadir oferta',
            'edit.php?post_type=programa-academico' => 'Programas',
            'edit.php?post_type=seminario' => 'Seminarios',
            'post-new.php?post_type=seminario' => 'Añadir seminario',
            'edit.php?post_type=plan-articulacion' => 'Planes de articulación',
            self::TAXONOMY_SLUG => 'Tipos de oferta',
            'edit.php?post_type=tabla-precio' => 'Tablas de precios',
            'flacso-carta-textos' => 'Textos de la carta',
            'edit.php?post_type=carta_info' => 'Información práctica de la carta',
            'edit.php?post_type=docente' => 'Equipo docente',
            'edit.php?post_type=convenio' => 'Convenios',
        ],
        'Contenido del sitio' => [
            'flacso-main-page' => 'Portada',
            'edit.php?post_type=evento' => 'Eventos',
            'visualizador_eventos' => 'Visualizador de eventos',
            'edit.php?post_type=pregunta-frecuente' => 'Preguntas frecuentes',
            'flacso-autoridades' => 'Autoridades',
        ],
        'Consultas y comunicación' => [
            'flacso-consultas' => 'Consultas',
            'admin.php?page=flacso-consultas-resumen' => 'Resumen por oferta',
            'admin.php?page=flacso-consultas-oferta-pais' => 'Oferta y país',
            'admin.php?page=flacso-consultas-comparacion' => 'Comparación de períodos',
            'admin.php?page=flacso-consultas-campanas' => 'Campañas',
            'admin.php?page=flacso-consultas-exportar' => 'Exportar CSV',
            'fc_options_page' => 'Formulario general',
            'flacso-correos' => 'Correos',
            'flacso-preinscripcion-links' => 'Links de preinscripción',
        ],
        'Configuración' => [
            'flacso-seminarios-settings' => 'Ajustes de seminarios',
            'flacso-convenios-settings' => 'Ajustes de convenios',
            'flacso-integracion-meta' => 'Analítica y Meta',
            'flacso-sistema' => 'Sistema',
        ],
    ];

    public static function init(): void {
        add_filter('register_post_type_args', [self::class, 'nest_post_types'], 10, 2);
        add_action('admin_menu', [self::class, 'add_taxonomy_submenu'], 997);
        add_action('admin_menu', [self::class, 'sort_submenu'], 998);
        add_action('admin_head', [self::class, 'section_css']);
        add_action('adminmenu', [self::class, 'section_js']);
        add_filter('parent_file', [self::class, 'highlight_parent'], 20);
        add_filter('submenu_file', [self::class, 'highlight_submenu'], 20);
    }

    public static function enabled(): bool {
        return (bool) apply_filters('flacso_unified_admin_menu', '1' === (string) get_option(self::OPTION, '0'));
    }

    /** Padre de una pantalla propia: FLACSO si el menú unificado está activo, o el nativo de siempre. */
    public static function parent(string $legacy): string {
        return self::enabled() ? self::PARENT : $legacy;
    }

    public static function nest_post_types($args, $post_type) {
        if (self::enabled() && in_array($post_type, self::POST_TYPES, true) && false !== ($args['show_in_menu'] ?? true)) {
            $args['show_in_menu'] = self::PARENT;
        }
        return $args;
    }

    public static function add_taxonomy_submenu(): void {
        global $submenu;
        if (!self::enabled() || in_array(self::TAXONOMY_SLUG, array_column($submenu[self::PARENT] ?? [], 2), true)) {
            return;
        }
        add_submenu_page(self::PARENT, __('Tipos de oferta', 'flacso-uruguay'), __('Tipos de oferta', 'flacso-uruguay'), 'manage_categories', self::TAXONOMY_SLUG);
    }

    public static function sort_submenu(): void {
        global $submenu;
        if (!self::enabled() || empty($submenu[self::PARENT])) {
            return;
        }
        $byslug = [];
        foreach ($submenu[self::PARENT] as $item) {
            $byslug[$item[2]] = $item;
        }
        // Entradas que WordPress no registra bajo FLACSO: se inyectan con su propia capacidad.
        $cap = FLACSO_Academic_Assistant::VIEW_INQUIRIES;
        foreach (self::SECTIONS as $entries) {
            foreach ($entries as $slug => $label) {
                if (0 === strpos($slug, 'admin.php?page=')) {
                    $byslug[$slug] = [$label, $cap, $slug];
                } elseif (0 === strpos($slug, 'post-new.php?post_type=')) {
                    $type = get_post_type_object(substr($slug, strlen('post-new.php?post_type=')));
                    if ($type) {
                        $byslug[$slug] = [$label, $type->cap->create_posts, $slug];
                    }
                }
            }
        }
        $sorted = [];
        foreach (self::SECTIONS as $title => $entries) {
            $block = [];
            foreach ($entries as $slug => $label) {
                if (isset($byslug[$slug])) {
                    $item = $byslug[$slug];
                    unset($byslug[$slug]);
                    $item[0] = $label;
                    if (current_user_can($item[1])) {
                        $block[] = $item;
                    }
                }
            }
            // Sin fila previa visible, un encabezado quedaría primero y WP lo tomaría como destino del menú FLACSO.
            if ($block && '' !== $title && $sorted) {
                $sorted[] = ['<span class="flacso-menu-section">' . esc_html($title) . '</span>', 'read', '#flacso-sec-' . sanitize_title($title)];
            }
            $sorted = array_merge($sorted, $block);
        }
        $submenu[self::PARENT] = array_merge($sorted, array_values($byslug));
    }

    public static function section_css(): void {
        if (self::enabled()) {
            echo '<style>#adminmenu a:has(.flacso-menu-section){cursor:pointer;opacity:.7;text-transform:uppercase;font-size:11px;margin-top:6px}'
                . '#toplevel_page_flacso-panel a[aria-expanded]::before{content:"\25B8  "}#toplevel_page_flacso-panel a[aria-expanded=true]::before{content:"\25BE  "}'
                . '#adminmenu li.flacso-collapsed{display:none}</style>';
        }
    }

    /** Secciones plegables: cerradas por defecto salvo la actual; el estado se guarda por sección. */
    public static function section_js(): void {
        if (!self::enabled()) {
            return;
        }
        echo <<<'JS'
<script>
(function(){
var m=document.querySelector('#toplevel_page_flacso-panel .wp-submenu');
if(!m)return;
var groups=[],g;
function store(k,v){try{return v===undefined?localStorage.getItem(k):localStorage.setItem(k,v);}catch(e){}}
[].forEach.call(m.children,function(li){
 var a=li.querySelector('a');
 if(li.querySelector('.flacso-menu-section')){g={a:a,items:[]};groups.push(g);}
 else if(g)g.items.push(li);
});
groups.forEach(function(g){
 var k='flacso-sec:'+g.a.hash;
 function set(o){
  g.a.setAttribute('role','button');
  g.a.setAttribute('aria-expanded',o);
  g.items.forEach(function(li){li.classList.toggle('flacso-collapsed',!o);});
 }
 set(g.items.some(function(li){return li.classList.contains('current');})||store(k)==='1');
 g.a.addEventListener('click',function(e){
  e.preventDefault();
  var o=g.a.getAttribute('aria-expanded')!=='true';
  set(o);
  store(k,o?'1':'0');
 });
});
})();
</script>
JS;
    }

    private static function in_consultas(): bool {
        $page = sanitize_key(wp_unslash($_GET['page'] ?? ''));
        return 0 === strpos($page, 'flacso-consultas-');
    }

    public static function highlight_parent($parent_file) {
        if (!self::enabled()) {
            return $parent_file;
        }
        if (self::in_consultas()) {
            return self::PARENT;
        }
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if ($screen && !empty($screen->post_type) && in_array($screen->post_type, self::POST_TYPES, true)
            && 0 === strpos((string) $parent_file, 'edit.php?post_type=')) {
            return self::PARENT;
        }
        return $parent_file;
    }

    public static function highlight_submenu($submenu_file) {
        if (!self::enabled()) {
            return $submenu_file;
        }
        $type = sanitize_key(wp_unslash($_GET['post_type'] ?? ''));
        if ('post-new.php' === ($GLOBALS['pagenow'] ?? '') && in_array($type, ['oferta-academica', 'seminario'], true)) {
            return 'post-new.php?post_type=' . $type;
        }
        if (self::in_consultas()) {
            return 'admin.php?page=' . sanitize_key(wp_unslash($_GET['page']));
        }
        return $submenu_file;
    }
}
