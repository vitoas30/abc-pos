<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Slip Gaji</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
            margin: 0;
            padding: 20px;
        }

        .container {
            max-width: 700px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header h1 {
            margin: 0;
            font-size: 28px;
        }

        .header p {
            margin: 5px 0 0 0;
            opacity: 0.9;
        }

        .content {
            padding: 30px;
        }

        .info-section {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .info-label {
            color: #666;
            font-weight: 500;
        }

        .info-value {
            color: #333;
            font-weight: 600;
        }

        .section-title {
            font-size: 18px;
            font-weight: 700;
            color: #333;
            margin-bottom: 15px;
            padding: 10px;
            border-radius: 5px;
        }

        .earnings-title {
            background-color: #d4edda;
            color: #155724;
        }

        .deductions-title {
            background-color: #f8d7da;
            color: #721c24;
        }

        .item-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 10px;
            margin-bottom: 5px;
            background-color: #f9f9f9;
            border-radius: 4px;
        }

        .item-name {
            color: #555;
        }

        .item-amount {
            font-weight: 600;
            color: #333;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            padding: 15px;
            margin-top: 10px;
            background-color: #f0f0f0;
            border-radius: 5px;
            font-weight: 700;
        }

        .net-salary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            margin: 20px 0;
            border-radius: 8px;
            text-align: center;
        }

        .net-salary .label {
            font-size: 16px;
            opacity: 0.9;
            margin-bottom: 5px;
        }

        .net-salary .amount {
            font-size: 32px;
            font-weight: 700;
        }

        .footer {
            background-color: #f8f9fa;
            padding: 20px;
            text-align: center;
            color: #666;
            font-size: 14px;
        }

        .footer p {
            margin: 5px 0;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>SLIP GAJI</h1>
            <p>Periode: {{ \Carbon\Carbon::parse($payroll->period_start)->translatedFormat('F Y') }}</p>
        </div>

        <div class="content">
            <!-- Employee Info -->
            <div class="info-section">
                <div class="info-row">
                    <span class="info-label">Nama Karyawan:</span>
                    <span class="info-value">{{ $payroll->user->name }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Jabatan:</span>
                    <span class="info-value">{{ $payroll->user->position->name ?? 'Staff' }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">ID Karyawan:</span>
                    <span class="info-value">#{{ str_pad($payroll->user->id, 5, '0', STR_PAD_LEFT) }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Tanggal Cetak:</span>
                    <span class="info-value">{{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</span>
                </div>
            </div>

            <!-- Earnings -->
            <div class="section-title earnings-title">💰 PENDAPATAN</div>
            <div class="item-row">
                <span class="item-name">Gaji Pokok</span>
                <span class="item-amount">Rp {{ number_format($payroll->basic_salary, 0, ',', '.') }}</span>
            </div>
            @foreach($payroll->details->where('type', 'allowance') as $detail)
                <div class="item-row">
                    <span class="item-name">{{ $detail->name }}</span>
                    <span class="item-amount">Rp {{ number_format($detail->amount, 0, ',', '.') }}</span>
                </div>
            @endforeach
            <div class="item-row">
                <span class="item-name">Lembur</span>
                <span class="item-amount">
                    @if($payroll->total_overtime > 0)
                        Rp {{ number_format($payroll->total_overtime, 0, ',', '.') }}
                    @else
                        -
                    @endif
                </span>
            </div>
            <div class="total-row">
                <span>Total Pendapatan</span>
                <span style="color: #28a745;">Rp {{ number_format($payroll->gross_salary, 0, ',', '.') }}</span>
            </div>

            <!-- Deductions -->
            <div class="section-title deductions-title" style="margin-top: 30px;">📉 POTONGAN</div>
            @forelse($payroll->details->where('type', 'deduction') as $detail)
                <div class="item-row">
                    <span class="item-name">{{ $detail->name }}</span>
                    <span class="item-amount" style="color: #dc3545;">Rp
                        {{ number_format($detail->amount, 0, ',', '.') }}</span>
                </div>
            @empty
                <div class="item-row">
                    <span class="item-name" style="font-style: italic; color: #999;">Tidak ada potongan</span>
                    <span class="item-amount">-</span>
                </div>
            @endforelse
            <div class="total-row">
                <span>Total Potongan</span>
                <span style="color: #dc3545;">Rp {{ number_format($payroll->total_deduction, 0, ',', '.') }}</span>
            </div>

            <!-- Net Salary -->
            <div class="net-salary">
                <div class="label">GAJI BERSIH (TAKE HOME PAY)</div>
                <div class="amount">Rp {{ number_format($payroll->net_salary, 0, ',', '.') }}</div>
            </div>

            <p style="color: #666; font-size: 14px; text-align: center; margin-top: 20px;">
                Pembayaran gaji dilakukan melalui transfer bank.<br>
                Dokumen ini sah dan diterbitkan otomatis oleh sistem HRIS.
            </p>
        </div>

        <div class="footer">
            <p><strong>PT Dataquest Leverage Indonesia</strong></p>
            <p>Jl. Example Street No. 123, Bandung</p>
            <p style="margin-top: 15px; font-size: 12px; color: #999;">
                Email ini dikirim secara otomatis, mohon tidak membalas email ini.
            </p>
        </div>
    </div>
</body>

</html>