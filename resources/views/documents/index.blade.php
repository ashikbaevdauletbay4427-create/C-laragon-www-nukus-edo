@extends('layouts.app')

@section('title', 'Topshiriqlar / Hujjatlar — Nukus EDO')
@section('page_title', 'Topshiriqlar / Hujjatlar')

@section('content')
    @php
        $sourceLabels = $sourceLabels ?? [
            'institut' => 'Institut',
            'sport_vazirligi' => 'Sport vazirligi',
            'joqorgi_kenges' => 'Jo‘qorg‘i Kenges',
            'sport_akademiyasi' => 'Sport akademiyasi',
            'tizim_tashkilotlari' => 'Tizim tashkilotlari',
            'boshqa_idorlar' => 'Boshqa vazirlik, idora va tashkilotlar',
            'shaxslar' => 'Yuridik va jismoniy shaxslar',
        ];
        $docTypeLabels = $docTypeLabels ?? [
            'xat' => 'Xat',
            'buyruq' => 'Buyruq',
            'topshiriq' => 'Topshiriq',
            'bildirishnoma' => 'Bildirishnoma',
            'qaror' => 'Qaror',
            'bayonnoma' => 'Bayonnoma',
            'murojaat' => 'Murojaat',
        ];
        $execTypeLabels = [
            'bajarish_uchun' => 'Bajarish uchun',
            'malumot_uchun' => 'Ma’lumot uchun',
        ];
        $canDecide = auth()->user()?->canDecideDocumentExecution() ?? false;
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
              class="grid grid-cols-1 md:grid-cols-4 gap-4">
            @csrf

            <input type="text" name="title" value="{{ old('title') }}" placeholder="Topshiriq yoki hujjat mavzusi" required
                   class="md:col-span-2 border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">

            <select name="category" class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                @foreach ($sourceLabels as $key => $label)
                    <option value="{{ $key }}" @selected(old('category', 'institut') === $key)>{{ $label }}</option>
                @endforeach
            </select>

            <div>
                <label class="block text-[11px] text-slate-500 mb-1">Asosiy fayl (ixtiyoriy)</label>
                <input type="file" name="file"
                       class="w-full border border-slate-300 rounded-lg px-3 py-1.5 text-sm file:mr-3 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
            </div>

            <select name="doc_type" class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                @foreach ($docTypeLabels as $key => $label)
                    <option value="{{ $key }}" @selected(old('doc_type', 'xat') === $key)>{{ $label }}</option>
                @endforeach
            </select>

            <select name="execution_type" id="execTypeSelect"
                    class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                <option value="bajarish_uchun" @selected(old('execution_type', 'bajarish_uchun') === 'bajarish_uchun')>Bajarish uchun (Nazoratda)</option>
                <option value="malumot_uchun" @selected(old('execution_type') === 'malumot_uchun')>Ma’lumot uchun</option>
            </select>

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

            <div class="md:col-span-2">
                <label class="block text-[11px] text-slate-500 mb-1">Xat ilovalari (bir nechta fayl tanlash mumkin)</label>
                <input type="file" name="attachments[]" multiple
                       class="w-full border border-slate-300 rounded-lg px-3 py-1.5 text-sm file:mr-3 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
            </div>

            <input type="text" name="description" value="{{ old('description') }}"
                   placeholder="Qo‘shimcha izoh yoki ijro talabi (ixtiyoriy)"
                   class="md:col-span-2 border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">

            <div class="md:col-span-2 flex items-center gap-2">
                <input type="date" name="deadline" id="deadlineInput" value="{{ old('deadline') }}" required min="{{ now()->toDateString() }}"
                       class="flex-1 border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                <button type="submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg px-5 py-2 whitespace-nowrap transition">
                    + Yuborish
                </button>
            </div>
        </form>
    </div>

    {{-- Reyestr va tezkor filtrlar --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-semibold text-slate-800">Topshiriqlar reyestri (Jami: {{ $documents->count() }} ta)</h2>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <a href="{{ route('documents.index') }}"
                   class="px-2.5 py-1 rounded border {{ !request('status') && !request('overdue') && !request('execution_type') ? 'bg-slate-900 text-white border-slate-900' : 'text-slate-600 border-slate-200' }}">
                    Barchasi
                </a>
                <a href="{{ route('documents.index', ['execution_type' => 'bajarish_uchun']) }}"
                   class="px-2.5 py-1 rounded border {{ request('execution_type') === 'bajarish_uchun' ? 'bg-blue-600 text-white border-blue-600' : 'text-blue-700 border-blue-200 bg-blue-50' }}">
                    Bajarish uchun
                </a>
                <a href="{{ route('documents.index', ['execution_type' => 'malumot_uchun']) }}"
                   class="px-2.5 py-1 rounded border {{ request('execution_type') === 'malumot_uchun' ? 'bg-cyan-600 text-white border-cyan-600' : 'text-cyan-700 border-cyan-200 bg-cyan-50' }}">
                    Ma’lumot uchun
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
                        <th class="px-4 py-3">Raqam / Manba / Tur / Mavzu</th>
                        <th class="px-4 py-3">Kimga</th>
                        <th class="px-4 py-3">Muddat</th>
                        <th class="px-4 py-3">Holat / Javob</th>
                        <th class="px-4 py-3">Fayl va ilovalar</th>
                        <th class="px-4 py-3">Ijro va javob yuborish</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($documents as $doc)
                        @php
                            $isDone = in_array($doc->status, ['bajarildi', 'tasdiqlandi', 'yopilgan'], true);
                            $isInfo = ($doc->execution_type ?? 'bajarish_uchun') === 'malumot_uchun';
                            $dueDate = $doc->deadline ? \Illuminate\Support\Carbon::parse($doc->deadline)->startOfDay() : null;
                            $daysLeft = $dueDate ? now()->startOfDay()->diffInDays($dueDate, false) : null;
                            $isOverdue = !$isDone && !$isInfo && $daysLeft !== null && $daysLeft < 0;

                            $badge = match($doc->status) {
                                'bajarildi', 'tasdiqlandi', 'yopilgan' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'rad_etildi' => 'bg-red-50 text-red-700 border-red-200',
                                'ijroda' => 'bg-blue-50 text-blue-700 border-blue-200',
                                default => 'bg-amber-50 text-amber-700 border-amber-200',
                            };

                            $stageLabel = match($doc->kanban_stage) {
                                'qabul_qilingan' => 'Qabul qilingan',
                                'yuborilgan' => 'Yuborilgan',
                                'yakunlangan' => 'Yakunlangan',
                                default => 'Kelib tushgan',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70 align-top">
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-1.5 text-[11px] mb-1">
                                    <span class="text-slate-400">{{ $doc->doc_number ?? ('2026/' . $doc->id) }}</span>
                                    <span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 font-medium">
                                        {{ $sourceLabels[$doc->category] ?? ($doc->category ?? 'Institut') }}
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">
                                        {{ $docTypeLabels[$doc->doc_type ?? 'xat'] ?? ($doc->doc_type ?? 'Xat') }}
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded font-medium {{ $isInfo ? 'bg-cyan-50 text-cyan-700 border border-cyan-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                        {{ $execTypeLabels[$doc->execution_type ?? 'bajarish_uchun'] ?? 'Bajarish uchun' }}
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded bg-purple-50 text-purple-700 font-medium">
                                        {{ $stageLabel }}
                                    </span>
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
                                @if ($isInfo && !$dueDate)
                                    <span class="text-cyan-700 font-medium">Nazoratsiz</span>
                                @elseif ($dueDate)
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
                            <td class="px-4 py-3 text-xs max-w-xs">
                                <span class="px-2.5 py-1 rounded-full font-medium border {{ $badge }}">
                                    {{ $doc->status === 'rad_etildi' ? 'Rad etib qaytarildi' : ($isDone ? 'Bajarildi' : $doc->status) }}
                                </span>
                                @if ($doc->first_viewed_at)
                                    <div class="mt-1 text-[11px] text-slate-500">
                                        Ko‘rilgan: {{ $doc->first_viewed_at->format('d.m.Y H:i') }}
                                    </div>
                                @endif
                                @if ($doc->status === 'rad_etildi' && $doc->rejection_reason)
                                    <div class="mt-1.5 text-red-700 bg-red-50 border border-red-100 rounded px-2 py-1">
                                        Sabab: {{ $doc->rejection_reason }}
                                    </div>
                                @endif
                                @if ($doc->response_note)
                                    <div class="mt-1.5 text-purple-900 bg-purple-50 border border-purple-200 rounded px-2 py-1">
                                        <span class="font-semibold">Javob:</span> {{ $doc->response_note }}
                                        @if ($doc->responded_at)
                                            <div class="text-[10px] text-purple-600 mt-0.5">
                                                {{ $doc->responded_at->format('d.m.Y H:i') }}
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs space-y-1.5">
                                @if ($doc->file_path)
                                    <div class="flex items-center gap-2 whitespace-nowrap">
                                        <a href="{{ route('documents.file', $doc) }}" target="_blank"
                                           class="text-blue-600 hover:underline font-medium">Ko‘rish</a>
                                        <span class="text-slate-300">|</span>
                                        <a href="{{ route('documents.download', $doc) }}"
                                           class="text-emerald-700 hover:underline font-medium">Yuklab olish</a>
                                    </div>
                                @else
                                    <span class="text-slate-400">Asosiy fayl yo‘q</span>
                                @endif

                                @if ($doc->incomingAttachments?->count())
                                    <div class="pt-1 border-t border-slate-100 space-y-0.5">
                                        <div class="text-[11px] font-semibold text-slate-600">Kiruvchi ilovalar:</div>
                                        @foreach ($doc->incomingAttachments as $att)
                                            <a href="{{ route('documents.attachments.download', [$doc, $att]) }}"
                                               class="block text-blue-600 hover:underline truncate max-w-[190px]">
                                                📎 {{ $att->original_name }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endif

                                @if ($doc->responseAttachments?->count())
                                    <div class="pt-1 border-t border-slate-100 space-y-0.5">
                                        <div class="text-[11px] font-semibold text-purple-700">Javob ilovalari:</div>
                                        @foreach ($doc->responseAttachments as $att)
                                            <a href="{{ route('documents.attachments.download', [$doc, $att]) }}"
                                               class="block text-purple-700 hover:underline truncate max-w-[190px]">
                                                📎 {{ $att->original_name }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 space-y-2 min-w-[260px]">
                                @if ($canDecide)
                                    <form action="{{ route('documents.status', $doc) }}" method="POST" class="space-y-1.5">
                                        @csrf
                                        @method('PATCH')
                                        <div class="flex items-center gap-1.5">
                                            <select name="status" onchange="toggleReason(this)"
                                                    class="border border-slate-300 rounded-lg px-2 py-1 text-xs flex-1">
                                                <option value="kutilmoqda" @selected($doc->status === 'kutilmoqda')>Kutilmoqda</option>
                                                <option value="ijroda" @selected($doc->status === 'ijroda')>Ijroda</option>
                                                <option value="bajarildi" @selected(in_array($doc->status, ['bajarildi', 'tasdiqlandi', 'yopilgan'], true))>Bajarildi</option>
                                                <option value="rad_etildi" @selected($doc->status === 'rad_etildi')>Rad etib qaytarish</option>
                                            </select>
                                            <button type="submit"
                                                    class="bg-slate-800 hover:bg-slate-900 text-white text-xs px-2.5 py-1 rounded-lg">
                                                Qaror
                                            </button>
                                        </div>
                                        <input type="text" name="rejection_reason" value="{{ $doc->rejection_reason }}"
                                               placeholder="Qaytarish sababi..."
                                               class="reason-input w-full border border-red-300 rounded-lg px-2 py-1 text-xs {{ $doc->status === 'rad_etildi' ? '' : 'hidden' }}">
                                    </form>
                                @else
                                    <div class="text-[11px] text-slate-500 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5">
                                        Bajarilganligini direktor / o‘rinbosar hal qiladi
                                    </div>
                                @endif

                                <form action="{{ route('documents.respond', $doc) }}" method="POST" enctype="multipart/form-data"
                                      class="border-t border-slate-200 pt-2 space-y-1.5">
                                    @csrf
                                    <textarea name="response_note" rows="2" required
                                              placeholder="Javob matnini kiriting..."
                                              class="w-full border border-purple-200 rounded-lg px-2 py-1 text-xs focus:ring-2 focus:ring-purple-500 outline-none">{{ old('response_note', $doc->response_note) }}</textarea>
                                    <input type="file" name="response_files[]" multiple
                                           class="w-full text-[11px] file:mr-2 file:py-0.5 file:px-2 file:rounded file:border-0 file:bg-purple-50 file:text-purple-700">
                                    <button type="submit"
                                            class="w-full bg-purple-600 hover:bg-purple-700 text-white text-xs font-medium py-1.5 rounded-lg transition">
                                        Javob yuborish (Yuborilgan)
                                    </button>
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
        const execTypeSelect = document.getElementById('execTypeSelect');
        const deadlineInput = document.getElementById('deadlineInput');
        const allReceiverOptions = receiverSelect ? Array.from(receiverSelect.options).slice(1) : [];

        function filterReceiversByDept() {
            const deptId = deptSelect?.value || '';
            allReceiverOptions.forEach(opt => {
                const matches = !deptId || opt.dataset.dept === deptId;
                opt.hidden = !matches;
                if (!matches && receiverSelect && receiverSelect.value === opt.value) {
                    receiverSelect.value = '';
                }
            });
        }

        deptSelect?.addEventListener('change', filterReceiversByDept);
        filterReceiversByDept();

        function syncDeadlineRequirement() {
            if (!execTypeSelect || !deadlineInput) return;
            const isInfo = execTypeSelect.value === 'malumot_uchun';
            deadlineInput.required = !isInfo;
            deadlineInput.placeholder = isInfo ? 'Muddat (ixtiyoriy)' : '';
        }
        execTypeSelect?.addEventListener('change', syncDeadlineRequirement);
        syncDeadlineRequirement();

        function toggleReason(selectEl) {
            const input = selectEl.closest('form')?.querySelector('.reason-input');
            if (!input) return;
            input.classList.toggle('hidden', selectEl.value !== 'rad_etildi');
        }
    </script>
@endsection