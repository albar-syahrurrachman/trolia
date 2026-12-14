<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Exports\BarangTemplateExport;
use App\Imports\BarangImport;
use App\Models\Barang;
use App\Models\BarangFoto;
use App\Models\KategoriBarang;
use App\Models\StokBarang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

class BarangController extends Controller
{
    public function index()
    {
        $barangs = Barang::with(['kategori', 'stokBarang'])->get();
        return view('admin.barang.index', compact('barangs'));
    }

    public function data()
    {
        $barangs = Barang::with(['kategori', 'stokBarang'])->get();

        return response()->json(
            $barangs->map(function ($barang) {
                return [
                    'id' => $barang->id,
                    'nama' => $barang->nama,
                    'foto' => $barang->foto ? asset('storage/' . $barang->foto) : null,
                    'kategori_nama' => $barang->kategori->nama ?? '-',
                    'harga' => $barang->harga,
                    'harga_silver' => $barang->harga_silver,
                    'harga_gold' => $barang->harga_gold,
                    'satuan' => $barang->satuan,
                    'stok' => $barang->stokBarang->jumlah ?? 0,
                    'is_aktif' => (bool) $barang->is_aktif,
                ];
            })
        );
    }

    public function create()
    {
        $kategoris = KategoriBarang::all();
        return view('admin.barang.create', compact('kategoris'));
    }

    public function showImport()
    {
        return view('admin.barang.import', ['failures' => []]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx|max:10240',
        ]);

        $barangImport = new BarangImport();

        try {
            Excel::import($barangImport, $request->file('file'));
        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            $failureMessages = collect($e->failures())
                ->map(function ($failure): string {
                    return 'Baris ' . $failure->row() . ' (' . $failure->attribute() . '): '
                        . implode(', ', $failure->errors());
                })
                ->implode(' | ');
            $message = $failureMessages !== ''
                ? 'Validasi gagal: ' . $failureMessages
                : $e->getMessage();

            $this->logImportError($message);

            return redirect()->back()
                ->withInput()
                ->with('error', $message);
        } catch (Throwable $e) {
            $this->logImportError($e->getMessage(), $e);

            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $failures = $barangImport->failures();

        if (count($failures) > 0) {
            $failureMessages = collect($failures)
                ->map(function ($failure): string {
                    return 'Baris ' . $failure->row() . ' (' . $failure->attribute() . '): '
                        . implode(', ', $failure->errors());
                })
                ->implode(' | ');

            $this->logImportError($failureMessages);

            return redirect()->back()
                ->withInput()
                ->with('error', 'Validasi gagal: ' . $failureMessages);
        }

        return redirect()->route('admin.barang.index')
            ->with('success', 'Produk berhasil diimport dari Excel.');
    }

