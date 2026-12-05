<x-layouts.public
    title="Komunitas"
    description="Foto nyata pelanggan yang memadukan koleksi thrift dari toko mitra kami."
    active-nav="komunitas"
    :store-name="$storeName"
>
    <section class="bg-charcoal py-12 text-[#FAFAF9]">
        <div class="container-editorial grid items-center gap-8 lg:grid-cols-12">
            <div class="lg:col-span-6">
                <p class="text-xs font-bold tracking-[0.22em] text-[#D6D3D1] uppercase">Galeri Pelanggan</p>
                <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-white sm:text-5xl">
                    Komunitas <span class="text-accent">{{ $storeName }}</span>
                </h1>
                <p class="mt-3 max-w-lg text-sm leading-relaxed text-[#E7E5E4] sm:text-base">
                    Foto nyata dari pelanggan yang memadukan item thrift dari platform kami. Kirim foto terbaikmu agar tampil di galeri!
                </p>
                <div class="mt-6">
                    <a href="#kirim-foto" class="btn-primary px-6">Kirim Foto Kamu →</a>
                </div>
            </div>

            @if($photos->isNotEmpty())
                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4 lg:col-span-6 lg:grid-cols-2">
                    @foreach($photos->take(4) as $ugc)
                        <div class="aspect-square overflow-hidden rounded-xl border border-charcoal-soft bg-charcoal-soft">
                            <img src="{{ $ugc->photo_url }}" alt="{{ $ugc->submitter_name }}" loading="lazy" decoding="async" width="320" height="320" class="h-full w-full object-cover">
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <div class="container-editorial py-10">
        @if($photos->isEmpty())
            <x-empty-state icon="📸" title="Belum ada foto komunitas" description="Jadilah yang pertama membagikan gaya thrift-mu di galeri ini.">
                <a href="#kirim-foto" class="btn-primary">Kirim Foto Pertama</a>
            </x-empty-state>
        @else
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach($photos as $ugc)
                    <article class="card-surface flex flex-col overflow-hidden transition-shadow hover:shadow-md">
                        <div class="aspect-[4/5] w-full overflow-hidden bg-surface-muted">
                            <img src="{{ $ugc->photo_url }}" alt="Outfit oleh {{ $ugc->submitter_name }}" loading="lazy" decoding="async" width="400" height="500" class="h-full w-full object-cover">
                        </div>
                        <div class="flex flex-1 flex-col p-4">
                            <p class="text-sm font-bold text-ink">{{ $ugc->submitter_name }}</p>
                            @if($ugc->submitter_instagram)
                                <p class="text-xs font-semibold text-cobalt">{{ '@' . ltrim($ugc->submitter_instagram, '@') }}</p>
                            @endif
                            @if($ugc->caption)
                                <p class="mt-2 text-xs leading-relaxed text-ink-muted">{{ $ugc->caption }}</p>
                            @endif
                            @if($ugc->product)
                                <a href="{{ route('catalog.show', $ugc->product->slug) }}" class="mt-auto pt-3 text-xs font-bold text-accent hover:underline">
                                    Lihat produk: {{ $ugc->product->name }} →
                                </a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            {{ $photos->links() }}
        @endif
    </div>

    {{-- SUBMIT PHOTO FORM --}}
    <section id="kirim-foto" class="border-t border-border bg-surface py-14">
        <div class="container-editorial grid gap-10 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <p class="text-xs font-bold tracking-[0.22em] text-accent uppercase">Ikut Tampil</p>
                <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-ink">
                    Bagikan <span class="text-accent">Outfit</span> Kamu
                </h2>
                <p class="mt-3 text-sm leading-relaxed text-ink-muted">
                    Kirim foto saat memakai item dari toko mitra {{ $storeName }} dan inspirasi sesama pecinta preloved fashion.
                </p>

                <ol class="mt-6 space-y-3 text-sm text-ink">
                    <li class="flex items-start gap-3"><span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-accent text-xs font-bold text-white">1</span><span>Pilih item preloved favorit dari toko mitra kami.</span></li>
                    <li class="flex items-start gap-3"><span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-accent text-xs font-bold text-white">2</span><span>Abadikan foto outfit terbaikmu dengan pencahayaan jelas.</span></li>
                    <li class="flex items-start gap-3"><span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-accent text-xs font-bold text-white">3</span><span>Unggah lewat formulir di samping.</span></li>
                    <li class="flex items-start gap-3"><span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-accent text-xs font-bold text-white">4</span><span>Foto akan tayang setelah kurasi singkat oleh admin.</span></li>
                </ol>
            </div>

            <div class="card-surface p-6 sm:p-8 lg:col-span-7">
                <h3 class="text-lg font-extrabold text-ink">Kirim Foto Komunitas</h3>

                @if(session('ugc_success'))
                    <div role="status" class="mt-4 rounded-lg border border-sage/30 bg-sage-tint/70 px-4 py-3 text-sm font-medium text-sage">
                        {{ session('ugc_success') }}
                    </div>
                @endif

                @if($errors->any())
                    <div role="alert" class="mt-4 rounded-lg border border-accent/30 bg-accent-tint px-4 py-3 text-sm text-accent">
                        <ul class="list-disc space-y-0.5 pl-4">
                            @foreach($errors->all() as $e)
                                <li>{{ $e }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('ugc.submit') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="ugc-name" class="label-editorial">Nama Kamu *</label>
                            <input id="ugc-name" type="text" name="submitter_name" value="{{ old('submitter_name') }}" required placeholder="Nama lengkap" class="input-editorial">
                        </div>
                        <div>
                            <label for="ugc-ig" class="label-editorial">Instagram (opsional)</label>
                            <input id="ugc-ig" type="text" name="submitter_instagram" value="{{ old('submitter_instagram') }}" placeholder="username tanpa @" class="input-editorial">
                        </div>
                    </div>

                    <div>
                        <label for="ugc-product" class="label-editorial">Produk yang Dipakai (opsional)</label>
                        <select id="ugc-product" name="product_id" class="input-editorial">
                            <option value="">-- Pilih Produk --</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}" @selected(old('product_id') == $p->id)>{{ $p->name }} ({{ $p->partner?->store_name }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="ugc-photo" class="label-editorial">Foto * (maks 10MB, JPG/PNG/WEBP)</label>
                        <input id="ugc-photo" type="file" name="photo" accept="image/*" required class="input-editorial file:mr-3 file:rounded-md file:border-0 file:bg-charcoal file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                    </div>

                    <div>
                        <label for="ugc-caption" class="label-editorial">Caption (opsional)</label>
                        <textarea id="ugc-caption" name="caption" rows="3" maxlength="1000" placeholder="Ceritakan tentang mix & match outfit kamu..." class="input-editorial">{{ old('caption') }}</textarea>
                    </div>

                    <button type="submit" class="btn-primary w-full">Kirim Foto →</button>
                </form>
            </div>
        </div>
    </section>
</x-layouts.public>
