@php
    $extraRows = old('extra_items_present') ? old('extra_items', []) : $consumption->extraItems->map(fn ($item) => [
        'id' => $item->id, 'title' => $item->title, 'bill_type' => $item->bill_type, 'source_key' => $item->source_key,
        'direction' => $item->amount < 0 ? 'subtract' : 'add', 'amount' => (string) abs($item->amount),
    ])->values()->all();
@endphp
<section id="extra-bill-items" class="card shadow-sm mb-4">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h6 class="mb-0">اقلام موردی این دوره</h6>
        <button type="button" class="btn btn-sm btn-outline-primary" id="add-extra-item">افزودن ردیف</button>
    </div>
    <div class="card-body">
        <input type="hidden" name="extra_items_present" value="1" disabled>
        <div id="extra-item-rows"></div>
        <output id="extra-item-totals" class="fw-bold"></output>
    </div>
</section>
<template id="extra-item-template">
    <div class="row g-2 align-items-end mb-3 extra-item-row">
        <label class="col-md-3">عنوان قلم<input data-key="title" required maxlength="255" class="form-control"></label>
        <label class="col-md-3">اعمال روی قبض<select data-key="bill_type" required class="form-select"></select></label>
        <label class="col-md-2">نوع اثر<select data-key="direction" class="form-select"><option value="add">افزایشی</option><option value="subtract">کاهشی</option></select></label>
        <label class="col-md-3">مبلغ (ریال)<input data-key="amount" required inputmode="numeric" dir="ltr" class="form-control"></label>
        <input type="hidden" data-key="source_key">
        <input type="hidden" data-key="id">
        <div class="col-md-1"><button type="button" class="btn btn-outline-danger remove-extra">حذف</button></div>
    </div>
</template>
<script>
(() => {
    const rows = document.getElementById('extra-item-rows');
    const labels = {energy: 'انرژی', transit: 'ترانزیت', unified: 'صورتحساب اصلی'};
    const structure = document.getElementById('billing_structure_type');
    const targets = () => structure.value === '2' ? ['unified'] : ['energy', 'transit'];
    const field = (row, key) => row.querySelector('[data-key="' + key + '"]');
    const digits = value => value.replace(/[۰-۹]/g, c => String(c.charCodeAt(0) - 1776))
        .replace(/[٠-٩]/g, c => String(c.charCodeAt(0) - 1632)).replace(/[,٬]/g, '').trim();
    function updateTotals() {
        const sums = {energy: 0n, transit: 0n, unified: 0n};
        for (const row of rows.children) {
            const amount = digits(field(row, 'amount').value);
            const target = field(row, 'bill_type').value;
            if (target && /^\d{1,18}$/.test(amount)) {
                sums[target] += BigInt(amount) * (field(row, 'direction').value === 'subtract' ? -1n : 1n);
            }
        }
        document.getElementById('extra-item-totals').textContent = targets().map(type =>
            'جمع ' + labels[type] + '‌: ' + sums[type].toLocaleString('fa-IR') + ' ریال').join('  |  ');
    }
    function setTarget(row, value) {
        const select = field(row, 'bill_type');
        select.replaceChildren();
        if (structure.value !== '2' || value !== 'unified') select.add(new Option('انتخاب قبض', ''));
        for (const type of targets()) select.add(new Option(labels[type], type));
        select.value = targets().includes(value) ? value : '';
    }
    let index = 0;
    function addRow(data = {}) {
        const row = document.getElementById('extra-item-template').content.firstElementChild.cloneNode(true);
        for (const input of row.querySelectorAll('[data-key]')) {
            const key = input.dataset.key;
            input.name = 'extra_items[' + index + '][' + key + ']';
            if (data[key] != null) input.value = data[key];
        }
        setTarget(row, data.bill_type ?? (structure.value === '2' ? 'unified' : ''));
        index++;
        rows.append(row);
        updateTotals();
        return row;
    }
    for (const data of Object.values(@js($extraRows) || {})) {
        if (data && typeof data === 'object') addRow(data);
    }
    updateTotals();
    document.querySelector('[name="extra_items_present"]').disabled = false;
    document.getElementById('add-extra-item').onclick = () => field(addRow(), 'title').focus();
    rows.addEventListener('input', updateTotals);
    rows.addEventListener('change', event => {
        if (event.target.dataset.key === 'bill_type') field(event.target.closest('.extra-item-row'), 'source_key').value = '';
        updateTotals();
    });
    rows.addEventListener('click', event => {
        if (event.target.matches('.remove-extra')) {
            event.target.closest('.extra-item-row').remove();
            updateTotals();
        }
    });
    structure.addEventListener('extra-targets-changed', () => {
        for (const row of rows.children) {
            const previous = field(row, 'bill_type').value;
            if (!targets().includes(previous)) field(row, 'source_key').value = '';
            setTarget(row, previous);
        }
        updateTotals();
    });
    document.addEventListener('click', event => {
        const button = event.target.closest('[data-apply-extra]');
        if (!button) return;
        const input = button.closest('.input-group').querySelector('input');
        const amount = digits(input.value);
        if (!/^-?\d{1,18}$/.test(amount) || BigInt(amount) === 0n) {
            input.focus();
            return;
        }
        const source = input.dataset.key;
        const target = structure.value === '2' ? 'unified' : (source === 'transit_adjustment' ? 'transit' : 'energy');
        const existing = Array.from(rows.children).find(row =>
            field(row, 'source_key').value === source && field(row, 'bill_type').value === target);
        const row = existing || addRow({title: button.dataset.applyExtra, bill_type: target, source_key: source});
        field(row, 'amount').value = amount.replace(/^-/, '');
        field(row, 'direction').value = amount.startsWith('-') ? 'subtract' : 'add';
        updateTotals();
        field(row, 'amount').focus();
    });
})();
</script>
