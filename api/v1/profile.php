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

if (empty($phone) || !is_string($phone)) {
    Response::error(
        'Query parameter "phone" is required.',
        400,
        'MISSING_PHONE_PARAMETER'
    );
}

$phoneService = new PhoneService();
$parsed = $phoneService->process($phone);

if (!$parsed['valid']) {
    Response::error(
        'Invalid phone number provided.',
        422,
        'INVALID_PHONE_NUMBER'
    );
}

/**
 * PRIVACY COMPLIANCE:
 * Only voluntarily submitted, authorized, public or verified organization profile
 * details are returned. Arbitrary PII scraping is strictly prohibited.
 */
$profileRecord = [
    'phone' => $parsed['phone'],
    'country' => $parsed['country'],
    'country_code' => $parsed['country_code'],
    'verification_status' => 'unverified',
    'public_profile' => null,
    'registered_business' => null,
    'notice' => 'No voluntarily submitted public profile exists for this authorized subscriber.'
];

Response::success($profileRecord);
