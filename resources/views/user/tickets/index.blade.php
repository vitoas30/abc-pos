@extends('layouts.user')

@section('content')
<div class="card shadow-sm mb-6">
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h3 class="fw-bold">Daftar Tiket</h3>
        </div>
        <div class="card-toolbar">
            <a href="{{ route('user.tickets.create') }}" class="btn btn-primary btn-sm fw-bold">
                <i class="ki-duotone ki-plus fs-2"></i> Buat Permintaan Baru
            </a>
        </div>
    </div>
    <div class="card-body py-4">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="table-responsive">
            <table class="table align-middle table-row-dashed fs-6 gy-5">
                <thead>
                    <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                        <th class="min-w-100px">ID</th>
                        <th class="min-w-150px">Subjek</th>
                        <th class="min-w-100px">Tipe</th>
                        <th class="min-w-100px">Kepada</th>
                        <th class="min-w-100px">Status</th>
                        <th class="min-w-100px">Tanggal</th>
                        <th class="text-end min-w-100px">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-gray-600 fw-semibold">
                    @forelse($myTickets as $ticket)
                        <tr>
                            <td><span class="text-gray-800 fw-bold">{{ $ticket->ticket_id }}</span></td>
                            <td>
                                <a href="{{ route('user.tickets.show', $ticket->id) }}" class="text-gray-800 text-hover-primary fw-bold">{{ $ticket->subject }}</a>
                                <br><small class="text-muted">{{ $ticket->project->name ?? 'General' }}</small>
                            </td>
                            <td>
                                <span class="badge badge-light-info">Ticket</span>
                            </td>
                            <td>{{ $ticket->assignee->name ?? '-' }}</td>
                            <td>
                                @php
                                    $statusColor = match($ticket->status) {
                                        'open' => 'primary',
                                        'in_progress' => 'warning',
                                        'resolved' => 'success',
                                        'closed' => 'secondary',
                                        default => 'dark'
                                    };
                                @endphp
                                <span class="badge badge-{{ $statusColor }}">{{ str_replace('_', ' ', ucfirst($ticket->status)) }}</span>
                            </td>
                            <td>{{ $ticket->created_at->format('d M Y') }}</td>
                            <td class="text-end">
                                <a href="{{ route('user.tickets.show', $ticket->id) }}" class="btn btn-icon btn-bg-light btn-active-color-primary btn-sm me-1">
                                    <i class="ki-duotone ki-eye fs-2"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center">Belum ada pengajuan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $myTickets->links() }}</div>
    </div>
</div>

@if($incomingRequests->count() > 0)
<div class="card shadow-sm border-primary">
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h3 class="fw-bold text-primary">Incoming Requests (Untuk Anda)</h3>
        </div>
    </div>
    <div class="card-body py-4">
        <div class="table-responsive">
            <table class="table align-middle table-row-dashed fs-6 gy-5">
                <thead>
                    <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                        <th class="min-w-100px">ID</th>
                        <th class="min-w-150px">Subjek</th>
                        <th class="min-w-100px">Dari</th>
                        <th class="min-w-100px">Tipe</th>
                        <th class="min-w-100px">Status</th>
                        <th class="text-end min-w-100px">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-gray-600 fw-semibold">
                    @foreach($incomingRequests as $request)
                        <tr>
                            <td><span class="text-gray-800 fw-bold">{{ $request->ticket_id }}</span></td>
                            <td>
                                <a href="{{ route('user.tickets.show', $request->id) }}" class="text-gray-800 text-hover-primary fw-bold">{{ $request->subject }}</a>
                                <br><small class="text-muted">{{ $request->project->name ?? 'General' }}</small>
                            </td>
                            <td>{{ $request->user->name }}</td>
                            <td>
                                <span class="badge badge-light-info">Ticket</span>
                            </td>
                            <td><span class="badge badge-light-primary">{{ ucfirst($request->status) }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('user.tickets.show', $request->id) }}" class="btn btn-light-primary btn-sm">Review</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $incomingRequests->links() }}</div>
    </div>
</div>
@endif
@endsection
