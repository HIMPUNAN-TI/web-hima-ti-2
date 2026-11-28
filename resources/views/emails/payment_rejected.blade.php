<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Status Pembayaran Ditolak</title>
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
        .badge-rejected {
            display: inline-block;
            background-color: #ffe4e6;
            color: #be123c;
            border: 1px solid #fecdd3;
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
        .reason-box {
            background-color: #fff1f2;
            border-left: 4px solid #e11d48;
            padding: 14px 18px;
            margin: 20px 0;
            border-radius: 0 8px 8px 0;
        }
        .reason-title {
            font-weight: 700;
            color: #9f1239;
            font-size: 13px;
            margin-bottom: 4px;
        }
        .reason-text {
            color: #881337;
            font-size: 14px;
        }
        .button-group {
            text-align: center;
            margin-top: 24px;
        }
        .btn-primary {
            display: inline-block;
            background-color: #e11d48;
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
            <h1>Pemberitahuan Status Pembayaran</h1>
            <div class="badge-rejected">&#10007; BUKTI PEMBAYARAN DITOLAK</div>
        </div>

        <div class="content">
            <p>Halo <strong>{{ $payment->name }}</strong>,</p>
            <p>
                Mohon maaf, bukti pembayaran yang Anda kirimkan untuk kegiatan <strong>{{ $payment->event->name }}</strong> (Nomor Registrasi: <strong>{{ $payment->registration_code }}</strong>) belum dapat kami setujui.
            </p>

            <div class="reason-box">
                <div class="reason-title">Alasan Penolakan:</div>
                <div class="reason-text">{{ $payment->decline_reason ?? 'Bukti transfer tidak valid atau dana belum diterima.' }}</div>
            </div>

            <p style="font-size: 13px; color: #475569;">
                Jangan khawatir! Anda masih dapat mengunggah ulang bukti pembayaran yang benar selama batas waktu pembayaran belum berakhir.
            </p>

            <div class="button-group">
                <a href="{{ route('landing.payments.pay', $payment->registration_code) }}" class="btn-primary">
                    Unggah Ulang Bukti Pembayaran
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
