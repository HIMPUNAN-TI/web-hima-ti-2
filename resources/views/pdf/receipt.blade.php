<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kuitansi Pembayaran - {{ $payment->receipt_number }}</title>
    <style>
        @page {
            margin: 28px 36px;
            size: a4 portrait;
        }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #1e293b;
            font-size: 12px;
            line-height: 1.5;
            margin: 0;
            padding: 0;
        }

        /* Kop Surat */
        .header-table {
            width: 100%;
            border-bottom: 3px double #0f172a;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }

        .header-table td {
            vertical-align: middle;
        }

        .org-title {
            text-align: center;
        }

        .org-title h2 {
            margin: 0;
            font-size: 16px;
            font-weight: 800;
            letter-spacing: 0.5px;
            color: #0f172a;
            text-transform: uppercase;
        }

        .org-title h3 {
            margin: 2px 0;
            font-size: 14px;
            font-weight: 700;
            color: #1d4ed8;
            text-transform: uppercase;
        }

        .org-title p {
            margin: 2px 0 0 0;
            font-size: 10px;
            color: #64748b;
        }

        /* Title & Receipt Meta */
        .receipt-banner {
            width: 100%;
            margin-bottom: 20px;
        }

        .receipt-title {
            font-size: 18px;
            font-weight: 800;
            text-transform: uppercase;
            color: #0f172a;
            letter-spacing: 1px;
            margin: 0 0 4px 0;
        }

        .receipt-number {
            font-size: 13px;
            font-weight: 700;
            color: #1d4ed8;
            font-family: 'Courier New', Courier, monospace;
        }

        .status-badge {
            display: inline-block;
            background-color: #dcfce7;
            color: #15803d;
            border: 1px solid #86efac;
            padding: 6px 14px;
            font-weight: 800;
            font-size: 12px;
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Info Section */
        .info-card {
            width: 100%;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            margin-bottom: 18px;
            border-collapse: collapse;
        }

        .info-card th {
            background-color: #f8fafc;
            text-align: left;
            padding: 8px 12px;
            font-size: 11px;
            text-transform: uppercase;
            color: #475569;
            border-bottom: 1px solid #e2e8f0;
        }

        .info-card td {
            padding: 8px 12px;
            border-bottom: 1px solid #f1f5f9;
        }

        .info-label {
            width: 32%;
            color: #64748b;
            font-weight: 600;
            font-size: 11px;
        }

        .info-value {
            width: 68%;
            color: #0f172a;
            font-weight: 600;
        }

        /* Table Rincian Biaya */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .items-table th {
            background-color: #1e3a8a;
            color: #ffffff;
            padding: 10px 12px;
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 700;
            text-align: left;
        }

        .items-table td {
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
            color: #1e293b;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        /* Total Highlight */
        .total-box {
            width: 100%;
            margin-bottom: 24px;
        }

        .total-amount-box {
            background-color: #eff6ff;
            border: 2px solid #bfdbfe;
            border-radius: 6px;
            padding: 12px 18px;
            text-align: right;
        }

        .total-label {
            font-size: 11px;
            text-transform: uppercase;
            color: #1e40af;
            font-weight: 700;
        }

        .total-value {
            font-size: 22px;
            font-weight: 800;
            color: #1d4ed8;
            margin-top: 2px;
        }

        /* Signatures */
        .footer-table {
            width: 100%;
            margin-top: 30px;
        }

        .signature-box {
            width: 45%;
            text-align: center;
            vertical-align: top;
        }

        .signature-line {
            margin-top: 60px;
            font-weight: 700;
            text-decoration: underline;
            color: #0f172a;
        }

        .signature-sub {
            font-size: 10px;
            color: #64748b;
        }

        .note-box {
            font-size: 10px;
            color: #64748b;
            background-color: #f8fafc;
            border-left: 3px solid #94a3b8;
            padding: 8px 12px;
            margin-top: 25px;
            border-radius: 0 4px 4px 0;
        }
    </style>
</head>
<body>

    <!-- Kop Surat Resmi -->
    <table class="header-table">
        <tr>
            <td style="width: 15%; text-align: left;">
                <img src="{{ public_path('tabler/static/logo/hima.png') }}" alt="Logo Hima" style="height: 55px; max-width: 80px;">
            </td>
            <td class="org-title" style="width: 70%;">
                <h2>HIMPUNAN MAHASISWA PROGRAM STUDI TEKNOLOGI INFORMASI</h2>
                <h3>INSTITUT TEKNOLOGI DAN BISNIS (ITB) STIKOM BALI</h3>
                <p>Jl. Raya Puputan No. 86, Renon, Denpasar - Bali | Email: himati@stikom-bali.ac.id | Website: belajarugehti2026.my.id</p>
            </td>
            <td style="width: 15%; text-align: right;">
                <!-- Logo Space / Decorative -->
            </td>
        </tr>
    </table>

    <!-- Banner Judul Kuitansi & Status -->
    <table class="receipt-banner">
        <tr>
            <td style="width: 65%;">
                <h1 class="receipt-title">Kuitansi Pembayaran Resmi</h1>
                <div class="receipt-number">NO: {{ $payment->receipt_number ?? 'KWT-' . $payment->registration_code }}</div>
                <div style="font-size: 11px; color: #64748b; margin-top: 4px;">
                    Nomor Pendaftaran: <strong>{{ $payment->registration_code }}</strong>
                </div>
            </td>
            <td style="width: 35%; text-align: right; vertical-align: top;">
                <span class="status-badge">&#10003; LUNAS (VERIFIED)</span>
                <div style="font-size: 10px; color: #64748b; margin-top: 6px;">
                    Disetujui: {{ $payment->verified_at ? $payment->verified_at->translatedFormat('d F Y, H:i') . ' WIB' : now()->translatedFormat('d F Y') }}
                </div>
            </td>
        </tr>
    </table>

    <!-- Data Peserta -->
    <table class="info-card">
        <thead>
            <tr>
                <th colspan="2">Identitas Peserta</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="info-label">Telah Diterima Dari</td>
                <td class="info-value">{{ $payment->name }}</td>
            </tr>
            @if ($payment->nim)
                <tr>
                    <td class="info-label">NIM</td>
                    <td class="info-value">{{ $payment->nim }}</td>
                </tr>
            @endif
            <tr>
                <td class="info-label">Asal Institusi / Universitas</td>
                <td class="info-value">{{ $payment->institution }}</td>
            </tr>
            <tr>
                <td class="info-label">Email & Telepon</td>
                <td class="info-value">{{ $payment->email }} &bull; {{ $payment->telephone_number }}</td>
            </tr>
        </tbody>
    </table>

    <!-- Rincian Pembayaran Kegiatan -->
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 55%;">Uraian Pembayaran Kegiatan</th>
                <th style="width: 20%;" class="text-center">Jadwal Acara</th>
                <th style="width: 25%;" class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <strong style="font-size: 13px; color: #0f172a;">{{ $payment->event->name ?? 'Kegiatan' }}</strong>
                    <div style="font-size: 10px; color: #64748b; margin-top: 3px;">
                        Lokasi: {{ $payment->event->location ?? '-' }}
                    </div>
                </td>
                <td class="text-center" style="font-size: 11px;">
                    {{ $payment->event && $payment->event->date ? \Carbon\Carbon::parse($payment->event->date)->translatedFormat('d M Y') : '-' }}
                </td>
                <td class="text-right" style="font-weight: 700; font-size: 13px;">
                    Rp {{ number_format($payment->event->price ?? 0, 0, ',', '.') }},-
                </td>
            </tr>
        </tbody>
    </table>

    <!-- Total Tagihan -->
    <table class="total-box">
        <tr>
            <td style="width: 50%; vertical-align: middle;">
                <div style="font-size: 11px; color: #475569;">
                    Metode Pembayaran: <strong>Transfer Manual (Terverifikasi)</strong>
                </div>
            </td>
            <td style="width: 50%;">
                <div class="total-amount-box">
                    <span class="total-label">Total Pembayaran Lunas</span>
                    <div class="total-value">
                        Rp {{ number_format($payment->event->price ?? 0, 0, ',', '.') }}
                    </div>
                </div>
            </td>
        </tr>
    </table>

    <!-- Tanda Tangan & Cap -->
    <table class="footer-table">
        <tr>
            <td style="width: 55%; vertical-align: bottom;">
                <div class="note-box">
                    <strong>Catatan:</strong>
                    <br>&bull; Kuitansi ini adalah bukti pembayaran yang sah dan diterbitkan secara digital oleh sistem HIMAPRODI TI.
                    <br>&bull; Simpan dokumen kuitansi ini dan bawa pada saat menghadiri kegiatan untuk keperluan registrasi ulang.
                </div>
            </td>
            <td class="signature-box" style="width: 45%;">
                <div style="font-size: 11px; color: #475569;">
                    Denpasar, {{ $payment->verified_at ? $payment->verified_at->translatedFormat('d F Y') : now()->translatedFormat('d F Y') }}
                </div>
                <div style="font-size: 11px; font-weight: 700; color: #0f172a; margin-top: 2px;">
                    Bendahara / Panitia Pelaksana
                </div>

                <div class="signature-line">
                    {{ $payment->verifier->name ?? 'Panitia HIMAPRODI TI' }}
                </div>
                <div class="signature-sub">
                    HIMAPRODI TI ITB STIKOM BALI
                </div>
            </td>
        </tr>
    </table>

</body>
</html>
