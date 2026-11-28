@extends('layouts.admin_layout')

@section('page-title')
    Rekening Pembayaran
@endsection

@section('content')
    <div class="container-xl">
        <div class="page-header d-print-none mb-3">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <h2 class="page-title">
                        Kelola Rekening Tujuan Pembayaran
                    </h2>
                    <div class="text-secondary mt-1">
                        Rekening yang aktif akan ditampilkan kepada peserta saat melakukan konfirmasi transfer pembayaran.
                    </div>
                </div>
                <div class="col-auto ms-auto d-print-none">
                    <a href="{{ route('bank-accounts.create') }}" class="btn btn-primary">
                        <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                            <path d="M12 5l0 14" />
                            <path d="M5 12l14 0" />
                        </svg>
                        Tambah Rekening
                    </a>
                </div>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible" role="alert">
                <div class="d-flex">
                    <div>{{ session('success') }}</div>
                </div>
                <a class="btn-close" data-bs-dismiss="alert" aria-label="close"></a>
            </div>
        @endif

        <div class="card">
            <div class="table-responsive">
                <table class="table card-table table-vcenter text-nowrap datatable">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Bank / Layanan</th>
                            <th>Nomor Rekening / HP</th>
                            <th>Atas Nama (A/N)</th>
                            <th>QRIS</th>
                            <th>Status</th>
                            <th class="w-1 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($bankAccounts as $index => $account)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>
                                    <strong>{{ $account->bank_name }}</strong>
                                    @if ($account->instructions)
                                        <div class="text-secondary small text-truncate" style="max-width: 250px;">
                                            {{ $account->instructions }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-blue-lt font-monospace text-reset fs-3 px-2 py-1">
                                        {{ $account->account_number }}
                                    </span>
                                </td>
                                <td>{{ $account->account_name }}</td>
                                <td>
                                    @if ($account->qr_code_image)
                                        <a href="{{ asset('images/bank_qr/' . $account->qr_code_image) }}" target="_blank" class="btn btn-outline-secondary btn-sm">
                                            <i class="fa-solid fa-qrcode me-1"></i> Lihat QR
                                        </a>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($account->is_active)
                                        <span class="badge bg-success-lt">Aktif</span>
                                    @else
                                        <span class="badge bg-secondary-lt">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="btn-list flex-nowrap justify-content-center">
                                        <form action="{{ route('bank-accounts.toggle', $account->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm {{ $account->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}" title="{{ $account->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                                {{ $account->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>

                                        <a href="{{ route('bank-accounts.edit', $account->id) }}" class="btn btn-outline-primary btn-sm">
                                            Edit
                                        </a>

                                        <form action="{{ route('bank-accounts.destroy', $account->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus rekening ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    Belum ada rekening pembayaran yang ditambahkan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
