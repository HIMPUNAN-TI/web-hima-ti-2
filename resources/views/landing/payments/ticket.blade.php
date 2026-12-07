@extends('layouts.landing_layout')

@section('page-title')
    <section class="hero min-h-[30vh] mt-[73px] justify-items-start"
        style="background-image: url({{ \App\Services\CloudflareR2Service::landingAsset('dash5.png') }});">
        <div class="hero-overlay bg-[rgba(1,64,151,0.85)]"></div>

        <div class="hero-content text-neutral-content text-center px-8 md:px-16 lg:px-32">
            <div class="max-w-4xl">
                <div class="breadcrumbs text-sm text-blue-200">
                    <ul>
                        <li><a href="{{ route('landing.index') }}">Beranda</a></li>
                        <li><a href="{{ route('landing.profile.my-events') }}">Event Saya</a></li>
                        <li>E-Tiket Peserta</li>
                    </ul>
                </div>
                <h1 class="text-3xl md:text-5xl font-bold text-white mt-2">E-Tiket Kegiatan</h1>
            </div>
        </div>
    </section>
@endsection

@section('content')
    <section class="bg-gray-50 px-4 sm:px-8 md:px-16 lg:px-32 py-12 lg:py-16">
        <div class="max-w-3xl mx-auto">

            <!-- Ticket Card -->
            <div class="bg-white rounded-3xl shadow-xl overflow-hidden border border-gray-100">
                <!-- Ticket Top Banner -->
                <div class="bg-gradient-to-r from-[#014097] to-[#1e5bb8] p-6 sm:p-8 text-white flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <div>
                        <span class="badge badge-info bg-white/20 border-none text-white text-xs font-semibold mb-2">
                            E-TIKET RESMI HIMAPRODI TI
                        </span>
                        <h2 class="text-2xl sm:text-3xl font-extrabold leading-tight">
                            {{ $payment->event->name ?? 'Kegiatan' }}
                        </h2>
                        <p class="text-blue-100 text-sm mt-1">
                            ITB STIKOM Bali &bull; {{ $payment->event->location ?? '-' }}
                        </p>
                    </div>
                    <div class="text-left sm:text-right flex-shrink-0">
                        <span class="text-xs text-blue-200 block uppercase tracking-wider">Kode Tiket</span>
                        <span class="font-mono text-xl font-black tracking-wider bg-white/15 px-3 py-1 rounded-lg inline-block mt-1">
                            {{ $ticketCode }}
                        </span>
                    </div>
                </div>

                <!-- Ticket Body -->
                <div class="p-6 sm:p-8 grid grid-cols-1 md:grid-cols-12 gap-8 items-center">
                    
                    <!-- Left: QR Code -->
                    <div class="md:col-span-5 flex flex-col items-center justify-center p-6 bg-gray-50 rounded-2xl border-2 border-dashed border-gray-200">
                        <div class="bg-white p-3 rounded-xl shadow-sm border border-gray-100">
                            <img src="{{ $qrDataUri }}" alt="QR Code Tiket {{ $ticketCode }}" class="w-48 h-48 object-contain">
                        </div>
                        <p class="font-mono font-bold text-gray-800 text-sm mt-3 tracking-widest">
                            {{ $ticketCode }}
                        </p>
                        <p class="text-xs text-gray-500 text-center mt-1">
                            Tunjukkan QR Code ini kepada panitia saat registrasi / absensi di lokasi acara.
                        </p>
                    </div>

                    <!-- Right: Details -->
                    <div class="md:col-span-7 space-y-4">
                        <div class="flex items-center justify-between border-b pb-3">
                            <span class="text-sm text-gray-500">Status Kehadiran</span>
                            @if ($payment->attendance)
                                <span class="badge badge-success text-white font-semibold gap-1.5 py-3 px-3">
                                    <i class="fa-solid fa-circle-check"></i>
                                    Sudah Hadir ({{ $payment->attendance->checked_in_at->format('H:i') }} WIB)
                                </span>
                            @else
                                <span class="badge badge-ghost font-semibold gap-1.5 py-3 px-3 text-gray-600">
                                    <i class="fa-regular fa-clock"></i>
                                    Belum Check-In
                                </span>
                            @endif
                        </div>

                        <div class="space-y-3 text-sm">
                            <div>
                                <span class="text-xs text-gray-400 uppercase font-semibold block">Nama Peserta</span>
                                <span class="font-bold text-gray-900 text-base">{{ $payment->name }}</span>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <span class="text-xs text-gray-400 uppercase font-semibold block">Institusi</span>
                                    <span class="font-medium text-gray-800">{{ $payment->institution }}</span>
                                </div>
                                <div>
                                    <span class="text-xs text-gray-400 uppercase font-semibold block">NIM</span>
                                    <span class="font-medium text-gray-800">{{ $payment->nim ?? '-' }}</span>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <span class="text-xs text-gray-400 uppercase font-semibold block">Tanggal Acara</span>
                                    <span class="font-medium text-gray-800">
                                        {{ $payment->event && $payment->event->date ? \Carbon\Carbon::parse($payment->event->date)->translatedFormat('d F Y') : '-' }}
                                    </span>
                                </div>
                                <div>
                                    <span class="text-xs text-gray-400 uppercase font-semibold block">No. Registrasi</span>
                                    <span class="font-mono font-semibold text-primary">{{ $payment->registration_code }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="pt-4 border-t flex flex-wrap gap-3">
                            <a href="{{ route('landing.payments.ticket.download', $payment->registration_code) }}" class="btn btn-primary flex-1 gap-2">
                                <i class="fa-solid fa-download"></i> Unduh Tiket (PDF)
                            </a>
                            <a href="{{ route('landing.profile.my-events') }}" class="btn btn-outline btn-ghost gap-2">
                                <i class="fa-solid fa-arrow-left"></i> Kembali
                            </a>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </section>
@endsection
