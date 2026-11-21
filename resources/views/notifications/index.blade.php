
@extends('layouts.main')

@section('title', 'Уведомления')

@section('content')
<div class="container">

    <h1 class="text-center mb-4">Уведомления</h1>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @forelse($notifications as $notification)
        <div class="card mb-3 shadow-sm
            {{ $notification->read_at ? 'border-secondary' : 'border-primary' }}">

            <div class="card-body">

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="card-title mb-0">
                        {{ $notification->data['title'] }}
                    </h5>

                    @if($notification->read_at)
                        <span class="badge bg-secondary">Прочитано</span>
                    @else
                        <span class="badge bg-primary">Новое</span>
                    @endif
                </div>

                <p class="card-text">
                    {{ $notification->data['message'] }}
                </p>

                <small class="text-muted d-block mb-3">
                    {{ $notification->created_at->format('d.m.Y H:i') }}
                </small>

                @if(!$notification->read_at)
                    <form action="{{ route('notifications.read', $notification->id) }}"
                          method="POST">
                        @csrf

                        <button type="submit" class="btn btn-outline-primary btn-sm">
                            Отметить прочитанным
                        </button>
                    </form>
                @endif

            </div>
        </div>

    @empty
        <div class="alert alert-info">
            У вас пока нет уведомлений.
        </div>
    @endforelse

    <div class="mt-4">
        {{ $notifications->links() }}
    </div>

</div>
@endsection
