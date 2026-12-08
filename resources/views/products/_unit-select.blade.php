@php
    $unitOptions = ['Pcs', 'Unit', 'Set', 'Pak', 'Lusin', 'Rim', 'Box', 'Dus', 'Roll', 'Botol', 'Pasang', 'Meter', 'Kg', 'Liter'];
    $selectedUnit = old('unit', $selected ?? null);
    // Jaga data lama: kalau satuan barang tidak ada di daftar, tetap ditampilkan
    if ($selectedUnit && !in_array($selectedUnit, $unitOptions, true)) {
        array_unshift($unitOptions, $selectedUnit);
    }
@endphp
<select name="unit" class="form-select" required>
    <option value="">-- Pilih Satuan --</option>
    @foreach ($unitOptions as $u)
        <option value="{{ $u }}" {{ $selectedUnit === $u ? 'selected' : '' }}>{{ $u }}</option>
    @endforeach
</select>
