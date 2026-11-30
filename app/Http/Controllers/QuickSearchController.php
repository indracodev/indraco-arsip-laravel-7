<?php

namespace App\Http\Controllers;

use App\Models\Archive;
use App\Models\User;
use App\Models\WarehouseLocation;
use App\Support\StatusLabel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Suggestions under the top bar search (Laravel 7 GET /api/search-archives, DashboardController@searchApi):
 * boxes by number or title the user may see (PIC Departemen: own department), and racks of the 2D layout
 * for PIC Gudang / admin. Enter without a suggestion still opens the catalog search (public/js/quick-search.js).
 */
class QuickSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }
        /** @var User $user */
        $user = $request->user();
        $like = '%'.$q.'%';

        $boxes = Archive::query()->visibleTo($user)->with('department:id,code')
            ->where(fn ($w) => $w->where('box_number', 'like', $like)->orWhere('title', 'like', $like))
            ->orderByDesc('updated_at')->limit(8)->get(['id', 'title', 'box_number', 'status', 'department_id'])
            ->map(fn (Archive $a): array => [
                'type' => 'box',
                'label' => $a->box_number ?: 'Belum ada box code',
                'text' => $a->title,
                'meta' => ($a->department->code ?? '-').' · '.StatusLabel::archive($a->status)['label'],
                'url' => route('archives.show', $a),
            ]);

        $racks = $user->role === User::ROLE_PIC_DEPT ? collect() : WarehouseLocation::query()->with('warehouse:id,name')
            ->where(fn ($w) => $w->whereNull('location_type')->orWhere('location_type', '!=', 'room'))->where('rack_code', 'like', $like)->orderBy('rack_code')->limit(5)
            ->get(['id', 'rack_code', 'warehouse_id'])
            ->map(fn (WarehouseLocation $r): array => [
                'type' => 'rack',
                'label' => 'Rak '.$r->rack_code,
                'text' => $r->warehouse->name ?? 'Gudang',
                'meta' => 'Buka di Layout Gudang 2D',
                'url' => route('master.warehouses.layout', ['rack_id' => $r->id]),
            ]);

        return response()->json(['results' => $boxes->concat($racks)->values()]);
    }
}
