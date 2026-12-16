<?php
/**
 * Review page for the redesign: every page with a preview link, what is new on it,
 * and "approved" / "needs a fix" marks kept in Ariel's browser (localStorage).
 * Opened with /?cnv2hub=<key>. noindex, never cached.
 */
defined( 'ABSPATH' ) || exit;
$cn_key   = cn_v2_key();
$cn_pv    = function ( $url ) use ( $cn_key ) {
	return add_query_arg( 'cnv2', $cn_key, $url );
};
$cn_live  = get_option( 'cn_v2_live', array() );
$cn_tags  = array(
	'home'    => array( array( 'new', 'מחשבון מחיר לפי המחירון באתר' ), array( 'new', 'לפני ואחרי עם 5 תמונות אמיתיות מהאתר' ), array( 'new', 'פס אמון: דירוג גוגל, 20 שנות ניסיון, מספר ערים' ), array( 'new', 'כפתורי חיוג ווואטסאפ קבועים בנייד' ), array( 'keep', 'כל התוכן, הטופס והתמונות של דף הבית נשארו' ) ),
	'service' => array( array( 'new', 'כותרת כהה עם לפני ואחרי (כשיש תמונה כזו בעמוד) או התמונה הראשית' ), array( 'new', 'מחשבון מחיר וטופס בצד' ), array( 'text', '"איך זה עובד" ב-4 שלבים: טקסט חדש, מחכה לאישורך' ), array( 'keep', 'התוכן, תוכן העניינים, קופסת אסף, השאלות והטופס נשארו' ) ),
	'city'    => array( array( 'new', 'תג "יש צוות פעיל ב..."' ), array( 'new', 'ערים נוספות באזור' ), array( 'new', 'מחשבון מחיר וטופס בצד' ), array( 'keep', 'כל התוכן של העיר נשאר' ) ),
	'areas'   => array( array( 'new', 'חיפוש עיר ובדיקת זמינות' ), array( 'new', 'מפת ישראל עם כל הערים' ), array( 'new', '5 אזורים עם קישורים לכל עיר' ), array( 'new', 'בדיקת זמינות לפי עיר, שירות ותאריך (נפתח בוואטסאפ)' ), array( 'new', 'עבודות אחרונות: תמונות אמיתיות מעמודי הערים' ), array( 'keep', 'רשימת הערים עם התמונות נשארה' ) ),
	'text'    => array( array( 'design', 'עיצוב חדש, התוכן לא השתנה' ) ),
	'contact' => array( array( 'design', 'עיצוב חדש, התוכן והטופס לא השתנו' ) ),
	'reviews' => array( array( 'design', 'עיצוב חדש עם רולר הביקורות' ) ),
	'post'    => array( array( 'design', 'עיצוב חדש, התוכן לא השתנה' ), array( 'new', 'מחשבון מחיר וטופס בצד' ) ),
);
$cn_all   = get_posts( array( 'post_type' => array( 'page', 'post' ), 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
$cn_front = (int) get_option( 'page_on_front' );
$cn_dirs  = array();
foreach ( $cn_all as $cn_p ) {
	$cn_k = cn_v2_kind( $cn_p );
	$cn_g = 'service';
	if ( in_array( $cn_k, array( 'home', 'areas' ), true ) ) {
		$cn_g = 'main';
	} elseif ( 'city' === $cn_k ) {
		$cn_g = 'city';
	} elseif ( 'post' === $cn_k ) {
		$cn_g = 'post';
	} elseif ( in_array( $cn_k, array( 'text', 'contact', 'reviews' ), true ) ) {
		$cn_g = 'other';
	}
	$cn_dirs[ $cn_g ][] = array(
		'id'    => $cn_p->ID,
		'title' => get_the_title( $cn_p ),
		'url'   => $cn_pv( get_permalink( $cn_p ) ),
		'kind'  => $cn_k,
		'live'  => 'all' === $cn_live || ( is_array( $cn_live ) && in_array( $cn_p->ID, array_map( 'intval', $cn_live ), true ) ),
	);
}
$cn_groups = array(
	'main'    => array( 'עמודים ראשיים', 'דף הבית ועמוד אזורי השירות.' ),
	'service' => array( 'עמודי שירות', 'כל עמודי השירות באותה תבנית. מספיק לאשר את התבנית בעמוד אחד, ואז לעבור על השאר.' ),
	'city'    => array( 'עמודי ערים', 'כל הערים באותה תבנית.' ),
	'other'   => array( 'עמודים כלליים', 'אודות, צור קשר, המלצות ועמודים משפטיים.' ),
	'post'    => array( 'מאמרי בלוג', 'באותה תבנית של עמודי השירות.' ),
);
$cn_total = 0;
foreach ( $cn_dirs as $cn_l ) {
	$cn_total += count( $cn_l );
}
$cn_lbl = array( 'new' => 'רכיב חדש', 'keep' => 'נשמר', 'text' => 'טקסט חדש', 'design' => 'עיצוב' );
?><!DOCTYPE html>
<html lang="he" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>סקירת העיצוב החדש - נקי כמו חדש</title>
<style>
@font-face{font-family:Heebo;font-weight:100 900;font-display:swap;src:url(<?php echo esc_url( get_template_directory_uri() . '/assets/fonts/heebo-hebrew-wght-normal.woff2' ); ?>) format('woff2')}
*{box-sizing:border-box}body{margin:0;font:16px/1.6 Heebo,Arial,sans-serif;background:#f3f6f8;color:#0f2742}
a{color:inherit}.w{max-width:1180px;margin:0 auto;padding:0 20px}
.top{background:#0f2742;color:#fff;padding:36px 0 28px}.top h1{margin:0 0 8px;font-size:40px;line-height:1.15}.top p{margin:0;color:#c9d6e3;max-width:820px}
.stats{display:flex;flex-wrap:wrap;gap:26px;margin:22px 0 16px}.stats div{min-width:90px}.stats b{display:block;font-size:34px;color:#5fe0a6;line-height:1}.stats span{font-size:14px;color:#c9d6e3}
.bar{height:10px;background:#28425f;border-radius:9px;overflow:hidden}.bar i{display:block;height:100%;background:#5fe0a6;width:0}.prog{font-size:14px;color:#c9d6e3;margin-top:6px}
.tools{position:sticky;top:0;z-index:5;background:#fff;border-bottom:1px solid #e1e8ef;padding:12px 0}.tools .w{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.f{border:1px solid #cfd9e3;background:#fff;border-radius:99px;padding:7px 16px;font:inherit;cursor:pointer}.f[aria-pressed=true]{background:#0f2742;color:#fff;border-color:#0f2742}
#q{margin-inline-start:auto;border:1px solid #cfd9e3;border-radius:99px;padding:8px 16px;font:inherit;min-width:220px}
.how{background:#fff;border-bottom:1px solid #e1e8ef;padding:12px 0;font-size:15px}.how .w{display:flex;gap:14px;align-items:center;justify-content:space-between;flex-wrap:wrap}
.btn{background:#0f2742;color:#fff;border:0;border-radius:99px;padding:10px 20px;font:inherit;font-weight:700;cursor:pointer}
h2{font-size:28px;margin:34px 0 2px}.sub{color:#5b6e82;margin:0 0 14px}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(330px,1fr));gap:14px}
.c{background:#fff;border:2px solid #e1e8ef;border-radius:16px;padding:16px;display:flex;flex-direction:column;gap:10px}.c[data-s=ok]{border-color:#5fe0a6}.c[data-s=fix]{border-color:#f59e0b}
.c h3{margin:0;font-size:18px;display:flex;justify-content:space-between;gap:8px;align-items:flex-start}.c h3 em{font-style:normal;font-size:12px;border-radius:99px;padding:2px 10px;background:#e7f9f0;color:#126b45;white-space:nowrap}
.open{display:inline-block;background:#0f2742;color:#fff;text-decoration:none;border-radius:10px;padding:8px 14px;font-weight:700;align-self:flex-start}
.t{list-style:none;margin:0;padding:0;display:grid;gap:6px;font-size:14px}.t li{background:#f3f8f5;border-radius:8px;padding:6px 10px}.t b{font-size:12px;border-radius:6px;padding:1px 8px;margin-inline-end:6px;color:#fff;background:#1f9d63}.t .keep b{background:#64748b}.t .text b{background:#d97706}.t .design b{background:#0f2742}
.act{display:flex;gap:8px;margin-top:auto}.act button{flex:1;border:1px solid #cfd9e3;background:#fff;border-radius:10px;padding:8px;font:inherit;font-weight:700;cursor:pointer}
.act .ok[aria-pressed=true]{background:#5fe0a6;border-color:#5fe0a6}.act .fix[aria-pressed=true]{background:#fbbf24;border-color:#fbbf24}
.c textarea{width:100%;border:1px solid #cfd9e3;border-radius:10px;padding:8px;font:inherit;min-height:60px;display:none}.c[data-s=fix] textarea{display:block}
.mini{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:8px}.mini .c{padding:10px 12px;gap:6px}.mini .c h3{font-size:15px}.mini .open{padding:5px 10px;font-size:14px}.mini .act button{padding:5px;font-size:14px}
.toast{position:fixed;bottom:20px;left:50%;transform:translateX(-50%);background:#0f2742;color:#fff;padding:10px 18px;border-radius:10px;display:none}
@media(max-width:600px){.top h1{font-size:28px}.stats b{font-size:26px}#q{min-width:0;width:100%}}
</style>
</head>
<body>
<header class="top"><div class="w">
	<h1>העיצוב החדש של כל האתר, לסקירה</h1>
	<p>כל עמוד באתר מופיע כאן עם קישור לתצוגה בעיצוב החדש. ליד כל עמוד כתוב מה חדש בו. טקסט חדש מסומן בכתום ומחכה לאישורך. הגולשים עדיין רואים את העיצוב הישן, ושום עמוד לא עולה לאוויר בלי אישור. הסימונים נשמרים רק בדפדפן שלך.</p>
	<div class="stats">
		<div><b><?php echo count( $cn_dirs['service'] ?? array() ); ?></b><span>עמודי שירות</span></div>
		<div><b><?php echo count( $cn_dirs['city'] ?? array() ); ?></b><span>עמודי ערים</span></div>
		<div><b><?php echo count( $cn_dirs['post'] ?? array() ); ?></b><span>מאמרי בלוג</span></div>
		<div><b><?php echo count( $cn_dirs['other'] ?? array() ) + count( $cn_dirs['main'] ?? array() ); ?></b><span>ראשיים וכלליים</span></div>
		<div><b id="n-ok">0</b><span>אושרו</span></div>
		<div><b id="n-fix">0</b><span>לתיקון</span></div>
		<div><b id="n-left"><?php echo (int) $cn_total; ?></b><span>עוד לא נבדקו</span></div>
	</div>
	<div class="bar"><i id="bar"></i></div>
	<div class="prog" id="prog"></div>
</div></header>
<div class="tools"><div class="w">
	<button class="f" data-f="all" aria-pressed="true">הכל</button>
	<button class="f" data-f="left" aria-pressed="false">עוד לא עברתי</button>
	<button class="f" data-f="ok" aria-pressed="false">אושר</button>
	<button class="f" data-f="fix" aria-pressed="false">צריך תיקון</button>
	<button class="f" data-f="textnew" aria-pressed="false">עם טקסט חדש</button>
	<input id="q" type="search" placeholder="חיפוש עמוד" aria-label="חיפוש עמוד">
</div></div>
<div class="how"><div class="w"><span><b>איך מאשרים:</b> פותחים עמוד, לוחצים "אושר" או "צריך תיקון" וכותבים הערה קצרה. בסוף לוחצים "העתק סיכום" ומדביקים בצ'אט.</span><button class="btn" id="copy" type="button">העתק סיכום</button></div></div>
<main class="w">
<?php foreach ( $cn_groups as $cn_g => $cn_gi ) : ?>
	<?php if ( empty( $cn_dirs[ $cn_g ] ) ) { continue; } ?>
	<section>
		<h2><?php echo esc_html( $cn_gi[0] ); ?> (<?php echo count( $cn_dirs[ $cn_g ] ); ?>)</h2>
		<p class="sub"><?php echo esc_html( $cn_gi[1] ); ?></p>
		<div class="<?php echo 'main' === $cn_g ? 'grid' : 'mini'; ?>">
		<?php foreach ( $cn_dirs[ $cn_g ] as $cn_i => $cn_it ) : ?>
			<?php $cn_full = 'main' === $cn_g || 0 === $cn_i; ?>
			<?php $cn_hasnew = (bool) array_filter( $cn_tags[ $cn_it['kind'] ], function ( $t ) { return 'text' === $t[0]; } ); ?>
			<div class="c" data-id="<?php echo (int) $cn_it['id']; ?>" data-title="<?php echo esc_attr( $cn_it['title'] ); ?>"<?php echo $cn_hasnew ? ' data-textnew="1"' : ''; ?>>
				<h3><span><?php echo esc_html( $cn_it['title'] ); ?></span><?php if ( $cn_it['live'] ) : ?><em>באוויר</em><?php endif; ?></h3>
				<a class="open" href="<?php echo esc_url( $cn_it['url'] ); ?>" target="_blank" rel="noopener">פתחו את העמוד</a>
				<?php if ( $cn_full ) : ?>
				<ul class="t">
					<?php foreach ( $cn_tags[ $cn_it['kind'] ] as $cn_t ) : ?><li class="<?php echo esc_attr( $cn_t[0] ); ?>"><b><?php echo esc_html( $cn_lbl[ $cn_t[0] ] ); ?></b><?php echo esc_html( $cn_t[1] ); ?></li><?php endforeach; ?>
				</ul>
				<?php endif; ?>
				<div class="act"><button class="ok" type="button" aria-pressed="false">אושר</button><button class="fix" type="button" aria-pressed="false">צריך תיקון</button></div>
				<textarea aria-label="מה לתקן" placeholder="מה לתקן?"></textarea>
			</div>
		<?php endforeach; ?>
		</div>
	</section>
<?php endforeach; ?>
</main>
<div class="toast" id="toast">הסיכום הועתק. הדביקו אותו בצ'אט.</div>
<script>
(function(){var K='cnv2_review',S={};try{S=JSON.parse(localStorage.getItem(K)||'{}')}catch(e){}
var cards=[].slice.call(document.querySelectorAll('.c')),total=cards.length,flt='all';
function save(){localStorage.setItem(K,JSON.stringify(S))}
function paint(){var ok=0,fix=0;cards.forEach(function(c){var s=S[c.dataset.id]||{};c.dataset.s=s.s||'';c.querySelector('.ok').setAttribute('aria-pressed',s.s==='ok');c.querySelector('.fix').setAttribute('aria-pressed',s.s==='fix');var ta=c.querySelector('textarea');if(document.activeElement!==ta)ta.value=s.n||'';if(s.s==='ok')ok++;if(s.s==='fix')fix++;});
document.getElementById('n-ok').textContent=ok;document.getElementById('n-fix').textContent=fix;document.getElementById('n-left').textContent=total-ok-fix;
document.getElementById('bar').style.width=((ok+fix)/total*100)+'%';document.getElementById('prog').textContent='טופלו '+(ok+fix)+' מתוך '+total+' עמודים: '+ok+' אושרו, '+fix+' לתיקון, '+(total-ok-fix)+' נשארו';filter();}
function filter(){var q=document.getElementById('q').value.trim();cards.forEach(function(c){var s=c.dataset.s,show=flt==='all'||(flt==='left'&&!s)||flt===s||(flt==='textnew'&&c.dataset.textnew);if(q&&c.dataset.title.indexOf(q)<0)show=false;c.style.display=show?'':'none';});}
cards.forEach(function(c){var id=c.dataset.id;
c.querySelector('.ok').onclick=function(){S[id]=S[id]&&S[id].s==='ok'?{}:{s:'ok'};save();paint();};
c.querySelector('.fix').onclick=function(){var n=(S[id]||{}).n||'';S[id]=S[id]&&S[id].s==='fix'?{}:{s:'fix',n:n};save();paint();if(S[id].s)c.querySelector('textarea').focus();};
c.querySelector('textarea').oninput=function(){S[id]=S[id]||{s:'fix'};S[id].n=this.value;save();};});
[].forEach.call(document.querySelectorAll('.f'),function(b){b.onclick=function(){flt=b.dataset.f;[].forEach.call(document.querySelectorAll('.f'),function(x){x.setAttribute('aria-pressed',x===b)});filter();};});
document.getElementById('q').oninput=filter;
document.getElementById('copy').onclick=function(){var ok=[],fix=[];cards.forEach(function(c){var s=S[c.dataset.id]||{};if(s.s==='ok')ok.push(c.dataset.title);if(s.s==='fix')fix.push(c.dataset.title+(s.n?': '+s.n:''));});
var t='סיכום סקירת העיצוב החדש\nאושרו ('+ok.length+'): '+(ok.join(', ')||'אין')+'\nלתיקון ('+fix.length+'):\n'+(fix.map(function(x){return '- '+x}).join('\n')||'אין')+'\nעוד לא נבדקו: '+(total-ok.length-fix.length);
function done(){var e=document.getElementById('toast');e.style.display='block';setTimeout(function(){e.style.display='none'},2500)}
if(navigator.clipboard){navigator.clipboard.writeText(t).then(done,function(){prompt('העתיקו:',t)})}else{prompt('העתיקו:',t)}};
paint();})();
</script>
</body>
</html>
