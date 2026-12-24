@php($en = app()->getLocale() === 'en' && request()->routeIs('user.store.checkout'))
<dialog id="address-dialog" class="st-dialog" aria-labelledby="address-title">
    <form id="address-form" class="st-stack">
        <h2 id="address-title">{{ $en ? 'Delivery Address' : 'عنوان التوصيل' }}</h2>
        @foreach(['label' => ['اسم العنوان', 50], 'governorate' => ['المحافظة', 100], 'city' => ['المدينة', 100], 'area' => ['المنطقة', 150], 'street' => ['الشارع', 255], 'building_number' => ['رقم المبنى (اختياري)', 50], 'additional_details' => ['تفاصيل إضافية (اختياري)', 2000]] as $key => [$title, $limit])
            <label>{{ $en ? ['label'=>'Address label','governorate'=>'Governorate','city'=>'City','area'=>'Area','street'=>'Street','building_number'=>'Building number (optional)','additional_details'=>'Additional details (optional)'][$key] : $title }}<input name="{{ $key }}" maxlength="{{ $limit }}"
                    @required(!in_array($key, ['building_number', 'additional_details']))
                    aria-describedby="err-{{ $key }}"><small id="err-{{ $key }}" role="alert"></small></label>
        @endforeach
        <label><input type="checkbox" name="is_default"> {{ $en ? 'Default address' : 'العنوان الافتراضي' }}</label>
        <p role="alert" id="address-error"></p>
        <div class="st-controls"><button class="btn-primary">{{ $en ? 'Save address' : 'حفظ العنوان' }}</button><button type="button" class="st-button"
                id="address-close">{{ $en ? 'Cancel' : 'إلغاء' }}</button></div>
    </form>
</dialog>
