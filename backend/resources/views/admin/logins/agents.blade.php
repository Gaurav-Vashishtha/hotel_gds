@extends('admin.layouts.app')
@php
    $isFiltered = collect(['q', 'status', 'country', 'profile'])->contains(fn ($k) => request()->filled($k));
    $resetUrl = route('admin.agent-logins.index');
@endphp
@section('title', 'Travel agents')
@section('page_title', 'Travel agents')

@section('content')
    <x-admin.page-header title="Travel agents" subtitle="B2B agent accounts. The agent signs in on the website with the e-mail address."
        :breadcrumbs="['Travel agents' => null]">
        @if($agents->total())
            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv', 'page' => null]) }}" class="btn btn-secondary" download><x-admin.icon name="download"/>Export CSV</a>
        @endif
        <a href="{{ route('admin.agent-logins.create') }}" class="btn btn-primary"><x-admin.icon name="plus"/>New agent</a>
    </x-admin.page-header>

    <div class="card mt-6">
        <form method="GET" action="{{ $resetUrl }}" class="card-header gap-2">
            <input type="hidden" name="sort" value="{{ request('sort') }}"><input type="hidden" name="dir" value="{{ request('dir') }}"><input type="hidden" name="per_page" value="{{ request('per_page') }}">
            <div class="relative flex-1 min-w-[220px]">
                <x-admin.icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"/>
                <label for="aq" class="sr-only">Search</label>
                <input id="aq" type="search" name="q" value="{{ request('q') }}" placeholder="Company, agent name, e-mail, mobile or city…" class="input pl-9">
            </div>
            <label for="acountry" class="sr-only">Country</label>
            <select id="acountry" name="country" class="input w-auto max-w-[200px]" data-autosubmit>
                <option value="">Any country</option>
                @foreach($countries as $cid => $cn)<option value="{{ $cid }}" @selected((string) request('country') === (string) $cid)>{{ $cn }}</option>@endforeach
            </select>
            <label for="astatus" class="sr-only">Status</label>
            <select id="astatus" name="status" class="input w-auto" data-autosubmit>
                <option value="">Any status</option>
                <option value="1" @selected(request('status') === '1')>Active</option>
                <option value="0" @selected(request('status') === '0')>Inactive</option>
            </select>
            <label for="aprofile" class="sr-only">Profile</label>
            <select id="aprofile" name="profile" class="input w-auto" data-autosubmit>
                <option value="">Any profile</option>
                <option value="missing" @selected(request('profile') === 'missing')>Profile missing</option>
            </select>
            <button class="btn btn-primary"><x-admin.icon name="filter"/>Apply</button>
            @if($isFiltered)<a href="{{ $resetUrl }}" class="btn btn-ghost"><x-admin.icon name="x"/>Reset</a>@endif
        </form>

        <form id="bulkForm" method="POST" action="{{ route('admin.agent-logins.bulk') }}" data-confirm="Apply bulk action?" data-confirm-text="The selected agents will be updated." data-confirm-ok="Apply" data-confirm-tone="primary">
            @csrf
            <div id="bulkBar" class="hidden flex flex-wrap items-center gap-3 border-b border-brand-100 bg-brand-50/70 px-5 py-2.5 text-sm">
                <span class="font-medium text-brand-800"><span data-bulk-count>0</span> selected</span>
                <label for="bulkAction" class="sr-only">Bulk action</label>
                <select id="bulkAction" name="action" class="input w-auto py-1.5" required>
                    <option value="">Choose action…</option>
                    <option value="activate">Mark active</option>
                    <option value="deactivate">Mark inactive</option>
                </select>
                <button class="btn btn-sm btn-primary">Apply</button>
            </div>
        </form>

        <div class="overflow-x-auto" data-bulk-table data-bulk-bar="#bulkBar">
            <table class="table-modern">
                <thead><tr>
                    <th class="w-10"><input type="checkbox" data-bulk-all class="rounded border-slate-300 text-brand-600" aria-label="Select all on this page"></th>
                    <x-admin.sort-th key="id" label="ID" :sort="$sort" :dir="$dir" class="w-16"/>
                    <x-admin.sort-th key="company" label="Company" :sort="$sort" :dir="$dir"/>
                    <x-admin.sort-th key="email" label="Contact" :sort="$sort" :dir="$dir"/>
                    <x-admin.sort-th key="city" label="Location" :sort="$sort" :dir="$dir"/>
                    <x-admin.sort-th key="bookings" label="Bookings" :sort="$sort" :dir="$dir" class="text-right"/>
                    <x-admin.sort-th key="status" label="Status" :sort="$sort" :dir="$dir"/>
                    <th class="text-right">Actions</th>
                </tr></thead>
                <tbody>
                @forelse($agents as $a)
                    @php $active = $a->fld_status === '1'; @endphp
                    <tr>
                        <td><input type="checkbox" name="ids[]" value="{{ $a->fld_id }}" form="bulkForm" data-bulk-item class="rounded border-slate-300 text-brand-600" aria-label="Select agent #{{ $a->fld_id }}"></td>
                        <td class="text-xs font-mono text-slate-400">#{{ $a->fld_id }}</td>
                        <td>
                            <a href="{{ route('admin.agent-logins.show', $a->fld_id) }}" class="font-medium text-slate-900 hover:text-brand-600">{{ $a->fld_compname ?: '—' }}</a>
                            @unless($a->detail_id)<span class="badge badge-amber ml-1">no profile</span>@endunless
                            <div class="text-xs text-slate-500">{{ trim($a->agent_name.' '.$a->fld_lname) }}</div>
                        </td>
                        <td class="text-sm">
                            <div>{{ $a->fld_login_id }}</div>
                            <div class="text-xs text-slate-500">{{ $a->agent_mobile ?: $a->fld_tele }}</div>
                        </td>
                        <td class="text-sm">{{ $a->city_name ?: '—' }}<div class="text-xs text-slate-500">{{ collect([$a->fld_state_name, $a->fld_country_name])->filter()->implode(', ') }}</div></td>
                        <td class="text-right tabular-nums">
                            @if($a->bookings)<a href="{{ route('admin.agent-logins.show', $a->fld_id) }}#bookings" class="text-brand-700 hover:underline">{{ $a->bookings }}</a>@else<span class="text-slate-400">0</span>@endif
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.agent-logins.toggle', $a->fld_id) }}" class="inline">@csrf
                                <button type="submit" class="group" title="Click to mark {{ $active ? 'inactive' : 'active' }}"><x-admin.status-badge :active="$active" class="group-hover:ring-2"/></button>
                            </form>
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-0.5">
                                <a href="{{ route('admin.agent-logins.show', $a->fld_id) }}" class="icon-btn" title="View" aria-label="View agent #{{ $a->fld_id }}"><x-admin.icon name="eye"/></a>
                                <a href="{{ route('admin.agent-logins.edit', $a->fld_id) }}" class="icon-btn" title="Edit" aria-label="Edit agent #{{ $a->fld_id }}"><x-admin.icon name="pencil"/></a>
                                <form method="POST" action="{{ route('admin.agent-logins.delete', $a->fld_id) }}" class="inline"
                                      data-confirm="Delete agent “{{ $a->fld_compname ?: $a->fld_login_id }}”?" data-confirm-text="The login and the agent profile are removed. Agents with bookings cannot be deleted; deactivate them instead.">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="icon-btn icon-btn-danger" title="Delete" aria-label="Delete agent #{{ $a->fld_id }}"><x-admin.icon name="trash"/></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="!p-0">
                        <x-admin.empty-state title="No travel agents" icon="briefcase" :filtered="$isFiltered" :reset-url="$resetUrl">
                            @unless($isFiltered)<a href="{{ route('admin.agent-logins.create') }}" class="btn btn-primary"><x-admin.icon name="plus"/>New agent</a>@endunless
                        </x-admin.empty-state>
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <x-admin.pagination :paginator="$agents" label="agents"/>
    </div>
@endsection
