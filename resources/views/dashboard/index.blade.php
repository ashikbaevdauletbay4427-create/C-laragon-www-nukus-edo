@extends('layouts.app')

@section('title', 'Bosh sahifa — Nukus EDO')
@section('page_title', 'Bosh sahifa — Ijro nazorati')

@section('content')
    {{-- 5 ta KPI karta --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-2xl font-bold text-slate-800">{{ $stats['total'] }}</div>
            <div class="text-xs text-slate-500 mt-1">Jami topshiriqlar</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-2xl font-bold text-blue-600">{{ $stats['in_progress'] }}</div>
            <div class="text-xs text-slate-500 mt-1">Jarayonda</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-2xl font-bold text-emerald-600">{{ $stats['closed'] }}</div>
            <div class="text-xs text-slate-500 mt-1">Yopildi</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-2xl font-bold text-amber-500">{{ $stats['late_done'] }}</div>
            <div class="text-xs text-slate-500 mt-1">Kechikib bajarildi</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-2xl font-bold text-red-600">{{ $stats['overdue'] }}</div>
            <div class="text-xs text-slate-500 mt-1">Muddati o‘tgan</div>
        </div>
    </div>

    {{-- Filtrlar --}}
    <div class="flex flex-wrap gap-2 mb-5">
        <a href="{{ route('dashboard') }}"
           class="px-3 py-1.5 rounded-full text-xs font-medium {{ !request('category') ? 'bg-slate-800 text-white' : 'bg-white border text-slate-700' }}">
            Barchasi
        </a>
        <a href="{{ route('dashboard', ['category' => 'rektorat']) }}"
           class="px-3 py-1.5 rounded-full text-xs font-medium {{ request('category') === 'rektorat' ? 'bg-indigo-600 text-white' : 'bg-white border text-slate-700' }}">
            Rektorat
        </a>
        <a href="{{ route('dashboard', ['category' => 'funksional']) }}"
           class="px-3 py-1.5 rounded-full text-xs font-medium {{ request('category') === 'funksional' ? 'bg-blue-600 text-white' : 'bg-white border text-slate-700' }}">
            Funksional
        </a>
        <a href="{{ route('dashboard', ['category' => 'qoshimcha']) }}"
           class="px-3 py-1.5 rounded-full text-xs font-medium {{ request('category') === 'qoshimcha' ? 'bg-emerald-600 text-white' : 'bg-white border text-slate-700' }}">
            Qo‘shimcha
        </a>
    </div>

    {{-- 4 ta Kanban ustun --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
        @foreach ($columns as $key => $col)
            <div class="bg-slate-100 rounded-xl p-3">
                <div class="flex items-center justify-between mb-3 px-1">
                    <span class="font-semibold text-sm text-slate-700">{{ $col['title'] }}</span>
                    <span class="text-xs font-bold bg-white px-2 py-0.5 rounded-full text-slate-600">
                        {{ $col['items']->count() }}
                    </span>
                </div>

                <div class="space-y-3">
                    @forelse ($col['items'] as $doc)
                        <div class="bg-white rounded-lg p-3 shadow-sm border border-slate-200">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-[11px] font-semibold px-2 py-0.5 rounded bg-amber-100 text-amber-800">
                                    {{ strtoupper($doc->priority ?? 'orta') }}
                                </span>
                                <span class="text-[11px] text-slate-400">#{{ $doc->number ?? $doc->id }}</span>
                            </div>

                            <div class="font-medium text-sm text-slate-800 mb-2">
                                {{ $doc->title ?? $doc->subject ?? 'Hujjat' }}
                            </div>

                            <div class="text-xs text-slate-500 space-y-0.5 mb-2">
                                <div>Mas’ul: {{ $doc->assignee->name ?? 'Biriktirilmagan' }}</div>
                                <div>Bo‘lim: {{ $doc->department->name ?? '-' }}</div>
                                @if ($doc->due_at)
                                    <div class="{{ $doc->due_at->isPast() && $doc->kanban_stage !== 'yakunlangan' ? 'text-red-600 font-semibold' : '' }}">
                                        Muddat: {{ $doc->due_at->format('d.m.Y H:i') }}
                                    </div>
                                @endif
                            </div>

                            {{-- Bosqichni o‘zgartirish formasi --}}
                            <form method="POST" action="{{ route('documents.stage', $doc) }}" class="flex gap-1.5 mt-2">
                                @csrf
                                @method('PATCH')
                                <select name="kanban_stage" class="flex-1 text-xs border border-slate-300 rounded px-1.5 py-1">
                                    <option value="kelib_tushgan" @selected($doc->kanban_stage === 'kelib_tushgan')>Kelib tushgan</option>
                                    <option value="qabul_qilingan" @selected($doc->kanban_stage === 'qabul_qilingan')>Qabul qilingan</option>
                                    <option value="yuborilgan" @selected($doc->kanban_stage === 'yuborilgan')>Yuborilgan</option>
                                    <option value="yakunlangan" @selected($doc->kanban_stage === 'yakunlangan')>Yakunlangan</option>
                                </select>
                                <button type="submit" class="text-xs bg-blue-600 text-white px-2 py-1 rounded hover:bg-blue-700">
                                    OK
                                </button>
                            </form>
                        </div>
                    @empty
                        <div class="text-xs text-slate-400 text-center py-6">Topshiriq yo‘q</div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
@endsection