<?php
/**
 * Google reviews widget ([google_reviews]). Replaces the Google Reviews Display plugin.
 * Reviews are cached in the option cn_reviews and refreshed once a day from the
 * Google Places API, using the API key already saved in the database
 * (option grd_google_api_key). The key is never printed or stored in code.
 */
defined( 'ABSPATH' ) || exit;

const CN_REVIEWS_PLACE = 'ChIJ2RD2VrxLHRURrTNg7phz3Q8';

function cn_reviews_normalize( $raw ) {
	if ( is_string( $raw ) ) {
		$try = json_decode( $raw, true );
		$raw = is_array( $try ) ? $try : maybe_unserialize( $raw );
	}
	if ( ! is_array( $raw ) ) {
		return array();
	}
	$rating = null;
	$total  = null;
	if ( isset( $raw['result'] ) && is_array( $raw['result'] ) ) {
		$raw = $raw['result'];
	}
	foreach ( array( 'rating', 'ratingValue' ) as $k ) {
		if ( isset( $raw[ $k ] ) && is_numeric( $raw[ $k ] ) ) {
			$rating = (float) $raw[ $k ];
		}
	}
	foreach ( array( 'user_ratings_total', 'userRatingCount', 'total', 'reviewCount' ) as $k ) {
		if ( isset( $raw[ $k ] ) && is_numeric( $raw[ $k ] ) ) {
			$total = (int) $raw[ $k ];
		}
	}
	$list = isset( $raw['reviews'] ) && is_array( $raw['reviews'] ) ? $raw['reviews'] : ( isset( $raw[0] ) ? $raw : array() );
	$out  = array();
	foreach ( $list as $r ) {
		$r = (array) $r;
		if ( isset( $r['authorAttribution'] ) ) { // Places API (New).
			$a     = (array) $r['authorAttribution'];
			$text  = isset( $r['originalText']['text'] ) ? $r['originalText']['text'] : ( isset( $r['text']['text'] ) ? $r['text']['text'] : '' );
			$out[] = array(
				'name'   => isset( $a['displayName'] ) ? $a['displayName'] : '',
				'photo'  => isset( $a['photoUri'] ) ? $a['photoUri'] : '',
				'rating' => isset( $r['rating'] ) ? (int) $r['rating'] : 5,
				'text'   => (string) $text,
				'time'   => isset( $r['publishTime'] ) ? strtotime( $r['publishTime'] ) : 0,
			);
		} else {
			$out[] = array(
				'name'   => isset( $r['author_name'] ) ? $r['author_name'] : ( isset( $r['name'] ) ? $r['name'] : '' ),
				'photo'  => isset( $r['profile_photo_url'] ) ? $r['profile_photo_url'] : ( isset( $r['photo'] ) ? $r['photo'] : '' ),
				'rating' => isset( $r['rating'] ) ? (int) $r['rating'] : 5,
				'text'   => isset( $r['text'] ) ? (string) $r['text'] : '',
				'time'   => isset( $r['time'] ) ? (int) $r['time'] : 0,
			);
		}
	}
	$out = array_values( array_filter( $out, function ( $r ) {
		return '' !== trim( $r['text'] ) && $r['rating'] >= 4;
	} ) );
	return array( 'rating' => $rating, 'total' => $total, 'reviews' => $out );
}

function cn_reviews_data() {
	$data = get_option( 'cn_reviews' );
	if ( ! is_array( $data ) || empty( $data['reviews'] ) ) {
		$data = cn_reviews_normalize( get_option( 'grd_cached_reviews' ) );
		if ( ! empty( $data['reviews'] ) ) {
			update_option( 'cn_reviews', $data, false );
		}
	}
	$data = is_array( $data ) ? $data : array();
	return wp_parse_args( array_filter( $data, function ( $v ) {
		return null !== $v;
	} ), array( 'rating' => 4.8, 'total' => 195, 'reviews' => array() ) );
}

