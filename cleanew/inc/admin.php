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

/**
 * Lead counter (Ariel 31.12): which page brings calls, WhatsApp clicks and forms.
 * No plugin, cookie or outside service. A row holds only the time, the kind and the page path.
 */
const CN_LEAD_KINDS = array( 'call' => 'שיחות', 'wa' => 'וואטסאפ', 'form' => 'טפסים', 'calc' => 'מחשבון' );

function cn_lead_table() {
	global $wpdb;
	return $wpdb->prefix . 'cn_leads';
}

function cn_lead_install() {
	if ( '1' === get_option( 'cn_leads_db' ) ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . cn_lead_table() . " (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
ts datetime NOT NULL,
kind varchar(8) NOT NULL,
path varchar(190) NOT NULL,
PRIMARY KEY  (id),
KEY ts (ts)
) " . $wpdb->get_charset_collate() . ';' );
	update_option( 'cn_leads_db', '1' );
	add_option( 'cn_leads_since', current_time( 'Y-m-d' ), '', false );
}
add_action( 'admin_init', 'cn_lead_install' );

/** The page comes from the referer, which WordPress accepts only from this site. Our own logged-in clicks are not counted. */
function cn_lead_add( $kind ) {
	$ref = wp_get_referer();
	if ( ! isset( CN_LEAD_KINDS[ $kind ] ) || ! $ref || is_user_logged_in() ) {
		return;
	}
	global $wpdb;
	cn_lead_install();
	$path = trim( rawurldecode( (string) wp_parse_url( $ref, PHP_URL_PATH ) ), '/' );
	$path = mb_substr( sanitize_text_field( wp_check_invalid_utf8( $path ) ), 0, 190 );
	$wpdb->insert( cn_lead_table(), array( 'ts' => current_time( 'mysql' ), 'kind' => $kind, 'path' => $path ) );
}

function cn_lead_hit() {
	$kind = isset( $_POST['t'] ) ? sanitize_key( $_POST['t'] ) : '';
	if ( 'call' === $kind || 'wa' === $kind ) {
		cn_lead_add( $kind );
	}
	status_header( 204 );
	exit;
}
add_action( 'wp_ajax_cn_lead', 'cn_lead_hit' );
add_action( 'wp_ajax_nopriv_cn_lead', 'cn_lead_hit' );

/** Forms are counted on the server, only after the mail was sent. */
add_action( 'cn_lead_sent', function () {
	cn_lead_add( isset( $_POST['_wpcf7_unit_tag'] ) && 'calc' === $_POST['_wpcf7_unit_tag'] ? 'calc' : 'form' );
} );

/** Calls and WhatsApp: once per kind per page view. Some WhatsApp buttons use window.open, not a link. */
add_action( 'wp_footer', function () {
	?>
<script>(function(w,d){var s={},o=w.open;function h(t){if(s[t]||!navigator.sendBeacon){return}s[t]=1;var f=new FormData();f.append('action','cn_lead');f.append('t',t);navigator.sendBeacon(<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>,f)}
function k(u){return /^tel:/i.test(u)?'call':/^(whatsapp:|https?:\/\/(wa\.me|(api|web)\.whatsapp\.com)\/)/i.test(u)?'wa':''}
d.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('a[href]'),t=a&&k(a.getAttribute('href'));if(t){h(t)}},true);
w.open=function(u){if(k(String(u))){h(k(String(u)))}return o.apply(w,arguments)}})(window,document);</script>
	<?php
}, 99 );

add_action( 'admin_menu', function () {
	add_menu_page( 'פניות מהאתר', 'פניות מהאתר', 'edit_posts', 'cn-leads', 'cn_lead_page', 'dashicons-chart-bar', 3 );
} );

function cn_lead_page() {
	global $wpdb;
	$table  = cn_lead_table();
	$ranges = array( 1 => 'היום', 7 => '7 ימים', 30 => '30 ימים', 90 => '90 ימים', 365 => 'שנה' );
	$days   = isset( $_GET['days'] ) ? absint( $_GET['days'] ) : 30;
	$days   = isset( $ranges[ $days ] ) ? $days : 30;
	$from   = current_datetime()->modify( '-' . ( $days - 1 ) . ' days' )->format( 'Y-m-d 00:00:00' );
	$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT path, kind, COUNT(*) AS n FROM $table WHERE ts >= %s GROUP BY path, kind", $from ) ); // phpcs:ignore
	$zero   = array_fill_keys( array_keys( CN_LEAD_KINDS ), 0 );
	$total  = $zero;
	$pages  = array();
	foreach ( $rows as $r ) {
		if ( ! isset( $zero[ $r->kind ] ) ) {
			continue;
		}
		$pages[ $r->path ]              = isset( $pages[ $r->path ] ) ? $pages[ $r->path ] : $zero;
		$pages[ $r->path ][ $r->kind ] += (int) $r->n;
		$total[ $r->kind ]             += (int) $r->n;
	}
	uasort( $pages, function ( $a, $b ) {
		return array_sum( $b ) - array_sum( $a );
	} );
	echo '<div class="wrap"><h1>פניות מהאתר</h1><p style="font-size:15px">נספר מאז ' . esc_html( wp_date( 'd.m.Y', strtotime( get_option( 'cn_leads_since', 'now' ) ) ) ) . '. שיחות ווואטסאפ הם לחיצות על הכפתור, טפסים ומחשבון הם פניות שנשלחו. לחיצות שלך כשאתה מחובר לא נספרות.</p><p>';
	foreach ( $ranges as $d => $label ) {
		echo '<a class="button' . ( $d === $days ? ' button-primary' : '' ) . '" href="' . esc_url( admin_url( 'admin.php?page=cn-leads&days=' . $d ) ) . '">' . esc_html( $label ) . '</a> ';
	}
	echo '</p><table class="widefat striped" style="max-width:900px;font-size:15px"><thead><tr><th>עמוד</th>';
	foreach ( CN_LEAD_KINDS as $label ) {
		echo '<th>' . esc_html( $label ) . '</th>';
	}
	echo '<th>סה"כ</th></tr></thead><tbody>';
	$line = function ( $name, $c ) {
		echo '<tr><td>' . $name . '</td>'; // phpcs:ignore -- escaped by the caller.
		foreach ( $c as $n ) {
			echo '<td>' . (int) $n . '</td>';
		}
		echo '<td><strong>' . (int) array_sum( $c ) . '</strong></td></tr>';
	};
	$line( '<strong>כל האתר</strong>', $total );
	foreach ( $pages as $path => $c ) {
		$path = (string) $path;
		$name = '' === $path ? 'דף הבית' : str_replace( '-', ' ', $path );
		$line( '<a href="' . esc_url( home_url( '/' . ( '' === $path ? '' : implode( '/', array_map( 'rawurlencode', explode( '/', $path ) ) ) . '/' ) ) ) . '" target="_blank">' . esc_html( $name ) . '</a>', $c );
	}
	if ( ! $pages ) {
		echo '<tr><td colspan="6">עוד אין פניות בתקופה הזאת.</td></tr>';
	}
	echo '</tbody></table></div>';
}
