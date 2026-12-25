@extends('layouts.master')

@section('content-title')
    {{ __('New message') }}
@endsection

@section('content-sub-title')
    <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="bi bi-house"></i></a></li>
    <li class="breadcrumb-item"><a href="{{ route('sms.index') }}">{{ __('SMS') }}</a></li>
    <li class="breadcrumb-item active">{{ __('New message') }}</li>
@endsection

@section('body_class', 'ff-page-sms ff-page-sms-sub')

@php
    $audience = old('audience', request('audience') === 'overdue' ? 'overdue' : 'all');
    $chosen = collect(old('tenant_ids', []))->map(fn ($id) => (int) $id)->all();
    $jsTenants = $tenants->map(fn ($t) => ['id' => $t['id'], 'name' => $t['name'], 'ok' => $t['phone'] !== null, 'n' => $t['numbers'], 'overdue' => $t['overdue'], 'v' => $t['values']])->values();
    $placeholderInfo = collect(\App\Models\SmsTemplate::PLACEHOLDERS)->map(fn ($p) => ['label' => __($p[2]), 'title' => __($p[0])]);
    $blankTags = \App\Http\Controllers\SmsSendController::PLACEHOLDERS;
    $oldTemplate = old('template', request('template'));
    $startBody = optional($templates->firstWhere('key', $oldTemplate))['body'] ?? 'Hello {name}, ';
    $jsText = [
        'confirm' => __('Send this message to :count tenants (:sms SMS)?'),
        'confirmTest' => __('Test mode: log this message for :count tenants? Nothing will be sent.'),
        'confirmOne' => __('Send this message to :name (:sms SMS)?'),
        'confirmTestOne' => __('Test mode: log this message for :name? Nothing will be sent.'),
        'none' => __('Nobody selected yet'),
        'empty' => __('Nobody to send to.'),
        'one' => __('1 tenant · :sms SMS'),
        'many' => __(':count tenants · :sms SMS'),
        'sending' => __('Sending...'),
    ];
@endphp

