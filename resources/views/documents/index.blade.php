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
        ];
        $docTypeLabels = [ 'xat' => 'Xat', 'buyruq' => 'Buyruq', 'topshiriq' => 'Topshiriq', 'bildirishnoma' => 'Bildirishnoma', 'qaror' => 'Qaror', 'bayonnoma' => 'Bayonnoma', 'murojaat' => 'Murojaat', ];$execTypeLabels = [
            'bajarish_uchun' => 'Bajarish uchun',
            'malumot_uchun' => 'Ma’lumot uchun',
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
              class="grid grid-cols-1 md:grid-cols-4 gap-4">
            @csrf

            <input type="text" name="title" value="{{ old('title') }}" placeholder="Topshiriq yoki hujjat mavzusi" required
                   class="md:col-span-2 border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">

            <select name="category" class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                @foreach ($sourceLabels as $key =>$label)
                    <option value="{{ $key }}" @selected(old('category', 'institut') === $key)>{{$label }}</option>
                @endforeach
            </select>

            <input type="file" name="file"
                   class="border border-slate-300 rounded-lg px-3 py-1.5 text-sm file:mr-3 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">

            <select name="doc_type" class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                @foreach ($docTypeLabels as $key =>$label)
                    <option value="{{ $key }}" @selected(old('doc_type', 'xat') === $key)>{{$label }}</option>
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
                @foreach ($departments as$dept)
                    <option value="{{ $dept->id }}" @selected((string) old('department_id') === (string) $dept->id)>
                        {{ $dept->name }}
                    </option>
                @endforeach
            </select>

            <select name="receiver_id" id="receiverSelect"
                    class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                <option value="">Umumiy bo‘limga yuborilsin</option>
                @foreach ($users as$u)
                    <option value="{{ $u->id }}" data-dept="{{ $u->department_id }}"
                            @selected((string) old('receiver_id') === (string) $u->id)>
                        {{ $u->name }} ({{$u->department->name ?? 'Bo‘limsiz' }})
                    </option>
                @endforeach
            </select>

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
                        <th class="px-4 py-3">Holat / Sabab</th>
                        <th class="px-4 py-3">Fayl</th>
                        <th class="