@extends('layouts.app')

@section('title', 'Bo‘limlar va Xodimlar — Nukus EDO')
@section('page_title', 'Bo‘limlar va Xodimlar boshqaruvi')

@section('content')
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        {{-- Yangi bo‘lim yaratish --}}
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <h2 class="font-semibold text-base mb-4">Yangi bo‘lim yaratish</h2>
            <form method="POST" action="{{ route('admin.departments.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Bo‘lim nomi</label>
                    <input type="text" name="name" required
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm"
                           placeholder="Masalan: O‘quv bo‘limi">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Qisqa kodi (ixtiyoriy)</label>
                    <input type="text" name="code"
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm"
                           placeholder="OQUV">
                </div>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg">
                    Bo‘lim qo‘shish
                </button>
            </form>
        </div>

        {{-- Xodimga login va parol yaratish --}}
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <h2 class="font-semibold text-base mb-4">Bo‘limga xodim (login/parol) yaratish</h2>
            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">F.I.Sh.</label>
                        <input type="text" name="name" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Lavozimi</label>
                        <input type="text" name="position" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" placeholder="Mutaxassis">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Email (Login)</label>
                        <input type="email" name="email" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Parol</label>
                        <input type="text" name="password" required minlength="6" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Bo‘lim</label>
                        <select name="department_id" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                            @foreach ($departments as$dept)
                                <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Rol</label>
                        <select name="role" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                            <option value="staff">Xodim (staff)</option>
                            <option value="head">Bo‘lim boshlig‘i (head)</option>
                            <option value="director">Rahbar (director)</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white text-sm px-4 py-2 rounded-lg">
                    Xodim yaratish
                </button>
            </form>
        </div>
    </div>

    {{-- Xodimlar ro‘yxati --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-200 font-semibold text-sm">Xodimlar ro‘yxati</div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-2.5">F.I.Sh.</th>
                        <th class="px-4 py-2.5">Login (Email)</th>
                        <th class="px-4 py-2.5">Bo‘lim</th>
                        <th class="px-4 py-2.5">Rol</th>
                        <th class="px-4 py-2.5 text-right">Amallar</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($users as$u)
                        <tr>
                            <td class="px-4 py-2.5 font-medium">{{ $u->name }}</td>
                            <td class="px-4 py-2.5 text-slate-600">{{ $u->email }}</td>
                            <td class="px-4 py-2.5">{{ $u->department->name ?? '-' }}</td>
                            <td class="px-4 py-2.5">{{ $u->role }}</td>
                            <td class="px-4 py-2.5 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button"
                                            onclick="openEditUser({{ $u->id }})"
                                            class="px-2.5 py-1 text-xs rounded bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100">
                                        Tahrirlash
                                    </button>

                                    @if (auth()->id() !== $u->id)
                                        <form method="POST" action="{{ route('admin.users.destroy', $u) }}"
                                              onsubmit="return confirm('{{ $u->name }} ni o‘chirishni tasdiqlaysizmi?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="px-2.5 py-1 text-xs rounded bg-red-50 text-red-700 border border-red-