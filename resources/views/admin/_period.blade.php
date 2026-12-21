{{-- Pemilih periode (dan status opsional). Variabel: $routeName, $periods, $selected, opsional $statusOptions, $status --}}
<form method="GET" action="{{ route($routeName) }}" class="d-flex flex-wrap align-items-end gap-3 mb-3">
    <div>
        <label class="form-label small text-muted mb-1" for="periode">Periode</label>
        <select name="periode" id="periode" class="form-select" onchange="this.form.submit()">
            @foreach($periods as $p)
                <option value="{{ $p->id }}" {{ (string) $p->id === (string) $selected ? 'selected' : '' }}>{{ $p->nama_periode }}</option>
            @endforeach
            <option value="all" {{ $selected === 'all' ? 'selected' : '' }}>Semua waktu</option>
        </select>
    </div>
    @isset($statusOptions)
    <div>
        <label class="form-label small text-muted mb-1" for="status">Status</label>
        <select name="status" id="status" class="form-select" onchange="this.form.submit()">
            @foreach($statusOptions as $value => $text)
                <option value="{{ $value }}" {{ (string) $value === (string) $status ? 'selected' : '' }}>{{ $text }}</option>
            @endforeach
        </select>
    </div>
    @endisset
    @if(!empty($csvRoute))
        <a class="btn btn-outline-secondary ms-auto" href="{{ route($routeName, array_merge(request()->query(), ['export' => 'csv'])) }}">Ekspor CSV</a>
    @endif
    <noscript><button class="btn btn-primary">Tampilkan</button></noscript>
</form>
