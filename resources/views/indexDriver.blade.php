<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="color-scheme" content="light">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>S.P.S – Smart Car Parking Management System</title>

<!-- Optional web fonts. Loaded without blocking; the page falls back to system fonts when offline. -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" media="print" onload="this.media='all'"
      href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap">

<style>
:root{--navy:#00157a;--ink:#10213a;--mut:#4a5b73;--line:#d9e0ea;--rule:#b3b3b3;--soft:#f6f8fb;
--ok:#0b5a3f;--okbg:#e6f4ee;--okbd:#7fc3a4;--wn:#7a4a00;--wnbg:#fff3d6;--wnbd:#e0b25a;--er:#7a1f35;--erbg:#fde4e9;--erbd:#e59aab;
--f:Inter,system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;--m:"JetBrains Mono",ui-monospace,"SF Mono",Menlo,Consolas,monospace}
*,*::before,*::after{box-sizing:border-box}
[hidden]{display:none!important}
html{-webkit-text-size-adjust:100%}
body{margin:0;min-height:100vh;background:#fff;color:var(--ink);font:400 14px/20px var(--f);-webkit-font-smoothing:antialiased}
h1,h2,p{margin:0}
button,input,select{font:inherit;color:inherit}
button{cursor:pointer}
.mono{font-family:var(--m);font-weight:500}
.ic{width:20px;height:20px;flex:none;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.ic-lg{width:24px;height:24px}
:focus-visible{outline:3px solid #6b8cff;outline-offset:2px}

/* ===== Shell: top bar + sidebar ===== */
.app{min-height:100vh;display:grid;grid-template-columns:320px minmax(0,1fr);grid-template-rows:76px 1fr}
.top{grid-column:1/3;display:grid;grid-template-columns:320px 1fr;background:var(--navy);color:#fff;border-bottom:4px solid var(--rule)}
.brand{display:flex;align-items:center;gap:22px;padding:0 40px;border-right:1px solid var(--rule);font-size:38px;font-weight:700}
.logged{display:flex;align-items:center;padding:0 52px;font-size:32px;font-weight:700}
.side{border-right:1px solid var(--rule);display:flex;flex-direction:column}
.sp{height:64px;border-bottom:1px solid var(--rule)}
.n{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;min-height:66px;width:100%;border:0;border-bottom:1px solid var(--rule);background:none;font-size:23px;color:var(--ink)}
.n:hover{background:#f1f4fb}
.n.on{background:#e8ecf9;color:var(--navy);font-weight:700}
.n .l{display:inline-flex;align-items:center;gap:12px}
.bot{margin-top:auto}
.bot .n{border-bottom:0;border-top:1px solid var(--rule);min-height:76px}
.conn{display:inline-flex;align-items:center;gap:6px;font:500 13px var(--m);color:var(--mut)}
.conn.on{color:var(--ok)}.conn.off{color:var(--er)}
.dot{width:8px;height:8px;border-radius:50%;background:currentColor}
.brand .logo{width:52px;height:52px;flex:none;object-fit:contain}

/* ===== Content ===== */
.m{padding:32px;display:flex;flex-direction:column;gap:24px;min-width:0}
.page{display:flex;flex-direction:column;gap:24px}
.card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:24px;display:flex;flex-direction:column;gap:16px;min-width:0}
.card>header{display:flex;flex-wrap:wrap;align-items:flex-start;justify-content:space-between;gap:12px}
.card>header>.sub{flex-basis:100%;margin:0}
.card h2{font-size:20px;line-height:26px;font-weight:600}
.sub{color:var(--mut);font-size:14px;margin-top:4px}
.title{display:flex;align-items:center;gap:8px}
.tag{font:500 12px var(--m);color:var(--mut)}
.t-primary{color:var(--navy)}.t-secondary{color:var(--er)}

/* ===== Banner ===== */
.banner{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:14px 20px;border-radius:12px;background:var(--soft);border:1px solid var(--line)}
.banner .msg{display:flex;align-items:center;gap:12px;min-width:0}
.banner .meta{display:flex;align-items:center;gap:12px;flex:none;font:500 12px/16px var(--m);color:var(--mut)}
.banner.warn{background:var(--erbg);border-color:var(--erbd);color:var(--er)}
.banner.warn .meta{color:var(--er)}

/* ===== Buttons ===== */
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:44px;padding:0 18px;border-radius:10px;border:1px solid transparent;font-weight:600;font-size:14px;transition:filter .1s,background .1s}
.btn:hover:not(:disabled){filter:brightness(1.12)}
.btn:disabled{opacity:.5;cursor:not-allowed}
.btn.sm{min-height:36px;padding:0 14px}
.btn-primary{background:var(--navy);color:#fff;border-color:var(--navy)}
.btn-secondary{background:var(--er);color:#fff;border-color:var(--er)}
.btn-tertiary{background:#fff;color:var(--navy);border-color:var(--navy)}
.btn-tertiary:hover:not(:disabled){filter:none;background:#f1f4fb}

/* ===== Parking slots ===== */
.pstatus{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--mut)}
.pstatus strong{padding:0;border:0;border-radius:0;background:transparent;color:var(--navy);font:600 12px/16px var(--m)}
.pstatus strong.full{background:transparent;color:var(--er)}
.legend{display:flex;flex-wrap:wrap;gap:16px;font-size:12px;font-weight:600}
.legend span{display:inline-flex;align-items:center;gap:6px}
.legend i{width:12px;height:12px;border-radius:3px;display:inline-block}
.sw-available{background:var(--ok)}.sw-reserved{background:var(--wn)}.sw-occupied{background:var(--er)}
.slots{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px}
.slot{text-align:left;min-height:104px;display:flex;flex-direction:column;justify-content:space-between;gap:14px;padding:16px;border-radius:14px;border:1px solid var(--line);background:var(--soft);font-weight:600}
button.slot:hover{box-shadow:inset 0 0 0 2px var(--navy)}
.slot.sel{box-shadow:0 0 0 2px var(--navy)}
.s-top,.s-bot{display:flex;align-items:center;justify-content:space-between;gap:8px;width:100%}
.hint{font-size:12px;line-height:16px;font-weight:500}
.slot.available{background:var(--okbg);border-color:var(--okbd);color:var(--ok)}
.slot.reserved{background:var(--wnbg);border-color:var(--wnbd);color:var(--wn)}
.slot.occupied{background:var(--erbg);border-color:var(--erbd);color:var(--er)}
.slot-status{font:600 12px/16px var(--m);white-space:nowrap;color:inherit}
.empty{padding:16px;border-radius:12px;background:var(--soft);border:1px dashed var(--line);color:var(--mut)}

/* ===== Form fields ===== */
.field{display:flex;flex-direction:column;gap:6px}
.field label{font-size:13px;font-weight:500;color:#33445c}
.input{height:44px;width:100%;border:1px solid #8fa0b6;border-radius:10px;padding:0 12px;background:#fff}

body.is-offline .slots{opacity:.55}

@media (max-width:820px){
 .app{grid-template-columns:1fr;grid-template-rows:auto auto 1fr}
 .top{grid-column:1;grid-template-columns:1fr}
 .brand{border-right:0;padding:12px 24px;font-size:30px}
 .logged{padding:0 24px 12px;font-size:22px}
 .side{border-right:0;flex-direction:row;flex-wrap:wrap}
 .sp{display:none}.n{flex:1 1 150px;font-size:16px}.bot{display:contents}
 .bot .n{border-top:0;border-bottom:1px solid var(--rule);min-height:66px}
 .m{padding:16px}.card{padding:16px}
 .banner{align-items:flex-start}.banner .meta .addr{display:none}
}
@media (prefers-reduced-motion:reduce){*{transition:none!important}}
</style>
<style>
.form{display:flex;flex-direction:column;gap:16px;max-width:760px}
.fields{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px}
.input:disabled{background:var(--soft);color:var(--mut)}
select.input{appearance:none;-webkit-appearance:none;padding-right:40px;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center;background-size:16px}
.note{border-radius:10px;padding:12px 14px;font-weight:500}
.note.good{background:var(--okbg);color:var(--ok)}.note.bad{background:var(--erbg);color:var(--er)}

/* ===== Parking Slot Prediction ===== */
.predgrid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:32px}
.predgrid>.sec+.sec{border-left:1px solid var(--line);padding-left:32px}
.histsec{border-top:1px solid var(--line);padding-top:16px}
@media (max-width:1100px){.predgrid{grid-template-columns:1fr}.predgrid>.sec+.sec{border-left:0;padding-left:0;border-top:1px solid var(--line);padding-top:16px}}
.sec{display:flex;flex-direction:column;gap:12px}
.sec h3{font-size:16px;font-weight:600}
.lbl{font-size:13px;font-weight:500;color:#33445c}
.radios{display:flex;flex-wrap:wrap;gap:8px 22px;min-height:24px}
.radios label{display:inline-flex;align-items:center;gap:8px;font-size:15px;cursor:pointer}
.radios input{width:18px;height:18px;accent-color:var(--navy)}
.result{display:flex;flex-direction:column;gap:6px;border:1px solid var(--line);border-radius:12px;background:var(--soft);padding:16px}
.result .cap{font:500 11px var(--m);letter-spacing:.06em;color:var(--mut)}
.verdict{font-size:28px;line-height:34px;font-weight:700}
.verdict.approved{color:var(--ok)}.verdict.cancelled{color:var(--er)}
.result .row{display:flex;justify-content:space-between;gap:12px;font-size:14px;color:var(--mut)}
.result .row strong{color:var(--ink);font-weight:600}
.why{display:flex;flex-direction:column;gap:8px;border-left:4px solid var(--navy);background:#fff;border-top:1px solid var(--line);border-right:1px solid var(--line);border-bottom:1px solid var(--line);border-radius:0 12px 12px 0;padding:14px 16px;font-size:14px;line-height:21px;color:var(--ink)}
.why .cap{font:500 11px var(--m);letter-spacing:.06em;color:var(--mut)}
.why p{margin:0}
.scroll{overflow-x:auto}
table{width:100%;border-collapse:collapse;font-size:14px}
th{text-align:left;font:600 12px var(--m);color:var(--mut);padding:10px 12px;border-bottom:1px solid var(--line);white-space:nowrap}
td{padding:12px;border-bottom:1px solid #eef1f6;white-space:nowrap}
th.num,td.num{text-align:right}
td.ok{color:var(--ok);font-weight:600}td.bad{color:var(--er);font-weight:600}
.empty-row{color:var(--mut);white-space:normal}
</style>
</head>
<body data-role="Driver">

<!-- Icon sprite -->
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
  <symbol id="i-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></symbol>
  <symbol id="i-warn" viewBox="0 0 24 24"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4M12 17h.01"/></symbol>
  <symbol id="i-bell" viewBox="0 0 24 24"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></symbol>
  <symbol id="i-gate" viewBox="0 0 24 24"><path d="M5 21V8M3 21h4"/><rect x="5" y="8" width="16" height="5" rx="1"/><path d="M10 8v5M15 8v5"/></symbol>
  <symbol id="i-unlock" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/></symbol>
  <symbol id="i-lock" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></symbol>
  <symbol id="i-refresh" viewBox="0 0 24 24"><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/></symbol>
  <symbol id="i-radio" viewBox="0 0 24 24"><path d="M4.9 19.1C1 15.2 1 8.8 4.9 4.9M7.8 16.2c-2.3-2.3-2.3-6.1 0-8.5M16.2 7.8c2.3 2.3 2.3 6.1 0 8.5M19.1 4.9C23 8.8 23 15.1 19.1 19"/><circle cx="12" cy="12" r="2"/></symbol>
  <symbol id="i-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></symbol>
  <symbol id="i-cal" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M9 16l2 2 4-4"/></symbol>
  <symbol id="i-car" viewBox="0 0 24 24"><path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/></symbol>
  <symbol id="i-parking" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 17V7h4a3 3 0 0 1 0 6H9"/></symbol>
  <symbol id="i-gear" viewBox="0 0 24 24"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></symbol>
  <symbol id="i-megaphone" viewBox="0 0 24 24"><path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/></symbol>
  <symbol id="i-check" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></symbol>
  <symbol id="i-x" viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></symbol>
  <symbol id="i-shield" viewBox="0 0 24 24"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="M10 16V9h2.5a2 2 0 0 1 0 4H10"/></symbol>
  <symbol id="i-logout" viewBox="0 0 24 24"><path d="M9 21H5V3h4M16 17l5-5-5-5M21 12H9"/></symbol>
  <symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
</svg>

<div id="app" class="app">
<!-- ========================= HEADER ========================= -->
<header class="top">
  <div class="brand">
    <img class="logo" src="{{ asset('img/parking-logo.png') }}" alt="S.P.S logo" width="52" height="52">
    <span>S.P.S</span>
  </div>
  <div class="logged">Logged in as&nbsp;<span id="roleName">Driver</span></div>
</header>

<!-- ========================= SIDEBAR ========================= -->
<nav class="side" aria-label="Main menu">
  <div class="sp"></div>
  <button type="button" class="n" data-nav="dash">Dashboard</button>
  <button type="button" class="n" data-nav="res">Reservation</button>
  <button type="button" class="n" data-nav="pred">Park Guard AI</button>
  <div class="bot">
    
    <form method="POST" action="{{ route('logout') }}" style="display:contents">
      @csrf
      <button type="submit" id="logoutBtn" class="n"><span class="l"><svg class="ic ic-lg" style="color:#a0522d"><use href="#i-logout"/></svg>Logout</span></button>
    </form>
  </div>
</nav>

<!-- ========================= MAIN ========================= -->
<main class="m">

  <!-- System message -->
  <div id="messageBanner" class="banner" role="region" aria-label="System message">
    <div class="msg">
      <svg id="messageIcon" class="ic" aria-hidden="true"><use href="#i-info"/></svg>
      <p id="message">Starting up. Contacting the ESP32...</p>
    </div>
    <div class="meta">
      
      <span id="syncText">SYNC: --</span>
      
    </div>
  </div>

    <!-- ===== DRIVER: Dashboard ===== -->
  <section class="page" data-page="dash" hidden>
    <div class="card">
      <header>
        <div class="title"><svg class="ic t-primary"><use href="#i-grid"/></svg><div><h2>Parking Availability</h2><p class="sub">Select an available slot, then continue to Reservation.</p></div></div>
        <div class="pstatus"><span>Parking Status:</span><strong id="parkingStatus">--</strong></div>
      </header>
      <div id="parkingSlots" class="slots"><p class="empty">Waiting for slot data...</p></div>
      <button type="button" class="btn btn-primary" data-nav="res" style="align-self:flex-start">Continue to Reservation</button>
    </div>
  </section>

  <!-- ===== DRIVER: Reservation ===== -->
  <section class="page" data-page="res" hidden>
    <div class="card">
      <header><div><h2>Reservation Form</h2><p class="sub">Fill in your details to reserve the selected slot.</p></div></header>
      <form id="resForm" class="form">
        <div class="fields">
          <div class="field"><label for="drvName">Driver name</label><input id="drvName" class="input" type="text" required autocomplete="name" placeholder="e.g. Maria Santos"></div>
          <div class="field"><label for="drvTel">Contact information</label><input id="drvTel" class="input" type="tel" required autocomplete="tel" placeholder="e.g. 0917 123 4567"></div>
          <div class="field"><label for="resSelect">Selected parking slot</label><select id="resSelect" class="input"><option>--</option></select></div>
          <div class="field"><label for="drvDate">Reservation date</label><input id="drvDate" class="input" type="date" required></div>
          <div class="field"><label for="drvTime">Reservation time</label><input id="drvTime" class="input" type="time" required></div>
        </div>
        <button id="resBtn" type="submit" class="btn btn-primary" style="align-self:flex-start;min-width:200px" disabled>Reserve Slot</button>
      </form>
      <p id="rsvMsg" class="note" role="status" hidden></p>
    </div>
  </section>

  <!-- ===== DRIVER: Parking Slot Prediction ===== -->
  <section class="page" data-page="pred" hidden>
    <div class="card predcard">
      <header>
        <div class="title"><svg class="ic t-primary"><use href="#i-parking"/></svg><h2>Smart Parking System</h2></div>
      </header>

      <div class="predgrid">
        <div class="sec">
          <div><h2>Parking Slot Prediction</h2><p class="sub">Select your preferred parking slot and reservation date to generate an AI-based prediction.</p></div>
          <form id="predForm" class="form" style="max-width:none">
            <h3>Prediction Details</h3>
            <div class="field"><span class="lbl" id="predSlotLbl">Parking Slot</span><div id="predSlots" class="radios" role="radiogroup" aria-labelledby="predSlotLbl"></div></div>
            <div class="field"><label for="predDate">Preferred Reservation Date</label><input id="predDate" class="input" type="date" required></div>
            <button id="predBtn" type="submit" class="btn btn-primary" style="width:100%">Generate Prediction</button>
          </form>
        </div>

        <div class="sec">
          <h3>Prediction Result</h3>
          <div id="predResult"><p class="sub">No prediction yet. Choose a slot and a date, then press Generate Prediction.</p></div>
        </div>
      </div>

      <div class="sec histsec">
        <h3>Prediction History</h3>
        <div class="scroll"><table><thead><tr><th>Slot</th><th>Target date</th><th>Result</th><th class="num">Confidence</th></tr></thead><tbody id="predBody"></tbody></table></div>
        <p class="sub">Latest predictions, saved in the database.</p>
      </div>
    </div>
  </section>

</main>
</div>

<script>
window.SPS_CONFIG = {
  role: "Driver",
  routes: {
    reservations: @json(route('reservations.store')),
    predict: @json(route('ai.predict'))
  },
  slots: ["A-01", "A-02", "A-03"],   // shown on the prediction page until the ESP32 reports its own slots
  predictions: @json($predictions)   // latest rows of prediction_history (MySQL)
};
</script>
<script src="{{ asset('js/sps.js') }}?v={{ filemtime(public_path('js/sps.js')) }}"></script>
</body>
</html>
