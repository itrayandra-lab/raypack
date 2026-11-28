<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class McpAccessController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view mcp access'), 403);

        if ($request->ajax()) {
            // Join eksplisit + select alias: menghindari N+1 dan tabrakan kolom id/name.
            $query = DB::table('oauth_access_tokens as t')
                ->leftJoin('users as u', 'u.id', '=', 't.user_id')
                ->leftJoin('oauth_clients as c', 'c.id', '=', 't.client_id')
                ->select([
                    't.id as token_id',
                    't.name as token_name',
                    't.scopes',
                    't.revoked as token_revoked',
                    't.expires_at',
                    't.created_at',
                    'u.id as user_id',
                    'u.name as user_name',
                    'u.email as user_email',
                    'c.id as client_id',
                    'c.name as client_name',
                    'c.provider as client_provider',
                    'c.revoked as client_revoked',
                ]);

            $status = (string) $request->input('status', '');
            $totalRecords = DB::table('oauth_access_tokens')->count();

            if (in_array($status, ['aktif', 'kedaluwarsa', 'dicabut'], true)) {
                $query->whereRaw(match ($status) {
                    'dicabut' => '(t.revoked = 1 OR COALESCE(c.revoked, 0) = 1)',
                    'kedaluwarsa' => '(COALESCE(t.revoked, 0) = 0 AND COALESCE(c.revoked, 0) = 0 AND t.expires_at IS NOT NULL AND t.expires_at < NOW())',
                    'aktif' => '(COALESCE(t.revoked, 0) = 0 AND COALESCE(c.revoked, 0) = 0 AND (t.expires_at IS NULL OR t.expires_at >= NOW()))',
                });
            }

            return DataTables::of($query)
                ->setTotalRecords($totalRecords)
                // Search global kustom: nama kolom di DataTables adalah alias,
                // bukan kolom asli, jadi filter bawaan Yajra tidak dipakai.
                ->filter(function ($builder) use ($request) {
                    $search = trim((string) $request->input('search.value', ''));

                    if ($search === '') {
                        return;
                    }

                    $builder->where(function ($q) use ($search) {
                        $q->where('u.name', 'like', "%{$search}%")
                            ->orWhere('u.email', 'like', "%{$search}%")
                            ->orWhere('c.name', 'like', "%{$search}%")
                            ->orWhere('t.name', 'like', "%{$search}%")
                            ->orWhere('t.scopes', 'like', "%{$search}%");
                    });
                })
                ->addIndexColumn()
                ->editColumn('user', function ($row) {
                    if (! $row->user_id) {
                        return '<span class="text-muted">— (client credentials)</span>';
                    }

                    return '<strong>'.e($row->user_name ?? '-').'</strong><br>'
                        .'<small class="text-muted">'.e($row->user_email ?? '').'</small>';
                })
                ->editColumn('client', function ($row) {
                    $name = e($row->client_name ?? '-');
                    $provider = $row->client_provider
                        ? ' <span class="label label-info">'.e($row->client_provider).'</span>'
                        : '';

                    return $name.$provider;
                })
                ->editColumn('token_name', function ($row) {
                    // Token authorization code (OpenCode, dll.) memang tidak punya nama;
                    // kolom name hanya dipakai Personal Access Token.
                    return $row->token_name
                        ? e($row->token_name)
                        : '<span class="text-muted" title="Token dibuat lewat alur OAuth authorization code">Token OAuth</span>';
                })
                ->editColumn('scopes', function ($row) {
                    $scopes = json_decode((string) $row->scopes, true);

                    if (! is_array($scopes) || $scopes === []) {
                        return '<span class="text-muted">—</span>';
                    }

                    return collect($scopes)
                        ->map(fn ($scope) => '<span class="label label-default">'.e((string) $scope).'</span>')
                        ->implode(' ');
                })
                ->editColumn('status', function ($row) {
                    if ($row->token_revoked || $row->client_revoked) {
                        return '<span class="label label-danger">Dicabut</span>';
                    }

                    if ($row->expires_at && Carbon::parse($row->expires_at)->isPast()) {
                        return '<span class="label label-warning">Kedaluwarsa</span>';
                    }

                    return '<span class="label label-success">Aktif</span>';
                })
                ->editColumn('created_at', function ($row) {
                    return $row->created_at
                        ? Carbon::parse($row->created_at)->translatedFormat('d F Y H:i')
                        : '—';
                })
                ->editColumn('expires_at', function ($row) {
                    if (! $row->expires_at) {
                        return '<span class="text-muted">Tidak terbatas</span>';
                    }

                    return Carbon::parse($row->expires_at)->translatedFormat('d F Y H:i');
                })
                ->addColumn('action', function ($row) {
                    if (! auth()->user()->can('revoke mcp access')) {
                        return '<span class="text-muted">—</span>';
                    }

                    if ($row->token_revoked) {
                        return '<span class="label label-default">Sudah dicabut</span>';
                    }

                    return '<button type="button" class="btn btn-danger btn-xs btn-revoke-mcp" '
                        .'data-id="'.e($row->token_id).'" '
                        .'data-url="'.e(route('mcp-access.revoke', $row->token_id)).'" '
                        .'data-nama="'.e($row->user_name ?? $row->client_name ?? 'koneksi ini').'">'
                        .'<i class="fa fa-ban"></i> Cabut</button>';
                })
                ->rawColumns(['user', 'client', 'token_name', 'scopes', 'status', 'expires_at', 'action'])
                ->make(true);
        }

        return view('pages.admin.master_data.mcp_access.index', [
            'page' => 'MCP Akses',
            'totalCount' => DB::table('oauth_access_tokens')->count(),
            'statusCounts' => $this->statusCounts(),
        ]);
    }

    public function activity(Request $request)
    {
        abort_unless(auth()->user()->can('view mcp access'), 403);
        abort_unless($request->ajax() || $request->wantsJson(), 404);

        $rows = Cache::remember('mcp.activity.summary', now()->addMinute(), function () {
            return $this->activityRows();
        });

        return DataTables::of(collect($rows))
            ->addIndexColumn()
            ->editColumn('tools', fn ($row) => $row['tools_html'])
            ->editColumn('last_call', fn ($row) => $row['last_call_formatted'])
            ->rawColumns(['tools'])
            ->make(true);
    }

    /**
     * Agregasi pemanggilan tool MCP dari file audit log.
     *
     * @return array<int, array<string, mixed>>
     */
    private function activityRows(): array
    {
        $summary = [];
        $clientIds = [];
        $files = glob(storage_path('logs/laravel*.log')) ?: [];
        rsort($files);

        foreach ($files as $file) {
            foreach (new \SplFileObject($file) as $line) {
                if (! str_contains($line, 'MCP_AUDIT ')) {
                    continue;
                }

                $pos = strpos($line, 'MCP_AUDIT ');
                $event = json_decode(trim(substr($line, $pos + 10)), true);

                if (! is_array($event) || ($event['event'] ?? null) !== 'mcp.request') {
                    continue;
                }

                $toolCounts = [];

                foreach ($event['jsonrpc_calls'] ?? [] as $call) {
                    if (! is_array($call) || ($call['method'] ?? null) !== 'tools/call') {
                        continue;
                    }

                    $tool = $call['tool'] ?? null;

                    if (! is_string($tool) || $tool === '') {
                        continue;
                    }

                    $toolCounts[$tool] = ($toolCounts[$tool] ?? 0) + 1;
                }

                if ($toolCounts === []) {
                    continue;
                }

                $key = (string) ($event['user_id'] ?? $event['user_email'] ?? $event['user_name'] ?? 'unknown');

                if (! isset($summary[$key])) {
                    $summary[$key] = [
                        'user_name' => (string) ($event['user_name'] ?? '-'),
                        'user_email' => (string) ($event['user_email'] ?? '-'),
                        'total' => 0,
                        'tools' => [],
                        'clients' => [],
                        'last_call' => (string) ($event['logged_at'] ?? $event['started_at'] ?? ''),
                    ];
                }

                $row = &$summary[$key];
                $row['total'] += array_sum($toolCounts);

                foreach ($toolCounts as $tool => $count) {
                    $row['tools'][$tool] = ($row['tools'][$tool] ?? 0) + $count;
                }

                $clientId = $event['oauth_client_id'] ?? null;

                if (is_string($clientId) && $clientId !== '') {
                    $row['clients'][$clientId] = true;
                    $clientIds[$clientId] = true;
                }

                $loggedAt = (string) ($event['logged_at'] ?? $event['started_at'] ?? '');

                if ($loggedAt > $row['last_call']) {
                    $row['last_call'] = $loggedAt;
                }

                unset($row);
            }
        }

        $clientNames = $clientIds === []
            ? []
            : DB::table('oauth_clients')
                ->whereIn('id', array_keys($clientIds))
                ->pluck('name', 'id')
                ->all();

        $rows = [];

        foreach ($summary as $row) {
            arsort($row['tools']);

            $toolsHtml = collect($row['tools'])
                ->map(fn ($count, $tool) => '<span class="label label-info mcp-tool-badge">'.e($tool).' × '.$count.'</span>')
                ->implode('');

            $names = [];

            foreach (array_keys($row['clients']) as $clientId) {
                if (isset($clientNames[$clientId])) {
                    $names[] = $clientNames[$clientId];
                }
            }

            $rows[] = [
                'user_name' => $row['user_name'],
                'user_email' => $row['user_email'],
                'total' => $row['total'],
                'tools' => $toolsHtml,
                'tools_html' => $toolsHtml,
                'client' => $names === [] ? '—' : implode(', ', array_unique($names)),
                'last_call' => $row['last_call'],
                'last_call_formatted' => $row['last_call'] !== ''
                    ? Carbon::parse($row['last_call'])->translatedFormat('d F Y H:i')
                    : '—',
            ];
        }

        usort($rows, fn ($a, $b) => $b['total'] <=> $a['total']);

        return $rows;
    }

    public function revoke(Request $request, string $token)
    {
        abort_unless($request->ajax() || $request->wantsJson(), 403);
        abort_unless(auth()->user()->can('revoke mcp access'), 403);

        $tokenRow = DB::table('oauth_access_tokens')->where('id', $token)->first();

        if (! $tokenRow) {
            return response()->json(['message' => 'Token tidak ditemukan.'], 404);
        }

        if (! $tokenRow->revoked) {
            DB::transaction(function () use ($token) {
                DB::table('oauth_access_tokens')
                    ->where('id', $token)
                    ->update(['revoked' => 1, 'updated_at' => now()]);

                // Putuskan juga refresh token supaya koneksi tidak bisa diperpanjang.
                DB::table('oauth_refresh_tokens')
                    ->where('access_token_id', $token)
                    ->update(['revoked' => 1]);
            });
        }

        return response()->json([
            'message' => 'Koneksi berhasil dicabut.',
            'counts' => $this->statusCounts(),
        ]);
    }

    /**
     * @return array{aktif: int, kedaluwarsa: int, dicabut: int}
     */
    private function statusCounts(): array
    {
        $counts = DB::table('oauth_access_tokens as t')
            ->leftJoin('oauth_clients as c', 'c.id', '=', 't.client_id')
            ->selectRaw("
                SUM(CASE WHEN t.revoked = 1 OR COALESCE(c.revoked, 0) = 1 THEN 1 ELSE 0 END) AS dicabut,
                SUM(CASE WHEN COALESCE(t.revoked, 0) = 0 AND COALESCE(c.revoked, 0) = 0
                    AND t.expires_at IS NOT NULL AND t.expires_at < NOW() THEN 1 ELSE 0 END) AS kedaluwarsa,
                SUM(CASE WHEN COALESCE(t.revoked, 0) = 0 AND COALESCE(c.revoked, 0) = 0
                    AND (t.expires_at IS NULL OR t.expires_at >= NOW()) THEN 1 ELSE 0 END) AS aktif
            ")
            ->first();

        return [
            'aktif' => (int) ($counts->aktif ?? 0),
            'kedaluwarsa' => (int) ($counts->kedaluwarsa ?? 0),
            'dicabut' => (int) ($counts->dicabut ?? 0),
        ];
    }
}
