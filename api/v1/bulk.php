<?php
declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

use PhoneApi\Auth;
use PhoneApi\RateLimit;
use PhoneApi\Helpers;
use PhoneApi\Response;
use PhoneApi\PhoneService;

Helpers::handleCors();
Helpers::enforceMethod('POST');

Auth::authenticate();
RateLimit::check();

$input = Helpers::getJsonInput();

if (!isset($input['phones']) || !is_array($input['phones'])) {
    Response::error(
        'JSON payload must contain a "phones" array. Example: {"phones": ["+14155552671"]}',
        400,
        'INVALID_PAYLOAD'
    );
}

$phones = $input['phones'];
$count = count($phones);

if ($count === 0) {
    Response::error('The "phones" array cannot be empty.', 400, 'EMPTY_PHONES_LIST');
}

// Bulk processing limit to prevent resource exhaustion
$maxBulkSize = 50;
if ($count > $maxBulkSize) {
    Response::error(
        "Bulk request exceeds maximum permitted batch size of {$maxBulkSize} items.",
        413,
        'BATCH_SIZE_EXCEEDED'
    );
}

$phoneService = new PhoneService();
$defaultRegion = isset($input['country']) && is_string($input['country']) ? $input['country'] : null;

$results = [];
$validCount = 0;

foreach ($phones as $item) {
    if (!is_string($item) || trim($item) === '') {
        $results[] = [
            'input' => $item,
            'valid' => false,
            'error' => 'Item must be a non-empty string.'
        ];
        continue;
    }

    $processed = $phoneService->process($item, $defaultRegion);
    if (!empty($processed['valid'])) {
        $validCount++;
    }
    $results[] = $processed;
}

Response::success(
    $results,
    [
        'total' => $count,
        'valid' => $validCount,
        'invalid' => $count - $validCount
    ]
);
