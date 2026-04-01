<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\LogAktifitasResource;
use App\Models\LogAktifitas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LogAktifitasController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $logs = LogAktifitas::query()
            ->with('user')
            ->when($request->user_id, fn ($q, $id) => $q->where('user_id', $id))
            ->when($request->aksi, fn ($q, $a) => $q->where('aksi', 'like', "%{$a}%"))
            ->latest()
            ->paginate(20);

        return LogAktifitasResource::collection($logs);
    }

    public function show(LogAktifitas $logAktifitas): JsonResponse
    {
        $logAktifitas->load('user');

        return response()->json(['data' => new LogAktifitasResource($logAktifitas)]);
    }
}
