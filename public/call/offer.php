<?php declare(strict_types=1); header('Cache-Control: no-cache, must-revalidate');
$n = preg_replace('/[^\p{L}\p{M}\s\'.-]/u', '', (string)($_GET['n'] ?? ''));
$n = trim(mb_substr($n, 0, 40)); $n = $n !== '' ? htmlspecialchars($n, ENT_QUOTES) : 'Friend';
$SL = ["the-fool", "the-magician", "the-high-priestess", "the-empress", "the-emperor", "the-heirophant", "the-lovers", "the-chariot", "strength", "the-hermit", "wheel-of-fortune", "justice", "the-hanged-man", "death", "temperance", "the-devil", "the-tower", "the-star", "the-moon", "the-sun", "judgement", "the-world", "ace-of-wands", "two-of-wands", "three-of-wands", "four-of-wands", "five-of-wands", "six-of-wands", "seven-of-wands", "eight-of-wands", "nine-of-wands", "ten-of-wands", "page-of-wands", "knight-of-wands", "queen-of-wands", "king-of-wands", "ace-of-cups", "two-of-cups", "three-of-cups", "four-of-cups", "five-of-cups", "six-of-cups", "seven-of-cups", "eight-of-cups", "nine-of-cups", "ten-of-cups", "page-of-cups", "knight-of-cups", "queen-of-cups", "king-of-cups", "ace-of-swords", "two-of-swords", "three-of-swords", "four-of-swords", "five-of-swords", "six-of-swords", "seven-of-swords", "eight-of-swords", "nine-of-swords", "ten-of-swords", "page-of-swords", "knight-of-swords", "queen-of-swords", "king-of-swords", "ace-of-pentacles", "two-of-pentacles", "three-of-pentacles", "four-of-pentacles", "five-of-pentacles", "six-of-pentacles", "seven-of-pentacles", "eight-of-pentacles", "nine-of-pentacles", "ten-of-pentacles", "page-of-pentacles", "knight-of-pentacles", "queen-of-pentacles", "king-of-pentacles"]; $NM = ["The Fool", "The Magician", "The High Priestess", "The Empress", "The Emperor", "The Hierophant", "The Lovers", "The Chariot", "Strength", "The Hermit", "Wheel of Fortune", "Justice", "The Hanged Man", "Death", "Temperance", "The Devil", "The Tower", "The Star", "The Moon", "The Sun", "Judgement", "The World", "Ace of Wands", "Two of Wands", "Three of Wands", "Four of Wands", "Five of Wands", "Six of Wands", "Seven of Wands", "Eight of Wands", "Nine of Wands", "Ten of Wands", "Page of Wands", "Knight of Wands", "Queen of Wands", "King of Wands", "Ace of Cups", "Two of Cups", "Three of Cups", "Four of Cups", "Five of Cups", "Six of Cups", "Seven of Cups", "Eight of Cups", "Nine of Cups", "Ten of Cups", "Page of Cups", "Knight of Cups", "Queen of Cups", "King of Cups", "Ace of Swords", "Two of Swords", "Three of Swords", "Four of Swords", "Five of Swords", "Six of Swords", "Seven of Swords", "Eight of Swords", "Nine of Swords", "Ten of Swords", "Page of Swords", "Knight of Swords", "Queen of Swords", "King of Swords", "Ace of Pentacles", "Two of Pentacles", "Three of Pentacles", "Four of Pentacles", "Five of Pentacles", "Six of Pentacles", "Seven of Pentacles", "Eight of Pentacles", "Nine of Pentacles", "Ten of Pentacles", "Page of Pentacles", "Knight of Pentacles", "Queen of Pentacles", "King of Pentacles"];
$ids = array_slice(array_values(array_filter(array_map('intval', explode(',', (string)($_GET['c'] ?? ''))), function ($i) { return $i >= 1 && $i <= 78; })), 0, 3); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700&amp;family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&amp;family=Inter:wght@300;400;500;600;700&amp;display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/sales-v2-bundle.min.css?v=<?= (int)@filemtime(__DIR__ . '/../assets/sales-v2-bundle.min.css') ?>">
<style id="tsl-style">
.tslwrap{max-width:600px;margin:24px auto 0;text-align:left;}
.tsl{font-family:'Inter',system-ui,sans-serif;font-size:18px;line-height:1.65;color:#e9e2f2;margin-bottom:15px;}
.vsl-sub,.testi-body,.faq-a,.card-mirror p{font-size:18px !important;line-height:1.72 !important;}
.vip-list li,.vip-list li span,.price-note{font-size:18px !important;line-height:1.6 !important;}
.tslbold{color:#fff;font-weight:600;}
.pcard{color:#E8C97A;font-style:italic;font-weight:600;}
.pdate{color:#E8C97A;font-style:italic;}
.tslpull{font-family:'Cormorant Garamond',serif;font-style:italic;font-size:20px;color:#E8C97A;border-left:3px solid #C9A14A;padding:16px 22px;margin:26px 0;background:rgba(201,161,74,.08);border-radius:0 8px 8px 0;line-height:1.5;}
.tslbridge{text-align:center;font-family:'Cormorant Garamond',serif;font-style:italic;font-size:18px;color:#cbb88a;margin:8px 0 0;}
body{background:#0b0718 !important;}
/* before/after testimonial images */
.ba-wrap{position:relative;max-width:60%;border-radius:12px;overflow:hidden;margin:0 auto 18px;border:1px solid rgba(212,175,55,.2);line-height:0;}
.ba-img{width:100%;height:auto;display:block;}
.ba-wrap::after{content:"";position:absolute;top:8%;bottom:8%;left:50%;width:1px;background:linear-gradient(180deg,transparent,rgba(255,255,255,.35),transparent);transform:translateX(-.5px);}
.ba-label{position:absolute;top:12px;font-family:'Cinzel',sans-serif;font-size:10px;letter-spacing:.18em;text-transform:uppercase;padding:5px 12px;border-radius:20px;font-weight:600;z-index:2;}
.ba-before{left:12px;background:rgba(14,8,32,.62);color:#e9e4f5;border:1px solid rgba(255,255,255,.18);}
.ba-after{right:12px;background:rgba(212,175,55,.92);color:#231343;border:1px solid rgba(255,255,255,.25);}
.testi-attrib{display:flex;flex-direction:column;gap:3px;}
@media(min-width:700px){.ba-wrap{max-width:86%;}}
.dream-bg{filter:brightness(0.5) saturate(1.05) !important;}
.luna-hero{display:block;width:62%;max-width:320px;margin:6px auto 14px;border-radius:14px;border:1px solid rgba(212,175,55,.55);box-shadow:0 16px 44px rgba(0,0,0,.55);overflow:hidden;background:#160c34;}
.luna-cap{text-align:center;font-family:'Cormorant Garamond',serif;font-style:italic;font-size:18px;color:#cdb98c;letter-spacing:.02em;margin:0 0 24px;}
.vsl-headline{font-size:clamp(25px,6vw,36px) !important;line-height:1.07 !important;margin-bottom:14px !important;letter-spacing:0 !important;}
.vsl-headline em{font-size:0.93em;}
body,p,li,.tsl,.vsl-sub,.testi-body,.testi-name,.faq-q,.faq-a,.card-mirror p,.card-name-label,.vip-list,.vip-list li,.vip-list li span,.price-note,.luna-cap,.cta,.cta-trust-row,.cta-trust-row span,.topnotice,.topnotice strong,[style*="Cinzel"],[style*="Crimson"]{font-family:'Inter',system-ui,sans-serif !important;}
h1,h2,h3,h4,h5,.vsl-headline,.vsl-headline em,.tslpull{font-family:'Cormorant Garamond',Georgia,serif !important;}
.tsl,.vsl-sub,.testi-body,.faq-a,.vip-list li{letter-spacing:-0.003em;}
.tslfig{margin:30px 0;}
.tslmid{display:block;width:100%;border-radius:14px;border:1px solid rgba(212,175,55,.5);box-shadow:0 16px 44px rgba(0,0,0,.5);overflow:hidden;background:#160c34;}
.tslfigcap{text-align:center;font-family:'Cormorant Garamond',Georgia,serif;font-style:italic;font-size:18px;color:#cdb98c;letter-spacing:.02em;margin:10px 0 0;}

/* ============================================================
   THE GILDED SPREAD, MIRROR-CROWNED
   Drop-in redesign for the "These Are the Cards You Chose Today"
   section. Scoped with the .gs- prefix so it overrides the old
   .three-cards / .card-mirror tile look WITHOUT touching the JS
   injection contract (data-card-image / data-card-name / has-card / visible).
   ============================================================ */

.gs-subhead{
  text-align:center;
  max-width:560px;
  margin:0 auto 6px;
  color:var(--text);
}

/* opening divider under the subhead */
.gs-divider{
  display:flex;
  align-items:center;
  justify-content:center;
  gap:14px;
  max-width:300px;
  margin:16px auto 34px;
}
.gs-divider span{
  flex:1;
  height:1px;
  background:linear-gradient(90deg,transparent,#d4af3766,transparent);
}
.gs-divider i{
  color:var(--gold);
  font-style:normal;
  font-size:14px;
  opacity:.85;
}

/* the three-card spread row, with a warm altar light pool behind it */
.gs-spread{
  display:grid;
  grid-template-columns:repeat(3,1fr);
  gap:22px;
  margin:0 auto;
  max-width:760px;
  align-items:start;
  position:relative;
}
.gs-spread::before{
  content:"";
  position:absolute;
  left:50%;
  top:46%;
  transform:translate(-50%,-50%);
  width:84%;
  height:74%;
  pointer-events:none;
  z-index:0;
  border-radius:50%;
  background:radial-gradient(60% 60% at 50% 50%,rgba(212,175,55,.13),rgba(212,175,55,0) 70%);
  filter:blur(6px);
}

/* each hero frame (glass card matching the system) */
.gs-frame{
  position:relative;
  z-index:1;
  text-align:center;
  background:linear-gradient(180deg,#2d1b6980,#1e0d40d9);
  border:1px solid #d4af3759;
  border-radius:16px;
  padding:20px 16px 22px;
  -webkit-backdrop-filter:blur(4px);
  backdrop-filter:blur(4px);
}

/* the ornate themed mirror, shown INTACT as a crowning emblem */
.gs-emblem{
  width:88px;
  height:104px;
  margin:0 auto 4px;
  display:flex;
  align-items:flex-end;
  justify-content:center;
}
.gs-emblem img{
  width:100%;
  height:100%;
  object-fit:contain;
  display:block;
  filter:drop-shadow(0 5px 14px rgba(0,0,0,.45));
}
/* themed colored glow per area (rose / blue / gold) */
.gs-frame-love   .gs-emblem img{ filter:drop-shadow(0 5px 14px rgba(0,0,0,.45)) drop-shadow(0 0 12px rgba(224,138,154,.42)); }
.gs-frame-life   .gs-emblem img{ filter:drop-shadow(0 5px 14px rgba(0,0,0,.45)) drop-shadow(0 0 12px rgba(127,160,224,.42)); }
.gs-frame-wealth .gs-emblem img{ filter:drop-shadow(0 5px 14px rgba(0,0,0,.45)) drop-shadow(0 0 12px rgba(232,201,122,.50)); }

.gs-kicker{
  font-family:'Cinzel',serif;
  font-size:10px;
  letter-spacing:.26em;
  text-transform:uppercase;
  color:var(--gold);
  opacity:.85;
  margin-bottom:14px;
}

/* stage holds the framed card window */
.gs-stage{
  position:relative;
  max-width:200px;
  margin:0 auto 16px;
}
/* thin gold frame just outside the window edge */
.gs-stage::before{
  content:"";
  position:absolute;
  inset:-7px;
  border:1px solid #d4af3766;
  border-radius:13px;
  pointer-events:none;
  z-index:2;
}
/* themed glow color fed to the window box-shadow */
.gs-frame-love   .gs-stage{ --gs-glow:rgba(224,138,154,.30); }
.gs-frame-life   .gs-stage{ --gs-glow:rgba(127,160,224,.30); }
.gs-frame-wealth .gs-stage{ --gs-glow:rgba(232,201,122,.34); }

/* THE INJECTION TARGET. Stays a DIV + keeps .card-wireframe.
   Portrait ratio locked in BOTH states so nothing reflows. */
.gs-window{
  position:relative;
  aspect-ratio:1/1.6;
  width:100%;
  max-width:200px;
  margin:0 auto;
  display:flex;
  flex-direction:column;
  justify-content:center;
  align-items:center;
  border:2px dashed #d4af3766;
  border-radius:9px;
  background-color:#ffffff08;
  background-position:50% 50%;
  background-size:cover;
  background-repeat:no-repeat;
  color:#d4af378c;
  overflow:hidden;
  box-shadow:inset 0 0 24px #1e0d4080, 0 0 26px var(--gs-glow,transparent);
}

/* faint numeral watermark behind the empty placeholder */
.gs-numeral{
  position:absolute;
  inset:0;
  display:flex;
  align-items:center;
  justify-content:center;
  font-family:'Cinzel',serif;
  font-size:88px;
  font-weight:700;
  color:#d4af3712;
  z-index:0;
  pointer-events:none;
  line-height:1;
  user-select:none;
}

/* FILLED STATE. JS adds .has-card after setting the inline
   background-image; we only restyle border / shadow, never the
   background shorthand, so the injected card survives at cover. */
.gs-window.has-card,
.card-wireframe.gs-window.has-card{
  border:1px solid #d4af37;
  background-color:transparent;
  box-shadow:0 8px 26px #00000059, 0 0 0 1px #d4af3733, 0 0 30px var(--gs-glow,transparent);
}
.gs-window.has-card .gs-numeral{ display:none; }
.gs-window.has-card .wf-content,
.card-wireframe.gs-window.has-card .wf-content{ display:none; }

/* EMPTY-STATE placeholder content */
.gs-window .wf-content{
  position:relative;
  z-index:1;
  text-align:center;
  line-height:1.3;
}
.gs-window .wf-icon{
  font-size:30px;
  color:#d4af3773;
  margin-bottom:7px;
  line-height:1;
}
.gs-window .wf-label{
  font-family:'Cinzel',serif;
  font-size:9px;
  letter-spacing:.22em;
  text-transform:uppercase;
  color:#d4af378c;
}

/* alive gold sheen on the EMPTY placeholder only (killed once filled) */
.gs-window::after{
  content:"";
  position:absolute;
  inset:0;
  z-index:1;
  pointer-events:none;
  border-radius:9px;
  opacity:0;
  background:linear-gradient(115deg,transparent 38%,rgba(232,201,122,.22) 50%,transparent 62%);
  background-size:220% 100%;
}
.gs-window.has-card::after{ display:none; }

/* labels under each frame */
.gs-area{
  font-family:'Cinzel',serif;
  font-size:13px;
  letter-spacing:.2em;
  text-transform:uppercase;
  color:var(--gold);
  margin-bottom:4px;
}
/* drawn card NAME. Forced to Cormorant to beat the global Inter
   override; stays hidden until JS adds .visible (display untouched). */
.gs-cardname{
  font-family:'Cormorant Garamond',serif !important;
  font-style:italic;
  font-size:18px;
  line-height:1.25;
  color:var(--gold-light);
  margin:0 0 10px;
}
.gs-cardname.visible{
  display:block;
  animation:gsNameIn .6s ease both;
}
@keyframes gsNameIn{
  from{ opacity:0; transform:translateY(4px); }
  to{ opacity:1; transform:translateY(0); }
}
.gs-frame p{
  margin:0;
  font-size:15px;
  line-height:1.55;
  color:var(--text);
}

/* connector: the trio resolves down into the Wealth Block */
.gs-connector{
  display:flex;
  flex-direction:column;
  align-items:center;
  gap:8px;
  margin:34px auto 0;
}
.gs-connector-line{
  width:1px;
  height:34px;
  background:linear-gradient(180deg,transparent,#d4af3799);
}
.gs-connector-label{
  font-family:'Cinzel',serif;
  font-size:12px;
  font-weight:500;
  letter-spacing:.16em;
  text-transform:uppercase;
  color:var(--gold);
  opacity:1;
}
.gs-connector-arrow{
  color:var(--gold);
  font-size:18px;
  line-height:.6;
  opacity:.85;
}

/* featured Wealth Block payoff panel */
.gs-featured{
  display:flex;
  align-items:center;
  gap:24px;
  max-width:620px;
  margin:18px auto 0;
  padding:26px 30px;
  text-align:left;
  border:1px solid var(--gold-light);
  border-radius:16px;
  background:linear-gradient(180deg,#2d1b69,#1e0d40);
  box-shadow:0 8px 32px #d4af3733, inset 0 0 40px #d4af370d;
}
.gs-featured-emblem{
  flex-shrink:0;
  width:104px;
  height:120px;
  display:flex;
  align-items:center;
  justify-content:center;
}
.gs-featured-emblem img{
  width:100%;
  height:100%;
  object-fit:contain;
  display:block;
  filter:drop-shadow(0 6px 18px rgba(0,0,0,.55)) drop-shadow(0 0 14px rgba(212,175,55,.20));
}
.gs-featured-body h4{
  font-family:'Cinzel',serif;
  font-size:14px;
  letter-spacing:.16em;
  text-transform:uppercase;
  color:var(--gold-light);
  line-height:1.5;
  margin:0 0 10px;
}
.gs-featured-body p{
  margin:0;
  font-size:15px;
  line-height:1.6;
  color:var(--text);
}

/* alive empty-state sheen, only when motion is allowed */
@media (prefers-reduced-motion:no-preference){
  .gs-window:not(.has-card)::after{
    animation:gsSheen 5.5s ease-in-out infinite;
  }
  @keyframes gsSheen{
    0%{ opacity:0; background-position:160% 0; }
    18%{ opacity:.5; }
    40%{ opacity:0; background-position:-60% 0; }
    100%{ opacity:0; background-position:-60% 0; }
  }
}

/* ---------- mobile: premium single-column stack ---------- */
@media (max-width:720px){
  .gs-spread{
    grid-template-columns:1fr;
    gap:30px;
    max-width:340px;
  }
  .gs-spread::before{ display:none; }
  .gs-stage{ max-width:150px; }
  .gs-window{ max-width:150px; }
  .gs-cardname{ font-size:18px; }
  .gs-featured{
    flex-direction:column;
    text-align:center;
    gap:16px;
    padding:26px 22px;
  }
  .gs-featured-body h4{ letter-spacing:.14em; }
}

/* ---------- small phones ---------- */
@media (max-width:400px){
  .gs-spread{ max-width:300px; }
  .gs-emblem{ width:78px; height:92px; }
}

/* ---------- respect reduced motion ---------- */
@media (prefers-reduced-motion:reduce){
  .gs-cardname.visible{ animation:none; }
  .gs-window:not(.has-card)::after{ animation:none; opacity:0; }
}
</style>
<style>html,body{overflow:hidden;min-height:0!important}main{padding-top:24px}.smr-spread{text-align:center;padding:4px 16px 18px}.smr-sp-h{font:600 15px/1 Cinzel,serif;letter-spacing:.14em;text-transform:uppercase;color:#D4AF37;margin:0 0 14px}.smr-sp-row{display:flex;justify-content:center;gap:14px}.smr-sp-row figure{margin:0;width:96px}.smr-sp-row img{width:96px;border-radius:8px;box-shadow:0 6px 22px #0006;display:block}.smr-sp-row figcaption{font:500 13px/1.3 'Cormorant Garamond',serif;margin-top:8px}.smr-sp-row b{display:block;font:600 11px/1.4 Cinzel,serif;letter-spacing:.12em;text-transform:uppercase;color:#D4AF37}</style>
</head>
<body>
<main id="main-content">
<?php if (count($ids) === 3): ?><section class="smr-spread"><p class="smr-sp-h">Your Spread</p><div class="smr-sp-row"><?php foreach ($ids as $k => $i): ?><figure><img src="../cards/<?= sprintf('%02d-%s.png', $i, $SL[$i - 1]) ?>" alt="<?= htmlspecialchars($NM[$i - 1], ENT_QUOTES) ?>"><figcaption><b><?= ['Love', 'Life', 'Wealth'][$k] ?></b><?= htmlspecialchars($NM[$i - 1], ENT_QUOTES) ?></figcaption></figure><?php endforeach; ?></div></section><?php endif; ?>
<section class="section">
  <div class="wrap">
    <div class="vip-box">
      <h2>Inside Your <em>Soul Mirror Reading</em></h2>
      <img src="https://soulmirrorreading.com/frontend/images/sales/soul-mirror-reading.webp" alt="Soul Mirror Reading" class="vip-mockup">
      <div class="vip-valued">Valued at <span class="amount">$197</span></div>
      <ul class="vip-list">
        <li><span><strong>Your Wealth Block Identified.</strong> The one core belief running Love, Life, and Wealth at the same time.</span></li>
        <li><span><strong>Love Mirror Deep-Dive.</strong> What your Love card means in context of all three cards.</span></li>
        <li><span><strong>Life Mirror Deep-Dive.</strong> Where your energy is leaking and what it would take to shift it.</span></li>
        <li><span><strong>Wealth Mirror Deep-Dive.</strong> The inherited story about deserving that has been setting your ceiling.</span></li>
        <li><span><strong>Mirror Block Clearing Practice.</strong> Seven questions, ten minutes, designed to begin the release.</span></li>
        <li><span><strong>Reversed Card Companion.</strong> Nuanced interpretation if any of your cards appeared reversed.</span></li>
        <li><span><strong>90-Day Mirror Check-In Prompts.</strong> Twelve weekly questions to keep the clarity working.</span></li>
      </ul>

      <!-- CTA inside the VIP box -->
      <div style="text-align:center; margin-top:32px;">
        <a href="#buy" class="cta">Reveal My Wealth Block &rarr;</a>
        <div class="cta-trust-row" style="margin-top:14px;">
          <span>&#128274; Secure Checkout</span>
          <span>&#9889; Delivered in 12-24 Hrs</span>
          <span>&#127769; 90-Day Guarantee</span>
        </div>
      </div>
    </div>
  </div>
</section>
<section class="section">
  <div class="wrap">
    <h2>What 4,800 Readings <em>Have Looked Like</em></h2>

    <div class="testi-card">
      <div class="ba-wrap">
        <picture><source type="image/webp" srcset="/frontend/images/sales/testimonial-diane-ba.webp"><img class="ba-img" src="/frontend/images/sales/testimonial-diane-ba.jpg" alt="Diane R. before and after her Soul Mirror Reading" width="1000" height="1000" decoding="async"></picture>
        <span class="ba-label ba-before">Before</span>
        <span class="ba-label ba-after">After</span>
      </div>
      <div class="testi-stars">&#9733; &#9733; &#9733; &#9733; &#9733;</div>
      <p class="testi-body">"Money came in and slipped straight back out, every time. Seeing the block written plainly made it click. I finally asked for the raise I had been avoiding, about $300 more a month, and this time I actually kept it."</p>
      <div class="testi-attrib">
        <span class="testi-name">Diane R.</span>
        <span class="testi-meta">51 &middot; Ohio, US</span>
      </div>
    </div>

    <div class="testi-card">
      <div class="ba-wrap">
        <picture><source type="image/webp" srcset="/frontend/images/sales/testimonial-james-ba.webp"><img class="ba-img" src="/frontend/images/sales/testimonial-james-ba.jpg" alt="James H. before and after his Soul Mirror Reading" width="1000" height="1000" decoding="async"></picture>
        <span class="ba-label ba-before">Before</span>
        <span class="ba-label ba-after">After</span>
      </div>
      <div class="testi-stars">&#9733; &#9733; &#9733; &#9733; &#9733;</div>
      <p class="testi-body">"I kept sabotaging my own good months without seeing it. The reading showed me the pattern underneath. I stopped, and I just had my steadiest quarter in years, one that did not disappear the way they always used to."</p>
      <div class="testi-attrib">
        <span class="testi-name">James H.</span>
        <span class="testi-meta">47 &middot; Manchester, UK</span>
      </div>
    </div>

    <div class="testi-card">
      <div class="ba-wrap">
        <picture><source type="image/webp" srcset="/frontend/images/sales/testimonial-carolyn-ba.webp"><img class="ba-img" src="/frontend/images/sales/testimonial-carolyn-ba.jpg" alt="Carolyn M. before and after her Soul Mirror Reading" width="1000" height="1000" decoding="async"></picture>
        <span class="ba-label ba-before">Before</span>
        <span class="ba-label ba-after">After</span>
      </div>
      <div class="testi-stars">&#9733; &#9733; &#9733; &#9733; &#9733;</div>
      <p class="testi-body">"I used to say no to money without realizing I was doing it. Once the block was named, I stopped. Nothing dramatic, just a few hundred more each month that finally stays instead of slipping away."</p>
      <div class="testi-attrib">
        <span class="testi-name">Carolyn M.</span>
        <span class="testi-meta">39 &middot; Queensland, AU</span>
      </div>
    </div>
    <p style="text-align:center; max-width:580px; margin:22px auto 0; font-size:11.5px; color:rgba(255,255,255,0.45); font-style:italic; line-height:1.6;">Individual results vary and are not typical. Images are dramatizations. A Soul Mirror Reading is for insight and self-reflection. It is not financial advice and does not guarantee income or any specific outcome.</p>

    <!-- CTA after testimonials cluster -->
    <div style="text-align:center; margin-top:40px;">
      <a href="#buy" class="cta">Reveal My Wealth Block &rarr;</a>
      <div class="cta-trust-row" style="margin-top:16px;">
        <span>&#128274; Secure Checkout</span>
        <span>&#9889; Delivered in 12-24 Hrs</span>
        <span>&#127769; 90-Day Guarantee</span>
      </div>
    </div>
  </div>
</section>
<section class="section" style="position:relative;">
  <div class="wrap">
    <h2>4 Bonuses Included <em>Free</em></h2>
    <p style="text-align:center; max-width:520px; margin:0 auto 8px;">Available only on this page, when you claim your Soul Mirror Reading now.</p>

    <div class="bonus-grid">
      <div class="bonus-card-compact">
        <span class="free-badge">FREE</span>
        <img src="https://soulmirrorreading.com/frontend/images/sales/mirror-block-companion-guide.webp" alt="Companion Guide">
        <div class="bonus-num">Bonus 1</div>
        <h4>Mirror Block Companion Guide</h4>
        <div class="value">Valued at $67</div>
      </div>
      <div class="bonus-card-compact">
        <span class="free-badge">FREE</span>
        <img src="https://soulmirrorreading.com/frontend/images/sales/21-days-shift-tracker.webp" alt="Shift Tracker">
        <div class="bonus-num">Bonus 2</div>
        <h4>21-Day Shift Tracker</h4>
        <div class="value">Valued at $47</div>
      </div>
      <div class="bonus-card-compact">
        <span class="free-badge">FREE</span>
        <img src="https://soulmirrorreading.com/frontend/images/sales/root-cause-reading-guide.webp" alt="Root Cause Guide">
        <div class="bonus-num">Bonus 3</div>
        <h4>Root Cause Reading Guide</h4>
        <div class="value">Valued at $47</div>
      </div>
      <div class="bonus-card-compact">
        <span class="free-badge">FREE</span>
        <img src="https://soulmirrorreading.com/frontend/images/sales/mirror-clarity-meditation.webp" alt="Clarity Meditation">
        <div class="bonus-num">Bonus 4</div>
        <h4>Mirror Clarity Meditation</h4>
        <div class="value">Valued at $37</div>
      </div>
    </div>

    <div class="bonus-total">
      <div class="label">Total Bonus Value</div>
      <div class="amount">$198 Yours Free Today</div>
    </div>
  </div>
</section>
<section style="padding: 0 24px 60px;">
  <div class="final-cta">
    <h2><span class="firstname"><?= $n ?></span>, Your Cards Are Drawn.<br><em>Your Wealth Block Is Waiting to Be Cleared.</em></h2>
    

<p style="max-width:560px; margin:18px auto 24px; color:rgba(255,255,255,0.85);">The pattern is already there. It has been running quietly for years, draining your wealth, your love, and your sense of purpose. The only question is whether you let another year pass without seeing it clearly.</p>



    <div style="margin:28px auto 12px;">
      <img src="https://soulmirrorreading.com/frontend/images/sales/bundle-product-image.webp" alt="Soul Mirror Reading complete bundle" style="max-width:420px; width:100%; height:auto; filter: drop-shadow(0 20px 40px rgba(0,0,0,0.4));">
    </div>

    <div style="margin:24px 0;">
      <div style="font-family:'Cinzel',sans-serif; font-size:11px; letter-spacing:0.22em; color:var(--gold); text-transform:uppercase; margin-bottom:6px;">Total Value $395 &middot; Today</div>
      <div style="font-family:'Cormorant Garamond',serif; font-size:48px; color:var(--gold-light); font-weight:600;">$37</div>
    </div>

    <a href="#buy" class="cta">Reveal My Wealth Block &rarr;</a>
    <p style="margin-top:18px; font-size:13px; color:rgba(255,255,255,0.6);">One-time $37. No subscription, no rebill, ever. 90-day full refund. Secure checkout.</p>
  </div>
</section>
</main>
<script>
document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('a.cta');if(!a)return;e.preventDefault();if(parent===window){location.href='https://rebornf.pay.clickbank.net/?cbitems=smr-call-1&template=order-4&cbfid=63520&exitoffer=exit-3&vtid=call-offer';return}parent.postMessage({smr:'buy'},location.origin)});
function h(){parent.postMessage({smr:'h',h:Math.ceil((function(m){return m.offsetTop+m.offsetHeight})(document.getElementById('main-content')))},location.origin)}
new ResizeObserver(h).observe(document.body);window.addEventListener('load',h);document.querySelectorAll('img').forEach(function(i){i.addEventListener('load',h)});h();
</script>
</body>
</html>
