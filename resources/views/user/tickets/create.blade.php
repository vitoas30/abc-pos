@extends('layouts.user')

@section('content')
    <div class="card shadow-sm">
        <div class="card-header border-0 pt-6">
            <div class="card-title">
                <h3 class="fw-bold">Buat Tiket Baru</h3>
            </div>
            <div class="card-toolbar">
                <a href="{{ route('user.tickets.index') }}" class="btn btn-light-primary btn-sm fw-bold">Kembali</a>
            </div>
        </div>
        <div class="card-body">
            <form action="{{ route('user.tickets.store') }}" method="POST" class="form">
                @csrf
                <div class="row mb-6">
                    <div class="col-lg-12 mb-4">
                        <label class="form-label fw-bold fs-6">Proyek Terkait</label>
                        <select name="project_id" class="form-select form-select-solid" data-control="select2"
                            data-placeholder="Pilih Proyek (Opsional)">
                            <option></option>
                            @foreach($projects as $project)
                                <option value="{{ $project->id }}">{{ $project->name }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">Kosongkan jika Anda ingin mengajukan <b>Request Project Baru</b>.</div>
                    </div>
                </div>

                <div class="row mb-6">
                    <div class="col-lg-12">
                        <label class="required form-label fw-bold fs-6">Ditujukan Ke (Leader / PM)</label>
                        <select name="assigned_to" class="form-select form-select-solid" data-control="select2"
                            data-placeholder="Pilih Orang" required>
                            <option></option>
                            @foreach($pms as $pm)
                                <option value="{{ $pm->id }}">{{ $pm->name }} ({{ $pm->position->name ?? 'Staff' }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row mb-6">
                    <div class="col-lg-12 mb-4">
                        <label class="required form-label fw-bold fs-6">Judul / Subjek</label>
                        <input type="text" name="subject" class="form-control form-control-lg form-control-solid"
                            placeholder="Masukan judul permintaan" required />
                    </div>
                </div>

                <div class="row mb-6">
                    <div class="col-lg-6 mb-4">
                        <label class="required form-label fw-bold fs-6">Prioritas</label>
                        <select name="priority" class="form-select form-select-solid" required>
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>
                    <div class="col-lg-6 mb-4">
                        <label class="form-label fw-bold fs-6">Kategori</label>
                        <input type="text" name="category" class="form-control form-control-lg form-control-solid"
                            placeholder="Contoh: Marketing, IT, Ops" />
                    </div>
                </div>

                <div class="row mb-6">
                    <div class="col-lg-12">
                        <label class="required form-label fw-bold fs-6">Deskripsi Permintaan</label>
                        <textarea name="description" class="form-control form-control-lg form-control-solid" rows="5"
                            placeholder="Jelaskan secara detail permintaan Anda..." required></textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end pt-7">
                    <button type="submit" class="btn btn-primary">Kirim Permintaan</button>
                </div>
            </form>
        </div>
    </div>

@endsection