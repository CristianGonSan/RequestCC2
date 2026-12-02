@props([
    'addUserOrder' => true,
])

<div class="form-row my-1">
    <x-adminlte-select fgroup-class="col-md-4 col-6 mb-0" class="custom-select" name="orderBy"
        wire:model.live="sortColumn" label="Ordenar por" label-class="text-muted mb-0">
        <option value="created_at">Fecha</option>
        <option value="id">ID</option>
        @if ($addUserOrder)
            <option value="user">Usuario</option>
        @endif
        <option value="cost_center">Centro de Costos</option>
        <option value="total">Total gastado</option>
        <option value="status">Estatus</option>
        <option value="type">Tipo</option>
    </x-adminlte-select>

    <x-adminlte-select fgroup-class="col-md-2 col-6 mb-0" class="custom-select" name="orderDirection"
        wire:model.live="sortDirection" label="Dirección" label-class="text-muted mb-0">
        <option value="desc">Descendente</option>
        <option value="asc">Ascendente</option>
    </x-adminlte-select>

    <x-adminlte-select fgroup-class="col-md-4 col-6 mb-0" class="custom-select" name="type"
        wire:model.live="filters.type" placeholder="Filtrar por tipo" label="Tipo" label-class="text-muted mb-0">
        <x-adminlte-options :options="$typeOptions" empty-option="Sin filtro" />
    </x-adminlte-select>

    <x-adminlte-select fgroup-class="col-md-2 col-6 mb-0" class="custom-select" name="status"
        wire:model.live="filters.status" placeholder="Filtrar por estatus" label="Estatus"
        label-class="text-muted mb-0">
        <x-adminlte-options :options="$statusOptions" empty-option="Sin filtro" />
    </x-adminlte-select>

    <div class="form-group col-md-2 col-6 mb-0">
        <label for="minTotal" class="text-muted mb-0">Total mínimo</label>
        <input id="minTotal" type="number" class="form-control" min="0" step="0.01" placeholder="-∞"
            wire:model.live.debounce.600ms="filters.minTotal" />
    </div>

    <div class="form-group col-md-2 col-6 mb-0">
        <label for="maxTotal" class="text-muted mb-0">Total máximo</label>
        <input id="maxTotal" type="number" class="form-control" min="0" step="0.01" placeholder="∞"
            wire:model.live.debounce.600ms="filters.maxTotal" />
    </div>

    <div class="form-group col-md-2 col-6 mb-0">
        <label for="minDate" class="text-muted mb-0">Fecha mínima</label>
        <input id="minDate" type="datetime-local" class="form-control" wire:model.live="filters.minDate" />
    </div>

    <div class="form-group col-md-2 col-6 mb-0">
        <label for="maxDate" class="text-muted mb-0">Fecha máxima</label>
        <input id="maxDate" type="datetime-local" class="form-control" wire:model.live="filters.maxDate" />
    </div>

    @php
        $onlyFavorites = $filters['onlyFavorites'];
    @endphp

    <div class="form-group col-md-2 col-6 mb-0 d-flex align-items-end">
        <x-livewire.loading-button theme="{{ $onlyFavorites ? 'primary' : 'outline-primary' }}" class="w-100 mt-2"
            icon="star" icon-solid="{{ $onlyFavorites }}" wire:click="toggleOnlyFavoritesFilter"
            wire:target="toggleOnlyFavoritesFilter" label="Mis favoritos" title="{{ $onlyFavorites }}" />
    </div>

    <div class="form-group col-md-2 col-6 mb-0 d-flex align-items-end">
        <x-livewire.loading-button theme="outline-info" class="w-100 mt-2" wire:click="resetFilters"
            wire:target='resetFilters' label="Restablecer Filtros" icon="rotate-left" />
    </div>

    <div class="form-group col-md-2 col-6 mb-0 d-flex align-items-end">
        <x-livewire.loading-button theme="outline-success" class="w-100 mt-2" wire:click="export" wire:target='export'
            label="Exportar" icon="file-excel" />
    </div>
</div>
<hr class="my-3">
