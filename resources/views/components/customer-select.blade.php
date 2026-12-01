@props([
'customers' => [],
'selected' => null,
'name' => 'customer_id',
'id' => null,
'placeholder' => 'انتخاب یا جستجوی مشترک صنعتی...',
'required' => false,
'allowAll' => false,
'allLabel' => 'همه مشترکین صنعتی'
])

<select
    name="{{ $name }}"
    id="{{ $id ?? $name }}"
    {{ $required ? 'required' : '' }}
    {{ $attributes->merge(['class' => 'form-select select-customer searchable-select']) }}
>
    @if($allowAll)
        <option value="">{{ $allLabel }}</option>
    @elseif(!$required)
        <option value="">{{ $placeholder }}</option>
    @endif

    @foreach($customers as $cust)
        @php
            $code = $cust->subscription_code ?? $cust->billing_id ?? $cust->code ?? null;
            $label = $code ? "{$cust->name} (اشتراک: {$code})" : $cust->name;
        @endphp
        <option
            value="{{ $cust->id }}"
            data-custom-properties="{{ $code ?? '' }}"
            {{ (string) $selected === (string) $cust->id ? 'selected' : '' }}
        >
            {{ $label }}
        </option>
    @endforeach
</select>
