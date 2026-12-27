<section class="panel" id="shelf-layout-editor">
<div class="monitor-heading"><div><h2>{{ __('Shelf layout') }}</h2><p>{{ __('Grid cells are layout units, not meters.') }}</p></div>@can('products.update')<button type="button" class="button-secondary" data-layout-edit>{{ __('Edit layout') }}</button>@endcan</div>
@if($shelves->isEmpty())
    <p class="mt-3">{{ __('No shelves yet. :count products still need a location.', ['count' => $unassigned]) }}</p>
    @can('products.update')
        <a class="button-secondary mt-3" href="#shelf-management">{{ __('Add shelf') }}</a>
    @endcan
@else
<p role="status" data-layout-status></p>
<div class="shelf-grid-layout"><div class="shelf-grid-scroll"><div class="shelf-floor" data-shelf-floor aria-label="{{ __('Shelf layout') }}"></div></div>
<aside class="shelf-inspector" data-layout-inspector hidden><h3 data-layout-selected></h3><div class="shelf-inspector-fields">@foreach(['x','y','width','height'] as $field)<label>{{ __(ucfirst($field)) }}<input data-layout-field="{{ $field }}" type="number" min="{{ in_array($field,['x','y']) ? 0 : 1 }}" max="{{ in_array($field,['x','width']) ? 16 : 12 }}"></label>@endforeach</div><p>{{ __('Move with arrow keys. Shift + arrows resizes. Numeric fields provide precise positioning.') }}</p></aside></div>
<div data-layout-actions hidden class="shelf-layout-actions"><button type="button" class="button-secondary" data-layout-cancel>{{ __('Cancel') }}</button><button type="button" class="button-primary" data-layout-save disabled>{{ __('Save layout') }}</button></div>
<dialog class="store-overlay" id="shelf-products-dialog" aria-labelledby="shelf-products-title"><header><h2 id="shelf-products-title"></h2><button type="button" data-shelf-detail-close aria-label="{{ __('Close') }}">×</button></header><div class="store-overlay-body" data-shelf-detail></div></dialog>
</section>
<script id="shelf-layout-config" type="application/json">{!! json_encode(['revision'=>$layout->revision??0,'racks'=>$layout ? json_decode($layout->geometry,true) : [],'shelves'=>$shelves->map(fn($shelf)=>['id'=>$shelf->id,'name'=>$shelf->label,'count'=>$shelf->products_count,'itemsUrl'=>route('shelves.products',$shelf),'url'=>route('shelves.index',['shelf'=>$shelf->id])]),'url'=>route('shelves.layout'),'csrf'=>csrf_token(),'messages'=>['saved'=>__('Layout saved.'),'invalid'=>__('Shelves must remain inside the grid without overlapping.'),'error'=>__('Could not save. Your changes are preserved. Retry or reload after checking for concurrent changes.'),'unsaved'=>__('Discard unsaved changes?'),'empty'=>__('No shelves placed. Select Edit layout to place existing shelves.'),'assign'=>__('Set product locations')]], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
@endif
