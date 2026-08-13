@extends('admin.layouts.app')

@section('title', 'Edit Voucher')

@section('content')
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Edit Voucher</h5>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.voucher.update', $voucher->id) }}" method="POST" id="voucherForm">
                @csrf
                @method('PUT')

                <div class="border rounded-3 p-3 mb-4" style="background:#f8fafc;">
                    <div class="text-uppercase small text-muted fw-semibold mb-3">Info Dasar</div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="kode" class="form-label">Kode Voucher</label>
                            <input type="text" name="kode" id="kode" class="form-control" value="{{ old('kode', $voucher->kode) }}" placeholder="Contoh: DISKON10" required style="text-transform: uppercase;">
                            <small class="text-muted">Gunakan huruf kapital dan angka tanpa spasi.</small>
                            @error('kode')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="nama" class="form-label">Nama Voucher</label>
                            <input type="text" name="nama" id="nama" class="form-control" value="{{ old('nama', $voucher->nama) }}" placeholder="Contoh: Diskon 10% Semua Produk" required>
                            @error('nama')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="deskripsi" class="form-label">Deskripsi</label>
                            <textarea name="deskripsi" id="deskripsi" class="form-control" rows="3" placeholder="Contoh: Diskon untuk semua produk, berlaku sampai akhir bulan">{{ old('deskripsi', $voucher->deskripsi) }}</textarea>
                            @error('deskripsi')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <div class="border rounded-3 p-3 mb-4" style="background:#fff;">
                    <div class="text-uppercase small text-muted fw-semibold mb-3">Jenis & Nilai Diskon</div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="jenis" class="form-label">Jenis Voucher</label>
                            <select name="jenis" id="jenis" class="form-select" required onchange="toggleJenis()">
                                <option value="" disabled>Pilih jenis</option>
                                <option value="produk_tertentu" {{ old('jenis', $voucher->jenis) === 'produk_tertentu' ? 'selected' : '' }}>Produk Tertentu</option>
                                <option value="total_produk" {{ old('jenis', $voucher->jenis) === 'total_produk' ? 'selected' : '' }}>Total Produk</option>
                                <option value="ongkir" {{ old('jenis', $voucher->jenis) === 'ongkir' ? 'selected' : '' }}>Ongkir Pengiriman</option>
                            </select>
                            <div id="jenisInfoBox" class="alert alert-light border rounded-3 p-3 mt-2 mb-0" style="display:none; background:#eef6ff; border-color:#cfe0ff; color:#1e3a8a;">
                                <div id="jenisInfoText"></div>
                            </div>
                            @error('jenis')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="tipe_nilai" class="form-label">Tipe Nilai</label>
                            <select name="tipe_nilai" id="tipe_nilai" class="form-select" required onchange="toggleNilai()">
                                <option value="" disabled>Pilih tipe</option>
                                <option value="persen" {{ old('tipe_nilai', $voucher->tipe_nilai) === 'persen' ? 'selected' : '' }}>Persen</option>
                                <option value="nominal" {{ old('tipe_nilai', $voucher->tipe_nilai) === 'nominal' ? 'selected' : '' }}>Nominal</option>
                            </select>
                            @error('tipe_nilai')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="nilai_display" class="form-label">Nilai</label>
                            <div class="input-group">
                                <span class="input-group-text d-none" id="nilaiPrefix">Rp</span>
                                <input type="text" id="nilai_display" class="form-control" value="{{ old('nilai', $voucher->nilai !== null ? rtrim(rtrim(number_format((float) $voucher->nilai, 2, '.', ''), '0'), '.') : '') }}" placeholder="Contoh: 10 (artinya 10%)" required>
                                <span class="input-group-text d-none" id="nilaiSuffix">%</span>
                            </div>
                            <input type="hidden" name="nilai" id="nilai" value="{{ old('nilai', $voucher->nilai !== null ? rtrim(rtrim(number_format((float) $voucher->nilai, 2, '.', ''), '0'), '.') : '') }}">
                            @error('nilai')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6" id="maksimalPotonganWrapper" style="display:none;">
                            <label for="maksimal_potongan_display" class="form-label">Maksimal Potongan</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="text" id="maksimal_potongan_display" class="form-control" value="{{ old('maksimal_potongan', $voucher->maksimal_potongan !== null ? (int) $voucher->maksimal_potongan : '') }}" placeholder="Contoh: 20000">
                            </div>
                            <input type="hidden" name="maksimal_potongan" id="maksimal_potongan" value="{{ old('maksimal_potongan', $voucher->maksimal_potongan !== null ? (int) $voucher->maksimal_potongan : '') }}">
                            <small class="text-muted">Batas maksimal potongan supaya tidak terlalu besar. Contoh: diskon 10% tapi maksimal potongan Rp20.000. Kosongkan jika tidak ada batas.</small>
                            @error('maksimal_potongan')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="mt-3" id="produkListWrapper" style="display:none;">
                        <label class="form-label">Pilih Produk</label>
                        <div class="row g-2">
                            @foreach($barangs as $barang)
                                <div class="col-md-4">
                                    <div class="form-check" style="background:#f8fafc;border:1px solid #e2e8f0;padding:12px;border-radius:10px;">
                                        <input class="form-check-input" type="checkbox" name="produk_ids[]" value="{{ $barang->id }}" id="produk_{{ $barang->id }}"
                                            {{ in_array($barang->id, old('produk_ids', $selectedProdukIds)) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="produk_{{ $barang->id }}">{{ $barang->nama }}</label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        @error('produk_ids')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>

                    <div class="mt-3" id="ongkirInfo" style="display:none;">
                        <div style="background:#FFFBEB;border:1px solid #FDE68A;padding:12px;border-radius:10px;color:#92400E;">
                            💡 Diskon berlaku untuk biaya pengiriman. Otomatis hanya bisa dipakai untuk metode Delivery (tidak berlaku untuk Pickup, karena Pickup tidak ada biaya ongkir).
                        </div>
                    </div>
                </div>

                <div class="border rounded-3 p-3 mb-4" style="background:#f8fafc;">
                    <div class="text-uppercase small text-muted fw-semibold mb-3">Syarat Voucher</div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="minimal_belanja_display" class="form-label">Minimal Belanja</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="text" id="minimal_belanja_display" class="form-control" value="{{ old('minimal_belanja', $voucher->minimal_belanja !== null ? (int) $voucher->minimal_belanja : '') }}" placeholder="Contoh: 100000">
                            </div>
                            <input type="hidden" name="minimal_belanja" id="minimal_belanja" value="{{ old('minimal_belanja', $voucher->minimal_belanja !== null ? (int) $voucher->minimal_belanja : '') }}">
                            <small class="text-muted">Kosongkan jika voucher berlaku tanpa syarat minimal belanja.</small>
                            @error('minimal_belanja')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="limit_per_user" class="form-label">Limit Per User</label>
                            <input type="number" name="limit_per_user" id="limit_per_user" class="form-control" value="{{ old('limit_per_user', $voucher->limit_per_user) }}" min="1" required>
                            <small class="text-muted">Berapa kali 1 akun pelanggan/mitra boleh memakai voucher ini. Isi 1 jika hanya boleh sekali pakai per akun.</small>
                            @error('limit_per_user')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <div class="border rounded-3 p-3 mb-4" style="background:#fff;">
                    <div class="text-uppercase small text-muted fw-semibold mb-3">Waktu Berlaku</div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="tanggal_mulai" class="form-label">Tanggal Mulai</label>
                            <input type="text" name="tanggal_mulai" id="tanggal_mulai" class="form-control" value="{{ old('tanggal_mulai', optional($voucher->tanggal_mulai)->format('Y-m-d')) }}" autocomplete="off">
                            @error('tanggal_mulai')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="tanggal_berakhir" class="form-label">Tanggal Berakhir</label>
                            <input type="text" name="tanggal_berakhir" id="tanggal_berakhir" class="form-control" value="{{ old('tanggal_berakhir', optional($voucher->tanggal_berakhir)->format('Y-m-d')) }}" autocomplete="off">
                            <small class="text-muted">Kosongkan jika voucher tidak memiliki batas waktu.</small>
                            @error('tanggal_berakhir')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <div class="border rounded-3 p-3 mb-4" style="background:#f8fafc;">
                    <div class="text-uppercase small text-muted fw-semibold mb-3">Status</div>
                    <div class="mb-0 form-check">
                        <input type="checkbox" class="form-check-input" id="is_aktif" name="is_aktif" value="1" {{ old('is_aktif', $voucher->is_aktif) ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_aktif">Aktifkan Voucher</label>
                    </div>
                </div>

                <div id="voucherSummary" class="alert border rounded-3 p-3 mb-4" style="background:#fef3c7; border-color:#fcd34d; color:#92400E; font-size:1rem;">
                    <strong>📋 Ringkasan:</strong> <span id="voucherSummaryText">Silakan isi form untuk melihat preview voucher.</span>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-success" style="background:#2DB523;border:none;padding:8px 20px;border-radius:8px;color:#fff;font-weight:600;">
                        <i class="bi bi-check-lg"></i> Simpan
                    </button>
                    <a href="{{ route('admin.voucher.index') }}" class="btn btn-secondary" style="border:1px solid #cbd5e1;color:#475569;background:#fff;padding:8px 20px;border-radius:8px;">
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </div>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.js"></script>
    <script>
        function normalizeRawValue(value) {
            if (value === null || value === undefined) {
                return '';
            }

            let normalized = value.toString().trim().replace(/[^0-9.,]/g, '');
            if (!normalized) {
                return '';
            }

            if (normalized.indexOf(',') > -1 && normalized.indexOf('.') > -1) {
                normalized = normalized.replace(/\./g, '').replace(/,/g, '.');
            } else if (normalized.indexOf(',') > -1) {
                normalized = normalized.replace(/,/g, '.');
            } else if (normalized.indexOf('.') > -1) {
                normalized = normalized.replace(/\./g, '');
            }

            return normalized;
        }

        function stripTrailingZeros(rawValue) {
            return rawValue.toString().replace(/(\.\d*?[1-9])0+$|\.0+$/, '$1');
        }

        function formatCurrencyValue(rawValue) {
            const normalized = normalizeRawValue(rawValue);
            if (!normalized) {
                return '';
            }

            const number = Number(normalized);
            if (Number.isNaN(number)) {
                return '';
            }

            return new Intl.NumberFormat('id-ID', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 2,
            }).format(number);
        }

        function formatPercentValue(rawValue) {
            const normalized = normalizeRawValue(rawValue);
            if (!normalized) {
                return '';
            }

            const number = Number(normalized);
            if (Number.isNaN(number)) {
                return '';
            }

            return Number.isInteger(number) ? String(number) : stripTrailingZeros(number.toString());
        }

        function formatNumber(value) {
            if (value === null || value === undefined || value === '') {
                return '0';
            }
            const number = Number(value.toString().replace(/,/g, '.'));
            if (Number.isNaN(number)) {
                return '0';
            }
            return new Intl.NumberFormat('id-ID').format(number);
        }

        function formatDate(value) {
            if (!value) {
                return '';
            }

            const [year, month, day] = value.split('-');
            return `${day}/${month}/${year}`;
        }

        let cachedMaximalPotongan = '';

        function syncDisplayToHidden(displayId, hiddenId, options = {}) {
            const displayInput = document.getElementById(displayId);
            const hiddenInput = document.getElementById(hiddenId);
            const rawValue = normalizeRawValue(displayInput.value);
            hiddenInput.value = rawValue;

            if (options.currency) {
                displayInput.value = formatCurrencyValue(rawValue);
            } else if (options.percent) {
                displayInput.value = formatPercentValue(rawValue);
            } else {
                displayInput.value = rawValue;
            }
        }

        function updateNilaiDisplay() {
            const tipeNilai = document.getElementById('tipe_nilai').value;
            const rawValue = document.getElementById('nilai').value;
            const nilaiDisplay = document.getElementById('nilai_display');

            if (tipeNilai === 'nominal') {
                nilaiDisplay.value = formatCurrencyValue(rawValue);
            } else {
                nilaiDisplay.value = formatPercentValue(rawValue);
            }
        }

        function toggleJenis() {
            const jenis = document.getElementById('jenis').value;
            const infoBox = document.getElementById('jenisInfoBox');
            const infoText = document.getElementById('jenisInfoText');
            let message = '';

            switch (jenis) {
                case 'total_produk':
                    message = '💡 Diskon berlaku untuk total harga semua produk yang dibeli (tidak termasuk ongkir kirim).';
                    break;
                case 'produk_tertentu':
                    message = '💡 Diskon hanya berlaku jika pembeli membeli produk yang kamu pilih di bawah ini.';
                    break;
                case 'ongkir':
                    message = '💡 Diskon berlaku untuk biaya pengiriman. Otomatis hanya bisa dipakai untuk metode Delivery (tidak berlaku untuk Pickup, karena Pickup tidak ada biaya ongkir).';
                    break;
            }

            infoBox.style.display = message ? 'block' : 'none';
            infoText.textContent = message;
            document.getElementById('produkListWrapper').style.display = jenis === 'produk_tertentu' ? 'block' : 'none';
            document.getElementById('ongkirInfo').style.display = jenis === 'ongkir' ? 'block' : 'none';
            updateSummary();
        }

        function toggleNilai() {
            const tipeNilai = document.getElementById('tipe_nilai').value;
            const nilaiDisplay = document.getElementById('nilai_display');
            const prefix = document.getElementById('nilaiPrefix');
            const suffix = document.getElementById('nilaiSuffix');
            const maksimalDisplay = document.getElementById('maksimal_potongan_display');
            const maksimalHidden = document.getElementById('maksimal_potongan');

            const placeholder = tipeNilai === 'persen'
                ? 'Contoh: 10 (artinya 10%)'
                : tipeNilai === 'nominal'
                    ? 'Contoh: 5000 (artinya Rp5.000)'
                    : 'Contoh: 10';

            nilaiDisplay.placeholder = placeholder;
            prefix.classList.toggle('d-none', tipeNilai !== 'nominal');
            suffix.classList.toggle('d-none', tipeNilai !== 'persen');

            if (tipeNilai === 'nominal') {
                if (maksimalHidden.value.trim() !== '') {
                    cachedMaximalPotongan = maksimalHidden.value.trim();
                }
                maksimalDisplay.value = '';
                maksimalHidden.value = '';
                document.getElementById('maksimalPotonganWrapper').style.display = 'none';
            } else {
                document.getElementById('maksimalPotonganWrapper').style.display = 'block';
                if (maksimalHidden.value.trim() === '' && cachedMaximalPotongan) {
                    maksimalHidden.value = cachedMaximalPotongan;
                    maksimalDisplay.value = formatCurrencyValue(cachedMaximalPotongan);
                }
            }

            updateNilaiDisplay();
            updateSummary();
        }

        function updateSummary() {
            const code = document.getElementById('kode').value.trim() || 'KODE';
            const name = document.getElementById('nama').value.trim();
            const jenis = document.getElementById('jenis').value;
            const tipeNilai = document.getElementById('tipe_nilai').value;
            const nilai = document.getElementById('nilai').value.trim();
            const maksimalPotongan = document.getElementById('maksimal_potongan').value.trim();
            const minimalBelanja = document.getElementById('minimal_belanja').value.trim();
            const tanggalMulai = document.getElementById('tanggal_mulai').value;
            const tanggalBerakhir = document.getElementById('tanggal_berakhir').value;
            const limitPerUser = document.getElementById('limit_per_user').value.trim() || '1';

            const jenisText = jenis === 'total_produk'
                ? 'total belanja produk'
                : jenis === 'produk_tertentu'
                    ? 'produk tertentu yang dipilih'
                    : jenis === 'ongkir'
                        ? 'biaya pengiriman (khusus Delivery)'
                        : 'jenis voucher yang dipilih';
            const nilaiText = tipeNilai === 'persen'
                ? `${nilai || '0'}%`
                : tipeNilai === 'nominal'
                    ? `Rp${formatNumber(nilai || 0)}`
                    : `${nilai || '0'}`;

            let summary = `Voucher ${code.toUpperCase()}${name ? ` (${name})` : ''} akan memberikan diskon ${nilaiText}`;
            if (tipeNilai === 'persen' && maksimalPotongan) {
                summary += ` (maks. Rp${formatNumber(maksimalPotongan)})`;
            }
            summary += ` untuk ${jenisText}`;
            if (minimalBelanja) {
                summary += `, dengan syarat minimal belanja Rp${formatNumber(minimalBelanja)}`;
            }

            const dateText = tanggalMulai || tanggalBerakhir
                ? `${formatDate(tanggalMulai) || 'tanpa batas'} - ${formatDate(tanggalBerakhir) || 'tanpa batas'}`
                : 'tanpa batas waktu';
            summary += `, berlaku ${dateText}`;
            summary += `, dan bisa dipakai ${limitPerUser}x per akun.`;

            document.getElementById('voucherSummaryText').textContent = summary;
        }

        document.addEventListener('DOMContentLoaded', function () {
            toggleJenis();
            toggleNilai();
            updateSummary();

            const kodeInput = document.getElementById('kode');
            if (kodeInput) {
                kodeInput.addEventListener('input', function () {
                    this.value = this.value.replace(/[^a-zA-Z0-9]/g, '').toUpperCase();
                });
            }

            if (document.getElementById('nilai_display')) {
                document.getElementById('nilai_display').addEventListener('input', function () {
                    syncDisplayToHidden('nilai_display', 'nilai', {
                        currency: document.getElementById('tipe_nilai').value === 'nominal',
                        percent: document.getElementById('tipe_nilai').value === 'persen'
                    });
                    updateSummary();
                });
            }

            if (document.getElementById('maksimal_potongan_display')) {
                document.getElementById('maksimal_potongan_display').addEventListener('input', function () {
                    syncDisplayToHidden('maksimal_potongan_display', 'maksimal_potongan', { currency: true });
                    updateSummary();
                });
            }

            if (document.getElementById('minimal_belanja_display')) {
                document.getElementById('minimal_belanja_display').addEventListener('input', function () {
                    syncDisplayToHidden('minimal_belanja_display', 'minimal_belanja', { currency: true });
                    updateSummary();
                });
                syncDisplayToHidden('minimal_belanja_display', 'minimal_belanja', { currency: true });
            }

            if (document.getElementById('maksimal_potongan_display')) {
                syncDisplayToHidden('maksimal_potongan_display', 'maksimal_potongan', { currency: true });
            }

            flatpickr('#tanggal_mulai', {
                altInput: true,
                altFormat: 'd/m/Y',
                dateFormat: 'Y-m-d',
                allowInput: true,
                defaultDate: @json(old('tanggal_mulai', optional($voucher->tanggal_mulai)->format('Y-m-d'))) || null,
                onChange: updateSummary
            });

            flatpickr('#tanggal_berakhir', {
                altInput: true,
                altFormat: 'd/m/Y',
                dateFormat: 'Y-m-d',
                allowInput: true,
                defaultDate: @json(old('tanggal_berakhir', optional($voucher->tanggal_berakhir)->format('Y-m-d'))) || null,
                onChange: updateSummary
            });

            document.querySelectorAll('#voucherForm input, #voucherForm select, #voucherForm textarea').forEach(function (element) {
                element.addEventListener('change', updateSummary);
            });
        });
    </script>
@endsection
