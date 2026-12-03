@php
    /** @var App\Models\MaterialRequests\MaterialRequest $materialRequest */
@endphp

<div>
    <form wire:submit="save">
        <div class="card">
            <div class="card-body">
                <div class="form-row">
                    <x-form.select-wire-ignore fgroup-class="col-md-6" name="cost_center_id" label="Centro de Costos *"
                        required>
                    </x-form.select-wire-ignore>

                    <x-form.select-wire-ignore fgroup-class="col-md-6" id="type_id" name="type_id"
                        label="Tipo de movimiento *" required>
                        <x-adminlte-options :options="$typeOptions" empty-option="Selecciona el tipo..." />
                    </x-form.select-wire-ignore>

                    <x-form.select-wire-ignore fgroup-class="col-md-6" id="customer_id" name="customer_id"
                        label="Cliente *" required>
                    </x-form.select-wire-ignore>

                    <x-adminlte-textarea fgroup-class="col-md-12" name="notes" label="Notas" rows="3"
                        placeholder="Inserte las notas..." wire:model="notes" maxlength="255" />
                </div>
            </div>
        </div>

        <h2 class="h5">Materiales solicitados</h2>

        <div x-on:keydown.enter.prevent class="position-relative">
            @include('partials.livewire.material-requests.create.items-card')

            <div class="position-absolute align-items-center justify-content-center"
                style="top: 0; right: 0; bottom: 0; left: 0; z-index: 10; background: rgba(255, 255, 255, 0.7);"
                role="status" aria-live="polite" wire:loading.flex
                wire:target="items,charge_type,addItem,removeItem">
                <span class="text-muted">
                    <i class="fas fa-circle-notch fa-spin mr-1" aria-hidden="true"></i>
                    Recalculando...
                </span>
            </div>
        </div>

        <div class="mb-3">
            <x-livewire.loading-button type="submit" wire:target='save' label="Actualizar" wire:target="save" />

            <a href="{{ route('material-requests.show', $materialRequest->id) }}" class="btn btn-outline-secondary ml-1"
                wire:loading.attr="disabled">
                Cancelar
            </a>
        </div>
    </form>
</div>

@push('js')
    <script>
        document.addEventListener("livewire:initialized", () => {
            const $wire = Livewire.first();

            let select2Builder = new LivewireSelect2Builder($wire);

            const typeSelect = select2Builder.selector('#type_id').wireModel('type_id')
                .value(@json($type_id), @json($typeText))
                .placeholder('Selecciona el tipo')
                .build();

            const costCenterSelect = select2Builder.selector('#cost_center_id').wireModel('cost_center_id')
                .value(@json($cost_center_id), @json($costCenterText))
                .placeholder('Selecciona el centro de costos')
                .appendConfig({
                    ajax: {
                        url: "{{ route('lookups.cost-centers.select2.auth') }}",
                        dataType: 'json',
                        delay: 250,
                        cache: true,
                        data: function (params) {
                            return {
                                term: params.term,
                                active: true,
                            };
                        },
                    },
                    templateResult: function (data) {
                        if (data.loading) return data.text;

                        return $(`
                            <div class="d-flex justify-content-between align-items-center w-100">
                                <div>
                                    <strong class="d-block">${data.text}</strong>
                                    ${data.company ? `<small class="d-block opacity-75">Empresa: ${data.company}</small>` : ''}
                                    ${data.description ? `<small class="d-block opacity-75 text-truncate" style="max-width: 300px;">${data.description}</small>` : ''}
                                </div>
                            </div>
                        `);
                    }
                }).build();

            const customerSelect = select2Builder.selector('#customer_id').wireModel('customer_id')
                .value(@json($customer_id), @json($customerText))
                .placeholder('Selecciona el cliente')
                .appendConfig({
                    ajax: {
                        url: "{{ route('lookups.customers.select2') }}",
                        dataType: 'json',
                        delay: 250,
                        cache: true,
                        data: function (params) {
                            return { term: params.term, active: true };
                        },
                    }
                }).build();

            const materialSelect = select2Builder.selector('#material_id').wireModel('material_id')
                .value(null, null)
                .placeholder('Seleccionar material')
                .appendConfig({
                    ajax: {
                        url: "{{ route('lookups.materials.select2') }}",
                        dataType: 'json',
                        delay: 250,
                        cache: true,
                        data: function (params) {
                            return {
                                term: params.term,
                                active: true,
                            };
                        },
                    },
                    templateResult: function (data) {
                        if (data.loading) return data.text;

                        const badge = data.is_external
                            ? '<span class="badge badge-info float-right">Externo</span>'
                            : '<span class="badge badge-secondary float-right">Interno</span>';

                        return $(`
                            <div class="d-flex justify-content-between align-items-center w-100">
                                <div>
                                    <strong class="d-block">${data.text}</strong>
                                    <small class="d-block opacity-75">Código: ${data.code || 'S/C'}</small>
                                    ${data.description ? `<small class="d-block opacity-75 text-truncate" style="max-width: 300px;">${data.description}</small>` : ''}
                                </div>
                                <div>
                                    ${badge}
                                </div>
                            </div>
                        `);
                    }
                }).build();
        });
    </script>
@endpush
