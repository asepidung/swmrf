{{-- Ringkasan hasil hitung karkas. Gaya ditulis inline: panel ini tidak punya theme sendiri, jadi kelas Tailwind baru tidak ikut terbangun. --}}
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(max(9.5rem,22%),1fr));gap:.75rem">
    @foreach ($kartu as $k)
        <div style="border:1px solid {{ $k['utama'] ? 'rgb(var(--primary-500))' : 'rgba(128,128,128,.25)' }};border-radius:.75rem;padding:.75rem 1rem">
            <div style="font-size:.75rem;opacity:.65">{{ $k['judul'] }}</div>
            <div style="font-size:1.25rem;font-weight:700;white-space:nowrap;font-variant-numeric:tabular-nums;{{ $k['utama'] ? 'color:rgb(var(--primary-500))' : '' }}">
                {{ $k['nilai'] }} <span style="font-size:.75rem;font-weight:500;opacity:.7">{{ $k['satuan'] }}</span>
            </div>
        </div>
    @endforeach
</div>
