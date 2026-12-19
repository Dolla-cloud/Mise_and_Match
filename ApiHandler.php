<?php
declare(strict_types=1);

namespace MiseAndMatch;

use PDO;

final class ApiHandler
{
    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $body
     * @return array{status: int, data: array<string, mixed>}
     */
    public static function handle(PDO $pdo, string $method, array $query, array $body = []): array
    {
        $endpoint = trim((string) ($query['endpoint'] ?? 'health'));
        $method = strtoupper($method);

        return match (true) {
            $endpoint === 'health' && $method === 'GET' => [
                'status' => 200,
                'data' => ['status' => 'ok', 'app' => 'Mise & Match', 'runtime' => 'PHP ' . PHP_VERSION],
            ],
            $endpoint === 'meta' && $method === 'GET' => self::meta($pdo),
            $endpoint === 'restaurants' && $method === 'GET' => self::listRestaurants($pdo, $query),
            $endpoint === 'restaurants' && $method === 'POST' => self::addRestaurant($pdo, $body),
            $endpoint === 'recommend' && $method === 'POST' => self::recommend($pdo, $body),
            $endpoint === 'favorites' && $method === 'GET' => self::getFavorites($pdo),
            $endpoint === 'favorites' && $method === 'POST' => self::toggleFavorite($pdo, (int) ($query['id'] ?? $body['id'] ?? 0)),
            $endpoint === 'reservations' && $method === 'GET' => self::listReservations($pdo),
            $endpoint === 'reservations' && $method === 'POST' => self::createReservation($pdo, $body),
            $endpoint === 'reservations' && $method === 'DELETE' => self::deleteReservation($pdo, (int) ($query['id'] ?? $body['id'] ?? 0)),
            default => ['status' => 404, 'data' => ['error' => 'Endpoint not found']],
        };
    }

     /**
     * @return array{status: int, data: array<string, mixed>}
     */
    private static function meta(PDO $pdo): array
    {
        $nbRows = $pdo->query('SELECT DISTINCT neighborhood FROM restaurants ORDER BY neighborhood')->fetchAll();
        $neighborhoods = array_map(static fn (array $r) => (string) $r['neighborhood'], $nbRows);
   $locRows = $pdo->query( 'SELECT country, city, neighborhood, COUNT(*) AS cnt FROM restaurants GROUP BY country, city, neighborhood ORDER BY country, city, neighborhood'
        )->fetchAll();

         $countriesMap = [];
        $neighborhoodsByCountry = [];
        foreach ($locRows as $row) {
            $country = (string) $row['country'];
            $city = (string) $row['city'];
            $nb = (string) $row['neighborhood'];
            if (!isset($countriesMap[$country])) {
                $countriesMap[$country] = [
                    'country' => $country,
                    'cities' => [],
                    'count' => 0,
                ];
            }
 if (!in_array($city, $countriesMap[$country]['cities'], true)) {
                $countriesMap[$country]['cities'][] = $city;
            }

            $countriesMap[$country]['count'] += (int) $row['cnt'];
            $neighborhoodsByCountry[$country][$nb] = true;
        }

         // Put Kenya first if present, then alphabetical
        $countries = array_values($countriesMap);
        usort($countries, static function (array $a, array $b): int {
            if ($a['country'] === 'Kenya') {
                return -1;
            }
            if ($b['country'] === 'Kenya') {
                return 1;
            }
            return strcmp($a['country'], $b['country']);
        });

         $nbByCountryClean = [];
        foreach ($neighborhoodsByCountry as $c => $set) {
            $nbByCountryClean[$c] = array_keys($set);
            sort($nbByCountryClean[$c]);
        }

         return [
            'status' => 200,
            'data' => [
                'cuisines' => Recommender::CUISINE_LABELS,
                'occasions' => Recommender::OCCASION_LABELS,
                'atmospheres' => Recommender::ATMOSPHERE_LABELS,
                'dietary' => Recommender::DIETARY_LABELS,
                'features' => Recommender::FEATURE_LABELS,
                'neighborhoods' => $neighborhoods,
                'countries' => $countries,
                'neighborhoods_by_country' => $nbByCountryClean,
            ],
        ];
    }

