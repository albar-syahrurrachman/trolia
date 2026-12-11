<?php

if (!function_exists('format_phone_local')) {
    function format_phone_local(?string $phone): string
    {
        if (empty($phone)) {
            return '-';
        }
        if (str_starts_with($phone, '62')) {
            return '0' . substr($phone, 2);
        }
        return $phone;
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