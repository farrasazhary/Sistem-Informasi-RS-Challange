<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SIRS Challange')</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col">
    <nav class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-teal-600 text-white flex items-center justify-center font-bold text-lg">
                    +
                </div>
                <div>
                    <span class="font-bold text-slate-900 tracking-tight">SIRS Challange</span>
                    <span class="hidden sm:inline text-xs text-slate-500 ml-2">Dokter &bull; Farmasi &bull; Pasien</span>
                </div>
            </div>

            @if(session('api_user'))
                @php($navUser = session('api_user'))
                @php($roleColors = [
                    'dokter' => 'bg-blue-100 text-blue-800',
                    'farmasi' => 'bg-emerald-100 text-emerald-800',
                    'pasien' => 'bg-violet-100 text-violet-800',
                ])
                <div class="flex items-center gap-4">
                    <div class="text-right hidden sm:block">
                        <div class="text-sm font-semibold text-slate-900">{{ $navUser['name'] }}</div>
                        <div class="text-xs text-slate-500">{{ $navUser['email'] }}</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold uppercase {{ $roleColors[$navUser['role']] ?? 'bg-slate-100 text-slate-700' }}">
                        {{ $navUser['role'] }}
                    </span>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 text-xs font-medium rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-100 transition">
                            Keluar
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </nav>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @if(session('success'))
            <div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-start gap-2">
                <span class="font-bold">&#10003;</span>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-start gap-2">
                <span class="font-bold">!</span>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
                <div class="font-semibold mb-1">Periksa kembali input Anda:</div>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(!empty($apiError))
            <div class="mb-4 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-sm">
                <strong>Koneksi API:</strong> {{ $apiError }}
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white py-4 text-center text-xs text-slate-500">
        Copyright &copy; {{ date('Y') }} Muhamad Farras Azhary
    </footer>
</body>
</html>
