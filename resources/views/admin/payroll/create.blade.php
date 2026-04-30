@extends('layouts.admin')

@section('content')
    <div class="d-flex flex-column flex-column-fluid">
        <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
            <div id="kt_app_toolbar_container" class="app-container container-fluid d-flex flex-stack">
                <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                    <h1 class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                        Generate Payroll
                    </h1>
                    <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                        <li class="breadcrumb-item text-muted">
                            <a href="{{ route('admin.payroll.index') }}" class="text-muted text-hover-primary">Payroll</a>
                        </li>
                        <li class="breadcrumb-item">
                            <span class="bullet bg-gray-500 w-5px h-2px"></span>
                        </li>
                        <li class="breadcrumb-item text-muted">Generate</li>
                    </ul>
                </div>
            </div>
        </div>

        <div id="kt_app_content" class="app-content flex-column-fluid">
            <div id="kt_app_content_container" class="app-container container-fluid">

                @if(session('error'))
                    <div class="alert alert-danger d-flex align-items-center p-5 mb-10">
                        <i class="ki-duotone ki-shield-cross fs-2hx text-danger me-4"><span class="path1"></span><span
                                class="path2"></span></i>
                        <div class="d-flex flex-column">
                            <h4 class="mb-1 text-danger">Error</h4>
                            <span>{{ session('error') }}</span>
                        </div>
                    </div>
                @endif

                <div class="card card-flush">
                    <div class="card-header pt-7">
                        <div class="card-title">
                            <h2>Select Payroll Period</h2>
                        </div>
                    </div>
                    <div class="card-body pt-5">
                        <form action="{{ route('admin.payroll.store') }}" method="POST">
                            @csrf

                            <div class="mb-10 fv-row">
                                <label class="required form-label">Month (Payroll Period)</label>
                                <input type="month" name="month" class="form-control form-control-solid mb-2"
                                    placeholder="Select month" value="{{ now()->format('Y-m') }}" required />
                                <div class="text-muted fs-7">Select the month for which the payroll is generated.</div>
                            </div>

                            <div class="row mb-10">
                                <div class="col-md-6 fv-row">
                                    <label class="required form-label">Attendance Start Date</label>
                                    <input type="date" name="period_start" class="form-control form-control-solid mb-2"
                                        value="{{ now()->startOfMonth()->format('Y-m-d') }}" required />
                                    <div class="text-muted fs-7">Start date for calculating attendance and overtime.</div>
                                </div>
                                <div class="col-md-6 fv-row">
                                    <label class="required form-label">Attendance End Date</label>
                                    <input type="date" name="period_end" class="form-control form-control-solid mb-2"
                                        value="{{ now()->endOfMonth()->format('Y-m-d') }}" required />
                                    <div class="text-muted fs-7">End date for calculating attendance and overtime.</div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end">
                                <a href="{{ route('admin.payroll.index') }}" class="btn btn-light me-3">Cancel</a>
                                <button type="submit" class="btn btn-primary">
                                    <span class="indicator-label">Generate Payroll</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @push('scripts')
        <script>
            $(document).ready(function () {
                $('input[name="month"]').on('change', function () {
                    var month = $(this).val(); // YYYY-MM
                    if (month) {
                        var year = month.split('-')[0];
                        var m = month.split('-')[1];

                        var firstDay = new Date(year, m - 1, 1);
                        var lastDay = new Date(year, m, 0);

                        // Format to YYYY-MM-DD
                        var formatDate = function (date) {
                            var d = new Date(date),
                                month = '' + (d.getMonth() + 1),
                                day = '' + d.getDate(),
                                year = d.getFullYear();

                            if (month.length < 2) month = '0' + month;
                            if (day.length < 2) day = '0' + day;

                            return [year, month, day].join('-');
                        };

                        $('input[name="period_start"]').val(formatDate(firstDay));
                        $('input[name="period_end"]').val(formatDate(lastDay));
                    }
                });
            });
        </script>
    @endpush
@endsection