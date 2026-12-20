<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $query = Document::with(['sender', 'receiver', 'department'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $documents = $query->paginate(15);
        $departments = Department::all();
        $users = User::all();

        $stats = [
            'total' => Document::count(),
            'pending' => Document::where('status', 'kutilmoqda')->count(),
            'in_progress' => Document::where('status', 'ijroda')->count(),
            'approved' => Document::where('status', 'tasdiqlandi')->count(),
        ];

        return view('documents.index', compact('documents', 'departments', 'users', 'stats'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category' => 'required|in:buyruq,ariza,bildirishnoma,xat,hisobot,bayonnoma,ejurnal',
            'department_id' => 'nullable|exists:departments,id',
            'receiver_id' => 'nullable|exists:users,id',
            'deadline' => 'nullable|date',
            'file' => 'required|file|mimes:pdf,doc,docx|max:10240',
        ]);

        $senderId = auth()->id() ?? User::first()?->id;
        abort_if(!$senderId, 422, 'Avval foydalanuvchi yarating.');

        DB::transaction(function () use ($request, $data, $senderId) {
            $path = $request->file('file')->store('documents', 'public');
            $seq = Document::count() + 1;
            $docNumber = now()->format('Y/m') . '-' . str_pad($seq, 3, '0', STR_PAD_LEFT);

            $doc = Document::create([
                'doc_number' => $docNumber,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'category' => $data['category'],
                'file_path' => $path,
                'sender_id' => $senderId,
                'receiver_id' => $data['receiver_id'] ?? null,
                'department_id' => $data['department_id'] ?? null,
                'deadline' => $data['deadline'] ?? null,
                'status' => 'kutilmoqda',
            ]);

            DocumentLog::create([
                'document_id' => $doc->id,
                'user_id' => $senderId,
                'action' => 'created',
                'comment' => 'Hujjat tizimga yuklandi.',
            ]);
        });

        return redirect()->route('documents.index')->with('success', 'Hujjat saqlandi.');
    }

    public function updateStatus(Request $request, Document $document)
    {
        $data = $request->validate([
            'status' => 'required|in:kutilmoqda,ijroda,tasdiqlandi,rad_etildi',
            'comment' => 'nullable|string|max:1000',
        ]);

        $actorId = auth()->id() ?? $document->sender_id;
        $document->update(['status' => $data['status']]);

        DocumentLog::create([
            'document_id' => $document->id,
            'user_id' => $actorId,
            'action' => $data['status'],
            'comment' => $data['comment'] ?? null,
        ]);

        return back()->with('success', 'Hujjat holati yangilandi.');
    }
public function viewFile(\App\Models\Document $document)
{
    $path = ltrim(preg_replace('#^(storage/|public/)#', '', (string) $document->file_path), '/');

    if (! $path || ! \Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
        abort(404, 'Fayl topilmadi (konteyner qayta ishga tushganda o‘chgan bo‘lishi mumkin).');
    }

    return \Illuminate\Support\Facades\Storage::disk('public')->response($path);
}
}