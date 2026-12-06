<x-layouts.dashboard
    role="admin"
    :brand-name="$storeName"
    title="Voucher & Kode Promo"
    subtitle="Buat kode promo diskon nominal, persentase, atau potongan ongkir untuk meningkatkan konversi."
    active="vouchers"
>
    @if($errors->any())
        <div role="alert" class="mb-6 rounded-xl border border-accent/30 bg-accent-tint p-4 text-xs text-accent">
            <ul class="list-disc space-y-0.5 pl-4">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-[360px_1fr]">
        {{-- Create Form --}}
        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">+ Buat Voucher Baru</h2>
            <form method="POST" action="{{ route('admin.vouchers.store') }}" class="mt-4 space-y-3.5">
                @csrf
                <div>
                    <label for="v-code" class="label-editorial">Kode Voucher *</label>
                    <input id="v-code" type="text" name="code" value="{{ old('code') }}" placeholder="THRIFT20" required class="input-editorial font-mono uppercase">
                </div>
                <div>
                    <label for="v-name" class="label-editorial">Nama Promo *</label>
                    <input id="v-name" type="text" name="name" value="{{ old('name') }}" placeholder="Diskon Akhir Pekan" required class="input-editorial">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="v-type" class="label-editorial">Tipe *</label>
                        <select id="v-type" name="type" class="input-editorial">
                            <option value="fixed" @selected(old('type') === 'fixed')>Nominal (Rp)</option>
                            <option value="percent" @selected(old('type') === 'percent')>Persen (%)</option>
                            <option value="free_shipping" @selected(old('type') === 'free_shipping')>Potong Ongkir (Rp)</option>
                        </select>
                    </div>
                    <div>
                        <label for="v-val" class="label-editorial">Nilai *</label>
                        <input id="v-val" type="number" name="value" min="1" value="{{ old('value') }}" placeholder="20000 / 15" required class="input-editorial">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="v-min" class="label-editorial">Min. Belanja (Rp)</label>
                        <input id="v-min" type="number" name="min_order" min="0" value="{{ old('min_order', 0) }}" class="input-editorial">
                    </div>
                    <div>
                        <label for="v-max" class="label-editorial">Maks. Diskon (opsional)</label>
                        <input id="v-max" type="number" name="max_discount" min="0" value="{{ old('max_discount') }}" placeholder="50000" class="input-editorial">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="v-limit" class="label-editorial">Kuota Pakai</label>
                        <input id="v-limit" type="number" name="usage_limit" min="1" value="{{ old('usage_limit') }}" placeholder="Tak terbatas" class="input-editorial">
                    </div>
                    <div>
                        <label for="v-exp" class="label-editorial">Kedaluwarsa</label>
                        <input id="v-exp" type="date" name="expires_at" value="{{ old('expires_at') }}" class="input-editorial">
                    </div>
                </div>
                <button type="submit" class="btn-primary w-full py-2.5 text-xs">Simpan Voucher</button>
            </form>
        </section>

        {{-- List --}}
        <section class="card-surface overflow-hidden">
            @if($vouchers->isEmpty())
                <div class="p-8 text-center text-xs text-ink-muted">Belum ada voucher promo.</div>
            @else
                <div class="overflow-x-auto">
                    <table class="table-editorial text-xs">
                        <thead>
                            <tr>
                                <th>Kode & Nama</th>
                                <th>Diskon</th>
                                <th>Syarat</th>
                                <th>Terpakai</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($vouchers as $v)
                                <tr>
                                    <td>
                                        <p class="font-mono font-extrabold text-ink">{{ $v->code }}</p>
                                        <p class="text-[11px] text-ink-muted">{{ $v->name }}</p>
                                    </td>
                                    <td class="whitespace-nowrap font-bold text-accent tabular-nums">
                                        @if($v->type === 'percent')
                                            {{ $v->value }}%
                                            @if($v->max_discount) <span class="block text-[10px] font-normal text-ink-muted">maks Rp {{ number_format($v->max_discount, 0, ',', '.') }}</span> @endif
                                        @elseif($v->type === 'free_shipping')
                                            Ongkir s/d Rp {{ number_format($v->value, 0, ',', '.') }}
                                        @else
                                            Rp {{ number_format($v->value, 0, ',', '.') }}
                                        @endif
                                    </td>
                                    <td class="text-[11px] text-ink-muted">
                                        Min. Rp {{ number_format($v->min_order, 0, ',', '.') }}
                                        @if($v->expires_at)
                                            <span class="block">Exp: {{ $v->expires_at->format('d M Y') }}</span>
                                        @endif
                                    </td>
                                    <td class="tabular-nums">{{ $v->used_count }}{{ $v->usage_limit ? ' / ' . $v->usage_limit : '' }}</td>
                                    <td>
                                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $v->is_active ? 'bg-sage-tint text-sage' : 'bg-surface-muted text-ink-muted' }}">
                                            {{ $v->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="flex gap-1.5">
                                            <form method="POST" action="{{ route('admin.vouchers.toggle', $v) }}">
                                                @csrf
                                                @method('PUT')
                                                <button type="submit" class="btn-editorial-sm border border-border-strong bg-surface text-ink">{{ $v->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.vouchers.destroy', $v) }}" onsubmit="return confirm('Hapus voucher {{ $v->code }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-editorial-sm bg-accent text-white">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-4">{{ $vouchers->links() }}</div>
            @endif
        </section>
    </div>
</x-layouts.dashboard>
