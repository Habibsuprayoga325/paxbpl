<?php

namespace App\Http\Controllers;

use App\Models\Komisariat;
use App\Models\LogAktivitas;
use App\Models\User;
use App\Services\AuditService;
use App\Services\ExcelService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LogController extends Controller
{
    public function __construct(
        private ExcelService $excelService,
        private AuditService $audit,
    ) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', '');
        $komisariatId = (int) $request->query('komisariat_id', 0);

        $logs = $this->buildQuery($q, $role, $komisariatId)
            ->paginate(25)
            ->withQueryString();

        $komisariatList = Komisariat::orderBy('nomor')->get();
        $roleList = config('pabpl.label_peran');

        return view('log.index', compact('logs', 'komisariatList', 'roleList', 'q', 'role', 'komisariatId'));
    }

    public function ekspor(Request $request): StreamedResponse
    {
        $q = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', '');
        $komisariatId = (int) $request->query('komisariat_id', 0);

        $logs = $this->buildQuery($q, $role, $komisariatId)
            ->limit(5000)
            ->get();

        $this->audit->catat($request, 'Ekspor log aktivitas ke Excel', 'Jumlah baris: '.$logs->count());

        return $this->excelService->eksporLogAktivitas($logs);
    }

    private function buildQuery(string $q, string $role, int $komisariatId): Builder
    {
        $query = LogAktivitas::with('komisariat')->orderByDesc('created_at')->orderByDesc('id');

        if ($q !== '') {
            $like = '%'.mb_strtolower($q).'%';
            $query->where(function ($sub) use ($like) {
                $sub->whereRaw('LOWER(username) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(nama) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(aksi) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(detail, \'\')) LIKE ?', [$like]);
            });
        }

        if ($role !== '' && array_key_exists($role, config('pabpl.label_peran'))) {
            $query->where('role', $role);
        }

        if ($komisariatId > 0) {
            $query->where('komisariat_id', $komisariatId);
        }

        return $query;
    }
}
