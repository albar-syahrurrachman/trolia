@extends('admin.layouts.app')
@section('title', 'Pengaturan')
@section('content')

<style>
    .input-group-custom {
        display: flex;
        gap: 0;
        border-radius: 8px;
        overflow: hidden;
        border: 1px solid #e0e0e0;
        background: #fff;
    }
    .input-group-custom input {
        flex: 1;
        border: none;
        padding: 10px 14px;
        font-size: 14px;
        outline: none;
    }
    .input-group-custom input:focus {
        box-shadow: inset 0 0 0 2px rgba(45, 181, 35, 0.2);
    }
    .toggle-password-btn {
        background: #f8f9fa;
        border: none;
        padding: 10px 14px;
        color: #6c757d;
        cursor: pointer;
        transition: all 0.15s;
    }
    .toggle-password-btn:hover {
        background: #2DB523;
        color: #fff;
    }
    .card-header-custom {
        background: #fff;
        border-bottom: 2px solid #2DB523;
        padding: 16px;
    }
    .card-header-custom h5 {
        color: #1a1a2e;
        font-weight: 700;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .card-header-custom h5 i {
        color: #2DB523;
    }
    .form-label-custom {
        color: #1a1a2e;
        font-weight: 600;
        font-size: 13.5px;
        margin-bottom: 8px;
    }
    .btn-submit-custom {
        background: #2DB523;
        color: #fff;
        border: none;
        padding: 10px 16px;
        border-radius: 8px;
        font-weight: 600;
        font-size: 13px;
        cursor: pointer;
        transition: all 0.15s;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .btn-submit-custom:hover {
        background: #259b1e;
    }
</style>

<div class="card" style="border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,0.07);border:none;margin-bottom:24px;">
    <div class="card-header-custom">
        <h5>
            <i class="bi bi-shop"></i> Pengaturan Toko
        </h5>
    </div>
    <div class="card-body" style="padding:24px;">
        <form action="{{ route('admin.toko.update', $toko->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="row g-4">
                <div class="col-md-6">
                    <label class="form-label-custom" for="nama">Nama Toko</label>
                    <input type="text" id="nama" name="nama" class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama', $toko->nama ?? '') }}" required>
                    @error('nama')
                        <div style="color:#DC3545;font-size:12px;margin-top:6px;">
                            <i class="bi bi-exclamation-circle"></i> {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label-custom" for="telepon">Telepon</label>
                    <input type="text" id="telepon" name="telepon" class="form-control @error('telepon') is-invalid @enderror" value="{{ old('telepon', $toko->telepon ?? '') }}" placeholder="Contoh: 0812xxxxxx">
                    @error('telepon')
                        <div style="color:#DC3545;font-size:12px;margin-top:6px;">
                            <i class="bi bi-exclamation-circle"></i> {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="col-12">
                    <label class="form-label-custom" for="alamat">Alamat</label>
                    <textarea id="alamat" name="alamat" rows="4" class="form-control @error('alamat') is-invalid @enderror" required>{{ old('alamat', $toko->alamat ?? '') }}</textarea>
                    @error('alamat')
                        <div style="color:#DC3545;font-size:12px;margin-top:6px;">
                            <i class="bi bi-exclamation-circle"></i> {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label-custom" for="latitude">Latitude</label>
                    <input type="text" id="latitude" name="latitude" class="form-control @error('latitude') is-invalid @enderror" value="{{ old('latitude', $toko->latitude ?? '') }}" placeholder="Contoh: -6.200000">
                    @error('latitude')
                        <div style="color:#DC3545;font-size:12px;margin-top:6px;">
                            <i class="bi bi-exclamation-circle"></i> {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label-custom" for="longitude">Longitude</label>
                    <input type="text" id="longitude" name="longitude" class="form-control @error('longitude') is-invalid @enderror" value="{{ old('longitude', $toko->longitude ?? '') }}" placeholder="Contoh: 106.816666">
                    @error('longitude')
                        <div style="color:#DC3545;font-size:12px;margin-top:6px;">
                            <i class="bi bi-exclamation-circle"></i> {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label-custom" for="jam_buka">Jam Buka</label>
                    <input type="time" id="jam_buka" name="jam_buka" class="form-control @error('jam_buka') is-invalid @enderror" value="{{ old('jam_buka', $toko->jam_buka ?? '') }}" required>
                    @error('jam_buka')
                        <div style="color:#DC3545;font-size:12px;margin-top:6px;">
                            <i class="bi bi-exclamation-circle"></i> {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label-custom" for="jam_tutup">Jam Tutup</label>
                    <input type="time" id="jam_tutup" name="jam_tutup" class="form-control @error('jam_tutup') is-invalid @enderror" value="{{ old('jam_tutup', $toko->jam_tutup ?? '') }}" required>
                    @error('jam_tutup')
                        <div style="color:#DC3545;font-size:12px;margin-top:6px;">
                            <i class="bi bi-exclamation-circle"></i> {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="col-12">
                    <label class="form-label-custom" for="is_aktif">Status Toko</label>
                    <div class="d-flex align-items-center gap-2">
                        <input type="checkbox" id="is_aktif" name="is_aktif" class="form-check-input" value="1" {{ old('is_aktif', $toko->is_aktif ?? 0) ? 'checked' : '' }}>
                        <label for="is_aktif" style="font-size:14px;color:#333;">Toko Aktif</label>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn-submit-custom">
                    <i class="bi bi-check-lg"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card" style="border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,0.07);border:none;">
    <div class="card-header-custom">
        <h5>
            <i class="bi bi-gear"></i> Pengaturan Akun
        </h5>
    </div>
    <div class="card-body" style="padding:24px;">
        <form action="{{ route('admin.setting.password') }}" method="POST">
            @csrf
            @method('PUT')

            {{-- Current Password --}}
            <div style="margin-bottom:20px;">
                <label class="form-label-custom">Password Saat Ini</label>
                <div class="input-group-custom">
                    <input 
                        type="password" 
                        class="@error('current_password') is-invalid @enderror"
                        id="current_password"
                        name="current_password"
                        placeholder="Masukkan password saat ini"
                        required>
                    <button 
                        class="toggle-password-btn" 
                        type="button" 
                        data-target="current_password"
                        title="Toggle visibility">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
                @error('current_password')
                    <div style="color:#DC3545;font-size:12px;margin-top:6px;">
                        <i class="bi bi-exclamation-circle"></i> {{ $message }}
                    </div>
                @enderror
            </div>

            {{-- New Password --}}
            <div style="margin-bottom:20px;">
                <label class="form-label-custom">Password Baru</label>
                <div class="input-group-custom">
                    <input 
                        type="password" 
                        class="@error('new_password') is-invalid @enderror"
                        id="new_password"
                        name="new_password"
                        placeholder="Masukkan password baru"
                        required>
                    <button 
                        class="toggle-password-btn" 
                        type="button" 
                        data-target="new_password"
                        title="Toggle visibility">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
                @error('new_password')
                    <div style="color:#DC3545;font-size:12px;margin-top:6px;">
                        <i class="bi bi-exclamation-circle"></i> {{ $message }}
                    </div>
                @enderror
            </div>

            {{-- Confirm New Password --}}
            <div style="margin-bottom:24px;">
                <label class="form-label-custom">Konfirmasi Password Baru</label>
                <div class="input-group-custom">
                    <input 
                        type="password" 
                        class="@error('new_password_confirmation') is-invalid @enderror"
                        id="new_password_confirmation"
                        name="new_password_confirmation"
                        placeholder="Konfirmasi password baru"
                        required>
                    <button 
                        class="toggle-password-btn" 
                        type="button" 
                        data-target="new_password_confirmation"
                        title="Toggle visibility">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
                @error('new_password_confirmation')
                    <div style="color:#DC3545;font-size:12px;margin-top:6px;">
                        <i class="bi bi-exclamation-circle"></i> {{ $message }}
                    </div>
                @enderror
            </div>

            <button 
                type="submit" 
                class="btn-submit-custom">
                <i class="bi bi-check-lg"></i> Perbarui Password
            </button>
        </form>
    </div>
</div>
    <div class="card-body" style="padding:24px;">
        <form action="{{ route('admin.toko.update', $toko->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="row g-4">
                <div class="col-md-6">
                    <label class="form-label-custom" for="nama">Nama Toko</label>
                    <input type="text" id="nama" name="nama" class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama', $toko->nama ?? '') }}" required>
                    @error('nama')
                        <div style="color:#DC3545;font-size:12px;margin-top:6px;">
                            <i class="bi bi-exclamation-circle"></i> {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label-custom" for="telepon">Telepon</label>
                    <input type="text" id="telepon" name="telepon" class="form-control @error('telepon') is-invalid @enderror" value="{{ old('telepon', $toko->telepon ?? '') }}" placeholder="Contoh: 0812xxxxxx">
                    @error('telepon')
                        <div style="color:#DC3545;font-size:12px;margin-top:6px;">
                            <i class="bi bi-exclamation-circle"></i> {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="col-12">
                    <label class="form-label-custom" for="alamat">Alamat</label>
                    <textarea id="alamat" name="alamat" rows="4" class="form-control @error('alamat') is-invalid @enderror" required>{{ old('alamat', $toko->alamat ?? '') }}</textarea>
                    @error('alamat')
                        <div style="color:#DC3545;font-size:12px;margin-top:6px;">
                            <i class="bi bi-exclamation-circle"></i> {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label-custom" for="latitude">Latitude</label>
                    <input type="text" id="latitude" name="latitude" class="form-control @error('latitude') is-invalid @enderror" value="{{ old('latitude', $toko->latitude ?? '') }}" placeholder="Contoh: -6.200000">
                    @error('latitude')
                        <div style="color:#DC3545;font-size:12px;margin-top:6px;">
                            <i class="bi bi-exclamation-circle"></i> {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label-custom" for="longitude">Longitude</label>
                    <input type="text" id="longitude" name="longitude" class="form-control @error('longitude') is-invalid @enderror" value="{{ old('longitude', $toko->longitude ?? '') }}" placeholder="Contoh: 106.816666">
                    @error('longitude')
                        <div style="color:#DC3545;font-size:12px;margin-top:6px;">
                            <i class="bi bi-exclamation-circle"></i> {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label-custom" for="jam_buka">Jam Buka</label>
                    <input type="time" id="jam_buka" name="jam_buka" class="form-control @error('jam_buka') is-invalid @enderror" value="{{ old('jam_buka', $toko->jam_buka ?? '') }}" required>
                    @error('jam_buka')
                        <div style="color:#DC3545;font-size:12px;margin-top:6px;">
                            <i class="bi bi-exclamation-circle"></i> {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label-custom" for="jam_tutup">Jam Tutup</label>
                    <input type="time" id="jam_tutup" name="jam_tutup" class="form-control @error('jam_tutup') is-invalid @enderror" value="{{ old('jam_tutup', $toko->jam_tutup ?? '') }}" required>
                    @error('jam_tutup')
                        <div style="color:#DC3545;font-size:12px;margin-top:6px;">
                            <i class="bi bi-exclamation-circle"></i> {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="col-12">
                    <label class="form-label-custom" for="is_aktif">Status Toko</label>
                    <div class="d-flex align-items-center gap-2">
                        <input type="checkbox" id="is_aktif" name="is_aktif" class="form-check-input" value="1" {{ old('is_aktif', $toko->is_aktif ?? 0) ? 'checked' : '' }}>
                        <label for="is_aktif" style="font-size:14px;color:#333;">Toko Aktif</label>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn-submit-custom">
                    <i class="bi bi-check-lg"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    document.querySelectorAll('.toggle-password-btn').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const targetId = this.getAttribute('data-target');
            const input = document.getElementById(targetId);
            const icon = this.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        });
    });
</script>
@endsection