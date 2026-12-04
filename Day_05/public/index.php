<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Controllers\TicketController;
use App\Exceptions\DatabaseException;
use App\Exceptions\InvalidAssigneeException;
use App\Exceptions\InvalidTicketDataException;
use App\Exceptions\InvalidTicketStatusTransitionException;
use App\Exceptions\TicketNotFoundException;
use App\Repositories\Database;
use App\Repositories\PdoTicketRepository;
use App\Services\TicketService;
use Dotenv\Dotenv;

header('Content-Type: application/json; charset=utf-8');

$sendJson = static function (int $statusCode, array $payload): void {
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
};

try {
    $rootPath = dirname(__DIR__);
    $dotenv = Dotenv::createImmutable($rootPath);
    $dotenv->load();
    $dotenv->required(['DB_HOST', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD']);

    $pdo = Database::connect(require $rootPath . '/config/database.php');
    $controller = new TicketController(
        new TicketService(
            new PdoTicketRepository($pdo)
        )
    );

    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

    $rawBody = file_get_contents('php://input');
    $body = [];
    if (is_string($rawBody) && trim($rawBody) !== '') {
        $decoded = json_decode($rawBody, true);
        if (!is_array($decoded)) {
            throw new InvalidTicketDataException('Request body must be valid JSON.');
        }
        $body = $decoded;
    }

    require_once $rootPath . '/routes/api.php';
    $result = handleApiRequest($method, $uriPath, $controller, $_GET, $body);

    $sendJson($result['status'], $result['data']);
} catch (
    InvalidTicketDataException |
    InvalidTicketStatusTransitionException |
    InvalidAssigneeException $e
) {
    $sendJson(422, ['error' => $e->getMessage()]);
} catch (TicketNotFoundException $e) {
    $sendJson(404, ['error' => $e->getMessage()]);
} catch (DatabaseException $e) {
    error_log((string) $e);
    $sendJson(500, ['error' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log((string) $e);
    $sendJson(500, ['error' => 'Internal server error.']);
}
