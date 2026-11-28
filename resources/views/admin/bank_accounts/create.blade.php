@extends('layouts.admin_layout')

@section('page-title')
    Tambah Rekening Pembayaran
@endsection

@section('content')
    <div class="container-xl">
        <div class="page-header d-print-none mb-3">
            <div class="row align-items-center">
                <div class="col">
                    <h2 class="page-title">Tambah Rekening Tujuan Pembayaran</h2>
                </div>
                <div class="col-auto ms-auto">
                    <a href="{{ route('bank-accounts.index') }}" class="btn btn-secondary">
                        Kembali
                    </a>
                </div>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card">
            <form action="{{ route('bank-accounts.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label required">Nama Bank / E-Wallet</label>
                            <input type="text" name="bank_name" class="form-control" placeholder="Contoh: Bank BRI, Bank BCA, GoPay, DANA" value="{{ old('bank_name') }}" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label required">Nomor Rekening / No. E-Wallet</label>
                            <input type="text" name="account_number" class="form-control" placeholder="Contoh: 036801090268503" value="{{ old('account_number') }}" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label required">Atas Nama (A/N)</label>
                            <input type="text" name="account_name" class="form-control" placeholder="Contoh: Ida Ayu Ika Pramesti Kesuma" value="{{ old('account_name') }}" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Gambar QR Code / QRIS (Opsional)</label>
                            <input type="file" name="qr_code_image" class="form-control" accept="image/*">
                            <div class="form-text">Maksimal 2 MB (JPG, PNG, WebP).</div>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Petunjuk Transfer (Opsional)</label>
                            <textarea name="instructions" class="form-control" rows="3" placeholder="Contoh: Cantumkan kode registrasi pada berita transfer, simpan struk transfer untuk diunggah.">{{ old('instructions') }}</textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }}>
                                <span class="form-check-label">Aktifkan rekening ini sekarang (dapat dilihat peserta)</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="card-footer text-end">
                    <a href="{{ route('bank-accounts.index') }}" class="btn btn-link link-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Rekening</button>
                </div>
            </form>
        </div>
    </div>
@endsection
