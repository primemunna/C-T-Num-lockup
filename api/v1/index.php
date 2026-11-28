<?php
declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

use PhoneApi\Response;
use PhoneApi\Helpers;

Helpers::handleCors();
Helpers::enforceMethod('GET');

Response::success([
    'name' => 'Advanced Phone Information API',
    'version' => '1.0.0',
    'status' => 'operational',
    'author' => 'Phone API Engineering',
    'endpoints' => [
        'GET /api/v1' => 'API specifications and status',
        'GET /api/v1/lookup?phone={number}&country={iso2}' => 'Single telephone number inspection',
        'POST /api/v1/bulk' => 'Bulk phone number inspection (JSON array)',
        'GET /api/v1/profile?phone={number}' => 'Verified profile lookup (consented information only)'
    ],
    'supported_features' => [
        'e164_parsing',
        'country_detection',
        'carrier_identification',
        'timezone_mapping',
        'strict_rfc_validation',
        'rate_limiting',
        'api_key_authentication'
    ]
]);
