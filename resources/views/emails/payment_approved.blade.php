<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Pembayaran Terverifikasi</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #f8fafc;
            margin: 0;
            padding: 24px;
        }
        .container {
            max-width: 580px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 12px;
            padding: 36px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
        }
        .header {
            text-align: center;
            margin-bottom: 24px;
        }
        .header img {
            max-height: 48px;
        }
        .header h1 {
            color: #0f172a;
            font-size: 22px;
            margin-top: 14px;
            margin-bottom: 4px;
        }
        .badge-verified {
            display: inline-block;
            background-color: #dcfce7;
            color: #15803d;
            border: 1px solid #86efac;
            padding: 6px 16px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 13px;
            margin: 10px 0;
        }
        .content {
            color: #334155;
            font-size: 14px;
            line-height: 1.6;
        }
        .detail-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 16px;
            margin: 20px 0;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            border-bottom: 1px dashed #e2e8f0;
            font-size: 13px;
        }
        .detail-row:last-child {
            border-bottom: none;
        }
        .detail-label {
            color: #64748b;
        }
        .detail-val {
            font-weight: 600;
            color: #0f172a;
            text-align: right;
        }
        .button-group {
            text-align: center;
            margin-top: 24px;
        }
        .btn-primary {
            display: inline-block;
            background-color: #1d4ed8;
            color: #ffffff !important;
            text-decoration: none;
            padding: 12px 28px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
        }
        .footer {
            text-align: center;
            margin-top: 32px;
            font-size: 12px;
            color: #94a3b8;
            border-top: 1px solid #f1f5f9;
            padding-top: 16px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <img src="{{ asset('tabler/static/logo/hima.png') }}" alt="Logo HIMA TI">
            <h1>Pembayaran Berhasil Diverifikasi!</h1>
            <div class="badge-verified">&#10003; LUNAS & TERDAFTAR</div>
        </div>

        <div class="content">
            <p>Halo <strong>{{ $payment->name }}</strong>,</p>
            <p>
                Kabar baik! Bukti pembayaran Anda untuk kegiatan <strong>{{ $payment->event->name }}</strong> telah diverifikasi dan disetujui oleh panitia. Anda telah resmi terdaftar sebagai peserta.
            </p>

            <div class="detail-box">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="padding: 6px 0; color: #64748b; font-size: 13px;">Nomor Kuitansi</td>
                        <td style="padding: 6px 0; font-weight: 700; color: #1d4ed8; font-size: 13px; text-align: right;">{{ $payment->receipt_number }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #64748b; font-size: 13px;">Nomor Registrasi</td>
                        <td style="padding: 6px 0; font-weight: 700; color: #0f172a; font-size: 13px; text-align: right;">{{ $payment->registration_code }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #64748b; font-size: 13px;">Kegiatan</td>
                        <td style="padding: 6px 0; font-weight: 600; color: #0f172a; font-size: 13px; text-align: right;">{{ $payment->event->name }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #64748b; font-size: 13px;">Tanggal Kegiatan</td>
                        <td style="padding: 6px 0; font-weight: 600; color: #0f172a; font-size: 13px; text-align: right;">{{ \Carbon\Carbon::parse($payment->event->date)->translatedFormat('d F Y') }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #64748b; font-size: 13px;">Total Pembayaran</td>
                        <td style="padding: 6px 0; font-weight: 800; color: #15803d; font-size: 14px; text-align: right;">Rp {{ number_format($payment->event->price ?? 0, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </div>

            <p style="font-size: 13px; color: #475569;">
                Kuitansi resmi dalam format PDF telah dilampirkan pada email ini. Anda juga dapat mengunduh kuitansi kapan saja melalui dashboard peserta Anda.
            </p>

            <div class="button-group">
                <a href="{{ route('landing.payments.receipt', $payment->registration_code) }}" class="btn-primary">
                    Unduh Kuitansi PDF
                </a>
            </div>
        </div>

        <div class="footer">
            &copy; {{ date('Y') }} Himpunan Mahasiswa Program Studi Teknologi Informasi<br>
            Fakultas Teknik &bull; Universitas Udayana
        </div>
    </div>
</body>
</html>
