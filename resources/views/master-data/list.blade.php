@can('products.create')
    @section('heading-actions')
        <a href="{{ route($resource.'.create') }}" class="button-primary record-heading-action" aria-label="{{ $createLabel }}">{{ __('Add') }}</a>
    @endsection
@endcan

<div class="record-register">
    <div class="record-toolbar">
        <form method="GET" action="{{ route($resource.'.index') }}" class="record-filters">
            <label class="field record-search">
                <span>{{ __('Search') }}</span>
                <input type="search" name="search" maxlength="150" value="{{ request('table_search', request('search')) }}">
            </label>
            <button type="submit" class="button-secondary">{{ __('Search') }}</button>
        </form>
    </div>

    <div class="record-table-frame">
        <x-cms-table :records="$records" class="record-table" :aria-label="$label">
            <thead>
                <tr>
                    <th scope="col">{{ __('Name') }}</th>
                    @foreach($columns as $heading)
                        <th scope="col">{{ __($heading) }}</th>
                    @endforeach
                    <th scope="col">{{ __('Status') }}</th>
                    @canany(['products.update', 'products.delete'])
                        <th scope="col" data-dt-order="disable" class="record-action-cell">{{ __('Actions') }}</th>
                    @endcanany
                </tr>
            </thead>
            <tbody>
                @forelse($records as $record)
                    <tr>
                        <td class="record-name">{{ $record->name }}</td>
                        @foreach($columns as $field => $heading)
                            <td>{{ $record->{$field} ?? '—' }}</td>
                        @endforeach
                        <td><x-record-status :label="$record->is_active ? __('Active') : __('Inactive')" :tone="$record->is_active ? 'active' : 'muted'" /></td>
                        @canany(['products.update', 'products.delete'])
                            <td class="record-action-cell">
                                <div class="record-row-actions">
                                    @can('products.update')
                                        <x-crud-action action="edit" :href="route($resource.'.edit', $record)" />
                                    @endcan
                                    @can('products.delete')
                                        <form action="{{ route($resource.'.destroy', $record) }}" method="POST" onsubmit="return confirm(@js(__('Delete?')))">
                                            @csrf
                                            @method('DELETE')
                                            <x-crud-action action="delete" />
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        @endcanany
                    </tr>
                @empty
                    <tr><td colspan="{{ count($columns) + (auth()->user()->canAny(['products.update', 'products.delete']) ? 3 : 2) }}" class="record-empty">{{ $empty }}</td></tr>
                @endforelse
            </tbody>
        </x-cms-table>
    </div>
</div>
