<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    /**
     * Shared helper: apply filters to a query.
     */
    private function applyFilters($query, string $action, ?string $from, ?string $to)
    {
        if ($action !== '') {
            $query->where('action', $action);
        }

        if ($from) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to) {
            $query->whereDate('created_at', '<=', $to);
        }

        return $query;
    }

    public function index(Request $request)
    {
        $this->requireRole($request, ['admin']);

        // Declare $action before any conditional so it is always defined
        $action = trim((string) $request->query('action', ''));
        $from   = $request->query('from');
        $to     = $request->query('to');

        $query = AuditLog::query()->with('user')->latest();
        $this->applyFilters($query, $action, $from, $to);

        $logs = $query->paginate(50)->withQueryString();

        return view('icis.audit.index', [
            'logs'    => $logs,
            'actions' => AuditLog::query()
                ->select('action')
                ->distinct()
                ->orderBy('action')
                ->pluck('action'),
            'filters' => [
                'action' => $action,
                'from'   => $from,
                'to'     => $to,
            ],
        ]);
    }

    /**
     * Export audit logs as a CSV download.
     *
     * Uses ob_* buffering to guarantee nothing is sent before our headers,
     * then returns a proper Laravel Response so the middleware stack is
     * not bypassed (no raw header() / exit calls).
     */
    public function export(Request $request): Response
    {
        $this->requireRole($request, ['admin']);

        $action = trim((string) $request->query('action', ''));
        $from   = $request->query('from');
        $to     = $request->query('to');

        // Discard any accidental buffered output so headers can be sent cleanly
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        // Build the CSV entirely in a PHP memory stream
        $stream = fopen('php://temp', 'r+');

        // UTF-8 BOM — makes Excel open the file without garbling characters
        fwrite($stream, "\xEF\xBB\xBF");

        // Column headers
        fputcsv($stream, [
            'Timestamp',
            'User',
            'Action',
            'Entity Type',
            'Entity ID',
            'Details',
            'IP Address',
            'User Agent',
        ]);

        // Data rows — cursor() keeps memory flat regardless of table size
        $query = AuditLog::query()->with('user')->orderBy('created_at', 'desc');
        $this->applyFilters($query, $action, $from, $to);

        foreach ($query->cursor() as $log) {
            // Prefix timestamp with a tab so Excel treats it as plain text,
            // preventing auto-conversion to a date serial (which causes #####).
            $timestamp = $log->created_at
                ? "\t" . $log->created_at->format('Y-m-d H:i:s')
                : '';

            fputcsv($stream, [
                $timestamp,
                $log->user?->name ?? 'System',
                $log->action ?? '',
                class_basename((string) ($log->entity_type ?? '')),
                $log->entity_id ?? '',
                is_array($log->details)
                    ? json_encode($log->details, JSON_UNESCAPED_UNICODE)
                    : ($log->details ?? ''),
                $log->ip_address ?? '',
                $log->user_agent ?? '',
            ]);
        }

        // Rewind and read the full CSV string
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        $filename = 'audit_log_' . now()->format('Y-m-d_His') . '.csv';

        return response($csv, 200, [
            'Content-Type'              => 'text/csv; charset=UTF-8',
            'Content-Disposition'       => 'attachment; filename="' . $filename . '"',
            'Content-Length'            => strlen($csv),
            'Cache-Control'             => 'no-store, no-cache, must-revalidate',
            'Pragma'                    => 'no-cache',
            'X-Content-Type-Options'    => 'nosniff',
        ]);
    }
}