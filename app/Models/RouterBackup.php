<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouterBackup extends Model
{
    protected $fillable = ['created_by', 'kind', 'file_path', 'original_name', 'sha256', 'file_size'];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
