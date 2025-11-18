<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DocumentEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Get dashboard statistics
     */
    public function stats(Request $request)
    {
        $userId = Auth::id();
        $period = $request->get('period', '30'); // days

        $stats = [
            'total_documents' => Document::forUser($userId)->count(),
            'draft_documents' => Document::forUser($userId)->status('draft')->count(),
            'sent_documents' => Document::forUser($userId)->status('sent')->count(),
            'in_progress_documents' => Document::forUser($userId)->status('in_progress')->count(),
            'completed_documents' => Document::forUser($userId)->completed()->count(),
            'cancelled_documents' => Document::forUser($userId)->status('cancelled')->count(),
            'expired_documents' => Document::forUser($userId)->expired()->count(),
        ];

        // Recent period stats
        $recentStats = Document::forUser($userId)
            ->where('created_at', '>=', now()->subDays($period))
            ->select(
                DB::raw('COUNT(*) as total'),
                DB::raw('COUNT(CASE WHEN status = "completed" THEN 1 END) as completed'),
                DB::raw('AVG(CASE
                    WHEN status = "completed" AND completed_at IS NOT NULL
                    THEN EXTRACT(EPOCH FROM (completed_at - created_at))
                    END) as avg_completion_time')
            )
            ->first();

        $stats['recent'] = [
            'period_days' => $period,
            'documents_created' => $recentStats->total ?? 0,
            'documents_completed' => $recentStats->completed ?? 0,
            'avg_completion_hours' => $recentStats->avg_completion_time
                ? round($recentStats->avg_completion_time / 3600, 2)
                : null,
        ];

        // Documents by status (for chart)
        $documentsByStatus = Document::forUser($userId)
            ->select('status', DB::raw('COUNT(*) as count'))
            ->groupBy('status')
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->status => $item->count];
            });

        $stats['by_status'] = $documentsByStatus;

        // Documents trend (last 7 days)
        $trend = Document::forUser($userId)
            ->where('created_at', '>=', now()->subDays(7))
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as count')
            )
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $stats['trend'] = $trend;

        return $this->successResponse($stats);
    }

    /**
     * Get recent documents
     */
    public function recentDocuments(Request $request)
    {
        $limit = $request->get('limit', 10);

        $documents = Document::forUser(Auth::id())
            ->with(['signers', 'user'])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();

        return $this->successResponse($documents);
    }

    /**
     * Get recent activity
     */
    public function activity(Request $request)
    {
        $limit = $request->get('limit', 20);

        $activity = DocumentEvent::whereHas('document', function ($query) {
                $query->where('user_id', Auth::id());
            })
            ->with(['document', 'signer', 'user'])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();

        return $this->successResponse($activity);
    }
}
