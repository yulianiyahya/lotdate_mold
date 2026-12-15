@php $m = $mold ?? null; @endphp

<form method="POST" action="{{ $action }}">
    @csrf
    @if ($m)
        @method('PUT')
    @endif

    <div class="grid-2">
        <div class="field">
            <label for="no_mold">No Mold</label>
            <input type="text" id="no_mold" name="no_mold"
                   value="{{ old('no_mold', $m?->no_mold) }}" placeholder="Contoh: 213">
            <div class="hint">Tidak boleh sama dengan mold aktif lain.</div>
            @error('no_mold') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label for="part_name">Part name</label>
            <input type="text" id="part_name" name="part_name"
                   value="{{ old('part_name', $m?->part_name) }}" required>
            @error('part_name') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label for="part_no">Part no</label>
            <input type="text" id="part_no" name="part_no"
                   value="{{ old('part_no', $m?->part_no) }}">
            <div class="hint">Kalau lebih dari satu, pisahkan dengan koma.</div>
            @error('part_no') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label for="customer">Customer</label>
            <input type="text" id="customer" name="customer"
                   value="{{ old('customer', $m?->customer) }}">
            @error('customer') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label for="project">Project</label>
            <input type="text" id="project" name="project"
                   value="{{ old('project', $m?->project) }}">
            @error('project') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label for="category">Kategori</label>
            <select id="category" name="category">
                <option value="">- Pilih kategori -</option>
                @foreach ($categories as $c)
                    <option value="{{ $c }}" {{ old('category', $m?->category) === $c ? 'selected' : '' }}>{{ $c }}</option>
                @endforeach
            </select>
            @error('category') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label for="name_tag_kmi">Name Tag KMI</label>
            <input type="text" id="name_tag_kmi" name="name_tag_kmi"
                   value="{{ old('name_tag_kmi', $m?->name_tag_kmi) }}">
            @error('name_tag_kmi') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label for="spec">Spec</label>
            <input type="text" id="spec" name="spec"
                   value="{{ old('spec', $m?->spec) }}">
            @error('spec') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label for="type">Tipe</label>
            <input type="text" id="type" name="type"
                   value="{{ old('type', $m?->type) }}">
            @error('type') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label for="location">Lokasi</label>
            <input type="text" id="location" name="location"
                   value="{{ old('location', $m?->location) }}">
            @error('location') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label for="location_yearly_expired">Lokasi per tahun expired</label>
            <input type="text" id="location_yearly_expired" name="location_yearly_expired"
                   value="{{ old('location_yearly_expired', $m?->location_yearly_expired) }}">
            @error('location_yearly_expired') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label for="kebutuhan">Kebutuhan (pcs)</label>
            <input type="number" min="0" id="kebutuhan" name="kebutuhan"
                   value="{{ old('kebutuhan', $m?->kebutuhan) }}">
            @error('kebutuhan') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label for="supplier">Supplier</label>
            <input type="text" id="supplier" name="supplier"
                   value="{{ old('supplier', $m?->supplier) }}">
            @error('supplier') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label for="last_replaced_date">Penggantian terakhir</label>
            <input type="date" id="last_replaced_date" name="last_replaced_date" max="{{ now()->toDateString() }}"
                   value="{{ old('last_replaced_date', $m?->last_replaced_date?->toDateString()) }}" required>
            @error('last_replaced_date') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label for="frequency_value">Frekuensi penggantian</label>
            <div style="display:flex; gap:8px;">
                <input type="number" min="1" id="frequency_value" name="frequency_value"
                       value="{{ old('frequency_value', $m?->frequency_value ?? 1) }}" required>
                <select id="frequency_unit" name="frequency_unit" required>
                    @foreach ($units as $u)
                        <option value="{{ $u }}" {{ old('frequency_unit', $m?->frequency_unit ?? 'Year') === $u ? 'selected' : '' }}>
                            {{ \App\Models\Mold::UNITS[$u] }}
                        </option>
                    @endforeach
                </select>
            </div>
            @error('frequency_value') <div class="error">{{ $message }}</div> @enderror
            @error('frequency_unit') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label for="lead_time_value">Lead time (mulai warning)</label>
            <div style="display:flex; gap:8px;">
                <input type="number" min="1" id="lead_time_value" name="lead_time_value"
                       value="{{ old('lead_time_value', $m?->lead_time_value ?? 2) }}" required>
                <select id="lead_time_unit" name="lead_time_unit" required>
                    @foreach ($units as $u)
                        <option value="{{ $u }}" {{ old('lead_time_unit', $m?->lead_time_unit ?? 'Month') === $u ? 'selected' : '' }}>
                            {{ \App\Models\Mold::UNITS[$u] }}
                        </option>
                    @endforeach
                </select>
            </div>
            @error('lead_time_value') <div class="error">{{ $message }}</div> @enderror
            @error('lead_time_unit') <div class="error">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="field">
        <label for="due_preview">Jatuh tempo berikutnya</label>
        <input type="text" id="due_preview" value="Dihitung otomatis" readonly>
        <div class="hint">Dihitung dari tanggal penggantian terakhir + frekuensi (Hari / Bulan / Tahun).</div>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Simpan mold</button>
        <a href="{{ route('molds.index') }}" class="btn">Batal</a>
    </div>
</form>

<script>
    (function () {
        const date = document.getElementById('last_replaced_date');
        const val  = document.getElementById('frequency_value');
        const unit = document.getElementById('frequency_unit');
        const out  = document.getElementById('due_preview');

        const pad = n => String(n).padStart(2, '0');

        function update() {
            const n = parseInt(val.value, 10);
            if (!date.value || !n) { out.value = 'Dihitung otomatis'; return; }

            const [y, mo, d] = date.value.split('-').map(Number);
            let r;

            if (unit.value === 'Year') {
                const lastDay = new Date(y + n, mo, 0).getDate();
                r = new Date(y + n, mo - 1, Math.min(d, lastDay));
            } else if (unit.value === 'Month') {
                const lastDay = new Date(y, mo - 1 + n + 1, 0).getDate();
                r = new Date(y, mo - 1 + n, Math.min(d, lastDay));
            } else {
                r = new Date(y, mo - 1, d + n);
            }

            out.value = pad(r.getDate()) + '/' + pad(r.getMonth() + 1) + '/' + r.getFullYear();
        }

        [date, val, unit].forEach(el => el.addEventListener('input', update));
        unit.addEventListener('change', update);
        update();
    })();
</script>