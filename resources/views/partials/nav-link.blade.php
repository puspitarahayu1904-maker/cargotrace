<a href="{{ $href }}" class="flex items-center gap-3 px-3 py-2 text-sm transition {{ ($active ?? false) ? 'bg-white/20 font-semibold' : 'text-white/85 hover:bg-white/10' }}">
    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
    <span>{{ $label }}</span>
</a>
