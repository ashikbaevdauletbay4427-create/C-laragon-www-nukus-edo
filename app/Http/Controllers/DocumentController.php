<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Document;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $departments = Department::orderBy('name')->get();
        $users = User::with('department')->orderBy('name')->get();

        $query = Document::with(['sender', 'receiver', 'department'])->latest();

        if ($request->filled('status')) {
            $status = $request->string('status')->toString();
            if ($status === 'bajarildi') {
                $query->whereIn('status', ['bajarildi', 'tasdiqlandi']);
            } else {
                $query->where('status', $status);
            }
        }

        if ($request->boolean('overdue')) {
            $query->whereNotNull('deadline')
                ->whereDate('deadline', '<', now()->toDateString())
                ->whereNotIn('status', ['bajarildi', 'tasdiqlandi']);
        }

        $documents = $query->get();

        return view('documents.index', compact('documents', 'departments', 'users'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['nullable', 'string', 'max:64'],
            'type' => ['nullable', 'string', 'max:64'],
            'file' => ['nullable', 'file', 'max:20480'],
            'department_id' => ['required', 'exists:departments,id'],
            'receiver_id' => ['nullable', 'exists:users,id'],
            'deadline' => ['required', 'date'],
        ]);

        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('documents', 'local');
        }

        $nextNumber = Document::count() + 1;
        $docNumber = now()->format('Y/m') . '-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);

        $document = Document::create([
            'doc_number' => $docNumber,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'category' => $data['category'] ?? ($data['type'] ?? 'topshiriq'),
            'file_path' => $filePath,
            'sender_id' => auth()->id(),
            'receiver_id' => $data['receiver_id'] ?? null,
            'department_id' => $data['department_id'],
            'status' => 'kutilmoqda',
            'deadline' => $data['deadline'],
            'qr_code' => null,
            'rejection_reason' => null,
            'completed_at' => null,
        ]);

        if (method_exists($document, 'logs')) {
            $document->logs()->create([
                'user_id' => auth()->id(),
                'action' => 'created',
                'note' => 'Topshiriq yaratildi. Muddat: ' . $data['deadline'],
            ]);
        }

        return back()->with('success', 'Topshiriq yuborildi va muddat belgilandi.');
    }

    public function updateStatus(Request $request, Document $document)
    {
        $data = $request->validate([
            'status' => ['required', 'in:kutilmoqda,ijroda,bajarildi,tasdiqlandi,rad_etildi'],
            'rejection_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($data['status'] === 'rad_etildi' && blank($data['rejection_reason'] ?? null)) {
            return back()->withErrors([
                'rejection_reason' => 'Rad etib qaytarish sababini albatta kiriting.',
            ]);
        }

        $isCompleted = in_array($data['status'], ['bajarildi', 'tasdiqlandi'], true);

        $document->update([
            'status' => $data['status'],
            'rejection_reason' => $data['status'] === 'rad_etildi' ? $data['rejection_reason'] : null,
            'completed_at' => $isCompleted ? now() : null,
        ]);

        if (method_exists($document, 'logs')) {
            $document->logs()->create([
                'user_id' => auth()->id(),
                'action' => $data['status'],
                'note' => $data['status'] === 'rad_etildi'
                    ? 'Rad etib qaytarildi: ' . $data['rejection_reason']
                    : 'Holat o‘zgartirildi: ' . $data['status'],
            ]);
        }

        return back()->with('success', 'Topshiriq holati yangilandi.');
    }

    public function viewFile(Document $document)
    {
        abort_unless($document->file_path && Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->response($document->file_path);
    }
}