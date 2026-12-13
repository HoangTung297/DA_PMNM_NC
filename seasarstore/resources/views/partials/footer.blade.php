<footer class="site-footer" id="newsletter">
    <div class="shell footer-grid">
        <div class="footer-brand">
            <a class="brand brand-light" href="{{ url('/') }}"><span class="brand-mark">{{ mb_strtoupper(mb_substr($storeSettings?->store_name ?: 'SEASAR', 0, 1)) }}</span><span>{{ $storeSettings?->store_name ?: 'SEASAR' }}<span class="brand-dot">.</span></span></a>
            <p>Đồ bóng đá cho những người luôn muốn chơi thêm một trận.</p>
            <div class="social-links" aria-label="Mạng xã hội">
                <a href="#instagram" aria-label="Instagram">ig</a>
                <a href="#facebook" aria-label="Facebook">f</a>
                <a href="#youtube" aria-label="Youtube">yt</a>
            </div>
        </div>
        <div>
            <h3>Mua sắm</h3>
            <a href="{{ route('products.index') }}">Sản phẩm mới</a>
            <a href="{{ route('products.index') }}">Áo đấu</a>
            <a href="{{ route('products.index') }}">Giày bóng đá</a>
            <a href="{{ route('products.index') }}">Phụ kiện</a>
        </div>
        <div>
            <h3>Hỗ trợ</h3>
            <a href="#size">Hướng dẫn chọn size</a>
            <a href="#shipping">Vận chuyển & đổi trả</a>
            @if ($storeSettings?->store_email)
                <a href="mailto:{{ $storeSettings->store_email }}">{{ $storeSettings->store_email }}</a>
            @else
                <a href="#contact">Liên hệ với {{ $storeSettings?->store_name ?: 'SEASAR' }}</a>
            @endif
            <a href="#faq">Câu hỏi thường gặp</a>
        </div>
        <div class="footer-signup">
            <h3>Ở lại cùng cuộc chơi</h3>
            <p>Nhận thông báo về drop mới, ưu đãi và câu chuyện từ sân bóng.</p>
            <form class="signup-form" action="#newsletter" method="get">
                <label class="sr-only" for="email">Email của bạn</label>
                <input id="email" name="email" type="email" placeholder="Email của bạn" required>
                <button type="submit" aria-label="Đăng ký nhận tin">↗</button>
            </form>
        </div>
    </div>
    <div class="shell footer-bottom">
        <span>© {{ date('Y') }} {{ $storeSettings?->store_name ?: 'SEASAR' }}</span>
        <span>Made for the next play.</span>
    </div>
</footer>
