<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotifikasiPromo;
use App\Models\User;
use App\Services\FcmNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class NotifikasiPromoController extends Controller
{
    public function index()
    {
        $notifikasiPromos = NotifikasiPromo::orderBy('created_at', 'desc')->get();
        return view('admin.notifikasi-promo.index', compact('notifikasiPromos'));
    }

    public function data()
    {
        $notifikasiPromos = NotifikasiPromo::orderBy('created_at', 'desc')->get();

        return response()->json(
            $notifikasiPromos->map(function ($promo) {
                return [
                    'id' => $promo->id,
                    'judul' => $promo->judul,
                    'isi' => \Illuminate\Support\Str::limit($promo->isi, 80),
                    'gambar' => $promo->gambar ? asset('storage/' . $promo->gambar) : null,
                    'target' => $promo->target,
                    'created_at' => $promo->created_at->format('d M Y, H:i'),
                ];
            })
        );
    }

    public function create()
    {
        return view('admin.notifikasi-promo.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:255',
            'isi' => 'required|string',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $data = $request->only(['judul', 'isi']);
        $data['target'] = 'semua';
        $data['is_active'] = $request->has('is_active');

        if ($request->hasFile('gambar')) {
            Storage::disk('public')->makeDirectory('notifikasi-promo', 0755, true);
            $file = $request->file('gambar');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('notifikasi-promo', $filename, 'public');
            $data['gambar'] = $path;
        }

        $notifikasiPromo = NotifikasiPromo::create($data);

        if ($notifikasiPromo->is_active) {
            $recipients = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['pelanggan', 'mitra'])->where('guard_name', 'api'))->get();
            $fcmService = app(FcmNotificationService::class);

            foreach ($recipients as $user) {
                try {
                    $fcmService->sendToUser(
                        $user->id,
                        $notifikasiPromo->judul,
                        $notifikasiPromo->isi,
                        ['type' => 'promo', 'promo_id' => (string) $notifikasiPromo->id]
                    );
                } catch (\Throwable $e) {
                    Log::warning('FCM promo send failed', ['user_id' => $user->id]);
                }
            }
        }

        session()->flash('success', 'Promo berhasil dibuat' . ($notifikasiPromo->is_active ? ' dan dikirim.' : ' (belum aktif, notifikasi belum dikirim).'));

        return redirect('/admin/notifikasi-promo');
    }

    public function edit(NotifikasiPromo $notifikasiPromo)
    {
        return view('admin.notifikasi-promo.edit', compact('notifikasiPromo'));
    }

    public function update(Request $request, NotifikasiPromo $notifikasiPromo)
    {
        $request->validate([
            'judul' => 'required|string|max:255',
            'isi' => 'required|string',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $wasActive = $notifikasiPromo->is_active;

        $data = $request->only(['judul', 'isi']);
        $data['is_active'] = $request->has('is_active');

        if ($request->hasFile('gambar')) {
            Storage::disk('public')->makeDirectory('notifikasi-promo', 0755, true);

            if ($notifikasiPromo->gambar && Storage::disk('public')->exists($notifikasiPromo->gambar)) {
                Storage::disk('public')->delete($notifikasiPromo->gambar);
            }

            $file = $request->file('gambar');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('notifikasi-promo', $filename, 'public');
            $data['gambar'] = $path;
        }

        $notifikasiPromo->update($data);

        // Kirim FCM HANYA jika status berubah dari nonaktif ke aktif
        if (!$wasActive && $notifikasiPromo->is_active) {
            $recipients = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['pelanggan', 'mitra'])->where('guard_name', 'api'))->get();
            $fcmService = app(FcmNotificationService::class);

            foreach ($recipients as $user) {
                try {
                    $fcmService->sendToUser(
                        $user->id,
                        $notifikasiPromo->judul,
                        $notifikasiPromo->isi,
                        ['type' => 'promo', 'promo_id' => (string) $notifikasiPromo->id]
                    );
                } catch (\Throwable $e) {
                    Log::warning('FCM promo send failed', ['user_id' => $user->id]);
                }
            }
        }

        session()->flash('success', 'Promo berhasil diperbarui.');

        return redirect('/admin/notifikasi-promo');
    }

    public function destroy(NotifikasiPromo $notifikasiPromo)
    {
        $judul = $notifikasiPromo->judul;

        if ($notifikasiPromo->gambar && Storage::disk('public')->exists($notifikasiPromo->gambar)) {
            Storage::disk('public')->delete($notifikasiPromo->gambar);
        }

        $notifikasiPromo->delete();

        session()->flash('success', 'Promo berhasil dihapus.');

        return redirect('/admin/notifikasi-promo');
    }
}
