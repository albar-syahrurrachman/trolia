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