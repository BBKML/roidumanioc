<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Certificat — {{ $certificate->formation_title }} · {{ config('app.name') }}</title>
  <link rel="icon" href="{{ asset('img/logo.png') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Fraunces:ital,wght@0,600;1,500&display=swap" rel="stylesheet">
  <style>
    :root{--leaf:#2f7a41;--soil:#16271c;--gold:#c6952f;--cream:#f6f2e6;--ink:#1b2a1d;--soft:#5c6a5c;}
    *{box-sizing:border-box;}
    body{margin:0;font-family:"Plus Jakarta Sans",system-ui,sans-serif;background:#ecebe3;color:var(--ink);}
    .bar{max-width:1000px;margin:1.2rem auto 0;display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:0 1rem;flex-wrap:wrap;}
    .verified{display:inline-flex;align-items:center;gap:.5rem;font-size:.85rem;font-weight:700;color:var(--leaf);background:#e4f0e4;border:1px solid #c7e2c9;padding:.45rem .8rem;border-radius:999px;}
    .btn{display:inline-flex;align-items:center;gap:.4rem;font:inherit;font-weight:700;font-size:.85rem;padding:.6rem 1.1rem;border-radius:12px;border:0;cursor:pointer;background:var(--leaf);color:#fff;text-decoration:none;}
    .btn.ghost{background:#fff;color:var(--ink);border:1px solid #d8d2bf;}
    .sheet{max-width:1000px;aspect-ratio:297/210;margin:1rem auto 2rem;background:#fffdf7;position:relative;padding:3.2rem 3.6rem;box-shadow:0 20px 50px -24px rgba(22,39,28,.45);display:flex;flex-direction:column;}
    .sheet::before{content:"";position:absolute;inset:14px;border:2px solid var(--gold);pointer-events:none;}
    .sheet::after{content:"";position:absolute;inset:22px;border:1px solid rgba(198,149,47,.45);pointer-events:none;}
    .head{display:flex;align-items:center;gap:.9rem;}
    .head img{height:56px;width:auto;border-radius:10px;}
    .brand{font-weight:800;font-size:1.05rem;letter-spacing:-.01em;}
    .brand small{display:block;font-size:.7rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--leaf);}
    .body{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;}
    .kicker{font-size:.8rem;font-weight:800;letter-spacing:.32em;text-transform:uppercase;color:var(--gold);}
    h1{font-family:Fraunces,Georgia,serif;font-weight:600;font-size:clamp(1.8rem,4.4vw,3rem);margin:.4rem 0 1.2rem;color:var(--soil);}
    .awarded{color:var(--soft);font-size:.95rem;margin:0;}
    .name{font-family:Fraunces,Georgia,serif;font-style:italic;font-weight:500;font-size:clamp(1.8rem,4.6vw,3.1rem);margin:.4rem 0;color:var(--leaf);border-bottom:2px solid rgba(198,149,47,.55);padding:0 1.4rem .3rem;}
    .course{font-size:clamp(1rem,2vw,1.3rem);font-weight:700;margin:.9rem 0 0;max-width:80%;}
    .foot{display:flex;align-items:flex-end;justify-content:space-between;gap:1rem;font-size:.78rem;color:var(--soft);}
    .sign{text-align:center;min-width:180px;}
    .sign b{display:block;color:var(--ink);font-size:.9rem;border-top:1px solid #cfc7ae;padding-top:.35rem;margin-top:2rem;}
    .code{font-family:ui-monospace,monospace;font-weight:700;color:var(--ink);letter-spacing:.06em;}
    @media (max-width:700px){.sheet{aspect-ratio:auto;padding:2.4rem 1.6rem;}.foot{flex-direction:column;align-items:center;text-align:center;}.course{max-width:100%;}}
    @media print{
      @page{size:A4 landscape;margin:0;}
      body{background:#fff;}
      .bar{display:none;}
      .sheet{margin:0;max-width:none;width:297mm;height:210mm;box-shadow:none;}
    }
  </style>
</head>
<body>
  <div class="bar">
    <span class="verified">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M20 6 9 17l-5-5"/></svg>
      Certificat authentique délivré par {{ config('app.name') }}
    </span>
    <span>
      @if ($isOwner)
        <a class="btn ghost" href="{{ \App\Filament\Espace\Pages\CoursePlayer::getUrl(['formation' => $certificate->formation]) }}">← Revenir à la formation</a>
      @endif
      <button type="button" class="btn" onclick="window.print()">Imprimer / Enregistrer en PDF</button>
    </span>
  </div>

  <main class="sheet">
    <div class="head">
      <img src="{{ asset('img/logo.png') }}" alt="">
      <div class="brand">{{ config('app.name') }}<small>Formations</small></div>
    </div>

    <div class="body">
      <div class="kicker">Certificat de réussite</div>
      <h1>Félicitations</h1>
      <p class="awarded">Ce certificat est décerné à</p>
      <div class="name">{{ $certificate->recipient_name }}</div>
      <p class="awarded" style="margin-top:.9rem">pour avoir suivi avec succès l'intégralité de la formation</p>
      <p class="course">« {{ $certificate->formation_title }} »</p>
    </div>

    <div class="foot">
      <div>
        Délivré le <b>{{ $certificate->issued_at->translatedFormat('d F Y') }}</b><br>
        N° de vérification : <span class="code">{{ $certificate->code }}</span><br>
        {{ $certificate->verificationUrl() }}
      </div>
      <div class="sign">
        <b>{{ $certificate->formation?->instructor_name ?: config('app.name') }}</b>
        {{ $certificate->formation?->instructor_title ?: 'Pour l\'équipe pédagogique' }}
      </div>
    </div>
  </main>
</body>
</html>