@section('content')
<div class="col-12 sms">
    <header class="sms-subhead">
        <a href="{{ route('sms.index') }}" class="sms-back"><i class="bi bi-chevron-left" aria-hidden="true"></i> {{ __('SMS') }}</a>
        <h1>{{ __('New message') }}</h1>
    </header>

    <form action="{{ route('sms.send.store') }}" method="POST" id="sms-send" class="sms-cols">
        @csrf

        <div class="sms-cols__main sms-stack">
        {{-- 1. Who --}}
        <section class="sd-card">
            <h2 class="sms-title">{{ __('Who gets it?') }}</h2>
            @error('audience') <div class="alert alert-danger py-2">{{ $message }}</div> @enderror
            @error('tenant_ids') <div class="alert alert-danger py-2">{{ $message }}</div> @enderror

            <div class="sms-aud">
                <label class="sms-aud__opt">
                    <input type="radio" name="audience" value="all" class="js-aud" @checked($audience === 'all')>
                    <span><strong>{{ __('All tenants') }}</strong><small>{{ trans_choice(':count tenant|:count tenants', $counts['all'], ['count' => $counts['all']]) }}</small></span>
                </label>
                <label class="sms-aud__opt">
                    <input type="radio" name="audience" value="overdue" class="js-aud" @checked($audience === 'overdue')>
                    <span><strong>{{ __('Overdue on rent') }}</strong><small>{{ trans_choice(':count tenant|:count tenants', $counts['overdue'], ['count' => $counts['overdue']]) }}</small></span>
                </label>
                <label class="sms-aud__opt">
                    <input type="radio" name="audience" value="chosen" class="js-aud" @checked($audience === 'chosen')>
                    <span><strong>{{ __('Choose') }}</strong><small>{{ __('Pick from the list') }}</small></span>
                </label>
            </div>

            @if ($counts['no_phone'] > 0)
                <p class="sms-skipped">{{ trans_choice(':count tenant has no valid phone number and will be skipped.|:count tenants have no valid phone number and will be skipped.', $counts['no_phone'], ['count' => $counts['no_phone']]) }}
                    @can('View Tenants') <a href="{{ route('tenants.index') }}">{{ __('Add phone numbers') }}</a> @endcan</p>
            @endif

            <div class="sms-pick" id="sms-pick" @if ($audience !== 'chosen') hidden @endif>
                <div class="sms-pick__bar">
                    <label class="rg-search">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input type="search" id="pick-search" placeholder="{{ __('Search tenants') }}" aria-label="{{ __('Search tenants') }}">
                    </label>
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input" type="checkbox" role="switch" id="pick-all">
                        <label class="form-check-label" for="pick-all">{{ __('Select all') }}</label>
                    </div>
                </div>
                <div class="sms-pick__list">
                    @foreach ($tenants as $t)
                        <label class="sms-pick__row {{ $t['phone'] ? '' : 'is-off' }}" data-name="{{ mb_strtolower($t['name']) }}">
                            <input type="checkbox" class="form-check-input js-pick" name="tenant_ids[]" value="{{ $t['id'] }}"
                                @checked(in_array($t['id'], $chosen, true)) @disabled(! $t['phone'])>
                            <span class="flex-grow-1">{{ $t['name'] }}</span>
                            @if (! $t['phone'])
                                <small class="text-danger">{{ __('No phone') }}</small>
                            @else
                                @if ($t['numbers'] > 1)
                                    <small class="text-body-secondary">{{ __('2 numbers') }}</small>
                                @endif
                                @if ($t['overdue'])
                                    <small class="sms-pick__owes">{{ __('Overdue') }}</small>
                                @endif
                            @endif
                        </label>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- 2. Message --}}
        <section class="sd-card">
            <h2 class="sms-title">{{ __('What does it say?') }}</h2>
            <label for="sms-template" class="form-label">{{ __('Start from a template') }}</label>
            <select id="sms-template" name="template" class="form-select mb-2">
                <option value="">{{ __('Blank message') }}</option>
                @foreach ($templates as $tpl)
                    <option value="{{ $tpl['key'] }}" @selected($oldTemplate === $tpl['key'])>{{ $tpl['name'] }}</option>
                @endforeach
            </select>
            <label for="sms-message" class="form-label mt-2">{{ __('Message') }}</label>
            <textarea id="sms-message" name="message" class="form-control" rows="5" maxlength="459" required
                placeholder="{{ __('Hello {name}, ...') }}">{{ old('message', $startBody) }}</textarea>
            @error('message') <div class="text-danger small mt-1">{{ $message }}</div> @enderror

            <p class="sd-muted mt-3 mb-2">{{ __('Tap to add a detail that is filled in for each tenant') }}</p>
            <div class="sms-tags" id="sms-tags"></div>
        </section>
        </div>

        {{-- 3. Check and send --}}
        <aside class="sd-card sms-cols__side sms-check" aria-label="{{ __('Check and send') }}">
            <h2 class="sms-title">{{ __('Check and send') }}</h2>
            <p class="sd-muted mb-2">{{ __('What this tenant will read') }}: <strong id="pv-who">—</strong></p>
            <p class="sms-bubble" id="pv-text"></p>
            <p class="sd-muted mt-2" id="pv-size"><span id="pv-chars">0</span> {{ __('characters') }} · <span id="pv-parts">1</span> SMS</p>

            <div class="sms-sendbar" id="sms-sendbar">
                <div class="sms-sendbar__ready">
                    <div>
                        <strong id="sum-line"></strong>
                        @unless ($live)
                            <small>{{ __('Test mode: saved, not sent') }}</small>
                        @endunless
                    </div>
                    <button type="submit" class="sd-btn sd-btn--primary" id="send-btn">{{ __('Send') }}</button>
                </div>
                <div class="sms-sendbar__ask" hidden>
                    <strong id="ask-line" tabindex="-1"></strong>
                    <div>
                        <button type="button" class="sd-btn" id="ask-no">{{ __('Go back') }}</button>
                        <button type="submit" class="sd-btn sd-btn--primary" id="ask-yes">{{ __('Yes, send') }}</button>
                    </div>
                </div>
            </div>
        </aside>
    </form>
</div>
@endsection

