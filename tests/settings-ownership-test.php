<?php
/**
 * Contrato de propiedad de configuración.
 *
 * Evita que vuelva a aparecer un panel genérico de "Integraciones FLACSO" y
 * asegura que cada dominio sea dueño de sus ajustes.
 */

$root = dirname(__DIR__);

function ownership_assert(bool $condition, string $message): void {
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

$files = [
    'admin' => $root . '/includes/core/class-flacso-admin-panel.php',
    'legacy_integrations' => $root . '/includes/core/class-flacso-integrations-settings.php',
    'system' => $root . '/includes/core/class-flacso-system-settings.php',
    'mail' => $root . '/modules/mailing/includes/class-flacso-mail-settings.php',
    'mail_init' => $root . '/modules/mailing/init.php',
    'portada' => $root . '/modules/main-page/includes/class-flacso-main-page-unified-settings.php',
    'portada_ajax' => $root . '/modules/main-page/includes/class-flacso-ajax-settings.php',
    'seminars' => $root . '/modules/seminarios/includes/class-seminario-settings.php',
    'convenios' => $root . '/modules/convenios/includes/class-convenios-settings.php',
];

foreach ($files as $name => $path) {
    ownership_assert(file_exists($path), "{$name}: debe existir {$path}");
}

$admin = (string) file_get_contents($files['admin']);
$legacy = (string) file_get_contents($files['legacy_integrations']);
$system = (string) file_get_contents($files['system']);
$mail = (string) file_get_contents($files['mail']);
$mail_init = (string) file_get_contents($files['mail_init']);
$portada = (string) file_get_contents($files['portada']);
$portada_ajax = (string) file_get_contents($files['portada_ajax']);
$seminars = (string) file_get_contents($files['seminars']);
$convenios = (string) file_get_contents($files['convenios']);

// Navegación principal por dominios.
ownership_assert(strpos($admin, "admin.php?page=flacso-correos") !== false, 'Panel FLACSO debe enlazar a Correos');
ownership_assert(strpos($admin, "admin.php?page=flacso-integracion-meta") !== false, 'Panel FLACSO debe enlazar a Analítica / Meta');
ownership_assert(strpos($admin, "admin.php?page=flacso-sistema") !== false, 'Panel FLACSO debe enlazar a Sistema');
ownership_assert(strpos($admin, "admin.php?page=flacso-integraciones") === false, 'Panel FLACSO no debe enlazar al panel genérico de Integraciones');
ownership_assert(strpos($admin, "Abrir Editor FLACSO") === false, 'Panel FLACSO no debe promocionar el Editor externo');

// La clase histórica queda como adaptador de Meta/compatibilidad, no como menú.
$menu_start = strpos($legacy, 'public static function register_menu(): void');
$settings_start = strpos($legacy, 'public static function register_settings(): void');
ownership_assert($menu_start !== false && $settings_start !== false, 'Debe existir register_menu en el adaptador histórico');
$menu_code = substr($legacy, $menu_start, $settings_start - $menu_start);
ownership_assert(strpos($menu_code, 'self::PAGE_SLUG_META') !== false, 'El adaptador histórico solo debe registrar Analítica / Meta');
ownership_assert(strpos($menu_code, 'self::PAGE_SLUG,') === false, 'El adaptador histórico no debe registrar la página genérica de Integraciones');

// Correos es dueño de las comunicaciones Mautic.
ownership_assert(strpos($mail, "PAGE_SLUG = 'flacso-correos'") !== false, 'Correos debe tener página propia');
ownership_assert(strpos($mail, "flacso_mautic_enabled") !== false, 'Correos debe ser dueño de la configuración de Mautic');
ownership_assert(strpos($mail, "flacso_mautic_client_id") !== false, 'Correos debe permitir Clave Pública OAuth2 de Mautic');
ownership_assert(strpos($mail, "flacso_mautic_client_secret") !== false, 'Correos debe permitir Clave Secreta OAuth2 de Mautic');
ownership_assert(strpos($mail, "flacso_mautic_test_connection") !== false, 'Correos debe exponer prueba de conexión Mautic');
ownership_assert(strpos($mail, "flacso_mautic_validate_transactional") === false, 'Correos no debe exponer la validación de plantillas F1/F2 retiradas');
ownership_assert(strpos($mail, "flacso_mautic_test_contact") !== false, 'Correos debe exponer prueba de contactos Mautic');
ownership_assert(strpos($mail, "flacso_mautic_test_alert") !== false, 'Correos debe exponer prueba de alertas operativas');
ownership_assert(strpos($mail, "flacso_mautic_error_alerts_enabled") !== false, 'Correos debe controlar alertas de errores Mautic');
ownership_assert(strpos($mail, "Clave Pública (Client ID)") !== false, 'Correos debe renderizar Clave Pública y Clave Secreta como campos separados');
ownership_assert(strpos($mail, "Correos transaccionales") === false, 'Correos no debe mostrar las plantillas F1/F2 retiradas');
ownership_assert(strpos($mail, "Campaña de consultas") === false, 'Correos no debe presentar campañas como mecanismo de envío');
ownership_assert(strpos($mail, "flacso_mailjet_api_key") === false, 'Correos no debe reintroducir la configuración retirada de Mailjet');
ownership_assert(strpos($mail_init, "FLACSO_Mail_Settings::init()") !== false, 'Mailing debe inicializar su configuración');

// Sistema solo conserva dependencias técnicas todavía externas.
ownership_assert(strpos($system, "PAGE_SLUG = 'flacso-sistema'") !== false, 'Sistema debe tener página propia');
ownership_assert(strpos($system, "fc_consultas_webhook_url") === false, 'Sistema no debe exponer el webhook retirado de consultas generales');
ownership_assert(strpos($system, "flacso_charlas_abiertas_webhook_url") === false, 'Sistema no debe exponer el webhook retirado de Charlas');
ownership_assert(strpos($system, "flacso_preinscripciones_webhook_url") === false, 'Sistema no debe exponer el webhook retirado de Preinscripciones');
ownership_assert(strpos($system, "flacso_webhook_token") === false, 'Sistema no debe exponer el token compartido de webhooks');
ownership_assert(strpos($system, "fc_oferta_webhook_url") === false, 'Sistema no debe exponer webhook de ofertas');
ownership_assert(strpos($system, "flacso_oferta_consulta_endpoint_url") === false, 'Sistema no debe exponer endpoint flotante de ofertas');
ownership_assert(strpos($system, "flacso_external_editor_url") === false, 'Sistema no debe exponer URL del Editor');

// Portada es dueña del anuncio de navegación.
ownership_assert(strpos($portada, "'anuncio' =>") !== false, 'Portada debe tener sección Anuncio');
ownership_assert(strpos($portada, "flacso_nav_announcement_enabled") !== false, 'Portada debe leer opciones del anuncio');
ownership_assert(strpos($portada_ajax, "flacso_nav_announcement_enabled") !== false, 'Portada debe guardar opciones del anuncio');

// Seminarios es dueño de su comportamiento global.
ownership_assert(strpos($seminars, "flacso_seminarios_dias_cierre_post_inicio") !== false, 'Seminarios conserva el ajuste del plazo automático de cierre');

// Convenios es dueño de sus textos públicos; ninguno trae texto por defecto.
ownership_assert(strpos($convenios, "PAGE_SLUG = 'flacso-convenios-settings'") !== false, 'Convenios debe tener página de ajustes propia');
foreach (['flacso_convenios_lede', 'flacso_convenios_beneficio', 'flacso_convenios_como_pedirlo'] as $option) {
    ownership_assert(strpos($convenios, "'{$option}'") !== false, "Convenios debe ser dueño de {$option}");
}
ownership_assert(strpos($convenios, "'default' => ''") !== false, 'Los textos de convenios arrancan vacíos');
ownership_assert(strpos($convenios, "'manage_options'") !== false, 'Los ajustes de convenios exigen manage_options');

// El formulario flotante de ofertas se retiró: el único formulario es el de «Más información».
ownership_assert(!file_exists($root . '/modules/oferta-academica/includes/class-oferta-consulta-form.php'), 'El formulario flotante de Oferta no debe existir');
ownership_assert(strpos(file_get_contents($root . '/modules/oferta-academica/init.php'), 'Oferta_Consulta_Form') === false, 'El módulo de Oferta no debe cargar el formulario flotante');

// El reparador legacy hacia el Editor externo se retiró (ver editor-externo-retirado-test.php).
ownership_assert(!file_exists($root . '/modules/formularios/includes/editor-routing.php'), 'El ruteo legado hacia el Editor externo no debe existir');

echo "OK settings ownership contract\n";
