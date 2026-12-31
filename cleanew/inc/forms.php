<?php
/**
 * Lead forms. Replaces Contact Form 7 + the terms-checkbox add-on.
 * Form layouts and mail settings are read from the existing CF7 form posts
 * (post type wpcf7_contact_form: meta _form, _mail, _messages, _hash),
 * so the forms keep the exact same markup and still email the same people.
 */
defined( 'ABSPATH' ) || exit;

const CN_FORM_TY = '/ty/';

function cn_form_post( $id ) {
	$id = trim( (string) $id );
	if ( '' === $id ) {
		return null;
	}
	if ( ctype_digit( $id ) ) {
		$p = get_post( (int) $id );
		return ( $p && 'wpcf7_contact_form' === $p->post_type ) ? $p : null;
	}
	$q = get_posts( array(
		'post_type'      => 'wpcf7_contact_form',
		'post_status'    => 'any',
		'posts_per_page' => 1,
		'meta_key'       => '_hash',
		'meta_value'     => $id,
		'meta_compare'   => 'LIKE',
	) );
	if ( ! $q ) {
		$q = get_posts( array( 'post_type' => 'wpcf7_contact_form', 'post_status' => 'any', 'name' => $id, 'posts_per_page' => 1 ) );
	}
	return $q ? $q[0] : null;
}

function cn_form_messages( $form_id ) {
	$m = get_post_meta( $form_id, '_messages', true );
	$m = is_array( $m ) ? $m : array();
	return wp_parse_args( $m, array(
		'mail_sent_ok'     => 'הטופס נשלח בהצלחה',
		'mail_sent_ng'     => 'אחד מהשדות אינו תקין',
		'validation_error' => 'בשדה אחד או יותר יש שגיאה. אנא בדוק ונסה שוב.',
		'spam'             => 'אירעה שגיאה בניסיון לשלוח את ההודעה שלך. בבקשה נסה שוב מאוחר יותר.',
		'invalid_required' => 'שדה זה הינו חובה',
		'invalid_email'    => 'כתובת האימייל אינה תקינה',
		'invalid_tel'      => 'מספר הטלפון אינו תקין',
	) );
}

/** Parse the CF7 form template tags: [type(*) name opt "value"]. */
function cn_form_tags( $template ) {
	$tags = array();
	preg_match_all( '/\[(text|email|tel|url|number|textarea|submit)(\*?)(?:\s+([^\]]*))?\]/u', $template, $m, PREG_SET_ORDER );
	foreach ( $m as $t ) {
		$rest   = isset( $t[3] ) ? $t[3] : '';
		$values = array();
		if ( preg_match_all( '/"([^"]*)"|\'([^\']*)\'/u', $rest, $vm, PREG_SET_ORDER ) ) {
			foreach ( $vm as $v ) {
				$values[] = isset( $v[2] ) && '' !== $v[2] ? $v[2] : $v[1];
			}
		}
		$plain = trim( preg_replace( '/"[^"]*"|\'[^\']*\'/u', '', $rest ) );
		$parts = '' === $plain ? array() : preg_split( '/\s+/', $plain );
		$name  = '';
		if ( 'submit' !== $t[1] && $parts ) {
			$name = array_shift( $parts );
		}
		$tags[] = array(
			'raw'      => $t[0],
			'type'     => $t[1],
			'required' => '*' === $t[2],
			'name'     => $name,
			'options'  => $parts,
			'values'   => $values,
		);
	}
	return $tags;
}

