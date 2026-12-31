<?php
/**
 * Russian layer (Ariel 31.12.2026): the Russian page gets a Russian menu, forms, calculator and
 * footer, left to right. Hebrew pages get one button at the bottom of the footer.
 * Everything is a filter over the finished page, so the templates stay the same.
 * Lead values that the office reads (service, floor type, extras) stay in Hebrew.
 */
defined( 'ABSPATH' ) || exit;

const CN_RU_ID = 2733;

function cn_ru_url() {
	return function_exists( 'get_permalink' ) ? get_permalink( CN_RU_ID ) : '/';
}
function cn_is_ru() {
	return is_page( CN_RU_ID ) && cn_v2();
}

/* ---------- Head ---------- */
add_filter( 'language_attributes', function ( $a ) {
	return cn_is_ru() ? 'lang="ru" dir="ltr"' : $a;
}, 99 );
add_filter( 'body_class', function ( $c ) {
	return cn_is_ru() ? array_merge( array_diff( $c, array( 'rtl' ) ), array( 'ru' ) ) : $c;
}, 99 );
add_action( 'wp_head', function () {
	if ( ! is_front_page() && ! cn_is_ru() ) {
		return;
	}
	echo '<link rel="alternate" hreflang="he" href="' . esc_url( home_url( '/' ) ) . '">' . "\n";
	echo '<link rel="alternate" hreflang="ru" href="' . esc_url( cn_ru_url() ) . '">' . "\n";
	echo '<link rel="alternate" hreflang="x-default" href="' . esc_url( home_url( '/' ) ) . '">' . "\n";
}, 2 );
add_action( 'wp_head', function () {
	if ( cn_is_ru() ) {
		echo cn_ru_css(); // phpcs:ignore
	}
}, 20 );
add_action( 'template_redirect', function () {
	if ( cn_is_ru() ) {
		ob_start( 'cn_ru_filter' );
	}
}, 5 );

/* ---------- Hebrew pages: footer button instead of the old text link ---------- */
function cn_ru_button() {
	if ( cn_is_ru() ) {
		return;
	}
	echo '<div class="ftru"><a href="' . esc_url( cn_ru_url() ) . '" lang="ru" hreflang="ru" dir="ltr"><span class="ftru__b" aria-hidden="true">RU</span><span class="ftru__t"><b>Сайт на русском</b><span>Клининг, цены, калькулятор</span></span><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a></div>'
		. '<style>.ftru{border-top:1px solid rgba(255,255,255,.18);margin-top:26px;padding:24px 0 6px;text-align:center}.ftru a{display:inline-flex;align-items:center;gap:14px;max-width:100%;padding:8px 18px 8px 8px;border-radius:18px;background:linear-gradient(135deg,#1a4a78,#123659);border:1px solid rgba(255,255,255,.26);box-shadow:0 8px 22px rgba(0,0,0,.28);color:#fff!important;text-align:left;text-decoration:none;font-family:Heebo,Arial,sans-serif;transition:transform .18s,box-shadow .18s}.ftru a:hover{transform:translateY(-2px);box-shadow:0 12px 28px rgba(0,0,0,.38)}.ftru a:focus-visible{outline:3px solid #5fe0a6;outline-offset:3px}.ftru__b{flex:none;display:grid;place-items:center;width:52px;height:52px;border-radius:13px;background:#5fe0a6;color:#0f2742;font-weight:800;font-size:20px}.ftru__t b,.ftru__t span{display:block}.ftru__t b{font-size:19px;line-height:1.25;color:#fff}.ftru__t span{font-size:14px;line-height:1.4;color:#cfe3f3}.ftru svg{flex:none;color:#5fe0a6}@media(max-width:1100px){.ftru{padding-bottom:58px}}@media(prefers-reduced-motion:reduce){.ftru a{transition:none}.ftru a:hover{transform:none}}</style>';
}
add_filter( 'wp_nav_menu_objects', function ( $items ) {
	return array_filter( $items, function ( $i ) {
		return 2745 !== (int) $i->ID; // the old text link in the footer
	} );
}, 20 );

