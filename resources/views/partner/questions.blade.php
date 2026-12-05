<x-layouts.dashboard
    role="partner"
    :partner="$partner"
    :brand-name="$partner->store_name"
    title="Pertanyaan Produk"
    subtitle="Jawab pertanyaan pembeli tentang kondisi, ukuran, atau ketersediaan produk."
    active="questions"
>
    @if($questions->isEmpty())
        <x-empty-state icon="❓" title="Belum ada pertanyaan" description="Pertanyaan yang dikirim pembeli pada halaman produk akan tampil di sini." />
    @else
        <div class="space-y-4">
            @foreach($questions as $q)
                <article class="card-surface p-5">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="text-sm">
                            <span class="font-bold text-ink">{{ $q->user->name }}</span>
                            <span class="text-ink-muted"> bertanya tentang </span>
                            <a href="{{ route('catalog.show', $q->product->slug) }}" target="_blank" rel="noopener noreferrer" class="font-bold text-accent hover:underline">{{ $q->product->name }}</a>
                        </div>
                        <span class="text-xs text-ink-muted">{{ $q->created_at->diffForHumans() }}</span>
                    </div>

                    <div class="mt-3 rounded-lg border-l-4 border-border-strong bg-canvas p-3.5 text-sm text-ink">
                        {{ $q->question }}
                    </div>

                    @if($q->answer)
                        <div class="mt-3 rounded-lg border-l-4 border-sage bg-sage-tint/50 p-3.5">
                            <p class="text-xs font-bold text-sage">✓ Jawaban Anda</p>
                            <p class="mt-1 text-sm text-ink">{{ $q->answer }}</p>
                        </div>
                    @else
                        <form method="POST" action="{{ route('partner.questions.answer', $q) }}" class="mt-3 space-y-2.5">
                            @csrf
                            @method('PUT')
                            <label for="answer-{{ $q->id }}" class="sr-only">Tulis jawaban</label>
                            <textarea id="answer-{{ $q->id }}" name="answer" rows="2" placeholder="Tulis jawaban yang jelas untuk pembeli..." required class="input-editorial"></textarea>
                            <button type="submit" class="btn-charcoal">Kirim Jawaban</button>
                        </form>
                    @endif
                </article>
            @endforeach
        </div>

        {{ $questions->links() }}
    @endif
</x-layouts.dashboard>
