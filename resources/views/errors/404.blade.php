<x-layouts.site title="Halaman tidak ditemukan" robots="noindex">
    <section class="bg-navy-rich relative overflow-hidden text-white">
        <div class="bg-dots pointer-events-none absolute inset-0"></div>
        <div class="container-site relative py-24 lg:py-36">
            <p class="flex items-center gap-3 text-[13px] font-bold uppercase tracking-[0.18em] text-gold-200"><span class="h-px w-10 bg-gold-400"></span>Kesalahan 404</p>
            <h1 class="mt-5 max-w-3xl text-[40px] font-extrabold leading-[1.05] tracking-[-0.04em] sm:text-[56px]">Halaman ini tidak ditemukan.</h1>
            <p class="mt-5 max-w-xl text-[17px] leading-relaxed text-[#D6DEE8]">Mungkin alamatnya salah ketik, atau halamannya sudah dipindahkan. Coba mulai dari beranda atau buka kabar terbaru.</p>
            <div class="mt-9 flex flex-wrap gap-3">
                <a href="{{ route('home') }}" class="btn-gold inline-flex h-12 items-center gap-2 rounded-full px-6 text-[15px] font-bold text-navy-800">Ke beranda <x-ui.icon name="arrow-right" class="size-4" /></a>
                <a href="{{ route('news.index') }}" class="inline-flex h-12 items-center rounded-full border border-white/40 px-6 text-[15px] font-bold text-white hover:bg-white/10">Kegiatan &amp; berita</a>
            </div>
        </div>
    </section>
</x-layouts.site>