/* ---------- Lead forms sent from the Russian page: Russian answer, same mail ---------- */
function cn_ru_ajax() {
	$ref = rawurldecode( (string) wp_get_referer() );
	if ( false === strpos( $ref, rawurldecode( (string) wp_parse_url( cn_ru_url(), PHP_URL_PATH ) ) ) ) {
		return;
	}
	ob_start( function ( $out ) {
		$j = json_decode( $out, true );
		if ( ! is_array( $j ) || ! isset( $j['status'] ) ) {
			return $out;
		}
		$t = array(
			'mail_sent'         => 'Спасибо! Мы получили заявку и скоро перезвоним.',
			'validation_failed' => 'Проверьте поля, отмеченные красным.',
		);
		$j['message'] = $t[ $j['status'] ] ?? 'Не получилось отправить. Позвоните нам: ' . CN_PHONE_TXT;
		foreach ( (array) ( $j['invalid_fields'] ?? array() ) as $k => $v ) {
			$j['invalid_fields'][ $k ] = 'cf7tc_terms_accepted' === $k ? 'Подтвердите согласие с условиями' : 'Заполните это поле';
		}
		if ( ! empty( $j['redirect'] ) ) {
			$j['redirect'] = cn_ru_url() . '?ok=1#kontakt';
		}
		return wp_json_encode( $j );
	} );
}
add_action( 'wp_ajax_cn_form', 'cn_ru_ajax', 1 );
add_action( 'wp_ajax_nopriv_cn_form', 'cn_ru_ajax', 1 );

