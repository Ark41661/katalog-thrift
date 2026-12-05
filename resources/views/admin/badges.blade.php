<x-layouts.dashboard
    role="admin"
    title="Kelola Badges"
    subtitle="Buat badge penghargaan dan berikan kepada member aktif."
    active="badges"
>
    <div class="max-w-4xl space-y-6">
        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Buat Badge Baru</h2>
            <form method="POST" action="{{ route('admin.badges.store') }}" class="mt-4 space-y-4">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="b-name" class="label-editorial">Nama Badge *</label>
                        <input id="b-name" type="text" name="badge_name" placeholder="e.g. Thrift Enthusiast" required class="input-editorial">
                    </div>
                    <div>
                        <label for="b-icon" class="label-editorial">Icon</label>
                        <input id="b-icon" type="text" name="badge_icon" placeholder="e.g. 🏆, 🌟, 👑" class="input-editorial">
                    </div>
                </div>
                <div>
                    <label for="b-type" class="label-editorial">Tipe Badge</label>
                    <select id="b-type" name="badge_type" class="input-editorial">
                        <option value="community">Komunitas</option>
                        <option value="review">Review</option>
                        <option value="loyalty">Loyalitas</option>
                        <option value="special">Spesial</option>
                    </select>
                </div>
                <div>
                    <label for="b-criteria" class="label-editorial">Kriteria (opsional)</label>
                    <textarea id="b-criteria" name="criteria" rows="2" placeholder="e.g. Member dengan 10+ review" class="input-editorial"></textarea>
                </div>
                <button type="submit" class="btn-charcoal">Simpan Badge</button>
            </form>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Semua Badge ({{ $badges->count() }})</h2>
            @if($badges->isEmpty())
                <p class="py-6 text-center text-sm text-ink-muted">Belum ada badge.</p>
            @else
                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                    @foreach($badges as $b)
                        <div class="flex flex-col items-center rounded-xl border border-border bg-canvas p-4 text-center">
                            <span class="text-3xl" aria-hidden="true">{{ $b->badge_icon ?? '🏆' }}</span>
                            <p class="mt-2 text-sm font-bold text-ink">{{ $b->badge_name }}</p>
                            <p class="text-xs text-ink-muted capitalize">{{ $b->badge_type }}</p>
                            <form method="POST" action="{{ route('admin.badges.destroy', $b) }}" onsubmit="return confirm('Hapus badge ini?')" class="mt-3">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs font-bold text-accent hover:underline">✕ Hapus</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Berikan Badge ke Member</h2>
            <form method="POST" action="{{ route('admin.badges.assign') }}" class="mt-4 space-y-4">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="ba-user" class="label-editorial">Pilih Member *</label>
                        <select id="ba-user" name="user_id" required class="input-editorial">
                            <option value="">-- Pilih Member --</option>
                            @foreach($members as $m)
                                <option value="{{ $m->id }}">{{ $m->name }} ({{ $m->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ba-badge" class="label-editorial">Pilih Badge *</label>
                        <select id="ba-badge" name="badge_id" required class="input-editorial">
                            <option value="">-- Pilih Badge --</option>
                            @foreach($badges as $b)
                                <option value="{{ $b->id }}">{{ $b->badge_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn-primary">Berikan Badge</button>
            </form>
        </section>
    </div>
</x-layouts.dashboard>
