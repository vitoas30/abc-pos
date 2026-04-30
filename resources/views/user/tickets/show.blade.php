@extends('layouts.user')

@section('content')
    <div class="card shadow-sm mb-6">
        <div class="card-header border-0 pt-6">
            <div class="card-title">
                <h3 class="fw-bold">
                    <span class="text-info">Ticket:</span>
                    {{ $ticket->ticket_id }}
                </h3>
            </div>
            <div class="card-toolbar">
                <a href="{{ route('user.tickets.index') }}" class="btn btn-light-primary btn-sm fw-bold me-2">Kembali</a>

                @if($ticket->assigned_to == auth()->id() && $ticket->type == 'task_request' && $ticket->status == 'open')
                    <form action="{{ route('user.tickets.approve-task', $ticket->id) }}" method="POST" class="d-inline"
                        onsubmit="return confirm('Setujui permintaan ini dan buatkan task baru?')">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm fw-bold">Approve & Create Task</button>
                    </form>
                @endif
            </div>
        </div>
        <div class="card-body">
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <div class="row mb-7">
                <label class="col-lg-4 fw-semibold text-muted">Subjek / Judul</label>
                <div class="col-lg-8"><span class="fw-bold fs-6 text-gray-800">{{ $ticket->subject }}</span></div>
            </div>

            <div class="row mb-7">
                <label class="col-lg-4 fw-semibold text-muted">Dari</label>
                <div class="col-lg-8"><span class="fw-bold fs-6 text-gray-800">{{ $ticket->user->name }}</span></div>
            </div>

            <div class="row mb-7">
                <label class="col-lg-4 fw-semibold text-muted">Ditujukan Ke</label>
                <div class="col-lg-8"><span class="fw-bold fs-6 text-gray-800">{{ $ticket->assignee->name ?? '-' }}</span>
                </div>
            </div>

            <div class="row mb-7">
                <label class="col-lg-4 fw-semibold text-muted">Proyek</label>
                <div class="col-lg-8"><span
                        class="fw-bold fs-6 text-gray-800">{{ $ticket->project->name ?? 'General / Non-Project' }}</span>
                </div>
            </div>

            <div class="row mb-7">
                <label class="col-lg-4 fw-semibold text-muted">Prioritas / Status</label>
                <div class="col-lg-8">
                    @php $prioColor = match ($ticket->priority) { 'high' => 'danger', 'medium' => 'warning', 'low' => 'success', default => 'primary'}; @endphp
                    <span class="badge badge-light-{{ $prioColor }} me-2 text-uppercase">{{ $ticket->priority }}</span>

                    @php $statusColor = match ($ticket->status) { 'open' => 'primary', 'resolved' => 'success', default => 'secondary'}; @endphp
                    <span class="badge badge-{{ $statusColor }}">{{ ucfirst($ticket->status) }}</span>
                </div>
            </div>

            @if($ticket->response_task_id)
                <div class="row mb-7">
                    <label class="col-lg-4 fw-semibold text-muted text-success">Task Dibuat</label>
                    <div class="col-lg-8">
                        <a href="{{ route('user.tasks.index', $ticket->project_id) }}"
                            class="btn btn-sm btn-light-success fw-bold">
                            Lihat Task di Proyek
                        </a>
                    </div>
                </div>
            @endif

            <div class="separator separator-dashed my-6"></div>

            <div class="row">
                <label class="col-lg-12 fw-semibold text-muted mb-2 text-uppercase">Deskripsi / Detail Permintaan</label>
                <div class="col-lg-12 bg-light p-5 rounded">
                    <div class="fs-6 text-gray-800" style="white-space: pre-wrap;">{{ $ticket->description }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection