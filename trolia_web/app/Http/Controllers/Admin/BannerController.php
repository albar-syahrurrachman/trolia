<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BannerController extends Controller
{
    public function index()
    {
        $banners = Banner::orderBy('urutan', 'asc')->orderBy('created_at', 'desc')->get();
        return view('admin.banner.index', compact('banners'));
    }

    public function data()
    {
        $banners = Banner::orderBy('urutan', 'asc')->orderBy('created_at', 'desc')->get();

        return response()->json(
            $banners->map(function ($banner) {
                return [
                    'id' => $banner->id,
                    'gambar' => asset('storage/' . $banner->gambar),
                    'urutan' => $banner->urutan,
                    'is_active' => (bool) $banner->is_active,
                    'created_at' => $banner->created_at->format('d M Y, H:i'),
                ];
            })
        );
    }

    public function create()
    {
        return view('admin.banner.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'gambar' => 'required|image|mimes:jpeg,png,jpg|max:2048',
            'urutan' => 'nullable|integer',
        ]);

        Storage::disk('public')->makeDirectory('banner', 0755, true);
        $file = $request->file('gambar');
        $filename = time() . '_' . $file->getClientOriginalName();
        $path = $file->storeAs('banner', $filename, 'public');

        Banner::create([
            'gambar' => $path,
            'urutan' => $request->urutan ?? 0,
            'is_active' => $request->has('is_active'),
        ]);

        session()->flash('success', 'Banner berhasil ditambahkan.');
        return redirect('/admin/banner');
    }

    public function edit(Banner $banner)
    {
        return view('admin.banner.edit', compact('banner'));
    }

    public function update(Request $request, Banner $banner)
    {
        $request->validate([
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'urutan' => 'nullable|integer',
        ]);

        $data = [
            'urutan' => $request->urutan ?? 0,
            'is_active' => $request->has('is_active'),
        ];

        if ($request->hasFile('gambar')) {
            Storage::disk('public')->makeDirectory('banner', 0755, true);
            if ($banner->gambar && Storage::disk('public')->exists($banner->gambar)) {
                Storage::disk('public')->delete($banner->gambar);
            }
            $file = $request->file('gambar');
            $filename = time() . '_' . $file->getClientOriginalName();
            $data['gambar'] = $file->storeAs('banner', $filename, 'public');
        }

        $banner->update($data);
        session()->flash('success', 'Banner berhasil diperbarui.');
        return redirect('/admin/banner');
    }

    public function destroy(Banner $banner)
    {
        if ($banner->gambar && Storage::disk('public')->exists($banner->gambar)) {
            Storage::disk('public')->delete($banner->gambar);
        }
        $banner->delete();
        session()->flash('success', 'Banner berhasil dihapus.');
        return redirect('/admin/banner');
    }
}