/* ---------- Texts ---------- */
function cn_ru_words() {
	return array(
		// Header, hero, trust.
		'דילוג לתוכן' => 'К содержанию', 'שירות בכל הארץ' => 'Работаем по всему Израилю', 'צוות מקצועי ומנוסה' => 'Опытная бригада',
		'ייעוץ והצעת מחיר בוואטסאפ' => 'Консультация и цена в WhatsApp', 'פתיחת התפריט' => 'Открыть меню', 'סגירת התפריט' => 'Закрыть меню',
		'שירותי ניקיון מקצועיים' => 'Клининговая компания', 'נקי כמו חדש - חברת ניקיון, לדף הבית' => 'Наки кмо хадаш, клининговая компания', 'פירורי לחם' => 'Навигация', 'דף הבית' => 'עברית',
		'20 שנות ניסיון' => '20 лет опыта', 'אסף יחזקאל, בעלים ומנהל עבודה' => 'Асаф Йехезкель, владелец и руководитель работ', 'פריסה ארצית' => 'По всей стране',
		'צוות שלם עם ציוד' => 'Бригада с оборудованием', 'מגיעים עם כל הציוד והחומרים' => 'Привозим всю технику и средства',
		'הזיזו כדי להשוות לפני ואחרי' => 'Двигайте, чтобы сравнить до и после', 'תוכן עניינים' => 'Содержание', 'פתח' => 'открыть', 'סגור' => 'закрыть',
		// Calculator.
		'כמה זה יעלה?' => 'Сколько это стоит?', '3 צעדים קצרים, הערכה לפי המחירון שלנו' => '3 коротких шага, расчёт по нашему прайсу', 'השירות' => 'Услуга', 'הפרטים' => 'Детали', 'המחיר' => 'Цена',
		'מה צריך לעשות?' => 'Что нужно сделать?', 'ניקיון אחרי שיפוץ' => 'Уборка после ремонта', 'דירה או בית אחרי עבודות' => 'Квартира или дом после работ', 'ניקיון דירה כולל פוליש' => 'Уборка квартиры с полишем',
		'ניקיון מלא + פוליש לרצפה' => 'Полная уборка + полировка пола', 'ליטוש רצפה' => 'Шлифовка пола (литуш)', 'מחיר לפי מ"ר וסוג רצפה' => 'Цена за м² по типу пола', 'פוליש לעסקים' => 'Полиш для бизнеса', 'חנות, משרד, מסעדה או אולם' => 'Магазин, офис, ресторан или зал',
		'ספרו לנו קצת על העבודה' => 'Расскажите о работе', 'כמה חדרים?' => 'Сколько комнат?', 'סוג הרצפה' => 'Тип пола', 'שיש' => 'Мрамор', 'טרצו' => 'Терраццо', 'גרניט פורצלן' => 'Керамогранит', 'בטון' => 'Бетон', 'פרקט ודק' => 'Паркет и дек', 'קרמיקה' => 'Керамика', 'אבן טבעית' => 'Натуральный камень',
		'שטח:' => 'Площадь:', 'מ"ר' => 'м²', 'שטח במ"ר' => 'Площадь в м²', 'גודל העסק' => 'Размер помещения', 'מה המצב היום?' => 'В каком состоянии сейчас?', 'שמור' => 'Ухоженное', 'רגיל' => 'Обычное', 'מוזנח / עבודה כבדה' => 'Запущенное', 'מוזנח' => 'Запущенное',
		'תוספות' => 'Дополнительно', '(נתמחר בשיחה)' => '(цену скажем по телефону)', 'חלונות ותריסים' => 'Окна и жалюзи', 'ארונות מבפנים' => 'Шкафы внутри', 'מרפסת' => 'Балкон', 'מקרר ותנור' => 'Холодильник и духовка', 'מתי?' => 'Когда?', 'בהקדם' => 'Поскорее', 'השבוע' => 'На этой неделе', 'גמיש' => 'Не срочно',
		'לאן לשלוח את ההערכה?' => 'Куда отправить расчёт?', 'השם שלכם' => 'Ваше имя', 'שם מלא' => 'Имя', 'טלפון' => 'Телефон', 'אני מאשר/ת את' => 'Я принимаю', 'ו' => 'и', 'חזרה' => 'Назад', 'המשך' => 'Дальше', 'הציגו לי את המחיר' => 'Показать цену',
		'הערכת מחיר' => 'Примерная цена', 'לפי המחירון באתר. המחיר הסופי נקבע אחרי שיחה קצרה.' => 'По прайсу на сайте. Точную цену назовём после короткого разговора.', 'לתיאום מהיר בוואטסאפ' => 'Договориться в WhatsApp', 'לפי הצעת מחיר' => 'По запросу',
		// Form.
		'צרו איתנו קשר' => 'Свяжитесь с нами', 'אזור השירות' => 'Город', 'שלח' => 'Отправить', 'אני מאשר/ת שקראתי ומסכים/ה ל' => 'Я прочитал(а) и принимаю', 'תנאי השימוש' => 'условия использования', 'מדיניות הפרטיות' => 'политику конфиденциальности',
		'יש לאשר את תנאי השימוש כדי לשלוח את הטופס' => 'Подтвердите согласие с условиями, чтобы отправить форму', 'נא למלא שם, טלפון תקין ולאשר את התנאים' => 'Укажите имя, правильный телефон и примите условия', 'שולח...' => 'Отправляем…',
		'לא הצלחנו לשלוח כרגע. אפשר להתקשר או לשלוח וואטסאפ.' => 'Не получилось отправить. Позвоните или напишите в WhatsApp.', 'שדה זה הינו חובה' => 'Заполните это поле',
		// Bands, steps, reviews.
		'מחפשים שירות ניקיון מקצועי, אמין וזמין?' => 'Ищете надёжную уборку?', 'צרו איתנו קשר עוד היום וקבלו הצעת מחיר משתלמת, ללא התחייבות.' => 'Напишите нам сегодня, и мы назовём цену без обязательств.', 'קבלו הצעת מחיר עכשיו' => 'Узнать цену сейчас', 'קבלו הצעת מחיר' => 'Узнать цену',
		'כך מתבצע התהליך' => 'Как проходит работа', 'תהליך עבודה מסודר ומקצועי, משלב ההזמנה ועד הבית הנקי.' => 'Четыре шага от звонка до чистого дома.',
		'שיחה קצרה' => 'Короткий разговор', 'מספרים לנו מה צריך לנקות, ומקבלים הצעת מחיר בלי התחייבות.' => 'Вы рассказываете, что убрать, и сразу узнаёте цену.', 'תיאום מועד' => 'Выбор времени', 'קובעים יום ושעה שנוחים לכם, גם בהתראה קצרה.' => 'Назначаем удобный день и час, можно и срочно.',
		'הצוות מגיע' => 'Приезжает бригада', 'צוות שלם עם כל הציוד והחומרים, ועובד עד הסוף.' => 'Со всей техникой и средствами, и работает до конца.', 'בדיקה ומסירה' => 'Проверка вместе с вами', 'עוברים יחד על הכול לפני שהצוות יוצא.' => 'Осматриваем всё до того, как бригада уедет.',
		'מה הלקוחות שלנו אומרים?' => 'Отзывы клиентов в Google', 'לכל הביקורות' => 'Все отзывы', '5 כוכבים' => '5 звёзд', 'שירות מקצועי, תוצאה מבריקה ותיאום מהיר בכל הארץ.' => 'Позвоните или напишите, отвечаем по-русски.',
		// Footer.
		'שירות בפריסה ארצית' => 'Работаем по всему Израилю', 'וואטסאפ' => 'WhatsApp', 'חיוג' => 'Позвонить', 'יצירת קשר מהירה' => 'Быстрая связь', 'תפריט ראשי' => 'Меню', 'תפריט' => 'Меню',
		// Business sizes in the calculator.
		'חנות קטנה (עד 15 מ"ר)' => 'Маленький магазин (до 15 м²)', 'חנות בינונית (20-30 מ"ר)' => 'Средний магазин (20–30 м²)', 'חנות גדולה (40-50 מ"ר)' => 'Большой магазин (40–50 м²)', 'מסעדה קטנה (30-50 מ"ר)' => 'Маленький ресторан (30–50 м²)', 'מסעדה בינונית (50-100 מ"ר)' => 'Средний ресторан (50–100 м²)', 'מסעדה גדולה (100-150 מ"ר)' => 'Большой ресторан (100–150 м²)',
		'משרד קטן (50-70 מ"ר)' => 'Маленький офис (50–70 м²)', 'משרד בינוני (80-100 מ"ר)' => 'Средний офис (80–100 м²)', 'משרד גדול (120-150 מ"ר)' => 'Большой офис (120–150 м²)', 'משרד ענק (200-250 מ"ר)' => 'Очень большой офис (200–250 м²)', 'אולם אירועים קטן (200-300 מ"ר)' => 'Маленький зал торжеств (200–300 м²)', 'אולם אירועים בינוני (400-700 מ"ר)' => 'Средний зал торжеств (400–700 м²)', 'אולם אירועים גדול (800-1,000 מ"ר)' => 'Большой зал торжеств (800–1000 м²)',
	);
}
function cn_ru_word( $s ) {
	static $w = null;
	$w = $w ?? cn_ru_words();
	$t = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( $s, ENT_QUOTES, 'UTF-8' ) ) );
	if ( isset( $w[ $t ] ) ) {
		return $w[ $t ];
	}
	$r = preg_replace(
		array( '/^([\d.]+) בגוגל$/u', '/^לפי (\d+) ביקורות$/u', '/^לפי (\d+) ביקורות בגוגל$/u', '/^צוותים ב-(\d+) ערים$/u', '/^או התקשרו (.+)$/u', '/^20 שנות ניסיון, דירוג ([\d.]+) בגוגל \((\d+) ביקורות\)$/u', '/^צריכים .+ אנחנו כאן בשבילכם$/u', '/^(לפני|אחרי): .*$/u', '/^כל הזכויות שמורות.*$/u', '/^חיוג ([\d-]+)$/u' ),
		array( '$1 в Google', 'по $1 отзывам', 'по $1 отзывам', 'Бригады в $1 городах', 'или позвоните: $1', '20 лет опыта, $1 в Google ($2 отзывов)', 'Нужна уборка? Узнайте цену', '', '© נקי כמו חדש (Наки кмо хадаш)', 'Позвонить $1' ),
		$t
	);
	return $r === $t ? null : $r;
}

