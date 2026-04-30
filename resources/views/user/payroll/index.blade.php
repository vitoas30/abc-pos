@extends('layouts.user')

@section('content')
@push('styles')
    <style>
        /* Stabilizer untuk mencegah geter/shaking */
        .table-stable {
            table-layout: fixed !important;
            width: 100% !important;
        }
        .table-stable td, .table-stable th {
            white-space: nowrap !important;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        /* Matikan semua animasi yang bisa bikin geter */
        .tab-pane, .table-responsive, .table, tr, td, th {
            transition: none !important;
            animation: none !important;
        }
        /* Mencegah pergeseran saat scrollbar muncul/hilang */
        html {
            overflow-y: scroll;
        }
        /* Memastikan footer tidak tertutup */
        #kt_app_footer {
            position: relative;
            background: #fff !important;
            z-index: 100;
            display: block !important;
            visibility: visible !important;
        }
    </style>
@endpush

    @if (session('success'))
        <div class="alert alert-success d-flex align-items-center p-5 mb-10">
            <i class="ki-duotone ki-shield-tick fs-2hx text-success me-4"><span class="path1"></span><span
                    class="path2"></span></i>
            <div class="d-flex flex-column">
                <h4 class="mb-1 text-success">Success</h4>
                <span>{{ session('success') }}</span>
            </div>
        </div>
    @endif

    <div class="card card-flush pb-10">
        <div class="card-header align-items-center py-5 gap-2 gap-md-5">
            <div class="card-title">
                <form action="{{ route('user.payroll.index') }}" method="GET"
                    class="d-flex align-items-center position-relative my-1">
                    <input type="month" name="month" class="form-control form-control-solid w-250px me-3"
                        value="{{ request('month') ?? $month }}">
                    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                </form>
            </div>
            @if($hasManageAccess)
                <div class="card-toolbar">
                    <form action="{{ route('user.payroll.destroyMonth') }}" method="POST" class="me-2">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="month" value="{{ request('month') ?? $month }}">
                        <button type="button" class="btn btn-danger btn-delete-month">
                            <i class="ki-duotone ki-trash fs-2"></i> Delete Monthly
                        </button>
                    </form>
                    <a href="{{ route('user.payroll.create') }}" class="btn btn-primary">
                        <i class="ki-duotone ki-plus fs-2"></i> Generate Payroll
                    </a>
                </div>
            @endif
        </div>

        @if($hasManageAccess)
            <div class="card-header border-0 pt-0">
                <ul class="nav nav-stretch nav-line-tabs nav-line-tabs-2x border-transparent fs-5 fw-bold">
                    <li class="nav-item">
                        <a class="nav-link text-active-primary ms-0 me-10 py-5 {{ $activeTab === 'my' ? 'active' : '' }}"
                            data-bs-toggle="tab" href="#kt_my_payroll">
                            Slip Gaji Saya
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-active-primary ms-0 me-10 py-5 {{ $activeTab === 'all' ? 'active' : '' }}"
                            data-bs-toggle="tab" href="#kt_all_payroll">
                            Seluruh Karyawan
                        </a>
                    </li>
                </ul>
            </div>
        @endif

        <div class="card-body pt-0">
            <div class="tab-content" id="payrollTabContent" style="min-height: 600px;">
                <!-- My Payroll Tab -->
                <div class="tab-pane {{ $activeTab === 'my' ? 'show active' : '' }}" id="kt_my_payroll" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table align-middle table-row-bordered fs-7 gy-2 table-stable">
                            <thead>
                                <tr class="fw-bold fs-7 text-gray-800 text-uppercase bg-light">
                                    <th class="ps-4 rounded-start" style="width: 250px;">Employee</th>
                                    <th class="text-end" style="width: 120px;">Basic Salary</th>
                                    <th class="text-end" style="width: 120px;">Allowances</th>
                                    <th class="text-end" style="width: 120px;">Overtime</th>
                                    <th class="text-end" style="width: 120px;">Deductions</th>
                                    <th class="text-end" style="width: 120px;">Net Salary</th>
                                    <th class="text-center" style="width: 100px;">Status</th>
                                    <th class="text-end pe-4 rounded-end" style="width: 100px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="fw-semibold text-gray-600">
                                @forelse($myPayrolls as $payroll)
                                    <tr>
                                        <td class="ps-4 py-2">
                                            <div class="d-flex align-items-center">
                                                <div class="symbol symbol-circle symbol-30px overflow-hidden me-2">
                                                    <div class="symbol-label fs-6 bg-light-primary text-primary fw-bold">
                                                        {{ substr($payroll->user->name, 0, 1) }}
                                                    </div>
                                                </div>
                                                <div class="d-flex flex-column">
                                                    <a href="#"
                                                        class="text-gray-800 text-hover-primary fw-bold mb-0 fs-7">{{ $payroll->user->name }}</a>
                                                    <span class="text-muted fs-8">{{ $payroll->user->email }}</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-end py-2">
                                            <span class="text-gray-800 fw-bold fs-7">Rp
                                                {{ number_format($payroll->basic_salary, 0, ',', '.') }}</span>
                                        </td>
                                        <td class="text-end text-success py-2 fs-7">+ Rp
                                            {{ number_format($payroll->total_allowance, 0, ',', '.') }}</td>
                                        <td class="text-end text-success py-2 fs-7">+ Rp
                                            {{ number_format($payroll->total_overtime, 0, ',', '.') }}</td>
                                        <td class="text-end text-danger py-2 fs-7">- Rp
                                            {{ number_format($payroll->total_deduction, 0, ',', '.') }}</td>
                                        <td class="text-end fw-bold text-dark py-2 fs-7">Rp
                                            {{ number_format($payroll->net_salary, 0, ',', '.') }}</td>
                                        <td class="text-center py-2">
                                            @if($payroll->status == 'paid')
                                                <span class="badge badge-light-success fw-bold px-2 py-1 fs-8">Paid</span>
                                            @else
                                                <span class="badge badge-light-warning fw-bold px-2 py-1 fs-8">Draft</span>
                                            @endif
                                        </td>
                                        <td class="text-end pe-4 py-2">
                                            <a href="{{ route('user.payroll.show', $payroll->id) }}"
                                                class="btn btn-sm btn-icon btn-light btn-active-light-primary w-30px h-30px">
                                                <i class="ki-duotone ki-eye fs-5"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted">Belum ada data slip gaji Anda untuk bulan
                                            ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if($hasManageAccess)
                    <!-- All Payroll Tab -->
                    <div class="tab-pane {{ $activeTab === 'all' ? 'show active' : '' }}" id="kt_all_payroll" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table align-middle table-row-bordered fs-7 gy-2 table-stable">
                                <thead>
                                    <tr class="fw-bold fs-7 text-gray-800 text-uppercase bg-light">
                                        <th class="ps-4 rounded-start" style="width: 250px;">Employee</th>
                                        <th class="text-end" style="width: 120px;">Basic Salary</th>
                                        <th class="text-end" style="width: 120px;">Allowances</th>
                                        <th class="text-end" style="width: 120px;">Overtime</th>
                                        <th class="text-end" style="width: 120px;">Deductions</th>
                                        <th class="text-end" style="width: 120px;">Net Salary</th>
                                        <th class="text-center" style="width: 100px;">Status</th>
                                        <th class="text-end pe-4 rounded-end" style="width: 100px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="fw-semibold text-gray-600">
                                    @forelse($allPayrolls as $payroll)
                                        <tr>
                                            <td class="ps-4 py-2">
                                                <div class="d-flex align-items-center">
                                                    <div class="symbol symbol-circle symbol-30px overflow-hidden me-2">
                                                        <div class="symbol-label fs-6 bg-light-primary text-primary fw-bold">
                                                            {{ substr($payroll->user->name, 0, 1) }}
                                                        </div>
                                                    </div>
                                                    <div class="d-flex flex-column">
                                                        <a href="#"
                                                            class="text-gray-800 text-hover-primary fw-bold mb-0 fs-7">{{ $payroll->user->name }}</a>
                                                        <span class="text-muted fs-8">{{ $payroll->user->email }}</span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-end py-2">
                                                <span class="text-gray-800 fw-bold fs-7">Rp
                                                    {{ number_format($payroll->basic_salary, 0, ',', '.') }}</span>
                                            </td>
                                            <td class="text-end text-success py-2 fs-7">+ Rp
                                                {{ number_format($payroll->total_allowance, 0, ',', '.') }}</td>
                                            <td class="text-end text-success py-2 fs-7">+ Rp
                                                {{ number_format($payroll->total_overtime, 0, ',', '.') }}</td>
                                            <td class="text-end text-danger py-2 fs-7">- Rp
                                                {{ number_format($payroll->total_deduction, 0, ',', '.') }}</td>
                                            <td class="text-end fw-bold text-dark py-2 fs-7">Rp
                                                {{ number_format($payroll->net_salary, 0, ',', '.') }}</td>
                                            <td class="text-center py-2">
                                                @if($payroll->status == 'paid')
                                                    <span class="badge badge-light-success fw-bold px-2 py-1 fs-8">Paid</span>
                                                @else
                                                    <span class="badge badge-light-warning fw-bold px-2 py-1 fs-8">Draft</span>
                                                @endif
                                            </td>
                                            <td class="text-end pe-4 py-2">
                                                <a href="#"
                                                    class="btn btn-sm btn-icon btn-light btn-active-light-primary w-30px h-30px"
                                                    data-kt-menu-trigger="click" data-kt-menu-placement="bottom-end">
                                                    <i class="ki-duotone ki-down fs-5"></i>
                                                </a>
                                                <div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-gray-600 menu-state-bg-light-primary fw-semibold fs-7 w-125px py-4"
                                                    data-kt-menu="true">
                                                    <div class="menu-item px-3">
                                                        <a href="{{ route('user.payroll.show', $payroll->id) }}"
                                                            class="menu-link px-3">Detail</a>
                                                    </div>
                                                    <div class="menu-item px-3">
                                                        <form action="{{ route('user.payroll.destroy', $payroll->id) }}"
                                                            method="POST" style="display:inline;">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="button"
                                                                class="menu-link px-3 text-danger border-0 bg-transparent w-100 text-start btn-delete">Delete</button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center text-muted">Data payroll belum tersedia untuk bulan
                                                ini.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-5">
                            {{ $allPayrolls->withQueryString()->links('pagination::bootstrap-5') }}
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function () {

            $(document).on('click', '.btn-delete', function (e) {
                e.preventDefault();
                var form = $(this).closest('form');

                Swal.fire({
                    title: 'Apakah Anda yakin?',
                    text: "Data payroll ini akan dihapus permanen!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Ya, hapus!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });

            $(document).on('click', '.btn-delete-month', function (e) {
                e.preventDefault();
                var form = $(this).closest('form');
                var month = form.find('input[name="month"]').val();

                Swal.fire({
                    title: 'Hapus Payroll Bulan ' + month + '?',
                    text: "Semua data payroll untuk bulan ini akan dihapus permanen!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Ya, hapus semua!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });
    </script>
@endpush