<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LandingAssetController extends Controller
{
    public function show(?string $path = null): BinaryFileResponse
    {
        $directory = realpath(public_path('panduan'));
        abort_if($directory === false, 404, 'Folder aset panduan tidak ditemukan.');

        $path = $path ?: 'index.html';
        $assetPath = realpath($directory . DIRECTORY_SEPARATOR . $path);
        abort_if(
            $assetPath === false
                || !str_starts_with($assetPath, $directory . DIRECTORY_SEPARATOR)
                || !is_file($assetPath),
            404,
            'Aset panduan tidak ditemukan.',
        );

        return response()->file($assetPath, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
