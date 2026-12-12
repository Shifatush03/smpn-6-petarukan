<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ActivityLog extends Model
{
    use Prunable;

    protected $fillable = [
        'user_id',
        'user_name',
        'action',
        'description',
        'ip_address',
    ];

    public static function record(string $action, string $description, ?User $user = null): self
    {
        $user ??= Auth::user();

        return static::create([
            'user_id' => $user?->id,
            'user_name' => $user?->name,
            'action' => $action,
            'description' => Str::limit($description, 250),
            'ip_address' => request()?->ip(),
        ]);
    }

    public function prunable(): Builder
    {
        return static::where('created_at', '<=', now()->subMonths(6));
    }
}
