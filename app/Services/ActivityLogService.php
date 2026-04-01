<?php

namespace App\Services;

use App\Models\LogAktifitas;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ActivityLogService
{
    public function log(
        User $user,
        string $aksi,
        ?string $deskripsi = null,
        ?Model $model = null,
        ?Request $request = null,
    ): LogAktifitas {
        return LogAktifitas::create([
            'user_id' => $user->id,
            'aksi' => $aksi,
            'model_type' => $model ? get_class($model) : null,
            'model_id' => $model?->getKey(),
            'deskripsi' => $deskripsi,
            'ip_address' => $request?->ip(),
        ]);
    }
}
