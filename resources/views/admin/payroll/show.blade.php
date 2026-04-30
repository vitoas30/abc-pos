@extends('layouts.admin')

@section('content')
    <div class="d-flex flex-column flex-column-fluid">
        <!-- Toolbar -->
        <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
            <div id="kt_app_toolbar_container"
                class="app-container container-fluid d-flex flex-stack justify-content-between">
                <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                    <h1 class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                        Slip Gaji Karyawan
                    </h1>
                </div>
                <div>
                    <a href="{{ route('admin.payroll.index') }}" class="btn btn-sm btn-light fw-bold me-2">Kembali</a>
                    <form action="{{ route('admin.payroll.sendEmail', $payroll->id) }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-success fw-bold me-2">
                            <i class="ki-duotone ki-send fs-2"></i> Send to Email
                        </button>
                    </form>
                    <button onclick="window.print()" class="btn btn-sm btn-primary fw-bold">
                        <i class="ki-duotone ki-printer fs-2"></i> Cetak PDF
                    </button>
                </div>
            </div>
        </div>

        <!-- Content -->
        <div id="kt_app_content" class="app-content flex-column-fluid">
            <div id="kt_app_content_container" class="app-container container-fluid">

                <div class="card shadow-sm border-0">
                    <div class="card-body p-lg-15">

                        <!-- Header Perusahaan -->
                        <div
                            class="d-flex flex-wrap justify-content-between align-items-center mb-10 pb-5 border-bottom border-gray-300">
                            <div>
                                <h2 class="fw-bolder text-gray-900 fs-1 mb-1">PT Dataquest Leverage Indonesia</h2>
                                <div class="text-gray-500 fw-semibold fs-6">Jl. Example Street No. 123, Bandung</div>
                            </div>
                            <div class="text-end mt-4 mt-sm-0">
                                <h2 class="text-gray-900 fs-1 fw-bolder mb-0">PAYSLIP</h2>
                                <div class="fw-bold fs-6 text-gray-600">Periode:
                                    {{ \Carbon\Carbon::parse($payroll->period_start)->translatedFormat('F Y') }}</div>
                            </div>
                        </div>

                        <!-- Info Karyawan -->
                        <div class="row mb-12 g-5">
                            <div class="col-sm-6">
                                <div class="fv-row mb-3">
                                    <label class="fs-6 fw-bold text-gray-500 mb-1">Nama Karyawan:</label>
                                    <div class="fs-4 fw-bolder text-gray-900">{{ $payroll->user->name }}</div>
                                </div>
                                <div class="fv-row">
                                    <label class="fs-6 fw-bold text-gray-500 mb-1">Jabatan:</label>
                                    <div class="fs-5 fw-bold text-gray-800">{{ $payroll->user->position->name ?? 'Staff' }}</div>
                                </div>
                            </div>
                            <div class="col-sm-6 text-sm-end">
                                <div class="fv-row mb-3">
                                    <label class="fs-6 fw-bold text-gray-500 mb-1">ID Karyawan:</label>
                                    <div class="fs-5 fw-bold text-gray-800">
                                        #{{ str_pad($payroll->user->id, 5, '0', STR_PAD_LEFT) }}</div>
                                </div>
                                <div class="fv-row">
                                    <label class="fs-6 fw-bold text-gray-500 mb-1">Tanggal Cetak:</label>
                                    <div class="fs-5 fw-bold text-gray-800">
                                        {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</div>
                                </div>
                            </div>
                        </div>

                        <!-- Rincian Gaji (2 Kolom) -->
                        <div class="row gx-10 mb-5">
                            <!-- Kolom Kiri: PENDAPATAN -->
                            <div class="col-md-6 mb-10 mb-md-0">
                                <div class="d-flex align-items-center bg-light-success rounded p-3 mb-5">
                                    <span class="svg-icon svg-icon-1 svg-icon-success me-3">
                                        <i class="ki-duotone ki-plus-square fs-1"><span class="path1"></span><span
                                                class="path2"></span><span class="path3"></span></i>
                                    </span>
                                    <div class="flex-grow-1">
                                        <span class="fw-bold fs-4 text-gray-800 d-block">PENDAPATAN</span>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-borderless align-middle fw-semibold gy-3">
                                        <!-- Gaji Pokok -->
                                        <tr>
                                            <td class="text-gray-600 ps-0">Gaji Pokok</td>
                                            <td class="text-end text-gray-900 fw-bold pe-0">Rp
                                                {{ number_format($payroll->basic_salary, 0, ',', '.') }}</td>
                                        </tr>
                                        <!-- List Allowances -->
                                        @foreach($payroll->details->where('type', 'allowance') as $detail)
                                            <tr>
                                                <td class="text-gray-600 ps-0">{{ $detail->name }}</td>
                                                <td class="text-end text-gray-900 pe-0">Rp
                                                    {{ number_format($detail->amount, 0, ',', '.') }}</td>
                                            </tr>
                                        @endforeach
                                        <!-- Lembur -->
                                        <tr>
                                            <td class="text-gray-600 ps-0">Lembur</td>
                                            <td class="text-end text-gray-900 pe-0">
                                                @if($payroll->total_overtime > 0)
                                                    Rp {{ number_format($payroll->total_overtime, 0, ',', '.') }}
                                                @else
                                                    -
                                                @endif
                                            </td>
                                        </tr>
                                        <!-- Separator line -->
                                        <tr>
                                            <td colspan="2" class="border-bottom border-gray-300 py-3"></td>
                                        </tr>
                                        <!-- Total Earnings -->
                                        <tr>
                                            <td class="fs-5 fw-bold text-gray-800 ps-0 pt-4">Total Pendapatan</td>
                                            <td class="fs-5 fw-bolder text-success text-end pe-0 pt-4">Rp
                                                {{ number_format($payroll->gross_salary, 0, ',', '.') }}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>

                            <!-- Kolom Kanan: POTONGAN -->
                            <div class="col-md-6">
                                <div class="d-flex align-items-center bg-light-danger rounded p-3 mb-5">
                                    <span class="svg-icon svg-icon-1 svg-icon-danger me-3">
                                        <i class="ki-duotone ki-minus-square fs-1"><span class="path1"></span><span
                                                class="path2"></span></i>
                                    </span>
                                    <div class="flex-grow-1">
                                        <span class="fw-bold fs-4 text-gray-800 d-block">POTONGAN</span>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-borderless align-middle fw-semibold gy-3">
                                        <!-- List Deductions -->
                                        @forelse($payroll->details->where('type', 'deduction') as $detail)
                                            <tr>
                                                <td class="text-gray-600 ps-0">{{ $detail->name }}</td>
                                                <td class="text-end text-danger fw-bold pe-0">Rp
                                                    {{ number_format($detail->amount, 0, ',', '.') }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="2" class="text-muted fst-italic ps-0">Tidak ada potongan</td>
                                            </tr>
                                        @endforelse

                                        <!-- Separator line -->
                                        <tr>
                                            <td colspan="2" class="border-bottom border-gray-300 py-3"></td>
                                        </tr>
                                        <!-- Total Deductions -->
                                        <tr>
                                            <td class="fs-5 fw-bold text-gray-800 ps-0 pt-4">Total Potongan</td>
                                            <td class="fs-5 fw-bolder text-danger text-end pe-0 pt-4">Rp
                                                {{ number_format($payroll->total_deduction, 0, ',', '.') }}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- NET SALARY / TAKE HOME PAY -->
                        <div
                            class="d-flex align-items-center justify-content-between bg-light-primary rounded p-5 mb-15 border border-primary border-dashed">
                            <div class="text-gray-900 fw-bolder fs-2 text-uppercase">Gaji Bersih (Take Home Pay)</div>
                            <div class="text-primary fw-bolder fs-1">Rp
                                {{ number_format($payroll->net_salary, 0, ',', '.') }}</div>
                        </div>

                        <!-- Footer & Signature -->
                        <div class="row">
                            <div class="col-sm-7">
                                <div class="fw-bold fs-6 mb-2">Catatan:</div>
                                <div class="text-gray-600 fs-7">
                                    Pembayaran gaji dilakukan melalui transfer bank. Dokumen ini sah dan diterbitkan
                                    otomatis oleh sistem HRIS.
                                    <br>Harap simpan bukti ini untuk keperluan administrasi pribadi.
                                </div>
                            </div>
                            <div class="col-sm-5 text-center mt-10 mt-sm-0">
                                <div class="mb-15 fs-6 fw-bold text-gray-800">Bandung,
                                    {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</div>
                                <div class="fs-5 fw-bolder text-gray-900 text-uppercase text-decoration-underline">Finance
                                    Department</div>
                                <div class="text-muted fs-7 mt-1">PT Dataquest Leverage Indonesia</div>
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </div>

    <style>
        @media print {

            #kt_app_toolbar,
            #kt_app_sidebar,
            #kt_app_header,
            .btn-light,
            .btn-primary {
                display: none !important;
            }

            .app-content {
                margin: 0 !important;
                padding: 0 !important;
            }

            .card {
                border: none !important;
                box-shadow: none !important;
                margin: 0 !important;
            }

            .bg-light-success,
            .bg-light-danger,
            .bg-light-primary {
                -webkit-print-color-adjust: exact;
                background-color: #f5f8fa !important;
            }

            body {
                background-color: #fff !important;
            }
        }
    </style>
@endsection