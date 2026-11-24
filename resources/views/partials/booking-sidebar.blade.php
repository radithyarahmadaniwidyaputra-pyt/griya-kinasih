<div class="detail-card" style="padding:22px 21px">
    <div style="font-size:16px;line-height:24px;font-weight:600;color:#182230">Ringkasan Properti</div>
    <div style="height:180px;border-radius:10px;background:#e8eeea;margin-top:16px"></div>
    <div style="font-size:16px;line-height:24px;color:#182230;margin-top:12px">{{ $p['name'] }}</div>
    <div style="font-size:11px;line-height:16px;color:#475467;margin-top:8px">{{ $p['locLabel'] }}</div>
    <div class="{{ ($p['isKos'] ?? true) ? 'text-kos' : 'text-ruko' }}" style="font-size:16px;line-height:24px;font-weight:700;margin-top:8px">{{ $p['price'] }}</div>
    <div class="card-facilities" style="margin-top:10px;gap:14px">
        <span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 4 8 6"></path><path d="M17 19v2"></path><path d="M2 12h20"></path><path d="M7 19v2"></path><path d="M9 5 7.621 3.621A2.121 2.121 0 0 0 4 5v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-5"></path></svg>Kamar mandi</span>
        <span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h.01"></path><path d="M2 8.82a15 15 0 0 1 20 0"></path><path d="M5 12.859a10 10 0 0 1 14 0"></path><path d="M8.5 16.429a5 5 0 0 1 7 0"></path></svg>Wi-Fi</span>
        <span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.8 19.6A2 2 0 1 0 14 16H2"></path><path d="M17.5 8a2.5 2.5 0 1 1 2 4H2"></path><path d="M9.8 4.4A2 2 0 1 1 11 8H2"></path></svg>AC</span>
    </div>
</div>
<div class="detail-card" style="padding:22px 21px">
    <div style="font-size:16px;line-height:24px;font-weight:600;color:#182230">Ringkasan Biaya</div>
    <div style="margin-top:12px">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;min-height:55px;border-bottom:1px solid #eceef2;font-size:12px"><span style="color:#475467">Harga sewa</span><strong style="color:#182230;text-align:right">{{ $p['price'] }}</strong></div>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;min-height:55px;border-bottom:1px solid #eceef2;font-size:12px"><span style="color:#475467">Durasi sewa</span><strong style="color:#182230;text-align:right">{{ ($p['isKos'] ?? true) ? '1 Bulan' : '1 Tahun' }}</strong></div>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;min-height:64px;border-bottom:1px solid #eceef2;font-size:12px"><span style="color:#475467">Total estimasi pembayaran</span><strong class="{{ ($p['isKos'] ?? true) ? 'text-kos' : 'text-ruko' }}" style="font-size:18px;font-weight:700">{{ $p['price'] }}</strong></div>
    </div>
    <div style="font-size:11px;line-height:16px;color:#475467;margin-top:20px">Biaya sewa sesuai durasi yang dipilih.</div>
</div>
