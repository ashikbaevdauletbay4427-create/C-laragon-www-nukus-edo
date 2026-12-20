<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Document;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $query = Document::with(['department', 'sender', 'receiver']);

        $user = auth()->user();
        $isGlobalViewer = $user && in_array($user->role, ['admin', 'director'], true);

        if ($user && !$isGlobalViewer) {
            $allowedDeptIds = $this->allowedDepartmentIds($user);

            $query->where(function ($q) use ($user, $allowedDeptIds) {
                $q->where('receiver_id', $user->id)
                    ->orWhere('sender_id', $user->id);

                if (!empty($allowedDeptIds)) {
                    $q->orWhereIn('department_id', $allowedDeptIds);
                }
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('doc_type')) {
            $query->where('doc_type', $request->string('doc_type')->toString());
        }

        if ($request->filled('execution_type')) {
            $query->where('execution_type', $request->string('execution_type')->toString());
        }

        if ($request->boolean('overdue')) {
            $query->where('execution_type', '!=', 'malumot_uchun')
                ->whereNotNull('deadline')
                ->whereDate('deadline', '<', now()->toDateString())
                ->whereNotIn('status', ['bajarildi', 'tasdiqlandi', 'yopilgan']);
        }

        $documents = $query->latest()->get();

        $departments = $isGlobalViewer
            ? Department::orderBy('name')->get()
            : Department::whereIn('id', $this->allowedDepartmentIds($user))->orderBy('name')->get();

        $users = User::with('department')->orderBy('name')->get();

        return view('documents.index', compact('documents', 'departments', 'users'));
    }

    public function store(Request $request)
    {
        $isInfoOnly = $request->input('execution_type') === 'malumot_uchun';

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'doc_type' => 'required|in:xat,buyruq,topshiriq,bildirishnoma,qaror,bayonnoma,murojaat',
            'execution_type' => 'required|in:bajarish_uchun,malumot_uchun',
            'department_id' => 'required|exists:departments,id',
            'receiver_id' => 'nullable|exists:users,id',
            'deadline' => $isInfoOnly ? 'nullable|date' : 'required|date',
            'description' => 'nullable|string',
            'file' => 'nullable|file|max:10240',
        ]);

        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('documents', 'public');
        }

        $seq = (Document::max('id') ?? 0) + 1;
        $docNumber = now()->format('Y/m') . '-' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);

        $document = Document::create([
            'doc_number' => $docNumber,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'category' => $data['category'],
            'doc_type' => $data['doc_type'],
            'execution_type' => $data['execution_type'],
            'file_path' => $filePath,
            'sender_id' => auth()->id(),
            'receiver_id' => $data['receiver_id'] ?? null,
            'department_id' => $data['department_id'],
            'status' => $isInfoOnly ? 'tasdiqlandi' : 'kutilmoqda',
            'kanban_stage' => $isInfoOnly ? 'yakunlangan' : 'kelib_tushgan',
            'priority' => $isInfoOnly ? 'past' : 'orta',
            'deadline' => $data['deadline'] ?? null,
            'completed_at' => $isInfoOnly ? now() : null,
        ]);

        if (method_exists($document, 'logs')) {
            $document->logs()->create([
                'user_id' => auth()->id(),
                'action' => 'created',
                'note' => 'Hujjat yaratildi (' . $data['doc_type'] . ', ' . $data['execution_type'] . ').',
            ]);
        }

        return redirect()->route('documents.index')->with('success', 'Topshiriq / hujjat muvaffaqiyatli yuborildi.');
    }

    public function updateStatus(Request $request, Document $document)
    {
        $this->authorizeDocumentAccess($document);

        $data = $request->validate([
            'status' => 'required|in:kutilmoqda,ijroda,bajarildi,rad_etildi',
            'rejection_reason' => 'nullable|string|max:500',
        ]);

        if ($data['status'] === 'rad_etildi' && empty(trim((string) ($data['rejection_reason'] ?? '')))) {
            return back()->withErrors(['rejection_reason' => 'Rad etib qaytarish sababini kiriting.']);
        }

        $payload = [
            'status' => $data['status'],
            'rejection_reason' => $data['status'] === 'rad_etildi' ? $data['rejection_reason'] : null,
            'kanban_stage' => match ($data['status']) {
                'bajarildi' => 'yakunlangan',
                'ijroda' => 'qabul_qilingan',
                'rad_etildi' => 'yuborilgan',
                default => 'kelib_tushgan',
            },
        ];

        if (Schema::hasColumn('documents', 'completed_at')) {
            $payload['completed_at'] = $data['status'] === 'bajarildi' ? now() : null;
        }

        $document->forceFill($payload)->save();

        if (method_exists($document, 'logs')) {
            $document->logs()->create([
                'user_id' => auth()->id(),
                'action' => 'status_updated',
                'note' => 'Holat: ' . $data['status'],
            ]);
        }

        return back()->with('success', 'Ijro holati yangilandi.');
    }

    public function viewFile(Document $document)
    {
        $this->authorizeDocumentAccess($document);

        [$disk, $path] = $this->resolveDocumentFile($document);

        return Storage::disk($disk)->response($path);
    }

    public function file(Document $document)
    {
        return $this->viewFile($document);
    }

    public function download(Document $document)
    {
        $this->authorizeDocumentAccess($document);

        [$disk, $path] = $this->resolveDocumentFile($document);

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $baseName = preg_replace('/[^\p{L}\p{N}_-]+/u', '_', (string) ($document->doc_number ?: ('hujjat_' . $document->id)));
        $downloadName = $extension ? ($baseName . '.' . $extension) : $baseName;

        return Storage::disk($disk)->download($path, $downloadName);
    }

    private function allowedDepartmentIds(?User $user): array
    {
        if (!$user) {
            return [];
        }

        $headDeptIds = Schema::hasColumn('departments', 'head_id')
            ? Department::where('head_id', $user->id)->pluck('id')->all()
            : [];

        return array_values(array_unique(array_filter(array_merge(
            [$user->department_id],
            $headDeptIds
        ))));
    }

    private function authorizeDocumentAccess(Document $document): void
    {
        $user = auth()->user();
        abort_unless($user, 401);

        if (in_array($user->role, ['admin', 'director'], true)) {
            return;
        }

        $allowedDeptIds = $this->allowedDepartmentIds($user);

        $allowed = (int) $document->receiver_id === (int) $user->id
            || (int) $document->sender_id === (int) $user->id
            || in_array((int) $document->department_id, array_map('intval', $allowedDeptIds), true);

        abort_unless($allowed, 403, 'Ushbu hujjat fayliga kirish huquqingiz yo‘q.');
    }

    private function resolveDocumentFile(Document $document): array
    {
        abort_unless(!empty($document->file_path), 404, 'Biriktirilgan fayl topilmadi.');

        $normalized = ltrim(preg_replace('#^(storage/|public/)#', '', $document->file_path), '/');

        foreach (['public', 'local'] as $disk) {
            if (Storage::disk($disk)->exists($normalized)) {
                return [$disk, $normalized];
            }
        }

        $fallbackLocal = 'public/' . $normalized;
        if (Storage::disk('local')->exists($fallbackLocal)) {
            return ['local', $fallbackLocal];
        }

        abort(404, 'Fayl serverda mavjud emas (qayta yuklash talab etiladi).');
    }
}