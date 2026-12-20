@extends('layouts.app')

@section('title', 'Hujjatlar reyestri — Nukus EDO')
@section('page_title', 'Topshiriqlar / Hujjatlar')

@section('content')
    {{-- Yangi hujjat yuklash kartasi --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 mb-6">
        <h2 class="text-sm font-semibold text-slate-800 mb-4">Yangi hujjat yuklash</h2>
        <form action="{{ route('documents.store') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @csrf
            <input type="text" name="title" placeholder="Hujjat mavzusi" required
                   class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">

            <select name="type" class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                <option value="bildirishnoma">Bildirishnoma</option>
                <option value="buyruq">Buyruq</option>
                <option value="xat">Xat</option>
                <option value="ariza">Ariza</option>
            </select>

            <input type="file" name="file" required
                   class="border border-slate-300 rounded-lg px-3 py-1.5 text-sm file:mr-3 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">

            <select name="department_id" required class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                <option value="">Bo‘limni tanlang</option>
                @foreach ($departments ?? [] as $dept)
                    <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                @endforeach
            </select>

            <input type="date" name="due_at"
                   class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">

            <button type="submit"
                    class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg px-4 py-2 transition">
                + Yuklash
            </button>
        </form>
    </div>

    {{-- Hujjatlar reyestri --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-800">Hujjatlar reyestri</h2>
            <span class="text-xs text-slate-500">Jami: {{ count($documents ?? []) }} ta</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Raqam</th>
                        <th class="px-4 py-3">Mavzu</th>
                        <th class="px-4 py-3">Turi</th>
                        <th class="px-4 py-3">Holat</th>
                        <th class="px-4 py-3">Fayl</th>
                        <th class="px-4 py-3">Amal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($documents as $doc)
                        @php
                            $badge = match($doc->status) {
                                'tasdiqlandi' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'ijroda' => 'bg-blue-50 text-blue-700 border-blue-200',
                                'rad_etildi' => 'bg-red-50 text-red-700 border-red-200',
                                default => 'bg-amber-50 text-amber-700 border-amber-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-medium text-slate-700">{{ $doc->number ?? ('2026/' . $doc->id) }}</td>
                            <td class="px-4 py-3 text-slate-800">{{ $doc->title ?? $doc->subject }}</td>
                            <td class="px-4 py-3 text-slate-600 capitalize">{{ $doc->type }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium border {{ $badge }}">
                                    {{ $doc->status }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                @if ($doc->file_path)
                                    <a href="{{ route('documents.file', $doc) }}" target="_blank"
                                       class="text-blue-600 hover:underline font-medium text-xs">
                                        Ko‘rish
                                    </a>
                                @else
                                    <span class="text-slate-400 text-xs">Yo‘q</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <form action="{{ route('documents.status', $doc) }}" method="POST" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" class="border border-slate-300 rounded-lg px-2 py-1 text-xs">
                                        <option value="kutilmoqda" @selected($doc->status === 'kutilmoqda')>Kutilmoqda</option>
                                        <option value="ijroda" @selected($doc->status === 'ijroda')>Ijroda</option>
                                        <option value="tasdiqlandi" @selected($doc->status === 'tasdiqlandi')>Tasdiqlandi</option>
                                        <option value="rad_etildi" @selected($doc->status === 'rad_etildi')>Rad etildi</option>
                                    </select>
                                    <button type="submit"
                                            class="bg-slate-800 hover:bg-slate-900 text-white text-xs px-3 py-1 rounded-lg">
                                        Saqlash
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-400 text-sm">
                                Hujjat hali yo‘q.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection