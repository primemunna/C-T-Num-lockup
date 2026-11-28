<?php
declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use PhoneApi\Response;
use PhoneApi\Helpers;

Helpers::handleCors();

// Parse request path
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$uri = rtrim($uri, '/');

// Root Health check endpoint for Render
if ($uri === '' || $uri === '/') {
    Response::json([
        'status' => 'healthy',
        'service' => 'Advanced Phone Information REST API',
        'timestamp' => time(),
        'docs' => '/api/v1'
    ], 200);
}

// Forward routing for clean URLs
switch ($uri) {
    case '/api/v1':
        require __DIR__ . '/api/v1/index.php';
        exit;
    case '/api/v1/lookup':
        require __DIR__ . '/api/v1/lookup.php';
        exit;
    case '/api/v1/bulk':
        require __DIR__ . '/api/v1/bulk.php';
        exit;
    case '/api/v1/profile':
        require __DIR__ . '/api/v1/profile.php';
        exit;
    default:
        Response::error('Endpoint not found.', 404, 'NOT_FOUND');
}
