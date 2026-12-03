<?php
/** Pruebas aisladas de la exportación REST de consultas (SQLite, sin WordPress). */
define('ABSPATH', __DIR__ . '/');

class WP_REST_Server {
    public const READABLE = 'GET';
}
class WP_REST_Request {
    private array $params;
    private string $bearer;
    public function __construct(array $params = [], string $bearer = '') {
        $this->params = $params;
        $this->bearer = $bearer;
    }
    public function get_param(string $name) { return $this->params[$name] ?? null; }
    public function get_header(string $name): string {
        return strtolower($name) === 'authorization' ? $this->bearer : '';
    }
}
class WP_REST_Response {
    public $data;
    public int $status;
    public array $headers = [];
    public function __construct($data, int $status) { $this->data = $data; $this->status = $status; }
    public function header(string $name, string $value): void { $this->headers[$name] = $value; }
}
class WP_Error {
    public string $code;
    public array $data;
    public function __construct(string $code, string $message, array $data) {
        $this->code = $code;
        $this->data = $data;
    }
}
$GLOBALS['routes'] = [];
function register_rest_route(string $namespace, string $route, array $args): void {
    $GLOBALS['routes'][$namespace . $route] = $args;
}
function export_assert(bool $condition, string $description): void {
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$description}\n");
        exit(1);
    }
}

$root = dirname(__DIR__);
require_once $root . '/includes/database/class-flacso-db.php';
require_once $root . '/modules/consultas/includes/class-flacso-export-inquiry-api.php';

FLACSO_Export_Inquiry_API::register_routes();
foreach (['flacso/v1/export/consultas', 'flacso/v1/export/consultas/resumen'] as $route) {
    export_assert(($GLOBALS['routes'][$route]['permission_callback'][1] ?? '') === 'authorize', "Ruta protegida {$route}");
}

$token = str_repeat('t', 40);
$unconfigured = FLACSO_Export_Inquiry_API::authorize(new WP_REST_Request([], 'Bearer ' . $token));
export_assert($unconfigured instanceof WP_Error && $unconfigured->data['status'] === 503, '503 sin token configurado');
define('FLACSO_EXPORT_API_TOKEN', $token);
$no_key = FLACSO_Export_Inquiry_API::authorize(new WP_REST_Request([], 'Bearer ' . $token));
export_assert($no_key instanceof WP_Error && $no_key->data['status'] === 503, '503 sin clave de hash');
define('FLACSO_EXPORT_HASH_KEY', str_repeat('k', 40));
foreach (['', 'Bearer ' . str_repeat('n', 40), $token] as $header) {
    $denied = FLACSO_Export_Inquiry_API::authorize(new WP_REST_Request([], $header));
    export_assert($denied instanceof WP_Error && $denied->data['status'] === 401, '401 sin token válido');
}
export_assert(FLACSO_Export_Inquiry_API::authorize(new WP_REST_Request([], 'Bearer ' . $token)) === true, 'Acepta el token');

