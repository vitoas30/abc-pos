@extends('layouts.admin')

@section('content')
    <div class="d-flex flex-column flex-column-fluid">
        <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
            <div id="kt_app_toolbar_container" class="app-container container-fluid d-flex flex-stack">
                <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                    <h1 class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                        Payroll Management
                    </h1>
                    <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                        <li class="breadcrumb-item text-muted">
                            <a href="{{ route('admin.dashboard') }}" class="text-muted text-hover-primary">Dashboard</a>
                        </li>
                        <li class="breadcrumb-item">
                            <span class="bullet bg-gray-500 w-5px h-2px"></span>
                        </li>
                        <li class="breadcrumb-item text-muted">Payroll</li>
                    </ul>
                </div>
            </div>
        </div>

        <div id="kt_app_content" class="app-content flex-column-fluid">
            <div id="kt_app_content_container" class="app-container container-fluid">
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

                <div class="card card-flush">
                    <div class="card-header align-items-center py-5 gap-2 gap-md-5">
                        <div class="card-title">
                            <form action="{{ route('admin.payroll.index') }}" method="GET"
                                class="d-flex align-items-center position-relative my-1">
                                <input type="month" name="month" class="form-control form-control-solid w-250px me-3"
                                    value="{{ request('month') ?? now()->format('Y-m') }}">
                                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                            </form>
                        </div>
                        <div class="card-toolbar">
                            <form action="{{ route('admin.payroll.destroyMonth') }}" method="POST" class="me-2">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="month" value="{{ request('month') ?? now()->format('Y-m') }}">
                                <button type="button" class="btn btn-danger btn-delete-month">
                                    <i class="ki-duotone ki-trash fs-2"></i> Delete Monthly
                                </button>
                            </form>
                            <a href="{{ route('admin.payroll.create') }}" class="btn btn-primary">
                                <i class="ki-duotone ki-plus fs-2"></i> Generate Payroll
                            </a>
                        </div>
                    </div>
                    <div class="card-body pt-0">
                        <div class="table-responsive">
                            <table class="table align-middle table-row-bordered fs-7 gy-2" id="kt_ecommerce_products_table">
                                <thead>
                                    <tr class="fw-bold fs-7 text-gray-800 text-uppercase bg-light">
                                        <th class="min-w-200px ps-4 rounded-start">Employee</th>
                                        <th class="min-w-100px text-end">Basic Salary</th>
                                        <th class="min-w-100px text-end">Allowances</th>
                                        <th class="min-w-100px text-end">Overtime</th>
                                        <th class="min-w-100px text-end">Deductions</th>
                                        <th class="min-w-100px text-end">Net Salary</th>
                                        <th class="min-w-100px text-center">Status</th>
                                        <th class="text-end min-w-70px pe-4">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="fw-semibold text-gray-600">
                                    @forelse($payrolls as $payroll)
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
                                            <td class="text-end text-success py-2 fs-7">
                                                + Rp {{ number_format($payroll->total_allowance, 0, ',', '.') }}
                                            </td>
                                            <td class="text-end text-success py-2 fs-7">
                                                + Rp {{ number_format($payroll->total_overtime, 0, ',', '.') }}
                                            </td>
                                            <td class="text-end text-danger py-2 fs-7">
                                                - Rp {{ number_format($payroll->total_deduction, 0, ',', '.') }}
                                            </td>
                                            <td class="text-end fw-bold text-dark py-2 fs-7">
                                                Rp {{ number_format($payroll->net_salary, 0, ',', '.') }}
                                            </td>
                                            <td class="text-center py-2" data-order="{{ $payroll->status }}">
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
                                                        <a href="{{ route('admin.payroll.show', $payroll->id) }}"
                                                            class="menu-link px-3">Detail</a>
                                                    </div>
                                                    <div class="menu-item px-3">
                                                        <form action="{{ route('admin.payroll.destroy', $payroll->id) }}"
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
                                            <td colspan="8" class="text-center text-muted">No payroll data found for this month.
                                                Click "Generate Payroll" to create.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-5">
                            {{ $payrolls->withQueryString()->links('pagination::bootstrap-5') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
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
    </script>
@endpush