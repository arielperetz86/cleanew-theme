<?php
/**
 * Admin screens that replace ACF's editing UI:
 *  - "הגדרות התבנית" page for the site-wide settings (phone, logos, social links, author box…)
 *  - "שאלות נפוצות" box on pages and posts (the FAQ repeater)
 *  - "תיבת כותב" checkbox
 * Values are stored exactly where ACF stored them, so nothing moves.
 * Rarely edited home-page fields stay editable in the core "Custom Fields" box.
 */
defined( 'ABSPATH' ) || exit;

function cn_admin_option_fields() {
	return array(
		'phone_text'           => array( 'טקסט מעל הטלפון', 'text' ),
		'phone_number'         => array( 'מספר טלפון', 'text' ),
		'whatsapp'             => array( 'וואטסאפ', 'text' ),
		'logo'                 => array( 'לוגו (מזהה תמונה)', 'image' ),
		'footer_logo'          => array( 'לוגו בפוטר (מזהה תמונה)', 'image' ),
		'smalltext'            => array( 'טקסט בפוטר', 'textarea' ),
		'copyright_info'       => array( 'זכויות יוצרים', 'text' ),
		'facebook_link'        => array( 'פייסבוק', 'url' ),
		'instagram_link'       => array( 'אינסטגרם', 'url' ),
		'tiktok_link'          => array( 'טיקטוק', 'url' ),
		'youtube_link'         => array( 'יוטיוב', 'url' ),
		'sidebar_form_heading' => array( 'כותרת טופס בצד', 'text' ),
		'sidebar_form_number'  => array( 'טלפון בטופס בצד', 'text' ),
		'sidebar_contact_form' => array( 'קוד טופס בצד', 'textarea' ),
		'author_name'          => array( 'שם הכותב', 'text' ),
		'author_sub_heading'   => array( 'כותרת משנה לכותב', 'text' ),
		'author_job_position'  => array( 'תפקיד הכותב', 'text' ),
		'author_picture'       => array( 'תמונת הכותב (מזהה תמונה)', 'image' ),
		'author_description'   => array( 'תיאור הכותב', 'textarea' ),
	);
}

add_action( 'admin_menu', function () {
	add_menu_page( 'הגדרות התבנית', 'הגדרות התבנית', 'edit_posts', 'theme-general-settings', 'cn_admin_options_page', 'dashicons-admin-generic', 59 );
} );

