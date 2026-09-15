<style>
    .btn-custom-green { background-color: #1a4d2e; color: white; border: none; }
    .btn-custom-green:hover { background-color: #133a22; color: white; }
    .text-custom-brown { color: #8b5a2b; }
</style>

<div class="mb-3">
    <label class="form-label fw-medium text-custom-brown">کد تعرفه <span class="text-danger">*</span></label>
    <input type="text" name="code" class="form-control" value="{{ old('code', $tariff->code ?? '') }}" placeholder="مثلاً: 101" required>
</div>

<div class="mb-3">
    <label class="form-label fw-medium text-custom-brown">نام تعرفه <span class="text-danger">*</span></label>
    <input type="text" name="name" class="form-control" value="{{ old('name', $tariff->name ?? '') }}" placeholder="مثلاً: تعرفه صنعتی" required>
</div>

<div class="mb-4">
    <label class="form-label fw-medium text-custom-brown">ضریب ECA (اختیاری)</label>
    <input type="number" step="0.0001" name="eca_coefficient" class="form-control" value="{{ old('eca_coefficient', $tariff->eca_coefficient ?? '') }}" placeholder="مثلاً: 1.2500">
</div>

<div class="d-grid mt-4">
    <button type="submit" class="btn btn-custom-green btn-wave btn-lg shadow-sm">
        {{ $buttonText ?? 'ذخیره اطلاعات' }}
    </button>
</div>
