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
.two{display:grid;grid-template-columns:repeat(auto-fit,minmax(360px,1fr));gap:24px;align-items:start}
.link-btn{border:0;background:none;padding:4px 0;font-weight:600;font-size:12px;color:var(--er);text-decoration:underline}
.conflicts{display:flex;flex-direction:column;gap:16px}
.conflict{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px;padding:20px 24px;border-radius:16px;background:var(--erbg);border:1px solid var(--erbd);color:var(--er)}
.conflict .body{display:flex;align-items:flex-start;gap:16px}
.conflict .body>.ic{width:26px;height:26px;margin-top:2px}
.conflict h2{font-size:18px;color:var(--er)}
.conflict .row{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-bottom:4px}
.conflict .btns{display:flex;flex-wrap:wrap;gap:8px}
.conflict.ringing{box-shadow:0 0 0 2px var(--er)}
.chip{display:inline-flex;align-items:center;padding:4px 8px;border-radius:6px;font:500 12px/16px var(--m)}
.chip-secondary{background:var(--er);color:#fff}
.chip-warning{background:var(--wnbg);color:var(--wn);border:1px solid var(--wnbd);font-size:14px;line-height:20px}
.btn-tertiary.active{background:#e8ecf9;box-shadow:inset 0 0 0 2px var(--navy)}
.btn-outline-s{background:#fff;color:var(--er);border-color:var(--er);min-height:36px;padding:0 14px}
.btn-outline-s:hover:not(:disabled){filter:none;background:var(--erbg)}
/* Plain status text replaces pill badges in the dashboard, reservations and detectors. */
.status-text{font:600 12px/16px var(--m);white-space:nowrap}
.status-text.pending{color:var(--wn)}
.status-text.confirmed,.status-text.clear{color:var(--ok)}
.status-text.cancelled,.status-text.detected{color:var(--er)}
.res-count{font:600 12px/16px var(--m);color:var(--wn)}

/* ===== Gate + detectors ===== */
.readouts{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.readout{display:flex;flex-direction:column;gap:4px;min-width:0;padding:14px;border-radius:12px;background:var(--soft);border:1px solid var(--line)}
.readout .k{font-size:13px;color:#33445c}
.readout strong{font-size:22px;line-height:28px;color:var(--navy);overflow-wrap:anywhere}
.readout strong.ok{color:var(--ok)}.readout strong.bad,.readout strong.manual{color:var(--er)}
.actions{display:flex;flex-direction:column;gap:12px}
.actions .two{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.detectors{display:flex;flex-direction:column;gap:12px}
.det{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:14px 16px;border-radius:12px;border:1px solid var(--line)}
.who{display:flex;align-items:center;gap:8px;min-width:0;font-weight:600}

.reslist{display:flex;flex-direction:column;gap:12px}
.res{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px;padding:14px 16px;border-radius:12px;background:var(--soft);border:1px solid var(--line)}
.res .who{gap:16px}
.res .who p:first-child{font-size:16px;line-height:22px}
.res .who p:last-child{color:var(--mut);font-weight:400}
.scroll{overflow-x:auto}.scroll.tall{max-height:320px;overflow-y:auto}
table{width:100%;border-collapse:collapse;font-size:14px}
th{text-align:left;font:600 12px var(--m);color:var(--mut);padding:10px 12px;border-bottom:1px solid var(--line);white-space:nowrap}
td{padding:12px;border-bottom:1px solid #eef1f6;white-space:nowrap}
.empty-row{color:var(--mut);white-space:normal}
.rs{display:flex;gap:8px}

/* ===== Settings dialog (Guard) ===== */
dialog{width:calc(100% - 32px);max-width:480px;padding:0;border:1px solid var(--line);border-radius:16px;background:#fff;color:var(--ink)}
dialog::backdrop{background:rgba(0,0,0,.55)}
.dlg{padding:24px;display:flex;flex-direction:column;gap:16px}
.dlg header{display:flex;align-items:center;justify-content:space-between;gap:16px;padding-bottom:16px;border-bottom:1px solid var(--line)}
.dlg h2{font-size:18px}
.dlg .x{width:36px;height:36px;display:grid;place-items:center;border-radius:8px;border:0;background:none;color:var(--mut)}
.dlg .x:hover{background:var(--soft)}
.help{color:var(--mut);font-size:12px;line-height:16px}
.current{padding:8px 12px;border-radius:8px;background:var(--soft);border:1px solid var(--line);font:500 12px/16px var(--m);overflow-wrap:anywhere}
.result{padding:12px;border-radius:8px;font-size:13px;line-height:18px;border:1px solid var(--line);background:var(--soft)}
.result.good{background:var(--okbg);color:var(--ok);border-color:var(--okbd)}.result.bad{background:var(--erbg);color:var(--er);border-color:var(--erbd)}
.dlg .row{display:flex;flex-wrap:wrap;gap:8px}.dlg .row .btn{flex:1 1 auto}

body.is-offline .readout strong,body.is-offline .detectors,body.is-offline .reslist{opacity:.55}
@media (max-width:820px){.readouts,.actions .two{grid-template-columns:1fr}}
</style>
</head>
<body data-role="Guard">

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
  <div class="logged">Logged in as&nbsp;<span id="roleName">Guard</span></div>
</header>

<!-- ========================= SIDEBAR ========================= -->
<nav class="side" aria-label="Main menu">
  <div class="sp"></div>
    <button type="button" class="n" data-nav="dash">Dashboard</button>
  <button type="button" class="n" data-nav="gate">Gate Control</button>
  <button type="button" class="n" data-nav="res">Reservation</button>
  <div class="bot">
        <button type="button" id="openSettings" class="n" aria-label="Connect to ESP32 settings" title="Connection Settings">
      <span class="l"><svg class="ic ic-lg" style="color:#3b6ea8"><use href="#i-gear"/></svg>Connect to Esp32</span>
      <small id="connBadge" class="conn" role="status"><i class="dot" aria-hidden="true"></i><span><span class="long">ESP32 </span><span id="connText">CONNECTING</span></span><span id="sideAddr"></span></small>
    </button>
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
        <button id="bannerSettings" class="link-btn" type="button" hidden>Set IP</button>
      <span id="syncText">SYNC: --</span>
        <span class="addr" id="syncAddr"></span>
    </div>
  </div>

    <!-- Reserved spot occupied -->
  <div id="conflictBox" class="conflicts" hidden></div>

  <section class="page" data-page="dash" hidden>
    <div class="card">
      <header>
        <div class="title">
          <svg class="ic t-primary"><use href="#i-grid"/></svg>
          <div><h2 id="park-h">Parking Slot Monitoring</h2></div>
        </div>
        <div class="pstatus"><span>Parking Status:</span><strong id="parkingStatus">--</strong></div>
      </header>
      <div id="parkingSlots" class="slots"><p class="empty">Waiting for slot data...</p></div>
    </div>
    <div class="card">
      <header><div><h2>Slot Status History</h2></div></header>
      <div class="scroll tall"><table><thead><tr><th>DATE</th><th>TIME</th><th>SLOT</th><th>STATUS</th></tr></thead><tbody id="histBody"></tbody></table></div>
    </div>
  </section>

  <!-- ===== GUARD: Gate Control ===== -->
  <section class="page" data-page="gate" hidden>
    <div class="two">
      <!-- Gate Control -->
      <section class="card c-gate" aria-labelledby="gate-h">
        <header>
          <div class="title"><svg class="ic t-primary"><use href="#i-gate"/></svg><h2 id="gate-h">Gate Control</h2> </div>
          <span class="tag">Gate #1</span>
          <span class="sub">Choose between "Automatic mode" for normal occasions and "Manual" for special occasions </span>
        </header>

        <div class="readouts">
          <div class="readout"><span class="k">Gate Status</span><strong id="gateStatus">--</strong></div>
          <div class="readout"><span class="k">Mode</span><strong id="gateMode">--</strong></div>
        </div>

        <div class="actions">
          <div class="two">
            <button type="button" class="btn btn-primary" data-cmd="open"><svg class="ic"><use href="#i-unlock"/></svg>Open Gate</button>
            <button type="button" class="btn btn-secondary" data-cmd="close"><svg class="ic"><use href="#i-lock"/></svg>Close Gate</button>
          </div>
          <button type="button" id="autoBtn" class="btn btn-tertiary" data-cmd="auto"><svg class="ic"><use href="#i-refresh"/></svg>Automatic Mode</button>
        </div>
      </section>
      <!-- Entrance Detectors -->
      <section class="card c-det" aria-labelledby="det-h">
        <header>
          <div class="title"><svg class="ic t-secondary"><use href="#i-radio"/></svg><h2 id="det-h">Entrance & Exit Presence Detectors</h2></div>
        </header>
        <div class="detectors">
          <div class="det">
            <div class="who">
              <svg class="ic t-primary"><use href="#i-radio"/></svg>
              <div><p>Entrance</p></div>
            </div>
            <strong id="detector1" class="status-text clear">--</strong>
          </div>
          <div class="det">
            <div class="who">
              <svg class="ic t-secondary"><use href="#i-radio"/></svg>
              <div><p>Exit</p></div>
            </div>
            <strong id="detector2" class="status-text clear">--</strong>
          </div>
        </div>
      </section>
    </div>
  </section>

  <!-- ===== GUARD: Reservation ===== -->
  <section class="page" data-page="res" hidden>
    <div class="card">
      <header>
        <div class="title"><svg class="ic t-secondary"><use href="#i-cal"/></svg><div><h2 id="res-h">Reservation Management</h2></div></div>
        <span id="resCount" class="res-count" role="status">0 Active</span>
      </header>
      <div class="scroll"><table><thead><tr><th>ID</th><th>DRIVER</th><th>CONTACT</th><th>SLOT</th><th>DATE</th><th>TIME</th><th>STATUS</th><th>ACTION</th></tr></thead><tbody id="rsvBody"></tbody></table></div>
    </div>
    <div class="card">
      <header><div><h2>Reserved Slots</h2></div></header>
      <div id="reservationList" class="reslist"></div>
    </div>
  </section>

</main>
</div>

<!-- ========================= SETTINGS ========================= -->
<dialog id="settings" aria-labelledby="set-h">
  <form id="setForm" method="dialog" class="dlg" autocomplete="off">
    <header>
      <div class="title"><svg class="ic t-primary"><use href="#i-gear"/></svg><h2 id="set-h">Connection Settings</h2></div>
      <button type="button" class="x" id="setClose" aria-label="Close"><svg class="ic"><use href="#i-x"/></svg></button>
    </header>

    <div class="field">
      <label for="ipInput">ESP32 Address</label>
      <input id="ipInput" class="input" type="text" inputmode="url" spellcheck="false" autocapitalize="off"
             placeholder="192.168.1.50  or  esp32.local">
      <p class="help">Leave empty when this page is served by the ESP32 itself. Fill it in when you open the file from a computer, phone, or another server. A port is allowed, e.g. 192.168.1.50:8080.</p>
    </div>

    <p class="current" id="currentTarget"></p>
    <div id="testResult" class="result" hidden role="status"></div>

    <div class="row">
      <button type="button" class="btn btn-tertiary" id="testBtn">Test Connection</button>
      <button type="submit" class="btn btn-primary" id="saveBtn" value="save">Save</button>
    </div>
    <div class="row">
      <button type="button" class="btn btn-tertiary" id="resetBtn">Use This Page's Own Server</button>
    </div>
    <p class="help">When the page is hosted somewhere other than the ESP32, the ESP32 firmware must send the header <span class="mono">Access-Control-Allow-Origin: *</span>, and an https page cannot call an http address.</p>
  </form>
</dialog>

<script>
window.SPS_CONFIG = {
  role: "Guard",
  routes: {
    history: @json(route('slot-history.index')),
    reservations: @json(route('reservations.index')),
    status: @json(route('reservations.status', ['reservation' => '__ID__']))
  },
  history: @json($history),            // slot_histories table (MySQL)
  reservations: @json($reservations)   // reservations table (MySQL)
};
</script>
<script src="{{ asset('js/sps.js') }}?v={{ filemtime(public_path('js/sps.js')) }}"></script>
</body>
</html>
