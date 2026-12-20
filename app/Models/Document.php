<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Document extends Model
{
    use HasFactory;

    protected $fillable = [
        'doc_number',
        'title',
        'description',
        'category',
        'doc_type',
        'execution_type',
        'file_path',
        'first_viewed_at',
        'viewed_by',
        'sender_id',
        'receiver_id',
        'department_id',
        'status',
        'kanban_stage',
        'priority',
        'deadline',
        'qr_code',
        'rejection_reason',
        'response_note',
        'responded_at',
        'responded_by',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'date',
            'first_viewed_at' => 'datetime',
            'responded_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    public function viewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'viewed_by');
    }

    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(DocumentLog::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(DocumentAttachment::class);
    }

    public function incomingAttachments(): HasMany
    {
        return $this->hasMany(DocumentAttachment::class)->where('kind', 'incoming');
    }

    public function responseAttachments(): HasMany
    {
        return $this->hasMany(DocumentAttachment::class)->where('kind', 'response');
    }
}