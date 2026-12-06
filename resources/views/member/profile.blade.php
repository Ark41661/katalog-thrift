@php
    $followedPartners = $followedPartners ?? collect();
    $tab = in_array($activeTab ?? 'profile', ['profile', 'addresses', 'orders', 'following', 'quests', 'activity'], true)
        ? ($activeTab ?? 'profile')
        : 'profile';
    $questPercent = $totalQuests > 0 ? round(($doneQuests / $totalQuests) * 100) : 0;
@endphp
<x-layouts.public title="Profil Saya" :store-name="$storeName">
    <section class="container-editorial py-8 lg:py-10">
        @if($errors->any())
            <div role="alert" class="mb-6 rounded-xl border border-accent/30 bg-accent-tint p-4 text-xs text-accent">
                <p class="font-bold">Periksa kembali data kamu:</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-4">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid items-start gap-6 lg:grid-cols-[270px_1fr]">
            {{-- SIDEBAR PROFILE CARD --}}
            <aside class="card-surface p-5 lg:sticky lg:top-20 lg:max-h-[calc(100vh-6rem)] lg:overflow-y-auto lg:overscroll-contain">
                <div class="text-center">
                    <div class="mx-auto flex h-18 w-18 items-center justify-center rounded-full bg-charcoal text-2xl font-extrabold text-white">
                        {{ strtoupper(mb_substr($user->name ?? 'M', 0, 1)) }}
                    </div>
                    <h1 class="mt-3 text-base font-extrabold text-ink">{{ $user->name }}</h1>
                    <p class="text-xs text-ink-muted">{{ $user->email }}</p>
                    <p class="mt-2 inline-flex items-center gap-1 rounded-full bg-amber-100 px-3 py-0.5 text-xs font-bold text-amber-800">
                        {{ $user->tier_badge }} {{ $user->tier_name }} · {{ number_format($user->points ?? 0) }} pts
                    </p>

                    <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-surface-muted">
                        <div class="h-full rounded-full bg-accent transition-all" style="width: {{ $questPercent }}%"></div>
                    </div>
                    <p class="mt-1.5 text-[11px] text-ink-muted">{{ $doneQuests }}/{{ $totalQuests }} misi selesai</p>
                </div>

                <details open class="mt-5 border-t border-border pt-4">
                    <summary class="flex cursor-pointer list-none items-center justify-between px-3 pb-2 text-[11px] font-bold tracking-widest text-ink-muted uppercase hover:text-ink">
                        <span>Menu Akun</span>
                        <span>▾</span>
                    </summary>
                    <nav aria-label="Menu profil" class="space-y-1">
                        @php
                            $tabs = [
                                'profile'   => ['label' => 'Informasi Akun',  'count' => null],
                                'addresses' => ['label' => 'Buku Alamat',     'count' => $addresses->count()],
                                'orders'    => ['label' => 'Pesanan Terbaru', 'count' => $recentOrders->count()],
                                'following' => ['label' => 'Toko Diikuti',    'count' => $followedPartners->count()],
                                'quests'    => ['label' => 'Misi & Badges',   'count' => $badges->count()],
                                'activity'  => ['label' => 'Riwayat Poin',    'count' => null],
                            ];
                        @endphp
                        @foreach($tabs as $key => $meta)
                            <button
                                type="button"
                                data-tab-btn="{{ $key }}"
                                onclick="switchProfileTab('{{ $key }}')"
                                class="flex w-full items-center justify-between rounded-lg px-3 py-2.5 text-left text-xs font-bold transition-colors {{ $tab === $key ? 'bg-accent-tint text-accent' : 'text-ink-muted hover:bg-surface-muted hover:text-ink' }}"
                            >
                                <span>{{ $meta['label'] }}</span>
                                @if($meta['count'] !== null)
                                    <span class="rounded-full bg-surface-muted px-2 py-0.5 text-[10px] font-bold text-ink">{{ $meta['count'] }}</span>
                                @endif
                            </button>
                        @endforeach
                    </nav>
                </details>

                <div class="mt-4 space-y-1 border-t border-border pt-4 text-xs font-semibold">
                    <a href="{{ route('orders.index') }}" class="block rounded-lg px-3 py-2 text-ink-muted hover:bg-surface-muted hover:text-ink">Semua Pesanan →</a>
                    <a href="{{ route('wishlist.index') }}" class="block rounded-lg px-3 py-2 text-ink-muted hover:bg-surface-muted hover:text-ink">Wishlist →</a>
                    <a href="{{ route('member.chat.index') }}" class="block rounded-lg px-3 py-2 text-ink-muted hover:bg-surface-muted hover:text-ink">Chat Toko →</a>
                </div>
            </aside>

            {{-- MAIN PANEL --}}
            <div class="space-y-6">
                {{-- TAB 1: PROFILE INFO --}}
                <section id="tab-profile" data-tab-panel="profile" class="card-surface p-5 sm:p-6 {{ $tab === 'profile' ? '' : 'hidden' }}">
                    <h2 class="text-lg font-extrabold text-ink">Informasi Akun</h2>
                    <p class="mt-0.5 text-xs text-ink-muted">Perbarui nama, nomor HP, dan bio profilmu.</p>

                    <form method="POST" action="{{ route('member.profile.update') }}" class="mt-5 max-w-xl space-y-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <label for="p-name" class="mb-1 block text-xs font-bold text-ink">Nama Lengkap</label>
                            <input id="p-name" type="text" name="name" value="{{ old('name', $user->name) }}" required class="input-editorial">
                        </div>
                        <div>
                            <label for="p-email" class="mb-1 block text-xs font-bold text-ink">Email</label>
                            <input id="p-email" type="email" value="{{ $user->email }}" disabled class="input-editorial opacity-60">
                        </div>
                        <div>
                            <label for="p-phone" class="mb-1 block text-xs font-bold text-ink">No. HP / WhatsApp</label>
                            <input id="p-phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="08xxxxxxxxxx" class="input-editorial">
                        </div>
                        <div>
                            <label for="p-bio" class="mb-1 block text-xs font-bold text-ink">Bio Singkat</label>
                            <textarea id="p-bio" name="bio" rows="3" class="input-editorial" placeholder="Ceritakan gaya thrift favoritmu...">{{ old('bio', $user->bio) }}</textarea>
                        </div>
                        <button type="submit" class="btn-charcoal">Simpan Profil</button>
                    </form>
                </section>

                {{-- TAB 2: ADDRESS BOOK (CRUD) --}}
                <section id="tab-addresses" data-tab-panel="addresses" class="space-y-5 {{ $tab === 'addresses' ? '' : 'hidden' }}">
                    <div class="card-surface p-5 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border pb-3">
                            <div>
                                <h2 class="text-lg font-extrabold text-ink">Buku Alamat Pengiriman</h2>
                                <p class="mt-0.5 text-xs text-ink-muted">Alamat yang disimpan di sini akan otomatis muncul saat checkout.</p>
                            </div>
                        </div>

                        @if($addresses->isEmpty())
                            <div class="mt-4 rounded-xl border border-dashed border-border bg-canvas p-6 text-center text-xs text-ink-muted">
                                Belum ada alamat tersimpan. Tambahkan alamat pertamamu di bawah ini agar checkout makin cepat.
                            </div>
                        @else
                            <div class="mt-4 space-y-3">
                                @foreach($addresses as $addr)
                                    <div class="rounded-xl border {{ $addr->is_default ? 'border-accent bg-accent-tint/25' : 'border-border bg-canvas/60' }} p-4">
                                        <div class="flex flex-wrap items-start justify-between gap-3">
                                            <div class="min-w-0 flex-1 text-xs">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="font-extrabold text-ink">{{ $addr->label }}</span>
                                                    @if($addr->is_default)
                                                        <span class="rounded-full bg-accent px-2 py-0.5 text-[10px] font-bold text-white">Utama</span>
                                                    @endif
                                                </div>
                                                <p class="mt-1 font-bold text-ink">{{ $addr->recipient }} · {{ $addr->phone }}</p>
                                                <p class="mt-0.5 text-ink-muted">{{ $addr->street }}, {{ $addr->city }}, {{ $addr->province }} {{ $addr->postal_code }}</p>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                @unless($addr->is_default)
                                                    <form method="POST" action="{{ route('member.addresses.default', $addr) }}">
                                                        @csrf
                                                        @method('PUT')
                                                        <button type="submit" class="btn-editorial-sm border border-border-strong bg-surface text-ink hover:bg-surface-muted">Jadikan Utama</button>
                                                    </form>
                                                @endunless
                                                <button
                                                    type="button"
                                                    onclick='editAddress(@json($addr))'
                                                    class="btn-editorial-sm border border-border-strong bg-surface text-ink hover:bg-surface-muted"
                                                >
                                                    Edit
                                                </button>
                                                <form method="POST" action="{{ route('member.addresses.destroy', $addr) }}" onsubmit="return confirm('Hapus alamat {{ $addr->label }}?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn-editorial-sm border border-accent/30 bg-accent-tint text-accent hover:bg-accent hover:text-white">Hapus</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Add / Edit Address Form --}}
                    <div class="card-surface p-5 sm:p-6">
                        <div class="flex items-center justify-between gap-2">
                            <h3 id="addr-form-title" class="text-sm font-extrabold text-ink">+ Tambah Alamat Baru</h3>
                            <button type="button" id="addr-cancel-edit" onclick="resetAddressForm()" class="hidden text-xs font-bold text-accent hover:underline">Batal Edit</button>
                        </div>

                        <form id="addr-form" method="POST" action="{{ route('member.addresses.store') }}" class="mt-4 space-y-4">
                            @csrf
                            <input type="hidden" name="_method" id="addr-method" value="POST">

                            <div class="grid gap-4 sm:grid-cols-3">
                                <div>
                                    <label for="addr-label" class="mb-1 block text-xs font-bold text-ink">Label Alamat <span class="text-accent">*</span></label>
                                    <input id="addr-label" type="text" name="label" value="{{ old('label') }}" placeholder="Rumah / Kantor / Kos" required class="input-editorial">
                                </div>
                                <div>
                                    <label for="addr-recipient" class="mb-1 block text-xs font-bold text-ink">Nama Penerima <span class="text-accent">*</span></label>
                                    <input id="addr-recipient" type="text" name="recipient" value="{{ old('recipient', $user->name) }}" required class="input-editorial">
                                </div>
                                <div>
                                    <label for="addr-phone" class="mb-1 block text-xs font-bold text-ink">No. HP <span class="text-accent">*</span></label>
                                    <input id="addr-phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="08xxxxxxxxxx" required class="input-editorial">
                                </div>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-3">
                                <div>
                                    <label for="addr-province" class="mb-1 block text-xs font-bold text-ink">Provinsi <span class="text-accent">*</span></label>
                                    <select id="addr-province" name="province" required onchange="populateAddrCities(this.value)" class="input-editorial">
                                        <option value="">— Pilih Provinsi —</option>
                                        @foreach(array_keys($provinceCityMap) as $prov)
                                            <option value="{{ $prov }}" @selected(old('province') === $prov)>{{ $prov }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="addr-city" class="mb-1 block text-xs font-bold text-ink">Kota / Kabupaten <span class="text-accent">*</span></label>
                                    <select id="addr-city" name="city" required class="input-editorial">
                                        <option value="">— Pilih Kota/Kab —</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="addr-postal" class="mb-1 block text-xs font-bold text-ink">Kode Pos <span class="text-accent">*</span></label>
                                    <input id="addr-postal" type="text" name="postal_code" value="{{ old('postal_code') }}" maxlength="10" placeholder="10510" required class="input-editorial">
                                </div>
                            </div>

                            <div>
                                <label for="addr-street" class="mb-1 block text-xs font-bold text-ink">Alamat Lengkap (Jalan, No. Rumah, RT/RW, Patokan) <span class="text-accent">*</span></label>
                                <textarea id="addr-street" name="street" rows="2" required class="input-editorial" placeholder="Jl. Contoh No. 12, RT 02/RW 04">{{ old('street') }}</textarea>
                            </div>

                            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-ink-muted">
                                <input id="addr-default" type="checkbox" name="is_default" value="1" class="h-4 w-4 accent-accent">
                                <span>Jadikan alamat utama</span>
                            </label>

                            <div>
                                <button type="submit" id="addr-submit-btn" class="btn-primary">Simpan Alamat</button>
                            </div>
                        </form>
                    </div>
                </section>

                {{-- TAB 3: RECENT ORDERS --}}
                <section id="tab-orders" data-tab-panel="orders" class="card-surface p-5 sm:p-6 {{ $tab === 'orders' ? '' : 'hidden' }}">
                    <div class="flex items-center justify-between gap-3 border-b border-border pb-3">
                        <h2 class="text-lg font-extrabold text-ink">Pesanan Terbaru</h2>
                        <a href="{{ route('orders.index') }}" class="text-xs font-bold text-accent hover:underline">Lihat Semua →</a>
                    </div>

                    @if($recentOrders->isEmpty())
                        <p class="py-8 text-center text-xs text-ink-muted">Belum ada pesanan.</p>
                    @else
                        <div class="mt-3 divide-y divide-border">
                            @foreach($recentOrders as $ord)
                                <div class="flex flex-wrap items-center justify-between gap-3 py-3 text-xs">
                                    <div>
                                        <p class="font-mono font-extrabold text-ink">#{{ $ord->order_number }}</p>
                                        <p class="text-ink-muted">{{ $ord->created_at->format('d M Y, H:i') }} · {{ $ord->items->count() }} item</p>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <span class="font-extrabold text-accent tabular-nums">Rp {{ number_format($ord->total_amount, 0, ',', '.') }}</span>
                                        <span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-[10px] font-bold uppercase">{{ $ord->status }}</span>
                                        <a href="{{ route('orders.show', $ord) }}" class="btn-editorial-sm border border-border-strong bg-surface text-ink hover:bg-surface-muted">Detail</a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

                {{-- TAB 3B: FOLLOWED STORES (merged from /following) --}}
                <section id="tab-following" data-tab-panel="following" class="card-surface p-5 sm:p-6 {{ $tab === 'following' ? '' : 'hidden' }}">
                    <div class="flex items-center justify-between gap-3 border-b border-border pb-3">
                        <h2 class="text-lg font-extrabold text-ink">Toko Mitra yang Diikuti ({{ $followedPartners->count() }})</h2>
                        <a href="{{ route('partners.index') }}" class="text-xs font-bold text-accent hover:underline">Jelajahi Toko →</a>
                    </div>

                    @if($followedPartners->isEmpty())
                        <p class="py-8 text-center text-xs text-ink-muted">Kamu belum mengikuti toko mitra mana pun.</p>
                    @else
                        <div class="mt-4 divide-y divide-border">
                            @foreach($followedPartners as $follow)
                                @php $p = $follow->partner; @endphp
                                <div class="flex flex-wrap items-center justify-between gap-3 py-3 text-xs">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-charcoal text-sm font-extrabold text-white">
                                            {{ strtoupper(mb_substr($p->store_name, 0, 1)) }}
                                        </span>
                                        <div>
                                            <a href="{{ route('partners.show', $p->store_slug) }}" class="font-extrabold text-ink hover:text-accent">{{ $p->store_name }}</a>
                                            <p class="text-[11px] text-ink-muted">{{ $p->location ?? 'Indonesia' }} · {{ $p->follower_count ?? 0 }} pengikut</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('partners.show', $p->store_slug) }}" class="btn-editorial-sm border border-border-strong bg-surface text-ink hover:bg-surface-muted">Kunjungi</a>
                                        <form method="POST" action="{{ route('partner.follow', $p) }}">
                                            @csrf
                                            <button type="submit" class="btn-editorial-sm border border-accent/30 bg-accent-tint text-accent hover:bg-accent hover:text-white">Berhenti</button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

                {{-- TAB 4: QUESTS & BADGES --}}
                <section id="tab-quests" data-tab-panel="quests" class="space-y-5 {{ $tab === 'quests' ? '' : 'hidden' }}">
                    <div class="card-surface p-5 sm:p-6">
                        <h2 class="text-lg font-extrabold text-ink">Badges Dimiliki ({{ $badges->count() }})</h2>
                        @if($badges->isEmpty())
                            <p class="mt-3 rounded-xl border border-dashed border-border bg-canvas p-6 text-center text-xs text-ink-muted">Selesaikan misi di bawah untuk mendapatkan badge pertamamu!</p>
                        @else
                            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                                @foreach($badges as $badge)
                                    <div class="rounded-xl border border-border bg-canvas p-4 text-center">
                                        <div class="text-2xl">{{ $badge->badge_icon }}</div>
                                        <p class="mt-1.5 text-xs font-bold text-ink">{{ $badge->badge_name }}</p>
                                        <p class="mt-0.5 text-[10px] text-ink-muted">{{ $badge->badge_type }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="card-surface p-5 sm:p-6">
                        <h2 class="text-lg font-extrabold text-ink">Daftar Misi</h2>
                        <div class="mt-4 space-y-2.5">
                            @foreach($quests as $q)
                                @php $pct = $q['target'] > 0 ? min(100, round(($q['progress'] / $q['target']) * 100)) : 0; @endphp
                                <div class="flex items-center gap-3.5 rounded-xl border border-border bg-canvas p-3.5">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface text-lg">{{ $q['icon'] }}</span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs font-bold text-ink">{{ $q['name'] }}</p>
                                        <p class="text-[11px] text-ink-muted">{{ $q['desc'] }}</p>
                                        <div class="mt-1.5 h-1.5 max-w-[200px] overflow-hidden rounded-full bg-surface-muted">
                                            <div class="h-full rounded-full {{ $q['done'] ? 'bg-sage' : 'bg-accent' }}" style="width: {{ $pct }}%"></div>
                                        </div>
                                    </div>
                                    <div class="shrink-0 text-right text-xs">
                                        @if($q['done'])
                                            <span class="rounded-full bg-sage-tint px-2.5 py-0.5 text-[10px] font-bold text-sage">✓ Selesai</span>
                                        @else
                                            <p class="font-bold text-amber-700">+{{ $q['points'] }} pts</p>
                                            <p class="text-[11px] text-ink-muted">{{ $q['progress'] }}/{{ $q['target'] }}</p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>

                {{-- TAB 5: ACTIVITY LOGS --}}
                <section id="tab-activity" data-tab-panel="activity" class="card-surface p-5 sm:p-6 {{ $tab === 'activity' ? '' : 'hidden' }}">
                    <h2 class="text-lg font-extrabold text-ink">Riwayat Poin & Aktivitas</h2>
                    @if($logs->isEmpty())
                        <p class="py-8 text-center text-xs text-ink-muted">Belum ada riwayat aktivitas poin.</p>
                    @else
                        <div class="mt-3 divide-y divide-border">
                            @foreach($logs as $log)
                                <div class="flex items-center justify-between gap-3 py-3 text-xs">
                                    <div>
                                        <p class="font-semibold text-ink">{{ $log->description ?? $log->activity_type }}</p>
                                        <p class="text-[11px] text-ink-muted">{{ $log->created_at->diffForHumans() }}</p>
                                    </div>
                                    <span class="shrink-0 font-bold text-sage">+{{ $log->points_earned }} pts</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>
        </div>
    </section>

    @push('scripts')
        <script>
            const provinceCityMap = @json($provinceCityMap);
            const storeUrl = '{{ route("member.addresses.store") }}';
            const updateUrlTemplate = '{{ route("member.addresses.update", ["address" => "__ID__"]) }}';

            function switchProfileTab(key) {
                document.querySelectorAll('[data-tab-panel]').forEach(el => {
                    el.classList.toggle('hidden', el.dataset.tabPanel !== key);
                });
                document.querySelectorAll('[data-tab-btn]').forEach(btn => {
                    const active = btn.dataset.tabBtn === key;
                    btn.classList.toggle('bg-accent-tint', active);
                    btn.classList.toggle('text-accent', active);
                    btn.classList.toggle('text-ink-muted', !active);
                });
            }

            function populateAddrCities(province, selectedCity = '') {
                const cityEl = document.getElementById('addr-city');
                const list = provinceCityMap[province] || [];
                cityEl.innerHTML = '<option value="">— Pilih Kota/Kab —</option>';
                let matched = false;
                list.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c;
                    opt.textContent = c;
                    if (selectedCity && c.toLowerCase() === selectedCity.toLowerCase()) {
                        opt.selected = true;
                        matched = true;
                    }
                    cityEl.appendChild(opt);
                });
                if (selectedCity && !matched) {
                    const opt = document.createElement('option');
                    opt.value = selectedCity;
                    opt.textContent = selectedCity;
                    opt.selected = true;
                    cityEl.appendChild(opt);
                }
            }

            function editAddress(addr) {
                document.getElementById('addr-form-title').textContent = 'Edit Alamat: ' + addr.label;
                document.getElementById('addr-cancel-edit').classList.remove('hidden');
                document.getElementById('addr-form').action = updateUrlTemplate.replace('__ID__', addr.id);
                document.getElementById('addr-method').value = 'PUT';
                document.getElementById('addr-label').value = addr.label || '';
                document.getElementById('addr-recipient').value = addr.recipient || '';
                document.getElementById('addr-phone').value = addr.phone || '';
                document.getElementById('addr-province').value = addr.province || '';
                populateAddrCities(addr.province || '', addr.city || '');
                document.getElementById('addr-postal').value = addr.postal_code || '';
                document.getElementById('addr-street').value = addr.street || '';
                document.getElementById('addr-default').checked = Boolean(addr.is_default);
                document.getElementById('addr-submit-btn').textContent = 'Simpan Perubahan';
                document.getElementById('addr-form').scrollIntoView({ behavior: 'smooth', block: 'center' });
            }

            function resetAddressForm() {
                document.getElementById('addr-form-title').textContent = '+ Tambah Alamat Baru';
                document.getElementById('addr-cancel-edit').classList.add('hidden');
                document.getElementById('addr-form').action = storeUrl;
                document.getElementById('addr-method').value = 'POST';
                document.getElementById('addr-form').reset();
                populateAddrCities('');
                document.getElementById('addr-submit-btn').textContent = 'Simpan Alamat';
            }

            document.addEventListener('DOMContentLoaded', () => {
                const oldProv = document.getElementById('addr-province')?.value;
                if (oldProv) {
                    populateAddrCities(oldProv, @json(old('city', '')));
                }
            });
        </script>
    @endpush
</x-layouts.public>
