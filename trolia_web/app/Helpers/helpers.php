<?php

if (!function_exists('format_phone_local')) {
    function format_phone_local(?string $phone): string
    {
        if (empty($phone)) {
            return '-';
        }

        $digits = preg_replace('/\D+/', '', $phone);
        if ($digits === null || $digits === '') {
            return '-';
        }

        if (str_starts_with($digits, '0062')) {
            return '0' . substr($digits, 4);
        }

        if (str_starts_with($digits, '62')) {
            return '0' . substr($digits, 2);
        }

        return str_starts_with($digits, '8') ? '0' . $digits : $digits;
    }
}

if (!function_exists('remove_plus_codes_from_address')) {
    function remove_plus_codes_from_address(?string $address): string
    {
        if ($address === null || trim($address) === '') {
            return '-';
        }

        $parts = array_map(
            static function (string $part): string {
                $withoutPlusCode = preg_replace(
                    '/\b[23456789CFGHJMPQRVWX]{2,8}\+[23456789CFGHJMPQRVWX]{2,3}\b/i',
                    '',
                    $part,
                );

                return trim(preg_replace('/\s+/', ' ', $withoutPlusCode ?? ''));
            },
            explode(',', $address),
        );
        $parts = array_filter($parts, static fn (string $part): bool => $part !== '');

        return $parts === [] ? '-' : implode(', ', $parts);
    }
}