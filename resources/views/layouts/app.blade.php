<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Nukus EDO')</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex">

    {{-- Chap menyu (Sidebar) --}}
    <aside class="w-64 bg-white border-r border-slate-200 flex flex-col justify-between min-h-screen">
        <div>
            <div class="p-5 border-b border-slate-100">
                <div class="font-bold text-lg text-blue-700">Nukus EDO</div>
                <div class="text-xs text-slate-500">Hujjatlar va ijro nazorati</div>
            </div>

            <nav class="p-3 space-y-1 text-sm">
                <a href="{{ route('dashboard') }}"
                   class="block px-3 py-2.5 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white font-medium' : 'text-slate-700 hover:bg-slate-100' }}">
                    Bosh sahifa
                </a>
                <a href="{{ route('documents.index') }}"
                   class="block px-3 py-2.5 rounded-lg {{ request()->routeIs('documents.*') ? 'bg-blue-600 text-white font-medium' : 'text-slate-700 hover:bg-slate-100' }}">
                    Topshiriqlar / Hujjatlar
                </a>
                @if (auth()->check() && auth()->user()->role === 'admin')
                    <a href="{{ route('admin.users') }}"
                       class="block px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.*') ? 'bg-blue-600 text-white font-medium' : 'text-slate-700 hover:bg-slate-100' }}">
                        Bo‘limlar va Xodimlar
                    </a>
                @endif
            </nav>
        </div>

        {{-- Pastki qism: joriy xodim va Chiqish --}}
        <div class="p-4 border-t border-slate-200">
            @auth
                <div class="text-sm font-semibold text-slate-800">{{ auth()->user()->name }}</div>
                <div class="text-xs text-slate-500 mb-3">
                    {{ auth()->user()->department->name ?? 'Boshqarma' }} · {{ auth()->user()->role ?? 'staff' }}
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="w-full text-left text-sm text-red-600 hover:bg-red-50 px-3 py-2 rounded-lg font-medium">
                        Chiqish
                    </button>
                </form>
            @endauth
        </div>
    </aside>

    {{-- Asosiy kontent --}}
    <div class="flex-1 flex flex-col">
        {{-- Yuqori panel --}}
        <header class="bg-white border-b border-slate-200 px-6 py-3 flex items-center justify-between">
            <h1 class="text-lg font-semibold text-slate-800">@yield('page_title', 'Bosh sahifa')</h1>
            <div class="flex items-center gap-4">
                @auth
                    <div class="text-xs text-slate-600 hidden sm:flex items-center gap-2">
                        <span class="font-medium text-slate-800">{{ auth()->user()->name }}</span>
                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200">
                            {{ auth()->user()->role }}
                        </span>
                    </div>
                @endauth
                <a href="{{ route('documents.index') }}"
                   class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg">
                    + Topshiriq / Hujjat
                </a>
            </div>
        </header>

        {{-- Xabarlar --}}
        <main class="p-6">
            @if (session('success'))
                <div class="mb-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
                    {{ $errors->first() }}
                </div>
            @endif

            @yield('content')
        </main>
    </div>

</body>
</html>