function cn_reviews_refresh() {
	$key   = (string) get_option( 'grd_google_api_key' );
	$place = (string) get_option( 'grd_google_place_id', CN_REVIEWS_PLACE );
	$place = '' === $place ? CN_REVIEWS_PLACE : $place;
	if ( '' === $key ) {
		return;
	}
	$data = null;
	$res  = wp_remote_get( 'https://places.googleapis.com/v1/places/' . rawurlencode( $place ) . '?languageCode=iw', array(
		'timeout' => 15,
		'headers' => array( 'X-Goog-Api-Key' => $key, 'X-Goog-FieldMask' => 'rating,userRatingCount,reviews' ),
	) );
	if ( ! is_wp_error( $res ) && 200 === wp_remote_retrieve_response_code( $res ) ) {
		$data = cn_reviews_normalize( wp_remote_retrieve_body( $res ) );
	} else {
		$res = wp_remote_get( add_query_arg( array(
			'place_id' => $place,
			'fields'   => 'rating,user_ratings_total,reviews',
			'language' => 'iw',
			'key'      => $key,
		), 'https://maps.googleapis.com/maps/api/place/details/json' ), array( 'timeout' => 15 ) );
		if ( ! is_wp_error( $res ) && 200 === wp_remote_retrieve_response_code( $res ) ) {
			$data = cn_reviews_normalize( wp_remote_retrieve_body( $res ) );
		}
	}
	if ( ! $data || empty( $data['reviews'] ) ) {
		return;
	}
	// Keep older reviews we already show; Google only returns 5 at a time.
	$old  = cn_reviews_data();
	$seen = array();
	$all  = array();
	foreach ( array_merge( $data['reviews'], $old['reviews'] ) as $r ) {
		$k = md5( $r['name'] . '|' . mb_substr( $r['text'], 0, 40 ) );
		if ( ! isset( $seen[ $k ] ) ) {
			$seen[ $k ] = true;
			$all[]      = $r;
		}
	}
	$data['reviews'] = array_slice( $all, 0, 10 );
	if ( null === $data['rating'] ) {
		$data['rating'] = $old['rating'];
	}
	if ( null === $data['total'] ) {
		$data['total'] = $old['total'];
	}
	update_option( 'cn_reviews', $data, false );
}
add_action( 'cn_reviews_refresh', 'cn_reviews_refresh' );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'cn_reviews_refresh' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'cn_reviews_refresh' );
	}
} );

function cn_icon( $name ) {
	$icons = array(
		'star'     => array( '0 0 576 512', 'M316.9 18C311.6 7 300.4 0 288.1 0s-23.4 7-28.8 18L195 150.3 51.4 171.5c-12 1.8-22 10.2-25.7 21.7s-.7 24.2 7.9 32.7L137.8 329 113.2 474.7c-2 12 3 24.2 12.9 31.3s23 8 33.8 2.3l128.3-68.5 128.3 68.5c10.8 5.7 23.9 4.9 33.8-2.3s14.9-19.3 12.9-31.3L438.5 329 542.7 225.9c8.6-8.5 11.7-21.2 7.9-32.7s-13.7-19.9-25.7-21.7L381.2 150.3 316.9 18z' ),
		'info'     => array( '0 0 512 512', 'M256 512A256 256 0 1 0 256 0a256 256 0 1 0 0 512zM216 336l24 0 0-64-24 0c-13.3 0-24-10.7-24-24s10.7-24 24-24l48 0c13.3 0 24 10.7 24 24l0 88 8 0c13.3 0 24 10.7 24 24s-10.7 24-24 24l-80 0c-13.3 0-24-10.7-24-24s10.7-24 24-24zm40-208a32 32 0 1 1 0 64 32 32 0 1 1 0-64z' ),
		'calendar' => array( '0 0 448 512', 'M128 0c17.7 0 32 14.3 32 32l0 32 128 0 0-32c0-17.7 14.3-32 32-32s32 14.3 32 32l0 32 48 0c26.5 0 48 21.5 48 48l0 48L0 160l0-48C0 85.5 21.5 64 48 64l48 0 0-32c0-17.7 14.3-32 32-32zM0 192l448 0 0 272c0 26.5-21.5 48-48 48L48 512c-26.5 0-48-21.5-48-48L0 192zM329 305c9.4-9.4 9.4-24.6 0-33.9s-24.6-9.4-33.9 0l-95 95-47-47c-9.4-9.4-24.6-9.4-33.9 0s-9.4 24.6 0 33.9l64 64c9.4 9.4 24.6 9.4 33.9 0L329 305z' ),
	);
	if ( ! isset( $icons[ $name ] ) ) {
		return '';
	}
	return '<svg class="cn-ico" xmlns="http://www.w3.org/2000/svg" viewBox="' . $icons[ $name ][0] . '" aria-hidden="true" focusable="false"><path fill="currentColor" d="' . $icons[ $name ][1] . '"/></svg>';
}

