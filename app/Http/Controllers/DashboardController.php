<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Document;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $query = Document::with(['department', 'receiver', 'sender']);

        // Xodim faqat o'z bo'limi yoki o'ziga biriktirilgan hujjatlarni ko'radi; admin/director barchasini
        $user = auth()->user();
        if ($user && !in_array($user->role, ['admin', 'director'], true)) {
            $query->where(function ($q) use ($user) {
                $q->where('receiver_id', $user->id)
                    ->orWhere('department_id', $user->department_id);
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->string('category')->toString());
        }

        $documents = $query->latest()->get();

        $stats = [
            'total' => $documents->count(),
            'in_progress' => $documents->where('status', 'ijroda')->count(),
            'closed' => $documents->whereIn('status', ['bajarildi', 'tasdiqlandi', 'yopilgan'])->count(),
            'late_done' => 0,
            'overdue' => $documents->filter(
                fn ($d) => $d->deadline
                    && $d->deadline->isPast()
                    && !in_array($d->status, ['bajarildi', 'tasdiqlandi', 'yopilgan'], true)
                    && $d->kanban_stage !== 'yakunlangan'
            )->count(),
        ];

        $columns = [
            'kelib_tushgan' => ['title' => 'Kelib tushgan', 'color' => 'amber', 'items' => $documents->where('kanban_stage', 'kelib_tushgan')],
            'qabul_qilingan' => ['title' => 'Qabul qilingan', 'color' => 'blue', 'items' => $documents->where('kanban_stage', 'qabul_qilingan')],
            'yuborilgan' => ['title' => 'Yuborilgan', 'color' => 'purple', 'items' => $documents->where('kanban_stage', 'yuborilgan')],
            'yakunlangan' => ['title' => 'Yakunlangan', 'color' => 'emerald', 'items' => $documents->where('kanban_stage', 'yakunlangan')],
        ];

        $departments = Department::orderBy('name')->get();

        return view('dashboard.index', compact('stats', 'columns', 'departments'));
    }

    public function moveStage(Request $request, Document $document)
    {
        $data = $request->validate([
            'kanban_stage' => 'required|in:kelib_tushgan,qabul_qilingan,yuborilgan,yakunlangan',
        ]);

        $document->update([
            'kanban_stage' => $data['kanban_stage'],
            'status' => $data['kanban_stage'] === 'yakunlangan' ? 'bajarildi' : 'ijroda',
            'completed_at' => $data['kanban_stage'] === 'yakunlangan' ? now() : null,
        ]);

        if (method_exists($document, 'logs')) {
            $document->logs()->create([
                'user_id' => auth()->id(),
                'action' => 'stage_moved',
                'note' => 'Kanban bosqichi o‘zgartirildi: ' . $data['kanban_stage'],
            ]);
        }

        return back()->with('success', 'Hujjat bosqichi yangilandi.');
    }
}