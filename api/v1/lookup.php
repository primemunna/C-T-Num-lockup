<?php
declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

use PhoneApi\Auth;
use PhoneApi\RateLimit;
use PhoneApi\Helpers;
use PhoneApi\Response;
use PhoneApi\PhoneService;

Helpers::handleCors();
Helpers::enforceMethod('GET');

Auth::authenticate();
RateLimit::check();

$phone = $_GET['phone'] ?? null;
$country = $_GET['country'] ?? null;

if (empty($phone) || !is_string($phone)) {
    Response::error(
        'The query parameter "phone" is required. Example: /api/v1/lookup?phone=+919876543210',
        400,
        'MISSING_PHONE_PARAMETER'
    );
}

$phoneService = new PhoneService();
$result = $phoneService->process($phone, is_string($country) ? $country : null);

if (!$result['valid'] && !$result['possible']) {
    Response::error(
        'Invalid phone number provided.',
        422,
        'INVALID_PHONE_NUMBER',
        $result
    );
}

Response::success($result);
