@extends('layouts.admin_layout')

@section('page-title')
    Daftar Hadir — {{ $event->name }}
@endsection

@section('content')
    <div class="container-xl">
        <div class="page-header d-print-none mb-3">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <div class="page-pretitle">Rekap Kehadiran Peserta</div>
                    <h2 class="page-title">{{ $event->name }}</h2>
                    <div class="text-secondary mt-1">
                        Total Terdaftar: <strong>{{ $totalRegistered }}</strong> &bull;
                        Sudah Hadir: <strong class="text-success">{{ $totalAttended }}</strong> &bull;
                        Belum Hadir: <strong class="text-warning">{{ $totalRegistered - $totalAttended }}</strong>
                    </div>
                </div>
                <div class="col-auto ms-auto d-flex flex-wrap gap-2">
                    <div class="btn-group">
                        <a href="{{ route('attendances.export', ['event' => $event->id, 'format' => 'csv']) }}" class="btn btn-outline-success">
                            Ekspor CSV
                        </a>
                        <a href="{{ route('attendances.export', ['event' => $event->id, 'format' => 'excel']) }}" class="btn btn-success">
                            Ekspor Excel
                        </a>
                    </div>
                    <a href="{{ route('attendances.scan', $event->id) }}" class="btn btn-primary">
                        Buka Scanner QR
                    </a>
                    <a href="{{ route('attendances.index') }}" class="btn btn-secondary">
                        Kembali
                    </a>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Daftar Peserta Terdaftar</h3>
                <div class="card-actions">
                    <input type="text" id="searchParticipant" class="form-control form-control-sm" placeholder="Cari nama, NIM, atau kode tiket...">
                </div>
            </div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter text-nowrap" id="attendanceTable">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Peserta</th>
                            <th>NIM & Institusi</th>
                            <th>Kode Tiket</th>
                            <th>Status Kehadiran</th>
                            <th>Waktu Check-In</th>
                            <th class="text-center">Aksi Manual</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($participants as $index => $p)
                            <tr class="participant-row">
                                <td>{{ $index + 1 }}</td>
                                <td>
                                    <div class="fw-bold">{{ $p->name }}</div>
                                    <div class="text-secondary small">{{ $p->email }}</div>
                                </td>
                                <td>
                                    <div>{{ $p->nim ?? '-' }}</div>
                                    <div class="text-secondary small">{{ $p->institution }}</div>
                                </td>
                                <td>
                                    <span class="badge bg-blue-lt font-monospace">{{ $p->ticket_code ?? $p->registration_code }}</span>
                                </td>
                                <td>
                                    @if ($p->attendance)
                                        <span class="badge bg-success text-white">Hadir</span>
                                    @else
                                        <span class="badge bg-secondary-lt">Belum Hadir</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($p->attendance)
                                        {{ $p->attendance->checked_in_at->format('d M Y, H:i:s') }} WIB
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if (!$p->attendance)
                                        <button type="button" class="btn btn-sm btn-outline-success manual-checkin-btn"
                                            data-code="{{ $p->ticket_code ?? $p->registration_code }}"
                                            data-name="{{ $p->name }}">
                                            Tandai Hadir
                                        </button>
                                    @else
                                        <span class="text-success small fw-bold">&#10003; Tercatat</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    Belum ada peserta yang berstatus terdaftar untuk kegiatan ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // Search filter
    document.getElementById('searchParticipant').addEventListener('input', function() {
        const query = this.value.toLowerCase();
        document.querySelectorAll('.participant-row').forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(query) ? '' : 'none';
        });
    });

    // Manual Check-in button
    document.querySelectorAll('.manual-checkin-btn').forEach(btn => {
        btn.addEventListener('click', async function() {
            const code = this.dataset.code;
            const name = this.dataset.name;
            if (!confirm(`Catat kehadiran manual untuk ${name}?`)) return;

            this.disabled = true;
            this.textContent = 'Memproses...';

            try {
                const res = await fetch("{{ route('attendances.check-in', $event->id) }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': "{{ csrf_token() }}"
                    },
                    body: JSON.stringify({ code: code })
                });

                const data = await res.json();
                if (res.ok && data.success) {
                    location.reload();
                } else {
                    alert(data.message || 'Gagal mencatat kehadiran.');
                    this.disabled = false;
                    this.textContent = 'Tandai Hadir';
                }
            } catch (err) {
                alert('Terjadi kesalahan jaringan.');
                this.disabled = false;
                this.textContent = 'Tandai Hadir';
            }
        });
    });
</script>
@endpush
