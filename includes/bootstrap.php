<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Strict',
    ]);
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Task.php';
require_once __DIR__ . '/../classes/Category.php';
require_once __DIR__ . '/../classes/Priority.php';
require_once __DIR__ . '/../classes/Status.php';
require_once __DIR__ . '/../classes/Tag.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function db(): PDO
{
    static $connection = null;
    if (!$connection) {
        $connection = Database::connect();
    }
    return $connection;
}

function jsonResponse(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function requirePost(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
    }
}

function requestData(): array
{
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) {
        jsonResponse(['success' => false, 'message' => 'Invalid JSON request.'], 400);
    }
    return $data;
}

function requireCsrf(): void
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        jsonResponse(['success' => false, 'message' => 'Security token expired. Refresh the page and try again.'], 419);
    }
}

function positiveInt(mixed $value, string $label): int
{
    $validated = filter_var($value, FILTER_VALIDATE_INT);
    if ($validated === false || $validated < 1) {
        throw new InvalidArgumentException("Please choose a valid {$label}.");
    }
    return $validated;
}

function cleanText(mixed $value, int $max, string $label, bool $required = false): string
{
    if (!is_string($value) && !is_numeric($value)) {
        throw new InvalidArgumentException("Invalid {$label}.");
    }
    $value = trim((string)$value);
    if ($required && $value === '') {
        throw new InvalidArgumentException("{$label} is required.");
    }
    if (mb_strlen($value) > $max) {
        throw new InvalidArgumentException("{$label} must be {$max} characters or fewer.");
    }
    return $value;
}

function validDateOrNull(mixed $value): ?string
{
    if ($value === null || $value === '') return null;
    if (!is_string($value)) throw new InvalidArgumentException('Invalid due date.');
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) {
        throw new InvalidArgumentException('Due date must use YYYY-MM-DD format.');
    }
    return $value;
}

function validLookup(PDO $pdo, string $table, int $id): bool
{
    $allowed = ['categories', 'priorities', 'statuses', 'tags'];
    if (!in_array($table, $allowed, true)) return false;
    $statement = $pdo->prepare("SELECT 1 FROM {$table} WHERE id = :id");
    $statement->execute(['id' => $id]);
    return (bool)$statement->fetchColumn();
}

function handleApi(callable $callback): void
{
    try {
        $callback();
    } catch (InvalidArgumentException $e) {
        jsonResponse(['success' => false, 'message' => $e->getMessage()], 422);
    } catch (Throwable $e) {
        error_log((string)$e);
        jsonResponse(['success' => false, 'message' => 'A server error occurred. Check the application log.'], 500);
    }
}
