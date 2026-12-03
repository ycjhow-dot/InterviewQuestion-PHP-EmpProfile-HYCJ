<?php
declare(strict_types=1);

require __DIR__ . '/../../src/EmployeeValidator.php';
require __DIR__ . '/../../src/EmployeeRepository.php';

// "today" for the age/hire-date rules must match the users' calendar, not the server's UTC clock
date_default_timezone_set('Asia/Kuala_Lumpur');
header('Content-Type: application/json; charset=utf-8');

function respond(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

$repo = new EmployeeRepository(__DIR__ . '/../../data/employees.json');

try {
    switch ($_SERVER['REQUEST_METHOD']) {
        case 'GET':
            respond(200, ['data' => $repo->all()]);
        case 'POST':
            $input = json_decode(file_get_contents('php://input') ?: '', true);
            if (!is_array($input)) {
                respond(400, ['message' => 'Request body must be a JSON object.']);
            }
            [$data, $errors] = EmployeeValidator::validate($input);
            if ($errors) {
                respond(422, ['message' => 'Validation failed.', 'errors' => $errors]);
            }
            respond(201, ['data' => $repo->add($data)]);
        default:
            header('Allow: GET, POST');
            respond(405, ['message' => 'Method not allowed.']);
    }
} catch (Throwable $ex) {
    error_log((string) $ex);
    respond(500, ['message' => 'Server error. Please try again.']);
}
