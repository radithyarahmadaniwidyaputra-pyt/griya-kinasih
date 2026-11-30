<div class="detail-card" style="padding:22px 21px">
    <div style="font-size:16px;line-height:24px;font-weight:600;color:#182230">Ringkasan Properti</div>
    <div id="gk-bs-img" style="height:180px;border-radius:10px;background:#e8eeea;margin-top:16px"></div>
    <div id="gk-bs-name" style="font-size:16px;line-height:24px;color:#182230;margin-top:12px">{{ $p['name'] ?? '-' }}</div>
    <div id="gk-bs-loc" style="font-size:11px;line-height:16px;color:#475467;margin-top:8px">{{ $p['locLabel'] ?? '-' }}</div>
    <div id="gk-bs-price" class="{{ ($p['isKos'] ?? true) ? 'text-kos' : 'text-ruko' }}" style="font-size:16px;line-height:24px;font-weight:700;margin-top:8px">{{ $p['price'] ?? '-' }}</div>
    <div class="card-facilities" id="gk-bs-fac" style="margin-top:10px;gap:14px;flex-wrap:wrap"></div>
</div>
<div class="detail-card" style="padding:22px 21px">
    <div style="font-size:16px;line-height:24px;font-weight:600;color:#182230">Ringkasan Biaya</div>
    <div style="margin-top:12px">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;min-height:55px;border-bottom:1px solid #eceef2;font-size:12px"><span style="color:#475467">Harga sewa per periode</span><strong id="gk-bs-unit-price" style="color:#182230;text-align:right">{{ $p['price'] ?? '-' }}</strong></div>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;min-height:55px;border-bottom:1px solid #eceef2;font-size:12px"><span style="color:#475467">Durasi kontrak</span><strong id="gk-bs-dur" style="color:#182230;text-align:right">{{ ($p['isKos'] ?? true) ? '1 Bulan' : '1 Tahun' }}</strong></div>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;min-height:55px;border-bottom:1px solid #eceef2;font-size:12px"><span style="color:#475467">Tagihan pertama</span><strong id="gk-bs-first-bill" style="color:#182230;text-align:right">{{ $p['price'] ?? '-' }}</strong></div>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;min-height:64px;border-bottom:1px solid #eceef2;font-size:12px"><span style="color:#475467">Estimasi total kontrak</span><strong id="gk-bs-total" class="{{ ($p['isKos'] ?? true) ? 'text-kos' : 'text-ruko' }}" style="font-size:18px;font-weight:700">{{ $p['price'] ?? '-' }}</strong></div>
    </div>
    <div style="font-size:11px;line-height:16px;color:#475467;margin-top:20px">Tagihan pertama diterbitkan untuk 1 periode awal dan dibayarkan dalam 24 jam.</div>
</div>