$pdo = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
// Sin mauticCampaignLastError: la exportación tolera columnas ausentes.
$pdo->exec('CREATE TABLE offer_inquiries (
    id TEXT PRIMARY KEY, consultaId TEXT, offerWpId INTEGER, offerName TEXT, offerAbbreviation TEXT, cohortNumber INTEGER,
    firstName TEXT, lastName TEXT, fullName TEXT, email TEXT, country TEXT, source TEXT,
    campaignSource TEXT, campaignMedium TEXT, campaignName TEXT, campaignExternalId TEXT, campaignContent TEXT, campaignTerm TEXT,
    urlBase TEXT, urlReferer TEXT, inquiryAt TEXT, ipAddress TEXT, userAgent TEXT, payload TEXT, createdAt TEXT,
    mauticSyncStatus TEXT, mauticCampaignStatus TEXT, mauticLastError TEXT
)');
$insert = static function (array $row) use ($pdo): void {
    $row += [
        'consultaId' => 'c-' . $row['id'], 'offerWpId' => 17, 'offerName' => 'Maestría en Género', 'offerAbbreviation' => 'MG',
        'cohortNumber' => 3, 'firstName' => 'Zulmira', 'lastName' => 'Quintanilla', 'fullName' => 'Zulmira Quintanilla',
        'email' => 'zulmira@example.org', 'country' => 'México', 'source' => 'Web', 'ipAddress' => '203.0.113.77',
        'userAgent' => 'Mozilla/5.0 (iPhone) Mobile SecretAgent', 'createdAt' => '2026-11-02 12:00:00',
    ];
    $columns = array_keys($row);
    $pdo->prepare('INSERT INTO offer_inquiries (' . implode(',', $columns) . ') VALUES (:' . implode(',:', $columns) . ')')->execute($row);
};
// 02:30 UTC del día 2 todavía es el día 1 en Montevideo.
$insert([
    'id' => 'a', 'inquiryAt' => '2026-11-01 23:30:00', 'campaignSource' => 'meta', 'campaignExternalId' => 'FB-CLICK-1',
    'campaignTerm' => 'zulmira%40example.org',
    'urlBase' => 'https://flacso.edu.uy/formacion/?correo=zulmira@example.org#x', 'urlReferer' => 'https://example.org/u/zulmira@example.org',
    'payload' => json_encode(['fbclid' => 'FB-CLICK-1', 'landing_url' => 'https://flacso.edu.uy/l/?nombre=Zulmira', 'telefono' => '+59899123456', 'nombre' => 'Zulmira']),
    'mauticSyncStatus' => 'failed', 'mauticCampaignStatus' => 'pending', 'mauticLastError' => 'Rechazado zulmira@example.org',
]);
$insert([
    'id' => 'b', 'inquiryAt' => '2026-11-01 23:40:00', 'email' => ' ZULMIRA@example.org ', 'country' => 'mexico',
    'campaignExternalId' => 'utm-9', 'payload' => json_encode(['utm_id' => 'utm-9']), 'userAgent' => 'Mozilla/5.0 (Windows NT 10.0)',
]);
$insert(['id' => 'c', 'inquiryAt' => '2026-11-02 12:00:00', 'offerWpId' => 18, 'email' => '', 'country' => 'Otro', 'userAgent' => '']);
$insert(['id' => 'd', 'inquiryAt' => null, 'createdAt' => '2026-11-05 12:00:00', 'country' => 'Uruguay']);