function cn_reviews_shortcode() {
	$d = cn_reviews_data();
	if ( empty( $d['reviews'] ) ) {
		return '';
	}
	$link = (string) get_option( 'grd_google_viewall_link', 'https://www.google.com/search?q=נקי+כמו+חדש' );
	$text = (string) get_option( 'grd_google_viewall_text', '' );
	$text = '' === $text ? 'לצפייה בביקורות נוספות' : $text;
	$star = cn_icon( 'star' );
	ob_start();
	?>
  <div class="block_body" style="width:92%;">
        <div class="inner_block clearfix" id="recs">
            <ul class="mainslider">
<?php foreach ( array_slice( $d['reviews'], 0, 5 ) as $r ) : ?>
                <li>
                    <div class="rec_item">
                        <div class="rec_title">
                            <?php if ( $r['photo'] ) : ?><img src="<?php echo esc_url( $r['photo'] ); ?>" alt="<?php echo esc_attr( $r['name'] ); ?>" title="<?php echo esc_attr( $r['name'] ); ?>" width="40" height="40" loading="lazy" decoding="async" referrerpolicy="no-referrer" /><?php endif; ?><br />
                            <span class="name"><?php echo esc_html( $r['name'] ); ?></span>
                        </div>
                        <div class="ratings">
<?php for ( $i = 0; $i < max( 1, min( 5, (int) $r['rating'] ) ); $i++ ) : ?>
                            <i class="fas fa-star"><?php echo $star; // phpcs:ignore ?></i>
<?php endfor; ?>
                        </div>
                        <div class="item-content">
                            <i></i>
                            <div class="inner-content">
                                <p><?php echo esc_html( $r['text'] ); ?></p>
                            </div>
                        </div>
                    </div>
                </li>
<?php endforeach; ?>
            </ul>
            <div class="clearfix"></div>
            <a href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener" class="more" title="<?php echo esc_attr( $text ); ?>"><?php echo esc_html( $text ); ?></a>

            <div class="after_rate">
                דירוג משוקלל <?php echo esc_html( rtrim( rtrim( number_format( (float) $d['rating'], 1, '.', '' ), '0' ), '.' ) ); ?> לפי <?php echo (int) $d['total']; ?> המלצות <i class="fas fa-info-circle"><?php echo cn_icon( 'info' ); // phpcs:ignore ?></i>
            </div>
            <div class="after_rate">
                <?php echo esc_html( wp_date( 'Y' ) . ' עדכני לחודש ' . wp_date( 'F' ) . ' בשנת' ); ?> <i class="fas fa-calendar-check"><?php echo cn_icon( 'calendar' ); // phpcs:ignore ?></i>
            </div>
        </div>
    </div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'google_reviews', 'cn_reviews_shortcode' );

/**
 * Preview switch: new designs show only to an admin who adds ?cnpv=1 until Ariel approves.
 */
function cn_pv() {
	return isset( $_GET['cnpv'] ) && current_user_can( 'manage_options' ); // phpcs:ignore WordPress.Security.NonceVerification
}

/**
 * Running roller of 5-star Google reviews ([google_reviews_roller]).
 * Pure CSS animation; the list is printed twice so the loop has no gap.
 */
function cn_reviews_roller() {
	$d    = cn_reviews_data();
	$list = array_values( array_filter( $d['reviews'], function ( $r ) {
		return 5 === (int) $r['rating'];
	} ) );
	if ( empty( $list ) ) {
		return '';
	}
	$star  = cn_icon( 'star' );
	$stars = str_repeat( $star, 5 );
	$rate  = rtrim( rtrim( number_format( (float) $d['rating'], 1, '.', '' ), '0' ), '.' );
	$card  = function ( $r ) use ( $stars ) {
		$name = (string) $r['name'];
		$pic  = $r['photo']
			? '<img class="cn-gr__pic" src="' . esc_url( $r['photo'] ) . '" alt="" width="44" height="44" loading="lazy" decoding="async" referrerpolicy="no-referrer">'
			: '<span class="cn-gr__pic cn-gr__pic--txt" aria-hidden="true">' . esc_html( mb_substr( $name, 0, 1 ) ) . '</span>';
		return '<li class="cn-gr__card"><div class="cn-gr__top">' . $pic . '<div><strong class="cn-gr__name">' . esc_html( $name ) . '</strong><span class="cn-gr__stars" aria-label="5 כוכבים">' . $stars . '</span></div><span class="cn-gr__g" aria-hidden="true">G</span></div><p class="cn-gr__text">' . esc_html( $r['text'] ) . '</p></li>';
	};
	$cards = implode( '', array_map( $card, $list ) );
	$dur   = max( 30, count( $list ) * 9 );
	ob_start();
	?>
<div class="cn-gr">
	<div class="cn-gr__head">
		<span class="cn-gr__logo" aria-hidden="true">G</span>
		<span class="cn-gr__score"><b><?php echo esc_html( $rate ); ?></b> <span class="cn-gr__stars"><?php echo $stars; // phpcs:ignore ?></span></span>
		<span class="cn-gr__total">לפי <?php echo (int) $d['total']; ?> ביקורות בגוגל</span>
		<a class="cn-gr__all" href="<?php echo esc_url( home_url( '/review/' ) ); ?>" target="_blank" rel="noopener">לכל הביקורות</a>
	</div>
	<div class="cn-gr__viewport">
		<div class="cn-gr__track" style="animation-duration:<?php echo (int) $dur; ?>s">
			<ul class="cn-gr__list"><?php echo $cards; // phpcs:ignore ?></ul>
			<ul class="cn-gr__list" aria-hidden="true"><?php echo $cards; // phpcs:ignore ?></ul>
		</div>
	</div>
</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'google_reviews_roller', 'cn_reviews_roller' );
