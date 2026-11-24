@extends('layouts.admin')
@section('title','Review - Admin Griya Kinasih')

@section('content')
<div class="admin-header-flex">
    <div>
        <div class="admin-page-label">ADMIN</div>
        <h1 class="admin-page-title">Review</h1>
        <p class="admin-page-sub">Review dan rating dari penyewa.</p>
    </div>
    <button class="btn-admin-outline" onclick="resetReview()">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
        Refresh
    </button>
</div>

{{-- 4 Stat Cards sesuai REVIEW.png & REVIEW HAPUS.png --}}
<div class="stat-cards">
    <div class="stat-card">
        <div class="stat-card-label">Total Review</div>
        <div class="stat-card-value" id="stat-total-review">5</div>
        <div class="stat-card-sub" id="stat-sub-review">dari penyewa aktif</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">Rating Rata-rata</div>
        <div class="stat-card-value" id="stat-avg-rating">4.6</div>
        <div class="stat-card-sub" id="stat-sub-avg">5 review total</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">Rating 5 Bintang</div>
        <div class="stat-card-value" id="stat-5star">3</div>
        <div class="stat-card-sub">sangat puas</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">Perlu Ditinjau</div>
        <div class="stat-card-value">0</div>
        <div class="stat-card-sub muted">Tidak ada laporan</div>
    </div>
</div>

<div class="panel" style="margin-top:24px">
    <div class="panel-title">Distribusi Rating</div>
    <div class="rating-dist">
        <div class="rating-row">
            <div class="stars">★★★★★</div>
            <div class="bar-track"><div class="bar-fill" id="bar-5" style="width:60%"></div></div>
            <div class="count" id="count-5">3</div>
        </div>
        <div class="rating-row">
            <div class="stars">★★★★☆</div>
            <div class="bar-track"><div class="bar-fill" id="bar-4" style="width:40%"></div></div>
            <div class="count" id="count-4">2</div>
        </div>
        <div class="rating-row">
            <div class="stars">★★★☆☆</div>
            <div class="bar-track"><div class="bar-fill" id="bar-3" style="width:0%"></div></div>
            <div class="count" id="count-3">0</div>
        </div>
        <div class="rating-row">
            <div class="stars">★★☆☆☆</div>
            <div class="bar-track"><div class="bar-fill" id="bar-2" style="width:0%"></div></div>
            <div class="count" id="count-2">0</div>
        </div>
        <div class="rating-row">
            <div class="stars">★☆☆☆☆</div>
            <div class="bar-track"><div class="bar-fill" id="bar-1" style="width:0%"></div></div>
            <div class="count" id="count-1">0</div>
        </div>
    </div>
</div>

{{-- Review Grid (5 reviews sesuai REVIEW.png) --}}
<div class="review-grid" id="review-grid">
    {{-- Review 1 --}}
    <div class="review-card" data-rating="5" id="card-alya">
        <div>
            <div class="review-card-header">
                <div class="review-user">
                    <div class="review-avatar">AP</div>
                    <div>
                        <div class="review-name">Alya Pratama</div>
                        <div class="review-meta">Kos Griya Kinasih A</div>
                    </div>
                </div>
                <div class="review-stars">★★★★★</div>
            </div>
            <div class="review-text">Tempatnya nyaman dan informasi sewanya jelas. Proses pembayaran juga mudah dan cepat.</div>
        </div>
        <div class="review-card-footer">
            <button class="btn-action red" onclick="hapusReview(this, 5)">Hapus</button>
        </div>
    </div>

    {{-- Review 2 --}}
    <div class="review-card" data-rating="4" id="card-dimas">
        <div>
            <div class="review-card-header">
                <div class="review-user">
                    <div class="review-avatar">DA</div>
                    <div>
                        <div class="review-name">Dimas Ardiansyah</div>
                        <div class="review-meta">Kos Griya Kinasih B</div>
                    </div>
                </div>
                <div class="review-stars">★★★★☆</div>
            </div>
            <div class="review-text">Lokasi cukup strategis dan proses administrasinya praktis. Pelayanan responsif.</div>
        </div>
        <div class="review-card-footer">
            <button class="btn-action red" onclick="hapusReview(this, 4)">Hapus</button>
        </div>
    </div>

    {{-- Review 3 --}}
    <div class="review-card" data-rating="5" id="card-naya">
        <div>
            <div class="review-card-header">
                <div class="review-user">
                    <div class="review-avatar">NP</div>
                    <div>
                        <div class="review-name">Naya Putri</div>
                        <div class="review-meta">Ruko Griya Kinasih 02</div>
                    </div>
                </div>
                <div class="review-stars">★★★★★</div>
            </div>
            <div class="review-text">Informasi properti sesuai dan pembayaran mudah melalui gateway. Sangat direkomendasikan.</div>
        </div>
        <div class="review-card-footer">
            <button class="btn-action red" onclick="hapusReview(this, 5)">Hapus</button>
        </div>
    </div>

    {{-- Review 4 (Target Hapus di REVIEW HAPUS.png) --}}
    <div class="review-card" data-rating="4" id="card-raka">
        <div>
            <div class="review-card-header">
                <div class="review-user">
                    <div class="review-avatar">RW</div>
                    <div>
                        <div class="review-name">Raka Wijaya</div>
                        <div class="review-meta">Kos Griya Kinasih A</div>
                    </div>
                </div>
                <div class="review-stars">★★★★☆</div>
            </div>
            <div class="review-text">Pengelolaan sewa cukup jelas, terutama untuk riwayat pembayaran bulanan.</div>
        </div>
        <div class="review-card-footer">
            <button class="btn-action red" onclick="hapusReview(this, 4)">Hapus</button>
        </div>
    </div>

    {{-- Review 5 --}}
    <div class="review-card" data-rating="5" id="card-sari">
        <div>
            <div class="review-card-header">
                <div class="review-user">
                    <div class="review-avatar">SD</div>
                    <div>
                        <div class="review-name">Sari Dewi</div>
                        <div class="review-meta">Kos Griya Kinasih C</div>
                    </div>
                </div>
                <div class="review-stars">★★★★★</div>
            </div>
            <div class="review-text">Kamar bersih, fasilitas lengkap, dan sistem pembayaran digital sangat memudahkan.</div>
        </div>
        <div class="review-card-footer">
            <button class="btn-action red" onclick="hapusReview(this, 5)">Hapus</button>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
// State management sesuai REVIEW HAPUS.png
let totalReview = 5;
let count5 = 3;
let count4 = 2;

function hapusReview(btn, rating) {
    if (!confirm('Hapus review ini?')) return;
    const card = btn.closest('.review-card');
    card.remove();

    totalReview--;
    if (rating === 5) count5--;
    if (rating === 4) count4--;

    const newAvg = totalReview > 0 ? (((count5 * 5) + (count4 * 4)) / totalReview).toFixed(1) : '0';

    document.getElementById('stat-total-review').textContent = totalReview;
    document.getElementById('stat-avg-rating').textContent = newAvg;
    document.getElementById('stat-sub-avg').textContent = totalReview + ' review total';
    document.getElementById('stat-5star').textContent = count5;

    document.getElementById('count-5').textContent = count5;
    document.getElementById('count-4').textContent = count4;
    document.getElementById('bar-5').style.width = totalReview > 0 ? ((count5 / totalReview) * 100) + '%' : '0%';
    document.getElementById('bar-4').style.width = totalReview > 0 ? ((count4 / totalReview) * 100) + '%' : '0%';
}

function resetReview() {
    location.reload();
}
</script>
@endpush
