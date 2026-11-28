<?php
declare(strict_types=1);

namespace PhoneApi;

use libphonenumber\PhoneNumberUtil;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberToCarrierMapper;
use libphonenumber\PhoneNumberOfflineGeocoder;
use libphonenumber\PhoneNumberToTimeZonesMapper;
use libphonenumber\NumberParseException;

class PhoneService
{
    private PhoneNumberUtil $phoneUtil;
    private PhoneNumberToCarrierMapper $carrierMapper;
    private PhoneNumberOfflineGeocoder $geocoder;
    private PhoneNumberToTimeZonesMapper $timeZoneMapper;

    public function __construct()
    {
        $this->phoneUtil = PhoneNumberUtil::getInstance();
        $this->carrierMapper = PhoneNumberToCarrierMapper::getInstance();
        $this->geocoder = PhoneNumberOfflineGeocoder::getInstance();
        $this->timeZoneMapper = PhoneNumberToTimeZonesMapper::getInstance();
    }

    /**
     * Process, validate, and parse a phone number string.
     *
     * @param string $phoneNumber Input phone number (e.g. +919876543210 or national)
     * @param string|null $defaultRegion ISO 3166-1 alpha-2 default country code (e.g., 'IN', 'US')
     * @return array<string, mixed>
     */
    public function process(string $phoneNumber, ?string $defaultRegion = null): array
    {
        $cleanInput = trim($phoneNumber);
        if ($cleanInput === '') {
            return [
                'input' => $phoneNumber,
                'valid' => false,
                'error' => 'Phone number string cannot be empty.'
            ];
        }

        $regionCode = !empty($defaultRegion) ? strtoupper(trim($defaultRegion)) : 'ZZ';

        try {
            $proto = $this->phoneUtil->parse($cleanInput, $regionCode);
        } catch (NumberParseException $e) {
            return [
                'input' => $cleanInput,
                'phone' => null,
                'country' => null,
                'country_code' => null,
                'calling_code' => null,
                'valid' => false,
                'possible' => false,
                'international_format' => null,
                'national_format' => null,
                'number_type' => null,
                'carrier' => null,
                'timezone' => [],
                'parse_error' => $e->getMessage()
            ];
        }

        $isValid = $this->phoneUtil->isValidNumber($proto);
        $isPossible = $this->phoneUtil->isPossibleNumber($proto);
        $isoCountry = $this->phoneUtil->getRegionCodeForNumber($proto);
        $callingCode = '+' . $proto->getCountryCode();

        // Detect country name
        $countryName = null;
        if ($isoCountry) {
            $countryName = $this->geocoder->getDescriptionForNumber($proto, 'en');
            if (empty($countryName)) {
                $countryName = \Locale::getDisplayRegion('-' . $isoCountry, 'en') ?: $isoCountry;
            }
        }

        // Detect number type
        $typeInt = $this->phoneUtil->getNumberType($proto);
        $numberType = $this->mapNumberType($typeInt);

        // Detect SIM Carrier
        $carrier = $this->carrierMapper->getNameForNumber($proto, 'en');
        $carrier = !empty($carrier) ? $carrier : null;

        // Detect Timezones
        $timezones = $this->timeZoneMapper->getTimeZonesForNumber($proto);
        $timezonesArray = is_array($timezones) ? array_values($timezones) : [];

        // Formatting
        $internationalFormat = $this->phoneUtil->format($proto, PhoneNumberFormat::INTERNATIONAL);
        $nationalFormat = $this->phoneUtil->format($proto, PhoneNumberFormat::NATIONAL);
        $e164Format = $this->phoneUtil->format($proto, PhoneNumberFormat::E164);

        return [
            'phone' => $e164Format,
            'country' => $countryName,
            'country_code' => $isoCountry ?: null,
            'calling_code' => $callingCode,
            'valid' => $isValid,
            'possible' => $isPossible,
            'international_format' => $internationalFormat,
            'national_format' => $nationalFormat,
            'number_type' => $numberType,
            'carrier' => $carrier,
            'timezone' => $timezonesArray
        ];
    }

    /**
     * Map internal integer type to descriptive string.
     */
    private function mapNumberType(int $type): ?string
    {
        return match ($type) {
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
            default => null,
        };
    }
}