function cn_admin_options_page() {
	if ( isset( $_POST['cn_opts_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['cn_opts_nonce'] ), 'cn_opts' ) && current_user_can( 'edit_posts' ) ) {
		foreach ( cn_admin_option_fields() as $key => $f ) {
			if ( ! isset( $_POST[ 'cn_' . $key ] ) ) {
				continue;
			}
			$v = wp_unslash( $_POST[ 'cn_' . $key ] );
			switch ( $f[1] ) {
				case 'url':
					$v = esc_url_raw( $v );
					break;
				case 'image':
					$v = absint( $v ) ? absint( $v ) : '';
					break;
				case 'textarea':
					$v = current_user_can( 'unfiltered_html' ) ? $v : wp_kses_post( $v );
					break;
				default:
					$v = sanitize_text_field( $v );
			}
			update_option( 'options_' . $key, $v );
		}
		echo '<div class="notice notice-success"><p>נשמר.</p></div>';
	}
	echo '<div class="wrap"><h1>הגדרות התבנית</h1><form method="post">';
	wp_nonce_field( 'cn_opts', 'cn_opts_nonce' );
	echo '<table class="form-table">';
	foreach ( cn_admin_option_fields() as $key => $f ) {
		$v = get_option( 'options_' . $key, '' );
		echo '<tr><th><label for="cn_' . esc_attr( $key ) . '">' . esc_html( $f[0] ) . '</label></th><td>';
		if ( 'textarea' === $f[1] ) {
			echo '<textarea class="large-text" rows="5" id="cn_' . esc_attr( $key ) . '" name="cn_' . esc_attr( $key ) . '">' . esc_textarea( $v ) . '</textarea>';
		} else {
			echo '<input class="regular-text" type="' . ( 'image' === $f[1] ? 'number' : 'text' ) . '" id="cn_' . esc_attr( $key ) . '" name="cn_' . esc_attr( $key ) . '" value="' . esc_attr( $v ) . '">';
			if ( 'image' === $f[1] && $v ) {
				echo '<br>' . wp_get_attachment_image( (int) $v, array( 120, 60 ) );
			}
		}
		echo '</td></tr>';
	}
	echo '</table>';
	submit_button( 'שמירה' );
	echo '</form></div>';
}

add_action( 'add_meta_boxes', function () {
	foreach ( array( 'page', 'post' ) as $type ) {
		add_meta_box( 'cn_faq', 'שאלות נפוצות', 'cn_admin_faq_box', $type, 'normal', 'default' );
		add_meta_box( 'cn_author', 'תיבת כותב', 'cn_admin_author_box', $type, 'side', 'default' );
	}
} );

function cn_admin_faq_box( $post ) {
	wp_nonce_field( 'cn_faq', 'cn_faq_nonce' );
	$rows = cn_repeater_rows( $post->ID, 'faq', array( 'faq_question', 'faq_answer' ) );
	echo '<div id="cn-faq-rows">';
	$rows[] = array( 'faq_question' => '', 'faq_answer' => '' );
	foreach ( $rows as $i => $r ) {
		echo '<div class="cn-faq-row" style="border:1px solid #ddd;padding:8px;margin-bottom:8px">';
		echo '<p><input type="text" class="large-text" name="cn_faq_q[]" placeholder="שאלה" value="' . esc_attr( $r['faq_question'] ) . '"></p>';
		echo '<p><textarea class="large-text" rows="3" name="cn_faq_a[]" placeholder="תשובה">' . esc_textarea( $r['faq_answer'] ) . '</textarea></p>';
		echo '<button type="button" class="button-link-delete" onclick="this.parentNode.remove()">הסרה</button></div>';
	}
	echo '</div><button type="button" class="button" onclick="var r=document.querySelector(\'#cn-faq-rows .cn-faq-row:last-child\').cloneNode(true);r.querySelectorAll(\'input,textarea\').forEach(function(e){e.value=\'\'});document.getElementById(\'cn-faq-rows\').appendChild(r)">הוספת שאלה</button>';
	echo '<p class="description">שורה ריקה לא נשמרת. הסדר כאן הוא הסדר בעמוד.</p>';
}

function cn_admin_author_box( $post ) {
	$v    = maybe_unserialize( get_post_meta( $post->ID, 'show_author_info', true ) );
	$hide = is_array( $v ) && in_array( 'yes', $v, true );
	echo '<label><input type="checkbox" name="cn_hide_author" value="1"' . checked( $hide, true, false ) . '> לא להציג את תיבת הכותב בעמוד הזה</label>';
}

add_action( 'save_post', function ( $post_id ) {
	if ( ! isset( $_POST['cn_faq_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['cn_faq_nonce'] ), 'cn_faq' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	$q    = isset( $_POST['cn_faq_q'] ) ? (array) wp_unslash( $_POST['cn_faq_q'] ) : array();
	$a    = isset( $_POST['cn_faq_a'] ) ? (array) wp_unslash( $_POST['cn_faq_a'] ) : array();
	$old  = (int) get_post_meta( $post_id, 'faq', true );
	$keep = array();
	foreach ( $q as $i => $question ) {
		$question = sanitize_text_field( $question );
		$answer   = isset( $a[ $i ] ) ? ( current_user_can( 'unfiltered_html' ) ? $a[ $i ] : wp_kses_post( $a[ $i ] ) ) : '';
		if ( '' !== trim( $question ) ) {
			$keep[] = array( $question, $answer );
		}
	}
	for ( $i = count( $keep ); $i < $old; $i++ ) {
		delete_post_meta( $post_id, 'faq_' . $i . '_faq_question' );
		delete_post_meta( $post_id, 'faq_' . $i . '_faq_answer' );
	}
	foreach ( $keep as $i => $row ) {
		update_post_meta( $post_id, 'faq_' . $i . '_faq_question', $row[0] );
		update_post_meta( $post_id, 'faq_' . $i . '_faq_answer', $row[1] );
	}
	update_post_meta( $post_id, 'faq', count( $keep ) );
	if ( ! empty( $_POST['cn_hide_author'] ) ) {
		update_post_meta( $post_id, 'show_author_info', array( 'yes' ) );
	} else {
		delete_post_meta( $post_id, 'show_author_info' );
	}
} );

/** Keep the core Custom Fields box available on pages for the rarer fields. */
add_action( 'init', function () {
	add_post_type_support( 'page', 'custom-fields' );
	add_post_type_support( 'post', 'custom-fields' );
} );
