<?php
declare(strict_types=1);
?>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <div class="brand footer-brand">
                <span class="brand-logo">VL</span>
                <span class="brand-text">
                    <strong>VL-PartTime</strong>
                    <small>Cầu nối việc làm bán thời gian an toàn tại Vĩnh Long</small>
                </span>
            </div>
            <p class="footer-desc">
                Nền tảng chuyên biệt hỗ trợ sinh viên các trường Đại học, Cao đẳng tại tỉnh Vĩnh Long tìm việc làm part-time theo ca học linh hoạt, kiểm duyệt tin đăng minh bạch và phòng chống lừa đảo.
            </p>
        </div>

        <div>
            <h4>Khám phá</h4>
            <ul class="footer-links">
                <li><a href="<?= e(url('jobs.php')) ?>">Tìm việc theo ca &amp; khu vực</a></li>
                <li><a href="<?= e(url('employers.php')) ?>">Nhà tuyển dụng</a></li>
                <li><a href="<?= e(url('categories.php')) ?>">Việc theo ngành nghề</a></li>
                <li><a href="<?= e(url('guide.php')) ?>">Cẩm nang an toàn</a></li>
                <li><a href="<?= e(url('register.php')) ?>">Tạo hồ sơ CV sinh viên</a></li>
                <li><a href="<?= e(url('register.php?role=employer')) ?>">Nhà tuyển dụng đăng tin</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container">
            <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> — Tìm việc làm part-time Vĩnh Long</span>
        </div>
    </div>
</footer>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<?php if (!empty($useMap)): ?>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script src="<?= e(url('assets/js/map.js')) ?>"></script>
<?php endif; ?>
</body>
</html>
