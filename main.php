<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

require_once __DIR__ . '/vendor/autoload.php';

use libphonenumber\PhoneNumberUtil;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberOfflineGeocoder;
use libphonenumber\PhoneNumberToCarrierMapper;
use libphonenumber\PhoneNumberToTimeZonesMapper;
use libphonenumber\NumberParseException;

/**
 * Helper to emit standardized JSON responses and terminate execution.
 */
function send_json_response(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// 1. Validate HTTP request method
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($requestMethod, ['GET', 'POST'], true)) {
    send_json_response([
        'success' => false,
        'message' => "Method {$requestMethod} not allowed. Supported methods: GET, POST.",
        'data' => null
    ], 405);
}

// 2. Extract phone parameter from GET or POST
$rawPhone = '';
if ($requestMethod === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $rawPhone = $input['phone'] ?? $_POST['phone'] ?? '';
} else {
    $rawPhone = $_GET['phone'] ?? $_GET['number'] ?? '';
}

$rawPhone = trim((string)$rawPhone);

if ($rawPhone === '') {
    send_json_response([
        'success' => false,
        'message' => 'Please provide the phone number with country code (e.g. +919876543210, +261344603802).',
        'data' => null
    ], 400);
}

// Ensure the number contains sufficient digits
$digitsOnly = preg_replace('/\D/', '', $rawPhone);
if (strlen($digitsOnly) < 7) {
    send_json_response([
        'success' => false,
        'message' => 'Invalid phone number format. Minimum 7 digits required including country code.',
        'data' => null
    ], 400);
}

// 3. Normalize international dial prefix
$normalizedPhone = $rawPhone;
if (!str_starts_with($normalizedPhone, '+')) {
    if (str_starts_with($normalizedPhone, '00')) {
        $normalizedPhone = '+' . substr($normalizedPhone, 2);
    } else {
        $normalizedPhone = '+' . $normalizedPhone;
    }
}

// 4. Initialize PhoneNumber utilities
$phoneUtil       = PhoneNumberUtil::getInstance();
$geocoder        = PhoneNumberOfflineGeocoder::getInstance();
$carrierMapper   = PhoneNumberToCarrierMapper::getInstance();
$timeZoneMapper  = PhoneNumberToTimeZonesMapper::getInstance();

try {
    // Parse using ZZ (generic international parsing when '+' is present)
    $numberProto = $phoneUtil->parse($normalizedPhone, 'ZZ');
} catch (NumberParseException $e) {
    send_json_response([
        'success' => false,
        'message' => 'Failed to parse phone number: ' . $e->getMessage(),
        'data' => null
    ], 422);
}

// 5. Evaluate validity and structure
$isValidNumber  = $phoneUtil->isValidNumber($numberProto);
$isPossible     = $phoneUtil->isPossibleNumber($numberProto);
$regionIsoCode  = $phoneUtil->getRegionCodeForNumber($numberProto) ?: null;
$countryCallingCode = '+' . $numberProto->getCountryCode();

if (!$isPossible && !$isValidNumber) {
    send_json_response([
        'success' => false,
        'message' => "Invalid phone number or unrecognized country calling code for: {$rawPhone}.",
        'data' => null
    ], 422);
}

// 6. Format numbers according to telecommunications standards
$e164Format          = $phoneUtil->format($numberProto, PhoneNumberFormat::E164);
$internationalFormat = $phoneUtil->format($numberProto, PhoneNumberFormat::INTERNATIONAL);
$nationalFormat      = $phoneUtil->format($numberProto, PhoneNumberFormat::NATIONAL);
$cleanNationalNumber = preg_replace('/\D/', '', $nationalFormat);

// 7. Extract Geographic Region and Country Name
$countryName = null;
if ($regionIsoCode !== null) {
    $countryName = $geocoder->getDescriptionForNumber($numberProto, 'en');
    if (empty($countryName)) {
        $countryName = \Locale::getDisplayRegion('-' . $regionIsoCode, 'en') ?: $regionIsoCode;
    }
}

// 8. Extract Carrier Operator
$carrier = $carrierMapper->getNameForNumber($numberProto, 'en');
$carrier = !empty($carrier) ? trim($carrier) : null;

// 9. Extract Timezone mappings
$timezones = $timeZoneMapper->getTimeZonesForNumber($numberProto);
$timezoneList = is_array($timezones) ? array_values($timezones) : [];

// 10. Detect Line / Number Type
$typeInt = $phoneUtil->getNumberType($numberProto);
$numberType = match ($typeInt) {
    PhoneNumberType::FIXED_LINE => 'FIXED_LINE',
    PhoneNumberType::MOBILE => 'MOBILE',
    PhoneNumberType::FIXED_LINE_OR_MOBILE => 'FIXED_LINE_OR_MOBILE',
    PhoneNumberType::TOLL_FREE => 'TOLL_FREE',
    PhoneNumberType::PREMIUM_RATE => 'PREMIUM_RATE',
    PhoneNumberType::SHARED_COST => 'SHARED_COST',
    PhoneNumberType::VOIP => 'VOIP',
    PhoneNumberType::PERSONAL_NUMBER => 'PERSONAL_NUMBER',
    PhoneNumberType::PAGER => 'PAGER',
    PhoneNumberType::UAN => 'UAN',
    PhoneNumberType::VOICEMAIL => 'VOICEMAIL',
    default => 'UNKNOWN',
};

// 11. Profile details (Strict Privacy Compliance)
// Personal private data (e.g., Aadhaar, private email addresses, personal contacts) is never scraped.
// Only voluntarily registered/verified names or verified business identity are exposed.
$verifiedName  = null;
$verifiedImage = null;

// Optional: If an authorized enterprise carrier lookup URL & token is provided via environment variables
$authorizedProviderKey = getenv('AUTHORIZED_CARRIER_API_KEY');
if (!empty($authorizedProviderKey) && $authorizedProviderKey !== false) {
    // Example authorized API hook with strict SSL validation enabled
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => "https://api.authorized-provider.com/v1/lookup?phone=" . urlencode($e164Format),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $authorizedProviderKey,
            'Accept: application/json'
        ]
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response && $httpCode === 200) {
        $meta = json_decode($response, true);
        if (isset($meta['registered_name'])) {
            $verifiedName = $meta['registered_name'];
        }
        if (isset($meta['avatar_url'])) {
            $verifiedImage = $meta['avatar_url'];
        }
    }
}

// 12. Build final backwards-compatible & modernized response payload
$result = [
    'success' => true,
    'data' => [
        // Standardized fields
        'phone'                => $e164Format,
        'country'              => $countryName,
        'country_code'         => $regionIsoCode ? strtoupper($regionIsoCode) : null,
        'calling_code'         => $countryCallingCode,
        'valid'                => $isValidNumber,
        'possible'             => $isPossible,
        'international_format' => $internationalFormat,
        'national_format'      => $nationalFormat,
        'number_type'          => $numberType,
        'carrier'              => $carrier,
        'timezone'             => $timezoneList,

        // Backwards compatibility fields for legacy integrations
        'clean_national'       => $cleanNationalNumber,
        'address'              => $countryName ?: 'Unknown',
        'name'                 => $verifiedName,
        'image'                => $verifiedImage
    ]
];

send_json_response($result, 200);