     /**
     * @param array<string, mixed> $query
     * @return array{status: int, data: array<string, mixed>}
     */
    private static function listRestaurants(PDO $pdo, array $query): array
    {
        $search = strtolower(trim((string) ($query['search'] ?? '')));
        $cuisine = strtolower(trim((string) ($query['cuisine'] ?? '')));
        $country = trim((string) ($query['country'] ?? ''));
        $neighborhood = trim((string) ($query['neighborhood'] ?? ''));
        $priceTier = $query['price_tier'] ?? null;

         $rows = $pdo->query('SELECT * FROM restaurants ORDER BY rating DESC, review_count DESC')->fetchAll();
        $favRows = $pdo->query('SELECT restaurant_id FROM favorites')->fetchAll();
        $favIds = array_flip(array_map(static fn (array $r) => (int) $r['restaurant_id'], $favRows));

        $items = [];
        foreach ($rows as $row) {
            $item = Database::rowToRestaurant($row);
            $item['cuisine_label'] = Recommender::CUISINE_LABELS[$item['cuisine']] ?? ucfirst($item['cuisine']);
            $item['is_favorite'] = isset($favIds[$item['id']]);
            if ($country !== '' && $country !== 'any' && strcasecmp($item['country'], $country) !== 0) {
                continue;
            }
            if ($cuisine !== '' && $cuisine !== 'any' && $item['cuisine'] !== $cuisine) {
                continue;
            }
            if ($neighborhood !== '' && $neighborhood !== 'any' && $item['neighborhood'] !== $neighborhood) {
                continue;
            }
            if ($priceTier !== null && $priceTier !== '' && $priceTier !== 'any' && is_numeric($priceTier)) {
                if ((int) $item['price_tier'] !== (int) $priceTier) {
                    continue;
                }
            }
            if ($search !== '') {
                $haystack = strtolower(implode(' ', [
                    $item['name'],
                    $item['tagline'],
                    $item['description'],
                    $item['country'],
                    $item['city'],
                    $item['neighborhood'],
                    $item['cuisine_label'],
                    implode(' ', $item['signature_dishes']),
                ]));
                if (!str_contains($haystack, $search)) {
                    continue;
                }
            }

             $items[] = $item;
        }
        return [
            'status' => 200,
            'data' => ['restaurants' => $items, 'total' => count($items)],
        ];
    }

