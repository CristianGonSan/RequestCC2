<?php

namespace App\Http\Controllers\Exports;

use App\Enums\Requests\MaterialRequestStatus;
use App\Exports\Excel\MaterialRequestsExport;
use App\Http\Controllers\Controller;
use App\Models\Catalogs\Type;
use App\Models\MaterialRequests\MaterialRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportMaterialRequestsController extends Controller
{
    public function index(): View
    {
        return view('exports.material-requests', [
            'typeOptions'   => Type::options(),
            'statusOptions' => MaterialRequestStatus::options(),
            'columnOptions' => MaterialRequestsExport::options(),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $onlyColumns = $request->input('columns', []);
        $query       = $this->getQuery($request);
        $export      = new MaterialRequestsExport($query, $onlyColumns);

        return Excel::download($export, 'Solicitudes-de-materiales.xlsx');
    }

    public function getQuery(Request $request): Builder
    {
        /** @var Builder<MaterialRequest> $query */
        $query = MaterialRequest::with(['user', 'type', 'costCenter', 'customer']);

        $query
            ->when($request->filled('created_at_start'),
                fn (Builder $q) => $q->whereDate('created_at', '>=', $request->date('created_at_start')))
            ->when($request->filled('created_at_end'),
                fn (Builder $q) => $q->whereDate('created_at', '<=', $request->date('created_at_end')))
            ->when($request->filled('updated_at_start'),
                fn (Builder $q) => $q->whereDate('updated_at', '>=', $request->date('updated_at_start')))
            ->when($request->filled('updated_at_end'),
                fn (Builder $q) => $q->whereDate('updated_at', '<=', $request->date('updated_at_end')))
            ->when($request->filled('min_total'),
                fn (Builder $q) => $q->where('total', '>=', (float) str_replace(',', '', $request->string('min_total'))))
            ->when($request->filled('max_total'),
                fn (Builder $q) => $q->where('total', '<=', (float) str_replace(',', '', $request->string('max_total'))))
            ->when($request->filled('cost_centers'),
                fn (Builder $q) => $q->whereIn('cost_center_id', $request->array('cost_centers')))
            ->when($request->filled('customer'),
                fn (Builder $q) => $q->whereIn('customer_id', $request->array('customer')))
            ->when($request->filled('users'),
                fn (Builder $q) => $q->whereIn('user_id', $request->array('users')))
            ->when($request->filled('notes'),
                fn (Builder $q) => $q->where('notes', 'like', "%{$request->string('notes')}%"))
            ->when($request->filled('type'),
                fn (Builder $q) => $q->whereIn('type_id', $request->array('type')))
            ->when($request->filled('status'),
                fn (Builder $q) => $q->whereIn('status', $request->array('status')));

        $orderBy   = $request->string('orderBy', 'created_at')->toString();
        $direction = $request->string('orderDirection', 'desc')->toString();

        $query->orderBy(
            \in_array($orderBy, ['created_at', 'updated_at', 'total', 'id'], true) ? $orderBy : 'created_at',
            \in_array($direction, ['asc', 'desc'], true) ? $direction : 'desc',
        );

        return $query;
    }
}