function cn_ru_menu() {
	$u = esc_url( cn_ru_url() );
	return '<li class="menu-item current-menu-item"><a href="' . $u . '" aria-current="page">Главная</a></li>'
		. '<li class="menu-item menu-item-has-children"><a href="#uslugi">Услуги</a><ul class="sub-menu"><li><a href="#remont">Уборка после ремонта</a></li><li><a href="#pereezd">Уборка при переезде</a></li><li><a href="#kvartiranty">После квартирантов</a></li><li><a href="#prazdniki">Генеральная уборка</a></li><li><a href="#pozhar">Уборка после пожара</a></li><li><a href="#polish">Полировка полов</a></li></ul></li>'
		. '<li class="menu-item"><a href="#ceny">Цены</a></li><li class="menu-item"><a href="#kalkulyator">Калькулятор</a></li><li class="menu-item"><a href="#voprosy">Вопросы</a></li><li class="menu-item"><a href="#kontakt">Контакты</a></li>';
}

/** The whole page, once, on its way out. */
function cn_ru_filter( $html ) {
	$b = strpos( $html, '<body' );
	if ( false === $b ) {
		return $html;
	}
	$head = str_replace( '<meta property="og:locale" content="he_IL">', '<meta property="og:locale" content="ru_RU">', substr( $html, 0, $b ) );
	$x    = substr( $html, $b );
	$rep  = function ( $re, $fn ) use ( &$x ) {
		$x = preg_replace_callback( $re, $fn, $x, 1 ) ?? $x;
	};
	$home = esc_url( home_url( '/' ) );
	$lang = '<li class="menu-item rulang"><a href="' . $home . '" lang="he" hreflang="he">עברית</a></li>';
	// Menu, footer columns, contact details.
	$rep( '~(<ul id="[^"]*" class="menu">).*?(</ul>\s*<div class="hd__navcta">)~s', fn( $m ) => $m[1] . cn_ru_menu() . $lang . $m[2] );
	$rep( '~(<div class="ft__brand">.*?</div>).*?(<div class="ft__end">)~s', fn( $m ) => $m[1] . '<div class="ft__col ft__col--ru"><ul class="menu">' . preg_replace( '~<ul class="sub-menu">.*?</ul>~s', '', cn_ru_menu() ) . $lang . '</ul></div></div>' . $m[2] );
	$rep( '~<div class="ft__small">.*?</div>(\s*<div class="ft__contact">)~s', fn( $m ) => '<div class="ft__small"><h3>Контакты</h3><ul><li>Телефон: <a href="tel:' . esc_attr( CN_PHONE_TEL ) . '">' . esc_html( CN_PHONE_TXT ) . '</a></li><li>Часы работы: вс–чт круглосуточно, пт 6:30–16:00, сб 18:00–23:00</li><li>Адрес: ул. Дафна 5, Тель-Авив</li></ul></div>' . $m[1] );
	// Hebrew-only boxes: links to Hebrew pages and "new on the site".
	$rep( '~<section class="related">.*?</section>~s', fn() => '' );
	$rep( '~<div class="card news">.*?</ul></div>~s', fn() => '' );
	// Logo leads to the Russian page.
	$x = preg_replace( '~(<a class="lg[^"]*" href=")[^"]*~', '${1}' . esc_url( cn_ru_url() ), $x ) ?? $x;
	// Anchors for the menu.
	foreach ( array( 'uslugi' => '5 ситуаций', 'remont' => '1\. Ремонт', 'pereezd' => '2\. Переезд', 'kvartiranty' => '3\. После', 'prazdniki' => '4\. Пасха', 'pozhar' => '5\. После пожара', 'polish' => 'Полировка и шлифовка', 'ceny' => 'Проверьте прайс', 'voprosy' => 'Часто задаваемые' ) as $id => $key ) {
		$rep( '~<h([23])((?:(?! id=)[^>])*)>(?=(?:\s|<[^>]+>)*' . $key . ')~u', fn( $m ) => '<h' . $m[1] . $m[2] . ' id="' . $id . '">' );
	}
	$rep( '~<div class="calc-inline"~', fn( $m ) => $m[0] . ' id="kalkulyator"' );
	$rep( '~<div class="mform-slot"~', fn( $m ) => $m[0] . ' id="kontakt"' );
	// Hero points and one line whose colon was typed for right to left.
	$x = preg_replace( array( '~תוצאה<br\s*/?>מושלמת~u', '~ציוד וחומרים<br\s*/?>מקצועיים~u', '~20 שנות<br\s*/?>ניסיון~u', '~תיאום מהיר<br\s*/?>בכל הארץ~u', '~>:Для заказа услуг звоните прямо сейчас<~u' ), array( 'Блестящий<br>результат', 'Своя техника<br>и средства', '20 лет<br>опыта', 'Приезжаем<br>по всей стране', '>Для заказа услуг звоните прямо сейчас:<' ), $x ) ?? $x;
	// Ariel 31.12: a clean photo instead of the before/after picture with Hebrew words on it.
	$up = function_exists( 'wp_get_upload_dir' ) ? wp_get_upload_dir()['baseurl'] : '';
	$rep( '~(<div class="phero__media">).*?(</div>\s*<div class="phero__panel">)~s', fn( $m ) => $m[1] . '<img class="phero__img" src="' . esc_url( $up . '/2022/05/dira-chadasha-768x510.jpg' ) . '" width="768" height="510" alt="Чистая пустая квартира после уборки" fetchpriority="high">' . $m[2] );
	// The hero line comes from the meta description; opening hours are not 24/7 (see the footer).
	$rep( '~(<p class="hero__sub[^"]*">[^<]*?), на связи 24/7~u', fn( $m ) => $m[1] );
	// Ariel 31.12: hours as in the footer, rating as in Google (the stored text says 24/7, 4.8 and 100 reviews).
	$x = str_replace( 'Наша компания на связи с клиентами 24/7, мы работаем в шаббат и праздники, и никогда не отказываемся', 'Мы на связи с воскресенья по четверг круглосуточно, в пятницу с 6:30 до 16:00, в субботу с 18:00 до 23:00, и никогда не отказываемся', $x );
	$g = function_exists( 'cn_reviews_data' ) ? cn_reviews_data() : array();
	if ( ! empty( $g['rating'] ) && ! empty( $g['total'] ) ) {
		$x = str_replace( 'Более 100 реальных отзывов в Google с высокой оценкой 4,8 из 5', 'Отзывов в Google уже ' . (int) $g['total'] . ', средняя оценка ' . number_format( (float) $g['rating'], 1, ',', '' ) . ' из 5. Они', $x );
	}
	// Reviews stay in the language they were written in.
	$x = preg_replace( '~<p class="cn-gr__text">~', '<p class="cn-gr__text" lang="he" dir="auto">', $x ) ?? $x;
	// Calculator options keep the Hebrew value, which is also the price key and what the office reads.
	$x = preg_replace_callback( '~<option>([^<]+)</option>~u', fn( $m ) => '<option value="' . esc_attr( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) ) . '">' . esc_html( cn_ru_word( $m[1] ) ?? $m[1] ) . '</option>', $x ) ?? $x;
	// All remaining interface texts, outside scripts and styles.
	$parts = preg_split( '~(<(?:script|style)\b.*?</(?:script|style)>)~s', $x, -1, PREG_SPLIT_DELIM_CAPTURE );
	foreach ( $parts as $i => $p ) {
		if ( $i % 2 ) {
			continue;
		}
		$p = preg_replace_callback( '~>(\s*)([^<>]*[א-ת][^<>]*?)(\s*)<~u', function ( $m ) {
			$t = cn_ru_word( $m[2] );
			return null === $t ? $m[0] : '>' . ( 'и' === $t ? ' ' : $m[1] ) . esc_html( $t ) . ( $m[3] ?: ( in_array( $t, array( 'и', 'Я принимаю', 'Я прочитал(а) и принимаю' ), true ) ? ' ' : '' ) ) . '<';
		}, $p ) ?? $p;
		$p = preg_replace_callback( '~ (placeholder|aria-label|alt|title|data-message|data-label)="([^"]*[א-ת][^"]*)"~u', function ( $m ) {
			$t = cn_ru_word( $m[2] );
			return null === $t ? $m[0] : ' ' . $m[1] . '="' . esc_attr( $t ) . '"';
		}, $p ) ?? $p;
		$parts[ $i ] = preg_replace_callback( '~(type="submit"[^>]*value=")([^"]*)"~u', fn( $m ) => $m[1] . esc_attr( cn_ru_word( $m[2] ) ?? $m[2] ) . '"', $p ) ?? $p;
	}
	$x = implode( '', $parts );
	return $head . str_replace( '</body>', cn_ru_js() . '</body>', $x );
}

