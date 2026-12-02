<?php

namespace App\Livewire\MaterialRequests\Users;

use App\Enums\Requests\MaterialRequestStatus;
use App\Exports\Excel\MaterialRequestsExport;
use App\Models\Catalogs\Type;
use App\Models\MaterialRequests\MaterialRequest;
use App\Support\DataBag;
use App\Traits\Livewire\Tables\HasFavorites;
use App\Traits\Livewire\Tables\HasLivewireTableBehavior;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Session;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MaterialRequestsTable extends Component
{
    use HasFavorites, HasLivewireTableBehavior;

    #[Session]
    public string $searchTerm = '';

    #[Session]
    public int $perPage = 12;

    #[Session]
    public int $page = 1;

    #[Session]
    public string $sortColumn = 'created_at';

    #[Session]
    public string $sortDirection = 'desc';

    #[Session]
    public array $filters = [
        'type'          => null,
        'status'        => null,
        'minTotal'      => null,
        'maxTotal'      => null,
        'minDate'       => null,
        'maxDate'       => null,
        'onlyFavorites' => false,
    ];

    public function render(): View
    {
        $materialRequests = $this->getQuery()->paginate($this->perPage);

        $this->attachFavoriteStatus($materialRequests);

        return view('livewire.material-requests.users.material-requests-table', [
            'materialRequests' => $materialRequests,
            'statusOptions'    => MaterialRequestStatus::options(),
            'typeOptions'      => Type::options(),
        ]);
    }

    protected function favoritableModel(): string
    {
        return MaterialRequest::class;
    }

    public function export(): ?BinaryFileResponse
    {
        $query = $this->getQuery()->forPage($this->page, $this->perPage);

        if (! $query->exists()) {
            $this->toastWarning('No hay nada para exportar');

            return null;
        }

        return Excel::download(new MaterialRequestsExport($query), 'Solicitudes-de-materiales.xlsx');
    }

    private function getQuery(): Builder
    {
        $query      = MaterialRequest::query();
        $filtersBag = DataBag::make($this->filters);

        $query->with([
            'user:id,name',
            'costCenter:id,name,description,company_id',
            'costCenter.company:id,name',
            'customer:id,name',
            'type:id,name',
        ])
            ->withCount('items')
            ->withSum('items as items_requested_sum', 'quantity_requested')
            ->withSum('items as items_fulfilled_sum', 'quantity_fulfilled');

        $query->join('users', 'material_requests.user_id', '=', 'users.id')
            ->join('cost_centers', 'material_requests.cost_center_id', '=', 'cost_centers.id')
            ->join('companies', 'cost_centers.company_id', '=', 'companies.id')
            ->join('customers', 'material_requests.customer_id', '=', 'customers.id')
            ->join('types', 'material_requests.type_id', '=', 'types.id')
            ->select('material_requests.*');

        $query->where('material_requests.user_id', Auth::id());

        $query->when($filtersBag->filled('type'),
            fn () => $query->where('material_requests.type_id', $filtersBag->string('type'))
        )
            ->when($filtersBag->boolean('onlyFavorites'),
                fn () => $this->applyFavoritesFilter($query)
            )
            ->when($filtersBag->filled('status'),
                fn () => $query->where('material_requests.status', $filtersBag->string('status'))
            )
            ->when($filtersBag->filled('minTotal'),
                fn () => $query->where('material_requests.total', '>=', $filtersBag->float('minTotal'))
            )
            ->when($filtersBag->filled('maxTotal'),
                fn () => $query->where('material_requests.total', '<=', $filtersBag->float('maxTotal'))
            )
            ->when($filtersBag->filled('minDate'),
                fn () => $query->where('material_requests.created_at', '>=', $filtersBag->string('minDate'))
            )
            ->when($filtersBag->filled('maxDate'),
                fn () => $query->where('material_requests.created_at', '<=', $filtersBag->string('maxDate'))
            );

        if ($term = $this->searchTerm) {
            if ($id = $this->getIdFromSearchTerm()) {
                $query->where('material_requests.id', $id);
            } else {
                $query->where(function ($query) use ($term): void {
                    $query->whereAny([
                        'users.name',
                        'cost_centers.name',
                        'companies.name',
                        'customers.name',
                        'cost_centers.description',
                        'types.name',
                        'material_requests.notes',
                    ], 'like', "%$term%");
                });
            }
        }

        if ($this->sortColumn === 'status') {
            $cases = collect(MaterialRequestStatus::cases())
                ->map(fn (MaterialRequestStatus $case) => "WHEN '{$case->value}' THEN '{$case->label()}'")
                ->implode(' ');

            $query->orderByRaw("CASE material_requests.status $cases END {$this->sortDirection}");

            return $query;
        }

        $sortable = [
            'created_at'  => 'material_requests.created_at',
            'id'          => 'material_requests.id',
            'cost_center' => 'cost_centers.name',
            'total'       => 'material_requests.total',
            'type'        => 'types.name',
        ];

        $column = $sortable[$this->sortColumn] ?? 'material_requests.created_at';

        $query->orderBy($column, $this->sortDirection);

        return $query;
    }

    public function deleteMaterialRequest(int $id): void
    {
        $materialRequest = MaterialRequest::findOrFail($id);

        if (! $materialRequest->canDelete()) {
            $this->toastError('No se puede eliminar: la solicitud no esta en pendiente');

            return;
        }

        $materialRequest->delete();
        $this->toastSuccess('Solicitud eliminada correctamente.');
    }

    private function getIdFromSearchTerm(): ?int
    {
        if (str_contains($this->searchTerm, ':id=')) {
            $data = explode('=', $this->searchTerm);
            if (! empty($data[1])) {
                return (int) $data[1];
            }
        }

        return null;
    }
}
