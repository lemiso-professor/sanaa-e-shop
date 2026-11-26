</main>
<footer class="site-footer">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-4">
        <div class="brand brand--light mb-3"><span class="brand__text">Sana <em>E-Shop</em></span></div>
        <p class="footer-text"><?= e(APP_TAGLINE) ?> We connect Kenyan fashion designers, painters, carvers, beadwork artists and musicians with customers everywhere.</p>
        <div class="social"><a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a><a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a><a href="#" aria-label="X"><i class="fa-brands fa-x-twitter"></i></a><a href="#" aria-label="TikTok"><i class="fa-brands fa-tiktok"></i></a></div>
      </div>
      <div class="col-6 col-lg-2"><h6>Shop</h6><ul>
        <li><a href="<?= url('products.php') ?>">All products</a></li>
        <?php foreach (array_slice(rows('SELECT name, slug FROM categories ORDER BY id'), 0, 4) as $c): ?><li><a href="<?= url('products.php?category=' . urlencode($c['slug'])) ?>"><?= e($c['name']) ?></a></li><?php endforeach; ?>
      </ul></div>
      <div class="col-6 col-lg-2"><h6>Sana E-Shop</h6><ul>
        <li><a href="<?= url('creators.php') ?>">Our creators</a></li>
        <li><a href="<?= url('become-seller.php') ?>">Become a seller</a></li>
        <li><a href="<?= url('become-rider.php') ?>">Become a rider</a></li>
        <li><a href="<?= url('login.php') ?>">Log in</a></li>
        <li><a href="<?= url('register.php') ?>">Create account</a></li>
      </ul></div>
      <div class="col-lg-4"><h6>Contact</h6><ul class="contact">
        <li><i class="fa-solid fa-location-dot"></i> <?= e(setting('contact_address', 'Nairobi, Kenya')) ?></li>
        <li><i class="fa-solid fa-phone"></i> <?= e(setting('contact_phone', '+254 700 000 000')) ?></li>
        <li><i class="fa-solid fa-envelope"></i> <?= e(setting('contact_email', 'hello@sanaaeshop.co.ke')) ?></li>
      </ul></div>
    </div>
    <div class="footer-bottom"><span>© <?= date('Y') ?> <?= e(APP_NAME) ?>. Made with care in Kenya.</span><span>Payments: Cash on Delivery · M-Pesa</span></div>
  </div>
</footer>
<div class="toast-stack" id="toastStack" aria-live="polite"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/app.js') ?>?v=3"></script>
</body>
</html>
