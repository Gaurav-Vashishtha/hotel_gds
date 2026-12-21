<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') · HotelGds</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'ui-sans-serif', 'system-ui', '-apple-system', 'Segoe UI', 'Roboto', 'sans-serif'] },
                    colors: {
                        brand: { 50: '#eef2ff', 100: '#e0e7ff', 200: '#c7d2fe', 300: '#a5b4fc', 400: '#818cf8', 500: '#6366f1', 600: '#4f46e5', 700: '#4338ca', 800: '#3730a3', 900: '#312e81' },
                    },
                    boxShadow: { card: '0 1px 2px 0 rgb(15 23 42 / 0.04), 0 1px 3px 0 rgb(15 23 42 / 0.06)' },
                }
            }
        }
    </script>
    <style type="text/tailwindcss">
        @layer components {
            .card { @apply bg-white rounded-2xl border border-slate-200/80 shadow-card; }
            .card-header { @apply px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3; }
            .card-title { @apply text-[15px] font-semibold text-slate-900; }
            .card-body { @apply p-5; }

            .btn { @apply inline-flex items-center justify-center gap-1.5 rounded-xl px-3.5 py-2 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-1 disabled:opacity-60 disabled:cursor-not-allowed whitespace-nowrap; }
            .btn-sm { @apply px-2.5 py-1.5 text-xs rounded-lg; }
            .btn-primary { @apply bg-brand-600 text-white hover:bg-brand-700 focus-visible:ring-brand-500 shadow-sm; }
            .btn-success { @apply bg-emerald-600 text-white hover:bg-emerald-700 focus-visible:ring-emerald-500 shadow-sm; }
            .btn-danger { @apply bg-rose-600 text-white hover:bg-rose-700 focus-visible:ring-rose-500 shadow-sm; }
            .btn-secondary { @apply bg-white text-slate-700 border border-slate-300 hover:bg-slate-50 focus-visible:ring-slate-400; }
            .btn-ghost { @apply text-slate-600 hover:bg-slate-100 focus-visible:ring-slate-300; }

            .icon-btn { @apply inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-400; }
            .icon-btn-danger { @apply hover:bg-rose-50 hover:text-rose-600; }

            .label { @apply block text-[13px] font-medium text-slate-700 mb-1.5; }
            .input { @apply block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 shadow-sm transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none disabled:bg-slate-50 disabled:text-slate-500; }
            .input-error { @apply border-rose-400 focus:border-rose-500 focus:ring-rose-500/10; }
            .help { @apply mt-1 text-xs text-slate-500; }
            .error-text { @apply mt-1 text-xs font-medium text-rose-600; }

            .badge { @apply inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset; }
            .badge-green { @apply bg-emerald-50 text-emerald-700 ring-emerald-600/20; }
            .badge-red { @apply bg-rose-50 text-rose-700 ring-rose-600/20; }
            .badge-amber { @apply bg-amber-50 text-amber-800 ring-amber-600/20; }
            .badge-slate { @apply bg-slate-100 text-slate-600 ring-slate-500/20; }
            .badge-blue { @apply bg-brand-50 text-brand-700 ring-brand-600/20; }

            .table-modern { @apply w-full text-sm text-left; }
            .table-modern thead th { @apply bg-slate-50/80 px-4 py-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500 border-b border-slate-200 whitespace-nowrap; }
            .table-modern tbody td { @apply px-4 py-3 align-middle text-slate-700 border-b border-slate-100; }
            .table-modern tbody tr { @apply transition-colors hover:bg-slate-50/70; }
            .table-modern tbody tr.is-selected { @apply bg-brand-50/60; }
            .table-modern tbody tr.is-highlight { @apply bg-emerald-50/70; }

            .nav-link { @apply flex items-center gap-2.5 rounded-lg px-3 py-2 text-[13px] text-slate-300 hover:bg-white/5 hover:text-white transition; }
            .nav-link.is-active { @apply bg-brand-600 text-white shadow-sm; }
        }
    </style>
    <style>
        [x-cloak], .hidden-init { display: none !important; }
        .sidebar-scroll::-webkit-scrollbar { width: 6px; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, .25); border-radius: 9999px; }
        .tox-tinymce { border-radius: .75rem !important; border-color: #cbd5e1 !important; }
        .spinner { width: 1rem; height: 1rem; border: 2px solid currentColor; border-right-color: transparent; border-radius: 9999px; animation: spin .7s linear infinite; display: inline-block; }
        @keyframes spin { to { transform: rotate(360deg); } }
        #page-progress { transform-origin: left; transform: scaleX(0); transition: transform .4s ease, opacity .3s; }
        #page-progress.is-loading { transform: scaleX(.75); transition: transform 8s cubic-bezier(.1,.7,.1,1); }
        .toast-enter { animation: toastIn .25s ease-out; }
        @keyframes toastIn { from { opacity: 0; transform: translateY(-8px) scale(.98); } to { opacity: 1; transform: none; } }
        details > summary::-webkit-details-marker { display: none; }
        .combo-list { max-height: 16rem; }
    </style>
    @stack('styles')
</head>
<body class="h-full bg-slate-100/70 text-slate-800 antialiased font-sans">
@php
    $isSuper = \App\Support\AdminAuth::isSuperAdmin();
    $hotelContextId = isset($currentHotel) && $currentHotel ? (int) $currentHotel->fld_id : ((int) request()->route('hotelId') ?: null);
    $hotelContext = $currentHotel ?? ($hotelContextId ? \Illuminate\Support\Facades\DB::table('tbl_hotel_info')->where('fld_id', $hotelContextId)->first(['fld_id', 'fld_hotelname']) : null);
    $menu = \App\Support\Admin\Menu::build($hotelContextId, $hotelContext);
    $usdRate = session('admin_usd_inr') ?: \App\Support\LegacyHelper::usdToInr();
    $displayName = session('admin_name') ?: session('admin_login_id');
@endphp

<div id="page-progress" class="fixed top-0 inset-x-0 h-0.5 bg-brand-500 z-[70]"></div>

<div class="min-h-full flex">
    {{-- ======================= Sidebar ======================= --}}
    <div id="sidebarOverlay" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-30 hidden lg:hidden" onclick="Admin.toggleSidebar(false)"></div>
    <aside id="adminSidebar" class="w-[270px] bg-slate-900 text-slate-200 flex-shrink-0 flex flex-col fixed inset-y-0 left-0 z-40 -translate-x-full lg:translate-x-0 transition-transform duration-200" aria-label="Main navigation">
        <div class="h-16 px-5 flex items-center justify-between border-b border-white/5">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-brand-400 to-brand-700 flex items-center justify-center font-bold text-white shadow-lg shadow-brand-900/40">MH</div>
                <div class="leading-tight">
                    <div class="text-sm font-semibold text-white">HotelGds</div>
                    <div class="text-[11px] text-slate-400">{{ $isSuper ? 'Super Admin' : 'Hotel Extranet' }}</div>
                </div>
            </a>
            <button type="button" onclick="Admin.toggleSidebar(false)" class="lg:hidden icon-btn text-slate-400 hover:bg-white/10 hover:text-white" aria-label="Close menu"><x-admin.icon name="x"/></button>
        </div>

        <div class="px-3 pt-3">
            <label class="relative block">
                <span class="sr-only">Filter menu</span>
                <x-admin.icon name="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-500"/>
                <input id="menuFilter" type="search" placeholder="Find a page…" autocomplete="off"
                       class="w-full rounded-lg bg-white/5 border border-white/10 pl-9 pr-3 py-2 text-[13px] text-slate-200 placeholder:text-slate-500 focus:outline-none focus:border-brand-400 focus:bg-white/10">
            </label>
        </div>

        <nav class="flex-1 overflow-y-auto sidebar-scroll px-3 py-3 space-y-1" id="sideNav">
            @foreach($menu as $group)
                @if(!empty($group['flat']))
                    <div class="space-y-0.5 pb-2" data-menu-group>
                        @foreach($group['items'] as $item)
                            @include('admin.layouts._nav-item', ['item' => $item])
                        @endforeach
                    </div>
                @else
                    <details class="group/nav" data-menu-group data-key="{{ $group['key'] }}" {{ ($group['active'] || !empty($group['accent'])) ? 'open' : '' }}>
                        <summary class="flex items-center gap-2 cursor-pointer select-none rounded-lg px-3 py-2 text-[11px] font-semibold uppercase tracking-wider {{ !empty($group['accent']) ? 'text-brand-300' : 'text-slate-400' }} hover:text-white">
                            <x-admin.icon :name="$group['icon']" class="w-4 h-4 opacity-70"/>
                            <span class="flex-1 truncate" title="{{ $group['label'] }}">{{ $group['label'] }}</span>
                            <x-admin.icon name="chevron-down" class="w-3.5 h-3.5 transition-transform group-open/nav:rotate-180"/>
                        </summary>
                        <div class="mt-0.5 mb-2 space-y-0.5 {{ !empty($group['accent']) ? 'border-l border-brand-500/30 ml-4 pl-2' : '' }}">
                            @foreach($group['items'] as $item)
                                @include('admin.layouts._nav-item', ['item' => $item])
                            @endforeach
                        </div>
                    </details>
                @endif
            @endforeach
            <p id="menuEmpty" class="hidden px-3 py-6 text-center text-xs text-slate-500">No menu items match.</p>
        </nav>

        <div class="p-3 border-t border-white/5">
            <div class="flex items-center gap-3 rounded-xl bg-white/5 px-3 py-2.5">
                <div class="w-8 h-8 rounded-full bg-brand-500/20 text-brand-200 flex items-center justify-center text-xs font-bold uppercase">{{ mb_substr($displayName, 0, 2) }}</div>
                <div class="min-w-0 flex-1 leading-tight">
                    <div class="truncate text-[13px] font-medium text-white">{{ $displayName }}</div>
                    <div class="text-[11px] text-slate-400">{{ $isSuper ? 'Super Administrator' : (\App\Support\AdminAuth::isParentHotelLogin() ? 'Hotel Group Admin' : 'Hotel Partner') }}</div>
                </div>
                <form method="POST" action="{{ route('admin.logout') }}">@csrf
                    <button type="submit" class="icon-btn text-slate-400 hover:bg-rose-500/20 hover:text-rose-200" title="Log out" aria-label="Log out"><x-admin.icon name="logout"/></button>
                </form>
            </div>
        </div>
    </aside>

    {{-- ======================= Main ======================= --}}
    <div class="flex-1 flex flex-col min-w-0 lg:pl-[270px]">
        <header class="h-16 bg-white/90 backdrop-blur border-b border-slate-200 px-4 lg:px-8 flex items-center justify-between sticky top-0 z-20">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" onclick="Admin.toggleSidebar(true)" class="lg:hidden icon-btn border border-slate-200" aria-label="Open menu"><x-admin.icon name="menu" class="w-5 h-5"/></button>
                <div class="min-w-0">
                    <div class="text-[15px] font-semibold text-slate-900 truncate">@yield('page_title', 'Dashboard')</div>
                    @hasSection('breadcrumbs')
                        <div class="hidden sm:block text-xs text-slate-500 truncate">@yield('breadcrumbs')</div>
                    @endif
                </div>
            </div>
            <div class="flex items-center gap-3">
                <span class="hidden md:inline-flex badge badge-green">1 USD = ₹{{ number_format((float) $usdRate, 2) }}</span>
                <details class="relative">
                    <summary class="list-none flex items-center gap-2 cursor-pointer rounded-xl px-2 py-1.5 hover:bg-slate-100">
                        <span class="w-8 h-8 rounded-full bg-brand-600 text-white flex items-center justify-center text-xs font-bold uppercase">{{ mb_substr($displayName, 0, 2) }}</span>
                        <span class="hidden md:block text-sm font-medium text-slate-700 max-w-[140px] truncate">{{ $displayName }}</span>
                        <x-admin.icon name="chevron-down" class="w-4 h-4 text-slate-400"/>
                    </summary>
                    <div class="absolute right-0 mt-2 w-56 card p-1.5 z-30">
                        <div class="px-3 py-2 text-xs text-slate-500 border-b border-slate-100 mb-1">Signed in as<br><span class="font-medium text-slate-800">{{ session('admin_login_id') }}</span></div>
                        <a href="{{ route('admin.change-password') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-100"><x-admin.icon name="key"/> Change password</a>
                        <form method="POST" action="{{ route('admin.logout') }}">@csrf
                            <button class="w-full flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-rose-600 hover:bg-rose-50"><x-admin.icon name="logout"/> Log out</button>
                        </form>
                    </div>
                </details>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 lg:p-8 space-y-6 max-w-[1600px] w-full mx-auto">
            @if($errors->any())
                <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 flex gap-3" role="alert">
                    <x-admin.icon name="warning" class="w-5 h-5 flex-shrink-0 text-rose-500"/>
                    <div>
                        <div class="font-semibold">Please fix the {{ $errors->count() === 1 ? 'error' : $errors->count().' errors' }} below.</div>
                        @if($errors->count() <= 6)
                            <ul class="mt-1 list-disc list-inside space-y-0.5 text-rose-700">
                                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="px-8 py-4 text-xs text-slate-400 text-center lg:text-left">© {{ date('Y') }} HotelGds Admin</footer>
    </div>
</div>

{{-- ======================= Toasts ======================= --}}
<div id="toastStack" class="fixed top-4 right-4 z-[80] flex flex-col gap-2 w-[calc(100%-2rem)] max-w-sm" aria-live="polite"></div>

{{-- ======================= Confirm dialog ======================= --}}
<dialog id="confirmDialog" class="rounded-2xl p-0 w-[calc(100%-2rem)] max-w-md backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm shadow-2xl">
    <form method="dialog" class="p-6">
        <div class="flex gap-4">
            <div id="confirmIconWrap" class="w-11 h-11 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center flex-shrink-0"><x-admin.icon name="warning" class="w-6 h-6"/></div>
            <div class="min-w-0">
                <h3 id="confirmTitle" class="text-base font-semibold text-slate-900">Are you sure?</h3>
                <p id="confirmText" class="mt-1 text-sm text-slate-600">This action cannot be undone.</p>
            </div>
        </div>
        <div class="mt-6 flex justify-end gap-2">
            <button value="cancel" class="btn btn-secondary">Cancel</button>
            <button value="ok" id="confirmOk" class="btn btn-danger">Delete</button>
        </div>
    </form>
</dialog>

<script>
    window.Admin = (function () {
        const toastStyles = {
            success: ['bg-white border-emerald-200', 'text-emerald-600', '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>'],
            error: ['bg-white border-rose-200', 'text-rose-600', '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>'],
            info: ['bg-white border-brand-200', 'text-brand-600', '<path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/>'],
        };

        function toast(message, type = 'success', timeout = 5000) {
            const [box, color, icon] = toastStyles[type] || toastStyles.info;
            const el = document.createElement('div');
            el.className = 'toast-enter flex items-start gap-3 rounded-xl border shadow-lg px-4 py-3 ' + box;
            el.setAttribute('role', type === 'error' ? 'alert' : 'status');
            el.innerHTML = '<svg class="w-5 h-5 flex-shrink-0 ' + color + '" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">' + icon + '</svg>'
                + '<div class="flex-1 text-sm text-slate-700"></div>'
                + '<button type="button" class="text-slate-400 hover:text-slate-700" aria-label="Dismiss">&times;</button>';
            el.querySelector('div').textContent = message;
            el.querySelector('button').onclick = () => el.remove();
            document.getElementById('toastStack').appendChild(el);
            if (timeout) setTimeout(() => { el.style.transition = 'opacity .3s'; el.style.opacity = 0; setTimeout(() => el.remove(), 300); }, timeout);
        }

        function confirmAction({ title = 'Are you sure?', text = 'This action cannot be undone.', ok = 'Delete', tone = 'danger' } = {}) {
            const dlg = document.getElementById('confirmDialog');
            if (!dlg || typeof dlg.showModal !== 'function') return Promise.resolve(window.confirm(title + '\n\n' + text));
            document.getElementById('confirmTitle').textContent = title;
            document.getElementById('confirmText').textContent = text;
            const okBtn = document.getElementById('confirmOk');
            okBtn.textContent = ok;
            okBtn.className = 'btn ' + (tone === 'danger' ? 'btn-danger' : 'btn-primary');
            document.getElementById('confirmIconWrap').className = 'w-11 h-11 rounded-full flex items-center justify-center flex-shrink-0 ' + (tone === 'danger' ? 'bg-rose-100 text-rose-600' : 'bg-brand-100 text-brand-600');
            dlg.returnValue = '';
            dlg.showModal();
            okBtn.focus();
            return new Promise(resolve => dlg.addEventListener('close', () => resolve(dlg.returnValue === 'ok'), { once: true }));
        }

        function toggleSidebar(open) {
            document.getElementById('adminSidebar').classList.toggle('-translate-x-full', !open);
            document.getElementById('sidebarOverlay').classList.toggle('hidden', !open);
        }

        function setBusy(btn) {
            if (!btn || btn.dataset.busy) return;
            btn.dataset.busy = '1';
            btn.dataset.label = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner"></span><span>' + (btn.dataset.loadingText || 'Saving…') + '</span>';
        }

        return { toast, confirmAction, toggleSidebar, setBusy };
    })();

    document.addEventListener('DOMContentLoaded', function () {
        // ---- flash messages -> toasts
        @if(session('success')) Admin.toast(@json(session('success')), 'success'); @endif
        @if(session('error')) Admin.toast(@json(session('error')), 'error', 9000); @endif
        @if(session('info')) Admin.toast(@json(session('info')), 'info'); @endif

        // ---- top progress bar on navigation
        const progress = document.getElementById('page-progress');
        const startProgress = () => progress.classList.add('is-loading');
        window.addEventListener('pageshow', () => progress.classList.remove('is-loading'));
        document.addEventListener('click', e => {
            const a = e.target.closest('a[href]');
            if (a && !a.target && !e.ctrlKey && !e.metaKey && !a.hasAttribute('download') && a.href.indexOf('export=') === -1 && !a.getAttribute('href').startsWith('#')) startProgress();
        });

        // ---- sidebar: remember open groups, filter items
        document.querySelectorAll('#sideNav details[data-key]').forEach(d => {
            const k = 'nav:' + d.dataset.key;
            if (localStorage.getItem(k) === '1' && !d.open) d.open = true;
            d.addEventListener('toggle', () => localStorage.setItem(k, d.open ? '1' : '0'));
        });
        const filter = document.getElementById('menuFilter');
        filter && filter.addEventListener('input', () => {
            const term = filter.value.trim().toLowerCase();
            let any = false;
            document.querySelectorAll('#sideNav [data-menu-group]').forEach(group => {
                let groupHit = false;
                group.querySelectorAll('[data-nav-item]').forEach(a => {
                    const hit = !term || a.textContent.toLowerCase().includes(term);
                    a.classList.toggle('hidden', !hit);
                    groupHit = groupHit || hit;
                });
                group.classList.toggle('hidden', !groupHit);
                if (term && groupHit && group.tagName === 'DETAILS') group.open = true;
                any = any || groupHit;
            });
            document.getElementById('menuEmpty').classList.toggle('hidden', any);
        });
        // close user dropdown on outside click
        document.addEventListener('click', e => document.querySelectorAll('header details[open]').forEach(d => { if (!d.contains(e.target)) d.removeAttribute('open'); }));

        // ---- forms: duplicate-submit token, confirm dialogs, loading state
        document.querySelectorAll('form').forEach(form => {
            const method = (form.getAttribute('method') || 'get').toLowerCase();
            if (method === 'post' && !form.querySelector('input[name="_form_token"]')) {
                const t = document.createElement('input');
                t.type = 'hidden'; t.name = '_form_token';
                t.value = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : (Date.now() + '-' + Math.random());
                form.appendChild(t);
            }
        });

        document.addEventListener('submit', async function (e) {
            const form = e.target;
            if (form.dataset.confirm && !form.dataset.confirmed) {
                e.preventDefault();
                const ok = await Admin.confirmAction({
                    title: form.dataset.confirm,
                    text: form.dataset.confirmText || 'This action cannot be undone.',
                    ok: form.dataset.confirmOk || 'Delete',
                    tone: form.dataset.confirmTone || 'danger',
                });
                if (ok) { form.dataset.confirmed = '1'; (form.requestSubmit ? form.requestSubmit(e.submitter) : form.submit()); }
                return;
            }
            if (typeof tinymce !== 'undefined') {
                tinymce.triggerSave();
                for (const field of form.querySelectorAll('textarea.rich-editor[data-required="1"]')) {
                    const ed = tinymce.get(field.id);
                    if (ed && !ed.getContent({ format: 'text' }).trim() && !/<(img|table|iframe|video)\b/i.test(ed.getContent())) {
                        e.preventDefault();
                        Admin.toast('Please fill in the required “' + (field.dataset.label || 'description') + '” field.', 'error');
                        ed.focus();
                        return;
                    }
                }
            }
            if (form.dataset.submitting) { e.preventDefault(); return; }
            if ((form.getAttribute('method') || 'get').toLowerCase() === 'post') {
                form.dataset.submitting = '1';
                Admin.setBusy(e.submitter || form.querySelector('[type=submit]'));
                startProgress();
            }
        });
        window.addEventListener('pageshow', ev => { if (ev.persisted) location.reload(); });

        // ---- auto-submit filters (per-page selector, filter selects)
        document.querySelectorAll('[data-autosubmit]').forEach(el => el.addEventListener('change', () => { startProgress(); el.form.submit(); }));

        // ---- bulk selection
        document.querySelectorAll('[data-bulk-table]').forEach(wrap => {
            const all = wrap.querySelector('[data-bulk-all]');
            const boxes = () => [...wrap.querySelectorAll('[data-bulk-item]')];
            const bar = document.querySelector(wrap.dataset.bulkBar);
            const refresh = () => {
                const n = boxes().filter(b => b.checked).length;
                boxes().forEach(b => b.closest('tr').classList.toggle('is-selected', b.checked));
                if (bar) { bar.classList.toggle('hidden', n === 0); bar.querySelector('[data-bulk-count]').textContent = n; }
                if (all) { all.checked = n > 0 && n === boxes().length; all.indeterminate = n > 0 && n < boxes().length; }
            };
            all && all.addEventListener('change', () => { boxes().forEach(b => b.checked = all.checked); refresh(); });
            wrap.addEventListener('change', e => { if (e.target.matches('[data-bulk-item]')) refresh(); });
            refresh();
        });

        // ---- image preview for file inputs
        document.querySelectorAll('input[type=file][data-preview]').forEach(input => input.addEventListener('change', () => {
            const img = document.getElementById(input.dataset.preview);
            const f = input.files && input.files[0];
            if (img && f && f.type.startsWith('image/')) { img.src = URL.createObjectURL(f); img.closest('[data-preview-wrap]')?.classList.remove('hidden'); }
        }));

        // ---- searchable selects (vanilla combobox for long option lists)
        document.querySelectorAll('select[data-searchable]').forEach(initCombo);

        // ---- rich text editors
        initEditors();
    });

    function initCombo(select) {
        if (select.multiple || select.dataset.comboReady) return;
        select.dataset.comboReady = '1';
        const wrap = document.createElement('div');
        wrap.className = 'relative';
        select.parentNode.insertBefore(wrap, select);
        wrap.appendChild(select);
        select.classList.add('sr-only');
        select.tabIndex = -1;

        const input = document.createElement('input');
        input.type = 'text';
        input.className = select.className.replace('sr-only', '') + ' pr-9';
        input.placeholder = select.dataset.placeholder || 'Type to search…';
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-expanded', 'false');
        input.autocomplete = 'off';
        if (select.id) { input.id = select.id + '__combo'; document.querySelector('label[for="' + select.id + '"]')?.setAttribute('for', input.id); }
        const list = document.createElement('ul');
        list.className = 'combo-list hidden absolute z-30 mt-1 w-full overflow-auto rounded-xl border border-slate-200 bg-white py-1 shadow-lg text-sm';
        list.setAttribute('role', 'listbox');
        wrap.insertBefore(input, select);
        wrap.appendChild(list);

        const sync = () => { const o = select.options[select.selectedIndex]; input.value = o && o.value !== '' ? o.text : ''; };
        let active = -1;
        const render = term => {
            const t = (term || '').toLowerCase();
            list.innerHTML = '';
            let shown = 0;
            [...select.options].forEach(o => {
                if (t && !o.text.toLowerCase().includes(t)) return;
                if (shown++ > 300) return;
                const li = document.createElement('li');
                li.className = 'px-3 py-1.5 cursor-pointer hover:bg-brand-50 ' + (o.selected && o.value !== '' ? 'font-semibold text-brand-700' : 'text-slate-700');
                li.textContent = o.text;
                li.dataset.value = o.value;
                li.setAttribute('role', 'option');
                li.onmousedown = ev => { ev.preventDefault(); choose(o.value); };
                list.appendChild(li);
            });
            if (!shown) list.innerHTML = '<li class="px-3 py-2 text-slate-400">No matches</li>';
            active = -1;
        };
        const open = () => { render(''); list.classList.remove('hidden'); input.setAttribute('aria-expanded', 'true'); input.select(); };
        const close = () => { list.classList.add('hidden'); input.setAttribute('aria-expanded', 'false'); sync(); };
        const choose = v => { select.value = v; select.dispatchEvent(new Event('change', { bubbles: true })); close(); };
        input.addEventListener('focus', open);
        input.addEventListener('input', () => { render(input.value); list.classList.remove('hidden'); });
        input.addEventListener('blur', close);
        input.addEventListener('keydown', ev => {
            const items = [...list.querySelectorAll('li[data-value]')];
            if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') {
                ev.preventDefault();
                active = Math.max(0, Math.min(items.length - 1, active + (ev.key === 'ArrowDown' ? 1 : -1)));
                items.forEach((li, i) => li.classList.toggle('bg-brand-50', i === active));
                items[active]?.scrollIntoView({ block: 'nearest' });
            } else if (ev.key === 'Enter') {
                if (!list.classList.contains('hidden')) { ev.preventDefault(); if (items[active] || items[0]) choose((items[active] || items[0]).dataset.value); }
            } else if (ev.key === 'Escape') { close(); }
        });
        select.addEventListener('change', sync);
        select.addEventListener('options:changed', sync);
        sync();
    }

    /** Initialise TinyMCE on every not-yet-initialised textarea.rich-editor inside root (default: whole page). */
    function initEditors(root) {
        const textareas = (root || document).querySelectorAll('textarea.rich-editor:not([data-editor-ready])');
        if (!textareas.length || typeof tinymce === 'undefined') return;
        textareas.forEach(el => {
            el.dataset.editorReady = '1';
            if (!el.id) el.id = 'rich-editor-' + Math.random().toString(36).slice(2, 10);
            if (el.hasAttribute('required')) { el.removeAttribute('required'); el.dataset.required = '1'; }
            tinymce.init({
                selector: '#' + el.id,
                height: parseInt(el.dataset.editorHeight || el.closest('[data-editor-height]')?.dataset.editorHeight || '260', 10),
                menubar: false, branding: false, promotion: false, statusbar: true, resize: true,
                plugins: 'lists link table code wordcount',
                toolbar: 'undo redo | blocks | bold italic underline strikethrough | forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link table | removeformat code',
                content_style: 'body { font-family: ui-sans-serif, system-ui, -apple-system, sans-serif; font-size: 14px; color: #1e293b; }',
                setup: editor => editor.on('change keyup input undo redo', () => editor.save()),
            });
        });
    }
</script>
<script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.3/tinymce.min.js" referrerpolicy="origin"></script>
<script>document.addEventListener('DOMContentLoaded', () => { if (typeof initEditors === 'function' && typeof tinymce !== 'undefined') initEditors(); });</script>
@stack('scripts')
</body>
</html>
