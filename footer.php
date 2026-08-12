<?php // footer.php ?>
<!-- ============================================================ -->
<!-- FOOTER -->
<!-- ============================================================ -->
<footer class="site-footer mt-5">
    <!-- Footer Top -->
    <div class="footer-top">
        <div class="container">
            <div class="row g-4">
                <!-- About -->
                <div class="col-lg-3 col-md-6">
                    <div class="footer-brand mb-3">
                        <i class="fas fa-shopping-bag me-2"></i>Sajilo Bazar
                    </div>
                    <p class="footer-desc">Nepal's trusted online marketplace. Connecting buyers and sellers across the country.</p>
                    <div class="social-links mt-3">
                        <a href="#" class="social-link facebook" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="social-link instagram" title="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="social-link twitter" title="Twitter/X"><i class="fab fa-x-twitter"></i></a>
                        <a href="#" class="social-link youtube" title="YouTube"><i class="fab fa-youtube"></i></a>
                        <a href="#" class="social-link tiktok" title="TikTok"><i class="fab fa-tiktok"></i></a>
                    </div>
                </div>

                <!-- Quick Links -->
                <div class="col-lg-2 col-md-6 col-6">
                    <h6 class="footer-heading">Customer Service</h6>
                    <ul class="footer-links">
                        <li><a href="profile.php">My Account</a></li>
                        <li><a href="orders.php">Track Order</a></li>
                        <li><a href="#">Return Policy</a></li>
                        <li><a href="#">FAQs</a></li>
                        <li><a href="wishlist.php">Wishlist</a></li>
                    </ul>
                </div>

                <!-- Info -->
                <div class="col-lg-2 col-md-6 col-6">
                    <h6 class="footer-heading">About Us</h6>
                    <ul class="footer-links">
                        <li><a href="#">Our Story</a></li>
                        <li><a href="#">Careers</a></li>
                        <li><a href="#">Press</a></li>
                        <li><a href="contact.php">Contact Us</a></li>
                        <li><a href="#">Sitemap</a></li>
                    </ul>
                </div>

                <!-- Legal -->
                <div class="col-lg-2 col-md-6 col-6">
                    <h6 class="footer-heading">Legal</h6>
                    <ul class="footer-links">
                        <li><a href="#">Privacy Policy</a></li>
                        <li><a href="#">Terms & Conditions</a></li>
                        <li><a href="#">Cookie Policy</a></li>
                       
                    </ul>
                </div>

                <!-- Contact & App -->
                <div class="col-lg-3 col-md-6">
                    <h6 class="footer-heading">Contact Us</h6>
                    <ul class="footer-contact-list">
                        <li><i class="fas fa-map-marker-alt"></i><span>Ghorahi, Dang, Nepal</span></li>
                        <li><i class="fas fa-phone"></i><span>+977 9745228714</span></li>
                        <li><i class="fas fa-envelope"></i><span>support@sajilobazar.com.np</span></li>
                        <li><i class="fas fa-clock"></i><span>Mon–Fri, 9AM – 6PM NST</span></li>
                    </ul>
                    <!-- <h6 class="footer-heading mt-3">Download App</h6>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="#" class="app-badge"><i class="fab fa-google-play me-1"></i>Google Play</a>
                        <a href="#" class="app-badge"><i class="fab fa-apple me-1"></i>App Store</a>
                    </div> -->
                </div>
            </div>
        </div>
    </div>

    <!-- Footer Payments -->
   <div class="footer-payments">
    <div class="container">
        <div class="d-flex align-items-center justify-content-center gap-3 flex-wrap text-center">
            
            <span class="small">Accepted Payment Methods:</span>
            
            <div class="payment-icons d-flex gap-3">
                <span class="payment-icon"><i class="fas fa-university"></i> eSewa</span>
                <span class="payment-icon"><i class="fas fa-money-bill-wave"></i> Cash on Delivery</span>
            </div>

        </div>
    </div>
</div>

    <!-- Footer Bottom -->
    <div class="footer-bottom">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6 text-center text-md-start">
                    <p class="mb-0">&copy; <?= date('Y') ?> Sajilo Bazar. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-center text-md-end mt-2 mt-md-0">
                    <a href="#">Privacy Policy</a> &nbsp;|&nbsp;
                    <a href="#">Terms of Use</a> &nbsp;|&nbsp;
                    <a href="#">Cookie Settings</a>
                </div>
            </div>
        </div>
    </div>
</footer>

<!-- Toast notification -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index:9999">
    <div id="cartToast" class="toast align-items-center text-white bg-success border-0" role="alert">
        <div class="d-flex">
            <div class="toast-body"><i class="fas fa-check-circle me-2"></i><span id="toastMsg">Added to cart!</span></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

<!-- Scroll to top -->
<button id="scrollTop" class="scroll-top-btn" title="Back to top"><i class="fas fa-arrow-up"></i></button>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS -->
<script src="script.js"></script>
</body>
</html>
