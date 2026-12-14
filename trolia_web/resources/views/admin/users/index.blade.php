@extends('admin.layouts.app')

@section('title', 'Daftar Pengguna')

@section('content')
<style>
    .users-table { border-collapse: collapse; width: 100%; }
    .users-table thead tr th {
        background: #2DB523 !important;
        color: #fff !important;
        font-weight: 600 !important;
        font-size: 13px !important;
        padding: 14px 16px !important;
        border: none !important;
        white-space: nowrap;
    }
    .users-table tbody tr { border-bottom: 1px solid #f0f0f0; }
    .users-table tbody tr:nth-child(even) td { background: #fafafa !important; }
    .users-table tbody tr:nth-child(odd) td { background: #fff !important; }
    .users-table tbody tr:hover td { background: #E8F5E9 !important; transition: background 0.15s; }
    .users-table td {
        padding: 13px 16px !important;
        vertical-align: middle !important;
        font-size: 13.5px !important;
        border: none !important;
    }
    .btn-detail {
        width: 32px; height: 32px; border-radius: 50%;
        background: #EEF2FF; border: none;
        display: inline-flex; align-items: center; justify-content: center;
        color: #4e73df; text-decoration: none;
        transition: background 0.15s;
        flex-shrink: 0;
    }
    .btn-detail:hover { background: #4e73df; color: #fff; }
    .btn-hapus {
        width: 32px; height: 32px; border-radius: 50%;
        background: #FFF0F0; border: none;
        display: inline-flex; align-items: center; justify-content: center;
        color: #e53935; cursor: pointer;
        transition: background 0.15s;
        flex-shrink: 0;
    }
    .btn-hapus:hover { background: #e53935; color: #fff; }
    .btn-edit {
        width: 32px; height: 32px; border-radius: 50%;
        background: #FFF8E1; border: none;
        display: inline-flex; align-items: center; justify-content: center;
        color: #FFA000; cursor: pointer;
        transition: background 0.15s;
        flex-shrink: 0;
    }
    .btn-edit:hover { background: #FFA000; color: #fff; }
    .tab-btn {
        padding: 8px 22px; border-radius: 8px;
        font-size: 13px; font-weight: 600;
        text-decoration: none; border: none;
        cursor: pointer; transition: all 0.15s;
    }
    .tab-btn:hover { opacity: 0.85; }
    .password-toggle-btn {
        border: 1px solid #ddd;
        border-left: none;
        border-radius: 0 8px 8px 0;
        background: #f8f9fa;
        color: #666;
        padding: 10px 12px;
        cursor: pointer;
        transition: all 0.15s;
    }
    .password-toggle-btn:hover { background: #e9ecef; color: #333; }
    .input-group .form-control { border-radius: 8px 0 0 8px !important; }
</style>

{{-- Header --}}
<div class="d-flex align-items-center justify-content-between mb-3">
    <div>
        <h4 class="fw-bold mb-1" style="color:#1a1a2e;">Daftar Pengguna</h4>
        <p class="text-muted mb-0" style="font-size:13px;">Kelola semua pengguna terdaftar di sistem Trolia.</p>
    </div>
    <div style="display:flex;align-items:center;gap:12px;">
        <div style="background:#E8F5E9;padding:8px 14px;border-radius:8px;font-size:13px;color:#2DB523;font-weight:600;">
            <i class="bi bi-people"></i> Total: {{ $users->count() }} pengguna
        </div>
        <button type="button" class="btn" style="background:#2DB523;color:#fff;border-radius:8px;padding:8px 16px;font-size:13px;font-weight:600;border:none;cursor:pointer;" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="bi bi-plus-circle"></i> Tambah Pengguna
        </button>
    </div>
</div>

{{-- Tab Filter --}}
<div style="display:flex;gap:8px;margin-bottom:16px;">
    <a href="?role=pelanggan" class="tab-btn"
        style="background:{{ $activeRole=='pelanggan' ? '#2DB523' : '#f0f0f0' }};color:{{ $activeRole=='pelanggan' ? '#fff' : '#555' }};">
        <i class="bi bi-person"></i> Pelanggan
    </a>
    <a href="?role=mitra" class="tab-btn"
        style="background:{{ $activeRole=='mitra' ? '#2DB523' : '#f0f0f0' }};color:{{ $activeRole=='mitra' ? '#fff' : '#555' }};">
        <i class="bi bi-shop"></i> Mitra
    </a>
    <a href="?role=kurir" class="tab-btn"
        style="background:{{ $activeRole=='kurir' ? '#2DB523' : '#f0f0f0' }};color:{{ $activeRole=='kurir' ? '#fff' : '#555' }};">
        <i class="bi bi-truck"></i> Kurir
    </a>
</div>

{{-- Table Card --}}
<div class="card" style="border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,0.07);border:none;">
    @if($users->isEmpty())
        <div class="card-body">
            <div style="text-align:center;padding:40px 0;color:#aaa;">
                <i class="bi bi-people" style="font-size:2.5rem;display:block;margin-bottom:10px;"></i>
                <p style="font-size:14px;margin:0;">Tidak ada data {{ ucfirst($activeRole) }} terdaftar.</p>
            </div>
        </div>
    @else
        <div class="table-responsive">
            <table class="users-table">
                <thead>
                    <tr>
                        <th style="width:50px;">No</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Nomor Telepon</th>
                        <th>Tanggal Daftar</th>
                        @if($activeRole !== 'kurir')
                            <th>Tier Member</th>
                            <th>Free Ongkir</th>
                        @endif
                        <th style="width:90px;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="js-users-tbody">
                    @foreach($users as $index => $user)
                        @php
                            $months = [
                                'Jan'=>'Jan','Feb'=>'Feb','Mar'=>'Mar','Apr'=>'Apr',
                                'May'=>'Mei','Jun'=>'Jun','Jul'=>'Jul','Aug'=>'Agu',
                                'Sep'=>'Sep','Oct'=>'Okt','Nov'=>'Nov','Dec'=>'Des'
                            ];
                            $tgl = $user->created_at->setTimezone('Asia/Jakarta');
                            $tglStr = $tgl->format('d') . ' ' . $months[$tgl->format('M')] . ' ' . $tgl->format('Y') . ', ' . $tgl->format('H:i') . ' WIB';
                            $userForEdit = $user->toArray();
                            $userForEdit['whatsapp_local'] = format_phone_local($user->whatsapp);
                        @endphp
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td><span style="font-weight:600;color:#1a1a2e;">{{ $user->name }}</span></td>
                            <td style="color:#666;">{{ $user->email }}</td>
                            <td style="color:#666;">{{ format_phone_local($user->whatsapp) }}</td>
                            <td style="color:#888;">{{ $tglStr }}</td>
                            @if($activeRole !== 'kurir')
                                <td>
                                    @php
                                        $memberTier = $user->member_tier ?? 'bronze';
                                        $tierStyle = match($memberTier) {
                                            'silver' => 'background:#E5E7EB;color:#4B5563;',
                                            'gold' => 'background:#FEF3C7;color:#B45309;',
                                            default => 'background:#FDE9DA;color:#9A5B2E;',
                                        };
                                        $tierLabel = match($memberTier) {
                                            'silver' => 'Silver (Mitra)',
                                            'gold' => 'Gold (Karyawan)',
                                            default => 'Bronze (Pelanggan Biasa)',
                                        };
                                    @endphp
                                    <span style="{{ $tierStyle }} border-radius:20px;padding:4px 10px;font-size:11px;font-weight:700;text-transform:uppercase;display:inline-block;min-width:72px;text-align:center;">
                                        {{ $tierLabel }}
                                    </span>
                                </td>
                                <td>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch"
                                            id="freeOngkirSwitch{{ $user->id }}"
                                            {{ $user->free_ongkir ? 'checked' : '' }}
                                            onchange="toggleFreeOngkir({{ $user->id }}, this.checked, this)">
                                    </div>
                                </td>
                            @endif
                            <td>
                                <div style="display:flex;align-items:center;gap:6px;">
                                    <a href="{{ route('admin.users.show', $user->id) }}" class="btn-detail" title="Lihat Detail">
                                        <i class="bi bi-eye" style="color: var(--trolia-primary); font-size: 18px;"></i>
                                    </a>
                                    <button type="button" class="btn-edit" title="Edit"
                                        onclick='editUser(@json($userForEdit))'>
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button type="button" class="btn-hapus" title="Hapus"
                                        onclick="hapusUser({{ $user->id }}, '{{ $user->name }}')">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

{{-- Modal Konfirmasi Hapus --}}
<div class="modal fade" id="hapusUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:400px;">
        <div class="modal-content" style="border:none;border-radius:12px;">
            <div class="modal-body" style="padding:28px;text-align:center;">
                <div style="width:56px;height:56px;background:#FFF0F0;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                    <i class="bi bi-trash" style="font-size:24px;color:#e53935;"></i>
                </div>
                <h5 style="font-weight:700;color:#1a1a2e;margin-bottom:8px;">Hapus Pengguna?</h5>
                <p style="color:#666;font-size:14px;margin-bottom:24px;">Akun <strong id="hapusNama"></strong> akan dihapus permanen dan tidak bisa dikembalikan.</p>
                <div style="display:flex;gap:12px;justify-content:center;">
                    <button type="button" class="btn" style="background:#f0f0f0;color:#333;border:none;border-radius:8px;padding:10px 24px;font-size:13px;cursor:pointer;font-weight:600;" data-bs-dismiss="modal">Batal</button>
                    <button type="button" id="konfirmasiHapus" class="btn" style="background:#e53935;color:#fff;border:none;border-radius:8px;padding:10px 24px;font-size:13px;cursor:pointer;font-weight:600;">
                        <i class="bi bi-trash"></i> Hapus
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Tambah Pengguna --}}
<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border:none;border-radius:12px;">
            <div class="modal-header" style="background:#2DB523;color:#fff;border:none;border-radius:12px 12px 0 0;">
                <h5 class="modal-title" id="addUserModalLabel" style="font-weight:600;">
                    @if($activeRole === 'mitra')
                        <i class="bi bi-shop"></i> Tambah Mitra
                    @elseif($activeRole === 'kurir')
                        <i class="bi bi-truck"></i> Tambah Kurir
                    @else
                        <i class="bi bi-person"></i> Tambah Pelanggan
                    @endif
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" style="padding:24px;">
                <form id="addUserForm" autocomplete="off">
                    @csrf
                    <input type="hidden" name="role" value="{{ $activeRole }}">

                    {{-- Nama Field --}}
                    <div class="mb-3">
                        <label for="userName" class="form-label fw-600" style="font-size:13px;color:#333;margin-bottom:8px;">
                            @if($activeRole === 'mitra') Nama Mitra @else Nama Lengkap @endif
                        </label>
                        <input type="text" class="form-control" id="userName" name="name"
                            placeholder="Masukkan nama" autocomplete="off"
                            oninput="this.value=this.value.replace(/[^a-zA-Z\s]/g,'')"
                            style="border-radius:8px;border:1px solid #ddd;padding:10px 12px;font-size:13px;">
                        <small class="text-danger" style="display:none;" id="nameError"></small>
                    </div>

                    {{-- Nomor Telepon (whatsapp) Field --}}
                    <div class="mb-3">
                        <label class="form-label" for="whatsapp">Nomor Telepon</label>
                        <input type="text" class="form-control" name="whatsapp" id="whatsapp"
                               placeholder="Contoh: 08123456789" inputmode="numeric"
                               oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                               style="border-radius:8px;border:1px solid #ddd;padding:10px 12px;font-size:13px;">
                        <small class="text-danger" style="display:none;" id="whatsappError"></small>
                    </div>

                    {{-- Jenis Kelamin Field (Kurir Only) --}}
                    <div class="mb-3" id="jenisKelaminField" style="{{ $activeRole === 'kurir' ? '' : 'display:none;' }}">
                        <label class="form-label fw-600" style="font-size:13px;color:#333;margin-bottom:8px;">Jenis Kelamin</label>
                        <select class="form-select" name="jenis_kelamin" id="jenisKelamin" style="border-radius:8px;border:1px solid #ddd;padding:10px 12px;font-size:13px;">
                            <option value="">Pilih jenis kelamin</option>
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select>
                        <small class="text-danger" style="display:none;" id="jenisKelaminError"></small>
                    </div>

                    {{-- Email Field --}}
                    <div class="mb-3">
                        <label for="userEmail" class="form-label fw-600" style="font-size:13px;color:#333;margin-bottom:8px;">Email</label>
                        <input type="email" class="form-control" id="userEmail" name="email"
                            placeholder="contoh@gmail.com"
                            style="border-radius:8px;border:1px solid #ddd;padding:10px 12px;font-size:13px;">
                        <small class="text-danger" style="display:none;" id="emailError"></small>
                    </div>

                    {{-- Password Field dengan Toggle --}}
                    <div class="mb-3">
                        <label for="userPassword" class="form-label fw-600" style="font-size:13px;color:#333;margin-bottom:8px;">Kata Sandi</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="userPassword" name="password"
                                placeholder="Minimal 8 karakter" autocomplete="new-password"
                                style="border:1px solid #ddd;padding:10px 12px;font-size:13px;">
                            <button type="button" class="password-toggle-btn" onclick="togglePassword()" id="toggleBtn">
                                <i class="bi bi-eye" id="togglePasswordIcon"></i>
                            </button>
                        </div>
                        <small class="text-danger" style="display:none;" id="passwordError"></small>
                    </div>
                </form>
            </div>
            <div class="modal-footer" style="border-top:1px solid #eee;padding:16px 24px;">
                <button type="button" class="btn" style="background:#f0f0f0;color:#333;border:none;border-radius:8px;padding:8px 16px;font-size:13px;cursor:pointer;" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn" id="submitBtn" style="background:#2DB523;color:#fff;border:none;border-radius:8px;padding:8px 16px;font-size:13px;cursor:pointer;font-weight:600;" onclick="submitForm()">
                    <i class="bi bi-check-circle"></i> Simpan
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border:none;border-radius:12px;">
            <div class="modal-header" style="background:#2DB523;color:#fff;border:none;border-radius:12px 12px 0 0;">
                <h5 class="modal-title" id="editUserModalLabel" style="font-weight:600;">
                    <i class="bi bi-person"></i> Edit Pengguna
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" style="padding:24px;">
                <form id="editUserForm" autocomplete="off">
                    @csrf
                    <input type="hidden" id="editUserId" name="user_id" value="">

                    {{-- Nama Field --}}
                    <div class="mb-3">
                        <label for="editUserName" class="form-label fw-600" style="font-size:13px;color:#333;margin-bottom:8px;">
                            @if($activeRole === 'mitra') Nama Mitra @else Nama Lengkap @endif
                        </label>
                        <input type="text" class="form-control" id="editUserName" name="name"
                            placeholder="Masukkan nama" autocomplete="off"
                            oninput="this.value=this.value.replace(/[^a-zA-Z\s]/g,'')"
                            style="border-radius:8px;border:1px solid #ddd;padding:10px 12px;font-size:13px;">
                        <small class="text-danger" style="display:none;" id="editNameError"></small>
                    </div>

                    {{-- Nomor Telepon (whatsapp) Field --}}
                    <div class="mb-3">
                        <label class="form-label" for="editWhatsapp">Nomor Telepon</label>
                        <input type="text" class="form-control" name="whatsapp" id="editWhatsapp"
                               placeholder="Contoh: 08123456789" inputmode="numeric"
                               oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                               style="border-radius:8px;border:1px solid #ddd;padding:10px 12px;font-size:13px;">
                        <small class="text-danger" style="display:none;" id="editWhatsappError"></small>
                    </div>

                    {{-- Email Field --}}
                    <div class="mb-3">
                        <label for="editUserEmail" class="form-label fw-600" style="font-size:13px;color:#333;margin-bottom:8px;">Email</label>
                        <input type="email" class="form-control" id="editUserEmail" name="email"
                            placeholder="contoh@gmail.com"
                            style="border-radius:8px;border:1px solid #ddd;padding:10px 12px;font-size:13px;">
                        <small class="text-danger" style="display:none;" id="editEmailError"></small>
                    </div>

                    {{-- Tanggal Lahir Field --}}
                    <div class="mb-3">
                        <label for="editTanggalLahir" class="form-label fw-600" style="font-size:13px;color:#333;margin-bottom:8px;">Tanggal Lahir</label>
                        <input type="date" class="form-control" id="editTanggalLahir" name="tanggal_lahir"
                            style="border-radius:8px;border:1px solid #ddd;padding:10px 12px;font-size:13px;">
                        <small class="text-danger" style="display:none;" id="editTanggalLahirError"></small>
                    </div>

                    @if($activeRole !== 'kurir')
                        <div class="mb-3">
                            <label for="editMemberTier" class="form-label fw-600" style="font-size:13px;color:#333;margin-bottom:8px;">Tier Member</label>
                            <select class="form-select" id="editMemberTier" name="member_tier" style="border-radius:8px;border:1px solid #ddd;padding:10px 12px;font-size:13px;">
                                <option value="bronze">Bronze (Pelanggan Biasa)</option>
                                <option value="silver">Silver (Mitra)</option>
                                <option value="gold">Gold (Karyawan)</option>
                            </select>
                            <small class="text-danger" style="display:none;" id="editMemberTierError"></small>
                        </div>
                    @endif

                    {{-- Jenis Kelamin Field --}}
                    <div class="mb-3" id="editJenisKelaminField">
                        <label class="form-label fw-600" style="font-size:13px;color:#333;margin-bottom:8px;">Jenis Kelamin</label>
                        <select class="form-select" name="jenis_kelamin" id="editJenisKelamin" style="border-radius:8px;border:1px solid #ddd;padding:10px 12px;font-size:13px;">
                            <option value="">Pilih jenis kelamin</option>
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select>
                        <small class="text-danger" style="display:none;" id="editJenisKelaminError"></small>
                    </div>

                    {{-- Status Pernikahan Field --}}
                    <div class="mb-3">
                        <label for="editStatusPernikahan" class="form-label fw-600" style="font-size:13px;color:#333;margin-bottom:8px;">Status Pernikahan</label>
                        <select class="form-select" name="status_pernikahan" id="editStatusPernikahan" style="border-radius:8px;border:1px solid #ddd;padding:10px 12px;font-size:13px;">
                            <option value="">Pilih status pernikahan</option>
                            <option value="Belum menikah">Belum menikah</option>
                            <option value="Sudah menikah">Sudah menikah</option>
                            <option value="Cerai">Cerai</option>
                        </select>
                        <small class="text-danger" style="display:none;" id="editStatusPernikahanError"></small>
                    </div>

                    @if($activeRole === 'mitra')
                    {{-- Nama Toko Field --}}
                    <div class="mb-3">
                        <label for="editNamaToko" class="form-label fw-600" style="font-size:13px;color:#333;margin-bottom:8px;">Nama Toko</label>
                        <input type="text" class="form-control" id="editNamaToko" name="nama_toko"
                            placeholder="Masukkan nama toko (opsional)"
                            style="border-radius:8px;border:1px solid #ddd;padding:10px 12px;font-size:13px;">
                        <small class="text-danger" style="display:none;" id="editNamaTokoError"></small>
                    </div>

                    {{-- Lokasi Mitra Field --}}
                    <div class="mb-3">
                        <label for="editLokasiMitra" class="form-label fw-600" style="font-size:13px;color:#333;margin-bottom:8px;">Lokasi Mitra</label>
                        <textarea class="form-control" id="editLokasiMitra" name="lokasi_mitra" rows="2"
                            placeholder="Masukkan alamat/lokasi toko (opsional)"
                            style="border-radius:8px;border:1px solid #ddd;padding:10px 12px;font-size:13px;"></textarea>
                        <small class="text-danger" style="display:none;" id="editLokasiMitraError"></small>
                    </div>

                    {{-- Foto KTP Field --}}
                    <div class="mb-3">
                        <label class="form-label fw-600" style="font-size:13px;color:#333;margin-bottom:8px;">Foto KTP</label>
                        <div id="editFotoKtpPreview" style="display:none;margin-bottom:8px;">
                            <img id="editFotoKtpImg" src="" alt="Foto KTP" style="width:140px;height:100px;object-fit:cover;border-radius:8px;border:1px solid #ddd;">
                        </div>
                        <input type="file" class="form-control" id="editFotoKtp" name="foto_ktp" accept="image/*"
                            style="border-radius:8px;border:1px solid #ddd;padding:10px 12px;font-size:13px;">
                        <small class="text-muted" style="font-size:11px;display:block;margin-top:4px;">Upload foto baru untuk mengganti (opsional).</small>
                        <small class="text-danger" style="display:none;" id="editFotoKtpError"></small>
                    </div>

                    {{-- Foto Toko Field --}}
                    <div class="mb-3">
                        <label class="form-label fw-600" style="font-size:13px;color:#333;margin-bottom:8px;">Foto Toko</label>
                        <div id="editFotoTokoPreview" style="display:none;margin-bottom:8px;">
                            <img id="editFotoTokoImg" src="" alt="Foto Toko" style="width:140px;height:100px;object-fit:cover;border-radius:8px;border:1px solid #ddd;">
                        </div>
                        <input type="file" class="form-control" id="editFotoToko" name="foto_toko" accept="image/*"
                            style="border-radius:8px;border:1px solid #ddd;padding:10px 12px;font-size:13px;">
                        <small class="text-muted" style="font-size:11px;display:block;margin-top:4px;">Upload foto baru untuk mengganti (opsional).</small>
                        <small class="text-danger" style="display:none;" id="editFotoTokoError"></small>
                    </div>
                    @endif

                    {{-- Password Field dengan Toggle --}}
                    <div class="mb-3">
                        <label for="editUserPassword" class="form-label fw-600" style="font-size:13px;color:#333;margin-bottom:8px;">Kata Sandi</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="editUserPassword" name="password"
                                placeholder="Kosongkan jika tidak ingin mengubah" autocomplete="new-password"
                                style="border:1px solid #ddd;padding:10px 12px;font-size:13px;">
                            <button type="button" class="password-toggle-btn" onclick="toggleEditPassword()" id="editToggleBtn">
                                <i class="bi bi-eye" id="editTogglePasswordIcon"></i>
                            </button>
                        </div>
                        <small class="text-danger" style="display:none;" id="editPasswordError"></small>
                    </div>
                </form>
            </div>
            <div class="modal-footer" style="border-top:1px solid #eee;padding:16px 24px;">
                <button type="button" class="btn" style="background:#f0f0f0;color:#333;border:none;border-radius:8px;padding:8px 16px;font-size:13px;cursor:pointer;" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn" id="editSubmitBtn" style="background:#2DB523;color:#fff;border:none;border-radius:8px;padding:8px 16px;font-size:13px;cursor:pointer;font-weight:600;" onclick="submitEditForm()">
                    <i class="bi bi-check-circle"></i> Simpan
                </button>
            </div>
        </div>
    </div>
</div>

<script>
const storageBase = "{{ asset('storage') }}/";

function togglePassword() {
    const input = document.getElementById('userPassword');
    const icon = document.getElementById('togglePasswordIcon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('bi-eye', 'bi-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('bi-eye-slash', 'bi-eye');
    }
}

function toggleEditPassword() {
    const input = document.getElementById('editUserPassword');
    const icon = document.getElementById('editTogglePasswordIcon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('bi-eye', 'bi-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('bi-eye-slash', 'bi-eye');
    }
}

document.getElementById('addUserModal').addEventListener('hidden.bs.modal', function () {
    const input = document.getElementById('userPassword');
    const icon = document.getElementById('togglePasswordIcon');
    input.type = 'password';
    icon.classList.remove('bi-eye-slash');
    icon.classList.add('bi-eye');
});

document.getElementById('editUserModal').addEventListener('hidden.bs.modal', function () {
    const input = document.getElementById('editUserPassword');
    const icon = document.getElementById('editTogglePasswordIcon');
    input.type = 'password';
    icon.classList.remove('bi-eye-slash');
    icon.classList.add('bi-eye');
});

function submitForm() {
    const form = document.getElementById('addUserForm');
    const formData = new FormData(form);
    const submitBtn = document.getElementById('submitBtn');
    const originalText = submitBtn.innerHTML;

        document.getElementById('nameError').style.display = 'none';
        document.getElementById('whatsappError').style.display = 'none';
        document.getElementById('emailError').style.display = 'none';
        document.getElementById('passwordError').style.display = 'none';
        document.getElementById('jenisKelaminError').style.display = 'none';
        document.getElementById('jenisKelaminError').style.display = 'none';

    const name = document.getElementById('userName').value.trim();
        const whatsapp = document.getElementById('whatsapp').value.trim();
    const email = document.getElementById('userEmail').value.trim();
    const password = document.getElementById('userPassword').value;
    let hasError = false;

    if (!/^[a-zA-Z\s]+$/.test(name) || name === '') {
        document.getElementById('nameError').textContent = 'Nama hanya boleh berisi huruf.';
        document.getElementById('nameError').style.display = 'block';
        hasError = true;
    }
        if (!/^[0-9]+$/.test(whatsapp) || whatsapp === '') {
            document.getElementById('whatsappError').textContent = 'Nomor telepon wajib diisi dan hanya boleh berupa angka.';
            document.getElementById('whatsappError').style.display = 'block';
            hasError = true;
        }
    if (!/^[^\s@]+@gmail\.com$/.test(email)) {
        document.getElementById('emailError').textContent = 'Email harus berformat @gmail.com.';
        document.getElementById('emailError').style.display = 'block';
        hasError = true;
    }
    if (password.length < 8) {
        document.getElementById('passwordError').textContent = 'Kata sandi minimal 8 karakter.';
        document.getElementById('passwordError').style.display = 'block';
        hasError = true;
    }
    if (hasError) return;

    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Memproses...';

    fetch('{{ route("admin.users.store") }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: formData
    })
    .then(response => response.json().then(data => ({ status: response.status, body: data })))
    .then(({ status, body }) => {
        if (status === 200 || status === 201) {
            form.reset();
            const modal = bootstrap.Modal.getInstance(document.getElementById('addUserModal'));
            modal.hide();
            showToast('Akun berhasil dibuat!', 'success');
            setTimeout(() => location.reload(), 1500);
        } else if (status === 422) {
            const errors = body.errors || {};
            if (errors.name) {
                document.getElementById('nameError').textContent = errors.name[0];
                document.getElementById('nameError').style.display = 'block';
            }
            if (errors.whatsapp) {
                document.getElementById('whatsappError').textContent = errors.whatsapp[0];
                document.getElementById('whatsappError').style.display = 'block';
            }
            if (errors.email) {
                document.getElementById('emailError').textContent = errors.email[0];
                document.getElementById('emailError').style.display = 'block';
            }
            if (errors.password) {
                document.getElementById('passwordError').textContent = errors.password[0];
                document.getElementById('passwordError').style.display = 'block';
            }
            if (errors.jenis_kelamin) {
                document.getElementById('jenisKelaminError').textContent = errors.jenis_kelamin[0];
                document.getElementById('jenisKelaminError').style.display = 'block';
            }
        } else {
            showToast('Gagal menyimpan akun. Coba lagi.', 'error');
        }
    })
    .catch(() => {
        showToast('Terjadi kesalahan. Periksa koneksi.', 'error');
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
}

function editUser(user) {
    document.getElementById('editUserId').value = user.id;
    document.getElementById('editUserName').value = user.name;
    document.getElementById('editWhatsapp').value = user.whatsapp_local || user.whatsapp || '';
    document.getElementById('editUserEmail').value = user.email;
    document.getElementById('editUserPassword').value = '';
    document.getElementById('editTanggalLahir').value = user.tanggal_lahir ? user.tanggal_lahir.substring(0, 10) : '';
    const memberTier = user.member_tier || 'bronze';
    const memberTierInput = document.getElementById('editMemberTier');
    if (memberTierInput) {
        memberTierInput.value = ['bronze', 'silver', 'gold'].includes(memberTier) ? memberTier : 'bronze';
    }
    document.getElementById('editJenisKelamin').value = user.jenis_kelamin || '';
    document.getElementById('editStatusPernikahan').value = user.status_pernikahan || '';

    document.getElementById('editNameError').style.display = 'none';
    document.getElementById('editWhatsappError').style.display = 'none';
    document.getElementById('editEmailError').style.display = 'none';
    document.getElementById('editPasswordError').style.display = 'none';
    document.getElementById('editTanggalLahirError').style.display = 'none';
    document.getElementById('editJenisKelaminError').style.display = 'none';
    document.getElementById('editStatusPernikahanError').style.display = 'none';

    if (document.getElementById('editNamaToko')) {
        document.getElementById('editNamaToko').value = user.nama_toko || '';
        document.getElementById('editLokasiMitra').value = user.lokasi_mitra || '';
        document.getElementById('editFotoKtp').value = '';
        document.getElementById('editFotoToko').value = '';

        const ktpPreview = document.getElementById('editFotoKtpPreview');
        if (user.foto_ktp) {
            document.getElementById('editFotoKtpImg').src = storageBase + user.foto_ktp;
            ktpPreview.style.display = '';
        } else {
            ktpPreview.style.display = 'none';
        }

        const tokoPreview = document.getElementById('editFotoTokoPreview');
        if (user.foto_toko) {
            document.getElementById('editFotoTokoImg').src = storageBase + user.foto_toko;
            tokoPreview.style.display = '';
        } else {
            tokoPreview.style.display = 'none';
        }

        document.getElementById('editNamaTokoError').style.display = 'none';
        document.getElementById('editLokasiMitraError').style.display = 'none';
        document.getElementById('editFotoKtpError').style.display = 'none';
        document.getElementById('editFotoTokoError').style.display = 'none';
    }

    const modal = new bootstrap.Modal(document.getElementById('editUserModal'));
    modal.show();
}

function submitEditForm() {
    const userId = document.getElementById('editUserId').value;
    const name = document.getElementById('editUserName').value.trim();
    const whatsapp = document.getElementById('editWhatsapp').value.trim();
    const email = document.getElementById('editUserEmail').value.trim();
    const password = document.getElementById('editUserPassword').value;
    let hasError = false;

    document.getElementById('editNameError').style.display = 'none';
    document.getElementById('editWhatsappError').style.display = 'none';
    document.getElementById('editEmailError').style.display = 'none';
    document.getElementById('editPasswordError').style.display = 'none';
    document.getElementById('editTanggalLahirError').style.display = 'none';
    document.getElementById('editJenisKelaminError').style.display = 'none';
    document.getElementById('editStatusPernikahanError').style.display = 'none';

    if (!/^[a-zA-Z\s]+$/.test(name) || name === '') {
        document.getElementById('editNameError').textContent = 'Nama hanya boleh berisi huruf.';
        document.getElementById('editNameError').style.display = 'block';
        hasError = true;
    }
    if (!/^[0-9]+$/.test(whatsapp) || whatsapp === '') {
        document.getElementById('editWhatsappError').textContent = 'Nomor telepon wajib diisi dan hanya boleh berupa angka.';
        document.getElementById('editWhatsappError').style.display = 'block';
        hasError = true;
    }
    if (!/^[^\s@]+@gmail\.com$/.test(email)) {
        document.getElementById('editEmailError').textContent = 'Email harus berformat @gmail.com.';
        document.getElementById('editEmailError').style.display = 'block';
        hasError = true;
    }
    if (password.length > 0 && password.length < 8) {
        document.getElementById('editPasswordError').textContent = 'Kata sandi minimal 8 karakter.';
        document.getElementById('editPasswordError').style.display = 'block';
        hasError = true;
    }
    if (hasError) return;

    const submitBtn = document.getElementById('editSubmitBtn');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...';

    const formData = new FormData();
    formData.append('_method', 'PUT');
    formData.append('name', name);
    formData.append('whatsapp', whatsapp);
    formData.append('email', email);
    const tanggalLahir = document.getElementById('editTanggalLahir').value;
    if (tanggalLahir) {
        formData.append('tanggal_lahir', tanggalLahir);
    }
    const memberTier = document.getElementById('editMemberTier');
    if (memberTier) {
        formData.append('member_tier', memberTier.value || 'bronze');
    }
    const jenisKelamin = document.getElementById('editJenisKelamin').value;
    if (jenisKelamin) {
        formData.append('jenis_kelamin', jenisKelamin);
    }
    const statusPernikahan = document.getElementById('editStatusPernikahan').value;
    if (statusPernikahan) {
        formData.append('status_pernikahan', statusPernikahan);
    }
    if (document.getElementById('editNamaToko')) {
        formData.append('nama_toko', document.getElementById('editNamaToko').value.trim());
        formData.append('lokasi_mitra', document.getElementById('editLokasiMitra').value.trim());
        const fotoKtpFile = document.getElementById('editFotoKtp').files[0];
        if (fotoKtpFile) {
            formData.append('foto_ktp', fotoKtpFile);
        }
        const fotoTokoFile = document.getElementById('editFotoToko').files[0];
        if (fotoTokoFile) {
            formData.append('foto_toko', fotoTokoFile);
        }
    }
    if (password.length > 0) {
        formData.append('password', password);
    }

    fetch('/admin/users/' + userId, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: formData
    })
    .then(response => response.json().then(data => ({ status: response.status, body: data })))
    .then(({ status, body }) => {
        if (status === 200) {
            const modal = bootstrap.Modal.getInstance(document.getElementById('editUserModal'));
            modal.hide();
            showToast('Data pengguna berhasil diperbarui!', 'success');
            setTimeout(() => location.reload(), 1500);
        } else if (status === 422) {
            const errors = body.errors || {};
            if (errors.name) {
                document.getElementById('editNameError').textContent = errors.name[0];
                document.getElementById('editNameError').style.display = 'block';
            }
            if (errors.whatsapp) {
                document.getElementById('editWhatsappError').textContent = errors.whatsapp[0];
                document.getElementById('editWhatsappError').style.display = 'block';
            }
            if (errors.email) {
                document.getElementById('editEmailError').textContent = errors.email[0];
                document.getElementById('editEmailError').style.display = 'block';
            }
            if (errors.password) {
                document.getElementById('editPasswordError').textContent = errors.password[0];
                document.getElementById('editPasswordError').style.display = 'block';
            }
            if (errors.tanggal_lahir) {
                document.getElementById('editTanggalLahirError').textContent = errors.tanggal_lahir[0];
                document.getElementById('editTanggalLahirError').style.display = 'block';
            }
            if (errors.jenis_kelamin) {
                document.getElementById('editJenisKelaminError').textContent = errors.jenis_kelamin[0];
                document.getElementById('editJenisKelaminError').style.display = 'block';
            }
            if (errors.status_pernikahan) {
                document.getElementById('editStatusPernikahanError').textContent = errors.status_pernikahan[0];
                document.getElementById('editStatusPernikahanError').style.display = 'block';
            }
        } else {
            showToast('Gagal memperbarui data. Coba lagi.', 'error');
        }
    })
    .catch(() => {
        showToast('Terjadi kesalahan. Periksa koneksi.', 'error');
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
}

function toggleFreeOngkir(userId, isChecked, checkboxEl) {
    checkboxEl.disabled = true;

    fetch(`/admin/users/${userId}/free-ongkir`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
        },
        body: new URLSearchParams({
            '_method': 'PATCH',
            'free_ongkir': isChecked ? 1 : 0,
        }),
    })
    .then(response => response.json().then(data => ({ status: response.status, body: data })))
    .then(({ status, body }) => {
        if (status === 200) {
            showToast(body.message, 'success');
        } else {
            showToast('Gagal mengubah status free ongkir.', 'error');
            checkboxEl.checked = !isChecked;
        }
    })
    .catch(() => {
        showToast('Terjadi kesalahan. Periksa koneksi.', 'error');
        checkboxEl.checked = !isChecked;
    })
    .finally(() => {
        checkboxEl.disabled = false;
    });
}

let _hapusId = null;

function hapusUser(id, nama) {
    _hapusId = id;
    document.getElementById('hapusNama').textContent = nama;
    const modal = new bootstrap.Modal(document.getElementById('hapusUserModal'));
    modal.show();
}

document.getElementById('konfirmasiHapus').addEventListener('click', function() {
    if (!_hapusId) return;
    const btn = this;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menghapus...';

    fetch('/admin/users/' + _hapusId, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
        },
        body: new URLSearchParams({ '_method': 'DELETE' })
    })
    .then(response => {
        const modal = bootstrap.Modal.getInstance(document.getElementById('hapusUserModal'));
        modal.hide();
        showToast('Pengguna berhasil dihapus!', 'success');
        setTimeout(() => location.reload(), 1500);
    })
    .catch(() => {
        showToast('Gagal menghapus pengguna.', 'error');
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-trash"></i> Hapus';
    });
});

document.getElementById('userName').addEventListener('input', () => {
    document.getElementById('nameError').style.display = 'none';
});
document.getElementById('userEmail').addEventListener('input', () => {
    document.getElementById('emailError').style.display = 'none';
});
document.getElementById('userPassword').addEventListener('input', () => {
    document.getElementById('passwordError').style.display = 'none';
});
document.getElementById('whatsapp').addEventListener('input', () => {
    document.getElementById('whatsappError').style.display = 'none';
});
document.getElementById('jenisKelamin').addEventListener('change', () => {
    document.getElementById('jenisKelaminError').style.display = 'none';
});

document.getElementById('editUserName').addEventListener('input', () => {
    document.getElementById('editNameError').style.display = 'none';
});
document.getElementById('editUserEmail').addEventListener('input', () => {
    document.getElementById('editEmailError').style.display = 'none';
});
document.getElementById('editUserPassword').addEventListener('input', () => {
    document.getElementById('editPasswordError').style.display = 'none';
});
document.getElementById('editWhatsapp').addEventListener('input', () => {
    document.getElementById('editWhatsappError').style.display = 'none';
});
document.getElementById('editJenisKelamin').addEventListener('change', () => {
    document.getElementById('editJenisKelaminError').style.display = 'none';
});
</script>

<script>
(function() {
    const activeRole = '{{ $activeRole }}';
    let lastUsersDataString = null;

    const monthNames = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

    function formatTanggal(isoString) {
        const d = new Date(isoString);
        const hh = String(d.getHours()).padStart(2, '0');
        const mm = String(d.getMinutes()).padStart(2, '0');
        return d.getDate() + ' ' + monthNames[d.getMonth()] + ' ' + d.getFullYear() + ', ' + hh + ':' + mm + ' WIB';
    }

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function renderRows(users) {
        const tbody = document.getElementById('js-users-tbody');
        if (!tbody) return;

        if (users.length === 0) {
            location.reload();
            return;
        }

        let html = '';
        users.forEach(function(user, index) {
            const userJson = JSON.stringify(user).replace(/'/g, '&#39;');
            const memberTier = (user.member_tier || 'bronze');
            const tierStyle = memberTier === 'silver' ? 'background:#E5E7EB;color:#4B5563;' : memberTier === 'gold' ? 'background:#FEF3C7;color:#B45309;' : 'background:#FDE9DA;color:#9A5B2E;';
            const tierLabel = memberTier === 'silver' ? 'Silver (Mitra)' : memberTier === 'gold' ? 'Gold (Karyawan)' : 'Bronze (Pelanggan Biasa)';
            const freeOngkirCell = activeRole === 'kurir' ? '' : `
                    <td>
                        <span style="${tierStyle} border-radius:20px;padding:4px 10px;font-size:11px;font-weight:700;text-transform:uppercase;display:inline-block;min-width:72px;text-align:center;">${tierLabel}</span>
                    </td>
                    <td>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch"
                                id="freeOngkirSwitch${user.id}"
                                ${user.free_ongkir ? 'checked' : ''}
                                onchange="toggleFreeOngkir(${user.id}, this.checked, this)">
                        </div>
                    </td>`;
            html += `
                <tr>
                    <td>${index + 1}</td>
                    <td><span style="font-weight:600;color:#1a1a2e;">${escapeHtml(user.name)}</span></td>
                    <td style="color:#666;">${escapeHtml(user.email)}</td>
                    <td style="color:#666;">${escapeHtml(user.whatsapp_local || user.whatsapp || '-')}</td>
                    <td style="color:#888;">${formatTanggal(user.created_at)}</td>
                    ${freeOngkirCell}
                    <td>
                        <div style="display:flex;align-items:center;gap:6px;">
                            <a href="/admin/users/${user.id}" class="btn-detail" title="Lihat Detail">
                                <i class="bi bi-eye" style="color: var(--trolia-primary); font-size: 18px;"></i>
                            </a>
                            <button type="button" class="btn-edit" title="Edit" onclick='editUser(${userJson})'>
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button type="button" class="btn-hapus" title="Hapus" onclick="hapusUser(${user.id}, '${escapeHtml(user.name)}')">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        });
        tbody.innerHTML = html;
    }

    async function refreshUsers() {
        const anyModalOpen = document.querySelector('.modal.show');
        if (anyModalOpen) return;

        try {
            const response = await fetch(`{{ route('admin.users.data') }}?role=${activeRole}`, {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) return;
            const users = await response.json();

            const newDataString = JSON.stringify(users);

            if (lastUsersDataString === null) {
                // Pertama kali polling jalan, simpan data awal tanpa render ulang (karena sudah sama dengan yang di-render server)
                lastUsersDataString = newDataString;
            } else if (newDataString !== lastUsersDataString) {
                lastUsersDataString = newDataString;
                renderRows(users);
            }
        } catch (e) {
            // Gagal refresh, coba lagi di interval berikutnya
        }
    }

    setInterval(refreshUsers, 10000);
})();
</script>
@endsection