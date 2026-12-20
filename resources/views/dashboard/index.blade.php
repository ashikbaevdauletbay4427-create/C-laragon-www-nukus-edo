@extends('layouts.app')

@section('title', 'Bosh sahifa — Nukus EDO')
@section('page_title', 'Ijro nazorati (Kanban)')

@section('content')
    @php
        $sources = $sources ?? [
            'institut' => 'Institut',
            'sport_vazirligi' => 'Sport vazirligi',
            'joqorgi_kenges' => 'Jo‘qorg‘i Kenges',
            'sport_akademiyasi' => 'Sport akademiyasi',
            'tizim_tashkilotlari' => 'Tizim tashkilotlari',
            'boshqa_idorlar' => 'Boshqa vazirlik, idora va tashkilotlar',
            'shaxslar' => 'Yuridik va jismoniy shaxslar',
        ];
        $docTypes = $docTypes ?? [
            'xat' => 'Xat',
            'buyruq' => 'Buyruq',
            'topshiriq' => 'Topshiriq',
            'bildirishnoma' => 'Bildirishnoma',
            'qaror' => 'Qaror',
            'bayonnoma' => 'Bayonnoma',
            'murojaat' => 'Murojaat',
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

    {{-- KPI kartalar --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-2xl font-bold text-slate-900">{{ $stats['total'] ?? 0 }}</div>
            <div class="text-xs text-slate-500 mt-1">Jami topshiriqlar</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-2xl font-bold text-blue-600">{{ $stats['in_progress'] ?? 0 }}</div>
            <div class="text-xs text-slate-500 mt-1">Jarayonda</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-2xl font-bold text-emerald-600">{{ $stats['closed'] ?? 0 }}</div>
            <div class="text-xs text-slate-500 mt-1">Yopildi</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-2xl font-bold text-amber-500">{{ $stats['late_done'] ?? 0 }}</div>
            <div class="text-xs text-slate-500 mt-1">Kechikib bajarildi</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-2xl font-bold text-red-600">{{ $stats['overdue'] ?? 0 }}</div>
            <div class="text-xs text-slate-500 mt-1">Muddati o‘tgan</div>
        </div>
    </div>

    {{-- Manba bo‘yicha filtrlar --}}
    <div class="flex flex-wrap items-center gap-2 mb-3 text-xs">
        <a href="{{ route('dashboard') }}"
           class="px-3.5 py-1.5 rounded-full border font-medium {{ !request('category') && !request('overdue') && !request('doc_type') && !request('execution_type') ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
            Barchasi
        </a>
        @foreach ($sources as $key => $label)
            <a href="{{ route('dashboard', array_filter(['category' => $key, 'doc_type' => request('doc_type'), 'execution_type' => request('execution_type')])) }}"
               class="px-3.5 py-1.5 rounded-full border font-medium {{ request('category') === $key ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                {{ $label }}
            </a>
        @endforeach
        <a href="{{ route('dashboard', ['overdue' => 1]) }}"
           class="px-3.5 py-1.5 rounded-full border font-medium {{ request('overdue') ? 'bg-red-600 text-white border-red-600' : 'bg-red-50 text-red-700 border-red-200 hover:bg-red-100' }}">
            Muddati o‘tgan
        </a>
    </div>

    {{-- Hujjat turi va ijro maqsadi bo‘yicha qo‘shimcha filtrlar --}}
    <div class="flex flex-wrap items-center gap-2 mb-5 text-xs">
        <a href="{{ route('dashboard', array_filter(['category' => request('category'), 'doc_type' => request('doc_type'), 'execution_type' => 'bajarish_uchun'])) }}"
           class="px-3 py-1 rounded-lg border font-medium {{ request('execution_type') === 'bajarish_uchun' ? 'bg-amber-600 text-white border-amber-600' : 'bg-white text-slate-700 border-slate-200' }}">
            Bajarish uchun
        </a>
        <a href="{{ route('dashboard', array_filter(['category' => request('category'), 'doc_type' => request('doc_type'), 'execution_type' => 'malumot_uchun'])) }}"
           class="px-3 py-1 rounded-lg border font-medium {{ request('execution_type') === 'malumot_uchun' ? 'bg-cyan-600 text-white border-cyan-600' : 'bg-white text-slate-700 border-slate-200' }}">
            Ma’lumot uchun
        </a>
        @foreach ($docTypes as $key => $label)
            <a href="{{ route('dashboard', array_filter(['category' => request('category'), 'execution_type' => request('execution_type'), 'doc_type' => $key])) }}"
               class="px-2.5 py-1 rounded-lg border {{ request('doc_type') === $key ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-slate-600 border-slate-200' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- Kanban ustunlari --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 items-start">
        @foreach ($columns as $stageKey => $col)
            @php
                $pill = match($col['color']) {
                    'blue' => 'bg-blue-100 text-blue-700',
                    'purple' => 'bg-purple-100 text-purple-700',
                    'emerald' => 'bg-emerald-100 text-emerald-700',
                    default => 'bg-amber-100 text-amber-700',
                };
            @endphp
            <div class="bg-slate-100/80 rounded-xl border border-slate-200 p-3 min-h-[320px]">
                <div class="flex items-center justify-between mb-3 px-1">
                    <span class="text-sm font-semibold text-slate-800">{{ $col['title'] }}</span>
                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $pill }}">
                        {{ $col['items']->count() }}
                    </span>
                </div>

                <div class="space-y-3">
                    @forelse ($col['items'] as $doc)
                        @php
                            $isClosed = in_array($doc->status, ['bajarildi', 'tasdiqlandi', 'yopilgan'], true) || $doc->kanban_stage === 'yakunlangan';
                            $isInfo = ($doc->execution_type ?? 'bajarish_uchun') === 'malumot_uchun';
                            $due = $doc->deadline ? \Illuminate\Support\Carbon::parse($doc->deadline)->startOfDay() : null;
                            $diff = $due ? now()->startOfDay()->diffInDays($due, false) : null;
                            $isOverdue = !$isClosed && !$isInfo && $diff !== null && $diff < 0;
                            $sourceLabel = $sources[$doc->category] ?? ($doc->category ?? 'Institut');
                            $docTypeLabel = $docTypes[$doc->doc_type ?? 'xat'] ?? ($doc->doc_type ?? 'Xat');
                            $currentStage = $isClosed
                                ? 'yakunlangan'
                                : (in_array($doc->kanban_stage, ['kelib_tushgan', 'qabul_qilingan', 'yuborilgan'], true) ? $doc->kanban_stage : 'kelib_tushgan');
                        @endphp
                        <div class="bg-white rounded-xl border {{ $isOverdue ? 'border-red-300' : 'border-slate-200' }} p-3.5 shadow-sm space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-1.5 text-[11px]">
                                <div class="flex flex-wrap items-center gap-1">
                                    <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 font-semibold">
                                        {{ $sourceLabel }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">
                                        {{ $docTypeLabel }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded font-medium {{ $isInfo ? 'bg-cyan-50 text-cyan-700' : 'bg-amber-50 text-amber-700' }}">
                                        {{ $isInfo ? 'Ma’lumot uchun' : 'Bajarish uchun' }}
                                    </span>
                                </div>
                                <span class="text-slate-400 shrink-0">#{{ $doc->id }}</span>
                            </div>

                            <div class="font-semibold text-sm text-slate-900 leading-snug">
                                {{ $doc->title }}
                            </div>

                            <div class="text-xs text-slate-600 space-y-0.5">
                                <div>Mas’ul: <span class="font-medium text-slate-800">{{ $doc->receiver->name ?? ($doc->sender->name ?? 'Umumiy bo‘lim') }}</span></div>
                                <div>Bo‘lim: <span class="text-slate-700">{{ $doc->department->name ?? '—' }}</span></div>
                                @if ($isInfo && !$due)
                                    <div class="text-cyan-700 font-medium">Muddat: Nazoratsiz (ma’lumot uchun)</div>
                                @elseif ($due)
                                    <div>
                                        Muddat: <span class="font-medium">{{ $due->format('d.m.Y') }}</span>
                                        @if ($isClosed)
                                            <span class="text-emerald-600">· Yopilgan</span>
                                        @elseif ($isOverdue)
                                            <span class="text-red-600 font-semibold">· {{ abs($diff) }} kun kechikkan</span>
                                        @elseif ($diff === 0)
                                            <span class="text-amber-600 font-semibold">· Bugun</span>
                                        @else
                                            <span class="text-slate-500">· {{ $diff }} kun qoldi</span>
                                        @endif
                                    </div>
                                @endif
                                @if ($doc->first_viewed_at)
                                    <div class="text-[11px] text-blue-700">
                                        Ko‘rilgan: {{ $doc->first_viewed_at->format('d.m.Y H:i') }}
                                    </div>
                                @endif
                            </div>

                            {{-- Asosiy fayl va ilovalar --}}
                            <div class="text-xs space-y-1 border-t border-slate-100 pt-2">
                                @if ($doc->file_path)
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('documents.file', $doc) }}" target="_blank"
                                           class="text-blue-600 hover:underline font-medium">Ko‘rish</a>
                                        <span class="text-slate-300">|</span>
                                        <a href="{{ route('documents.download', $doc) }}"
                                           class="text-emerald-700 hover:underline font-medium">Yuklab olish</a>
                                    </div>
                                @endif

                                @if ($doc->incomingAttachments?->count())
                                    <div class="space-y-0.5">
                                        <div class="text-[11px] font-semibold text-slate-600">Kiruvchi ilovalar:</div>
                                        @foreach ($doc->incomingAttachments as $att)
                                            <a href="{{ route('documents.attachments.download', [$doc, $att]) }}"
                                               class="block text-[11px] text-blue-600 hover:underline truncate">
                                                📎 {{ $att->original_name }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endif

                                @if ($doc->responseAttachments?->count())
                                    <div class="space-y-0.5">
                                        <div class="text-[11px] font-semibold text-purple-700">Javob ilovalari:</div>
                                        @foreach ($doc->responseAttachments as $att)
                                            <a href="{{ route('documents.attachments.download', [$doc, $att]) }}"
                                               class="block text-[11px] text-purple-700 hover:underline truncate">
                                                📎 {{ $att->original_name }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            @if ($doc->response_note)
                                <div class="text-[11px] text-purple-900 bg-purple-50 border border-purple-200 rounded-lg px-2.5 py-1.5">
                                    <span class="font-semibold">Javob:</span> {{ $doc->response_note }}
                                </div>
                            @endif

                            @if ($doc->status === 'rad_etildi' && $doc->rejection_reason)
                                <div class="text-[11px] text-red-700 bg-red-50 border border-red-200 rounded-lg px-2.5 py-1.5">
                                    Qaytarilgan sabab: {{ $doc->rejection_reason }}
                                </div>
                            @endif

                            {{-- Qo‘lda bosqich o‘zgartirish --}}
                            <form method="POST" action="{{ route('documents.stage', $doc) }}" class="flex items-center gap-1.5 pt-1">
                                @csrf
                                @method('PATCH')
                                <select name="kanban_stage" class="flex-1 border border-slate-300 rounded-lg px-2 py-1.5 text-xs bg-white">
                                    <option value="kelib_tushgan" @selected($currentStage === 'kelib_tushgan')>Kelib tushgan</option>
                                    <option value="qabul_qilingan" @selected($currentStage === 'qabul_qilingan')>Qabul qilingan</option>
                                    <option value="yuborilgan" @selected($currentStage === 'yuborilgan')>Yuborilgan</option>
                                    @if ($canDecide || $currentStage === 'yakunlangan')
                                        <option value="yakunlangan" @selected($currentStage === 'yakunlangan')>Yakunlangan</option>
                                    @endif
                                </select>
                                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium px-3 py-1.5 rounded-lg">
                                    OK
                                </button>
                            </form>

                            {{-- Tezkor javob va ilova yuborish --}}
                            <details class="border-t border-slate-100 pt-2">
                                <summary class="cursor-pointer text-xs font-medium text-purple-700 hover:underline">
                                    Javob yuborish (ilova bilan)
                                </summary>
                                <form method="POST" action="{{ route('documents.respond', $doc) }}" enctype="multipart/form-data"
                                      class="mt-2 space-y-1.5">
                                    @csrf
                                    <textarea name="response_note" rows="2" required
                                              placeholder="Javob matnini kiriting..."
                                              class="w-full border border-purple-200 rounded-lg px-2 py-1.5 text-xs focus:ring-2 focus:ring-purple-500 outline-none">{{ old('response_note', $doc->response_note) }}</textarea>
                                    <input type="file" name="response_files[]" multiple
                                           class="w-full text-[11px] file:mr-2 file:py-0.5 file:px-2 file:rounded file:border-0 file:bg-purple-50 file:text-purple-700">
                                    <button type="submit"
                                            class="w-full bg-purple-600 hover:bg-purple-700 text-white text-xs font-medium py-1.5 rounded-lg transition">
                                        Javobni yuborish
                                    </button>
                                </form>
                            </details>
                        </div>
                    @empty
                        <div class="py-16 text-center text-xs text-slate-400">
                            Topshiriq yo‘q
                        </div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
@endsection