@props(['records' => null, 'editable' => false])

@if($records)
    @fragment('cms-table')
@endif
<table {{ $attributes->class(['cms-data-table']) }} data-cms-table
    @if($records)
        data-table-total="{{ $records->total() }}"
        data-table-unfiltered="{{ request()->attributes->get('cmsTableTotal', $records->total()) }}"
        data-table-length="{{ $records->perPage() }}"
        data-table-page="{{ $records->currentPage() }}"
    @endif
    @if($editable) data-table-editable @endif>
    {{ $slot }}
</table>
@if($records)
    @endfragment
    <div data-table-fallback>{{ $records->links() }}</div>
@endif
