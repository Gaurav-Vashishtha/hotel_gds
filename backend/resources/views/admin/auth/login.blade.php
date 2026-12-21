<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Sign in · Hotel Gds admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4 antialiased">
    <main class="w-full max-w-md">
        <div class="mb-6 flex items-center justify-center gap-3">
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-600 text-lg font-bold text-white shadow-sm">MH</div>
            <div>
                <h1 class="text-lg font-bold tracking-tight text-slate-900">Hotel Gds</h1>
                <p class="text-xs text-slate-500">Administrator & hotel extranet</p>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.login.submit') }}" id="loginForm" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-8 shadow-sm" novalidate>
            @csrf
            <h2 class="text-base font-semibold text-slate-900">Sign in to your account</h2>

            @if(session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-sm text-emerald-700" role="status">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-sm text-rose-700" role="alert">{{ $errors->first() }}</div>
            @endif

            <div>
                <label for="userid" class="mb-1.5 block text-sm font-medium text-slate-700">User ID</label>
                <input id="userid" name="userid" type="text" value="{{ old('userid') }}" required autofocus autocomplete="username"
                       class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                       placeholder="Admin or hotel login ID">
            </div>

            <div>
                <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">Password</label>
                <div class="relative">
                    <input id="password" name="password" type="password" required autocomplete="current-password"
                           class="w-full rounded-xl border border-slate-300 px-4 py-2.5 pr-16 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                    <button type="button" id="togglePw" class="absolute inset-y-0 right-0 px-4 text-xs font-medium text-slate-500 hover:text-slate-800" aria-controls="password" aria-pressed="false">Show</button>
                </div>
            </div>

            <button type="submit" id="loginBtn" class="w-full rounded-xl bg-indigo-600 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-indigo-500/30 disabled:opacity-60">
                Sign in
            </button>
        </form>
        <p class="mt-6 text-center text-xs text-slate-500">Hotel partners: use the login ID sent to you by the portal team.</p>
    </main>
    <script>
        const pw = document.getElementById('password'), tg = document.getElementById('togglePw');
        tg.addEventListener('click', () => {
            const show = pw.type === 'password';
            pw.type = show ? 'text' : 'password';
            tg.textContent = show ? 'Hide' : 'Show';
            tg.setAttribute('aria-pressed', String(show));
        });
        document.getElementById('loginForm').addEventListener('submit', e => {
            const btn = document.getElementById('loginBtn');
            if (btn.disabled) { e.preventDefault(); return; }
            btn.disabled = true; btn.textContent = 'Signing in…';
        });
    </script>
</body>
</html>
