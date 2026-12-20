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
        'sender_id',
        'receiver_id',
        'department_id',
        'status',
        'kanban_stage',
        'priority',
        'deadline',
        'qr_code',
        'rejection_reason',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'date',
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

    public function logs(): HasMany
    {
        return $this->hasMany(DocumentLog::class);
    }
}