@push('page_scripts')
    @include('partials.notification')
    @include('sms._message_tools')
    <script>
        document.title = document.title.concat(" | {{ __('New message') }}");

        (function () {
            var tenants = @json($jsTenants);
            var t = @json($jsText);
            var templates = @json($templates);
            var info = @json($placeholderInfo);
            var blankTags = @json($blankTags);
            var tplSelect = document.getElementById('sms-template');
            var live = {{ $live ? 'true' : 'false' }};
            var form = document.getElementById('sms-send');
            var box = document.getElementById('sms-message');
            var pick = document.getElementById('sms-pick');
            var checks = Array.prototype.slice.call(document.querySelectorAll('.js-pick'));
            var byId = {};
            tenants.forEach(function (m) { byId[m.id] = m; });

            var bar = document.getElementById('sms-sendbar');
            var confirmed = false;

            function words(text) {
                return text.replace(':count', summary.people).replace(':sms', summary.sms).replace(':name', summary.name);
            }

            // Sending takes two steps: Send, then "Yes, send". Any change goes back to the first.
            function asking(on) {
                confirmed = false;
                bar.querySelector('.sms-sendbar__ready').hidden = on;
                bar.querySelector('.sms-sendbar__ask').hidden = ! on;
            }

            function audience() { return (form.querySelector('.js-aud:checked') || {}).value || 'all'; }

            function template() {
                return templates.find(function (x) { return x.key === tplSelect.value; }) || null;
            }

            function recipients() {
                var a = audience();
                return a === 'chosen'
                    ? checks.filter(function (c) { return c.checked; }).map(function (c) { return byId[c.value]; })
                    : tenants.filter(function (m) { return m.ok && (a === 'all' || (a === 'overdue' && m.overdue)); });
            }

            function render(text, m) {
                var vals = m ? m.v : {};
                return smsTools.fill(text, vals);
            }

            function renderTags() {
                var tp = template(), box2 = document.getElementById('sms-tags');
                box2.innerHTML = '';
                (tp ? tp.tags : blankTags).forEach(function (key) {
                    var b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'sms-tag';
                    b.textContent = info[key].label;
                    b.title = info[key].title;
                    b.addEventListener('click', function () {
                        smsTools.insert(box, key);
                        update();
                    });
                    box2.appendChild(b);
                });
            }

            tplSelect.addEventListener('change', function () {
                var tp = template();
                if (tp) {
                    box.value = tp.body;
                    if (audience() !== 'chosen') {
                        form.querySelector('.js-aud[value="overdue"]').checked = true;
                    }
                }
                renderTags();
                update();
            });

            var summary = { people: 0, sms: 0, name: '' };

            function update() {
                asking(false);
                pick.hidden = audience() !== 'chosen';
                var list = recipients();
                var first = list[0];
                var text = render(box.value, first);
                document.getElementById('pv-who').textContent = first ? first.name : '—';
                document.getElementById('pv-text').textContent = text;
                document.getElementById('pv-chars').textContent = text.length;
                document.getElementById('pv-parts').textContent = smsTools.parts(text);
                document.getElementById('pv-size').classList.toggle('is-long', smsTools.parts(text) > 1);

                var total = 0;
                list.forEach(function (m) { total += smsTools.parts(render(box.value, m)) * (m.n || 1); });
                summary = { people: list.length, sms: total, name: first ? first.name : '' };
                document.getElementById('sum-line').textContent = list.length === 0 ? (audience() === 'chosen' ? t.none : t.empty) : words(list.length === 1 ? t.one : t.many);
                document.getElementById('send-btn').disabled = list.length === 0 || box.value.trim() === '';
            }

            form.querySelectorAll('.js-aud').forEach(function (r) { r.addEventListener('change', update); });
            checks.forEach(function (c) { c.addEventListener('change', update); });
            box.addEventListener('input', update);

            document.getElementById('pick-all').addEventListener('change', function () {
                var on = this.checked;
                checks.forEach(function (c) { if (! c.disabled && ! c.closest('.sms-pick__row').hidden) c.checked = on; });
                update();
            });

            document.getElementById('pick-search').addEventListener('input', function () {
                var q = this.value.trim().toLowerCase();
                document.querySelectorAll('.sms-pick__row').forEach(function (row) {
                    row.hidden = q !== '' && row.dataset.name.indexOf(q) === -1;
                });
            });

            renderTags();

            document.getElementById('ask-no').addEventListener('click', function () {
                asking(false);
                document.getElementById('send-btn').focus();
            });
            document.getElementById('ask-yes').addEventListener('click', function () { confirmed = true; });

            form.addEventListener('submit', function (ev) {
                if (! confirmed) {
                    ev.preventDefault();
                    if (summary.people === 0) return;
                    var line = document.getElementById('ask-line');
                    line.textContent = words(summary.people === 1 ? (live ? t.confirmOne : t.confirmTestOne) : (live ? t.confirm : t.confirmTest));
                    asking(true);
                    line.focus();
                    return;
                }
                var btn = document.getElementById('ask-yes');
                btn.disabled = true;
                btn.textContent = t.sending;
                document.getElementById('ask-no').disabled = true;
            });

            update();
        })();
    </script>
@endpush
