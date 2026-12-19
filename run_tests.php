<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Database.php';
require_once dirname(__DIR__) . '/src/SeedData.php';
require_once dirname(__DIR__) . '/src/Recommender.php';
require_once dirname(__DIR__) . '/src/ApiHandler.php';

use MiseAndMatch\ApiHandler;
use MiseAndMatch\Database;
use MiseAndMatch\SeedData;

$passed = 0;
$failed = 0;
function assertTrue(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('Assertion failed: ' . $message);
    }
}

function assertEquals(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(
            sprintf('%s (expected %s, got %s)', $message, var_export($expected, true), var_export($actual, true))
        );
    }
}

function runTest(string $name, callable $fn): void
{
    global $passed, $failed;
    $tmpDb = tempnam(sys_get_temp_dir(), 'mm_test_') . '.db';
    try {
        $pdo = Database::bootstrap($tmpDb);
        $fn($pdo, $tmpDb);
        echo "PASS: {$name}\n";
        $passed++;
    } catch (Throwable $e) {
        echo "FAIL: {$name} -> {$e->getMessage()}\n";
        $failed++;
    } finally {
        $pdo = null;
        if (file_exists($tmpDb)) {
            @unlink($tmpDb);
        }
    }
}

runTest('health_and_meta', static function (PDO $pdo): void {
    $health = ApiHandler::handle($pdo, 'GET', ['endpoint' => 'health']);
    assertEquals(200, $health['status'], 'Health status code');
    assertEquals('ok', $health['data']['status'], 'Health payload status');
    assertEquals('Mise & Match', $health['data']['app'], 'App name');
    $meta = ApiHandler::handle($pdo, 'GET', ['endpoint' => 'meta']);
    assertEquals(200, $meta['status'], 'Meta status code');
    assertTrue(count($meta['data']['neighborhoods']) >= 5, 'Should return neighborhoods');
    assertTrue(count($meta['data']['countries']) >= 8, 'Should return multiple countries');
    assertEquals('Kenya', $meta['data']['countries'][0]['country'], 'Kenya should be listed prominently');
});

runTest('seed_is_idempotent', static function (PDO $pdo): void {
    $res = ApiHandler::handle($pdo, 'GET', ['endpoint' => 'restaurants']);
    assertEquals(count(SeedData::restaurants()), $res['data']['total'], 'Initial restaurant count');
    $insertedAgain = SeedData::seed($pdo);
    assertEquals(0, $insertedAgain, 'Second seed should insert 0 rows');
});

runTest('recommend_nairobi_kenya_date_night', static function (PDO $pdo): void {
    $res = ApiHandler::handle($pdo, 'POST', ['endpoint' => 'recommend'], [
        'country' => 'Kenya',
        'occasion' => 'date_night',
        'cuisine' => 'african',
        'budget' => '3',
        'atmosphere' => 'outdoor',
        'dietary' => [],
        'features' => ['reservations'],
        'limit' => 4,
    ]);

    assertEquals(200, $res['status'], 'Nairobi recommend status');
    $top = $res['data']['top_match'];
    assertEquals('Kenya', $top['country'], 'Top match must be in Kenya');
    assertEquals('Nairobi', $top['city'], 'Top match must be in Nairobi');
    assertEquals('talisman-karen', $top['slug'], 'Top match for Nairobi Karen outdoor date night');
    assertTrue(str_starts_with($top['formatted_cost'], 'KSh'), 'Cost formatted in KSh');
    foreach ($res['data']['alternatives'] as $alt) {
        assertEquals('Kenya', $alt['country'], 'All alternatives must stay within chosen country Kenya');
    }
});

runTest('recommend_united_kingdom_london', static function (PDO $pdo): void {
    $res = ApiHandler::handle($pdo, 'POST', ['endpoint' => 'recommend'], [
        'country' => 'United Kingdom',
        'occasion' => 'casual',
        'cuisine' => 'indian',
        'budget' => '2',
        'atmosphere' => 'cozy',
    ]);
    assertEquals(200, $res['status'], 'UK recommend status');
    assertEquals('United Kingdom', $res['data']['top_match']['country'], 'Top match must be in UK');
    assertEquals('London', $res['data']['top_match']['city'], 'Top match must be in London');
});

runTest('recommend_date_night_italian', static function (PDO $pdo): void {
    $res = ApiHandler::handle($pdo, 'POST', ['endpoint' => 'recommend'], [
        'occasion' => 'date_night',
        'cuisine' => 'italian',
        'budget' => '3',
        'atmosphere' => 'cozy',
        'dietary' => [],
        'features' => ['reservations'],
        'limit' => 4,
    ]);

     assertEquals(200, $res['status'], 'Recommend status');
    $top = $res['data']['top_match'];
    assertEquals('osteria-vespro', $top['slug'], 'Top match for cozy Italian date night');
    assertTrue($top['match_score'] >= 90, 'Top score should be >= 90');
    assertEquals(3, count($res['data']['alternatives']), 'Should return 3 alternatives');
});

