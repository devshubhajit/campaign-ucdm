@extends('layouts.admin')

@section('title', 'WhatsApp Broadcast')

@section('content')
@php
    $oldContacts = collect(old('contacts', []))->map(fn ($phone) => (string) $phone)->all();
    $firstSection = array_key_first($contactSections);
@endphp
<div>
    <div class="page-header">
        <div>
            <h2>Broadcast</h2>
            <p class="muted">Send a WhatsApp text message to multiple numbers</p>
        </div>
    </div>

    @unless ($whatsappReady)
        <div class="alert alert-meta" style="margin-bottom:1rem">
            <strong>WhatsApp is not active.</strong> Configure credentials in
            <a href="{{ route('whatsapp-settings.show') }}">WhatsApp Settings</a> before sending a broadcast.
        </div>
    @endunless

    <form class="card form-grid whatsapp-broadcast-form" method="POST" action="{{ route('whatsapp-broadcast.store') }}" data-broadcast-form>
        @csrf

        <div class="full-width whatsapp-broadcast-picker is-expanded" data-broadcast-picker>
            <div class="whatsapp-broadcast-picker__head" data-broadcast-picker-head>
                <div>
                    <strong>Select contacts</strong>
                    <p class="muted small">Choose multiple contacts from different sections. Selected numbers are combined for one broadcast. Maximum 200 recipients.</p>
                </div>
                <div class="whatsapp-broadcast-picker__head-actions">
                    <div class="whatsapp-broadcast-picker__count">
                        <span data-broadcast-selected-count>0</span> selected
                    </div>
                    <button
                        type="button"
                        class="whatsapp-broadcast-picker__toggle"
                        data-broadcast-picker-toggle
                        aria-expanded="true"
                        aria-controls="broadcast-picker-body"
                        aria-label="Collapse select contacts"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="6 9 12 15 18 9"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="whatsapp-broadcast-picker__body" id="broadcast-picker-body" data-broadcast-picker-body>
            <div class="whatsapp-broadcast-picker__tabs" role="tablist">
                @foreach ($contactSections as $sectionKey => $section)
                    <button
                        type="button"
                        class="whatsapp-broadcast-picker__tab{{ $loop->first ? ' is-active' : '' }}"
                        data-broadcast-section-tab="{{ $sectionKey }}"
                        role="tab"
                        aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                    >
                        {{ $section['label'] }}
                        <span>{{ count($section['items']) }}</span>
                    </button>
                @endforeach
            </div>

            @foreach ($contactSections as $sectionKey => $section)
                <div
                    class="whatsapp-broadcast-picker__panel{{ $sectionKey === $firstSection ? ' is-active' : '' }}"
                    data-broadcast-section-panel="{{ $sectionKey }}"
                    @if ($sectionKey !== $firstSection) hidden @endif
                >
                    <div class="whatsapp-broadcast-picker__toolbar">
                        <input
                            type="search"
                            placeholder="Search {{ strtolower($section['label']) }}..."
                            data-broadcast-section-search="{{ $sectionKey }}"
                            autocomplete="off"
                        >
                        @if ($sectionKey !== 'caa')
                            <label class="whatsapp-broadcast-form__check">
                                <input type="checkbox" data-broadcast-select-section="{{ $sectionKey }}">
                                <span>Select all in this section</span>
                            </label>
                        @endif
                    </div>
                    @if ($sectionKey === 'caa')
                        <div class="whatsapp-broadcast-picker__filters">
                            <label>
                                Status
                                <select data-broadcast-caa-status>
                                    <option value="">All statuses</option>
                                    <optgroup label="Under Process">
                                        @foreach ($underProcessStatuses as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                        <option value="not_set">Under Process (Not set)</option>
                                    </optgroup>
                                    <optgroup label="Fresh Application">
                                        @foreach ($freshApplicationStatuses as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </optgroup>
                                </select>
                            </label>
                            <label>
                                Allotted Officer
                                <select data-broadcast-caa-officer>
                                    <option value="">All officers</option>
                                    <option value="__unallocated__">Unallocated</option>
                                    @foreach ($caaOfficerOptions as $officerOption)
                                        <option value="{{ $officerOption->allotted_userid }}">
                                            {{ $officerOption->allotted_username ?: $officerOption->allotted_userid }}
                                            @if ($officerOption->allotted_username && $officerOption->allotted_userid)
                                                ({{ $officerOption->allotted_userid }})
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="whatsapp-broadcast-form__check whatsapp-broadcast-picker__select-all">
                                <input type="checkbox" data-broadcast-select-section="caa">
                                <span>Select all in this section</span>
                            </label>
                        </div>
                        <p class="muted small" data-broadcast-caa-visible-count>Showing {{ count($section['items']) }} of {{ count($section['items']) }} applications</p>
                    @endif
                    <p class="muted small">{{ $section['hint'] }}</p>
                    <div class="whatsapp-broadcast-picker__list" data-broadcast-section-list="{{ $sectionKey }}">
                        @forelse ($section['items'] as $item)
                            <label
                                class="whatsapp-broadcast-picker__item"
                                data-broadcast-contact-item
                                data-search="{{ strtolower($item['name'].' '.$item['phone'].' '.$item['meta'].' '.($item['status_label'] ?? '').' '.($item['officer_label'] ?? '').' '.($item['officer'] ?? '')) }}"
                                data-status="{{ $item['status'] ?? '' }}"
                                data-officer="{{ $item['officer'] ?? '' }}"
                            >
                                <input
                                    type="checkbox"
                                    name="contacts[]"
                                    value="{{ $item['phone'] }}"
                                    data-broadcast-contact
                                    data-section="{{ $sectionKey }}"
                                    data-name="{{ $item['name'] }}"
                                    data-phone="{{ $item['phone'] }}"
                                    data-key="{{ $item['key'] }}"
                                    data-meta="{{ $item['meta'] }}"
                                    @checked(in_array($item['phone'], $oldContacts, true))
                                >
                                <span class="whatsapp-broadcast-picker__item-body">
                                    <strong>{{ $item['name'] }}</strong>
                                    @if ($sectionKey === 'caa')
                                        <span>{{ $item['phone'] }}</span>
                                        <span class="caa-pill {{ $item['status_class'] }}">
                                            {!! $item['status_icon'] !!}
                                            {{ $item['status_label'] }}
                                        </span>
                                    @else
                                        <span>{{ $item['phone'] }} · {{ $item['meta'] }}</span>
                                    @endif
                                </span>
                            </label>
                        @empty
                            <div class="whatsapp-broadcast-picker__empty">
                                <div class="empty-state">
                                    <div class="empty-state__icon">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <circle cx="11" cy="11" r="8"/>
                                            <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                                        </svg>
                                    </div>
                                    <p>No data found</p>
                                    <span>No contacts with phone numbers in this section.</span>
                                </div>
                            </div>
                        @endforelse
                        <div class="whatsapp-broadcast-picker__empty" data-broadcast-filter-empty hidden>
                            <div class="empty-state">
                                <div class="empty-state__icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="11" cy="11" r="8"/>
                                        <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                                    </svg>
                                </div>
                                <p>No data found</p>
                                <span>No contacts match these filters.</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
            </div>
        </div>

        <label class="full-width">
            Message<span class="required-mark" aria-hidden="true">*</span>
            <textarea
                name="message"
                rows="5"
                maxlength="4096"
                required
                placeholder="Type the broadcast message"
            >{{ old('message') }}</textarea>
            <span class="field-error{{ $errors->has('message') ? ' field-error--active' : '' }}">@error('message'){{ $message }}@enderror</span>
        </label>

        <div class="form-actions full-width">
            <button type="submit" class="btn btn-primary btn-with-icon" @disabled(! $whatsappReady)>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="22" y1="2" x2="11" y2="13"/>
                    <polygon points="22 2 15 22 11 13 2 9 22 2"/>
                </svg>
                Send Broadcast
            </button>
        </div>
    </form>

    <div class="card card--table" style="margin-top:1rem">
        <div class="dashboard-section-header" style="padding:1rem 1.15rem 0">
            <div>
                <h3>Broadcast history</h3>
                <p class="muted">Recent sends and delivery counts</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table table--stack">
                <thead>
                    <tr>
                        <th>Message</th>
                        <th>Recipients</th>
                        <th>Sent</th>
                        <th>Failed</th>
                        <th>Sent by</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($broadcasts as $broadcast)
                        <tr>
                            <td data-label="Message" class="message-cell" title="{{ $broadcast->message }}">
                                <span class="message-cell__text">{{ \Illuminate\Support\Str::limit($broadcast->message, 80) }}</span>
                            </td>
                            <td data-label="Recipients">{{ number_format($broadcast->total_count) }}</td>
                            <td data-label="Sent">{{ number_format($broadcast->sent_count) }}</td>
                            <td data-label="Failed">{{ number_format($broadcast->failed_count) }}</td>
                            <td data-label="Sent by">{{ $broadcast->creator?->name ?: '—' }}</td>
                            <td data-label="Date" class="cell-nowrap">{{ \App\Support\DateFormat::dateTime($broadcast->created_at) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty">
                                <div class="empty-state">
                                    <p>No broadcasts yet</p>
                                    <span>Sent broadcasts will appear here with delivery counts.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($broadcasts->total() > 0)
            <x-pagination :paginator="$broadcasts" />
        @endif
    </div>
</div>
@endsection
