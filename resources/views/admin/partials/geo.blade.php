{{-- Geocoding lookup (Nominatim). Fills #latitude, #longitude and #country. --}}
<div class="md:col-span-2 border-l-4 border-sea bg-paper p-3 text-xs">
    <div class="flex flex-wrap items-center gap-2">
        <input id="geo-q" placeholder="{{ __('Search a place, e.g. Port of Colombo') }}" class="min-w-64 flex-1 border border-line bg-white px-2 py-1">
        <button type="button" id="geo-btn" class="bg-sea px-3 py-1 text-white">{{ __('Lookup coordinates') }}</button>
    </div>
    <div id="geo-res" class="mt-2 text-muted">{{ __('Geocoding by Nominatim (OpenStreetMap). Optional: you can type coordinates yourself.') }}</div>
</div>
<script>
    document.getElementById('geo-btn').addEventListener('click', async () => {
        const box = document.getElementById('geo-res');
        const q = document.getElementById('geo-q').value.trim();
        if (q.length < 3) { box.textContent = t('Type at least 3 characters.'); return; }
        box.textContent = t('Searching...');
        try {
            const r = await fetch('/admin/geocode?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            const j = await r.json();
            if (!j.available) { box.textContent = j.note; return; }
            box.textContent = j.data.length ? t('Pick a result:') : t('No results.');
            j.data.forEach((it) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'block w-full border-b border-line py-1 text-left hover:bg-white';
                b.textContent = it.name + ' (' + it.lat.toFixed(4) + ', ' + it.lng.toFixed(4) + ')';
                b.onclick = () => {
                    document.getElementById('latitude').value = it.lat;
                    document.getElementById('longitude').value = it.lng;
                    if (it.country) document.getElementById('country').value = it.country;
                    box.textContent = t('Coordinates filled in.');
                };
                box.appendChild(b);
            });
        } catch (e) { box.textContent = t('Geocoding service unavailable. Enter coordinates manually.'); }
    });
</script>
