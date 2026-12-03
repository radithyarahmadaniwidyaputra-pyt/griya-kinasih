<footer>
    <div class="footer-main">
        <div class="footer-left">
            <img src="{{ asset('assets/logo-full.png') }}" alt="Griya Kinasih" width="132" height="52" style="margin-left:4px">
            <p>Griya Kinasih merupakan tempat penyewaan properti yang menyediakan pilihan kos dan ruko. Setiap properti dilengkapi dengan informasi mengenai fasilitas, harga, lokasi, dan ketersediaan unit untuk membantu Anda menemukan tempat yang sesuai dengan kebutuhan.</p>
            <a href="{{ route('properti') }}" class="footer-viewmore">VIEW MORE <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"></path></svg></a>
        </div>
        <div class="footer-right">
            <h3>Contact Us</h3>
            <div class="footer-contact-list">
                <a id="gk-footer-map" href="{{ route('kontak') }}" target="_blank" rel="noopener noreferrer" class="footer-contact-item" title="Lokasi">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"></path><circle cx="12" cy="10" r="3"></circle></svg>
                    <span id="gk-footer-addr-text">Memuat alamat...</span>
                </a>
                <a id="gk-footer-wa" href="{{ route('kontak') }}" target="_blank" rel="noopener noreferrer" class="footer-contact-item" title="WhatsApp">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                    <span id="gk-footer-wa-text">-</span>
                </a>
                <a id="gk-footer-mail" href="{{ route('kontak') }}" class="footer-contact-item" title="Email">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"></rect><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path></svg>
                    <span id="gk-footer-mail-text">-</span>
                </a>
            </div>
        </div>
    </div>
    <div class="footer-copyright">&copy; Copyright 2026. All Rights Reserved.</div>
</footer>
