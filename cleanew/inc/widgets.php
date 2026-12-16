<?php
/**
 * Small site-wide pieces that used to come from plugins:
 * accessibility toolbar (AccessibleWP), WhatsApp button (Click to Chat),
 * cookie notice (Cookie Compliance), and the theme shortcodes.
 * Markup is identical to the plugins' so the existing CSS and look stay the same.
 */
defined( 'ABSPATH' ) || exit;

const CN_WHATSAPP = '972506098880';
const CN_WHATSAPP_TEXT = 'הגעתי דרך אתר נקי כמו חדש אשמח לשמוע פרטים לגבי השירות..';

add_action( 'wp_footer', function () {
	get_template_part( 'parts/acwp' );
	get_template_part( 'parts/whatsapp' );
	echo '<span class="ht_ctc_chat_data" data-number="' . esc_attr( CN_WHATSAPP ) . '" data-text="' . esc_attr( CN_WHATSAPP_TEXT ) . '" hidden></span>' . "\n";
	get_template_part( 'parts/cookie' );
}, 5 );

/** [dynamic_date] — "the price was checked in <month> <year>". */
function cn_dynamic_date_shortcode() {
	return '<span style="font-weight: bold; color: #0073aa; font-size: 18px; background-color: #f9f9f9; padding: 5px 10px; border-radius: 5px; text-align: center;border: 1px solid;line-height: 74px;">המחיר נבדק בחודש ' . esc_html( wp_date( 'F' ) ) . ' בשנת ' . esc_html( wp_date( 'Y' ) ) . '</span>';
}
add_shortcode( 'dynamic_date', 'cn_dynamic_date_shortcode' );

/** [custom_button]text[/custom_button] — link to the Google reviews. */
function cn_custom_button_shortcode( $atts, $content = null ) {
	$text = $content ? $content : 'אם תרצה לראות ביקורות והמלצות נוספות עלינו לחץ כאן';
	$url  = 'https://www.google.com/search?client=firefox-b-d&sca_esv=576fa12ddf34293e&sxsrf=ADLYWILI1P3lRbxSHnPqSmdLnv_aWLjaCQ:1737035838933&kgmid=/g/11y31lsh4p&q=%D7%A0%D7%A7%D7%99+%D7%9B%D7%9E%D7%95+%D7%97%D7%93%D7%A9+-+%D7%97%D7%91%D7%A8%D7%AA+%D7%A0%D7%99%D7%A7%D7%99%D7%95%D7%9F&shndl=30&shem=lcuac,uaasie&source=sh/x/loc/uni/m1/1&kgs=0a0e87cc2387ae4e#lrd=0x151d4bbc56f610d9:0xfdd7398ee6033ad,3,,,,';
	return '
    <div class="button1">
        <a style="color: #000;" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">
            ' . esc_html( $text ) . '
        </a>
    </div>';
}
add_shortcode( 'custom_button', 'cn_custom_button_shortcode' );

/** Widget titles may contain [link href="..."]text[/link]. */
add_filter( 'widget_title', function ( $title ) {
	$title = str_replace( '[link', '<a', $title );
	$title = str_replace( '[/link]', '</a>', $title );
	return str_replace( ']', '>', $title );
} );

/** Old template helper: print the first $num words of the excerpt. */
if ( ! function_exists( 'excerpt' ) ) {
	function excerpt( $num ) {
		$words = explode( ' ', get_the_excerpt(), $num + 1 );
		array_pop( $words );
		echo implode( ' ', $words ); // phpcs:ignore
	}
}
