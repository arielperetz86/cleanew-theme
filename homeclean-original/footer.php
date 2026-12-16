<section class="footer-area">
    <div class="container">
        <div class="footer-info">
            <div class="foioter-right">
                <div class="footer-menu-area">
                    <div class="footer-col">
                        <?php if ( ! dynamic_sidebar( 'footer-menu-1' ) ) : ?>
                        <h4>חברת ניקיון</h4>
                        <ul>
                            <li><a href="#">פוליש קריסטל</a></li>
                            <li><a href="#">ניקיון משרדים</a></li>
                            <li><a href="#">ניקיון דירה חדשה</a></li>
                            <li><a href="#">פוליש לבית חדש</a></li>
                            <li><a href="#">ניקיון אחרי שיפוץ</a></li>
                            <li><a href="#">ניקיון בתים אחרי מסירה</a></li>
                            <li><a href="#">פוליש</a></li>
                        </ul>
                        <?php endif; ?>
                    </div>
                    <div class="footer-col">
                        <?php if ( ! dynamic_sidebar( 'footer-menu-2' ) ) : ?>
                        <h4>אזורי שירות</h4>
                        <ul>
                            <li><a href="#">חיפה והצפון</a></li>
                            <li><a href="#">ירושלים והסביבה</a></li>
                            <li><a href="#">מרכז הארץ</a></li>
                            <li><a href="#">אזור השפלה</a></li>
                            <li><a href="#">באר שבע והדרום</a></li>
                        </ul>
                        <?php endif; ?>
                    </div>
                    <div class="footer-col">
                        <?php if ( ! dynamic_sidebar( 'footer-menu-3' ) ) : ?>
                        <h4>שירותים נוספים</h4>
                        <ul>
                            <li><a href="#">מחירון שירותי ניקיון</a></li>
                            <li><a href="#">אודות לבנדר</a></li>
                            <li><a href="#">שאלות ותשובות</a></li>
                            <li><a href="#">הבלוג</a></li>
                            <li><a href="#">צור קשר</a></li>
                        </ul>
                        <?php endif; ?>
                    </div>
                    <div class="footer-col">
                        <?php if ( ! dynamic_sidebar( 'footer-menu-4' ) ) : ?>
                        <h4>שירותים נוספים</h4>
                        <ul>
                            <li><a href="#">מחירון שירותי ניקיון</a></li>
                            <li><a href="#">אודות לבנדר</a></li>
                            <li><a href="#">שאלות ותשובות</a></li>
                            <li><a href="#">הבלוג</a></li>
                            <li><a href="#">צור קשר</a></li>
                        </ul>
                        <?php endif; ?>
                    </div>
                    <div class="footer-col">
                        <?php if ( ! dynamic_sidebar( 'footer-menu-5' ) ) : ?>
                        <h4>שירותים נוספים</h4>
                        <ul>
                            <li><a href="#">מחירון שירותי ניקיון</a></li>
                            <li><a href="#">אודות לבנדר</a></li>
                            <li><a href="#">שאלות ותשובות</a></li>
                            <li><a href="#">הבלוג</a></li>
                            <li><a href="#">צור קשר</a></li>
                        </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php
            $smalltext_txt      = get_field( 'smalltext', 'option' );
            $footer_logo_url    = get_field( 'footer_logo', 'option' );
            $facebook_link_url  = get_field( 'facebook_link', 'option' );
            $instagram_link_url = get_field( 'instagram_link', 'option' );
            $tiktok_link_url    = get_field( 'tiktok_link', 'option' );
            $youtube_link_url   = get_field( 'youtube_link', 'option' );
            ?>

            <div class="footer-left">
                <div class="footer-logo">
                    <img src="<?php echo esc_url( $footer_logo_url ); ?>" alt="">
                </div>
                <div class="smalltxt"><?php echo $smalltext_txt; ?></div>
                <div class="sociallink">
                    <?php if ( ! empty( $youtube_link_url ) ) : ?>
                    <a target="_blank" href="<?php echo esc_url( $youtube_link_url ); ?>"><img src="<?php echo esc_url( get_template_directory_uri() ); ?>/images/youtube-icon.png" alt="YouTube"></a>
                    <?php endif; ?>
                    <?php if ( ! empty( $facebook_link_url ) ) : ?>
                    <a target="_blank" href="<?php echo esc_url( $facebook_link_url ); ?>"><img src="<?php echo esc_url( get_template_directory_uri() ); ?>/images/facebook-icon.png" alt="Facebook"></a>
                    <?php endif; ?>
                    <?php if ( ! empty( $instagram_link_url ) ) : ?>
                    <a target="_blank" href="<?php echo esc_url( $instagram_link_url ); ?>"><img src="<?php echo esc_url( get_template_directory_uri() ); ?>/images/insta-icon.png" alt="Instagram"></a>
                    <?php endif; ?>
                    <?php if ( ! empty( $tiktok_link_url ) ) : ?>
                    <a target="_blank" href="<?php echo esc_url( $tiktok_link_url ); ?>"><img src="<?php echo esc_url( get_template_directory_uri() ); ?>/images/tiktok-icon.png" alt="TikTok"></a>
                    <?php endif; ?>
                </div>
            </div>

        </div>
        <?php $copyright_info_txt = get_field( 'copyright_info', 'option' ); ?>
        <div class="copyright-info">
            <p><?php echo $copyright_info_txt; ?></p>
        </div>
    </div>
</section>

<script>
if ( window.jQuery ) {
    jQuery.event.special.touchstart = {
        setup: function( _, ns, handle ) {
            this.addEventListener("touchstart", handle, { passive: !(ns || []).includes("noPreventDefault") });
        }
    };
    jQuery.event.special.touchmove = {
        setup: function( _, ns, handle ) {
            this.addEventListener("touchmove", handle, { passive: !(ns || []).includes("noPreventDefault") });
        }
    };
    jQuery.event.special.wheel = {
        setup: function( _, ns, handle ){
            this.addEventListener("wheel", handle, { passive: true });
        }
    };
    jQuery.event.special.mousewheel = {
        setup: function( _, ns, handle ){
            this.addEventListener("mousewheel", handle, { passive: true });
        }
    };
}
</script>
<?php wp_footer(); ?>
</body>
</html>