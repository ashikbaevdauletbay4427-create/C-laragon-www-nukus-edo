<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentAttachment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $query = Document::with([
            'department',
            'sender',
            'receiver',
            'incomingAttachments',
            'responseAttachments',
        ]);

        $user = auth()->user();
        $isGlobalViewer = $user && $user->hasGlobalDocumentAccess();

        if ($user && !$isGlobalViewer) {
            $allowedDeptIds = $this->allowedDepartmentIds($user);

            $query->where(function ($q) use ($user, $allowedDeptIds) {
                $q->where('receiver_id', $user->id)
                    ->orWhere('sender_id', $user->id);

                if ($user->isUnitHead() && !empty($allowedDeptIds)) {
                    $q->orWhereIn('department_id', $allowedDeptIds);
                }
            });
        }

        if ($request->filled('status')) {
            $status = $request->string('status')->toString();
            if ($status === 'bajarildi') {
                $query->whereIn('status', ['bajarildi', 'tasdiqlandi', 'yopilgan']);
            } else {
                $query->where('status', $status);
            }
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

        $allowedDeptIds = $this->allowedDepartmentIds($user);
        $departments = $isGlobalViewer
            ? Department::orderBy('name')->get()
            : Department::whereIn('id', $allowedDeptIds)->orderBy('name')->get();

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
            'file' => 'nullable|file|max:20480',
            'attachments' => 'nullable|array|max:10',
            'attachments.*' => 'file|max:20480',
        ]);

        DB::transaction(function () use ($request, $data, $isInfoOnly) {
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

            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $path = $file->store("documents/{$document->id}/incoming", 'public');
                    $document->attachments()->create([
                        'kind' => 'incoming',
                        'original_name' => $file->getClientOriginalName(),
                        'file_path' => $path,
                        'mime_type' => $file->getClientMimeType(),
                        'size' => $file->getSize() ?? 0,
                        'uploaded_by' => auth()->id(),
                    ]);
                }
            }

            if (method_exists($document, 'logs')) {
                $document->logs()->create([
                    'user_id' => auth()->id(),
                    'action' => 'created',
                    'note' => 'Hujjat yaratildi (' . $data['doc_type'] . ', ' . $data['execution_type'] . ').',
                ]);
            }
        });

        return redirect()->route('documents.index')->with('success', 'Topshiriq / hujjat va ilovalar muvaffaqiyatli yuborildi.');
    }

    public function updateStatus(Request $request, Document $document)
    {
        $this->authorizeDocumentAccess($document);

        $user = $request->user();
        abort_unless(
            $user && method_exists($user, 'canDecideDocumentExecution') && $user->canDecideDocumentExecution(),
            403,
            'Hujjatni bajarilgan yoki rad etilgan deb faqat direktor yoki direktor o‘rinbosari hal qiladi.'
        );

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
                'user_id' => $user->id,
                'action' => 'status_updated',
                'note' => 'Rahbariyat qarori — holat: ' . $data['status'],
            ]);
        }

        return back()->with('success', 'Ijro qarori saqlandi.');
    }

    public function respond(Request $request, Document $document)
    {
        $this->authorizeDocumentAccess($document);

        $data = $request->validate([
            'response_note' => 'required|string|max:5000',
            'response_files' => 'nullable|array|max:10',
            'response_files.*' => 'file|max:20480',
        ]);

        $isClosed = in_array($document->status, ['bajarildi', 'tasdiqlandi', 'yopilgan'], true)
            || $document->kanban_stage === 'yakunlangan';

        DB::transaction(function () use ($request, $document, $data, $isClosed) {
            if ($request->hasFile('response_files')) {
                foreach ($request->file('response_files') as $file) {
                    $path = $file->store("documents/{$document->id}/responses", 'public');
                    $document->attachments()->create([
                        'kind' => 'response',
                        'original_name' => $file->getClientOriginalName(),
                        'file_path' => $path,
                        'mime_type' => $file->getClientMimeType(),
                        'size' => $file->getSize() ?? 0,
                        'uploaded_by' => auth()->id(),
                    ]);
                }
            }

            $document->forceFill([
                'response_note' => $data['response_note'],
                'responded_at' => now(),
                'responded_by' => auth()->id(),
                'kanban_stage' => $isClosed ? 'yakunlangan' : 'yuborilgan',
                'status' => $isClosed ? $document->status : 'ijroda',
            ])->save();

            if (method_exists($document, 'logs')) {
                $document->logs()->create([
                    'user_id' => auth()->id(),
                    'action' => 'responded',
                    'note' => $isClosed
                        ? 'Yakunlangan hujjatga qo‘shimcha javob va ilovalar yuborildi.'
                        : 'Javob va ilovalar yuborildi (bosqich: yuborilgan).',
                ]);
            }
        });

        return back()->with(
            'success',
            $isClosed
                ? 'Javob va ilovalar saqlandi.'
                : 'Javob va ilovalar yuborildi. Hujjat «Yuborilgan» bo‘limiga o‘tkazildi.'
        );
    }

    public function viewFile(Document $document)
    {
        $this->authorizeDocumentAccess($document);
        $this->markAsAcceptedIfNeeded($document, 'viewed');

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
        $this->markAsAcceptedIfNeeded($document, 'downloaded');

        [$disk, $path] = $this->resolveDocumentFile($document);

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $baseName = preg_replace('/[^\p{L}\p{N}_-]+/u', '_', (string) ($document->doc_number ?: ('hujjat_' . $document->id)));
        $downloadName = $extension ? ($baseName . '.' . $extension) : $baseName;

        return Storage::disk($disk)->download($path, $downloadName);
    }

    public function downloadAttachment(Document $document, DocumentAttachment $attachment)
    {
        $this->authorizeDocumentAccess($document);
        abort_unless((int) $attachment->document_id === (int) $document->id, 404);

        if ($attachment->kind === 'incoming') {
            $this->markAsAcceptedIfNeeded($document, 'attachment_downloaded');
        }

        [$disk, $path] = $this->resolveStoredPath($attachment->file_path, 'Ilova fayli topilmadi.');

        return Storage::disk($disk)->download($path, $attachment->original_name);
    }

    private function markAsAcceptedIfNeeded(Document $document, string $reason): void
    {
        $user = auth()->user();
        if (!$user || $user->hasGlobalDocumentAccess()) {
            return;
        }

        $isClosed = in_array($document->status, ['bajarildi', 'tasdiqlandi', 'yopilgan'], true)
            || $document->kanban_stage === 'yakunlangan';

        if ($isClosed) {
            return;
        }

        $updates = [];
        if (Schema::hasColumn('documents', 'first_viewed_at') && is_null($document->first_viewed_at)) {
            $updates['first_viewed_at'] = now();
            if (Schema::hasColumn('documents', 'viewed_by')) {
                $updates['viewed_by'] = $user->id;
            }
        }

        if ($document->kanban_stage === 'kelib_tushgan') {
            $updates['kanban_stage'] = 'qabul_qilingan';
            if ($document->status === 'kutilmoqda') {
                $updates['status'] = 'ijroda';
            }
        }

        if (!empty($updates)) {
            $document->forceFill($updates)->save();

            if (method_exists($document, 'logs')) {
                $document->logs()->create([
                    'user_id' => $user->id,
                    'action' => $reason,
                    'note' => 'Hujjat ochildi/yuklandi — avtomatik «Qabul qilingan» bosqichiga o‘tdi.',
                ]);
            }
        }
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

        if ($user->hasGlobalDocumentAccess()) {
            return;
        }

        $allowedDeptIds = $this->allowedDepartmentIds($user);

        $allowed = (int) $document->receiver_id === (int) $user->id
            || (int) $document->sender_id === (int) $user->id
            || (
                $user->isUnitHead()
                && in_array((int) $document->department_id, array_map('intval', $allowedDeptIds), true)
            );

        abort_unless($allowed, 403, 'Ushbu hujjat fayliga kirish huquqingiz yo‘q.');
    }

    private function resolveDocumentFile(Document $document): array
    {
        abort_unless(!empty($document->file_path), 404, 'Biriktirilgan fayl topilmadi.');

        return $this->resolveStoredPath($document->file_path, 'Fayl serverda mavjud emas (qayta yuklash talab etiladi).');
    }

    private function resolveStoredPath(string $filePath, string $notFoundMessage): array
    {
        $normalized = ltrim(preg_replace('#^(storage/|public/)#', '', $filePath), '/');

        foreach (['public', 'local'] as $disk) {
            if (Storage::disk($disk)->exists($normalized)) {
                return [$disk, $normalized];
            }
        }

        $fallbackLocal = 'public/' . $normalized;
        if (Storage::disk('local')->exists($fallbackLocal)) {
            return ['local', $fallbackLocal];
        }

        abort(404, $notFoundMessage);
    }
}