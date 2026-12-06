@extends('layouts.app')

@section('title', 'Login - SIRS Sederhana')

@section('content')
<div class="max-w-md mx-auto mt-8">
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8">
        <h1 class="text-2xl font-bold text-slate-900">Masuk ke SIRS</h1>
        <p class="text-sm text-slate-500 mt-1">Gunakan akun Dokter, Farmasi, atau Pasien.</p>

        <form action="{{ route('login.post') }}" method="POST" class="mt-6 space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                <div class="relative">
                    <input id="password" type="password" name="password" required
                        class="w-full rounded-xl border border-slate-300 pl-3.5 pr-10 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                    <button type="button" onclick="togglePassword('password', 'eye-open', 'eye-closed')"
                        aria-label="Tampilkan atau sembunyikan password"
                        class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600">
                        <svg id="eye-open" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <svg id="eye-closed" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.956 9.956 0 012.223-3.592M6.223 6.223A9.956 9.956 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.964 9.964 0 01-4.132 5.411M15 12a3 3 0 00-4.243-2.829M9.88 9.88a3 3 0 004.24 4.24M3 3l18 18" />
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit"
                class="w-full py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-semibold text-sm transition">
                Masuk
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-200">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Akun Demo (Seed Data)</p>
            <div class="grid grid-cols-3 gap-2">
                <button type="button" onclick="fillDemo('dokter@sirs.local')"
                    class="px-2.5 py-2 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-medium border border-blue-200 transition">
                    Dokter
                </button>
                <button type="button" onclick="fillDemo('farmasi@sirs.local')"
                    class="px-2.5 py-2 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-medium border border-emerald-200 transition">
                    Farmasi
                </button>
                <button type="button" onclick="fillDemo('pasien1@sirs.local')"
                    class="px-2.5 py-2 rounded-lg bg-violet-50 hover:bg-violet-100 text-violet-700 text-xs font-medium border border-violet-200 transition">
                    Pasien
                </button>
            </div>
            <p class="text-xs text-slate-400 mt-2">Password semua akun demo: <code>password123</code></p>
        </div>

        <p class="mt-6 text-center text-sm text-slate-600">
            Pasien baru?
            <a href="{{ route('register') }}" class="text-teal-600 font-semibold hover:underline">Daftar Akun Pasien</a>
        </p>
    </div>
</div>

<script>
function fillDemo(email) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = 'password123';
}

function togglePassword(inputId, openIconId, closedIconId) {
    const input = document.getElementById(inputId);
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    document.getElementById(openIconId).classList.toggle('hidden', isHidden);
    document.getElementById(closedIconId).classList.toggle('hidden', !isHidden);
}
</script>
@endsection
