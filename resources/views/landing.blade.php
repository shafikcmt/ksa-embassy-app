<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
@php
  $seoTitle = 'VisaDeskPro — KSA Visa & Embassy File Management Software';
  $seoDesc  = 'Manage HR records, KSA embassy lists, MOFA, medical, visa stamping, BMET, invoices and agent accounts in one secure dashboard. Print-ready A4 PDFs for manpower agencies.';
  $seoImage = asset('images/og-cover.jpg');
  $seoUrl   = url('/');
@endphp
<title>{{ $seoTitle }}</title>
<meta name="description" content="{{ $seoDesc }}">
<meta name="keywords" content="KSA visa software, embassy list, MOFA, visa stamping, BMET clearance, manpower agency software, recruiting agency ERP, Saudi visa processing, agent khata, invoice, Bangladesh">
<meta name="robots" content="index,follow,max-image-preview:large">
<meta name="theme-color" content="#15497E">
<link rel="canonical" href="{{ $seoUrl }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="VisaDeskPro">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDesc }}">
<meta property="og:url" content="{{ $seoUrl }}">
<meta property="og:image" content="{{ $seoImage }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="VisaDeskPro — visa and embassy file management for Saudi recruiting agencies">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDesc }}">
<meta name="twitter:image" content="{{ $seoImage }}">
<script type="application/ld+json">{!! json_encode([
  '@context' => 'https://schema.org',
  '@graph' => [
    ['@type' => 'Organization', 'name' => 'VisaDeskPro', 'url' => $seoUrl, 'logo' => asset('favicon.ico')],
    ['@type' => 'WebSite', 'name' => 'VisaDeskPro', 'url' => $seoUrl],
    ['@type' => 'SoftwareApplication', 'name' => 'VisaDeskPro', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web',
     'description' => $seoDesc, 'url' => $seoUrl, 'inLanguage' => 'en',
     'featureList' => ['HR record management', 'KSA embassy list', 'MOFA and medical tracking', 'Visa stamping', 'Invoices and payment vouchers', 'Agent khata', 'Print-ready A4 PDF']],
  ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=bricolage-grotesque:600,700,800|inter:400,500,600,700|noto-sans-bengali:400,500,600&display=swap" rel="stylesheet" />
<style>
  :root{--night:#0a2342;--navy:#15497e;--emerald:#0e9f6e;--emerald-d:#0b7d57;--amber:#f2a93b;--mist:#eef4fa;--ink:#0c1b30;--slate:#47566b;--line:#d9e3ee}
  *{box-sizing:border-box;margin:0;padding:0}
  html{scroll-behavior:smooth}
  section[id],div[id]{scroll-margin-top:80px}
  body{font-family:'Inter','Noto Sans Bengali',system-ui,sans-serif;color:var(--ink);background:#fff;line-height:1.6;-webkit-font-smoothing:antialiased;overflow-x:hidden}
  h1,h2,h3{font-family:'Bricolage Grotesque','Inter','Noto Sans Bengali',sans-serif;line-height:1.12;letter-spacing:-.015em;text-wrap:balance}
  a{color:inherit;text-decoration:none}
  img,svg{display:block;max-width:100%}
  :focus-visible{outline:3px solid var(--amber);outline-offset:3px}
  .wrap{width:100%;max-width:1220px;margin:0 auto;padding:0 24px}
  .btn{white-space:nowrap;display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:44px;padding:0 20px;border-radius:10px;font-weight:600;font-size:15px;border:1.5px solid transparent;transition:background-color .15s,border-color .15s}
  .btn-lg{min-height:54px;padding:0 28px;font-size:16px}
  .btn-go{background:var(--emerald);color:#fff}.btn-go:hover{background:var(--emerald-d)}
  .btn-line{border-color:var(--line);color:var(--ink)}.btn-line:hover{border-color:var(--navy)}
  .btn-white{background:#fff;color:var(--night)}.btn-white:hover{background:var(--mist)}
  .btn-ghost-dark{border-color:rgba(255,255,255,.35);color:#fff}.btn-ghost-dark:hover{border-color:#fff}

  .nav{position:sticky;top:0;z-index:50;background:#fff;border-bottom:1px solid var(--line)}
  .nav-in{display:flex;align-items:center;justify-content:space-between;height:72px;gap:20px}
  .brand{display:flex;align-items:center;gap:10px;font:800 21px 'Bricolage Grotesque',sans-serif}
  .brand .logo{display:grid;place-items:center;width:36px;height:36px;border-radius:9px;background:var(--navy);color:#fff}
  .brand em{font-style:normal;color:var(--emerald)}
  .nav-links{display:flex;gap:28px;font-size:15px;font-weight:500;color:var(--slate)}
  .nav-links a:hover{color:var(--navy)}
  .nav-cta{display:flex;gap:10px}
  .menu{display:none;position:relative}
  .menu summary{list-style:none;cursor:pointer;min-height:44px;display:flex;align-items:center;padding:0 14px;border:1.5px solid var(--line);border-radius:10px;font-weight:600}
  .menu summary::-webkit-details-marker{display:none}
  .menu nav{position:absolute;right:0;top:52px;width:240px;background:#fff;border:1px solid var(--line);border-radius:12px;padding:10px;display:flex;flex-direction:column;box-shadow:0 20px 40px -20px rgba(10,35,66,.35)}
  .menu nav a{padding:11px 10px;font-weight:500}

  /* hero */
  .hero{position:relative;background:var(--night);color:#fff;padding:112px 0 140px;overflow:hidden}
  .route{position:absolute;left:0;top:0;width:100%;height:112px;pointer-events:none}
  .route text{font:600 15px 'Inter',sans-serif;fill:#b9cbe2}
  .route .still{display:none}
  .hero-grid{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(0,1fr);gap:48px;align-items:center;position:relative}
  .hero h1{font-size:clamp(36px,4.6vw,64px);font-weight:800;line-height:1.08}
  .hero h1 .grad{color:var(--amber)}
  .hero .lead{margin-top:22px;font-size:18px;color:#c9d8ec;max-width:40ch}
  .cta-row{display:flex;flex-wrap:wrap;align-items:center;gap:14px 20px;margin-top:32px}
  .btn-hero{min-height:48px;padding:0 30px;border-radius:999px;font-size:16px}
  .free{font-size:14px;color:#c9d8ec}
  .hero-papers{position:relative;width:100%;max-width:500px;margin:0 auto;aspect-ratio:1/.98}
  .hero-papers img{position:absolute;width:62%;height:auto;background:#fff;border-radius:8px;box-shadow:0 36px 60px -26px rgba(0,0,0,.7)}
  .hero-papers img:nth-child(1){left:3%;top:2%;transform:rotate(-8deg);animation:fan-l .9s ease-out both}
  .hero-papers img:nth-child(2){right:3%;top:8%;transform:rotate(5deg);animation:fan-r .9s ease-out both}
  @keyframes fan-l{from{transform:translateX(24%) rotate(0)}}
  @keyframes fan-r{from{transform:translateX(-24%) rotate(0)}}
  .screen{border-radius:14px;overflow:hidden;background:#fff;border:1px solid rgba(255,255,255,.16);box-shadow:0 40px 80px -30px rgba(0,0,0,.6)}
  .screen img{width:100%;height:auto}

  /* passenger stages */
  .stages{position:relative;margin-top:-86px}
  .rail{display:grid;grid-template-columns:repeat(5,1fr);background:#fff;border:1px solid var(--line);border-radius:18px;box-shadow:0 30px 60px -36px rgba(10,35,66,.45);padding:30px 14px}
  .stop{position:relative;padding:0 16px;text-align:center}
  .stop i{position:relative;z-index:1;display:grid;place-items:center;width:52px;height:52px;margin:0 auto 14px;border-radius:50%;background:var(--mist);border:2px solid var(--navy);color:var(--navy)}
  .stop:not(:last-child)::after{content:"";position:absolute;top:25px;left:calc(50% + 32px);width:calc(100% - 64px);border-top:2px dashed #9db4d0}
  .stop h3{font-size:18px}.stop p{font-size:14px;color:var(--slate);margin-top:6px}

  .block{padding:104px 0 0}
  .head{max-width:640px;margin-bottom:44px}
  .head h2{font-size:clamp(30px,3.2vw,44px);font-weight:800}
  .head p{margin-top:14px;font-size:17px;color:var(--slate)}

  /* the sky behind the page */
  .sky{position:fixed;inset:0;z-index:0;overflow:hidden;pointer-events:none}
  .sky svg{width:100%;height:100%;max-width:none}
  .sky .way{fill:none;stroke:#5b83b8;stroke-width:1.5;stroke-linecap:round;stroke-dasharray:2 10;opacity:.45}
  .sky .jet{fill:var(--navy);opacity:.45}
  .beam{position:absolute;width:560px;height:560px;border-radius:50%;background:radial-gradient(closest-side,rgba(242,169,59,.22),transparent)}
  .beam.one{left:-220px;top:-80px}
  .beam.two{right:-240px;bottom:-60px;background:radial-gradient(closest-side,rgba(14,159,110,.2),transparent)}
  /* where the browser supports it, scrolling carries the two lights across the screen */
  @supports (animation-timeline:scroll()){
    .beam.one{animation:sweep-r linear both;animation-timeline:scroll(root)}
    .beam.two{animation:sweep-l linear both;animation-timeline:scroll(root)}
  }
  @keyframes sweep-r{0%{transform:translate(0,0)}25%{transform:translate(75vw,30vh)}50%{transform:translate(10vw,55vh)}75%{transform:translate(70vw,15vh)}100%{transform:translate(20vw,45vh)}}
  @keyframes sweep-l{0%{transform:translate(0,0)}25%{transform:translate(-70vw,-40vh)}50%{transform:translate(-5vw,-65vh)}75%{transform:translate(-75vw,-20vh)}100%{transform:translate(-25vw,-50vh)}}
  main,.trust,footer{position:relative;z-index:1}
  .quick{padding:64px 0 0}
  .quick h2{font-size:24px;margin-bottom:16px}
  .build{margin-top:104px;background:rgba(10,35,66,.93);color:#fff;padding:96px 0}
  .build .head p{color:#c9d8ec}
  .offers{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;margin-bottom:36px}
  .offer{border:1px solid rgba(255,255,255,.14);border-radius:18px;padding:26px;transition:transform .2s,border-color .2s}
  .offer:hover{transform:translateY(-4px);border-color:var(--amber)}
  .offer i{display:block;color:var(--amber);margin-bottom:16px}
  .offer h3{font-size:20px}.offer p{margin-top:6px;font-size:15px;color:#c9d8ec}
  .faq{max-width:868px}.faq h2{font-size:30px;margin-bottom:20px}
  .faq summary{cursor:pointer;font-weight:600}
    .faq details{border-top:1px solid var(--line);padding:16px 0}.faq details p{margin-top:8px;color:var(--slate)}

  /* feature cards */
  .bento{display:grid;grid-template-columns:repeat(12,1fr);gap:20px}
  .card{border-radius:18px;background:var(--mist);overflow:hidden;display:flex;flex-direction:column}
  .card .txt{padding:28px 30px}
  .card h3{font-size:24px}.card p{margin-top:8px;color:var(--slate);max-width:52ch}
  .card .pic{margin:auto 0 0 30px;border-radius:12px 0 0 0;overflow:hidden;border:1px solid var(--line);border-right:0;border-bottom:0;background:#fff}
  .card .pic img{width:100%;height:100%;object-fit:cover;object-position:right top}
  .c8{grid-column:span 8}.c4{grid-column:span 4}.c6{grid-column:span 6}
  .c12{grid-column:span 12;flex-direction:row;align-items:center}.c12 .txt{flex:0 0 34%}.c12 .pic{flex:1;min-width:0}.card.c12 .pic img{height:auto}
  .card.dark{background:var(--navy);color:#fff}.card.dark p{color:#d5e3f5}
  .stack{position:relative;height:400px;margin-top:auto}
  .stack img{position:absolute;width:60%;height:auto;background:#fff;border-radius:4px;box-shadow:0 18px 36px -14px rgba(0,0,0,.55)}
  .stack img:nth-child(1){left:6%;top:34px;transform:rotate(-7deg)}
  .stack img:nth-child(2){right:4%;top:14px;transform:rotate(5deg)}
  .more{display:grid;grid-template-columns:repeat(4,1fr);gap:20px;margin-top:20px}
  .mini{border:1px solid var(--line);border-radius:14px;padding:22px}
  .mini svg{color:var(--emerald);margin-bottom:14px}
  .mini h3{font-size:18px}.mini p{font-size:14px;color:var(--slate);margin-top:6px}

  /* documents */
  .docs-band{background:rgba(238,244,250,.72);margin-top:104px;padding:96px 0}
  .papers{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:36px;max-width:980px;margin:0 auto}
  .paper img{width:100%;height:auto;background:#fff;border:1px solid var(--line);box-shadow:0 24px 40px -28px rgba(10,35,66,.55);transition:transform .2s}
  .paper a:hover img,.paper a:focus-visible img{transform:translateY(-6px)}
  .paper h3{font-size:18px;margin-top:18px}.paper p{font-size:14px;color:var(--slate);margin-top:4px}
  .note{margin-top:28px;font-size:13px;color:var(--slate)}

  /* start */
  .start{display:grid;grid-template-columns:1.25fr 1fr;gap:56px;align-items:start}
  .steps{list-style:none;counter-reset:s}
  .steps li{counter-increment:s;display:grid;grid-template-columns:52px 1fr;gap:18px;padding:22px 0;border-top:1px solid var(--line)}
  .steps li::before{content:counter(s);font:800 34px 'Bricolage Grotesque',sans-serif;color:var(--emerald);line-height:1}
  .steps h3{font-size:20px}.steps p{color:var(--slate);margin-top:4px}
  .price{background:var(--night);color:#fff;border-radius:20px;padding:40px}
  .price .big{font:800 64px/1 'Bricolage Grotesque',sans-serif}
  .price ul{list-style:none;margin:24px 0 28px}.price li{padding:9px 0 9px 30px;position:relative;color:#d5e3f5}
  .price li::before{content:"";position:absolute;left:4px;top:15px;width:12px;height:6px;border-left:2.5px solid var(--amber);border-bottom:2.5px solid var(--amber);transform:rotate(-45deg)}
  .price .btn{width:100%}

  /* faq + links */
  .links{display:flex;flex-wrap:wrap;gap:10px}
  .links a{background:#fff;border:1px solid var(--line);border-radius:999px;padding:9px 16px;font-size:14px;font-weight:500}
  .links a:hover{border-color:var(--navy);color:var(--navy)}

  .closing{position:relative;margin-top:104px;background:var(--navy);color:#fff;text-align:center;padding:80px 0 150px;overflow:hidden}
  .closing h2{font-size:clamp(30px,3.4vw,46px)}
  .closing .cta-row{justify-content:center;position:relative;z-index:1}
  .closing p{margin-top:14px;color:#d5e3f5}
  .closing .scene{position:absolute;inset:auto 0 0;height:190px;opacity:.55}.closing .scene svg{width:100%;height:100%}

  .trust{border-bottom:1px solid var(--line);padding:40px 0;text-align:center}
  .trust-grid{display:flex;justify-content:space-around;flex-wrap:wrap;gap:24px}
  .trust b{display:block;font:800 32px 'Bricolage Grotesque',sans-serif;color:var(--navy)}.trust small{color:var(--slate)}

  footer{padding:64px 0 32px}
  .foot{display:grid;grid-template-columns:2fr 1fr 1fr 1.3fr;gap:32px}
  .foot p{margin-top:14px;color:var(--slate);max-width:36ch;font-size:14px}
  .foot h4{font-size:15px;margin-bottom:12px}
  .foot .col a,.foot .col span{display:block;font-size:14px;color:var(--slate);padding:5px 0;overflow-wrap:anywhere}
  .foot .col a:hover{color:var(--navy)}
  .foot-end{display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;border-top:1px solid var(--line);margin-top:40px;padding-top:24px;font-size:13px;color:var(--slate)}
  .foot-end a{color:var(--navy);font-weight:600}
  .wa{position:fixed;right:20px;bottom:20px;z-index:60;display:grid;place-items:center;width:56px;height:56px;border-radius:50%;background:#25d366;color:#fff;box-shadow:0 10px 24px -8px rgba(0,0,0,.4)}
  .wa svg{width:28px;height:28px}

  @media(max-width:1080px){
    .nav-links{display:none}.menu{display:block}
    .hero-grid,.start{grid-template-columns:1fr}
    .c8,.c4,.c6{grid-column:span 12}.c12{flex-direction:column;align-items:stretch}.c12 .txt{flex:none}
    .more{grid-template-columns:repeat(2,1fr)}
    .offers{grid-template-columns:1fr}
    .papers{grid-template-columns:repeat(2,1fr)}
    .foot{grid-template-columns:1fr 1fr}
  }
  @media(max-width:720px){
    .wrap{padding:0 18px}
    .nav-cta .btn-line{display:none}.nav-in{gap:10px}.brand{font-size:18px}.nav-cta .btn{padding:0 14px}
    .hero{padding:70px 0 130px}.route{height:56px}.route text{display:none}
    .rail{grid-template-columns:1fr;padding:22px 18px;gap:18px}
    .stop{display:grid;grid-template-columns:52px 1fr;column-gap:14px;text-align:left;padding:0}
    .stop i{grid-row:span 2;margin:0}
    .stop::after{display:none}
    .beam{width:360px;height:360px}.quick{padding-top:44px}.build{margin-top:56px;padding:64px 0}
    .block{padding-top:72px}.docs-band{margin-top:72px;padding:64px 0}.closing{margin-top:72px}
    .card .pic{margin-left:20px;height:210px}.card .txt{padding:24px 22px}
    .more{grid-template-columns:1fr}
    .papers{gap:16px}
    .price{padding:28px 22px}
    .foot{grid-template-columns:1fr}
  }
  @media(prefers-reduced-motion:reduce){
    html{scroll-behavior:auto}
    .route .moving,.sky .moving{display:none}.route .still{display:block}
    .beam{animation:none}
    .offer{transition:none}
    .paper img{transition:none}
    .hero-papers img{animation:none!important}
  }
</style>
@vite(['resources/js/landing.js'])
@include('partials.meta-pixel')
</head>
<body>

@php
  $dashUrl = url('/dashboard');
  $site = \App\Support\SiteSettings::all();
  $waUrl = \App\Support\SiteSettings::whatsappUrl();
  $fbUrl = \App\Support\SiteSettings::url('site_facebook_url');
  $devUrl = \App\Support\SiteSettings::url('site_dev_url');
  $ytUrl = \App\Support\SiteSettings::url('site_youtube_url');
  $heroTitle = e($site['site_hero_title']);
  $hl = e($site['site_hero_highlight']);
  if ($hl !== '' && str_contains($heroTitle, $hl)) { $heroTitle = str_replace($hl, '<span class="grad">'.$hl.'</span>', $heroTitle); }
  $canRegister = Route::has('register');
  $waIcon = '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M20.5 3.5A11.8 11.8 0 0 0 12 0C5.4 0 .1 5.3.1 11.8c0 2.1.6 4.1 1.600 5.9L0 24l6.500-1.700a11.900 11.900 0 0 0 5.600 1.400c6.500 0 11.900-5.300 11.900-11.800 0-3.100-1.200-6.100-3.500-8.400zM12 21.700c-1.800 0-3.600-.5-5.100-1.400l-.4-.2-3.800 1 1-3.700-.2-.4a9.800 9.800 0 0 1-1.500-5.200C2.100 6.400 6.600 2 12 2c2.600 0 5.100 1 6.900 2.900a9.700 9.700 0 0 1 2.900 6.900c0 5.400-4.400 9.900-9.800 9.900zm5.400-7.400c-.3-.1-1.800-.9-2-1-.3-.1-.5-.1-.7.1l-1 1.200c-.2.200-.4.200-.7.100-.3-.1-1.200-.5-2.300-1.400-.9-.8-1.400-1.700-1.600-2-.2-.3 0-.5.100-.6l.5-.5.300-.5c.1-.2 0-.4 0-.5l-.9-2.200c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.400-.3.300-1 1-1 2.500s1.100 2.900 1.200 3.100c.2.200 2.100 3.300 5.200 4.600.7.300 1.300.5 1.700.6.700.2 1.400.2 1.900.1.600-.1 1.800-.7 2-1.400.3-.7.300-1.300.2-1.400-.1-.1-.3-.2-.6-.3z"/></svg>';
  $icon = fn (string $d) => '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$d.'"/></svg>';
  // ?v= changes whenever a picture is replaced, so browsers never keep showing the old one.
  $img = fn (string $name) => asset('images/landing/'.$name.'.webp').'?v='.@filemtime(public_path('images/landing/'.$name.'.webp'));
  $plane = 'M21 16v-2l-8-5V3.5a1.500 1.500 0 0 0-3 0V9l-8 5v2l8-2.500V19l-2 1.500V22l3.500-1 3.500 1v-1.500L13 19v-5.500z';
  $menu = ['#features' => 'Features', '#documents' => 'Documents', '#how' => 'How to start', '#software' => 'Custom software', '#links' => 'Important links', '#contact' => 'Contact'];
@endphp

<header class="nav">
  <div class="wrap nav-in">
    <a href="#top" class="brand"><span class="logo">{!! $icon('M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 13h8M8 17h5') !!}</span>VisaDesk<em>Pro</em></a>
    <nav class="nav-links" aria-label="Main">@foreach($menu as $href => $label)<a href="{{ $href }}">{{ $label }}</a>@endforeach</nav>
    <div class="nav-cta">
      @auth
        <a href="{{ $dashUrl }}" class="btn btn-go">Go to Dashboard</a>
      @else
        <a href="{{ route('login') }}" class="btn btn-line">Login</a>
        @if($canRegister)<a href="{{ route('register') }}" class="btn btn-go" data-track="cta-register">Start free</a>@endif
      @endauth
      <details class="menu"><summary>Menu</summary><nav>@foreach($menu as $href => $label)<a href="{{ $href }}">{{ $label }}</a>@endforeach @guest<a href="{{ route('login') }}">Login</a>@endguest</nav></details>
    </div>
  </div>
</header>

@include('landing._sky')

<main id="top">
<section class="hero">
  <svg class="route" viewBox="0 0 1200 112" preserveAspectRatio="xMidYMid meet" aria-hidden="true">
    <path id="flight" d="M150 88 C 400 8, 760 0, 1060 72" fill="none" stroke="#f2a93b" stroke-opacity=".7" stroke-width="2" stroke-dasharray="7 9"/>
    <circle cx="150" cy="88" r="6" fill="#f2a93b"/><circle cx="1060" cy="72" r="6" fill="#f2a93b"/>
    <text x="134" y="93" text-anchor="end">Dhaka</text><text x="1076" y="77">Riyadh</text>
    <g class="moving"><path d="{{ $plane }}" fill="#fff" transform="rotate(90) scale(1.4) translate(-11.5 -12)"/>
      <animateMotion dur="11s" repeatCount="indefinite" rotate="auto"><mpath href="#flight"/></animateMotion></g>
    <path class="still" d="{{ $plane }}" fill="#fff" transform="translate(590 22) rotate(90) scale(1.4) translate(-11.5 -12)"/>
  </svg>
  <div class="wrap hero-grid">
    <div>
      <h1>{!! $heroTitle !!}</h1>
      <p class="lead">{{ $site['site_hero_lead'] }}</p>
      <div class="cta-row">
        @auth
          <a href="{{ $dashUrl }}" class="btn btn-go btn-hero">Go to Dashboard</a>
        @else
          @if($canRegister)<a href="{{ route('register') }}" class="btn btn-go btn-hero" data-track="cta-register">{{ $site['site_cta_text'] }}</a>@endif
          <span class="free">30 days free with your RL number</span>
        @endauth
      </div>
    </div>
    <div class="hero-papers">
      <img src="{{ $img('doc-visa') }}" width="900" height="1273" alt="Visa file with personal details covered (sample)">
      <img src="{{ $img('doc-application') }}" width="900" height="1273" fetchpriority="high" alt="MOFA application with barcodes (sample data)">
    </div>
  </div>
</section>

<div class="wrap stages" id="erp">
  <div class="rail">
    @foreach([
      ['Medical', 'Status and expiry date, with a warning before it ends', 'M22 12h-4l-3 8L9 4l-3 8H2'],
      ['MOFA', 'Entry, Double MOFA and the printed application', 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6'],
      ['Visa stamping', 'Visa number, issue date and days left', 'M5 22h14M6 18h12a1 1 0 0 0 1-1v-1a3 3 0 0 0-3-3h-2V9a3 3 0 1 0-4 0v4H8a3 3 0 0 0-3 3v1a1 1 0 0 0 1 1z'],
      ['BMET / Manpower', 'Clearance records and the manpower PDF', 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10zM9 12l2 2 4-4'],
      ['Delivery', 'Who received the passport and what is still due', 'M21 16V8a2 2 0 0 0-1-1.7l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.700l7 4a2 2 0 0 0 2 0l7-4a2 2 0 0 0 1-1.700zM3.300 7l8.700 5 8.700-5M12 22V12'],
    ] as [$title, $text, $d])
      <div class="stop"><i>{!! $icon($d) !!}</i><h3>{{ $title }}</h3><p>{{ $text }}</p></div>
    @endforeach
  </div>
</div>

<section class="quick" id="links">
  <div class="wrap">
    <h2>Important links</h2>
    <div class="links">@foreach(config('important_links', []) as $l)<a href="{{ $l['url'] }}" target="_blank" rel="noopener noreferrer">{{ $l['label'] }}</a>@endforeach</div>
  </div>
</section>

<section class="block" id="features">
  <div class="wrap">
    <div class="head"><h2>Your whole agency desk in one place</h2><p>Type a candidate's details once. The documents, the processing stages and the accounts all use the same record.</p></div>
    <div class="bento">
      <article class="card c8">
        <div class="txt"><h3>Passenger List</h3><p>One row per passport. See who is ready, who is waiting and which medical is about to expire, without opening five registers.</p></div>
        <div class="pic"><img src="{{ $img('shot-passengers') }}" width="1600" height="1000" loading="lazy" alt="Passenger List with status filters (sample data)"></div>
      </article>
      <article class="card c4 dark">
        <div class="txt"><h3>Embassy documents</h3><p>The current MOFA application and the highlighted visa file, ready for A4.</p></div>
        <div class="stack" aria-hidden="true"><img src="{{ $img('doc-visa') }}" alt="" loading="lazy" width="560" height="792"><img src="{{ $img('doc-application') }}" alt="" loading="lazy" width="560" height="792"></div>
      </article>
      <article class="card c12">
        <div class="txt"><h3>Manpower</h3><p>Every passenger in one list. Press the file icon, type the two picture codes, and the e-visa and Enjaz pages are saved as one highlighted PDF. Print the employment contract from the same line.</p></div>
        <div class="pic"><img src="{{ $img('shot-manpower') }}" width="1600" height="1024" loading="lazy" alt="The two pages of the visa file with personal details covered (sample)"></div>
      </article>
      <article class="card c6">
        <div class="txt"><h3>Agent Khata</h3><p>Every agent's bills, payments and balance. Print a statement or a voucher when they ask.</p></div>
        <div class="pic"><img src="{{ $img('shot-khata') }}" width="1600" height="1000" loading="lazy" alt="Agent ledger with balances (sample data)"></div>
      </article>
      <article class="card c6">
        <div class="txt"><h3>Candidate records</h3><p>Search by name, passport, visa or MOFA number and open any document from the same line.</p></div>
        <div class="pic"><img src="{{ $img('shot-hr') }}" width="1600" height="1000" loading="lazy" alt="Candidate list with passport, visa and sponsor numbers (sample data)"></div>
      </article>
    </div>
    <div class="more">
      @foreach([
        ['Embassy list', 'Build the submission list from your candidates and print it.', 'M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01'],
        ['MOFA Application', 'Keep the application with photo and visa barcode, and print it.', 'M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v8H6z'],
        ['Employment contract', 'Salary and terms from the candidate record, ready to sign.', 'M16 3h5v5M4 20L21 3M21 16v5h-5M15 15l6 6M4 4l5 5'],
        ['Invoices and vouchers', 'Make invoices and payment vouchers and print several together.', 'M4 2v20l3-2 3 2 3-2 3 2 3-2 1 1V2l-1 1-3-1-3 2-3-2-3 2zM8 9h8M8 14h8'],
        ['Profit and loss', 'Expenses, due list and income for any period.', 'M3 3v18h18M7 15l4-4 3 3 5-6'],
        ['Medical and expiry alerts', 'Know which medical, MOFA or visa needs action first.', 'M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.700 21a2 2 0 0 1-3.400 0'],
        ['Staff attendance', 'Office attendance and reports for your own team.', 'M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zM9 16l2 2 4-4'],
        ['Your data stays yours', 'Each agency sees only its own records. Export a CSV backup any time.', 'M5 11h14a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2zM7 11V7a5 5 0 0 1 10 0v4'],
      ] as [$title, $text, $d])
        <div class="mini">{!! $icon($d) !!}<h3>{{ $title }}</h3><p>{{ $text }}</p></div>
      @endforeach
    </div>
  </div>
</section>

<section class="docs-band" id="documents">
  <div class="wrap">
    <div class="head"><h2>Today’s papers from one entry</h2><p>Check each one on screen, then print it or download it as a PDF.</p></div>
    <div class="papers">
      @foreach([
        ['doc-application', 'MOFA application', 'Current format, with visa and application barcodes'],
        ['doc-visa', 'Visa file', 'The e-visa page, with the numbers the embassy checks highlighted'],
        ['doc-enjaz', 'Visa information', 'The Enjaz page, joined to the same PDF'],
      ] as [$file, $title, $text])
        <div class="paper">
          <a href="{{ $img($file) }}" target="_blank" rel="noopener"><img src="{{ $img($file) }}" width="560" height="792" loading="lazy" alt="{{ $title }} preview (sample data)"></a>
          <h3>{{ $title }}</h3><p>{{ $text }}</p>
        </div>
      @endforeach
    </div>
    <p class="note">Pictures are samples: names and numbers are made up or covered.</p>
  </div>
</section>

<section class="block" id="how">
  <div class="wrap start">
    <div>
      <div class="head"><h2>Start in three steps</h2></div>
      <ol class="steps">
        <li><div><h3>Register with your RL number</h3><p>Press Find to fill in your agency details, set a password and you are in.</p></div></li>
        <li><div><h3>Add a candidate</h3><p>Passport and visa details, entered one time.</p></div></li>
        <li><div><h3>Print and follow up</h3><p>Take the embassy file, then update each stage as the passenger moves.</p></div></li>
      </ol>
    </div>
    <div class="price" id="get-app">
      <div class="big">30 days</div>
      <p>free for every new agency</p>
      <ul>
        <li>Every feature is open</li>
        <li>No payment to register</li>
        <li>After that, pick a plan and pay by bKash, Nagad or bank</li>
      </ul>
      @auth
        <a href="{{ $dashUrl }}" class="btn btn-white btn-lg">Go to Dashboard</a>
      @else
        @if($canRegister)<a href="{{ route('register') }}" class="btn btn-go btn-lg" data-track="cta-register">Register your agency</a>@endif
      @endauth
    </div>
  </div>
</section>

<section class="build" id="software">
  <div class="wrap">
    <div class="head"><h2>Have an idea? We build the software for it</h2><p>We design and develop custom software around the way your business works.</p></div>
    <div class="offers">
      @foreach([
        ['Custom software', 'Planned and built from your idea', 'M16 18l6-6-6-6M8 6l-6 6 6 6'],
        ['Web applications', 'Run it in a browser, on a computer or phone', 'M3 4h18v12H3zM8 20h8M12 16v4'],
        ['Business management', 'Records, accounts and reports in one place', 'M4 20V10M10 20V4M16 20v-7M2 20h20'],
      ] as [$title, $text, $d])
        <div class="offer"><i>{!! $icon($d) !!}</i><h3>{{ $title }}</h3><p>{{ $text }}</p></div>
      @endforeach
    </div>
    <a href="{{ $waUrl ?: ($devUrl ?: '#contact') }}" @if($waUrl || $devUrl) target="_blank" rel="noopener" @endif class="btn btn-go btn-hero">Tell us your idea</a>
  </div>
</section>

<section class="block" id="faq">
  <div class="wrap faq">
    <div>
      <h2>Common questions</h2>
      <details><summary>Is it really free for the first month?</summary><p>Yes. A new agency gets every feature for 30 days without paying.</p></details>
      <details><summary>How do I pay after that?</summary><p>Choose a plan inside the software, send the money and submit the transaction ID. Your plan starts once we verify it.</p></details>
      <details><summary>Can another agency see my passengers?</summary><p>No. Every agency sees only its own records.</p></details>
      <details><summary>My RL number shows as already registered.</summary><p>Sign in if you made the account earlier. If you did not, contact us and we will check.</p></details>
      <details><summary>Do I have to install anything?</summary><p>No. It runs in your browser on a computer or phone.</p></details>
    </div>
  </div>
</section>

<section class="closing">
  <div class="wrap">
    <h2>Make your next embassy file here</h2>
    <p>Register today and try it with your own work for 30 days.</p>
    <div class="cta-row">
      @auth
        <a href="{{ $dashUrl }}" class="btn btn-white btn-lg">Go to Dashboard</a>
      @else
        @if($canRegister)<a href="{{ route('register') }}" class="btn btn-white btn-lg" data-track="cta-register">{{ $site['site_cta_text'] }}</a>@endif
      @endauth
      @if($waUrl)<a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn btn-ghost-dark btn-lg">Ask on WhatsApp</a>@endif
    </div>
  </div>
  <div class="scene" aria-hidden="true">@include('landing._hero-scenes', ['scene' => 'riyadh'])</div>
</section>
</main>

@if($site['site_show_trust'] === '1')
<div class="trust">
  <div class="wrap trust-grid">
    @foreach(range(1,4) as $n)
      @if(trim($site["site_trust_{$n}_value"]) !== '')
        <div><b>{{ $site["site_trust_{$n}_value"] }}</b><small>{{ $site["site_trust_{$n}_label"] }}</small></div>
      @endif
    @endforeach
  </div>
</div>
@endif

<footer id="contact">
  <div class="wrap">
    <div class="foot">
      <div>
        <div class="brand"><span class="logo">{!! $icon('M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 13h8M8 17h5') !!}</span>VisaDesk<em>Pro</em></div>
        <p>Embassy files, passenger processing and accounts for Saudi recruiting and manpower agencies.</p>
      </div>
      <div class="col">
        <h4>Product</h4>
        @foreach($menu as $href => $label)@if($href !== '#contact')<a href="{{ $href }}">{{ $label }}</a>@endif @endforeach
      </div>
      <div class="col">
        <h4>Account</h4>
        <a href="{{ route('login') }}">Login</a>
        @if($canRegister)<a href="{{ route('register') }}">Register</a>@endif
        @auth<a href="{{ $dashUrl }}">Dashboard</a>@endauth
      </div>
      <div class="col">
        <h4>Contact</h4>
        @php($supMail = \App\Models\Setting::get('support_email', null, '') ?: 'mdshafiqulislam822@gmail.com')
        <a href="mailto:{{ $supMail }}">{{ $supMail }}</a>
        @if($site['site_phone'] !== '')<a href="tel:{{ preg_replace('/[^\d+]/', '', $site['site_phone']) }}">{{ $site['site_phone'] }}</a>@endif
        @if($waUrl)<a href="{{ $waUrl }}" target="_blank" rel="noopener">WhatsApp chat</a>@endif
        @if($fbUrl)<a href="{{ $fbUrl }}" target="_blank" rel="noopener">Facebook</a>@endif
        @if($ytUrl)<a href="{{ $ytUrl }}" target="_blank" rel="noopener">YouTube</a>@endif
        <span>{{ $site['site_business_hours'] }}</span>
      </div>
    </div>
    <div class="foot-end">
      <span>&copy; {{ date('Y') }} {{ config('app.name', 'VisaDeskPro') }}</span>
      @if(trim($site['site_dev_name']) !== '')<span>{{ $site['site_dev_label'] }} @if($devUrl)<a href="{{ $devUrl }}" target="_blank" rel="noopener">{{ $site['site_dev_name'] }}</a>@else{{ $site['site_dev_name'] }}@endif</span>@endif
    </div>
  </div>
</footer>

@if($waUrl)
<a href="{{ $waUrl }}" target="_blank" rel="noopener" class="wa" aria-label="Chat on WhatsApp" data-track="whatsapp-float">{!! $waIcon !!}</a>
@endif

</body>
</html>
