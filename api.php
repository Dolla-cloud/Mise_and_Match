<?php
declare(strict_types=1);

require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/SeedData.php';
require_once __DIR__ . '/src/Recommender.php';
require_once __DIR__ . '/src/ApiHandler.php';

use MiseAndMatch\ApiHandler;
use MiseAndMatch\Database;

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$rawInput = file_get_contents('php://input');
$body = [];
if (is_string($rawInput) && trim($rawInput) !== '') {
    $decoded = json_decode($rawInput, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
        http_response_code(400);
        echo json_encode(
            ['error' => 'Invalid JSON request body', 'detail' => json_last_error_msg()],
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
        exit;
    }
    $body = $decoded;
}

try {
    $pdo = Database::bootstrap();
    $response = ApiHandler::handle(
        $pdo,
        (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
        $_GET,
        $body
    );

    $status = isset($response['status']) ? (int) $response['status'] : 200;
    $data = $response['data'] ?? [];

    http_response_code($status);
    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(
        ['error' => 'Internal server error', 'detail' => $e->getMessage()],
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
}