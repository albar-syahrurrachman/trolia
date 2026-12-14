@extends('admin.layouts.app')

@section('title', 'Edit Pengeluaran')

@section('content')

<style>
</style>

<div class="d-flex align-items-center justify-content-between mb-3">
    <div>
        <h4 class="fw-bold mb-1" style="color:#1a1a2e;">Edit Pengeluaran</h4>
        <p class="text-muted mb-0" style="font-size:13px;">Perbarui detail pengeluaran dan stok produk</p>
    </div>
</div>

<div class="card">
    <div class="card-body p-4">
        <form action="{{ route('admin.expenses.update', $expense) }}" method="POST" enctype="multipart/form-data" id="expenseForm" novalidate>
            @csrf
            @method('PUT')

            <div class="mb-4">
                <label for="expense_category_id" class="form-label fw-semibold">Kategori Pengeluaran</label>
                <div class="input-group">
                    <select name="expense_category_id" id="expense_category_id" class="form-select" required>
                        <option value="">Pilih kategori pengeluaran</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" data-category-name="{{ $category->nama }}" {{ old('expense_category_id', $expense->expense_category_id) == $category->id ? 'selected' : '' }}>
                                {{ $category->nama === 'Isi Ulang GAS' ? 'Isi Ulang Gas' : $category->nama }}
                            </option>
                        @endforeach
                    </select>
                    <span class="input-group-text" style="color:#2DB523;background:#E8F5E9;min-width:48px;justify-content:center;">
                        <i id="categoryIcon" class="bi bi-tag-fill"></i>
                    </span>
                </div>
                @error('expense_category_id')
                    <div class="text-danger mt-2" style="font-size:12px;">{{ $message }}</div>
                @enderror
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="tanggal" class="form-label fw-semibold">Tanggal</label>
                    <input type="date" name="tanggal" id="tanggal" class="form-control" value="{{ old('tanggal', $expense->tanggal?->format('Y-m-d')) }}" required>
                    @error('tanggal')
                        <div class="text-danger mt-2" style="font-size:12px;">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div id="restockSection" class="d-none">
                <div class="mb-4 p-3" style="background:#f8f9fa;border-radius:14px;border:1px solid #eee;">
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="use_product_stock" name="use_product_stock" value="1" {{ $expense->product_id ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="use_product_stock" style="font-size:13.5px;">Ini termasuk restock produk</label>
                    </div>
                    <small class="text-muted d-block mb-3">Qty restock akan otomatis ditambahkan ke Stok Masuk dan dicatat di riwayat stok.</small>
                    <input type="hidden" name="product_id" id="product_id" value="">

                    <div id="productFields" class="row g-3 {{ $expense->product_id ? '' : 'd-none' }}">
                        <div class="col-md-6">
                            <label for="qty" class="form-label fw-semibold">Qty</label>
                            <input type="number" name="qty" id="qty" class="form-control" min="1" value="{{ old('qty', $expense->qty) }}">
                            @error('qty')
                                <div class="text-danger mt-2" style="font-size:12px;">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6" id="totalGridSlot"></div>
                    </div>
                </div>
            </div>

            <div class="mb-3" id="totalStandaloneWrap">
                <div id="totalFieldGroup">
                    <label for="total_pengeluaran" class="form-label fw-semibold">Total Pengeluaran <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">Rp</span>
                        <input type="text" name="total_pengeluaran" id="total_pengeluaran" class="form-control" inputmode="numeric" autocomplete="off" value="{{ old('total_pengeluaran', $expense->total_pengeluaran) }}" required>
                    </div>
                    @error('total_pengeluaran')
                        <div class="text-danger mt-2" style="font-size:12px;">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="mb-3">
                <label for="catatan" id="catatanLabel" class="form-label fw-semibold">Catatan</label>
                <textarea name="catatan" id="catatan" rows="4" class="form-control" placeholder="Opsional">{{ old('catatan', $expense->catatan) }}</textarea>
                <small id="catatanHelp" class="text-muted d-none mt-2 d-block" style="font-size:12px;">Untuk kategori Operasional, mohon isi deskripsi pengeluaran.</small>
                @error('catatan')
                    <div class="text-danger mt-2" style="font-size:12px;">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-4">
                <label for="bukti_foto" class="form-label fw-semibold">Bukti Foto / Struk</label>
                <input type="file" name="bukti_foto" id="bukti_foto" class="form-control" accept="image/*">
                @if($expense->bukti_foto)
                    <div class="mt-3">
                        <img src="{{ asset('storage/' . $expense->bukti_foto) }}" alt="Bukti" style="max-width:220px;border-radius:14px;border:1px solid #e2e8f0;">
                    </div>
                @endif
                @error('bukti_foto')
                    <div class="text-danger mt-2" style="font-size:12px;">{{ $message }}</div>
                @enderror
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-trolia" style="border-radius:8px;padding:8px 20px;font-weight:600;">Simpan</button>
                <a href="{{ route('admin.expenses.index') }}" class="btn btn-secondary" style="border-radius:8px;padding:8px 20px;font-weight:600;">Batal</a>
            </div>
        </form>
    </div>
</div>

@php
    $productsForJs = $products->map(function ($product) {
        return [
            'id' => $product->id,
            'category' => $product->kategori->nama ?? '',
            'name' => $product->nama,
        ];
    })->values();
@endphp

<script>
    const products = @json($productsForJs);
    const categoryInput = document.getElementById('expense_category_id');
    const categoryIcon = document.getElementById('categoryIcon');
    const restockSection = document.getElementById('restockSection');
    const useProductStock = document.getElementById('use_product_stock');
    const productFields = document.getElementById('productFields');
    const productInput = document.getElementById('product_id');
    const totalFieldGroup = document.getElementById('totalFieldGroup');
    const totalGridSlot = document.getElementById('totalGridSlot');
    const totalStandaloneWrap = document.getElementById('totalStandaloneWrap');
    const qtyInput = document.getElementById('qty');
    const totalInput = document.getElementById('total_pengeluaran');
    const catatanInput = document.getElementById('catatan');
    const catatanLabel = document.getElementById('catatanLabel');
    const catatanHelp = document.getElementById('catatanHelp');
    const expenseForm = document.getElementById('expenseForm');

    function normalizeCategoryName(name) {
        return (name || '').trim();
    }

    function unformatRupiah(value) {
        return (value || '').toString().replace(/\D/g, '');
    }

    function formatRupiah(value) {
        const digits = unformatRupiah(value);
        if (!digits) return '';
        return new Intl.NumberFormat('id-ID').format(Number(digits));
    }

    function placeTotalField(inGrid) {
        if (inGrid) {
            totalGridSlot.appendChild(totalFieldGroup);
        } else {
            totalStandaloneWrap.appendChild(totalFieldGroup);
        }
    }

    function selectProductForCategory(categoryName) {
        const normalizedCategory = normalizeCategoryName(categoryName).toLowerCase();
        const productKeyword = normalizedCategory.includes('gas') ? 'gas' : normalizedCategory.includes('galon') ? 'galon' : '';

        if (!productInput) return false;

        const matchingProduct = productKeyword && products.find((product) =>
            [product.category, product.name].some((value) =>
                normalizeCategoryName(value).toLowerCase().includes(productKeyword)
            )
        );

        productInput.value = matchingProduct ? matchingProduct.id : '';
        return Boolean(matchingProduct);
    }

    function initRupiahValue(input) {
        if (!input || !input.value) return;
        const numeric = Math.round(parseFloat(input.value.toString().replace(',', '.')) || 0);
        input.value = numeric ? new Intl.NumberFormat('id-ID').format(numeric) : '';
    }

    function handleRupiahInput(event) {
        const input = event.target;
        const digitsBeforeCursor = unformatRupiah(input.value.slice(0, input.selectionStart)).length;
        input.value = formatRupiah(input.value);

        let seen = 0;
        let pos = input.value.length;
        for (let i = 0; i < input.value.length; i++) {
            if (/\d/.test(input.value[i])) {
                seen++;
                if (seen === digitsBeforeCursor) {
                    pos = i + 1;
                    break;
                }
            }
        }
        input.setSelectionRange(pos, pos);
    }

    function setSelectedCategory(categoryId, categoryName) {
        categoryInput.value = categoryId;

        const iconClass = normalizeCategoryName(categoryName) === 'Isi Ulang GAS'
            ? 'bi-fire'
            : normalizeCategoryName(categoryName) === 'Isi Ulang Galon'
                ? 'bi-droplet-fill'
                : 'bi-gear-fill';
        categoryIcon.className = `bi ${iconClass}`;

        const isOperational = normalizeCategoryName(categoryName) === 'Operasional';
        const isRestock = ['Isi Ulang GAS', 'Isi Ulang Galon'].includes(normalizeCategoryName(categoryName));

        restockSection.classList.toggle('d-none', !isRestock);
        if (isRestock && useProductStock.checked) {
            selectProductForCategory(categoryName);
        } else {
            productInput.value = '';
        }

        if (isOperational) {
            catatanLabel.textContent = 'Deskripsi Pengeluaran *';
            catatanInput.placeholder = 'Contoh: Biaya bensin kurir, servis kendaraan, dll';
            catatanHelp.classList.remove('d-none');
            totalInput.setAttribute('required', 'required');
        } else {
            catatanLabel.textContent = 'Deskripsi Pengeluaran *';
            catatanInput.placeholder = 'Isi deskripsi pengeluaran';
            catatanHelp.classList.add('d-none');
            if (!isRestock) {
                totalInput.setAttribute('required', 'required');
            }
        }
        catatanInput.setAttribute('required', 'required');

        if (isRestock) {
            if (useProductStock.checked) {
                productFields.classList.remove('d-none');
                placeTotalField(true);
            } else {
                productFields.classList.add('d-none');
                totalInput.setAttribute('required', 'required');
                placeTotalField(false);
            }
        } else {
            totalInput.setAttribute('required', 'required');
            placeTotalField(false);
        }
    }

    categoryInput.addEventListener('change', () => {
        const selectedOption = categoryInput.options[categoryInput.selectedIndex];
        setSelectedCategory(categoryInput.value, selectedOption?.dataset.categoryName || '');
    });

    if (useProductStock) {
        useProductStock.addEventListener('change', function () {
            productFields.classList.toggle('d-none', !this.checked);
            if (this.checked) {
                const selectedOption = categoryInput.options[categoryInput.selectedIndex];
                const selectedCategoryName = selectedOption?.dataset.categoryName || '';
                selectProductForCategory(selectedCategoryName);
                placeTotalField(true);
            } else {
                totalInput.setAttribute('required', 'required');
                productInput.value = '';
                placeTotalField(false);
            }
        });
    }

    if (totalInput) totalInput.addEventListener('input', handleRupiahInput);

    if (totalInput && totalInput.value) initRupiahValue(totalInput);

    expenseForm.addEventListener('submit', function (event) {
        const value = (catatanInput.value || '').trim();
        if (!value) {
            event.preventDefault();
            catatanInput.focus();
            catatanInput.classList.add('is-invalid');
            alert('Deskripsi pengeluaran wajib diisi.');
            return;
        }

        if (totalInput) totalInput.value = unformatRupiah(totalInput.value);
    });

    const initialCategoryId = categoryInput.value;
    const initialOption = categoryInput.options[categoryInput.selectedIndex];
    if (initialCategoryId && initialOption) {
        setSelectedCategory(initialCategoryId, initialOption.dataset.categoryName || '');
    } else {
        restockSection.classList.add('d-none');
        productInput.value = '';
        catatanInput.setAttribute('required', 'required');
    }
</script>
@endsection