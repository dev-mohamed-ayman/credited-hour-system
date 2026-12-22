{{-- The batch size of a bulk print, remembered per page in the browser. --}}
<div class="form-group mb-3">
    <label for="batch_size" class="form-label">عدد الطلاب في الباتش الواحد</label>
    <input type="number" name="batch_size" id="batch_size" min="1" max="{{ \App\Support\PrintBatch::MAX_SIZE }}" step="1"
        value="{{ old('batch_size', \App\Support\PrintBatch::DEFAULT_SIZE) }}" required
        class="form-control @error('batch_size') is-invalid @enderror" style="max-width: 220px;"
        data-remember-key="print-batch-size:{{ $rememberKey }}">
    @error('batch_size')
        <div class="invalid-feedback">{{ $message }}</div>
    @else
        <div class="form-text">لو عدد الطلاب أكبر من كده، الطباعة هتتقسم على باتشات وتطبع كل باتش لوحده.</div>
    @enderror
</div>

<script>
    (function () {
        const input = document.getElementById('batch_size');
        const key = input.dataset.rememberKey;
        const remembered = window.localStorage.getItem(key);

        if (remembered && !@json($errors->has('batch_size'))) {
            input.value = remembered;
        }

        input.addEventListener('change', function () {
            if (input.checkValidity()) {
                window.localStorage.setItem(key, input.value);
            }
        });
    })();
</script>
