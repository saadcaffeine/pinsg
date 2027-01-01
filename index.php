<?php
require_once __DIR__ . '/includes/load-yourls.php';
require_once __DIR__ . '/user/pinsg-form.php';

$enabled = pinsg_form_enabled();
$sent    = $enabled && $_SERVER['REQUEST_METHOD'] === 'POST';
$field   = function ( $name ) { return is_string( $_POST[$name] ?? null ) ? $_POST[$name] : ''; };
$url     = $sent ? $field( 'url' ) : '';
$ending  = $sent ? $field( 'keyword' ) : '';
$result  = $sent ? pinsg_shorten( $url, $field( 'g-recaptcha-response' ), $ending ) : [];
$e       = function ( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); };
header( 'X-Frame-Options: DENY' );
if ( $sent ) header( 'Cache-Control: no-store' );
?>
<!doctype html>
<html lang="en-SG">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>pin.sg: short links from Singapore</title>
<meta name="description" content="pin.sg is a small link shortener from Singapore.">
<link rel="icon" href="/user/favicon.ico" sizes="48x48">
<link rel="icon" href="/user/favicon.svg" type="image/svg+xml" sizes="any">
<link rel="apple-touch-icon" href="/user/apple-touch-icon.png">
<style>
  :root { --bg:#f3f7fd; --ink:#13213c; --soft:#52617c; --line:#c9d7ec; --pin:#d9292f; }
  @media (prefers-color-scheme: dark) {
    :root { --bg:#0f1829; --ink:#eaf1fc; --soft:#a3b3ce; --line:#2b3b58; --pin:#ff5a5f; }
  }
  * { box-sizing:border-box; margin:0; }
  body { min-height:100vh; display:flex; flex-direction:column; justify-content:space-between; gap:3rem;
    padding:clamp(1.5rem,6vw,5rem); background:var(--bg); color:var(--ink);
    font:1.125rem/1.55 "Avenir Next",Avenir,"Segoe UI",system-ui,sans-serif; }
  .demo { display:grid; font-size:1rem; white-space:nowrap; padding-bottom:.9rem;
    border-bottom:1px solid var(--line); max-width:46rem; }
  .demo span { grid-area:1/1; min-width:0; overflow:hidden; text-overflow:ellipsis; }
  .long { color:var(--soft); animation:shrink 9s ease-in-out infinite; }
  .short { font-weight:600; opacity:0; animation:appear 9s ease-in-out infinite; }
  @keyframes shrink {
    0%, 30% { clip-path:inset(0 0 0 0); opacity:1; }
    46% { clip-path:inset(0 calc(100% - 6rem) 0 0); opacity:1; }
    50%, 91% { clip-path:inset(0 calc(100% - 6rem) 0 0); opacity:0; }
    91.01% { clip-path:inset(0 0 0 0); opacity:0; }
    100% { clip-path:inset(0 0 0 0); opacity:1; }
  }
  @keyframes appear { 0%, 47% { opacity:0; } 52%, 86% { opacity:1; } 91%, 100% { opacity:0; } }
  @media (prefers-reduced-motion: reduce) { .long, .short { animation:none; } }
  h1 { display:flex; align-items:flex-end; gap:.12em; margin:1.5rem 0 2.75rem;
    font-size:clamp(4rem,19vw,11rem); line-height:.95; letter-spacing:-.055em; font-weight:700; }
  .home { flex:none; margin-bottom:.08em; border-radius:.05em; }
  h1 svg { display:block; height:.8em; width:auto; fill:var(--pin); }
  .hole { fill:var(--bg); transform-origin:12px 12px; animation:breathe 5s ease-in-out infinite; }
  @keyframes breathe { 0%, 100% { transform:scale(.8); } 45%, 55% { transform:scale(1.2); } }
  @media (prefers-reduced-motion: reduce) { .hole { animation:none; } }
  p { max-width:34rem; }
  .lost { margin-top:2rem; color:var(--soft); }
  footer { border-top:1px solid var(--line); padding-top:1.5rem; }
  footer p { margin-bottom:1rem; }
  footer .powered { margin:1rem 0 0; color:var(--soft); font-size:.875rem; }
  form, .made { max-width:46rem; margin-top:2rem; }
  label { display:block; font-weight:600; margin-bottom:.4rem; }
  .row { display:flex; gap:.6rem; flex-wrap:wrap; margin-bottom:1rem; }
  input { flex:1 1 16rem; min-width:0; }
  input, button { font:inherit; padding:.7rem .9rem; border-radius:.4rem; border:1px solid var(--soft); }
  input { background:transparent; color:inherit; }
  button { background:var(--ink); color:var(--bg); border-color:var(--ink); font-weight:600; cursor:pointer; }
  .go { display:block; margin-top:1.25rem; padding:.8rem 2rem; }
  :focus-visible { outline:3px solid #72a4f2; outline-offset:2px; }
  .hint { color:var(--soft); font-size:1rem; font-weight:400; }
  p.hint { margin-bottom:1.25rem; }
  .ending { align-items:center; flex-wrap:nowrap; max-width:24rem; margin-bottom:.4rem; }
  .ending input { flex-basis:8rem; }
  .error { border-left:4px solid var(--pin); padding-left:.9rem; margin-top:2rem; }
  .made > a { color:inherit; font-size:clamp(1.5rem,6vw,2.4rem); font-weight:700; overflow-wrap:anywhere; }
  .made button { margin-top:1rem; }
  .qr { display:flex; align-items:center; gap:1.25rem; flex-wrap:wrap; margin-top:1.25rem; }
  .qr img { display:block; border-radius:.4rem; }
  .qr p { flex:1 1 12rem; }
  a { color:inherit; }
</style>
</head>
<body>
<main>
  <div class="demo" aria-hidden="true">
    <span class="long">https://www.example.com/a/very/long/address?that=nobody&amp;wants=to&amp;type=out&amp;by=hand</span>
    <span class="short">pin.sg/easy</span>
  </div>
  <h1><a class="home" href="/" aria-label="pin.sg homepage"><svg viewBox="0 0 24 34" aria-hidden="true"><path d="M12 0a12 12 0 0 0-12 12c0 8 12 22 12 22s12-14 12-22A12 12 0 0 0 12 0Z"/><circle class="hole" cx="12" cy="12" r="4.5"/></svg></a>pin.sg</h1>
  <p>Shorter links go better with the Little Red Dot</p>
<?php if ( isset( $result['link'] ) ) : ?>
  <div class="made" role="status">
    <p>Your short link is ready:</p>
    <a id="link" href="<?= $e( $result['link'] ) ?>"><?= $e( preg_replace( '!^https?://!', '', $result['link'] ) ) ?></a><br>
    <button type="button" id="copy">Copy link</button>
<?php if ( function_exists( 'pinsg_qr_serve' ) ) : $qr = $e( $result['link'] ) . '.qr'; ?>
    <div class="qr">
      <img src="<?= $qr ?>" width="160" height="160" alt="QR code for your short link">
      <p>Download the QR code:<br><a href="<?= $qr ?>.png?download">PNG</a> for most uses, or <a href="<?= $qr ?>?download">SVG</a> for large prints.</p>
    </div>
<?php endif; ?>
  </div>
  <script>
    document.getElementById('copy').onclick = function () {
      var b = this;
      navigator.clipboard.writeText(document.getElementById('link').href).then(function () { b.textContent = 'Copied'; });
    };
  </script>
<?php elseif ( isset( $result['error'] ) ) : ?>
  <div class="error" role="alert"><?= $e( $result['error'] ) ?>
<?php if ( !empty( $result['unsafe'] ) ) : ?>
    <a href="https://developers.google.com/safe-browsing/v4/advisory">Advisory provided by Google</a>. See <a href="https://www.antiphishing.org/">antiphishing.org</a> for more about phishing.
<?php endif; ?>
  </div>
<?php endif; ?>
<?php if ( $enabled ) : ?>
  <form method="post" action="/">
    <label for="url"><?= isset( $result['link'] ) ? 'Shorten another' : 'Paste a long link' ?></label>
    <div class="row">
      <input id="url" name="url" type="text" inputmode="url" autocapitalize="off" autocomplete="off" spellcheck="false" maxlength="2000" required placeholder="https://" value="<?= isset( $result['error'] ) ? $e( $url ) : '' ?>">
    </div>
    <label for="keyword">Choose your own ending <span class="hint">(optional)</span></label>
    <div class="row ending">
      <span>pin.sg/</span>
      <input id="keyword" name="keyword" type="text" autocapitalize="off" autocomplete="off" spellcheck="false" maxlength="30" aria-describedby="keyword-hint" value="<?= isset( $result['error'] ) ? $e( $ending ) : '' ?>">
    </div>
    <p class="hint" id="keyword-hint">3 to 30 letters or numbers. Leave it blank for a random one.</p>
    <div class="g-recaptcha" data-sitekey="<?= $e( PINSG_RECAPTCHA_SITE_KEY ) ?>"></div>
    <button type="submit" class="go">Shorten link</button>
  </form>
  <script src="https://www.google.com/recaptcha/api.js" async defer></script>
<?php endif; ?>
  <p class="lost">If a pin.sg link brought you here, part of the address may be missing. Check it and try again.</p>
</main>
<footer>
  <p>If you find pin.sg handy, you can help keep it running.</p>
  <script type='text/javascript' src='https://storage.ko-fi.com/cdn/widget/Widget_2.js'></script><script type='text/javascript'>kofiwidget2.init('Support me on Ko-fi', '#72a4f2', 'X8X13OZCF');kofiwidget2.draw();</script>
  <noscript><a href="https://ko-fi.com/X8X13OZCF">Support me on Ko-fi</a></noscript>
  <p class="powered">Powered by <a href="https://yourls.org">YOURLS</a></p>
</footer>
</body>
</html>
