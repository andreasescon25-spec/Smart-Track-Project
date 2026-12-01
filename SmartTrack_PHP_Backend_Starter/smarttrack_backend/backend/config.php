<?php
declare(strict_types=1);

/*
 * Smart Track shared backend configuration.
 * Update these values to match your XAMPP MySQL configuration.
 */
const DB_HOST = 'localhost';
const DB_NAME = 'smart_track';
const DB_USER = 'root';
const DB_PASS = '';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}

function input(): array {
    $raw = file_get_contents('php://input');
    $json = json_decode($raw ?: '', true);
    return is_array($json) ? $json : $_POST;
}

function respond(array $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function require_login(): void {
    if (empty($_SESSION['assistant_id']) || empty($_SESSION['store_id'])) {
        respond(['success' => false, 'message' => 'Please log in first.'], 401);
    }
}

function store_id(): int {
    require_login();
    return (int) $_SESSION['store_id'];
}

function positive_number(mixed $value, string $field): float {
    if (!is_numeric($value) || (float)$value <= 0) {
        respond(['success' => false, 'message' => "$field must be greater than zero."], 422);
    }
    return round((float)$value, 2);
}

function nonnegative_int(mixed $value, string $field): int {
    $n = filter_var($value, FILTER_VALIDATE_INT);
    if ($n === false || $n < 0) {
        respond(['success' => false, 'message' => "$field must be a whole number of zero or more."], 422);
    }
    return (int)$n;
}

function method(): string {
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

function action(): string {
    return strtolower(trim((string)($_GET['action'] ?? input()['action'] ?? 'list')));
}

function ensure_same_store(PDO $pdo, string $table, string $idColumn, int $id, int $storeId): bool {
    $stmt = $pdo->prepare("SELECT 1 FROM `$table` WHERE `$idColumn` = ? AND store_id = ? LIMIT 1");
    $stmt->execute([$id, $storeId]);
    return (bool)$stmt->fetchColumn();
}
