<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $limit = max(1, min(200, $request->integer('limit', 100)));

        $logs = ActivityLog::query()
            ->latest('id')
            ->limit($limit)
            ->get(['id', 'user_name', 'action', 'description', 'ip_address', 'created_at']);

        return response()->json($logs);
    }
}
