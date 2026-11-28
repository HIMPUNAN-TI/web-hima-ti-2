@extends('layouts.landing_layout')

@section('page-title')
    <section class="hero min-h-[35vh] mt-[73px] justify-items-start"
        style="background-image: url({{ asset('image/landing/dash5.png') }});">
        <div class="hero-overlay bg-[rgba(1,64,151,0.85)]"></div>

        <div class="hero-content text-neutral-content text-center px-8 md:px-16 lg:px-32">
            <div class="max-w-4xl">
                <div class="breadcrumbs text-sm text-blue-200">
                    <ul>
                        <li><a href="{{ route('landing.index') }}">Beranda</a></li>
                        <li><a href="{{ route('landing.profile.my-events') }}">Event Saya</a></li>
                        <li>Pembayaran</li>
                    </ul>
                </div>
                <h1 class="text-3xl md:text-5xl font-bold text-white mt-2">Instruksi Pembayaran</h1>
                <p class="text-blue-100 text-sm md:text-base mt-2">
                    {{ $payment->event->name ?? 'Kegiatan' }}
                </p>
            </div>
        </div>
    </section>
@endsection

@section('content')
    <section class="bg-gray-50 px-4 sm:px-8 md:px-16 lg:px-32 py-10 lg:py-16">
        <div class="max-w-6xl mx-auto">

            <!-- Alerts -->
            @if (session('success'))
                <div class="alert alert-success shadow-md mb-6">
                    <i class="fa-solid fa-circle-check text-xl"></i>
                    <div>
                        <h4 class="font-bold">Berhasil!</h4>
                        <div class="text-sm">{{ session('success') }}</div>
                    </div>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-error shadow-md mb-6 text-white">
                    <i class="fa-solid fa-circle-exclamation text-xl"></i>
                    <div>
                        <h4 class="font-bold">Perhatian!</h4>
                        <div class="text-sm">{{ session('error') }}</div>
                    </div>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-error shadow-md mb-6 text-white">
                    <i class="fa-solid fa-circle-xmark text-xl"></i>
                    <div>
                        <h4 class="font-bold">Terdapat kesalahan:</h4>
                        <ul class="text-sm list-disc list-inside">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <!-- Steps Progress Bar -->
            <div class="mb-10 bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                <ul class="steps steps-vertical sm:steps-horizontal w-full">
                    <li class="step step-primary">Daftar Kegiatan</li>
                    <li class="step {{ in_array($payment->status, ['menunggu pembayaran', 'menunggu verifikasi', 'valid', 'terdaftar']) ? 'step-primary' : '' }}">
                        Transfer Biaya
                    </li>
                    <li class="step {{ in_array($payment->status, ['menunggu verifikasi', 'valid', 'terdaftar']) ? 'step-primary' : '' }}">
                        Unggah Bukti
                    </li>
                    <li class="step {{ in_array($payment->status, ['valid', 'terdaftar']) ? 'step-primary' : '' }}">
                        Verifikasi
                    </li>
                    <li class="step {{ in_array($payment->status, ['valid', 'terdaftar']) ? 'step-primary' : '' }}">
                        Tiket & Kuitansi
                    </li>
                </ul>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                
                <!-- Kolom Kiri: Rincian Tagihan & Rekening Tujuan -->
                <div class="lg:col-span-7 space-y-6">

                    <!-- Status Banner -->
                    @if ($payment->status === 'menunggu pembayaran')
                        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 flex items-start gap-4">
                            <div class="w-10 h-10 rounded-xl bg-amber-500 text-white flex items-center justify-center flex-shrink-0 text-xl">
                                <i class="fa-solid fa-hourglass-half"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-amber-900 text-lg">Menunggu Pembayaran</h3>
                                <p class="text-amber-800 text-sm mt-1">
                                    Silakan transfer sesuai nominal yang tertera ke salah satu rekening di bawah ini sebelum batas pembayaran berakhir.
                                </p>
                            </div>
                        </div>
                    @elseif ($payment->status === 'menunggu verifikasi' || $payment->status === 'pending')
                        <div class="bg-blue-50 border border-blue-200 rounded-2xl p-5 flex items-start gap-4">
                            <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center flex-shrink-0 text-xl">
                                <i class="fa-solid fa-clock-rotate-left"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-blue-900 text-lg">Menunggu Verifikasi</h3>
                                <p class="text-blue-800 text-sm mt-1">
                                    Bukti pembayaran Anda telah kami terima dan sedang diverifikasi oleh panitia. Tiket dan kuitansi akan diterbitkan setelah pembayaran disetujui.
                                </p>
                            </div>
                        </div>
                    @elseif ($payment->status === 'ditolak')
                        <div class="bg-rose-50 border border-rose-200 rounded-2xl p-5 flex items-start gap-4">
                            <div class="w-10 h-10 rounded-xl bg-rose-600 text-white flex items-center justify-center flex-shrink-0 text-xl">
                                <i class="fa-solid fa-triangle-exclamation"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-rose-900 text-lg">Bukti Pembayaran Ditolak</h3>
                                <p class="text-rose-800 text-sm mt-1">
                                    <strong>Alasan:</strong> {{ $payment->decline_reason ?? 'Bukti transfer tidak valid atau dana belum diterima.' }}
                                </p>
                                @if (!$payment->isPaymentExpired())
                                    <p class="text-rose-700 text-xs mt-2 font-medium">
                                        Anda dapat mengunggah ulang bukti pembayaran yang valid sebelum batas pembayaran berakhir.
                                    </p>
                                @endif
                            </div>
                        </div>
                    @elseif ($payment->status === 'valid' || $payment->status === 'terdaftar')
                        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-5 flex items-start gap-4">
                            <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center flex-shrink-0 text-xl">
                                <i class="fa-solid fa-circle-check"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-emerald-900 text-lg">Pembayaran Terverifikasi (Lunas)</h3>
                                <p class="text-emerald-800 text-sm mt-1">
                                    Selamat! Pendaftaran Anda telah disetujui dan berstatus resmi terdaftar.
                                </p>
                            </div>
                        </div>
                    @elseif ($payment->status === 'kedaluwarsa' || $payment->isPaymentExpired())
                        <div class="bg-gray-100 border border-gray-300 rounded-2xl p-5 flex items-start gap-4">
                            <div class="w-10 h-10 rounded-xl bg-gray-500 text-white flex items-center justify-center flex-shrink-0 text-xl">
                                <i class="fa-solid fa-calendar-xmark"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-gray-800 text-lg">Batas Waktu Telah Kedaluwarsa</h3>
                                <p class="text-gray-600 text-sm mt-1">
                                    Batas waktu pembayaran untuk pendaftaran ini telah berakhir. Jika Anda masih ingin mengikuti kegiatan ini, silakan periksa kuota dan daftar kembali.
                                </p>
                            </div>
                        </div>
                    @endif

                    <!-- Card Rincian Nominal & Deadline -->
                    <div class="card bg-white shadow-sm border border-gray-100">
                        <div class="card-body p-6">
                            <h3 class="text-lg font-bold text-gray-900 border-b pb-3 mb-4 flex items-center gap-2">
                                <i class="fa-solid fa-receipt text-primary"></i>
                                Rincian Pembayaran
                            </h3>

                            <div class="space-y-4">
                                <div class="flex justify-between items-center text-sm">
                                    <span class="text-gray-500">Nomor Registrasi</span>
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono font-bold text-gray-900 bg-gray-100 px-2.5 py-1 rounded-md">
                                            {{ $payment->registration_code }}
                                        </span>
                                        <button type="button" onclick="copyText('{{ $payment->registration_code }}', 'Nomor registrasi disalin!')" class="btn btn-ghost btn-xs text-primary" title="Salin Kode">
                                            <i class="fa-regular fa-copy"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="flex justify-between items-center text-sm">
                                    <span class="text-gray-500">Kegiatan</span>
                                    <span class="font-semibold text-gray-900 text-right">{{ $payment->event->name ?? '-' }}</span>
                                </div>

                                <div class="flex justify-between items-center text-sm">
                                    <span class="text-gray-500">Peserta</span>
                                    <span class="font-medium text-gray-800">{{ $payment->name }} ({{ $payment->institution }})</span>
                                </div>

                                <div class="flex justify-between items-center text-sm">
                                    <span class="text-gray-500">Batas Waktu Pembayaran</span>
                                    <span class="font-semibold text-rose-600 flex items-center gap-1.5">
                                        <i class="fa-regular fa-clock"></i>
                                        {{ $payment->effective_due_date ? $payment->effective_due_date->translatedFormat('d F Y, H:i') . ' WIB' : '-' }}
                                    </span>
                                </div>

                                <div class="pt-4 border-t border-dashed flex justify-between items-center">
                                    <div>
                                        <span class="text-xs text-gray-500 block uppercase tracking-wider font-semibold">Total Tagihan</span>
                                        <div class="text-3xl font-extrabold text-primary tracking-tight">
                                            Rp{{ number_format($payment->event->price ?? 0, 0, ',', '.') }}
                                        </div>
                                    </div>
                                    <button type="button" onclick="copyText('{{ (int)($payment->event->price ?? 0) }}', 'Nominal transfer disalin!')" class="btn btn-outline btn-primary btn-sm gap-2">
                                        <i class="fa-regular fa-copy"></i> Salin Nominal
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Rekening Tujuan Transfer (Manual Transfer) -->
                    <div class="card bg-white shadow-sm border border-gray-100">
                        <div class="card-body p-6">
                            <h3 class="text-lg font-bold text-gray-900 border-b pb-3 mb-4 flex items-center justify-between">
                                <span class="flex items-center gap-2">
                                    <i class="fa-solid fa-building-columns text-primary"></i>
                                    Rekening Tujuan Transfer
                                </span>
                                <span class="text-xs font-normal text-gray-500">Transfer Manual</span>
                            </h3>

                            @if ($bankAccounts->count() > 0)
                                <div class="space-y-4">
                                    @foreach ($bankAccounts as $account)
                                        <div class="border border-gray-200 rounded-xl p-4 hover:border-primary/50 transition-colors bg-gradient-to-r from-gray-50 to-white">
                                            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                                                <div>
                                                    <span class="badge badge-primary font-bold text-xs mb-1">
                                                        {{ $account->bank_name }}
                                                    </span>
                                                    <div class="flex items-center gap-3 mt-1">
                                                        <span class="font-mono text-xl md:text-2xl font-black text-gray-900 tracking-wider">
                                                            {{ $account->account_number }}
                                                        </span>
                                                        <button type="button" onclick="copyText('{{ $account->account_number }}', 'Nomor rekening {{ $account->bank_name }} disalin!')" class="btn btn-sm btn-ghost text-primary hover:bg-primary/10 gap-1.5" title="Salin Nomor Rekening">
                                                            <i class="fa-regular fa-copy"></i>
                                                            <span class="text-xs">Salin</span>
                                                        </button>
                                                    </div>
                                                    <p class="text-sm text-gray-600 mt-1">
                                                        a.n. <strong class="text-gray-900">{{ $account->account_name }}</strong>
                                                    </p>
                                                </div>

                                                @if ($account->qr_code_image)
                                                    <div class="flex-shrink-0 text-center">
                                                        <a href="{{ asset('images/bank_qr/' . $account->qr_code_image) }}" target="_blank" class="inline-block p-1 border rounded-lg bg-white shadow-sm hover:shadow-md transition">
                                                            <img src="{{ asset('images/bank_qr/' . $account->qr_code_image) }}" alt="QRIS {{ $account->bank_name }}" class="w-16 h-16 object-contain">
                                                            <span class="text-[10px] text-gray-500 block mt-0.5">Buka QRIS</span>
                                                        </a>
                                                    </div>
                                                @endif
                                            </div>

                                            @if ($account->instructions)
                                                <div class="mt-3 pt-3 border-t border-gray-100 text-xs text-gray-500">
                                                    <i class="fa-solid fa-circle-info text-primary mr-1"></i>
                                                    {{ $account->instructions }}
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="text-center py-6 text-gray-500">
                                    <i class="fa-solid fa-circle-question text-3xl mb-2 text-gray-400"></i>
                                    <p class="text-sm">Belum ada data rekening aktif yang dapat ditampilkan. Silakan hubungi admin panitia.</p>
                                </div>
                            @endif

                            <div class="mt-4 p-4 rounded-xl bg-blue-50/70 text-blue-900 text-xs space-y-1">
                                <p class="font-bold"><i class="fa-solid fa-lightbulb text-amber-500 mr-1"></i> Tips Pembayaran:</p>
                                <ul class="list-disc list-inside space-y-0.5 text-blue-800">
                                    <li>Pastikan nominal transfer sesuai persis hingga digit terakhir.</li>
                                    <li>Beri keterangan nomor registrasi <strong>{{ $payment->registration_code }}</strong> pada berita transfer jika memungkinkan.</li>
                                    <li>Simpan tangkapan layar (screenshot) atau foto bukti transfer untuk diunggah pada formulir di samping.</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Kolom Kanan: Form Unggah Bukti Pembayaran -->
                <div class="lg:col-span-5 space-y-6">

                    <div class="card bg-white shadow-sm border border-gray-100">
                        <div class="card-body p-6">
                            <h3 class="text-lg font-bold text-gray-900 border-b pb-3 mb-4 flex items-center gap-2">
                                <i class="fa-solid fa-cloud-arrow-up text-primary"></i>
                                Bukti Pembayaran
                            </h3>

                            <!-- Jika sudah ada bukti yang diunggah -->
                            @if ($payment->proof_of_payment)
                                <div class="mb-5 p-4 rounded-xl bg-gray-50 border border-gray-200">
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Berkas Terunggah</span>
                                        <span class="badge badge-sm badge-success text-white">Sudah Dikirim</span>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-lg bg-primary/10 text-primary flex items-center justify-center text-xl flex-shrink-0">
                                            @if (Str::of($payment->proof_of_payment)->lower()->endsWith('.pdf'))
                                                <i class="fa-solid fa-file-pdf text-rose-500"></i>
                                            @else
                                                <i class="fa-solid fa-file-image"></i>
                                            @endif
                                        </div>
                                        <div class="flex-grow min-w-0">
                                            <p class="text-sm font-semibold text-gray-900 truncate">
                                                {{ $payment->proof_of_payment }}
                                            </p>
                                            <p class="text-xs text-gray-500">
                                                Tersimpan privat & aman
                                            </p>
                                        </div>
                                    </div>
                                    <div class="mt-3 pt-3 border-t border-gray-200 flex gap-2">
                                        <a href="{{ route('landing.payments.proof', $payment->registration_code) }}" target="_blank" class="btn btn-outline btn-primary btn-sm flex-1 gap-2">
                                            <i class="fa-solid fa-eye"></i> Lihat Bukti
                                        </a>
                                    </div>
                                </div>
                            @endif

                            <!-- Form Unggah Bukti Baru / Unggah Ulang -->
                            @if ($payment->status === 'valid' || $payment->status === 'terdaftar')
                                <div class="text-center py-6">
                                    <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto text-2xl mb-3">
                                        <i class="fa-solid fa-check-double"></i>
                                    </div>
                                    <h4 class="font-bold text-gray-900 text-lg">Pembayaran Telah Lunas</h4>
                                    <p class="text-gray-600 text-sm mt-1 mb-4">
                                        Anda telah resmi terdaftar pada kegiatan ini. Kuitansi resmi telah diterbitkan.
                                    </p>
                                    <div class="flex flex-col sm:flex-row gap-2 justify-center">
                                        <a href="{{ route('landing.payments.ticket', $payment->registration_code) }}" class="btn btn-primary btn-sm text-white gap-2">
                                            <i class="fa-solid fa-qrcode"></i> Lihat Tiket (QR)
                                        </a>
                                        <a href="{{ route('landing.payments.receipt', $payment->registration_code) }}" class="btn btn-outline btn-success btn-sm gap-2">
                                            <i class="fa-solid fa-file-pdf"></i> Kuitansi (PDF)
                                        </a>
                                    </div>
                                </div>
                            @elseif ($payment->isPaymentExpired())
                                <div class="text-center py-6 text-gray-500">
                                    <i class="fa-solid fa-clock-rotate-left text-4xl text-gray-300 mb-3"></i>
                                    <h4 class="font-bold text-gray-800">Batas Pembayaran Berakhir</h4>
                                    <p class="text-xs text-gray-500 mt-1">
                                        Tidak dapat mengunggah bukti pembayaran karena batas waktu telah kedaluwarsa.
                                    </p>
                                </div>
                            @else
                                <!-- Form aktif: Menunggu pembayaran, Menunggu Verifikasi (reupload jika salah), atau Ditolak -->
                                <form action="{{ route('landing.payments.submit', $payment->registration_code) }}" method="POST" enctype="multipart/form-data" id="uploadForm">
                                    @csrf

                                    @if ($payment->proof_of_payment)
                                        <p class="text-xs text-gray-500 mb-3">
                                            <i class="fa-solid fa-rotate mr-1"></i> Ingin memperbarui bukti pembayaran? Pilih berkas baru di bawah ini:
                                        </p>
                                    @else
                                        <p class="text-xs text-gray-500 mb-3">
                                            Unggah foto atau tangkapan layar struk transfer Anda:
                                        </p>
                                    @endif

                                    <!-- Dropzone Upload Area -->
                                    <div class="relative border-2 border-dashed border-gray-300 hover:border-primary rounded-2xl p-6 text-center cursor-pointer transition-colors bg-gray-50/50 hover:bg-white" id="dropzoneContainer">
                                        <input type="file" name="proof_of_payment" id="proof_of_payment" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" accept=".jpg,.jpeg,.png,.pdf" required>
                                        
                                        <div id="dropzonePrompt" class="space-y-2">
                                            <div class="w-12 h-12 rounded-full bg-primary/10 text-primary flex items-center justify-center mx-auto text-xl">
                                                <i class="fa-solid fa-arrow-up-from-bracket"></i>
                                            </div>
                                            <div class="text-sm font-semibold text-gray-700">
                                                Klik untuk pilih berkas <span class="font-normal text-gray-500">atau tarik ke sini</span>
                                            </div>
                                            <p class="text-xs text-gray-400">
                                                Format: JPG, PNG, atau PDF (Maks. 2 MB)
                                            </p>
                                        </div>

                                        <!-- Selected File Preview -->
                                        <div id="dropzonePreview" class="hidden space-y-2">
                                            <div class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto text-xl">
                                                <i class="fa-solid fa-check"></i>
                                            </div>
                                            <p class="text-sm font-semibold text-gray-900 truncate" id="selectedFileName"></p>
                                            <p class="text-xs text-gray-500" id="selectedFileSize"></p>
                                            <span class="text-xs text-primary underline">Ganti file</span>
                                        </div>
                                    </div>

                                    <!-- Warning Validation Info -->
                                    <div class="mt-4 flex items-center gap-2 text-xs text-gray-500">
                                        <i class="fa-solid fa-shield-halved text-emerald-600"></i>
                                        <span>Disimpan secara privat pada Cloudflare R2</span>
                                    </div>

                                    <button type="submit" id="submitBtn" class="btn btn-primary w-full mt-5 gap-2">
                                        <i class="fa-solid fa-upload"></i>
                                        {{ $payment->proof_of_payment ? 'Kirim Ulang Bukti Pembayaran' : 'Kirim Bukti Pembayaran' }}
                                    </button>
                                </form>
                            @endif

                        </div>
                    </div>

                    <!-- Bantuan -->
                    <div class="card bg-white shadow-sm border border-gray-100">
                        <div class="card-body p-6 text-sm">
                            <h4 class="font-bold text-gray-900 mb-2 flex items-center gap-2">
                                <i class="fa-solid fa-headset text-primary"></i> Butuh Bantuan?
                            </h4>
                            <p class="text-gray-600 text-xs leading-relaxed mb-3">
                                Mengalami kendala transfer atau verifikasi pembayaran? Tim panitia Himaprodi TI siap membantu Anda.
                            </p>
                            <a href="{{ route('landing.contact.index') }}" class="btn btn-outline btn-sm w-full gap-2">
                                <i class="fa-solid fa-envelope"></i> Hubungi Panitia
                            </a>
                        </div>
                    </div>

                </div>

            </div>

        </div>
    </section>

    <!-- Toast Notification for Copy -->
    <div id="copyToast" class="toast toast-bottom toast-center z-50 hidden transition-opacity duration-300">
        <div class="alert alert-info text-white shadow-lg text-sm py-2 px-4 rounded-xl flex items-center gap-2">
            <i class="fa-solid fa-check"></i>
            <span id="copyToastMessage">Berhasil disalin!</span>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // Copy to clipboard helper
    function copyText(text, message) {
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(() => {
                showToast(message);
            }).catch(() => {
                fallbackCopy(text, message);
            });
        } else {
            fallbackCopy(text, message);
        }
    }

    function fallbackCopy(text, message) {
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.style.position = 'fixed';
        textarea.style.left = '-9999px';
        document.body.appendChild(textarea);
        textarea.focus();
        textarea.select();
        try {
            document.execCommand('copy');
            showToast(message);
        } catch (err) {
            alert('Silakan salin teks secara manual: ' + text);
        }
        document.body.removeChild(textarea);
    }

    function showToast(message) {
        const toast = document.getElementById('copyToast');
        const msgEl = document.getElementById('copyToastMessage');
        msgEl.textContent = message;
        toast.classList.remove('hidden');
        toast.classList.add('opacity-100');
        setTimeout(() => {
            toast.classList.add('hidden');
        }, 2500);
    }

    // File input preview & validation (Strictly 2 MB)
    const fileInput = document.getElementById('proof_of_payment');
    const promptEl = document.getElementById('dropzonePrompt');
    const previewEl = document.getElementById('dropzonePreview');
    const fileNameEl = document.getElementById('selectedFileName');
    const fileSizeEl = document.getElementById('selectedFileSize');
    const submitBtn = document.getElementById('submitBtn');

    if (fileInput) {
        fileInput.addEventListener('change', function(e) {
            const file = this.files[0];
            if (!file) return;

            // 2 MB in bytes = 2 * 1024 * 1024 = 2097152 bytes
            const maxSize = 2 * 1024 * 1024;
            if (file.size > maxSize) {
                alert('Ukuran file melebihi batas maksimal 2 MB! File Anda: ' + (file.size / (1024 * 1024)).toFixed(2) + ' MB. Silakan kompres atau pilih file lain.');
                this.value = '';
                previewEl.classList.add('hidden');
                promptEl.classList.remove('hidden');
                return;
            }

            // Check extension
            const allowed = ['jpg', 'jpeg', 'png', 'pdf'];
            const ext = file.name.split('.').pop().toLowerCase();
            if (!allowed.includes(ext)) {
                alert('Format file tidak didukung! Harap unggah berkas JPG, PNG, atau PDF.');
                this.value = '';
                previewEl.classList.add('hidden');
                promptEl.classList.remove('hidden');
                return;
            }

            fileNameEl.textContent = file.name;
            fileSizeEl.textContent = (file.size / 1024).toFixed(1) + ' KB';
            promptEl.classList.add('hidden');
            previewEl.classList.remove('hidden');
        });
    }

    // Loading state when form submitted
    const uploadForm = document.getElementById('uploadForm');
    if (uploadForm && submitBtn) {
        uploadForm.addEventListener('submit', function() {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="loading loading-spinner loading-sm"></span> Mengunggah Bukti...';
        });
    }
</script>
@endpush
