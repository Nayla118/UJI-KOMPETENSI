@php
    $promo = $promo ?? null;
    $editing = $promo !== null;

    // Nilai awal ditampilkan tanpa desimal supaya admin tinggal ketik angkanya.
    $trimNumber = function ($value, $percent = false) {
        if ($value === null || $value === '') {
            return '';
        }
        if ($percent) {
            return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
        }

        return (string) (int) round((float) $value);
    };

    $initialValue = old('discount_value', $promo ? $trimNumber($promo->discount_value, $promo->isPercent()) : '');
    $initialMaxDiscount = old('max_discount', $promo && $promo->max_discount !== null ? $trimNumber($promo->max_discount) : '');
    $initialMinTransaction = old('min_transaction', $promo ? $trimNumber($promo->min_transaction) : 0);
    $currentType = old('discount_type', $promo?->discount_type ?? 'percent');
    $advancedFields = ['usage_limit', 'per_user_limit', 'starts_at', 'expires_at', 'tour_package_id', 'destination_id'];
    $advancedHasError = collect($advancedFields)->contains(fn ($field) => $errors->has($field));
@endphp

<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
    {{-- Kode & status --}}
    <div class="p-8 pb-6 space-y-6">
        <div class="flex items-start justify-between gap-6 flex-wrap">
            <div>
                <h3 class="text-lg font-bold flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">sell</span>
                    Promo code
                </h3>
                <p class="text-sm text-slate-500">Codes are stored uppercase and validated entirely on the server.</p>
            </div>

            <div class="flex items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 px-4 py-2.5">
                <input type="hidden" name="is_active" value="0">
                <input id="is_active" name="is_active" value="1" type="checkbox" class="rounded border-slate-300 text-primary focus:ring-primary h-4 w-4" @checked(old('is_active', $promo?->is_active ?? true))>
                <label for="is_active" class="text-sm font-semibold text-slate-700 cursor-pointer">Active</label>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="flex flex-col gap-2">
                <label for="code" class="text-sm font-semibold text-slate-700">Code</label>
                <input id="code" name="code" value="{{ old('code', $promo?->code ?? '') }}" class="w-full rounded-lg border-slate-200 focus:border-primary focus:ring-primary text-sm p-2.5 uppercase @error('code') border-red-300 @enderror" placeholder="SUMMER10" type="text" required autocomplete="off">
                @error('code')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
            </div>

            <div class="flex flex-col gap-2">
                <label for="description" class="text-sm font-semibold text-slate-700">Description <span class="text-slate-400 font-normal">(optional)</span></label>
                <input id="description" name="description" value="{{ old('description', $promo?->description ?? '') }}" class="w-full rounded-lg border-slate-200 focus:border-primary focus:ring-primary text-sm p-2.5 @error('description') border-red-300 @enderror" placeholder="New year sale" type="text">
                @error('description')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    {{-- Diskon --}}
    <div class="px-8 py-6 bg-slate-50/60 border-y border-slate-100 space-y-5">
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <h3 class="text-sm font-bold text-slate-700 uppercase tracking-wide">Discount</h3>
            <p id="discount-value-preview" class="text-xs font-bold text-emerald-700"></p>
        </div>

        <div class="space-y-2">
            <label class="text-sm font-semibold text-slate-700">Discount type</label>
            <div class="flex gap-3 max-w-md">
                <label class="flex-1 cursor-pointer">
                    <input name="discount_type" value="percent" type="radio" class="peer sr-only" @checked($currentType === 'percent')>
                    <span class="flex items-center justify-center gap-2 text-sm font-semibold rounded-lg border border-slate-200 bg-white py-2.5 text-slate-600 transition-colors peer-checked:bg-primary peer-checked:border-primary peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-primary/30">
                        <span class="material-symbols-outlined text-[18px]">percent</span>
                        Percent (%)
                    </span>
                </label>
                <label class="flex-1 cursor-pointer">
                    <input name="discount_type" value="fixed" type="radio" class="peer sr-only" @checked($currentType === 'fixed')>
                    <span class="flex items-center justify-center gap-2 text-sm font-semibold rounded-lg border border-slate-200 bg-white py-2.5 text-slate-600 transition-colors peer-checked:bg-primary peer-checked:border-primary peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-primary/30">
                        <span class="material-symbols-outlined text-[18px]">payments</span>
                        Rupiah (Rp)
                    </span>
                </label>
            </div>
            @error('discount_type')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="flex flex-col gap-2">
                <label for="discount-value" class="text-sm font-semibold text-slate-700">Discount value</label>
                <div class="relative">
                    <input id="discount-value" name="discount_value" type="text" inputmode="numeric" required
                        value="{{ $initialValue }}"
                        placeholder="10"
                        class="w-full rounded-lg border-slate-200 focus:border-primary focus:ring-primary text-base font-semibold p-2.5 pr-14 @error('discount_value') border-red-300 @enderror">
                    <span id="discount-value-unit" class="absolute right-3 top-1/2 -translate-y-1/2 text-sm font-semibold text-slate-400">%</span>
                </div>

                {{-- Pilihan cepat supaya tidak perlu mengetik nominal --}}
                <div class="flex flex-wrap gap-2 pt-1">
                    <span data-preset-type="percent" class="inline-flex flex-wrap gap-2">
                        @foreach ([5, 10, 15, 20, 25, 50] as $preset)
                            <button type="button" data-preset-type="percent" data-preset-value="{{ $preset }}" class="rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-600 hover:border-primary hover:text-primary transition-colors">{{ $preset }}%</button>
                        @endforeach
                    </span>
                    <span data-preset-type="fixed" class="hidden inline-flex flex-wrap gap-2">
                        @foreach ([10000, 25000, 50000, 100000] as $preset)
                            <button type="button" data-preset-type="fixed" data-preset-value="{{ $preset }}" class="rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-600 hover:border-primary hover:text-primary transition-colors">Rp {{ number_format($preset, 0, ',', '.') }}</button>
                        @endforeach
                    </span>
                </div>

                <p class="text-xs text-slate-400">Type the number only — <span class="font-semibold">50000</span> becomes Rp 50.000.</p>
                @error('discount_value')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
            </div>

            <div id="max-discount-wrapper" class="flex flex-col gap-2">
                <label for="max-discount" class="text-sm font-semibold text-slate-700">Maximum discount <span class="text-slate-400 font-normal">(optional)</span></label>
                <input id="max-discount" name="max_discount" value="{{ $initialMaxDiscount }}" class="w-full rounded-lg border-slate-200 focus:border-primary focus:ring-primary text-sm p-2.5 @error('max_discount') border-red-300 @enderror" placeholder="200000" type="text" inputmode="numeric">
                <p class="text-xs text-slate-400">Caps a percent discount. Empty = no cap.</p>
                @error('max_discount')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
            </div>

            <div class="flex flex-col gap-2 md:col-span-2">
                <label for="min-transaction" class="text-sm font-semibold text-slate-700">Minimum transaction <span class="text-slate-400 font-normal">(optional)</span></label>
                <input id="min-transaction" name="min_transaction" value="{{ $initialMinTransaction }}" class="w-full rounded-lg border-slate-200 focus:border-primary focus:ring-primary text-sm p-2.5 @error('min_transaction') border-red-300 @enderror" placeholder="0" type="text" inputmode="numeric">
                <p class="text-xs text-slate-400">0 = no minimum spend.</p>
                @error('min_transaction')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    {{-- Pengaturan opsional --}}
    <details class="group" @if($advancedHasError) open @endif>
        <summary class="flex items-center justify-between gap-4 px-8 py-5 cursor-pointer list-none hover:bg-slate-50 transition-colors">
            <div>
                <p class="text-sm font-bold text-slate-700">More settings</p>
                <p class="text-xs text-slate-500">Usage limits, schedule, and which packages or destinations can use this code.</p>
            </div>
            <span class="material-symbols-outlined text-slate-400 transition-transform group-open:rotate-180">expand_more</span>
        </summary>

        <div class="px-8 pb-8 grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="flex flex-col gap-2">
                <label for="usage_limit" class="text-sm font-semibold text-slate-700">Total usage limit</label>
                <input id="usage_limit" name="usage_limit" value="{{ old('usage_limit', $promo?->usage_limit ?? '') }}" class="w-full rounded-lg border-slate-200 focus:border-primary focus:ring-primary text-sm p-2.5 @error('usage_limit') border-red-300 @enderror" placeholder="Empty = unlimited" type="number" min="1">
                @error('usage_limit')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
            </div>

            <div class="flex flex-col gap-2">
                <label for="per_user_limit" class="text-sm font-semibold text-slate-700">Limit per user</label>
                <input id="per_user_limit" name="per_user_limit" value="{{ old('per_user_limit', $promo?->per_user_limit ?? 1) }}" class="w-full rounded-lg border-slate-200 focus:border-primary focus:ring-primary text-sm p-2.5 @error('per_user_limit') border-red-300 @enderror" type="number" min="1" required>
                @error('per_user_limit')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
            </div>

            <div class="flex flex-col gap-2">
                <label for="starts_at" class="text-sm font-semibold text-slate-700">Starts at</label>
                <input id="starts_at" name="starts_at" value="{{ old('starts_at', $promo?->starts_at?->format('Y-m-d\TH:i') ?? '') }}" class="w-full rounded-lg border-slate-200 focus:border-primary focus:ring-primary text-sm p-2.5 @error('starts_at') border-red-300 @enderror" type="datetime-local">
                <p class="text-xs text-slate-400">Empty = active immediately.</p>
                @error('starts_at')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
            </div>

            <div class="flex flex-col gap-2">
                <label for="expires_at" class="text-sm font-semibold text-slate-700">Expires at</label>
                <input id="expires_at" name="expires_at" value="{{ old('expires_at', $promo?->expires_at?->format('Y-m-d\TH:i') ?? '') }}" class="w-full rounded-lg border-slate-200 focus:border-primary focus:ring-primary text-sm p-2.5 @error('expires_at') border-red-300 @enderror" type="datetime-local">
                <p class="text-xs text-slate-400">Empty = never expires.</p>
                @error('expires_at')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
            </div>

            <div class="flex flex-col gap-2">
                <label for="tour_package_id" class="text-sm font-semibold text-slate-700">Restrict to tour package</label>
                <select id="tour_package_id" name="tour_package_id" class="w-full rounded-lg border-slate-200 focus:border-primary focus:ring-primary text-sm p-2.5 @error('tour_package_id') border-red-300 @enderror">
                    <option value="">All packages</option>
                    @foreach($packages as $package)
                        <option value="{{ $package->id }}" @selected((string) old('tour_package_id', $promo?->tour_package_id ?? '') === (string) $package->id)>{{ $package->title }}</option>
                    @endforeach
                </select>
                @error('tour_package_id')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
            </div>

            <div class="flex flex-col gap-2">
                <label for="destination_id" class="text-sm font-semibold text-slate-700">Restrict to destination</label>
                <select id="destination_id" name="destination_id" class="w-full rounded-lg border-slate-200 focus:border-primary focus:ring-primary text-sm p-2.5 @error('destination_id') border-red-300 @enderror">
                    <option value="">All destinations</option>
                    @foreach($destinations as $destination)
                        <option value="{{ $destination->id }}" @selected((string) old('destination_id', $promo?->destination_id ?? '') === (string) $destination->id)>{{ $destination->name }}</option>
                    @endforeach
                </select>
                @error('destination_id')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
            </div>
        </div>
    </details>

    <div class="px-8 py-5 flex items-center justify-end gap-3 border-t border-slate-100">
        <a href="{{ route('admin.promos.index') }}" class="px-6 py-2.5 rounded-lg text-sm font-bold text-slate-600 hover:bg-slate-100 transition-colors">Cancel</a>
        <button type="submit" class="px-8 py-2.5 rounded-lg text-sm font-bold text-white bg-primary shadow-lg shadow-primary/25 hover:bg-primary/90 transition-all flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px]">check_circle</span>
            {{ $editing ? 'Save changes' : 'Create promo' }}
        </button>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        const typeRadios = Array.from(document.querySelectorAll('input[name="discount_type"]'));
        const valueField = document.getElementById('discount-value');
        const unitLabel = document.getElementById('discount-value-unit');
        const preview = document.getElementById('discount-value-preview');
        const maxDiscount = document.getElementById('max-discount');
        const maxDiscountWrapper = document.getElementById('max-discount-wrapper');
        const minTransaction = document.getElementById('min-transaction');
        const presetGroups = Array.from(document.querySelectorAll('[data-preset-type]')).filter((el) => el.tagName === 'SPAN');
        const presetButtons = Array.from(document.querySelectorAll('button[data-preset-value]'));
        const form = valueField ? valueField.form : null;
        if (!typeRadios.length || !valueField || !form) return;

        const digits = (value) => String(value ?? '').replace(/[^\d]/g, '');
        const grouped = (value) => digits(value).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        const rupiah = (value) => 'Rp ' + grouped(value || 0);
        const isPercent = () => (typeRadios.find((radio) => radio.checked)?.value ?? 'percent') === 'percent';

        // Persen: angka + maksimal dua desimal. Rupiah: angka saja.
        function cleanPercent(raw) {
            const text = String(raw ?? '').replace(/,/g, '.').replace(/[^\d.]/g, '');
            const parts = text.split('.');
            const whole = digits(parts.shift() || '');
            if (!parts.length) return whole;
            return whole + '.' + digits(parts.join('')).slice(0, 2);
        }

        function cleanValue(raw) {
            return isPercent() ? cleanPercent(raw) : digits(raw);
        }

        // Keep the caret where the user is typing while the digits get separated.
        function formatField(field, formatter) {
            if (!field) return;
            const caret = field.selectionStart ?? field.value.length;
            const digitsBefore = digits(field.value.slice(0, caret)).length;
            field.value = formatter(field.value);
            let position = 0;
            let seen = 0;
            while (position < field.value.length && seen < digitsBefore) {
                if (/\d/.test(field.value[position])) seen++;
                position++;
            }
            field.setSelectionRange(position, position);
        }

        function refresh() {
            const percent = isPercent();
            unitLabel.textContent = percent ? '%' : 'Rp';
            valueField.setAttribute('inputmode', percent ? 'decimal' : 'numeric');
            valueField.placeholder = percent ? '10' : '50000';

            // Batas maksimum hanya relevan untuk diskon persen.
            if (maxDiscountWrapper) {
                // Inline style dipakai karena urutan utilitas display Tailwind bisa berbeda.
                maxDiscountWrapper.style.display = percent ? '' : 'none';
                maxDiscountWrapper.classList.toggle('hidden', !percent);
            }

            const amount = cleanValue(valueField.value);
            const cap = digits(maxDiscount.value);
            const minimum = digits(minTransaction.value);

            syncPresets(percent, amount);

            if (!amount || Number(amount) <= 0) {
                preview.textContent = '';
                return;
            }

            let text = percent
                ? 'Potongan ' + amount + '%' + (cap ? ' (maks ' + rupiah(cap) + ')' : '')
                : 'Potongan ' + rupiah(amount);
            if (Number(minimum) > 0) text += ' · min. ' + rupiah(minimum);
            preview.textContent = text;
        }

        // Chip nominal cepat: hanya tampil untuk tipe yang sedang dipilih.
        function syncPresets(percent, amount) {
            const activeType = percent ? 'percent' : 'fixed';
            presetGroups.forEach((group) => {
                const show = group.dataset.presetType === activeType;
                group.style.display = show ? 'inline-flex' : 'none';
                group.classList.toggle('hidden', !show);
            });
            presetButtons.forEach((button) => {
                const active = button.dataset.presetType === activeType && button.dataset.presetValue === amount;
                button.classList.toggle('border-primary', active);
                button.classList.toggle('bg-primary', active);
                button.classList.toggle('text-white', active);
                button.classList.toggle('text-slate-600', !active);
            });
        }

        presetButtons.forEach((button) => {
            button.addEventListener('click', () => {
                valueField.value = button.dataset.presetValue;
                formatField(valueField, (value) => (isPercent() ? cleanPercent(value) : grouped(value)));
                refresh();
                valueField.focus();
            });
        });

        valueField.addEventListener('input', () => {
            formatField(valueField, (value) => (isPercent() ? cleanPercent(value) : grouped(value)));
            refresh();
        });

        [maxDiscount, minTransaction].forEach((field) => {
            if (!field) return;
            field.addEventListener('input', () => {
                formatField(field, grouped);
                refresh();
            });
        });

        typeRadios.forEach((radio) => {
            radio.addEventListener('change', () => {
                formatField(valueField, (value) => (isPercent() ? cleanPercent(value) : grouped(value)));
                refresh();
            });
        });

        // Kirim angka polos supaya validasi di server tetap sederhana.
        form.addEventListener('submit', () => {
            valueField.value = cleanValue(valueField.value);
            if (maxDiscount) maxDiscount.value = isPercent() ? digits(maxDiscount.value) : '';
            if (minTransaction) minTransaction.value = digits(minTransaction.value) || '0';
        });

        formatField(valueField, (value) => (isPercent() ? cleanPercent(value) : grouped(value)));
        formatField(maxDiscount, grouped);
        formatField(minTransaction, grouped);
        refresh();
    })();
</script>
@endpush
