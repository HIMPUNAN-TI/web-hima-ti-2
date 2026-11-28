@extends('layouts.admin_layout')

@section('page-title')
    Edit Rekening Pembayaran
@endsection

@section('content')
    <div class="container-xl">
        <div class="page-header d-print-none mb-3">
            <div class="row align-items-center">
                <div class="col">
                    <h2 class="page-title">Edit Rekening: {{ $bankAccount->bank_name }}</h2>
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
            <form action="{{ route('bank-accounts.update', $bankAccount->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label required">Nama Bank / E-Wallet</label>
                            <input type="text" name="bank_name" class="form-control" value="{{ old('bank_name', $bankAccount->bank_name) }}" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label required">Nomor Rekening / No. E-Wallet</label>
                            <input type="text" name="account_number" class="form-control" value="{{ old('account_number', $bankAccount->account_number) }}" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label required">Atas Nama (A/N)</label>
                            <input type="text" name="account_name" class="form-control" value="{{ old('account_name', $bankAccount->account_name) }}" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Gambar QR Code / QRIS (Opsional)</label>
                            <input type="file" name="qr_code_image" class="form-control" accept="image/*">
                            @if ($bankAccount->qr_code_image)
                                <div class="mt-2">
                                    <span class="text-muted small">QR saat ini:</span>
                                    <a href="{{ asset('images/bank_qr/' . $bankAccount->qr_code_image) }}" target="_blank" class="ms-2">
                                        Lihat Gambar
                                    </a>
                                </div>
                            @endif
                        </div>

                        <div class="col-12">
                            <label class="form-label">Petunjuk Transfer (Opsional)</label>
                            <textarea name="instructions" class="form-control" rows="3">{{ old('instructions', $bankAccount->instructions) }}</textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ old('is_active', $bankAccount->is_active) ? 'checked' : '' }}>
                                <span class="form-check-label">Aktifkan rekening ini (dapat dilihat peserta)</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="card-footer text-end">
                    <a href="{{ route('bank-accounts.index') }}" class="btn btn-link link-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
