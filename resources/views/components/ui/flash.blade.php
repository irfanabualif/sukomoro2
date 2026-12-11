@php
    $messages = array_filter([
        'success' => session('success'),
        'error' => session('error'),
        'warning' => session('warning'),
    ]);
    $styles = [
        'success' => ['bg-emerald-50 border-emerald-200 text-emerald-900', 'check', 'text-emerald-600'],
        'error' => ['bg-red-50 border-red-200 text-red-900', 'alert', 'text-red-600'],
        'warning' => ['bg-gold-50 border-gold-200 text-[#5C4700]', 'alert', 'text-gold-700'],
    ];
@endphp
@foreach ($messages as $type => $message)
    <div role="{{ $type === 'success' ? 'status' : 'alert' }}" class="mb-5 flex items-start gap-3 rounded-xl border px-4 py-3 text-sm leading-relaxed {{ $styles[$type][0] }}">
        <x-ui.icon :name="$styles[$type][1]" class="mt-0.5 size-5 shrink-0 {{ $styles[$type][2] }}" />
        <p>{{ $message }}</p>
    </div>
@endforeach
