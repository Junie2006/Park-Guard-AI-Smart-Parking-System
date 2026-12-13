/* S.P.S - one script for both pages.
   indexGuard / indexDriver set window.SPS_CONFIG (role, routes, MySQL data) and load this file.
   Sections: 1) shared core (ESP32 polling, banner, page switching)  2) guard page  3) driver page */
(function () {
  "use strict";

  // ==========================================================
  // 1) Shared core
  // ==========================================================

  var STORE_KEY = "parkguard.esp32.address";
  var POLL_OK = 1000, POLL_FAIL = 3000, TIMEOUT = 4000;

  var $ = function (id) { return document.getElementById(id); };
  var esc = function (s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  };
  var cap = function (s) { s = String(s == null ? "" : s).trim().toLowerCase(); return s ? s.charAt(0).toUpperCase() + s.slice(1) : "--"; };

  // ESP32 base address. "" means "same server that delivered this page".
  var base = readSaved(), online = null, timer = null, slotSig = "";

  // Hooks the role scripts fill in: onStatus(data) every poll, onSlots(slots) when slots change, onPage(name) on navigation.
  var S = window.SPS = { $: $, esc: esc, cap: cap, slots: [], onStatus: null, onSlots: null, onPage: null };

  function readSaved() { try { return localStorage.getItem(STORE_KEY) || ""; } catch (e) { return ""; } }
  function writeSaved(v) { try { if (v) localStorage.setItem(STORE_KEY, v); else localStorage.removeItem(STORE_KEY); } catch (e) {} }

  // Accepts "192.168.1.50", "192.168.1.50:8080", "esp32.local", "http://..." ; returns origin, "" (same origin) or null (invalid)
  function normalize(raw) {
    var v = (raw || "").trim();
    if (!v) return "";
    if (!/^[a-z][a-z0-9+.\-]*:\/\//i.test(v)) v = "http://" + v;
    try {
      var u = new URL(v);
      if (!/^https?:$/.test(u.protocol) || !u.hostname) return null;
      return u.origin;
    } catch (e) { return null; }
  }

  function needsAddress() { return !base && location.protocol === "file:"; }
  function targetLabel(b) {
    if (b === undefined) b = base;
    if (b) return b.replace(/^https?:\/\//, "");
    return location.protocol === "file:" ? "not set" : (location.host || "this server");
  }

  // ---------- ESP32 requests ----------
  async function request(path, opts) {
    opts = opts || {};
    var target = opts.target === undefined ? base : opts.target;
    var ctl = new AbortController();
    var t = setTimeout(function () { ctl.abort(); }, TIMEOUT);
    try {
      return await fetch(target + path, { method: opts.method || "GET", signal: ctl.signal, cache: "no-store" });
    } finally { clearTimeout(t); }
  }

  // Sends a command to the ESP32. Resolves true when the controller accepted it.
  async function send(path, btn) {
    var ok = false;
    if (btn) btn.disabled = true;
    try {
      var r = await request(path, { method: "POST" });
      var text = (await r.text()).trim();
      ok = r.ok;
      setMessage(text || (r.ok ? "Command sent." : "Request failed (HTTP " + r.status + ")."), r.ok ? "info" : "warning");
    } catch (e) {
      setMessage("Unable to connect to ESP32 at " + targetLabel() + ".", "warning");
    } finally {
      if (btn) btn.disabled = false;
    }
    poll();
    return ok;
  }

  // ---------- Laravel JSON requests (same origin, CSRF protected) ----------
  async function api(url, method, body) {
    var r = await fetch(url, {
      method: method || "GET",
      headers: {
        "Accept": "application/json",
        "Content-Type": "application/json",
        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute("content")
      },
      credentials: "same-origin",
      body: body ? JSON.stringify(body) : undefined
    });
    var data = null;
    try { data = await r.json(); } catch (e) {}
    if (!r.ok) {
      var first = data && data.errors ? Object.values(data.errors)[0] : null;
      throw new Error((first && first[0]) || (data && data.message) || "Request failed (HTTP " + r.status + ").");
    }
    return data;
  }

  // ---------- Message banner + connection state ----------
  function setMessage(text, tone) {
    var warn = tone === "warning";
    $("message").textContent = text;
    $("messageBanner").className = "banner" + (warn ? " warn" : "");
    $("messageIcon").firstElementChild.setAttribute("href", warn ? "#i-warn" : "#i-info");
  }

  function setOnline(ok, err) {
    var changed = online !== ok;
    online = ok;
    var badge = $("connBadge"), addr = $("syncAddr"), setIp = $("bannerSettings");   // guard-only elements may be missing
    if (badge) {
      badge.className = "conn " + (ok ? "on" : "off");
      $("connText").textContent = ok ? "ONLINE" : "OFFLINE";
      $("sideAddr").textContent = ok ? " \u00b7 " + targetLabel() : "";
    }
    $("syncText").textContent = ok ? "SYNC: LIVE" : "SYNC: OFFLINE";
    if (addr) addr.textContent = ok || base || !needsAddress() ? targetLabel() : "";
    if (setIp) setIp.hidden = ok;
    document.body.classList.toggle("is-offline", !ok);

    if (!changed) return;
    if (ok) {
      setMessage("Connected to ESP32 at " + targetLabel() + ". Live status active.", "info");
    } else if (err && err.message === "noaddr") {
      setMessage("No ESP32 address set. Open Connection Settings and enter its IP.", "warning");
    } else {
      var extra = (location.protocol === "https:" && /^http:/.test(base)) ?
        " Note: an https page cannot call an http address." : "";
      setMessage("Unable to connect to ESP32 at " + targetLabel() + ". Check the address in Connection Settings." + extra, "warning");
    }
  }

  // ---------- Polling ----------
  async function poll() {
    clearTimeout(timer);
    var delay = POLL_OK;
    try {
      if (needsAddress()) throw new Error("noaddr");
      var r = await request("/api/status");
      if (!r.ok) throw new Error("HTTP " + r.status);
      var data = await r.json();
      render(data);
      setOnline(true);
    } catch (e) {
      setOnline(false, e);
      delay = POLL_FAIL;
    }
    timer = setTimeout(poll, delay);
  }

  // ---------- Slots ----------
  function slotCode(n) { var s = String(n); return /^\d+$/.test(s) ? "A-" + s.padStart(2, "0") : s; }
  function truthy(v) { return v === true || v === 1 || v === "true" || v === "1"; }

  // Uses the "occupied" / "reserved" booleans from the ESP32; falls back to the status text if they are missing.
  function normSlot(s) {
    var st = String(s.status == null ? "" : s.status).toLowerCase();
    var reserved = s.reserved !== undefined ? truthy(s.reserved) : /reserv/.test(st);
    var occupied = s.occupied !== undefined ? truthy(s.occupied) : (/occup|taken|busy|\bused\b/.test(st) && !/unoccup/.test(st));
    return { number: s.number, code: slotCode(s.number), reserved: reserved, occupied: occupied };
  }

  // Shared look of a slot tile: css class, status label (also what is stored in slot history) and icon.
  function slotView(s) {
    return {
      cls: s.occupied ? "occupied" : (s.reserved ? "reserved" : "available"),
      label: s.occupied ? "Occupied" : (s.reserved ? "Reserved" : "Available"),
      icon: s.occupied ? "car" : (s.reserved ? "cal" : "parking")
    };
  }

  function render(d) {
    var slots = (Array.isArray(d.slots) ? d.slots : []).map(normSlot);
    var avail = slots.filter(function (s) { return !s.occupied && !s.reserved; }).length;
    var full = !!d.full || (slots.length > 0 && avail === 0);
    var ps = $("parkingStatus");
    ps.textContent = d.full ? "Parking Full" : (slots.length ? avail + " of " + slots.length + " Slots Available" : "No Slots");
    ps.className = full ? "full" : "";

    S.slots = slots;
    if (S.onStatus) S.onStatus(d);
    var sig = JSON.stringify(slots);
    if (sig !== slotSig) { slotSig = sig; if (S.onSlots) S.onSlots(slots); }
  }

  // ---------- Sidebar pages ----------
  function go(p) {
    Array.prototype.forEach.call(document.querySelectorAll("[data-page]"), function (s) { s.hidden = s.getAttribute("data-page") !== p; });
    Array.prototype.forEach.call(document.querySelectorAll("[data-nav]"), function (b) { b.classList.toggle("on", b.getAttribute("data-nav") === p); });
    if (S.onPage) S.onPage(p);
  }
  document.addEventListener("click", function (ev) {
    var b = ev.target.closest("[data-nav]");
    if (b) go(b.getAttribute("data-nav"));
  });

  S.request = request; S.send = send; S.api = api;
  S.setMessage = setMessage; S.poll = poll;
  S.normalize = normalize; S.needsAddress = needsAddress; S.targetLabel = targetLabel;
  S.slotCode = slotCode; S.slotView = slotView;
  S.getBase = function () { return base; };
  S.setBase = function (v) { base = v; writeSaved(v); online = null; };   // online = null forces a fresh connected/offline message
  S.start = function () {
    var first = document.querySelector("[data-page]");
    if (first) go(first.getAttribute("data-page"));
    poll();
  };

  // ==========================================================
  // 2) Guard page: gate, alarm, settings, slot history + reservations (MySQL)
  // ==========================================================
  function initGuard(cfg) {

    var ROUTES = cfg.routes;
    var INITIAL = { history: cfg.history || [], reservations: cfg.reservations || [] };
    var alarmSlot = null, osc = null, audioCtx = null, sirenTimer = null, autoStop = null;
    var prevStatus = null, rsvList = [];

    // ==========================================================
    // Gate + detectors (every poll)
    // ==========================================================
    S.onStatus = function (d) {
      var g = String(d.gate == null ? "" : d.gate).toLowerCase(), gs = $("gateStatus");
      gs.textContent = S.cap(d.gate);
      gs.className = /open/.test(g) ? "ok" : (/clos/.test(g) ? "bad" : "");

      var m = String(d.mode == null ? "" : d.mode).toLowerCase(), auto = /auto/.test(m), gm = $("gateMode");
      gm.textContent = auto ? "Automatic" : S.cap(d.mode);
      gm.className = auto ? "" : "manual";
      $("autoBtn").classList.toggle("active", auto);
      $("autoBtn").setAttribute("aria-pressed", auto ? "true" : "false");

      setDetector("detector1", !!d.entry1);
      setDetector("detector2", !!d.entry2);
    };

    function setDetector(id, on) {
      var el = $(id);
      el.textContent = on ? "Vehicle Detected" : "Clear";
      el.className = "status-text " + (on ? "detected" : "clear");
    }

    // ==========================================================
    // Slots (only when something changed)
    // ==========================================================
    S.onSlots = function (slots) {
      renderSlots(slots);
      renderReserved(slots);
      renderConflicts(slots);
      logChanges(slots);
    };

    function renderSlots(slots) {
      var box = $("parkingSlots");
      if (!slots.length) { box.innerHTML = '<p class="empty">No parking slots reported by the controller.</p>'; return; }
      box.innerHTML = slots.map(function (s) {
        var v = S.slotView(s);
        var hint = s.reserved ? (s.occupied ? "Reserved slot in use" : "Tap to unreserve") : "Tap to reserve";
        return '<button type="button" class="slot ' + v.cls + '" data-reserve="' + esc(s.number) + '" aria-label="Slot ' + esc(s.code) + ', ' + v.label + '. ' + hint + '">' +
          '<div class="s-top"><span class="mono code">' + esc(s.code) + '</span><svg class="ic ic-lg"><use href="#i-' + v.icon + '"/></svg></div>' +
          '<div class="s-bot"><span class="hint">' + hint + '</span><span class="slot-status">' + v.label + '</span></div></button>';
      }).join("");
    }

    function renderReserved(slots) {
      var reserved = slots.filter(function (s) { return s.reserved; });
      $("resCount").textContent = reserved.length + " Active";
      var list = $("reservationList");
      if (!reserved.length) {
        list.innerHTML = '<div class="empty">No active reservations. Pick a slot above to hold it for an upcoming arrival.</div>';
        return;
      }
      list.innerHTML = reserved.map(function (s) {
        return '<div class="res"><div class="who"><span class="chip chip-warning mono">' + esc(s.code) + '</span>' +
          '<div><p>Slot ' + esc(s.code) + ' reserved</p><p>' + (s.occupied ? "A vehicle is currently in this slot" : "Held for an upcoming arrival") + '</p></div></div>' +
          '<button type="button" class="btn btn-outline-s" data-reserve="' + esc(s.number) + '">Cancel</button></div>';
      }).join("");
    }

    function renderConflicts(slots) {
      var bad = slots.filter(function (s) { return s.reserved && s.occupied; });
      // If the conflict went away (vehicle left or reservation released), silence any running alarm
      if (alarmSlot !== null && !bad.some(function (s) { return String(s.number) === alarmSlot; })) { stopAlarm(); return; }
      var box = $("conflictBox");
      box.hidden = !bad.length;
      box.innerHTML = bad.map(function (s) {
        var ringing = alarmSlot === String(s.number);
        return '<section class="conflict' + (ringing ? " ringing" : "") + '" role="alert"><div class="body"><svg class="ic"><use href="#i-bell"/></svg><div>' +
          '<div class="row"><h2>Reserved Spot Occupied</h2><span class="chip chip-secondary">SLOT ' + esc(s.code) + '</span></div>' +
          '<p>' + (ringing ? "Alarm is sounding. Accept the vehicle to release the reservation, or stop the alarm." : 'A vehicle was detected in reserved slot ' + esc(s.code) + '. Sound the alarm, or accept the vehicle and release the reservation.') + '</p></div></div>' +
          '<div class="btns">' +
          '<button type="button" class="btn btn-secondary" data-alarm="' + esc(s.number) + '"><svg class="ic"><use href="#i-megaphone"/></svg>' + (ringing ? "Stop Alarm" : "Sound Alarm") + '</button>' +
          '<button type="button" class="btn btn-primary" data-reserve="' + esc(s.number) + '"><svg class="ic"><use href="#i-check"/></svg>Ignore / Accept</button>' +
          '</div></section>';
      }).join("");
    }

    // ==========================================================
    // Alarm (browser siren + optional /api/alarm call to the ESP32)
    // ==========================================================
    function startSiren() {
      try {
        var AC = window.AudioContext || window.webkitAudioContext;
        if (!AC) return;
        audioCtx = audioCtx || new AC();
        if (audioCtx.state === "suspended") audioCtx.resume();
        osc = audioCtx.createOscillator();
        var gain = audioCtx.createGain();
        gain.gain.value = 0.15;
        osc.type = "square";
        osc.frequency.value = 880;
        osc.connect(gain); gain.connect(audioCtx.destination);
        osc.start();
        var hi = false;
        sirenTimer = setInterval(function () { hi = !hi; if (osc) osc.frequency.value = hi ? 660 : 880; }, 400);
      } catch (e) {}
      clearTimeout(autoStop);
      autoStop = setTimeout(function () { stopAlarm(); S.setMessage("Alarm stopped automatically after 15 seconds.", "info"); }, 15000);
    }

    function stopAlarm() {
      clearInterval(sirenTimer); clearTimeout(autoStop);
      try { if (osc) osc.stop(); } catch (e) {}
      osc = null;
      var was = alarmSlot;
      alarmSlot = null;
      if (was !== null) {
        S.request("/api/alarm?slot=" + encodeURIComponent(was) + "&state=off", { method: "POST" }).catch(function () {});
        renderConflicts(S.slots);
      }
    }

    async function toggleAlarm(n) {
      n = String(n);
      var code = S.slotCode(n);
      if (alarmSlot === n) { stopAlarm(); S.setMessage("Alarm stopped for slot " + code + ".", "info"); return; }
      if (alarmSlot !== null) stopAlarm();
      alarmSlot = n;
      startSiren();
      renderConflicts(S.slots);
      S.setMessage("ALARM SOUNDED: unauthorized vehicle alert for reserved slot " + code + ".", "warning");
      try {
        var r = await S.request("/api/alarm?slot=" + encodeURIComponent(n) + "&state=on", { method: "POST" });
        var text = (await r.text()).trim();
        if (r.ok) { if (text) S.setMessage(text, "warning"); }
        else S.setMessage("Alarm sounding on this device only. The ESP32 has no /api/alarm endpoint (HTTP " + r.status + ").", "warning");
      } catch (e) {
        S.setMessage("Alarm sounding on this device only. Could not reach the ESP32.", "warning");
      }
    }

    function reserveSlot(n, btn) {
      if (alarmSlot === String(n)) stopAlarm();
      return S.send("/api/reserve?slot=" + encodeURIComponent(n), btn);
    }

    // ==========================================================
    // Slot status history (MySQL via ParkingRecordsController)
    // ==========================================================
    // Sensor-driven: a status change seen by this browser is saved; the first reading is only the baseline.
    function logChanges(slots) {
      var cur = {}, changes = [];
      slots.forEach(function (s) {
        var st = S.slotView(s).label;
        cur[s.number] = st;
        if (prevStatus && prevStatus[s.number] && prevStatus[s.number] !== st) changes.push({ slot_code: s.code, status: st });
      });
      prevStatus = cur;
      if (!changes.length) return;
      var now = new Date();   // the table stores date and time as this browser shows them
      S.api(ROUTES.history, "POST", {
        date: now.toLocaleDateString("en-US", { month: "short", day: "numeric", year: "numeric" }),
        time: now.toLocaleTimeString("en-GB", { hour: "2-digit", minute: "2-digit" }),
        changes: changes
      }).then(loadHistory).catch(function (e) { console.warn(e); });
    }

    function renderHist(rows) {
      $("histBody").innerHTML = rows.length ? rows.map(function (r) {
        return "<tr><td>" + esc(r.date) + "</td><td>" + esc(r.time) + "</td><td>" + esc(r.slot) + "</td><td>" + esc(r.status) + "</td></tr>";
      }).join("") : '<tr><td colspan="4" class="empty-row">No status changes recorded yet.</td></tr>';
    }

    async function loadHistory() {
      try { renderHist(await S.api(ROUTES.history)); } catch (e) { console.warn(e); }
    }

    // ==========================================================
    // Driver reservations (MySQL via ParkingRecordsController)
    // ==========================================================
    function renderRsv(list) {
      var b = $("rsvBody");
      if (!list.length) { b.innerHTML = '<tr><td colspan="8" class="empty-row">No reservations from drivers yet.</td></tr>'; return; }
      b.innerHTML = list.map(function (r) {
        var cls = { Pending: "pending", Confirmed: "confirmed", Cancelled: "cancelled" }[r.status] || "cancelled";
        var yes = '<button type="button" class="btn btn-primary sm" data-rs="' + r.id + '|Confirmed">Confirm</button>';
        var no = '<button type="button" class="btn btn-secondary sm" data-rs="' + r.id + '|Cancelled">Cancel</button>';
        var act = r.status === "Pending" ? yes + no : r.status === "Confirmed" ? no : "";
        var day = new Date(r.date + "T00:00").toLocaleDateString("en-US", { weekday: "short", month: "short", day: "numeric" });
        return "<tr><td>" + esc(r.ref) + "</td><td>" + esc(r.name) + "</td><td>" + esc(r.contact) + "</td><td>" + esc(r.slot_code) + "</td><td>" + day + "</td><td>" + esc(r.time) +
          '</td><td><span class="status-text ' + cls + '">' + esc(r.status) + '</span></td><td><div class="rs">' + act + "</div></td></tr>";
      }).join("");
    }

    async function loadReservations() {
      try { rsvList = await S.api(ROUTES.reservations); renderRsv(rsvList); } catch (e) { console.warn(e); }
    }

    async function setRsv(v) {
      var p = v.split("|"), r = rsvList.filter(function (x) { return String(x.id) === p[0]; })[0];
      if (!r) return;
      try {
        await S.api(ROUTES.status.replace("__ID__", r.id), "PATCH", { status: p[1] });
      } catch (e) { S.setMessage(e.message, "warning"); return; }
      // Release the slot on the ESP32, but only if it is still held (the endpoint toggles)
      if (p[1] === "Cancelled" && S.slots.some(function (s) { return String(s.number) === String(r.slot_number) && s.reserved; })) reserveSlot(r.slot_number);
      loadReservations();
    }

    // ==========================================================
    // Events
    // ==========================================================
    document.addEventListener("click", function (ev) {
      var c = ev.target.closest("[data-cmd]");
      if (c) { S.send("/api/gate/" + c.getAttribute("data-cmd"), c); return; }
      var a = ev.target.closest("[data-alarm]");
      if (a) { toggleAlarm(a.getAttribute("data-alarm")); return; }
      var r = ev.target.closest("[data-reserve]");
      if (r) { reserveSlot(r.getAttribute("data-reserve"), r); return; }
      var x = ev.target.closest("[data-rs]");
      if (x) setRsv(x.getAttribute("data-rs"));
    });

    // ==========================================================
    // Settings dialog
    // ==========================================================
    var dlg = $("settings"), ipInput = $("ipInput"), result = $("testResult");

    function showResult(text, good) {
      result.hidden = false;
      result.textContent = text;
      result.className = "result " + (good ? "good" : "bad");
    }
    function refreshCurrent() {
      var base = S.getBase();
      $("currentTarget").textContent = "Currently using: " + (base ? base : (location.protocol === "file:" ? "nothing (set an address)" : "this page's own server (" + location.host + ")"));
    }
    function openSettings() {
      ipInput.value = S.getBase();
      result.hidden = true;
      refreshCurrent();
      if (typeof dlg.showModal === "function") dlg.showModal(); else dlg.setAttribute("open", "");
      setTimeout(function () { ipInput.focus(); }, 0);
    }
    function closeSettings() { if (typeof dlg.close === "function") dlg.close(); else dlg.removeAttribute("open"); }

    async function testConnection() {
      var cand = S.normalize(ipInput.value);
      if (cand === null) { showResult("That does not look like a valid address. Try something like 192.168.1.50", false); return; }
      if (cand === "" && location.protocol === "file:") { showResult("This page was opened from a file, so it has no server of its own. Enter the ESP32 IP address.", false); return; }
      showResult("Testing " + (cand || location.host) + " ...", true);
      $("testBtn").disabled = true;
      try {
        var r = await S.request("/api/status", { target: cand });
        if (!r.ok) throw new Error("HTTP " + r.status);
        var d = await r.json();
        var n = Array.isArray(d.slots) ? d.slots.length : 0;
        showResult("Connected. Gate " + String(d.gate == null ? "unknown" : d.gate).toLowerCase() + ", " + n + " slot" + (n === 1 ? "" : "s") + " reported.", true);
      } catch (e) {
        var msg = "Could not reach the ESP32 at " + (cand || location.host) + ". Check the IP, make sure this device is on the same Wi-Fi network, and that CORS is enabled if this page is hosted elsewhere.";
        if (location.protocol === "https:" && /^http:/.test(cand)) msg = "Blocked: an https page cannot call an http address. Open this page over http or from the ESP32.";
        showResult(msg, false);
      } finally { $("testBtn").disabled = false; }
    }

    function saveAddress(value) {
      var v = S.normalize(value);
      if (v === null) { showResult("That does not look like a valid address. Try something like 192.168.1.50", false); return false; }
      S.setBase(v);
      S.setMessage(v ? "ESP32 address set to " + S.targetLabel() + "." : "Using this page's own server.", "info");
      S.poll();
      return true;
    }

    $("openSettings").addEventListener("click", openSettings);
    $("bannerSettings").addEventListener("click", openSettings);
    $("setClose").addEventListener("click", closeSettings);
    $("testBtn").addEventListener("click", testConnection);
    $("resetBtn").addEventListener("click", function () {
      if (location.protocol === "file:") { showResult("This page was opened from a file, so it has no server of its own. Enter the ESP32 IP address.", false); return; }
      ipInput.value = ""; saveAddress(""); closeSettings();
    });
    $("setForm").addEventListener("submit", function (ev) {
      ev.preventDefault();
      if (saveAddress(ipInput.value)) closeSettings();
    });
    dlg.addEventListener("click", function (ev) { if (ev.target === dlg) closeSettings(); }); // click on backdrop

    // ==========================================================
    // Start
    // ==========================================================
    S.start();
    renderHist(INITIAL.history);                       // tables come from MySQL (loaded by the controller)
    rsvList = INITIAL.reservations; renderRsv(rsvList);
    setInterval(function () { loadHistory(); loadReservations(); }, 5000);   // then refresh: new driver reservations, other guards' logs
    if (S.needsAddress()) openSettings();
  }

  // ==========================================================
  // 3) Driver page: slot picker + reservation form (MySQL)
  // ==========================================================
  function initDriver(cfg) {

    var ROUTES = { reservations: cfg.routes.reservations, predict: cfg.routes.predict };
    var lastFree = null;

    // ==========================================================
    // Slots (only when something changed)
    // ==========================================================
    S.onSlots = function (slots) {
      renderPicker(slots);     // picker first so renderSlots knows which slot is selected
      renderSlots(slots);
      renderPredSlots();
    };

    // Only free slots can be reserved. Rebuild the list only when the free slots change so an open dropdown is not reset.
    function renderPicker(slots) {
      var free = slots.filter(function (s) { return !s.reserved && !s.occupied; });
      var sel = $("resSelect"), btn = $("resBtn");
      var freeSig = free.map(function (s) { return s.number; }).join("|");
      if (lastFree !== freeSig) {
        lastFree = freeSig;
        var prev = sel.value;
        if (!free.length) {
          sel.innerHTML = '<option value="">No free slots</option>';
        } else {
          sel.innerHTML = free.map(function (s) { return '<option value="' + esc(s.number) + '">' + esc(s.code) + '</option>'; }).join("");
          if (free.some(function (s) { return String(s.number) === prev; })) sel.value = prev;
        }
      }
      sel.disabled = btn.disabled = !free.length;
    }

    function renderSlots(slots) {
      var box = $("parkingSlots"), picked = $("resSelect").value;
      if (!slots.length) { box.innerHTML = '<p class="empty">No parking slots reported by the controller.</p>'; return; }
      box.innerHTML = slots.map(function (s) {
        var v = S.slotView(s), ok = v.cls === "available", on = ok && picked === String(s.number);
        return '<div class="slot ' + v.cls + (on ? " sel" : "") + '"><div class="s-top"><span class="mono code">' + esc(s.code) + '</span><svg class="ic ic-lg"><use href="#i-' + v.icon + '"/></svg></div>' +
          '<div class="s-bot"><span class="hint">' + (ok ? "Free to reserve" : "Not available") + '</span><span class="slot-status">' + v.label + "</span></div>" +
          (ok ? '<button type="button" class="btn ' + (on ? "btn-primary" : "btn-tertiary") + '" data-pick="' + esc(s.number) + '">' + (on ? "Selected" : "Select") + "</button>" : "") + "</div>";
      }).join("");
    }

    // ==========================================================
    // Reservation form (saved to MySQL, then the slot is held on the ESP32)
    // ==========================================================
    function rsvMsg(text, good) { var m = $("rsvMsg"); m.textContent = text; m.className = "note " + (good ? "good" : "bad"); m.hidden = false; }


$("resForm").addEventListener("submit", async function (ev) {
    ev.preventDefault();

    var n = $("resSelect").value;
    var btn = $("resBtn");

    var s = S.slots.filter(function (x) {
        return String(x.number) === n;
    })[0];

    if (!n || !s || s.occupied || s.reserved) {
        rsvMsg("That slot is not available. Choose a free slot on the Dashboard.", false);
        return;
    }

    btn.disabled = true;

    try {
        // Submit reservation to Laravel and receive its response.
        var result = await S.api(ROUTES.reservations, "POST", {
            driver_name: $("drvName").value.trim(),
            contact: $("drvTel").value.trim(),
            slot_code: s.code,
            reservation_date: $("drvDate").value,
            reservation_time: $("drvTime").value
        });

        // Read Laravel's reservation and AI prediction.
        var rec = result.reservation;
        var ai = result.ai_prediction;

        // KEEP ORIGINAL ESP32 COMMUNICATION UNCHANGED.
        var held = await S.send("/api/reserve?slot=" + encodeURIComponent(n));

        // Build AI prediction message.
        var aiMessage = ai
            ? " AI Prediction: " + ai.predicted_status +
              " (" + ai.confidence + "% model score)."
            : " AI prediction unavailable.";

        // Display result.
        rsvMsg(
            held
                ? "Reservation submitted. Your Reservation ID is " +
                  rec.ref + ". Status: Pending." + aiMessage
                : "Reservation " + rec.ref +
                  " was saved, but the parking controller could not be reached to hold the slot. Please tell the guard." +
                  aiMessage,
            held
        );

        $("resForm").reset();
        renderSlots(S.slots);

    } catch (e) {
        rsvMsg(e.message, false);

    } finally {
        btn.disabled = !$("resSelect").value;
    }
});


    // ==========================================================
    // Parking Slot Prediction: POST ROUTES.predict (PredictionController) -> AI service -> saved in prediction_history
    // ==========================================================
    var predSlot = "", predSlotsSig = null;
    var predHist = (cfg.predictions || []).slice();      // latest rows of prediction_history, loaded by Laravel

    // Every slot can be predicted (it is about a future date), so list all slots the ESP32 reports.
    // Until it reports any, fall back to the list given in SPS_CONFIG.slots.
    function predCodes() {
      return S.slots.length ? S.slots.map(function (s) { return s.code; }) : (cfg.slots || []);
    }

    function renderPredSlots() {
      var codes = predCodes(), sig = codes.join("|");
      if (sig === predSlotsSig) return;                     // only rebuild when the list changes
      predSlotsSig = sig;
      if (codes.indexOf(predSlot) < 0) predSlot = codes[0] || "";
      $("predSlots").innerHTML = codes.length ? codes.map(function (c) {
        return '<label><input type="radio" name="predSlot" value="' + esc(c) + '"' + (c === predSlot ? " checked" : "") + '>' + esc(c) + "</label>";
      }).join("") : '<span class="sub">No parking slots available.</span>';
    }

    function longDate(iso) { return new Date(iso + "T00:00").toLocaleDateString("en-US", { month: "long", day: "numeric", year: "numeric" }); }
    function shortDate(iso) { return new Date(iso + "T00:00").toLocaleDateString("en-US", { month: "short", day: "numeric" }); }
    function isCancel(result) { return /cancel/i.test(result); }          // red for Cancelled, green for any other answer
    function fmtConf(c) { var n = Number(c); return (isFinite(n) ? Math.round(n * 10) / 10 : c) + "%"; }   // the AI already answers in percent

    // Plain-language explanation shown with every result. It is built from the answer itself (result, confidence,
    // slot, date), so it explains what the result means and how far to trust it; it does not claim to know the model's inner reasons.
    function explain(p) {
      var n = Number(p.confidence), cancel = isCancel(p.result);
      var level = !isFinite(n) ? "" : n >= 80 ? "high" : n >= 65 ? "moderate" : "low";
      var meaning = {
        high: "the model is quite sure of this outcome.",
        moderate: "the model leans towards this outcome, but it is not certain.",
        low: "this is close to a coin flip: the model is only slightly more sure of this outcome than the opposite one."
      };
      var lines = [
        "The AI model expects a reservation for slot <strong>" + esc(p.slot) + "</strong> on <strong>" + esc(longDate(p.date)) + "</strong> to be <strong>" + esc(p.result) + "</strong>.",
        "Its confidence is " + esc(fmtConf(p.confidence)) + (level ? " (" + level + "): " + meaning[level] : ".") + " Treat it as a guide, not a guarantee.",
        "The prediction is based on the parking slot and the date you chose.",
        cancel ? "Because a cancellation is predicted, consider another slot or date, or reserve only if your plans are secured."
               : "You can continue to the Reservation page to book this slot."
      ];
      return '<div class="why"><span class="cap"></span>' + lines.map(function (l) { return "<p>" + l + "</p>"; }).join("") + "</div>";
    }

  function showPred(p) {
  // Convert Approved to Confirmed for display
  var displayStatus = p.result === "Approved"
      ? "Confirmed"
      : p.result;

  $("predResult").innerHTML = '<div class="result"><span class="cap">The reservation is likely to get:</span>' +
    '<div class="verdict ' + (isCancel(displayStatus) ? "cancelled" : "approved") + '">' + esc(displayStatus) + "</div>" +
    '<div class="row"><span>Selected slot</span><strong>' + esc(p.slot) + "</strong></div>" +
    '<div class="row"><span>Reservation date</span><strong>' + esc(longDate(p.date)) + "</strong></div>" +
    '<div class="row"><span>Confidence</span><strong>' + esc(fmtConf(p.confidence)) + "</strong></div></div>" +
    explain({
      slot: p.slot,
      date: p.date,
      result: displayStatus,
      confidence: p.confidence
    });
}
    function predError(text) { $("predResult").innerHTML = '<p class="note bad" role="alert">' + esc(text) + "</p>"; }

    function renderPredHist() {
      $("predBody").innerHTML = predHist.length ? predHist.map(function (p) {
        var displayStatus = p.result === "Approved" ? "Confirmed" : p.result;
        return "<tr><td>" + esc(p.slot) + "</td><td>" + esc(shortDate(p.date)) + '</td><td class="' + (isCancel(displayStatus) ? "bad" : "ok") + '">' + esc(displayStatus) + '</td><td class="num">' + esc(fmtConf(p.confidence)) + "</td></tr>";
      }).join("") : '<tr><td colspan="4" class="empty-row">No predictions yet. Generate one above.</td></tr>';
    }

    $("predSlots").addEventListener("change", function (ev) { predSlot = ev.target.value; });

    $("predForm").addEventListener("submit", async function (ev) {
      ev.preventDefault();
      var date = $("predDate").value, btn = $("predBtn");
      if (!predSlot || !date) { predError("Choose a parking slot and a date first."); return; }
      btn.disabled = true; btn.textContent = "Generating...";
      $("predResult").innerHTML = '<p class="sub">Asking the AI model...</p>';
      try {
        var p = await S.api(ROUTES.predict, "POST", { slot_code: predSlot, date: date });   // Laravel saves it in prediction_history
        showPred(p);
        predHist.unshift(p);
        if (predHist.length > 10) predHist.pop();
        renderPredHist();
      } catch (e) {
        predError(e.message);
      } finally {
        btn.disabled = false; btn.textContent = "Generate Prediction";
      }
    });

    // ==========================================================
    // Events + start
    // ==========================================================
    document.addEventListener("click", function (ev) {
      var b = ev.target.closest("[data-pick]");
      if (b) { $("resSelect").value = b.getAttribute("data-pick"); renderSlots(S.slots); }
    });
    $("resSelect").addEventListener("change", function () { renderSlots(S.slots); });
    S.onPage = function (p) { if (p !== "res") $("rsvMsg").hidden = true; };

    var now = new Date(); now.setMinutes(now.getMinutes() - now.getTimezoneOffset());   // today in the driver's own timezone
    var today = now.toISOString().slice(0, 10);
    $("drvDate").min = today;
    $("predDate").min = today; $("predDate").value = today;
    renderPredSlots(); renderPredHist();

    S.start();
  }

  // ==========================================================
  // Start the page that matches the role set by the index file
  // ==========================================================
  var cfg = window.SPS_CONFIG || {};
  if (cfg.role === "Guard") initGuard(cfg);
  else if (cfg.role === "Driver") initDriver(cfg);
})();