function cn_form_field_html( $tag ) {
	if ( 'submit' === $tag['type'] ) {
		$label = $tag['values'] ? $tag['values'][0] : 'שלח';
		return '<input class="wpcf7-form-control wpcf7-submit has-spinner" type="submit" value="' . esc_attr( $label ) . '" />';
	}
	$placeholder = in_array( 'placeholder', $tag['options'], true ) || in_array( 'watermark', $tag['options'], true );
	$value       = $tag['values'] ? $tag['values'][0] : '';
	$class       = 'wpcf7-form-control wpcf7-' . $tag['type'] . ( $tag['required'] ? ' wpcf7-validates-as-required' : '' );
	if ( in_array( $tag['type'], array( 'email', 'tel', 'url', 'number' ), true ) ) {
		$class .= ' wpcf7-validates-as-' . $tag['type'];
	}
	foreach ( $tag['options'] as $o ) {
		if ( 0 === strpos( $o, 'class:' ) ) {
			$class .= ' ' . sanitize_html_class( substr( $o, 6 ) );
		}
	}
	$attrs = ( 'textarea' === $tag['type'] ? 'cols="40" rows="10"' : 'size="40"' ) . ' maxlength="' . ( 'textarea' === $tag['type'] ? 2000 : 400 ) . '"';
	$attrs .= ' class="' . esc_attr( $class ) . '"' . ( $tag['required'] ? ' aria-required="true"' : '' ) . ' aria-invalid="false"';
	if ( $placeholder && '' !== $value ) {
		$attrs .= ' placeholder="' . esc_attr( $value ) . '"';
		$value  = '';
	}
	if ( 'textarea' === $tag['type'] ) {
		$input = '<textarea ' . $attrs . ' name="' . esc_attr( $tag['name'] ) . '">' . esc_textarea( $value ) . '</textarea>';
	} else {
		$input = '<input ' . $attrs . ' value="' . esc_attr( $value ) . '" type="' . esc_attr( $tag['type'] ) . '" name="' . esc_attr( $tag['name'] ) . '" />';
	}
	return '<span class="wpcf7-form-control-wrap" data-name="' . esc_attr( $tag['name'] ) . '">' . $input . '</span>';
}

function cn_form_terms_html() {
	$terms   = esc_url( home_url( '/' . rawurlencode( 'תנאי-שימוש' ) . '/' ) );
	$privacy = esc_url( home_url( '/' . rawurlencode( 'מדיניות-פרטיות' ) . '/' ) );
	$terms   = strtolower( $terms );
	$privacy = strtolower( $privacy );
	return '
    <div class="cf7tc-wrapper">
        <label class="cf7tc-label">
            <input type="checkbox" name="cf7tc_terms_accepted" class="cf7tc-checkbox wpcf7-validates-as-required" required>
            <span class="cf7tc-text">
                אני מאשר/ת שקראתי ומסכים/ה ל<a href="' . $terms . '" target="_blank">תנאי השימוש</a>
                ו<a href="' . $privacy . '" target="_blank">מדיניות הפרטיות</a>
            </span>
        </label>
        <span class="cf7tc-error wpcf7-not-valid-tip" style="display: none;" data-message="יש לאשר את תנאי השימוש כדי לשלוח את הטופס">
            יש לאשר את תנאי השימוש כדי לשלוח את הטופס
        </span>
    </div>';
}

