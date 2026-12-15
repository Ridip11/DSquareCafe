<?php
/**
 * RECONSTRUCTED FROM POSTER (Capstone I footer: Quick Link / Order Online / Contact Info).
 * The ABOUT / TERMS / PRIVACY links come from the ORIGINAL Capstone II footer.
 */
?>
</main>

<footer id="contact" class="site-footer">
    <div class="footer-container">
        <div class="footer-brand">
            <img src="<?= e(asset('images/ui/logo-coffee.svg')) ?>" alt="D'Square Cafe coffee cup logo" width="150" height="150">
            <span>D'Square<br>Cafe</span>
        </div>
        <div class="link-list">
            <h3>Quick Link</h3>
            <ul>
                <li><a href="<?= e(url('index.php')) ?>">Home</a></li>
                <li><a href="<?= e(url('menu.php')) ?>">Product</a></li>
                <li><a href="<?= e(url('news.php')) ?>">Blogs</a></li>
            </ul>
        </div>
        <div class="link-list">
            <h3>Order Online</h3>
            <ul>
                <li><a href="<?= e(url('menu.php')) ?>">Order Item</a></li>
                <li><a href="<?= e(url('about.php#payment')) ?>">Payment Method</a></li>
            </ul>
        </div>
        <div class="link-list">
            <h3>Contact Info</h3>
            <ul class="contact-list">
                <li><span class="ci ci-phone" aria-hidden="true"></span><?= e($cafe['phone'] ?? '') ?></li>
                <li><span class="ci ci-mail" aria-hidden="true"></span><?= e($cafe['email'] ?? '') ?></li>
                <li><span class="ci ci-pin" aria-hidden="true"></span><?= e($cafe['city'] ?? '') ?></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <span>&copy; D'Square Cafe &middot; Undergraduate capstone (2022&ndash;2023), restored 2026</span>
        <span>
            <a href="<?= e(url('about.php')) ?>">About</a>
            <a href="<?= e(url('about.php#terms')) ?>">Terms</a>
            <a href="<?= e(url('about.php#privacy')) ?>">Privacy</a>
	    <a href="<?= e(url('admin/login.php')) ?>">Staff Login</a>
        </span>
    </div>
</footer>
</body>
</html>