/** Texts that the calculator and form scripts write later. */
function cn_ru_js() {
	$w = array_filter( cn_ru_words(), fn( $k ) => mb_strlen( $k ) > 1, ARRAY_FILTER_USE_KEY );
	return '<script>(function(d){var W=' . wp_json_encode( $w, JSON_UNESCAPED_UNICODE ) . ';'
		. <<<'JS'
var H=/[א-ת]/;
function one(t){t=t.trim();if(W[t])return W[t];var m;
if(t==='חדר אחד')return '1 комната';if(m=t.match(/^(\d\+?) חדרים$/))return 'Комнат: '+m[1];if(m=t.match(/^([\d.]+) מ"ר$/))return m[1]+' м²';
if(m=t.match(/^מצב (.+)$/))return 'Состояние: '+one(m[1]).toLowerCase();if(m=t.match(/^תוספות: (.+)$/))return 'Дополнительно: '+one(m[1]);if(m=t.match(/^מועד: (.+)$/))return 'Когда: '+one(m[1]).toLowerCase();
if(/^תודה /.test(t))return 'Спасибо! Мы получили заявку и скоро перезвоним.';return t}
function tr(t){return W[t.trim()]||(/^תודה /.test(t.trim())?one(t):t.split(', ').map(one).join(', '))}
function fix(){d.querySelectorAll('.calc__sum li,.calc__desc,.calc__msg,.calc__price,.wpcf7-not-valid-tip,.wpcf7-response-output').forEach(function(e){if(!e.children.length&&H.test(e.textContent)){var t=tr(e.textContent);if(t!==e.textContent)e.textContent=t}});
d.querySelectorAll('.calc').forEach(function(f){var a=f.querySelector('.calc__wa'),s=f.querySelector('.calc__desc'),p=f.querySelector('.calc__price');if(!a||!s||!/text=/.test(a.href)||!H.test(decodeURIComponent(a.href)))return;a.href=a.href.split('?')[0]+'?text='+encodeURIComponent('Здравствуйте! Хочу узнать цену: '+s.textContent+'. Калькулятор: '+p.textContent)})}
d.querySelectorAll('.calc,.wpcf7').forEach(function(e){new MutationObserver(fix).observe(e,{childList:true,subtree:true,characterData:true,attributes:true,attributeFilter:['href']})});fix();
if(/[?&]ok=1/.test(location.search)){var k=d.getElementById('kontakt');if(k){var b=d.createElement('p');b.className='ruok';b.setAttribute('role','status');b.textContent='Спасибо! Мы получили заявку и скоро перезвоним.';k.insertBefore(b,k.firstChild)}}
JS
		. '})(document)</script>';
}

function cn_ru_css() {
	$f = get_template_directory_uri() . '/assets/fonts/';
	return '<link rel="preload" href="' . esc_url( $f . 'rubik-cyrillic.woff2' ) . '" as="font" type="font/woff2" crossorigin>'
		. '<style id="cn-ru-css">@font-face{font-family:RubikRu;font-weight:300 900;font-display:swap;src:url(' . $f . 'rubik-cyrillic.woff2) format("woff2");unicode-range:U+0301,U+0400-045F,U+0490-0491,U+04B0-04B1,U+2116}@font-face{font-family:RubikRu;font-weight:300 900;font-display:swap;src:url(' . $f . 'rubik-latin.woff2) format("woff2");unicode-range:U+0000-00FF,U+2000-206F,U+2122}'
		. <<<'CSS'
html body.v2.ru{direction:ltr;text-align:left;font-family:RubikRu,Heebo,Arial,sans-serif}html body.v2.ru button,html body.v2.ru input,html body.v2.ru select{font-family:inherit!important}
.ru .skip:focus{left:8px;right:auto}.ru .lg__txt{direction:rtl;text-align:right}.ru .lg__sub{direction:ltr}
.ru .hd__nav .sub-menu{right:auto;left:0;text-align:left}.ru .rulang a{border:1.5px solid currentColor;border-radius:99px;padding:5px 14px!important;line-height:1.3}.ru .rulang a::before{display:none!important}.ru .hd__nav .menu>li{align-self:center}.ru .hd__nav .menu>li.menu-item-has-children>a{gap:7px;display:flex;align-items:center}
.ru .bc li+li::before{content:"›";margin:0 6px 0 0}
.ru .phero__panel,.ru .hero__sub,.ru .hero__h1{text-align:left}.ru .phero__feats li{border-left:0;border-right:1px solid rgba(255,255,255,.18)}.ru .phero__feats li:last-child{border-right:0}
.ru .tband .trust li+li{border-right:0;padding-right:0;border-left:1px solid var(--line);padding-left:16px}
.ru .prose ul,.ru .prose ol{padding-right:0;padding-left:1.3em}.ru .prose table{direction:rtl}.ru .prose th,.ru .prose td,.ru .prose table.t-ok td,.ru .prose table.t-ok th{direction:ltr;text-align:left!important}
.ru .entry .promo,.ru .entry .promo p,.ru .entry .promo span{text-align:left!important;color:#fff!important;background-color:transparent!important;font-size:16px!important}.ru .entry .promo{background-color:#0f2c4c!important}.ru .entry .promo p{background-color:rgba(255,255,255,.07)!important}
.ru .wpcf7{direction:ltr;text-align:left}.v2.ru .wpcf7 input[placeholder="Имя"]{background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%2312965c'%3E%3Cpath d='M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10zm0 2c-4.4 0-9 2.2-9 5v3h18v-3c0-2.8-4.6-5-9-5z'/%3E%3C/svg%3E")}.v2.ru .wpcf7 input[placeholder="Телефон"]{background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%2312965c'%3E%3Cpath d='M6.6 10.8a15 15 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1z'/%3E%3C/svg%3E")}.v2.ru .wpcf7 input[placeholder="Город"]{background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%2312965c'%3E%3Cpath d='M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z'/%3E%3C/svg%3E")}.v2.ru .wpcf7 input[type=text],.v2.ru .wpcf7 input[type=tel],.v2.ru .wpcf7 input[type=email]{background-position:left 14px center;padding:10px 14px 10px 44px;text-align:left}html body.v2.ru .side-form .card__t,html body.v2.ru .side-form .card__s{text-align:left}
.ru .cf7tc-wrapper,.ru .cf7tc-label,.ru .cf7tc-text{direction:ltr!important;text-align:left!important}.ru .layout{grid-template-columns:minmax(0,1fr);max-width:960px}.ru .layout__side{display:none}.ru .prose table td:first-child{white-space:nowrap}.ru .calc,.ru .calc legend{text-align:left}.ru .calc__price{direction:ltr}.ru .calc__tile b{line-height:1.25}
.ru .btn--mint .ic:last-child:not(:first-child),.ru .calc__back .ic{transform:scaleX(-1)}
.ru .sec__head--start{text-align:left}.ru .steps li+li::after{content:"›";right:auto;left:-26px}
.ru .cn-gr__viewport{direction:rtl}.ru .cn-gr__text{text-align:start}
.ru .ft__grid{display:flex;flex-wrap:wrap;align-items:center;gap:20px 50px}.ru .ft__col--ru .menu{display:flex;flex-wrap:wrap;gap:8px 26px;list-style:none;margin:0;padding:0}.ru .ft__small,.ru .ft__small ul{text-align:left;padding-left:0;list-style:none}.ru .ft__col--ru .rulang a{display:inline-block}
.ru #kontakt,.ru #kalkulyator,.ru .entry [id]{scroll-margin-top:96px}.ruok{margin:0 0 14px;padding:16px 18px;border-radius:14px;background:#e3f8ee;border:2px solid #1f9d55;color:#0f2742;font-weight:700}
@media(min-width:1101px){.ru .phero__panel{margin-left:0;margin-right:-110px;border-top-left-radius:0;border-bottom-left-radius:0;border-top-right-radius:260px 100%}.ru .phero__in{margin-right:0;margin-left:max(20px,calc((100vw - 1240px)/2 + 20px));padding:34px 150px 40px 0}.ru .phero__media{padding:22px 22px 22px 130px}.ru .phero__media .phero__img{left:auto;right:22px}}
@media(max-width:1100px){.ru .hd__nav .sub-menu{text-align:left}.ru .hd__nav{text-align:left}}
@media(max-width:900px){.ru .tband .trust li+li{border-left:0;padding-left:0}.ru .steps li+li::after{display:none}}
CSS
		. '</style>';
}