function cn_form_shortcode( $atts ) {
	static $count = 0;
	$atts = shortcode_atts( array( 'id' => '', 'title' => '', 'html_class' => '' ), $atts );
	$post = cn_form_post( $atts['id'] );
	if ( ! $post ) {
		return '';
	}
	$template = (string) get_post_meta( $post->ID, '_form', true );
	if ( '' === $template ) {
		return '';
	}
	$count++;
	$container = ( in_the_loop() && get_the_ID() ) ? (int) get_the_ID() : 0;
	$unit      = 'wpcf7-f' . $post->ID . ( $container ? '-p' . $container : '' ) . '-o' . $count;
	$req       = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
	$action    = esc_url( strtok( $req, '?' ) . '#' . $unit );

	$body = $template;
	foreach ( cn_form_tags( $template ) as $tag ) {
		$pos = strpos( $body, $tag['raw'] );
		if ( false !== $pos ) {
			$body = substr_replace( $body, cn_form_field_html( $tag ), $pos, strlen( $tag['raw'] ) );
		}
	}

	// Redesign v2 (Ariel 17.12, forms design A): hand-picked inline colours in the form text are dropped so the theme colours apply.
	if ( function_exists( 'cn_v2' ) && cn_v2() ) {
		$body = preg_replace( '~\s*color\s*:\s*#[0-9a-f]{3,6}\s*(?:!important)?\s*;?~i', '', $body );
	}
	$html  = '<div class="wpcf7 no-js' . ( $atts['html_class'] ? ' ' . esc_attr( $atts['html_class'] ) : '' ) . '" id="' . esc_attr( $unit ) . '" lang="en-US" dir="ltr" data-wpcf7-id="' . (int) $post->ID . '">' . "\n";
	$html .= '<div class="screen-reader-response"><p role="status" aria-live="polite" aria-atomic="true"></p> <ul></ul></div>' . "\n";
	$html .= '<form action="' . $action . '" method="post" class="wpcf7-form init" aria-label="Contact form" novalidate="novalidate" data-status="init">' . "\n";
	$html .= '<fieldset class="hidden-fields-container"><input type="hidden" name="_wpcf7" value="' . (int) $post->ID . '" /><input type="hidden" name="_wpcf7_unit_tag" value="' . esc_attr( $unit ) . '" /><input type="hidden" name="_wpcf7_container_post" value="' . $container . '" /><input type="hidden" name="cn_t" value="" />' . "\n";
	$html .= '</fieldset>' . "\n";
	$html .= '<span class="cn-hp" aria-hidden="true"><input type="text" name="cn_website" value="" tabindex="-1" autocomplete="off" /></span>' . "\n";
	$html .= $body . cn_form_terms_html() . '<div class="wpcf7-response-output" aria-hidden="true"></div>' . "\n";
	$html .= '</form>' . "\n" . '</div>';
	return $html;
}
add_shortcode( 'contact-form-7', 'cn_form_shortcode' );
add_shortcode( 'contact-form', 'cn_form_shortcode' );

/** Replace CF7 mail-tags in a mail template. Unknown tags stay as written (CF7 behaviour). */
function cn_form_mail_replace( $text, $fields, $header = false ) {
	return preg_replace_callback(
		'/\[(_?[a-zA-Z][0-9a-zA-Z:._-]*)\]/',
		function ( $m ) use ( $fields, $header ) {
			$k = $m[1];
			switch ( $k ) {
				case '_site_title':
					$v = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
					break;
				case '_site_description':
					$v = wp_specialchars_decode( get_bloginfo( 'description' ), ENT_QUOTES );
					break;
				case '_site_url':
					$v = home_url();
					break;
				case '_site_admin_email':
					$v = get_bloginfo( 'admin_email' );
					break;
				case '_remote_ip':
					$v = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
					break;
				case '_url':
					$v = wp_get_referer() ? wp_get_referer() : '';
					break;
				case '_date':
					$v = wp_date( get_option( 'date_format' ) );
					break;
				case '_time':
					$v = wp_date( get_option( 'time_format' ) );
					break;
				default:
					if ( ! array_key_exists( $k, $fields ) ) {
						return $m[0];
					}
					$v = $fields[ $k ];
			}
			return $header ? str_replace( array( "\r", "\n", '<', '>', ',' ), ' ', $v ) : $v;
		},
		$text
	);
}

