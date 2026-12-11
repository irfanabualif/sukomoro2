<x-layouts.site :title="$title" :description="$title.' '.setting('identity.name')">
    <x-site.page-hero eyebrow="Informasi" :title="$title" :lead="'Terakhir diperbarui '.$updated" />
    <div class="container-site pb-16 pt-10 lg:pb-24 lg:pt-14">
        <div class="prose-site max-w-[70ch]">{!! $html !!}</div>
    </div>
</x-layouts.site>
