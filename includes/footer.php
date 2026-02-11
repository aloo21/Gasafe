        </div> <!-- Close container -->
    </main>

    <footer class="footer" , style="color: var(--white); background: var(--white-color);">
        <div class="container">
            <hr style="border: 0; border-top: 1px solid #ffffff4c; opacity: 0.5;"><br>
            <div class="footer-content">
                <div class="footer-section">
                    <h3 class="footer-title">من نحن</h3>
                    <p>GASAFE هو نظام ذكي لكشف تسرب الغاز يوفر حماية متقدمة لمنزلك أو عملك من خلال تقنيات مبتكرة.</p>
                </div>
                <div class="footer-section">
                    <h3 class="footer-title">رؤيتنا</h3>
                    <p>GASAFE توفير حماية ذكية وآمنة لكل منزل ومؤسسة في اليمن من مخاطر تسرب الغاز، من خلال تكنولوجيا حديثة ومراقبة فورية لتعزيز السلامة وحماية الأرواح والممتلكات.</p>
                </div>    
                <div class="footer-section">
                    <h3 class="footer-title">تواصل معنا</h3>
                    <ul class="footer-links">
                        <li>البريد الإلكتروني: gasafe@gmail.com</li>
                        <li>الهاتف: +966 12 345 6789</li>
                        <li>العنوان: اليمن - صنعاء - شارع الزبيري</li>
                    </ul>
                </div>
            </div>   
            <div class="copyright">
                <p>&copy; <?php echo date('Y'); ?> GASAFE. جميع الحقوق محفوظة.</p>
            </div>
        </div>
    </footer>
    <!-- Additional page-specific scripts can be added here -->
    <?php if (isset($additional_js)): ?>
        <?php echo $additional_js; ?>
    <?php endif; ?>
</body>
</html>