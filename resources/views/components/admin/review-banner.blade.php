{{-- Catatan Editor untuk pengunggah, dan panel tinjauan untuk Editor. Dipakai Galeri. --}}
@props(['model', 'publishRoute', 'returnRoute', 'noun' => 'konten'])
@php use App\Enums\PostStatus; @endphp
@if ($model->status === PostStatus::Revision && $model->review_note)
    <div class="mb-5 rounded-2xl border border-[#F3C9A3] bg-[#FFF6EE] p-5" role="note">
        <p class="text-sm font-bold uppercase tracking-[0.12em] text-[#A14A00]">Catatan dari {{ $model->reviewer?->name ?? 'Editor' }}</p>
        <p class="mt-2 whitespace-pre-line text-[15px] leading-relaxed text-ink">{{ $model->review_note }}</p>
        <p class="mt-3 text-sm text-muted">Perbaiki {{ $noun }} di bawah, lalu tekan <strong>Ajukan ulang</strong>.</p>
    </div>
@endif
@if (auth()->user()->can('manage-content') && $model->status === PostStatus::Pending)
    <section class="mb-5 rounded-2xl border border-gold-400/50 bg-gold-50 p-5" x-data="{ returning: {{ $errors->has('review_note') ? 'true' : 'false' }} }">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <p class="font-extrabold text-navy-800">Menunggu tinjauan Anda</p>
                <p class="text-sm text-muted">Diajukan {{ $model->author?->name ?? 'pengunggah' }} {{ $model->submitted_at?->diffForHumans() }}.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ $publishRoute }}">
                    @csrf
                    <button type="submit" class="btn-navy h-11 rounded-xl px-5 text-sm font-bold text-white">Terbitkan sekarang</button>
                </form>
                <button type="button" @click="returning = !returning" class="h-11 rounded-xl border border-[#C9D2DE] bg-white px-4 text-sm font-bold text-navy-800 hover:bg-canvas">Kembalikan dengan catatan</button>
            </div>
        </div>
        <form method="POST" action="{{ $returnRoute }}" x-show="returning" x-cloak class="mt-4 border-t border-gold-400/30 pt-4">
            @csrf
            <x-admin.textarea name="review_note" label="Apa yang perlu diperbaiki?" rows="3" max="1000" />
            <button type="submit" class="mt-3 h-11 rounded-xl bg-navy-800 px-5 text-sm font-bold text-white">Kirim ke pengunggah</button>
        </form>
    </section>
@endif
