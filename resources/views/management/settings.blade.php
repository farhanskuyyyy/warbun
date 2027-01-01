@extends('layouts.app')
@section('title', __('Settings'))
@section('header', __('Store settings'))
@section('heading-actions')
    <a class="button-secondary record-heading-action" href="{{ route('settings.reviews.index') }}">{{ __('Customer reviews') }}</a>
@endsection
@section('content')
@php($publicValue = fn ($key) => is_string($value = old($key, $settings[$key] ?? '')) ? $value : '')
<form method="POST" action="{{ route('settings.update') }}" class="panel max-w-xl space-y-4">@csrf @method('PUT')
    <label class="field">{{ __('Store name') }}<input name="store_name" value="{{ old('store_name',$settings['store_name']??'Warbun') }}" required></label>
    <label class="field">{{ __('Default debt term (days)') }}<input name="debt_terms" type="number" min="1" max="365" value="{{ old('debt_terms',$settings['debt_terms']??14) }}" required></label>
    <label class="field">{{ __('Delivery charge') }}<input name="shipping_cost" type="number" min="0" step="0.01" value="{{ old('shipping_cost',$settings['shipping_cost']??10000) }}" required></label>
    <fieldset class="store-settings-contact space-y-3">
        <legend>{{ __('Public store information') }}</legend>
        <p>{{ __('These details appear on the homepage and in the store footer.') }}</p>
        <label class="field">{{ __('Store contact (optional)') }}<input name="store_contact" maxlength="200" value="{{ $publicValue('store_contact') }}"></label>
        <label class="field">{{ __('Store email') }}<input type="email" name="store_email" maxlength="150" value="{{ $publicValue('store_email') }}"></label>
        <label class="field">{{ __('Store address') }}<textarea name="store_address" maxlength="500" rows="3">{{ $publicValue('store_address') }}</textarea></label>
        <label class="field">{{ __('Opening hours') }}<input name="store_hours" maxlength="180" value="{{ $publicValue('store_hours') }}"></label>
    </fieldset>
    <label class="field">{{ __('Payment instructions (optional)') }}<textarea name="payment_instructions" maxlength="2000" rows="4">{{ old('payment_instructions', $settings['payment_instructions'] ?? '') }}</textarea><span class="text-sm text-gray-600">{{ __('Shown to customers at checkout and on their order details.') }}</span></label>
    <fieldset class="space-y-4"><legend>{{ __('Delivery area and customer service fees') }}</legend><p>{{ __('Configure agreed fees only. These settings do not activate a live payment provider.') }}</p><label class="field">{{ __('Radius policy') }}<select name="radius_enabled"><option value="0" @selected(($settings['radius_enabled']??'0')==='0')>{{ __('Fixed delivery charge') }}</option><option value="1" @selected(($settings['radius_enabled']??'0')==='1')>{{ __('Below 5km free; 5–20km Rp10.000; 20km unavailable') }}</option></select></label>@foreach(['store_latitude'=>['Store latitude','-90','90'],'store_longitude'=>['Store longitude','-180','180'],'qris_fee_bps'=>['QRIS fee (basis points; 70 = 0.7%)','0','10000'],'payment_promo_bps'=>['Payment promotion (basis points)','0','10000'],'payment_promo_flat'=>['Payment promotion flat discount','0','1000000'],'payment_promo_cap'=>['Promotion cap (0 means no cap)','0','1000000'],'ewallet_fee'=>['E-wallet flat customer fee','0','1000000']] as $key=>[$label,$min,$max])<label class="field">{{ __($label) }}<input name="{{ $key }}" type="number" min="{{ $min }}" max="{{ $max }}" step="{{ str_starts_with($key,'store_') ? '0.0000001' : '1' }}" value="{{ old($key,$settings[$key]??(str_starts_with($key,'store_') ? '' : '0')) }}"></label>@endforeach</fieldset>
    <label class="field">{{ __('Promotion methods (comma separated)') }}<input name="payment_promo_methods" maxlength="100" value="{{ old('payment_promo_methods',$settings['payment_promo_methods']??'cash,transfer,ewallet,qr,online') }}"><small>cash, transfer, ewallet, qr, online</small></label>
    @can('settings.update')<button class="button-primary">{{ __('Save settings') }}</button>@endcan
</form>
@endsection
