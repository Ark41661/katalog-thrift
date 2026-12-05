<x-layouts.auth title="Pendaftaran Terkirim!" :subtitle="'Terima kasih telah mendaftar sebagai mitra ' . $storeName . '.'" badge="Berhasil">
    <div class="space-y-4">
        <div class="rounded-xl border border-border bg-canvas p-4">
            <ol class="space-y-3 text-sm text-ink">
                <li class="flex items-start gap-3"><span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-charcoal text-xs font-bold text-white">1</span><span>Pendaftaran kamu sedang ditinjau oleh tim admin kami.</span></li>
                <li class="flex items-start gap-3"><span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-charcoal text-xs font-bold text-white">2</span><span>Proses verifikasi membutuhkan waktu sekitar 1×24 jam.</span></li>
                <li class="flex items-start gap-3"><span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-charcoal text-xs font-bold text-white">3</span><span>Setelah disetujui, kamu dapat login ke Portal Mitra dan mulai mengunggah produk.</span></li>
            </ol>
        </div>

        <a href="{{ route('catalog.index') }}" class="btn-charcoal w-full">← Kembali ke Katalog</a>
    </div>
</x-layouts.auth>