$pdo->exec('CREATE TABLE inquiry_deliveries (id TEXT, inquiryType TEXT, inquiryId TEXT, deliveryType TEXT, state TEXT, createdAt TEXT)');
$pdo->exec("INSERT INTO inquiry_deliveries VALUES
    ('1','offer','a','acknowledgement','failed','2026-11-02 02:31:00'),
    ('2','offer','a','acknowledgement','accepted','2026-11-02 02:32:00'),
    ('3','seminar','b','acknowledgement','accepted','2026-11-02 02:41:00')");
FLACSO_DB::set_connection($pdo);

$all = FLACSO_Export_Inquiry_API::index(new WP_REST_Request());
export_assert($all->status === 200 && $all->data['total'] === 4 && count($all->data['items']) === 4, 'Lista sin duplicar por entregas');
export_assert($all->headers === ['Cache-Control' => 'private, no-store', 'Vary' => 'Authorization'], 'Cabeceras privadas');
[$a, $b, $c, $d] = $all->data['items'];
export_assert(array_keys($a) === ['consultaId', 'at', 'offerWpId', 'offerAbbreviation', 'offerName', 'cohortNumber', 'countryIso',
    'countryName', 'emailHash', 'source', 'utm', 'fbclid', 'device', 'page', 'mautic'], 'Lista blanca de campos');
export_assert($a['at'] === '2026-11-01T23:30:00-03:00' && $d['at'] === '2026-11-05T09:00:00-03:00', 'Fecha ISO y respaldo createdAt');
export_assert($a['emailHash'] === hash_hmac('sha256', 'zulmira@example.org', str_repeat('k', 40))
    && $b['emailHash'] === $a['emailHash'] && $c['emailHash'] === null, 'Hash del correo');
export_assert($a['fbclid'] === 'FB-CLICK-1' && $a['utm']['id'] === null && $b['utm']['id'] === 'utm-9', 'fbclid del payload no se informa como utm id');
export_assert($a['utm']['term'] === null && $a['mautic']['error'] === null && $a['page']['referer'] === null, 'Redacta correos');
export_assert($a['page']['urlBase'] === 'https://flacso.edu.uy/formacion/' && $a['page']['landing'] === 'https://flacso.edu.uy/l/', 'URLs sin query');
export_assert($a['countryIso'] === 'MX' && $b['countryIso'] === 'MX' && $c['countryIso'] === null && $c['countryName'] === 'Otro', 'ISO de país');
export_assert($a['device'] === 'movil' && $b['device'] === 'escritorio' && $c['device'] === null, 'Dispositivo');
export_assert($a['mautic']['deliveryStatus'] === 'accepted' && $b['mautic']['deliveryStatus'] === null, 'Estado de entrega');

$summary = FLACSO_Export_Inquiry_API::summary(new WP_REST_Request());
$json = json_encode([$all->data, $summary->data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
foreach (['@', '%40', 'zulmira', 'Zulmira', 'Quintanilla', '59899123456', '203.0.113.77', 'SecretAgent'] as $secret) {
    export_assert(strpos($json, $secret) === false, "Sin datos personales: {$secret}");
}
export_assert($summary->data['items'][0] === ['date' => '2026-11-01', 'offerWpId' => 17, 'consultas' => 2, 'personas' => 1, 'tasaDuplicados' => 0.5], 'Tasa de duplicados');
export_assert(count($summary->data['items']) === 3 && $summary->data['items'][1]['personas'] === 1, 'Resumen por día y oferta');

$ids = static function (array $params): array {
    return array_column(FLACSO_Export_Inquiry_API::index(new WP_REST_Request($params))->data['items'], 'consultaId');
};
export_assert($ids(['from' => '2026-11-01', 'to' => '2026-11-01']) === ['c-a', 'c-b'], 'Día de Montevideo');
export_assert($ids(['from' => '2026-11-02', 'to' => '2026-11-05']) === ['c-c', 'c-d'], 'Rango inclusivo');
export_assert($ids(['offer' => '18']) === ['c-c'], 'Filtro de oferta');
export_assert($ids(['country' => 'mx']) === ['c-a', 'c-b'] && $ids(['country' => 'US']) === [], 'Filtro de país');
$paged = FLACSO_Export_Inquiry_API::index(new WP_REST_Request(['country' => 'MX', 'per_page' => '1', 'page' => '2']));
export_assert($paged->data['total'] === 2 && $paged->data['totalPages'] === 2 && $paged->data['items'][0]['consultaId'] === 'c-b', 'Paginación con filtro');
export_assert(FLACSO_Export_Inquiry_API::index(new WP_REST_Request(['per_page' => '9999']))->data['perPage'] === 500, 'Tope por página');
export_assert(FLACSO_Export_Inquiry_API::summary(new WP_REST_Request(['country' => 'UY']))->data['items'][0]['date'] === '2026-11-05', 'Resumen filtrado');
foreach ([['from' => '2026-02-30'], ['from' => '2026-11-02', 'to' => '2026-11-01'], ['offer' => 'x'], ['country' => 'Uruguay']] as $invalid) {
    export_assert(FLACSO_Export_Inquiry_API::index(new WP_REST_Request($invalid))->status === 400, 'Parámetros inválidos');
}
echo "OK export inquiry API\n";
