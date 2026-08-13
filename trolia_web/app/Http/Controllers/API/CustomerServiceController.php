<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class CustomerServiceController extends Controller
{
    public function sendEmail(Request $request)
    {
        $request->validate([
            'nama'    => 'required|string',
            'no_hp'   => 'required|string',
            'email'   => 'required|email',
            'pesan'   => 'required|string',
        ]);

        try {
            Mail::send([], [], function ($message) use ($request) {
                $message->to('coglinetech@gmail.com')
                    ->subject('Bantuan dari Aplikasi Trolia')
                    ->html("
                        <h3>Pesan dari Customer Trolia</h3>
                        <p><strong>Nama:</strong> {$request->nama}</p>
                        <p><strong>Nomor HP:</strong> {$request->no_hp}</p>
                        <p><strong>Email:</strong> {$request->email}</p>
                        <hr>
                        <p><strong>Pesan:</strong></p>
                        <p>{$request->pesan}</p>
                    ");
            });

            return response()->json([
                'success' => true,
                'message' => 'Pesan berhasil dikirim',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim pesan, coba lagi',
            ], 500);
        }
    }
}