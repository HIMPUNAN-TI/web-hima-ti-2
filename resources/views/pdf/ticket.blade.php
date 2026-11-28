<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>E-Tiket - {{ $ticketCode }}</title>
    <style>
        @page {
            margin: 30px 36px;
            size: a4 portrait;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #1e293b;
            font-size: 12px;
            margin: 0;
            padding: 0;
        }
        .ticket-container {
            border: 2px solid #1e3a8a;
            border-radius: 12px;
            overflow: hidden;
        }
        .ticket-header {
            background-color: #014097;
            color: #ffffff;
            padding: 20px 24px;
        }
        .ticket-header h1 {
            margin: 4px 0 0 0;
            font-size: 20px;
            font-weight: 800;
        }
        .ticket-header p {
            margin: 4px 0 0 0;
            font-size: 11px;
            color: #dbeafe;
        }
        .ticket-badge {
            display: inline-block;
            background-color: #1d4ed8;
            border: 1px solid #60a5fa;
            padding: 3px 10px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .ticket-body {
            width: 100%;
            border-collapse: collapse;
        }
        .qr-cell {
            width: 40%;
            text-align: center;
            vertical-align: middle;
            padding: 24px;
            background-color: #f8fafc;
            border-right: 2px dashed #cbd5e1;
        }
        .qr-code-box {
            background: #ffffff;
            padding: 10px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            display: inline-block;
        }
        .ticket-code-text {
            font-family: 'Courier New', Courier, monospace;
            font-size: 15px;
            font-weight: 800;
            color: #0f172a;
            margin-top: 10px;
            letter-spacing: 1.5px;
        }
        .info-cell {
            width: 60%;
            padding: 24px;
            vertical-align: top;
        }
        .info-row {
            margin-bottom: 12px;
        }
        .info-label {
            font-size: 10px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: 700;
            display: block;
        }
        .info-value {
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
        }
        .ticket-footer {
            background-color: #f1f5f9;
            padding: 12px 24px;
            font-size: 10px;
            color: #475569;
            border-top: 1px solid #e2e8f0;
        }
    </style>
</head>
<body>
    <div class="ticket-container">
        <div class="ticket-header">
            <span class="ticket-badge">E-Tiket Resmi &bull; HIMAPRODI TI ITB STIKOM Bali</span>
            <h1>{{ $event->name ?? 'Kegiatan' }}</h1>
            <p>Lokasi: {{ $event->location ?? '-' }} &bull; Tanggal: {{ $event && $event->date ? \Carbon\Carbon::parse($event->date)->translatedFormat('d F Y') : '-' }}</p>
        </div>

        <table class="ticket-body">
            <tr>
                <td class="qr-cell">
                    <div class="qr-code-box">
                        <img src="{{ $qrDataUri }}" alt="QR Code" style="width: 170px; height: 170px;">
                    </div>
                    <div class="ticket-code-text">{{ $ticketCode }}</div>
                    <div style="font-size: 10px; color: #64748b; margin-top: 4px;">
                        Scan saat registrasi ulang
                    </div>
                </td>
                <td class="info-cell">
                    <div class="info-row">
                        <span class="info-label">Nama Peserta</span>
                        <span class="info-value">{{ $payment->name }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Institusi / Universitas</span>
                        <span class="info-value">{{ $payment->institution }}</span>
                    </div>
                    @if ($payment->nim)
                        <div class="info-row">
                            <span class="info-label">NIM</span>
                            <span class="info-value">{{ $payment->nim }}</span>
                        </div>
                    @endif
                    <div class="info-row">
                        <span class="info-label">Nomor Pendaftaran</span>
                        <span class="info-value" style="font-family: monospace; color: #1d4ed8;">{{ $payment->registration_code }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Status Tiket</span>
                        <span class="info-value" style="color: #15803d;">TERDAFTAR / SAH</span>
                    </div>
                </td>
            </tr>
        </table>

        <div class="ticket-footer">
            <strong>Petunjuk:</strong> Harap membawa tiket ini (cetak atau tampilkan langsung dari layar HP Anda) saat menghadiri kegiatan. QR Code ini unik dan hanya berlaku untuk satu kali pencatatan kehadiran.
        </div>
    </div>
</body>
</html>
