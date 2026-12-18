@extends('layouts.admin')

@section('title', 'WhatsApp Logs')

@section('content')
@php
    $hasFilters = request()->filled('phone_number') || request()->filled('status') || request()->filled('direction');
@endphp
<div>
    <div class="page-header">
        <div>
            <h2>WhatsApp Logs</h2>
            <p class="muted">View incoming and outgoing messages between users and the bot</p>
        </div>
        <div class="header-actions">
            <form
                method="POST"
                action="{{ route('whatsapp-logs.clear') }}"
                class="header-actions"
                data-confirm="Delete all logs older than the selected days? This cannot be undone."
                data-confirm-title="Clear Old Logs?"
                data-confirm-text="Yes, clear logs"
                data-confirm-danger="true"
            >
                @csrf
                @method('DELETE')
                <input type="number" name="days" min="1" max="365" value="{{ old('days', 30) }}" style="width: 80px" required>
                <button type="submit" class="btn btn-danger">Clear Old Logs</button>
            </form>
        </div>
    </div>

    <form class="filters filters--three card" method="GET" action="{{ route('whatsapp-logs.index') }}" data-filter-form>
        <div class="clearable-input{{ request('phone_number') ? ' clearable-input--has-value' : '' }}">
            <input
                type="search"
                name="phone_number"
                placeholder="Filter by phone..."
                value="{{ request('phone_number') }}"
            >
            @if (request('phone_number'))
                <a
                    href="{{ route('whatsapp-logs.index', array_filter(['status' => request('status'), 'direction' => request('direction')])) }}"
                    class="clearable-input__clear"
                    aria-label="Clear phone filter"
                    title="Clear phone filter"
                >&times;</a>
            @endif
        </div>
        <select name="direction" onchange="this.form.submit()">
            <option value="">All directions</option>
            <option value="incoming" @selected(request('direction') === 'incoming')>Incoming</option>
            <option value="outgoing" @selected(request('direction') === 'outgoing')>Outgoing</option>
        </select>
        <select name="status" onchange="this.form.submit()">
            <option value="">All statuses</option>
            <option value="sent" @selected(request('status') === 'sent')>Sent</option>
            <option value="failed" @selected(request('status') === 'failed')>Failed</option>
            <option value="processing" @selected(request('status') === 'processing')>Processing</option>
            <option value="received" @selected(request('status') === 'received')>Received</option>
        </select>
        <noscript><button type="submit" class="btn btn-secondary">Filter</button></noscript>
    </form>

    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Direction</th>
                        <th>User Phone</th>
                        <th>Sender</th>
                        <th>Receiver</th>
                        <th>Message</th>
                        <th>Type</th>
                        <th>Campaign</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        @php
                            $messageText = $log->message_body ?: ($log->bot_reply ?: ($log->incoming_message ?: '—'));
                            $sender = $log->direction === 'incoming'
                                ? ($log->sender_phone ?: ($log->phone_number ?: '—'))
                                : ($log->sender_phone ?: '—');
                            $receiver = $log->direction === 'outgoing'
                                ? ($log->receiver_phone ?: ($log->phone_number ?: '—'))
                                : ($log->receiver_phone ?: '—');
                        @endphp
                        <tr>
                            <td>
                                <span class="badge badge-{{ $log->direction === 'incoming' ? 'inactive' : 'active' }}">
                                    {{ $log->direction ?: 'incoming' }}
                                </span>
                            </td>
                            <td>{{ $log->phone_number ?: '—' }}</td>
                            <td>{{ $sender }}</td>
                            <td>{{ $receiver }}</td>
                            <td class="message-cell" title="{{ $messageText }}">
                                <span class="message-cell__text">{{ $messageText }}</span>
                            </td>
                            <td>{{ $log->message_type }}</td>
                            <td>{{ $log->campaign?->name ?: '—' }}</td>
                            <td>
                                @if ($log->user_latitude && $log->user_longitude)
                                    {{ \App\Support\CoordinateFormat::format($log->user_latitude) }}, {{ \App\Support\CoordinateFormat::format($log->user_longitude) }}
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                <span class="badge badge-{{ in_array($log->status, ['sent', 'received'], true) ? 'active' : 'inactive' }}">
                                    {{ $log->status }}
                                </span>
                            </td>
                            <td>{{ \App\Support\DateFormat::dateTime($log->created_at) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="empty">
                                <div class="empty-state">
                                    <div class="empty-state__icon">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                                        </svg>
                                    </div>
                                    <p>{{ $hasFilters ? 'No logs found' : 'No logs yet' }}</p>
                                    <span>
                                        @if ($hasFilters)
                                            No messages match your current filters. Try a different phone number, direction, or status.
                                        @else
                                            Incoming and outgoing WhatsApp messages will appear here once users interact with the bot.
                                        @endif
                                    </span>
                                    @if ($hasFilters)
                                        <a href="{{ route('whatsapp-logs.index') }}" class="btn btn-secondary">Clear filters</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->total() > 0)
            <x-pagination :paginator="$logs" />
        @endif
    </div>
</div>
@endsection
