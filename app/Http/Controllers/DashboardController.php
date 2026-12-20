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

    public const DOC_TYPES = [
        'xat' => 'Xat',
        'buyruq' => 'Buyruq',
        'topshiriq' => 'Topshiriq',
        'bildirishnoma' => 'Bildirishnoma',
        'qaror' => 'Qaror',
        'bayonnoma' => 'Bayonnoma',
        'murojaat' => 'Murojaat',
    ];

    public function index(Request $request)
    {
        $query = Document::with([
            'department',
            'receiver',
            'sender',
            'incomingAttachments',
            'responseAttachments',
        ]);

        $user = auth()->user();
        $isGlobalViewer = $user && $user->hasGlobalDocumentAccess();

        $allowedDeptIds = [];
        if ($user && !$isGlobalViewer) {
            $managedDeptIds = Schema::hasColumn('departments', 'head_id')
                ? Department::where('head_id', $user->id)->pluck('id')->all()
                : [];

            $allowedDeptIds = array_values(array_unique(array_filter(array_merge(
                [$user->department_id],
                $managedDeptIds
            ))));

            $query->where(function ($q) use ($user, $allowedDeptIds) {
                $q->where('receiver_id', $user->id)
                    ->orWhere('sender_id', $user->id);

                if ($user->isUnitHead() && !empty($allowedDeptIds)) {
                    $q->orWhereIn('department_id', $allowedDeptIds);
                }
            });
        }

        if ($request->filled('category')) {
            $category = $request->string('category')->toString();
            if (array_key_exists($category, self::SOURCES)) {
                $query->where('category', $category);
            }
        }

        if ($request->filled('doc_type')) {
            $docType = $request->string('doc_type')->toString();
            if (array_key_exists($docType, self::DOC_TYPES)) {
                $query->where('doc_type', $docType);
            }
        }

        if ($request->filled('execution_type')) {
            $execType = $request->string('execution_type')->toString();
            if (in_array($execType, ['bajarish_uchun', 'malumot_uchun'], true)) {
                $query->where('execution_type', $execType);
            }
        }

        if ($request->boolean('overdue')) {
            $query->where('execution_type', '!=', 'malumot_uchun')
                ->whereNotNull('deadline')
                ->whereDate('deadline', '<', now()->toDateString())
                ->whereNotIn('status', ['bajarildi', 'tasdiqlandi', 'yopilgan'])
                ->where('kanban_stage', '!=', 'yakunlangan');
        }

        $documents = $query->latest()->get();

        $closedStatuses = ['bajarildi', 'tasdiqlandi', 'yopilgan'];

        $lateDone = $documents->filter(function ($d) use ($closedStatuses) {
            if (($d->execution_type ?? 'bajarish_uchun') === 'malumot_uchun') {
                return false;
            }
            $isClosed = in_array($d->status, $closedStatuses, true) || $d->kanban_stage === 'yakunlangan';
            if (!$isClosed || !$d->deadline) {
                return false;
            }
            $doneAt = $d->completed_at ?? $d->updated_at;
            return $doneAt && $doneAt->startOfDay()->gt($d->deadline->copy()->startOfDay());
        })->count();

        $overdue = $documents->filter(function ($d) use ($closedStatuses) {
            if (($d->execution_type ?? 'bajarish_uchun') === 'malumot_uchun') {
                return false;
            }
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

        $resolveStage = function ($doc) use ($closedStatuses) {
            if ($doc->kanban_stage === 'yakunlangan' || in_array($doc->status, $closedStatuses, true)) {
                return 'yakunlangan';
            }

            return in_array($doc->kanban_stage, ['kelib_tushgan', 'qabul_qilingan', 'yuborilgan'], true)
                ? $doc->kanban_stage
                : 'kelib_tushgan';
        };

        $columns = [
            'kelib_tushgan' => [
                'title' => 'Kelib tushgan',
                'color' => 'amber',
                'items' => $documents->filter(fn ($d) => $resolveStage($d) === 'kelib_tushgan'),
            ],
            'qabul_qilingan' => [
                'title' => 'Qabul qilingan',
                'color' => 'blue',
                'items' => $documents->filter(fn ($d) => $resolveStage($d) === 'qabul_qilingan'),
            ],
            'yuborilgan' => [
                'title' => 'Yuborilgan',
                'color' => 'purple',
                'items' => $documents->filter(fn ($d) => $resolveStage($d) === 'yuborilgan'),
            ],
            'yakunlangan' => [
                'title' => 'Yakunlangan',
                'color' => 'emerald',
                'items' => $documents->filter(fn ($d) => $resolveStage($d) === 'yakunlangan'),
            ],
        ];

        $departments = $isGlobalViewer
            ? Department::orderBy('name')->get()
            : Department::whereIn('id', $allowedDeptIds)->orderBy('name')->get();

        $sources = self::SOURCES;
        $docTypes = self::DOC_TYPES;

        return view('dashboard.index', compact('stats', 'columns', 'departments', 'sources', 'docTypes'));
    }

    public function moveStage(Request $request, Document $document)
    {
        $user = $request->user();
        abort_unless($user, 401);

        $isGlobalViewer = $user->hasGlobalDocumentAccess();
        $managedDeptIds = Schema::hasColumn('departments', 'head_id')
            ? Department::where('head_id', $user->id)->pluck('id')->all()
            : [];

        $allowedDeptIds = array_values(array_unique(array_filter(array_merge(
            [$user->department_id],
            $managedDeptIds
        ))));

        $canAccess = $isGlobalViewer
            || (int) $document->receiver_id === (int) $user->id
            || (int) $document->sender_id === (int) $user->id
            || ($user->isUnitHead() && in_array((int) $document->department_id, array_map('intval', $allowedDeptIds), true));

        abort_unless($canAccess, 403);

        $data = $request->validate([
            'kanban_stage' => 'required|in:kelib_tushgan,qabul_qilingan,yuborilgan,yakunlangan',
        ]);

        $stage = $data['kanban_stage'];

        $canDecide = method_exists($user, 'canDecideDocumentExecution')
            && $user->canDecideDocumentExecution();

        if ($stage === 'yakunlangan' && !$canDecide) {
            abort(403, 'Hujjatni yakunlangan deb faqat direktor yoki direktor o‘rinbosari belgilaydi.');
        }

        $closedStatuses = ['bajarildi', 'tasdiqlandi', 'yopilgan'];
        $wasClosed = in_array($document->status, $closedStatuses, true) || $document->kanban_stage === 'yakunlangan';

        $payload = [
            'kanban_stage' => $stage,
            'status' => match ($stage) {
                'yakunlangan' => 'bajarildi',
                'kelib_tushgan' => 'kutilmoqda',
                default => ($wasClosed && !$canDecide) ? $document->status : 'ijroda',
            },
        ];

        if ($stage === 'yakunlangan') {
            $payload['kanban_stage'] = 'yakunlangan';
            if (Schema::hasColumn('documents', 'completed_at')) {
                $payload['completed_at'] = $document->completed_at ?? now();
            }
        } elseif ($wasClosed && !$canDecide) {
            $payload['kanban_stage'] = 'yakunlangan';
        } elseif (Schema::hasColumn('documents', 'completed_at')) {
            $payload['completed_at'] = null;
        }

        $document->forceFill($payload)->save();

        if (method_exists($document, 'logs')) {
            $document->logs()->create([
                'user_id' => $user->id,
                'action' => 'stage_moved',
                'note' => 'Kanban bosqichi o‘zgartirildi: ' . $payload['kanban_stage'],
            ]);
        }

        return redirect()->route('dashboard')->with('success', 'Hujjat bosqichi yangilandi.');
    }
}