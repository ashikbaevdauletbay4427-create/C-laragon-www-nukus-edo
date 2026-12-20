@extends('layouts.app')

@section('title', 'Topshiriqlar / Hujjatlar — Nukus EDO')
@section('page_title', 'Topshiriqlar / Hujjatlar')

@section('content')
    @php
        $sourceLabels = [
            'institut' => 'Institut',
            'sport_vazirligi' => 'Sport vazirligi',
            'joqorgi_kenges' => 'Jo‘qorg‘i Kenges',
            'sport_akademiyasi' => 'Sport akademiyasi',
            'tizim_tashkilotlari' => 'Tizim tashkilotlari',
            'boshqa_idorlar' => 'Boshqa vazirlik, idora va tashkilotlar',
            'shaxslar' => 'Yuridik va jismoniy shaxslar',
            // Eski qiymatlar uchun zaxira moslik
            'topshiriq' => 'Institut',
            'bildirishnoma' => 'Tizim tashkilotlari',
            'buyruq' => 'Sport vazirligi',
            'xat' => 'Boshqa vazirlik, idora va tashkilotlar',
        ];
    @endphp

    @if (session('success'))
        <div class="mb-4 px-4 py-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Yangi topshiriq / hujjat yuborish --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 mb-6">
        <h2 class="text-sm font-semibold text-slate-800 mb-4">Yangi topshiriq / hujjat yuborish</h2>
        <form action="{{ route('documents.store') }}" method="POST" enctype="multipart/form-data"
              class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @csrf

            <input type="text" name="title" value="{{ old('title') }}" placeholder="Topshiriq yoki hujjat mavzusi" required
                   class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">

            <select name="category" class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                <option value="institut" @selected(old('category', 'institut') === 'institut')>Institut</option>
                <option value="sport_vazirligi" @selected(old('category') === 'sport_vazirligi')>Sport vazirligi</option>
                <option value="joqorgi_kenges" @selected(old('category') === 'joqorgi_kenges')>Jo‘qorg‘i Kenges</option>
                <option value="sport_akademiyasi" @selected(old('category') === 'sport_akademiyasi')>Sport akademiyasi</option>
                <option value="tizim_tashkilotlari" @selected(old('category') === 'tizim_tashkilotlari')>Tizim tashkilotlari</option>
                <option value="boshqa_idorlar" @selected(old('category') === 'boshqa_idorlar')>Boshqa vazirlik, idora va tashkilotlar</option>
                <option value="shaxslar" @selected(old('category') === 'shaxslar')>Yuridik va jismoniy shaxslar</option>
            </select>

            <input type="file" name="file"
                   class="border border-slate-300 rounded-lg px-3 py-1.5 text-sm file:mr-3 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">

            <select name="department_id" id="deptSelect" required
                    class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                <option value="">Bo‘limni tanlang</option>
                @foreach ($departments as $dept)
                    <option value="{{ $dept->id }}" @selected((string) old('department_id') === (string) $dept->id)>
                        {{ $dept->name }}
                    </option>
                @endforeach
            </select>

            <select name="receiver_id" id="receiverSelect"
                    class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                <option value="">Umumiy bo‘limga yuborilsin</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}" data-dept="{{ $u->department_id }}"
                            @selected((string) old('receiver_id') === (string) $u->id)>
                        {{ $u->name }} ({{ $u->department->name ?? 'Bo‘limsiz' }})
                    </option>
                @endforeach
            </select>

            <div class="flex items-center gap-2">
                <input type="date" name="deadline" value="{{ old('deadline') }}" required min="{{ now()->toDateString() }}"
                       class="flex-1 border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                <button type="submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg px-4 py-2 whitespace-nowrap transition">
                    + Yuborish
                </button>
            </div>

            <div class="md:col-span-3">
                <input type="text" name="description" value="{{ old('description') }}"
                       placeholder="Qo‘shimcha izoh yoki ijro talabi (ixtiyoriy)"
                       class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
        </form>
    </div>

    {{-- Reyestr va tezkor filtrlar --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-semibold text-slate-800">Topshiriqlar reyestri (Jami: {{ $documents->count() }} ta)</h2>
            <div class="flex items-center gap-2 text-xs">
                <a href="{{ route('documents.index') }}"
                   class="px-2.5 py-1 rounded border {{ !request('status') && !request('overdue') ? 'bg-slate-900 text-white border-slate-900' : 'text-slate-600 border-slate-200' }}">
                    Barchasi
                </a>
                <a href="{{ route('documents.index', ['overdue' => 1]) }}"
                   class="px-2.5 py-1 rounded border {{ request('overdue') ? 'bg-red-600 text-white border-red-600' : 'text-red-700 border-red-200 bg-red-50' }}">
                    Muddati o‘tgan
                </a>
                <a href="{{ route('documents.index', ['status' => 'rad_etildi']) }}"
                   class="px-2.5 py-1 rounded border {{ request('status') === 'rad_etildi' ? 'bg-amber-600 text-white border-amber-600' : 'text-amber-700 border-amber-200 bg-amber-50' }}">
                    Qaytarilgan
                </a>
                <a href="{{ route('documents.index', ['status' => 'bajarildi']) }}"
                   class="px-2.5 py-1 rounded border {{ request('status') === 'bajarildi' ? 'bg-emerald-600 text-white border-emerald-600' : 'text-emerald-700 border-emerald-200 bg-emerald-50' }}">
                    Bajarilgan
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Raqam / Manba / Mavzu</th>
                        <th class="px-4 py-3">Kimga</th>
                        <th class="px-4 py-3">Muddat</th>
                        <th class="px-4 py-3">Holat / Sabab</th>
                        <th class="px-4 py-3">Fayl</th>
                        <th class="px-4 py-3">Ijro amali</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($documents as $doc)
                        @php
                            $isDone = in_array($doc->status, ['bajarildi', 'tasdiqlandi'], true);
                            $dueDate = $doc->deadline ? \Illuminate\Support\Carbon::parse($doc->deadline)->startOfDay() : null;
                            $daysLeft = $dueDate ? now()->startOfDay()->diffInDays($dueDate, false) : null;
                            $isOverdue = !$isDone && $daysLeft !== null && $daysLeft < 0;
                            $sourceText = $sourceLabels[$doc->category] ?? ($doc->category ?? 'Institut');

                            $badge = match($doc->status) {
                                'bajarildi', 'tasdiqlandi' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'rad_etildi' => 'bg-red-50 text-red-700 border-red-200',
                                'ijroda' => 'bg-blue-50 text-blue-700 border-blue-200',
                                default => 'bg-amber-50 text-amber-700 border-amber-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70 align-top">
                            <td class="px-4 py-3">
                                <div class="text-xs text-slate-400">
                                    {{ $doc->doc_number ?? ('2026/' . $doc->id) }} •
                                    <span class="text-blue-700 font-medium">{{ $sourceText }}</span>
                                </div>
                                <div class="font-medium text-slate-800">{{ $doc->title }}</div>
                                @if ($doc->description)
                                    <div class="text-xs text-slate-500 mt-0.5">{{ $doc->description }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <div class="font-medium text-slate-700">{{ $doc->department->name ?? 'Bo‘limsiz' }}</div>
                                <div class="text-slate-500">
                                    {{ $doc->receiver?->name ? ('Xodim: ' . $doc->receiver->name) : 'Umumiy bo‘limga' }}
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs whitespace-nowrap">
                                @if ($dueDate)
                                    <div class="font-medium text-slate-800">{{ $dueDate->format('d.m.Y') }}</div>
                                    @if ($isDone)
                                        <span class="text-emerald-600">Yopilgan</span>
                                    @elseif ($isOverdue)
                                        <span class="text-red-600 font-semibold">{{ abs($daysLeft) }} kun kechikkan</span>
                                    @elseif ($daysLeft === 0)
                                        <span class="text-amber-600 font-semibold">Bugun tugaydi</span>
                                    @else
                                        <span class="text-slate-500">{{ $daysLeft }} kun qoldi</span>
                                    @endif
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <span class="px-2.5 py-1 rounded-full font-medium border {{ $badge }}">
                                    {{ $doc->status === 'rad_etildi' ? 'Rad etib qaytarildi' : ($isDone ? 'Bajarildi' : $doc->status) }}
                                </span>
                                @if ($doc->status === 'rad_etildi' && $doc->rejection_reason)
                                    <div class="mt-1.5 text-red-700 bg-red-50 border border-red-100 rounded px-2 py-1 max-w-xs">
                                        Sabab: {{ $doc->rejection_reason }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs">
                                @if ($doc->file_path)
                                    <a href="{{ route('documents.file', $doc) }}" target="_blank"
                                       class="text-blue-600 hover:underline font-medium">Ko‘rish</a>
                                @else
                                    <span class="text-slate-400">Yo‘q</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <form action="{{ route('documents.status', $doc) }}" method="POST" class="space-y-1.5 min-w-[230px]">
                                    @csrf
                                    @method('PATCH')
                                    <div class="flex items-center gap-1.5">
                                        <select name="status" onchange="toggleReason(this)"
                                                class="border border-slate-300 rounded-lg px-2 py-1 text-xs flex-1">
                                            <option value="kutilmoqda" @selected($doc->status === 'kutilmoqda')>Kutilmoqda</option>
                                            <option value="ijroda" @selected($doc->status === 'ijroda')>Ijroda</option>
                                            <option value="bajarildi" @selected(in_array($doc->status, ['bajarildi', 'tasdiqlandi'], true))>Bajarildi</option>
                                            <option value="rad_etildi" @selected($doc->status === 'rad_etildi')>Rad etib qaytarish</option>
                                        </select>
                                        <button type="submit"
                                                class="bg-slate-800 hover:bg-slate-900 text-white text-xs px-2.5 py-1 rounded-lg">
                                            Saqlash
                                        </button>
                                    </div>
                                    <input type="text" name="rejection_reason" value="{{ $doc->rejection_reason }}"
                                           placeholder="Qaytarish sababi..."
                                           class="reason-input w-full border border-red-300 rounded-lg px-2 py-1 text-xs {{ $doc->status === 'rad_etildi' ? '' : 'hidden' }}">
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-400 text-sm">
                                Topshiriq hali yo‘q.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        const deptSelect = document.getElementById('deptSelect');
        const receiverSelect = document.getElementById('receiverSelect');
        const allReceiverOptions = receiverSelect ? Array.from(receiverSelect.options).slice(1) : [];

        deptSelect?.addEventListener('change', () => {
            const deptId = deptSelect.value;
            if (receiverSelect) {
                receiverSelect.value = '';
            }
            allReceiverOptions.forEach(opt => {
                opt.hidden = Boolean(deptId && opt.dataset.dept !== deptId);
            });
        });

        function toggleReason(selectEl) {
            const input = selectEl.closest('form')?.querySelector('.reason-input');
            if (!input) return;
            input.classList.toggle('hidden', selectEl.value !== 'rad_etildi');
        }
    </script>
@endsection