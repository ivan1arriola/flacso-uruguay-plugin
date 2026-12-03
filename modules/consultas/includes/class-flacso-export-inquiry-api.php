<?php
/**
 * Exportación REST de sólo lectura de las consultas de ofertas, sin datos personales.
 *
 * Requiere en wp-config.php las constantes FLACSO_EXPORT_API_TOKEN y
 * FLACSO_EXPORT_HASH_KEY (32 caracteres o más cada una).
 */
if (!defined('ABSPATH')) {
    exit;
}

final class FLACSO_Export_Inquiry_API {
    private const NAMESPACE = 'flacso/v1';
    private const TIMEZONE = 'America/Montevideo';

    /** Lista blanca de columnas que se leen; email y userAgent nunca salen tal cual. */
    private const COLUMNS = [
        'id', 'consultaId', 'inquiryAt', 'createdAt', 'offerWpId', 'offerAbbreviation', 'offerName',
        'cohortNumber', 'country', 'email', 'source', 'campaignSource', 'campaignMedium', 'campaignName',
        'campaignContent', 'campaignTerm', 'campaignExternalId', 'urlBase', 'urlReferer', 'userAgent',
        'payload', 'mauticSyncStatus', 'mauticCampaignStatus', 'mauticCampaignLastError', 'mauticLastError',
    ];

    /** Mismo mapa que countryIso en flacso-consultas.php y meta-event-quality.js. */
    private const COUNTRY_ISO = [
        'uruguay' => 'UY', 'argentina' => 'AR', 'bolivia' => 'BO', 'brasil' => 'BR', 'chile' => 'CL',
        'colombia' => 'CO', 'costa rica' => 'CR', 'cuba' => 'CU', 'ecuador' => 'EC', 'el salvador' => 'SV',
        'guatemala' => 'GT', 'haiti' => 'HT', 'honduras' => 'HN', 'mexico' => 'MX', 'nicaragua' => 'NI',
        'panama' => 'PA', 'paraguay' => 'PY', 'peru' => 'PE', 'republica dominicana' => 'DO', 'venezuela' => 'VE',
    ];

    public static function init(): void {
        if (function_exists('add_action')) {
            add_action('rest_api_init', [self::class, 'register_routes']);
        }
    }

    public static function register_routes(): void {
        foreach (['/export/consultas' => 'index', '/export/consultas/resumen' => 'summary'] as $route => $callback) {
            register_rest_route(self::NAMESPACE, $route, [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [self::class, $callback],
                'permission_callback' => [self::class, 'authorize'],
            ]);
        }
    }

    /** Token exclusivo de la exportación; no hay rama anónima ni por sesión. */
    public static function authorize(WP_REST_Request $request) {
        $secret = defined('FLACSO_EXPORT_API_TOKEN') ? (string) constant('FLACSO_EXPORT_API_TOKEN') : '';
        if (strlen($secret) < 32 || strlen(self::hash_key()) < 32) {
            return new WP_Error('export_not_configured', 'Exportación no configurada.', ['status' => 503]);
        }

        $header = trim((string) $request->get_header('authorization'));
        if (!preg_match('/^Bearer\s+([^\s]+)$/i', $header, $matches)
            || !hash_equals($secret, (string) $matches[1])) {
            return new WP_Error('export_unauthorized', 'Credenciales inválidas.', ['status' => 401]);
        }
        return true;
    }

