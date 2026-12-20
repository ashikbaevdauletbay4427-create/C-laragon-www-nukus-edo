<!DOCTYPE html>
<html lang="uz">
<head>
<form method="POST" action="{{ route('logout') }}">
    @csrf
    <button type="submit" class="bg-red-500 hover:bg-red-600 text-white px-3 py-1.5 rounded text-sm">
        Chiqish
    </button>
</form>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nukus filiali — EDO Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800">
<div class="max-w-6xl mx-auto p-6 space-y-6">
    <header class="bg-white rounded-xl p-5 shadow-sm">
        <h1 class="text-xl font-bold">Nukus filiali — Elektron hujjat aylanishi (MVP)</h1>
        <p class="text-sm text-slate-500">Jismoniy tarbiya va sport bo‘yicha mutaxassislarni qayta tayyorlash va malakasini oshirish markazi</p>
    </header>

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg text-sm">
            {{ session('success') }}
        </div>
    @endif

    <section class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl shadow-sm">
            <div class="text-xs text-slate-500">Jami hujjat</div>
            <div class="text-2xl font-bold">{{ $stats['total'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-sm">
            <div class="text-xs text-slate-500">Kutilmoqda</div>
            <div class="text-2xl font-bold text-amber-600">{{ $stats['pending'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-sm">
            <div class="text-xs text-slate-500">Ijroda</div>
            <div class="text-2xl font-bold text-blue-600">{{ $stats['in_progress'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-sm">
            <div class="text-xs text-slate-500">Tasdiqlangan</div>
            <div class="text-2xl font-bold text-emerald-600">{{ $stats['approved'] }}</div>
        </div>
    </section>

    <section class="bg-white rounded-xl p-5 shadow-sm">
        <h2 class="font-semibold mb-4">Yangi hujjat yuklash</h2>
        <form action="{{ route('documents.store') }}" method="POST" enctype="multipart/form-data" class="grid md:grid-cols-3 gap-4">
            @csrf
            <input type="text" name="title" placeholder="Hujjat mavzusi" required class="border rounded-lg px-3 py-2 text-sm">
            <select name="category" class="border rounded-lg px-3 py-2 text-sm">
                <option value="bildirishnoma">Bildirishnoma</option>
                <option value="buyruq">Buyruq</option>
                <option value="ariza">Ariza</option>
                <option value="xat">Xat</option>
                <option value="hisobot">Hisobot</option>
                <option value="bayonnoma">Bayonnoma</option>
                <option value="ejurnal">E-jurnal</option>
            </select>
            <input type="file" name="file" accept=".pdf,.doc,.docx" required class="border rounded-lg px-3 py-2 text-sm">
            <select name="department_id" class="border rounded-lg px-3 py-2 text-sm">
                <option value="">Bo‘limni tanlang</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                @endforeach
            </select>
            <input type="date" name="deadline" class="border rounded-lg px-3 py-2 text-sm">
            <button type="submit" class="bg-slate-900 text-white rounded-lg px-4 py-2 text-sm font-medium hover:bg-slate-800">
                Yuklash
            </button>
        </form>
    </section>

    <section class="bg-white rounded-xl p-5 shadow-sm overflow-x-auto">
        <h2 class="font-semibold mb-4">Hujjatlar reyestri</h2>
        <table class="w-full text-sm text-left">
            <thead class="border-b text-slate-500">
                <tr>
                    <th class="py-2 pr-3">Raqam</th>
                    <th class="py-2 pr-3">Mavzu</th>
                    <th class="py-2 pr-3">Turi</th>
                    <th class="py-2 pr-3">Holat</th>
                    <th class="py-2 pr-3">Fayl</th>
                    <th class="py-2">Amal</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($documents as $doc)
                    <tr>
                        <td class="py-2.5 pr-3 font-mono">{{ $doc->doc_number }}</td>
                        <td class="py-2.5 pr-3">{{ $doc->title }}</td>
                        <td class="py-2.5 pr-3">{{ $doc->category }}</td>
                        <td class="py-2.5 pr-3">{{ $doc->status }}</td>
                        <td class="py-2.5 pr-3">
                          @if ($doc->file_path)
    <a href="{{ route('documents.file', $doc) }}" target="_blank" class="text-blue-600 underline">Ko‘rish</a>
@else
    <span class="text-slate-400">Yo‘q</span>
@endif
                        </td>
                        <td class="py-2.5">
                            <form action="{{ route('documents.status', $doc) }}" method="POST" class="flex gap-2">
                                @csrf
                                @method('PATCH')
                                <select name="status" class="border rounded px-2 py-1 text-xs">
                                    <option value="kutilmoqda" @selected($doc->status === 'kutilmoqda')>Kutilmoqda</option>
                                    <option value="ijroda" @selected($doc->status === 'ijroda')>Ijroda</option>
                                    <option value="tasdiqlandi" @selected($doc->status === 'tasdiqlandi')>Tasdiqlandi</option>
                                    <option value="rad_etildi" @selected($doc->status === 'rad_etildi')>Rad etildi</option>
                                </select>
                                <button class="bg-slate-200 hover:bg-slate-300 px-2.5 py-1 rounded text-xs">Saqlash</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-6 text-center text-slate-400">Hujjatlar hali yo‘q.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</div>
</body>
</html>