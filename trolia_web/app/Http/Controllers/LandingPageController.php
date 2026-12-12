<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\Response;

class LandingPageController extends Controller
{
    public function __invoke(): Response
    {
        $landingPagePath = public_path('panduan/index.html');

        abort_unless(is_file($landingPagePath), 404, 'Landing page tidak ditemukan.');

        $html = file_get_contents($landingPagePath);
        abort_if($html === false, 500, 'Landing page gagal dimuat.');

        $html = preg_replace_callback(
            '~\b(href|src|poster)=(["\'])([^"\']+)\2~i',
            static function (array $matches): string {
                $url = $matches[3];
                if (preg_match('~^(?:[a-z][a-z0-9+.-]*:|//|/|#)~i', $url)) {
                    return $matches[0];
                }

                return $matches[1] . '=' . $matches[2] . '/panduan/' . ltrim($url, '/') . $matches[2];
            },
            $html,
        );

        abort_if($html === null, 500, 'Landing page gagal diproses.');

        return response($html, Response::HTTP_OK)
            ->header('Content-Type', 'text/html; charset=UTF-8');
    }
}
