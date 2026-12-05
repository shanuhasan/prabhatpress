{{-- Shared Item form fields (create + edit). Expects $item. --}}
<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="name">Item / Particular name*</label>
                    <input type="text" name="name" id="name" maxlength="255" autofocus
                        value="{{ old('name', $item->name) }}" placeholder="e.g. VISITING CARD"
                        class="form-control text-to-upper @error('name') is-invalid @enderror">
                    @error('name')
                        <p class="invalid-feedback">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="col-md-3">
                <div class="mb-3">
                    <label for="rate">Default rate (₹ per qty)</label>
                    <input type="number" name="rate" id="rate" min="0" step="0.01"
                        value="{{ old('rate', $item->rate !== null ? rtrim(rtrim(number_format($item->rate, 2, '.', ''), '0'), '.') : '') }}"
                        placeholder="Optional" class="form-control @error('rate') is-invalid @enderror">
                    @error('rate')
                        <p class="invalid-feedback">{{ $message }}</p>
                    @enderror
                    <small class="text-muted">If set, picking this item fills Amount = rate × qty.</small>
                </div>
            </div>

            <div class="col-md-3">
                <div class="mb-3">
                    <label for="status">Status*</label>
                    @php $status = (int) old('status', $item->status ?? 1); @endphp
                    <select name="status" id="status" class="form-control @error('status') is-invalid @enderror">
                        <option value="1" {{ $status === 1 ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ $status === 0 ? 'selected' : '' }}>Inactive</option>
                    </select>
                    @error('status')
                        <p class="invalid-feedback">{{ $message }}</p>
                    @enderror
                    <small class="text-muted">Inactive items are hidden from new orders.</small>
                </div>
            </div>
        </div>
    </div>
</div>
