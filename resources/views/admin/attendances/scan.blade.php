@extends('layouts.admin_layout')

@section('page-title')
    Scan QR Kehadiran — {{ $event->name }}
@endsection

@section('content')
    <div class="container-xl">
        <div class="page-header d-print-none mb-3">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <div class="page-pretitle">Pencatatan Kehadiran</div>
                    <h2 class="page-title">{{ $event->name }}</h2>
                </div>
                <div class="col-auto ms-auto d-flex gap-2">
                    <a href="{{ route('attendances.list', $event->id) }}" class="btn btn-outline-primary">
                        Daftar Hadir ({{ $totalAttended }}/{{ $totalRegistered }})
                    </a>
                    <a href="{{ route('attendances.index') }}" class="btn btn-secondary">
                        Kembali
                    </a>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Kolom Kiri: Pemindai Kamera & Input Manual -->
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Pemindai QR Code Tiket</h3>
                        <div class="card-actions">
                            <span class="badge bg-blue-lt">Hadir: <span id="attendedCounter" class="ms-1 fw-bold">{{ $totalAttended }}</span> / {{ $totalRegistered }}</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Area Kamera html5-qrcode -->
                        <div id="reader" class="w-100 rounded border bg-light mb-3" style="min-height: 280px;"></div>

                        <!-- Hasil Scan Terakhir -->
                        <div id="scanResultAlert" class="alert d-none mb-3" role="alert">
                            <div class="d-flex">
                                <div id="scanResultContent"></div>
                            </div>
                        </div>

                        <!-- Form Input Manual / USB Scanner -->
                        <form id="manualCheckInForm" class="mt-3">
                            <label class="form-label">Input Manual / Barcode Scanner</label>
                            <div class="input-group">
                                <input type="text" id="manualCodeInput" class="form-control font-monospace" placeholder="Masukkan Kode Tiket (TKT-...) atau Kode Registrasi (REG-...)" autocomplete="off">
                                <button type="submit" class="btn btn-primary" id="manualSubmitBtn">
                                    Catat Hadir
                                </button>
                            </div>
                            <div class="form-text">Gunakan input ini jika kamera tidak tersedia atau menggunakan alat scanner eksternal.</div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Riwayat Scan Terbaru -->
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Riwayat Kehadiran Terbaru</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="table card-table table-vcenter">
                            <thead>
                                <tr>
                                    <th>Peserta</th>
                                    <th>Kode Tiket</th>
                                    <th>Waktu Hadir</th>
                                </tr>
                            </thead>
                            <tbody id="recentCheckInsBody">
                                @forelse ($recentAttendances as $att)
                                    <tr>
                                        <td>
                                            <div class="fw-bold">{{ $att->payment->name ?? '-' }}</div>
                                            <div class="text-secondary small">{{ $att->payment->institution ?? '-' }}</div>
                                        </td>
                                        <td>
                                            <span class="badge bg-green-lt font-monospace">{{ $att->ticket_code }}</span>
                                        </td>
                                        <td class="text-secondary">
                                            {{ $att->checked_in_at->format('H:i:s') }} WIB
                                        </td>
                                    </tr>
                                @empty
                                    <tr id="emptyRow">
                                        <td colspan="3" class="text-center py-4 text-muted">
                                            Belum ada peserta yang tercatat hadir.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
    const checkInUrl = "{{ route('attendances.check-in', $event->id) }}";
    const csrfToken = "{{ csrf_token() }}";
    let isProcessing = false;
    let lastScannedCode = '';
    let lastScanTime = 0;

    // Audio beep feedback
    function playBeep(isSuccess) {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = isSuccess ? 'sine' : 'sawtooth';
            osc.frequency.setValueAtTime(isSuccess ? 880 : 240, ctx.currentTime);
            gain.gain.setValueAtTime(0.15, ctx.currentTime);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + (isSuccess ? 0.15 : 0.3));
        } catch (e) {}
    }

    async function submitCode(code) {
        if (!code || isProcessing) return;

        // Debounce same code within 3 seconds
        const now = Date.now();
        if (code === lastScannedCode && (now - lastScanTime) < 3000) {
            return;
        }
        lastScannedCode = code;
        lastScanTime = now;
        isProcessing = true;

        const alertBox = document.getElementById('scanResultAlert');
        const alertContent = document.getElementById('scanResultContent');

        try {
            const response = await fetch(checkInUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ code: code })
            });

            const data = await response.json();

            alertBox.classList.remove('d-none', 'alert-success', 'alert-warning', 'alert-danger');

            if (response.ok && data.success) {
                playBeep(true);
                alertBox.classList.add('alert-success');
                alertContent.innerHTML = `
                    <h4 class="alert-title mb-1">&#10003; ${data.message}</h4>
                    <div class="text-secondary small">
                        <strong>Nama:</strong> ${data.participant.name} | 
                        <strong>Institusi:</strong> ${data.participant.institution} | 
                        <strong>Tiket:</strong> ${data.participant.ticket_code}
                    </div>
                `;

                // Update counter
                if (data.total_attended !== undefined) {
                    document.getElementById('attendedCounter').textContent = data.total_attended;
                }

                // Prepend to recent list
                const emptyRow = document.getElementById('emptyRow');
                if (emptyRow) emptyRow.remove();

                const tbody = document.getElementById('recentCheckInsBody');
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>
                        <div class="fw-bold">${data.participant.name}</div>
                        <div class="text-secondary small">${data.participant.institution}</div>
                    </td>
                    <td><span class="badge bg-green-lt font-monospace">${data.participant.ticket_code}</span></td>
                    <td class="text-secondary">${data.participant.checked_in_at} WIB</td>
                `;
                tbody.insertBefore(tr, tbody.firstChild);

            } else {
                playBeep(false);
                if (data.status === 'duplicate') {
                    alertBox.classList.add('alert-warning');
                    alertContent.innerHTML = `
                        <h4 class="alert-title mb-1">&#9888; ${data.message}</h4>
                        <div class="text-secondary small">Peserta: <strong>${data.participant?.name ?? '-'}</strong></div>
                    `;
                } else {
                    alertBox.classList.add('alert-danger');
                    alertContent.innerHTML = `<h4 class="alert-title mb-0">&#10007; ${data.message}</h4>`;
                }
            }
        } catch (err) {
            playBeep(false);
            alertBox.classList.remove('d-none', 'alert-success', 'alert-warning');
            alertBox.classList.add('alert-danger');
            alertContent.innerHTML = `<h4 class="alert-title mb-0">Terjadi kesalahan jaringan saat memproses tiket.</h4>`;
        } finally {
            isProcessing = false;
        }
    }

    // Manual Input Form
    document.getElementById('manualCheckInForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const input = document.getElementById('manualCodeInput');
        const code = input.value.trim();
        if (code) {
            lastScannedCode = ''; // allow manual retry immediately
            submitCode(code);
            input.value = '';
            input.focus();
        }
    });

    // Init Webcam QR Scanner
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof Html5QrcodeScanner !== 'undefined') {
            const html5QrcodeScanner = new Html5QrcodeScanner(
                "reader",
                { fps: 10, qrbox: { width: 250, height: 250 } },
                false
            );
            html5QrcodeScanner.render((decodedText) => {
                submitCode(decodedText);
            }, (errorMessage) => {
                // ignore scan frame errors
            });
        }
    });
</script>
@endpush