runTest('recommend_strict_vegan_budget', static function (PDO $pdo): void {
    $res = ApiHandler::handle($pdo, 'POST', ['endpoint' => 'recommend'], [
        'occasion' => 'quick_bite',
        'cuisine' => 'any',
        'budget' => '1',
        'atmosphere' => 'any',
        'dietary' => ['vegan'],
        'features' => ['walk_in'],
        'limit' => 3,
    ]);
    $top = $res['data']['top_match'];
    assertTrue(in_array('vegan', $top['dietary'], true), 'Top match must support vegan');
    assertEquals(1, $top['price_tier'], 'Top match must be tier 1');
});

runTest('recommend_fine_dining_japanese', static function (PDO $pdo): void {
    $res = ApiHandler::handle($pdo, 'POST', ['endpoint' => 'recommend'], [
        'occasion' => 'date_night',
        'cuisine' => 'japanese',
        'budget' => '4',
        'atmosphere' => 'sleek',
        'dietary' => ['gluten_free'],
        'features' => ['reservations'],
    ]);
    assertEquals('omakase-shiro', $res['data']['top_match']['slug'], 'Top match for fine dining omakase');
});

runTest('favorites_toggle_flow', static function (PDO $pdo): void {
    $list = ApiHandler::handle($pdo, 'GET', ['endpoint' => 'restaurants']);
    $targetId = $list['data']['restaurants'][0]['id'];
    $on = ApiHandler::handle($pdo, 'POST', ['endpoint' => 'favorites', 'id' => $targetId]);
    assertEquals(true, $on['data']['is_favorite'], 'Favorite should turn on');

     $favs = ApiHandler::handle($pdo, 'GET', ['endpoint' => 'favorites']);
    assertEquals(1, count($favs['data']['favorites']), 'Favorites count should be 1');
    $off = ApiHandler::handle($pdo, 'POST', ['endpoint' => 'favorites', 'id' => $targetId]);
    assertEquals(false, $off['data']['is_favorite'], 'Favorite should turn off');
});

runTest('reservations_lifecycle_and_validation', static function (PDO $pdo): void {
    $list = ApiHandler::handle($pdo, 'GET', ['endpoint' => 'restaurants']);
    $targetId = $list['data']['restaurants'][0]['id'];
    $bad = ApiHandler::handle($pdo, 'POST', ['endpoint' => 'reservations'], ['restaurant_id' => $targetId]);
    assertEquals(400, $bad['status'], 'Missing guest/date/time should return 400');
     $created = ApiHandler::handle($pdo, 'POST', ['endpoint' => 'reservations'], [
        'restaurant_id' => $targetId,
        'guest_name' => 'Alex Rivera',
        'party_size' => 2,
        'visit_date' => '2026-12-01',
        'visit_time' => '7:00 PM',
        'notes' => 'Window table please',
    ]);
    assertEquals(201, $created['status'], 'Reservation created');
    $reservation = $created['data']['reservation'];
    assertTrue(str_starts_with($reservation['confirmation_code'], 'MM-'), 'Confirmation code starts with MM-');
    $listed = ApiHandler::handle($pdo, 'GET', ['endpoint' => 'reservations']);
    assertEquals(1, count($listed['data']['reservations']), 'One reservation listed');
    $deleted = ApiHandler::handle($pdo, 'DELETE', ['endpoint' => 'reservations', 'id' => $reservation['id']]);
    assertEquals(200, $deleted['status'], 'Reservation deleted');
    assertEquals(0, count(ApiHandler::handle($pdo, 'GET', ['endpoint' => 'reservations'])['data']['reservations']), 'Reservations empty after delete');
});

runTest('add_custom_country_restaurant_and_filter', static function (PDO $pdo): void {
    $created = ApiHandler::handle($pdo, 'POST', ['endpoint' => 'restaurants'], [
        'name' => 'Heaven Kigali',
        'cuisine' => 'african',
        'tagline' => 'Farm-to-table Rwandan fusion on a leafy terrace',
        'country' => 'Rwanda',
        'city' => 'Kigali',
        'neighborhood' => 'Kiyovu',
        'currency_symbol' => 'RWF ',
        'avg_cost' => 28000,
        'price_tier' => 3,
        'occasions' => ['date_night'],
        'atmospheres' => ['outdoor'],
    ]);
     assertEquals(201, $created['status'], 'Custom country restaurant created');
    $filtered = ApiHandler::handle($pdo, 'GET', ['endpoint' => 'restaurants', 'country' => 'Rwanda']);
    assertEquals(1, count($filtered['data']['restaurants']), 'Country filter finds custom Rwanda restaurant');
    assertEquals('Heaven Kigali', $filtered['data']['restaurants'][0]['name'], 'Restaurant name matches');
    $rec = ApiHandler::handle($pdo, 'POST', ['endpoint' => 'recommend'], [
        'country' => 'Rwanda',
        'occasion' => 'date_night',
        'cuisine' => 'african',
    ]);
    assertEquals('Rwanda', $rec['data']['top_match']['country'], 'Recommend filters to custom added country');
});

echo "\nTotal: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
