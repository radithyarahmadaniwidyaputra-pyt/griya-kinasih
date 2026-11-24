@php
    $type = $property['type'] ?? 'kos';
    $accent = $type === 'kos' ? 'kos' : 'ruko';
    $available = $property['available'] ?? true;
@endphp
<div class="card">
    <div class="card-img">
        @if($available)
            <span class="badge badge-available">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="m9 12 2 2 4-4"></path></svg>
                Tersedia
            </span>
        @else
            <span class="badge badge-unavailable">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#d92d20" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="m15 9-6 6"></path><path d="m9 9 6 6"></path></svg>
                Belum tersedia
            </span>
        @endif
    </div>
    <div class="card-body">
        <div class="card-type">{{ ucfirst($type) }} · Brebes</div>
        <div class="card-name">{{ $property['name'] }}</div>
        <div class="card-price {{ $accent }}">{{ $property['price'] }}</div>
        <div class="card-facilities">
            <span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 4 8 6"></path><path d="M17 19v2"></path><path d="M2 12h20"></path><path d="M7 19v2"></path><path d="M9 5 7.621 3.621A2.121 2.121 0 0 0 4 5v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-5"></path></svg>Kamar mandi</span>
            <span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h.01"></path><path d="M2 8.82a15 15 0 0 1 20 0"></path><path d="M5 12.859a10 10 0 0 1 14 0"></path><path d="M8.5 16.429a5 5 0 0 1 7 0"></path></svg>Wi-Fi</span>
            <span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.8 19.6A2 2 0 1 0 14 16H2"></path><path d="M17.5 8a2.5 2.5 0 1 1 2 4H2"></path><path d="M9.8 4.4A2 2 0 1 1 11 8H2"></path></svg>AC</span>
        </div>
        @if($available)
            <a href="{{ route('properti.detail', $property['slug']) }}" class="card-btn {{ $accent }}" style="display:flex;align-items:center;justify-content:center;text-decoration:none">Lihat Detail</a>
        @else
            <div class="card-btn-split">
                <a href="{{ route('properti.detail', $property['slug']) }}" class="card-btn {{ $accent }}" style="display:flex;align-items:center;justify-content:center;text-decoration:none">Lihat Detail</a>
                <a href="{{ route('waiting-list') }}" class="card-btn" style="display:flex;align-items:center;justify-content:center;text-decoration:none;background:#fff;color:#1f653e;border:1px solid #4f8a68">Waiting List</a>
            </div>
        @endif
    </div>
</div>
