@extends('layouts.app')
@section('title', 'Properti - Griya Kinasih')

@section('page-header')
    <h1>Pilih Properti yang Sesuai</h1>
    <p>Jelajahi kos dan ruko Griya Kinasih.</p>
@endsection

@section('content')
<section style="max-width:1220px;margin:0 auto;padding:30px 20px 30px;min-height:600px">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap">
        <div class="filter-tabs">
            <button class="filter-tab active" onclick="filterProperty('semua', this)">Semua</button>
            <button class="filter-tab" onclick="filterProperty('kos', this)">Kos</button>
            <button class="filter-tab" onclick="filterProperty('ruko', this)">Ruko</button>
        </div>
        <div class="custom-dd">
            <button class="custom-dd-trigger" type="button">
                <span>Urutkan: Termurah</span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"></path></svg>
            </button>
            <div class="custom-dd-menu">
                <button type="button" class="selected" data-value="murah">Urutkan: Termurah</button>
                <button type="button" data-value="mahal">Urutkan: Termahal</button>
            </div>
        </div>
    </div>
    <div class="property-grid" style="margin-top:27px" id="property-list">
        <div class="property-item" data-type="kos" data-price="1200000">
            @include('partials.property-card', ['property' => ['name' => 'Kos Tipe A', 'type' => 'kos', 'price' => 'Rp1.200.000 / bulan', 'slug' => 'kos-tipe-a', 'available' => true]])
        </div>
        <div class="property-item" data-type="kos" data-price="1500000">
            @include('partials.property-card', ['property' => ['name' => 'Kos Tipe B', 'type' => 'kos', 'price' => 'Rp1.500.000 / bulan', 'slug' => 'kos-tipe-b', 'available' => true]])
        </div>
        <div class="property-item" data-type="ruko" data-price="35000000">
            @include('partials.property-card', ['property' => ['name' => 'Ruko A', 'type' => 'ruko', 'price' => 'Rp35.000.000 / tahun', 'slug' => 'ruko-a', 'available' => true]])
        </div>
        <div class="property-item" data-type="ruko" data-price="40000000">
            @include('partials.property-card', ['property' => ['name' => 'Ruko B', 'type' => 'ruko', 'price' => 'Rp40.000.000 / tahun', 'slug' => 'ruko-b', 'available' => false]])
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
let currentFilter = 'semua';

function filterProperty(type, btn) {
    currentFilter = type;
    document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.property-item').forEach(item => {
        item.style.display = (type === 'semua' || item.dataset.type === type) ? '' : 'none';
    });
}

function sortProperty(order) {
    const list = document.getElementById('property-list');
    const items = Array.from(list.querySelectorAll('.property-item'));
    items.sort((a, b) => {
        const pa = parseInt(a.dataset.price || '0', 10);
        const pb = parseInt(b.dataset.price || '0', 10);
        return order === 'mahal' ? (pb - pa) : (pa - pb);
    });
    items.forEach(it => list.appendChild(it));
}

document.querySelectorAll('.custom-dd-trigger').forEach(btn => {
    btn.addEventListener('click', e => {
        e.stopPropagation();
        const dd = btn.closest('.custom-dd');
        document.querySelectorAll('.custom-dd.open').forEach(d => { if(d!==dd) d.classList.remove('open'); });
        dd.classList.toggle('open');
    });
});
document.querySelectorAll('.custom-dd-menu button').forEach(btn => {
    btn.addEventListener('click', () => {
        const dd = btn.closest('.custom-dd');
        dd.querySelector('.custom-dd-trigger span').textContent = btn.textContent;
        dd.querySelectorAll('button').forEach(b => b.classList.remove('selected'));
        btn.classList.add('selected');
        dd.classList.remove('open');
        if(btn.dataset.value) sortProperty(btn.dataset.value);
    });
});
document.addEventListener('click', () => document.querySelectorAll('.custom-dd.open').forEach(d => d.classList.remove('open')));
</script>
@endpush