    public static function index(WP_REST_Request $request): WP_REST_Response {
        return self::run($request, static function (PDO $pdo, string $select, string $where, array $params, string $order) use ($request): array {
            $page = max(1, min(1000000, (int) ($request->get_param('page') ?? 1)));
            $per_page = (int) ($request->get_param('per_page') ?? 100);
            $per_page = $per_page < 1 ? 100 : min(500, $per_page);

            $count = $pdo->prepare("SELECT COUNT(*) FROM \"offer_inquiries\" {$where}");
            $count->execute($params);
            $total = (int) $count->fetchColumn();

            $offset = ($page - 1) * $per_page;
            $stmt = $pdo->prepare("SELECT {$select} FROM \"offer_inquiries\" {$where} ORDER BY {$order} LIMIT {$per_page} OFFSET {$offset}");
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $deliveries = self::delivery_states($pdo, array_column($rows, 'id'));

            return [
                'ok' => true,
                'items' => array_map(static function (array $row) use ($deliveries): array {
                    return self::item($row, $deliveries[(string) $row['id']] ?? null);
                }, $rows),
                'page' => $page,
                'perPage' => $per_page,
                'total' => $total,
                'totalPages' => (int) ceil($total / $per_page),
            ];
        });
    }

    public static function summary(WP_REST_Request $request): WP_REST_Response {
        return self::run($request, static function (PDO $pdo, string $select, string $where, array $params, string $order): array {
            // shortcut: agrupa en PHP para que el día de Montevideo no dependa del tipo de columna; pasar a SQL si el rango completo deja de entrar en memoria.
            $stmt = $pdo->prepare("SELECT {$select} FROM \"offer_inquiries\" {$where} ORDER BY {$order}");
            $stmt->execute($params);

            $groups = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $at = self::local_time($row);
                $date = $at ? $at->format('Y-m-d') : null;
                $offer = self::integer($row['offerWpId']);
                $key = $date . '|' . $offer;
                $groups[$key] ??= ['date' => $date, 'offerWpId' => $offer, 'consultas' => 0, 'emails' => []];
                $groups[$key]['consultas']++;
                // Sin correo no se puede deduplicar: cada fila cuenta como una persona.
                $email = strtolower(trim((string) $row['email']));
                $groups[$key]['emails'][$email !== '' ? $email : 'id:' . $row['id']] = true;
            }

            return [
                'ok' => true,
                'items' => array_values(array_map(static function (array $group): array {
                    $people = count($group['emails']);
                    return [
                        'date' => $group['date'],
                        'offerWpId' => $group['offerWpId'],
                        'consultas' => $group['consultas'],
                        'personas' => $people,
                        'tasaDuplicados' => round(($group['consultas'] - $people) / $group['consultas'], 4),
                    ];
                }, $groups)),
            ];
        }, ['id', 'inquiryAt', 'createdAt', 'offerWpId', 'email']);
    }

    /** Valida filtros, conecta y arma el SELECT/WHERE común a las dos rutas. */
    private static function run(WP_REST_Request $request, callable $query, array $wanted = self::COLUMNS): WP_REST_Response {
        $from = trim((string) $request->get_param('from'));
        $to = trim((string) $request->get_param('to'));
        $offer = trim((string) $request->get_param('offer'));
        $country = strtoupper(trim((string) $request->get_param('country')));
        $from_day = self::day($from);
        $to_day = self::day($to);

        if (($from !== '' && !$from_day) || ($to !== '' && !$to_day) || ($from_day && $to_day && $from_day > $to_day)
            || ($offer !== '' && !preg_match('/^[1-9]\d{0,8}$/', $offer))
            || ($country !== '' && !preg_match('/^[A-Z]{2}$/', $country))) {
            return self::respond(['ok' => false, 'code' => 'invalid_params', 'message' => 'Parámetros inválidos.'], 400);
        }

        try {
            if (!class_exists('FLACSO_Inquiry_Analytics_Repository')) {
                // En peticiones públicas el módulo no carga la analítica.
                require_once dirname(__DIR__, 3) . '/includes/database/repositories/class-flacso-inquiry-analytics-repository.php';
            }
            $pdo = FLACSO_DB::connection();
            $columns = FLACSO_Inquiry_Analytics_Repository::get_table_columns($pdo, 'offer_inquiries');
            if (empty($columns)) {
                throw new RuntimeException('offer_inquiries no disponible');
            }

            $timestamp = FLACSO_Inquiry_Analytics_Repository::timestamp_expression($pdo);
            // "inquiryAt" es timestamp sin zona en hora de Montevideo: los límites van igual.
            $local = static function (DateTimeImmutable $day): string {
                return $day->format('Y-m-d H:i:s');
            };
            $where = [];
            $params = [];
            if ($from_day) {
                $where[] = "{$timestamp} >= :from_at";
                $params[':from_at'] = $local($from_day);
            }
            if ($to_day) {
                $where[] = "{$timestamp} < :to_at";
                $params[':to_at'] = $local($to_day->modify('+1 day'));
            }
            if ($offer !== '') {
                $where[] = '"offerWpId" = :offer';
                $params[':offer'] = (int) $offer;
            }
            if ($country !== '') {
                // Se filtra por los textos guardados que traducen al ISO pedido, así los totales coinciden.
                $names = $pdo->query('SELECT DISTINCT "country" FROM "offer_inquiries" WHERE "country" IS NOT NULL')->fetchAll(PDO::FETCH_COLUMN);
                $placeholders = [];
                foreach ($names as $name) {
                    if (self::country_iso((string) $name) === $country) {
                        $placeholder = ':country' . count($placeholders);
                        $placeholders[] = $placeholder;
                        $params[$placeholder] = $name;
                    }
                }
                $where[] = $placeholders ? '"country" IN (' . implode(', ', $placeholders) . ')' : '1 = 0';
            }

            $select = implode(', ', array_map(static function (string $column) use ($columns): string {
                return in_array($column, $columns, true) ? "\"{$column}\"" : "NULL AS \"{$column}\"";
            }, $wanted));

            return self::respond($query(
                $pdo,
                $select,
                $where ? 'WHERE ' . implode(' AND ', $where) : '',
                $params,
                "{$timestamp}, \"id\""
            ), 200);
        } catch (Throwable $error) {
            error_log('[FLACSO] Falló la exportación de consultas: ' . get_class($error));
            return self::respond(['ok' => false, 'code' => 'database_unavailable', 'message' => 'Servicio de consultas no disponible.'], 503);
        }
    }

    /** @return array<string,string> estado del acuse por id de consulta. */
    private static function delivery_states(PDO $pdo, array $ids): array {
        if (!$ids) {
            return [];
        }
        $states = [];
        try {
            $marks = implode(', ', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare(
                "SELECT \"inquiryId\", state FROM inquiry_deliveries
                 WHERE \"inquiryType\" = 'offer' AND \"deliveryType\" = 'acknowledgement' AND \"inquiryId\" IN ({$marks})
                 ORDER BY \"createdAt\", id"
            );
            $stmt->execute(array_values($ids));
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $states[(string) $row['inquiryId']] = (string) $row['state'];
            }
        } catch (Throwable $error) {
            // Instalaciones sin la migración de entregas: deliveryStatus queda en null.
            error_log('[FLACSO] Exportación sin estado de entregas: ' . get_class($error));
        }
        return $states;
    }

    private static function item(array $row, ?string $delivery_status): array {
        $payload = json_decode((string) $row['payload'], true);
        $payload = is_array($payload) ? $payload : [];
        $email = strtolower(trim((string) $row['email']));
        $at = self::local_time($row);
        $country = trim((string) $row['country']);
        // campaignExternalId también puede traer campaign_id, gclid o fbclid: sólo es utm id si coincide con utm_id.
        $external_id = (string) $row['campaignExternalId'];
        $utm_id = $external_id === ($payload['utm_id'] ?? null) ? $external_id : null;
        $user_agent = (string) $row['userAgent'];
        $device = null;
        if (preg_match('/Mozilla|Opera/i', $user_agent)) {
            $device = preg_match('/Mobi|Android|iPhone|iPad|iPod/i', $user_agent) ? 'movil' : 'escritorio';
        }

        return [
            'consultaId' => self::safe_text($row['consultaId']),
            'at' => $at ? $at->format(DATE_ATOM) : null,
            'offerWpId' => self::integer($row['offerWpId']),
            'offerAbbreviation' => self::safe_text($row['offerAbbreviation']),
            'offerName' => self::safe_text($row['offerName']),
            'cohortNumber' => self::integer($row['cohortNumber']),
            'countryIso' => self::country_iso($country),
            'countryName' => self::safe_text($country),
            'emailHash' => $email !== '' ? hash_hmac('sha256', $email, self::hash_key()) : null,
            'source' => self::safe_text($row['source']),
            'utm' => [
                'source' => self::safe_text($row['campaignSource']),
                'medium' => self::safe_text($row['campaignMedium']),
                'campaign' => self::safe_text($row['campaignName']),
                'content' => self::safe_text($row['campaignContent']),
                'term' => self::safe_text($row['campaignTerm']),
                'id' => self::safe_text($utm_id),
            ],
            'fbclid' => self::safe_text($payload['fbclid'] ?? null),
            'device' => $device,
            'page' => [
                'urlBase' => self::safe_url($row['urlBase']),
                'referer' => self::safe_url($row['urlReferer']),
                'landing' => self::safe_url($payload['landing_url'] ?? null),
            ],
            'mautic' => [
                'syncStatus' => self::safe_text($row['mauticSyncStatus']),
                'campaignStatus' => self::safe_text($row['mauticCampaignStatus']),
                'error' => self::safe_text($row['mauticCampaignLastError'] ?: $row['mauticLastError']),
                'deliveryStatus' => $delivery_status,
            ],
        ];
    }

    /** Texto que puede venir del visitante: vacío o con pinta de correo => null. */
    private static function safe_text($value): ?string {
        $value = is_scalar($value) ? trim((string) $value) : '';
        return $value === '' || strpos($value, '@') !== false || stripos($value, '%40') !== false ? null : $value;
    }

    /** La query y el fragmento pueden llevar datos personales: se descartan. */
    private static function safe_url($value): ?string {
        return self::safe_text(is_scalar($value) ? preg_replace('/[?#].*$/s', '', (string) $value) : null);
    }

    private static function country_iso(string $name): ?string {
        $name = strtr($name, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u']);
        // Quita las tildes que lleguen descompuestas (NFD).
        $name = (string) preg_replace('/\p{Mn}/u', '', $name);
        return self::COUNTRY_ISO[strtolower(trim($name))] ?? null;
    }

    private static function day(string $value): ?DateTimeImmutable {
        $day = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone(self::TIMEZONE));
        return $day && $day->format('Y-m-d') === $value ? $day : null;
    }

    /** Sin desfase, "inquiryAt" está en hora de Montevideo y "createdAt" en UTC. */
    private static function local_time(array $row): ?DateTimeImmutable {
        $inquiry = (string) ($row['inquiryAt'] ?? '');
        $value = $inquiry !== '' ? $inquiry : (string) ($row['createdAt'] ?? '');
        if ($value === '') {
            return null;
        }
        $montevideo = new DateTimeZone(self::TIMEZONE);
        try {
            return (new DateTimeImmutable($value, $inquiry !== '' ? $montevideo : new DateTimeZone('UTC')))->setTimezone($montevideo);
        } catch (Exception $error) {
            return null;
        }
    }

    private static function integer($value): ?int {
        return $value === null || $value === '' ? null : (int) $value;
    }

    private static function hash_key(): string {
        return defined('FLACSO_EXPORT_HASH_KEY') ? (string) constant('FLACSO_EXPORT_HASH_KEY') : '';
    }

    private static function respond(array $data, int $status): WP_REST_Response {
        $response = new WP_REST_Response($data, $status);
        $response->header('Cache-Control', 'private, no-store');
        $response->header('Vary', 'Authorization');
        return $response;
    }
}