function cn_form_submit() {
	$id   = isset( $_POST['_wpcf7'] ) ? absint( $_POST['_wpcf7'] ) : 0;
	$post = $id ? cn_form_post( (string) $id ) : null;
	if ( ! $post ) {
		wp_send_json( array( 'status' => 'mail_failed', 'message' => '' ), 400 );
	}
	$msg = cn_form_messages( $post->ID );
	// Spam traps: hidden field must be empty, JS token must be present and the form not filled in under 2 seconds.
	$started = isset( $_POST['cn_t'] ) ? (int) $_POST['cn_t'] : 0;
	if ( ! empty( $_POST['cn_website'] ) || ! $started || ( time() * 1000 - $started ) < 2000 ) {
		wp_send_json( array( 'status' => 'spam', 'message' => $msg['spam'] ) );
	}
	$tags    = cn_form_tags( (string) get_post_meta( $post->ID, '_form', true ) );
	$fields  = array();
	$invalid = array();
	foreach ( $tags as $tag ) {
		if ( 'submit' === $tag['type'] || '' === $tag['name'] ) {
			continue;
		}
		$raw = isset( $_POST[ $tag['name'] ] ) ? wp_unslash( $_POST[ $tag['name'] ] ) : '';
		$val = 'textarea' === $tag['type'] ? sanitize_textarea_field( (string) $raw ) : sanitize_text_field( (string) $raw );
		$val = mb_substr( $val, 0, 'textarea' === $tag['type'] ? 2000 : 400 );
		if ( $tag['required'] && '' === trim( $val ) ) {
			$invalid[ $tag['name'] ] = $msg['invalid_required'];
		} elseif ( '' !== $val && 'email' === $tag['type'] && ! is_email( $val ) ) {
			$invalid[ $tag['name'] ] = $msg['invalid_email'];
		} elseif ( '' !== $val && 'tel' === $tag['type'] && ! preg_match( '/^[+]?[0-9() -]*$/', $val ) ) {
			$invalid[ $tag['name'] ] = $msg['invalid_tel'];
		}
		$fields[ $tag['name'] ] = $val;
	}
	if ( empty( $_POST['cf7tc_terms_accepted'] ) ) {
		$invalid['cf7tc_terms_accepted'] = 'יש לאשר את תנאי השימוש כדי לשלוח את הטופס';
	}
	if ( $invalid ) {
		wp_send_json( array( 'status' => 'validation_failed', 'message' => $msg['validation_error'], 'invalid_fields' => $invalid ) );
	}

	$sent = true;
	foreach ( array( '_mail', '_mail_2' ) as $key ) {
		$mail = get_post_meta( $post->ID, $key, true );
		if ( ! is_array( $mail ) || ( '_mail_2' === $key && empty( $mail['active'] ) ) ) {
			continue;
		}
		$to      = cn_form_mail_replace( (string) $mail['recipient'], $fields, true );
		$subject = cn_form_mail_replace( (string) $mail['subject'], $fields, true );
		// A subject that points to a field the form does not have (old CF7 default "[your-subject]").
		if ( preg_match( '/\[your-[a-z-]+\]/', $subject ) ) {
			$subject = 'פנייה מהאתר';
		}
		$body    = cn_form_mail_replace( (string) $mail['body'], $fields );
		$headers = array();
		$sender  = cn_form_mail_replace( (string) $mail['sender'], $fields );
		$sender  = str_replace( array( "\r", "\n" ), '', $sender );
		if ( '' !== trim( $sender ) ) {
			$headers[] = 'From: ' . $sender;
		}
		foreach ( preg_split( '/\r\n|\r|\n/', cn_form_mail_replace( (string) $mail['additional_headers'], $fields ) ) as $h ) {
			if ( preg_match( '/^(Reply-To|Cc|Bcc):\s*(.+)$/i', trim( $h ), $hm ) ) {
				$headers[] = $hm[1] . ': ' . str_replace( array( "\r", "\n" ), '', $hm[2] );
			}
		}
		if ( ! empty( $mail['use_html'] ) ) {
			$headers[] = 'Content-Type: text/html; charset=UTF-8';
		}
		$ok = wp_mail( array_map( 'trim', explode( ',', $to ) ), $subject, $body, $headers );
		if ( '_mail' === $key ) {
			$sent = $ok;
		}
	}
	if ( ! $sent ) {
		wp_send_json( array( 'status' => 'mail_failed', 'message' => $msg['mail_sent_ng'] ) );
	}
	do_action( 'cn_lead_sent' );
	wp_send_json( array( 'status' => 'mail_sent', 'message' => $msg['mail_sent_ok'], 'redirect' => home_url( CN_FORM_TY ) ) );
}
add_action( 'wp_ajax_cn_form', 'cn_form_submit' );
add_action( 'wp_ajax_nopriv_cn_form', 'cn_form_submit' );
