<?php
/* =====================================================================
   footer.php — bottom of every page (closes what header.php opened)
   ===================================================================== */
?>
<?php if (($layout ?? 'public') === 'dashboard'): ?>
            </main>
            <footer class="dash-footer">
                &copy; <?= date('Y') ?> <?= APP_NAME ?> · Multi-tenant pet care &amp; veterinary management
            </footer>
        </div><!-- /.dash-body -->
    </div><!-- /.dash -->
<?php else: ?>
    </main>
    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-brand">
                <a class="brand brand-light" href="<?= url('index.php') ?>">
                    <span class="brand-mark"><?= icon('paw') ?></span>
                    <span class="brand-text">PetCare<span>Hub</span></span>
                </a>
                <p>One platform for pet owners and veterinary clinics: find a clinic, book a slot online and keep every visit in a permanent medical history.</p>
            </div>
            <div>
                <h3>Explore</h3>
                <ul>
                    <li><a href="<?= url('clinics.php') ?>">Find a clinic</a></li>
                    <li><a href="<?= url('veterinarians.php') ?>">Veterinarians</a></li>
                    <li><a href="<?= url('about.php') ?>">About PetCare Hub</a></li>
                </ul>
            </div>
            <div>
                <h3>Pet owners</h3>
                <ul>
                    <li><a href="<?= url('register.php') ?>">Create an account</a></li>
                    <li><a href="<?= url('login.php') ?>">Log in</a></li>
                    <li><a href="<?= url('owner/book-appointment.php') ?>">Book an appointment</a></li>
                </ul>
            </div>
            <div>
                <h3>Clinics</h3>
                <ul>
                    <li><a href="<?= url('register-clinic.php') ?>">Register your clinic</a></li>
                    <li><a href="<?= url('login.php') ?>">Staff login</a></li>
                    <li><a href="<?= url('about.php#how-it-works') ?>">How it works</a></li>
                </ul>
            </div>
        </div>
        <div class="container footer-bottom">
            <span>&copy; <?= date('Y') ?> <?= APP_NAME ?>. BS Computer Science – Web Technologies project.</span>
            <span>Photos: <a href="https://unsplash.com" target="_blank" rel="noopener">Unsplash</a></span>
        </div>
    </footer>
<?php endif; ?>
<script src="<?= url('assets/js/main.js') ?>"></script>
</body>
</html>
