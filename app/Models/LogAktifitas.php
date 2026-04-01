<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'aksi', 'model_type', 'model_id', 'deskripsi', 'ip_address'])]
class LogAktifitas extends Model
{
    use HasUlids;

    protected $table = 'log_aktifitas';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
