<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatSession;
use Illuminate\Http\Request;

class ChatLogController extends Controller
{
    public function index(Request $request)
    {
        $query = ChatSession::query();
        
        if ($request->has('session_id')) {
            $query->where('session_id', $request->session_id);
        }
        
        if ($request->has('category')) {
            $query->where('category', $request->category);
        }
        
        if ($request->has('date_from')) {
            $query->whereDate('timestamp', '>=', $request->date_from);
        }
        
        if ($request->has('date_to')) {
            $query->whereDate('timestamp', '<=', $request->date_to);
        }
        
        $logs = $query->orderBy('timestamp', 'desc')
            ->paginate($request->get('per_page', 50));

        return response()->json([
            'success' => true,
            'data' => $logs
        ]);
    }

    public function stats()
    {
        $totalSessions = ChatSession::distinct('session_id')->count('session_id');
        $totalMessages = ChatSession::count();
        $todayMessages = ChatSession::whereDate('timestamp', today())->count();
        
        $categoryStats = ChatSession::whereNotNull('category')
            ->selectRaw('category, COUNT(*) as count')
            ->groupBy('category')
            ->orderBy('count', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'total_sessions' => $totalSessions,
                'total_messages' => $totalMessages,
                'today_messages' => $todayMessages,
                'category_stats' => $categoryStats,
            ]
        ]);
    }
}