     /**
     * @param array<string, mixed> $data
     * @return array{status: int, data: array<string, mixed>}
     */
    private static function addRestaurant(PDO $pdo, array $data): array
    {
        $name = trim((string) ($data['name'] ?? ''));
        $tagline = trim((string) ($data['tagline'] ?? ''));
        $cuisine = strtolower(trim((string) ($data['cuisine'] ?? 'american')));
        $country = trim((string) ($data['country'] ?? 'Kenya')) ?: 'Kenya';
        $city = trim((string) ($data['city'] ?? 'Nairobi')) ?: 'Nairobi';
        $neighborhood = trim((string) ($data['neighborhood'] ?? 'Westlands')) ?: 'Westlands';
        $address = trim((string) ($data['address'] ?? '100 Main Street'));
        $currencySymbol = trim((string) ($data['currency_symbol'] ?? ''));
       
        if ($currencySymbol === '') {
            $currencySymbol = strcasecmp($country, 'Kenya') === 0 ? 'KSh ' : '$';
        }

         $priceTierRaw = $data['price_tier'] ?? 2;
        if (!is_numeric($priceTierRaw)) {
            return ['status' => 400, 'data' => ['error' => 'price_tier must be an integer between 1 and 4']];
        }
        $priceTier = (int) $priceTierRaw;

 if ($name === '' || $tagline === '') {
            return ['status' => 400, 'data' => ['error' => 'Name and tagline are required.']];
        }
        if ($priceTier < 1 || $priceTier > 4) {
            return ['status' => 400, 'data' => ['error' => 'price_tier must be between 1 and 4.']];
        }

          $avgCostMapUsd = [1 => 18, 2 => 35, 3 => 58, 4 => 110];
        $avgCostMapKes = [1 => 1200, 2 => 2600, 3 => 4500, 4 => 8000];
        $defaultCost = strcasecmp($country, 'Kenya') === 0 ? $avgCostMapKes[$priceTier] : $avgCostMapUsd[$priceTier];
        $avgCost = (int) ($data['avg_cost'] ?? $defaultCost);

          $occasions = is_array($data['occasions'] ?? null) && $data['occasions'] ? $data['occasions'] : ['casual'];
        $atmospheres = is_array($data['atmospheres'] ?? null) && $data['atmospheres'] ? $data['atmospheres'] : ['cozy'];
        $dietary = is_array($data['dietary'] ?? null) ? $data['dietary'] : [];
        $features = is_array($data['features'] ?? null) && $data['features'] ? $data['features'] : ['walk_in'];
        $dishes = is_array($data['signature_dishes'] ?? null) && $data['signature_dishes'] ? $data['signature_dishes'] : ["Chef's Seasonal Plate"];

         $slug = self::slugify($name);
        $stmt = $pdo->prepare(
            <<<'SQL'
            INSERT INTO restaurants (
                slug, name, tagline, description, cuisine, country, city, neighborhood, address,
                price_tier, avg_cost, currency_symbol, rating, review_count, hours, accent_color, hero_emoji,
                occasions_json, atmospheres_json, dietary_json, features_json, signature_dishes_json
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            SQL
        );
        $stmt->execute([
            $slug,
            $name,
            $tagline,
            trim((string) ($data['description'] ?? $tagline)),
            $cuisine,
            $country,
            $city,
            $neighborhood,
            $address,
            $priceTier,
            $avgCost,
            $currencySymbol,
            4.8,
            1,
            trim((string) ($data['hours'] ?? 'Daily • 12:00 PM – 10:00 PM')),
            trim((string) ($data['accent_color'] ?? '#9B3D2F')),
            trim((string) ($data['hero_emoji'] ?? '🍽️')),
            json_encode($occasions),
            json_encode($atmospheres),
            json_encode($dietary),
            json_encode($features),
            json_encode($dishes),
        ]);

         $id = (int) $pdo->lastInsertId();
        $rowStmt = $pdo->prepare('SELECT * FROM restaurants WHERE id = ?');
        $rowStmt->execute([$id]);
        $row = $rowStmt->fetch();
        $item = Database::rowToRestaurant($row);
        $item['cuisine_label'] = Recommender::CUISINE_LABELS[$item['cuisine']] ?? ucfirst($item['cuisine']);
        $item['is_favorite'] = false;
        return ['status' => 201, 'data' => ['restaurant' => $item]];
    }

     /**
     * @param array<string, mixed> $prefs
         * @return array{status: int, data: array<string, mixed>}
     */
    private static function recommend(PDO $pdo, array $prefs): array
    {
        $limit = max(1, min(10, (int) ($prefs['limit'] ?? 4)));
        $country = trim((string) ($prefs['country'] ?? 'any'));
        $rows = $pdo->query('SELECT * FROM restaurants')->fetchAll();
        $favRows = $pdo->query('SELECT restaurant_id FROM favorites')->fetchAll();
        $favIds = array_flip(array_map(static fn (array $r) => (int) $r['restaurant_id'], $favRows));

          $allRestaurants = array_map(static fn (array $r) => Database::rowToRestaurant($r), $rows);

           $countryMatched = true;
        $pool = $allRestaurants;
        if ($country !== '' && $country !== 'any') {
            $filtered = array_values(array_filter(
                $allRestaurants,
                static fn (array $r) => strcasecmp($r['country'], $country) === 0
            ));
            if ($filtered) {
                $pool = $filtered;
            } else {
                $countryMatched = false;
            }
        }

          $ranked = Recommender::recommend($pool, $prefs, $limit);
        foreach ($ranked as &$item) {
            $item['is_favorite'] = isset($favIds[$item['id']]);
        }
        unset($item);
        if ($ranked) {
            $hist = $pdo->prepare('INSERT INTO quiz_history (answers_json, top_restaurant_id, top_score) VALUES (?, ?, ?)');
            $hist->execute([json_encode($prefs), $ranked[0]['id'], $ranked[0]['match_score']]);
        }

          return [
            'status' => 200,
            'data' => [
                'top_match' => $ranked[0] ?? null,
                'alternatives' => count($ranked) > 1 ? array_slice($ranked, 1) : [],
                'total_evaluated' => count($pool),
                'country' => $country,
                'country_matched' => $countryMatched,
            ],
        ];
    }

      /**
     * @return array{status: int, data: array<string, mixed>}
     */
    private static function getFavorites(PDO $pdo): array
    {
        $rows = $pdo->query(
            <<<'SQL'
            SELECT r.* FROM restaurants r
            INNER JOIN favorites f ON f.restaurant_id = r.id
            ORDER BY f.created_at DESC
            SQL
        )->fetchAll();
        $items = [];
        foreach ($rows as $row) {
            $item = Database::rowToRestaurant($row);
            $item['cuisine_label'] = Recommender::CUISINE_LABELS[$item['cuisine']] ?? ucfirst($item['cuisine']);
            $item['is_favorite'] = true;
            $items[] = $item;
        }

          return ['status' => 200, 'data' => ['favorites' => $items]];
    }

     /**
     * @return array{status: int, data: array<string, mixed>}
     */
    private static function toggleFavorite(PDO $pdo, int $restaurantId): array
    {
        if ($restaurantId <= 0) {
            return ['status' => 400, 'data' => ['error' => 'Invalid restaurant id']];
        }
        $existsStmt = $pdo->prepare('SELECT id FROM restaurants WHERE id = ?');
        $existsStmt->execute([$restaurantId]);
        if (!$existsStmt->fetch()) {
            return ['status' => 404, 'data' => ['error' => 'Restaurant not found']];
        }

          $favStmt = $pdo->prepare('SELECT id FROM favorites WHERE restaurant_id = ?');
        $favStmt->execute([$restaurantId]);
        if ($favStmt->fetch()) {
            $del = $pdo->prepare('DELETE FROM favorites WHERE restaurant_id = ?');
            $del->execute([$restaurantId]);
            $isFavorite = false;
        } else {
            $ins = $pdo->prepare('INSERT INTO favorites (restaurant_id) VALUES (?)');
            $ins->execute([$restaurantId]);
            $isFavorite = true;
        }

         return ['status' => 200, 'data' => ['restaurant_id' => $restaurantId, 'is_favorite' => $isFavorite]];
    }

      /**
     * @return array{status: int, data: array<string, mixed>}
     */
    private static function listReservations(PDO $pdo): array
    {
        $rows = $pdo->query(
            <<<'SQL'
            SELECT res.*, r.name AS restaurant_name, r.country, r.city, r.neighborhood, r.address, r.hero_emoji, r.price_tier
            FROM reservations res
            INNER JOIN restaurants r ON r.id = res.restaurant_id
            ORDER BY res.visit_date ASC, res.visit_time ASC, res.created_at DESC
            SQL
        )->fetchAll();

          $reservations = array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'restaurant_id' => (int) $row['restaurant_id'],
                'restaurant_name' => (string) $row['restaurant_name'],
                'country' => (string) ($row['country'] ?? ''),
                'city' => (string) ($row['city'] ?? ''),
                'neighborhood' => (string) $row['neighborhood'],
                'address' => (string) $row['address'],
                'hero_emoji' => (string) $row['hero_emoji'],
                'price_symbol' => str_repeat('$', (int) $row['price_tier']),
                'guest_name' => (string) $row['guest_name'],
                'party_size' => (int) $row['party_size'],
                'visit_date' => (string) $row['visit_date'],
                'visit_time' => (string) $row['visit_time'],
                'notes' => (string) $row['notes'],
                'confirmation_code' => (string) $row['confirmation_code'],
            ];
        }, $rows);

          return ['status' => 200, 'data' => ['reservations' => $reservations]];
    }

    /**
     * @param array<string, mixed> $data
     * @return array{status: int, data: array<string, mixed>}
     */
    private static function createReservation(PDO $pdo, array $data): array
    {
        $restaurantIdRaw = $data['restaurant_id'] ?? null;
        $partySizeRaw = $data['party_size'] ?? 2;
        if (!is_numeric($restaurantIdRaw) || !is_numeric($partySizeRaw)) {
            return ['status' => 400, 'data' => ['error' => 'Invalid restaurant_id or party_size']];
        }

                $guestName = trim((string) ($data['guest_name'] ?? ''));
        $visitDate = trim((string) ($data['visit_date'] ?? ''));
        $visitTime = trim((string) ($data['visit_time'] ?? ''));
        $notes = trim((string) ($data['notes'] ?? ''));

        if ($guestName === '' || $visitDate === '' || $visitTime === '') {
            return ['status' => 400, 'data' => ['error' => 'Guest name, date, and time are required.']];
        }
        if ($partySize < 1 || $partySize > 20) {
            return ['status' => 400, 'data' => ['error' => 'Party size must be between 1 and 20.']];
        }

        $restStmt = $pdo->prepare('SELECT id, name, country, city, neighborhood, address, hero_emoji FROM restaurants WHERE id = ?');
        $restStmt->execute([$restaurantId]);
        $rest = $restStmt->fetch();
        if (!$rest) {
            return ['status' => 404, 'data' => ['error' => 'Restaurant not found']];
        }

 $code = self::confirmationCode();
        $ins = $pdo->prepare(
            <<<'SQL'
            INSERT INTO reservations (
                restaurant_id, guest_name, party_size, visit_date, visit_time, notes, confirmation_code
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
            SQL
        );
        $ins->execute([$restaurantId, $guestName, $partySize, $visitDate, $visitTime, $notes, $code]);
        $resId = (int) $pdo->lastInsertId();

         return [
            'status' => 201,
            'data' => [
                'reservation' => [
                    'id' => $resId,
                    'restaurant_id' => $restaurantId,
                    'restaurant_name' => (string) $rest['name'],
                    'country' => (string) ($rest['country'] ?? ''),
                    'city' => (string) ($rest['city'] ?? ''),
                    'neighborhood' => (string) $rest['neighborhood'],
                    'address' => (string) $rest['address'],
                    'hero_emoji' => (string) $rest['hero_emoji'],
                    'guest_name' => $guestName,
                    'party_size' => $partySize,
                    'visit_date' => $visitDate,
                    'visit_time' => $visitTime,
                    'notes' => $notes,
                    'confirmation_code' => $code,
                ],
            ],
        ];
    }

     /**
     * @return array{status: int, data: array<string, mixed>}
     */
    private static function deleteReservation(PDO $pdo, int $reservationId): array
    {
        if ($reservationId <= 0) {
            return ['status' => 400, 'data' => ['error' => 'Invalid reservation id']];
        }
        $stmt = $pdo->prepare('DELETE FROM reservations WHERE id = ?');
        $stmt->execute([$reservationId]);
        if ($stmt->rowCount() === 0) {
            return ['status' => 404, 'data' => ['error' => 'Reservation not found']];
        }
        return ['status' => 200, 'data' => ['deleted' => $reservationId]];
    }

     private static function slugify(string $name): string
    {
        $base = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
        if ($base === '') {
            $base = 'restaurant';
        }
        $suffix = substr(bin2hex(random_bytes(2)), 0, 4);
        return $base . '-' . $suffix;
    }

     private static function confirmationCode(): string
    {
        $letters = chr(random_int(65, 90)) . chr(random_int(65, 90));
        $digits = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        return 'MM-' . $letters . $digits;
    }
}