<x-layouts.dashboard
    role="admin"
    :brand-name="$storeName"
    :title="'Komunitas UGC (' . $photos->total() . ')'"
    subtitle="Setujui foto pelanggan untuk tayang di Komunitas atau tandai Featured untuk Landing Page."
    active="ugc"
>
    @if($photos->isEmpty())
        <x-empty-state icon="📸" title="Belum ada foto komunitas" description="Foto yang dikirim pelanggan akan tampil di sini untuk kurasi." />
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($photos as $photo)
                <article class="card-surface flex flex-col overflow-hidden">
                    <div class="aspect-square bg-surface-muted">
                        <img src="{{ $photo->photo_url }}" alt="{{ $photo->submitter_name }}" loading="lazy" width="320" height="320" class="h-full w-full object-cover">
                    </div>
                    <div class="flex flex-1 flex-col p-4">
                        <p class="text-sm font-bold text-ink">{{ $photo->submitter_name }}</p>
                        @if($photo->submitter_instagram)
                            <p class="text-xs font-semibold text-cobalt">{{ '@' . ltrim($photo->submitter_instagram, '@') }}</p>
                        @endif
                        @if($photo->caption)
                            <p class="mt-1.5 text-xs text-ink-muted">{{ Str::limit($photo->caption, 70) }}</p>
                        @endif
                        @if($photo->product)
                            <p class="mt-1.5 text-xs font-semibold text-accent">{{ $photo->product->name }}</p>
                        @endif

                        <div class="mt-3 flex flex-wrap gap-1.5">
                            <span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-[11px] font-bold uppercase">{{ $photo->status }}</span>
                            @if($photo->is_featured)
                                <span class="rounded-full bg-cobalt-tint px-2.5 py-0.5 text-[11px] font-bold text-cobalt">★ Featured</span>
                            @endif
                        </div>

                        <div id="ai-ugc-box-{{ $photo->id }}" class="mt-2.5 hidden rounded-lg border border-border bg-canvas p-2.5 text-[11px]"></div>

                        <div class="mt-auto flex flex-wrap gap-1.5 pt-3">
                            <button
                                type="button"
                                onclick="checkUgcWithAi({{ $photo->id }}, '{{ route('admin.ugc.ai-check', $photo) }}')"
                                class="btn-editorial-sm border border-border-strong bg-surface text-ink hover:bg-surface-muted"
                            >
                                Cek AI
                            </button>
                            @if($photo->status === 'pending')
                                <form method="POST" action="{{ route('admin.ugc.approve', $photo) }}">
                                    @csrf @method('PUT')
                                    <button type="submit" class="btn-editorial-sm bg-sage text-white">Setujui</button>
                                </form>
                                <form method="POST" action="{{ route('admin.ugc.reject', $photo) }}">
                                    @csrf @method('PUT')
                                    <button type="submit" class="btn-editorial-sm bg-accent text-white">Tolak</button>
                                </form>
                            @endif
                            @if($photo->status === 'approved')
                                <form method="POST" action="{{ route('admin.ugc.featured', $photo) }}">
                                    @csrf @method('PUT')
                                    <button type="submit" class="btn-editorial-sm bg-cobalt text-white">{{ $photo->is_featured ? 'Unfeature' : 'Feature' }}</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.ugc.destroy', $photo) }}" onsubmit="return confirm('Hapus foto ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-editorial-sm bg-accent-tint text-accent">Hapus</button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        {{ $photos->links() }}
    @endif

    @push('scripts')
        <script>
            async function checkUgcWithAi(id, url) {
                const box = document.getElementById('ai-ugc-box-' + id);
                if (!box) return;
                box.classList.remove('hidden');
                box.innerHTML = '<p class="text-ink-muted">AI sedang memeriksa keamanan konten...</p>';

                try {
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        },
                    });
                    const json = await res.json();
                    if (!res.ok || !json.ok) throw new Error(json.message || 'Gagal memeriksa UGC.');

                    const d = json.data;
                    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
                    const badgeCls = d.tone === 'good' ? 'bg-sage text-white' : (d.tone === 'warning' ? 'bg-accent text-white' : 'bg-charcoal text-white');
                    box.innerHTML = `
                        <div class="flex items-center justify-between gap-2">
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-extrabold ${badgeCls}">${esc(d.recommendation)}</span>
                            <span class="font-mono text-[10px] font-bold text-ink-muted">Skor ${esc(d.safety_score)}/100</span>
                        </div>
                        <p class="mt-1.5 leading-relaxed text-ink">${esc(d.reason)}</p>
                    `;
                } catch (err) {
                    box.innerHTML = `<p class="font-semibold text-accent">${err.message || 'Gagal memeriksa.'}</p>`;
                }
            }
        </script>
    @endpush
</x-layouts.dashboard>
