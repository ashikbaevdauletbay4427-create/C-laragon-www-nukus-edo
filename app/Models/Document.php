<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Document extends Model
{
    protected $fillable = [
        'doc_number', 'title', 'description', 'category', 'file_path',
        'sender_id', 'receiver_id', 'department_id', 'status', 'deadline', 'qr_code',
    ];

    protected $casts = [
        'deadline' => 'date',
    ];

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(DocumentLog::class)->latest();
    }
}