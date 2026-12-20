<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public const SOURCES = [
        'institut' => 'Institut',
        'sport_vazirligi' => 'Sport vazirligi',
        'joqorgi_kenges' => 'Jo‘qorg‘i Kenges',
        'sport_akademiyasi' => 'Sport akademiyasi',
        'tizim_tashkilotlari' => 'Tizim tashkilotlari',
        'boshqa_idorlar' => 'Boshqa vazirlik, idora va tashkilotlar',
        'shaxslar' => 'Yuridik va jismoniy shaxslar',
    ];

    public function index(Request $request)
    {
        $query = Document::with(['department', 'receiver', 'sender']);

        $user = auth()->user();
        if ($user && !in_array($user->role, ['admin', 'director'], true)) {
            $query->where(function ($q) use ($user) {
                $q->where('receiver_id', $user->id)
                    ->orWhere('department_id', $user->department_id);
            });
        }

        if ($request->filled('category')) {
            $category = $request->string('category')->toString();
            if (array_key_exists($category, self::SOURCES)) {
                $query->where('category', $category);
            }
        }

        if ($request->boolean('overdue')) {
            $query->whereNotNull('deadline')
                ->whereDate('deadline', '<', now()->toDateString())
                ->whereNotIn('status', ['bajarildi', 'tasdiqlandi', 'yopilgan'])
                ->where('kanban_stage', '!=', 'yakunlangan');
        }

        $documents = $query->latest()->get();

        $closedStatuses = ['bajarildi', 'tasdiqlandi', 'yopilgan'];

        $lateDone = $documents->filter(function ($d) use ($closedStatuses) {
            $isClosed = in_array($d->status, $closedStatuses, true) || $d->kanban_stage === 'yakunlangan';
            if (!$isClosed || !$d->deadline) {
                return false;
            }
            $doneAt = $d->completed_at ?? $d->updated_at;
            return $doneAt && $doneAt->startOfDay()->gt($d->deadline->copy()->startOfDay());
        })->count();

        $overdue = $documents->filter(function ($d) use ($closedStatuses) {
            $isClosed = in_array($d->status, $closedStatuses, true) || $d->kanban_stage === 'yakunlangan';
            return !$isClosed && $d->deadline && $d->deadline->copy()->startOfDay()->lt(now()->startOfDay());
        })->count();

        $stats = [
            'total' => $documents->count(),
            'in_progress' => $documents->whereNotIn('status', array_merge($closedStatuses, ['rad_etildi']))->count(),
            'closed' => $documents->whereIn('status', $closedStatuses)->count(),
            'late_done' => $lateDone,
            'overdue' => $overdue,
        ];

        $columns = [
            'kelib_tushgan' => [
                'title' => 'Kelib tushgan',
                'color' => 'amber',
                'items' => $documents->filter(fn ($d) => ($d->kanban_stage ?: 'kelib_tushgan') === 'kelib_tushgan'),
            ],
            'qabul_qilingan' => [
                'title' => 'Qabul qilingan',
                'color' => 'blue',
                'items' => $documents->filter(fn ($d) => $d->kanban_stage === 'qabul_qilingan'),
            ],
            'yuborilgan' => [
                'title' => 'Yuborilgan',
                'color' => 'purple',
                'items' => $documents->filter(fn ($d) => $d->kanban_stage === 'yuborilgan'),
            ],
            'yakunlangan' => [
                'title' => 'Yakunlangan',
                'color' => 'emerald',
                'items' => $documents->filter(fn ($d) => $d->kanban_stage === 'yakunlangan'),
            ],
        ];

        $departments = Department::orderBy('name')->get();
        $sources = self::SOURCES;

        return view('dashboard.index', compact('stats', 'columns', 'departments', 'sources'));
    }

    public function moveStage(Request $request, Document $document)
    {
        $data = $request->validate([
            'kanban_stage' => 'required|in:kelib_tushgan,qabul_qilingan,yuborilgan,yakunlangan',
        ]);

        $stage = $data['kanban_stage'];

        $payload = [
            'kanban_stage' => $stage,
            'status' => match ($stage) {
                'yakunlangan' => 'bajarildi',
                'kelib_tushgan' => 'kutilmoqda',
                default => 'ijroda',
            },
        ];

        if (Schema::hasColumn('documents', 'completed_at')) {
            $payload['completed_at'] = $stage === 'yakunlangan' ? now() : null;
        }

        $document->forceFill($payload)->save();

        if (method_exists($document, 'logs')) {
            $document->logs()->create([
                'user_id' => auth()->id(),
                'action' => 'stage_moved',
                'note' => 'Kanban bosqichi o‘zgartirildi: ' . $stage,
            ]);
        }

        return redirect()->route('dashboard')->with('success', 'Hujjat bosqichi yangilandi.');
    }
}