    private function logImportError(string $message, ?Throwable $exception = null): void
    {
        $logMessage = 'Barang import error: ' . ($message !== '' ? $message : 'Unknown error');

        try {
            Log::error($logMessage, $exception ? ['exception' => $exception] : []);
            return;
        } catch (Throwable $loggingException) {
            $logMessage .= ' | Logging error: ' . $loggingException->getMessage();
        }

        $logPath = storage_path('logs/laravel.log');
        @file_put_contents(
            $logPath,
            '[' . date('Y-m-d H:i:s') . '] local.ERROR: ' . $logMessage . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }

    public function downloadTemplate()
    {
        $filename = 'Template Import Produk Trolia.xlsx';

        try {
            return Excel::download(new BarangTemplateExport(), $filename);
        } catch (Throwable $exception) {
            report($exception);

            return response()->streamDownload(function () {
                $spreadsheet = new Spreadsheet();
                $sheet = $spreadsheet->getActiveSheet();
                $rows = [
                    ['Nama Produk', 'Kategori', 'Harga Bronze', 'Harga Silver', 'Harga Gold', 'Satuan', 'Merek', 'Berat', 'Stok', 'Deskripsi', 'is_aktif'],
                    ['Contoh Produk', 'Nama Kategori', 10000, 9500, 9000, 'pcs', 'Merek', '1 kg', 10, 'Deskripsi produk', 1],
                ];
                $sheet->fromArray($rows);
                $sheet->getStyle('A1:K1')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '22C55E']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getStyle('A1:K2')->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'B7B7B7'],
                        ],
                    ],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(24);
                $sheet->getStyle('A2:K2')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getStyle('C2:E2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('I2:K2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                foreach (range('A', 'K') as $index => $column) {
                    $length = max(array_map(
                        static fn (array $row): int => mb_strlen((string) ($row[$index] ?? '')),
                        $rows
                    ));
                    $sheet->getColumnDimension($column)->setAutoSize(false);
                    $sheet->getColumnDimension($column)->setWidth(min(max($length + 3, 12), 32));
                }

                (new Xlsx($spreadsheet))->save('php://output');
            }, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]);
        }
    }

    public function store(Request $request)
    {
        $request->validate([
            'kategori_barang_id' => 'required|exists:kategori_barangs,id',
            'nama' => 'required|string|max:255',
            'harga' => 'required|numeric',
            'harga_silver' => 'required|numeric|min:0.01',
            'harga_gold' => 'nullable|numeric|min:0',
            'diskon_persen' => 'nullable|integer|min:1|max:99',
            'diskon_aktif' => 'nullable',
            'satuan' => 'required|string|max:100',
            'merek' => 'required|string|max:255',
            'berat' => 'required|string|max:100',
            'deskripsi' => 'nullable|string',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'fotos.*' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'is_aktif' => 'nullable',
        ]);

        DB::transaction(function () use ($request) {
            $data = $request->only([
                'kategori_barang_id', 'nama', 'harga', 'harga_silver', 'harga_gold', 'diskon_persen',
                'satuan', 'deskripsi', 'is_aktif', 'merek', 'berat'
            ]);
            $data['harga_gold'] = $request->filled('harga_gold') ? (float) $request->input('harga_gold') : null;
            $data['diskon_aktif'] = $request->has('diskon_aktif') ? 1 : 0;
            $data['is_aktif'] = $request->has('is_aktif') ? 1 : 0;

            // Handle foto thumbnail
            if ($request->hasFile('foto')) {
                Storage::disk('public')->makeDirectory('barang', 0755, true);
                $file = $request->file('foto');
                $filename = time() . '_' . $file->getClientOriginalName();
                $path = $file->storeAs('barang', $filename, 'public');
                $data['foto'] = $path;
            }

            $barang = Barang::create($data);

            // Handle foto galeri
            if ($request->hasFile('fotos')) {
                Storage::disk('public')->makeDirectory('barang/galeri', 0755, true);
                foreach ($request->file('fotos') as $i => $file) {
                    $filename = time() . '_' . $i . '_' . $file->getClientOriginalName();
                    $path = $file->storeAs('barang/galeri', $filename, 'public');
                    BarangFoto::create([
                        'barang_id' => $barang->id,
                        'foto' => $path,
                        'urutan' => $i,
                    ]);
                }
            }

            // Create stock record
            StokBarang::create([
                'barang_id' => $barang->id,
                'jumlah' => 0,
                'keterangan' => 'Stok dikelola melalui Manajemen Stok',
            ]);
        });

        return redirect('/admin/barang')->with('success', 'Produk berhasil ditambahkan!');
    }

    public function edit(Barang $barang)
    {
        $barang->load('fotos');
        $kategoris = KategoriBarang::all();
        return view('admin.barang.edit', compact('barang', 'kategoris'));
    }

    public function update(Request $request, Barang $barang)
    {
        $request->validate([
            'kategori_barang_id' => 'required|exists:kategori_barangs,id',
            'nama' => 'required|string|max:255',
            'harga' => 'required|numeric',
            'harga_silver' => 'required|numeric|min:0.01',
            'harga_gold' => 'nullable|numeric|min:0',
            'diskon_persen' => 'nullable|integer|min:1|max:99',
            'diskon_aktif' => 'nullable',
            'satuan' => 'required|string|max:100',
            'merek' => 'required|string|max:255',
            'berat' => 'required|string|max:100',
            'deskripsi' => 'nullable|string',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'fotos.*' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'is_aktif' => 'nullable',
        ]);

        DB::transaction(function () use ($request, $barang) {
            $data = $request->only([
                'kategori_barang_id', 'nama', 'harga', 'harga_silver', 'harga_gold', 'diskon_persen',
                'satuan', 'deskripsi', 'is_aktif', 'merek', 'berat'
            ]);
            $data['harga_gold'] = $request->filled('harga_gold') ? (float) $request->input('harga_gold') : null;
            $data['diskon_aktif'] = $request->has('diskon_aktif') ? 1 : 0;
            $data['is_aktif'] = $request->has('is_aktif') ? 1 : 0;

            // Handle foto thumbnail
            if ($request->hasFile('foto')) {
                Storage::disk('public')->makeDirectory('barang', 0755, true);
                if ($barang->foto && Storage::disk('public')->exists($barang->foto)) {
                    Storage::disk('public')->delete($barang->foto);
                }
                $file = $request->file('foto');
                $filename = time() . '_' . $file->getClientOriginalName();
                $path = $file->storeAs('barang', $filename, 'public');
                $data['foto'] = $path;
            }

            $barang->update($data);

            // Handle foto galeri baru (append)
            if ($request->hasFile('fotos')) {
                Storage::disk('public')->makeDirectory('barang/galeri', 0755, true);
                $lastUrutan = $barang->fotos()->max('urutan') ?? -1;
                foreach ($request->file('fotos') as $i => $file) {
                    $filename = time() . '_' . $i . '_' . $file->getClientOriginalName();
                    $path = $file->storeAs('barang/galeri', $filename, 'public');
                    BarangFoto::create([
                        'barang_id' => $barang->id,
                        'foto' => $path,
                        'urutan' => $lastUrutan + $i + 1,
                    ]);
                }
            }

        });

        return redirect('/admin/barang')->with('success', 'Produk berhasil diupdate!');
    }

    public function destroy(Barang $barang)
    {
        // Hapus foto thumbnail
        if ($barang->foto && Storage::disk('public')->exists($barang->foto)) {
            Storage::disk('public')->delete($barang->foto);
        }

        // Hapus foto galeri
        foreach ($barang->fotos as $foto) {
            if (Storage::disk('public')->exists($foto->foto)) {
                Storage::disk('public')->delete($foto->foto);
            }
        }

        $barang->delete();
        return redirect('/admin/barang')->with('success', 'Produk berhasil dihapus!');
    }

    public function bulkDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:barangs,id'],
        ]);
        $ids = array_map('intval', $validated['ids']);

        [$deletedCount, $photoPaths] = DB::transaction(function () use ($ids) {
            $barangs = Barang::with('fotos')
                ->whereKey($ids)
                ->lockForUpdate()
                ->get();

            if ($barangs->count() !== count($ids)) {
                throw ValidationException::withMessages([
                    'ids' => 'Sebagian produk yang dipilih sudah tidak tersedia. Muat ulang halaman dan coba lagi.',
                ]);
            }

            $photoPaths = $barangs
                ->flatMap(function (Barang $barang) {
                    return collect([$barang->foto])
                        ->merge($barang->fotos->pluck('foto'));
                })
                ->filter()
                ->unique()
                ->values()
                ->all();

            foreach ($barangs as $barang) {
                if (!$barang->delete()) {
                    throw new \RuntimeException('Produk gagal dihapus.');
                }
            }

            $referencedPhotoPaths = Barang::query()
                ->whereIn('foto', $photoPaths)
                ->pluck('foto')
                ->merge(
                    BarangFoto::query()
                        ->whereIn('foto', $photoPaths)
                        ->pluck('foto')
                )
                ->unique()
                ->all();

            $photoPaths = array_values(array_diff($photoPaths, $referencedPhotoPaths));

            return [$barangs->count(), $photoPaths];
        });

        $disk = Storage::disk('public');
        $failedPhotoPaths = [];
        foreach ($photoPaths as $photoPath) {
            if ($disk->exists($photoPath) && !$disk->delete($photoPath)) {
                $failedPhotoPaths[] = $photoPath;
            }
        }

        if ($failedPhotoPaths !== []) {
            Log::warning('Some product photos could not be removed after bulk deletion.', [
                'paths' => $failedPhotoPaths,
            ]);

            return redirect()->route('admin.barang.index')->with(
                'error',
                $deletedCount . ' produk berhasil dihapus, tetapi ' . count($failedPhotoPaths) . ' file foto gagal dihapus.'
            );
        }

        return redirect()->route('admin.barang.index')
            ->with('success', $deletedCount . ' produk berhasil dihapus.');
    }

    // Hapus satu foto galeri
    public function hapusFoto(Barang $barang, BarangFoto $foto)
    {
        if ($foto->barang_id !== $barang->id) {
            abort(403);
        }

        if (Storage::disk('public')->exists($foto->foto)) {
            Storage::disk('public')->delete($foto->foto);
        }

        $foto->delete();
        return redirect()->back()->with('success', 'Foto galeri berhasil dihapus!');
    }
}