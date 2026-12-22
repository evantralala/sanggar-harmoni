{
  const $ = (id) => document.getElementById(id);
  const data = JSON.parse($("concert-data").textContent || "{}");
  const T = window.I18N || {};
  const t = (key, rep = {}) => String(T[key] || key).replace(/:(\w+)/g, (m, k) => (k in rep ? rep[k] : m));
  const reduceMotion = matchMedia("(prefers-reduced-motion: reduce)").matches;

  const esc = (v) => String(v ?? "")
    .replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;").replace(/'/g, "&#39;");
  const roman = (n) => ["I", "II", "III", "IV", "V", "VI", "VII", "VIII"][n - 1] || String(n);
  const RT_SIZES = [10, 12, 14, 16, 18, 20, 24, 28, 32, 36, 48];
  const RT_TAGS = { strong: "strong", b: "strong", em: "em", i: "em", u: "u" };
  const RT_DROP = ["script", "style", "iframe", "object", "embed", "noscript", "template", "svg", "math", "img", "video", "audio", "form", "input", "button", "select", "textarea"];
  const rtInline = (node) => [...node.childNodes].map((c) => {
    if (c.nodeType === 3) return esc(c.nodeValue.replace(/\u00a0/g, " "));
    if (c.nodeType !== 1) return "";
    const tag = c.tagName.toLowerCase();
    if (RT_DROP.includes(tag)) return "";
    if (tag === "br") return "<br>";
    const inner = rtInline(c);
    const m = /font-size\s*:\s*(\d+)px/i.exec(c.getAttribute("style") || "");
    const sized = (h) => (m && RT_SIZES.includes(Number(m[1])) && h ? `<span style="font-size: ${m[1]}px">${h}</span>` : h);
    if (RT_TAGS[tag]) return inner ? sized(`<${RT_TAGS[tag]}>${inner}</${RT_TAGS[tag]}>`) : "";
    if (tag === "span") return sized(inner);
    return inner;
  }).join("");
  const rich = (html) => {
    const src = String(html || "").trim();
    if (!src) return "";
    const body = new DOMParser().parseFromString(`<div>${src}</div>`, "text/html").body.firstChild;
    return [...body.childNodes].map((n) => {
      if (n.nodeType === 1 && n.tagName.toLowerCase() === "p") {
        const a = /text-align\s*:\s*(left|center|right|justify)/i.exec(n.getAttribute("style") || "");
        return `<p${a ? ` style="text-align: ${a[1].toLowerCase()}"` : ""}>${rtInline(n) || "<br>"}</p>`;
      }
      const inner = n.nodeType === 1 ? rtInline({ childNodes: [n] }) : (n.nodeType === 3 ? esc(n.nodeValue) : "");
      return inner.trim() ? `<p>${inner}</p>` : "";
    }).join("");
  };
  const plain = (html) => new DOMParser().parseFromString(`<div>${html || ""}</div>`, "text/html").body.textContent.trim();
  const link = (url, inner) => url ? `<a href="${esc(url)}" target="_blank" rel="noopener">${inner}</a>` : inner;
  const list = (a) => a.length < 2 ? a.join("") : `${a.slice(0, -1).join(", ")}, ${t("dan")} ${a[a.length - 1]}`;
  const set = (id, html) => { const el = $(id); if (el) el.innerHTML = html; return el; };

  const SVG = {
    person: `<svg class="ph" viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="36" r="15" fill="none" stroke="currentColor" stroke-width="1.2"/><path d="M20 92c2-20 14-32 30-32s28 12 30 32" fill="none" stroke="currentColor" stroke-width="1.2"/><path d="M50 6l1.4 4.6L56 12l-4.6 1.4L50 18l-1.4-4.6L44 12l4.6-1.4z" fill="currentColor"/></svg>`,
    group: `<svg class="ph" viewBox="0 0 160 100" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width="1.2"><circle cx="40" cy="44" r="11"/><path d="M18 92c2-15 11-24 22-24s20 9 22 24"/><circle cx="120" cy="44" r="11"/><path d="M98 92c2-15 11-24 22-24s20 9 22 24"/><circle cx="80" cy="38" r="13"/><path d="M54 92c2-18 13-28 26-28s24 10 26 28"/></g><path d="M80 4l1.4 4.6L86 10l-4.6 1.4L80 16l-1.4-4.6L74 10l4.6-1.4z" fill="currentColor"/></svg>`,
    plus: `<svg class="song-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linecap="round"/></svg>`,
    instagram: `<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="17" height="17" rx="5" fill="none" stroke="currentColor" stroke-width="1.5"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.5"/><circle cx="17.2" cy="6.8" r="1.1" fill="currentColor"/></svg>`,
    youtube: `<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.5" y="5.5" width="19" height="13" rx="4" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M10 9l5 3-5 3z" fill="currentColor"/></svg>`,
    tiktok: `<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4v10.5a3.5 3.5 0 11-3-3.46M14 4c.4 2.6 2.2 4.2 5 4.4" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linecap="round"/></svg>`,
    facebook: `<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 8h2.5V4.5H14A4 4 0 0010 8.5V11H7.5v3.5H10V21h3.5v-6.5H16l.5-3.5h-3V8.8c0-.5.3-.8.5-.8z" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/></svg>`,
    whatsapp: `<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20l1.2-3.9A8 8 0 1112 20a8 8 0 01-3.9-1z" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/><path d="M9 9.5c.3 2 2 4 4.5 4.8l1.3-1.2 1.7.8c-.2 1-.9 1.7-2 1.7-3 0-6.5-3.5-6.5-6.4 0-1.1.7-1.8 1.7-2l.8 1.7z" fill="currentColor"/></svg>`,
    link: `<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 14a4 4 0 005.7 0l3-3a4 4 0 00-5.7-5.7l-1 1M14 10a4 4 0 00-5.7 0l-3 3a4 4 0 005.7 5.7l1-1" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linecap="round"/></svg>`
  };
  const photo = (src, name, kind = "person", extra = "") =>
    `<div class="photo ${extra}">${src ? `<img src="${esc(src)}" alt="${esc(t("Foto :name", { name }))}" loading="lazy" decoding="async">` : SVG[kind]}</div>`;
  const count = (arr, fn) => (arr || []).reduce((n, x) => n + fn(x), 0);

  const opt = (key, name) => {
    const s = (data.sections || []).find((x) => x.key === key);
    return !s || !s.options || s.options[name] !== false;
  };

  function songGroups() {
    let n = 0;
    return (data.program || []).filter((b) => b.type !== "intermission").map((b) => {
      n += 1;
      return { num: n, title: b.title, items: (b.items || []).filter((it) => it.song && it.song.show) };
    }).filter((g) => g.items.length);
  }

  function autoEyebrows() {
    const people = (groups) => count(groups, (g) => (g.people || []).length);
    const sg = songGroups();
    const auto = {
      songs: sg.length ? t(":n lagu dalam :m sesi", { n: count(sg, (g) => g.items.length), m: sg.length }) : "",
      soloists: list((data.soloists || []).map((s) => s.role).filter(Boolean)),
      members: (data.members || []).length && opt("members", "showCount") ? t(":n penyanyi dalam :m kelompok suara", { n: people(data.members), m: data.members.length }) : "",
      accompanists: (data.accompanists || []).length && opt("accompanists", "showCount") ? t(":n pemusik", { n: people(data.accompanists) }) : "",
      officials: (data.officials || []).length && opt("officials", "showCount") ? t(":n orang", { n: people(data.officials) }) : "",
    };
    document.querySelectorAll(".eyebrow[data-auto]").forEach((el) => {
      const key = el.dataset.auto;
      if (key && auto[key]) el.textContent = auto[key];
    });
  }

  function setupHero() {
    const theme = data.theme || {};
    const saveData = navigator.connection && navigator.connection.saveData;
    const v = $("heroVideo");
    if (v && !reduceMotion && !saveData) {
      v.src = v.dataset.src;
      v.autoplay = true;
      const p = v.play(); if (p && p.catch) p.catch(() => {});
    }
    const yt = $("heroYt");
    if (yt && !reduceMotion && !saveData) heroYoutube(yt);
    if (theme.sparkles !== false && !reduceMotion) { sparkles($("sparkles"), 22); sparkles($("sparkles2"), 12); }
  }

  function heroYoutube(box) {
    const id = box.dataset.id;
    const holder = document.createElement("div");
    box.appendChild(holder);
    let player = null;
    let timer = null;
    let shown = false;
    const show = (on) => {
      if (on === shown) return;
      shown = on;
      clearTimeout(timer);
      if (on) timer = setTimeout(() => box.classList.add("ready"), 500);
      else box.classList.remove("ready");
    };
    const watch = () => {
      if (!player || !player.getDuration) return;
      const d = player.getDuration();
      const c = player.getCurrentTime();
      if (d > 2 && d - c < 0.7) { show(false); player.seekTo(0, true); player.playVideo(); }
    };
    const start = () => {
      player = new YT.Player(holder, {
        videoId: id,
        host: "https://www.youtube-nocookie.com",
        playerVars: { autoplay: 1, mute: 1, controls: 0, playsinline: 1, rel: 0, modestbranding: 1, iv_load_policy: 3, disablekb: 1, fs: 0, cc_load_policy: 0 },
        events: {
          onReady: (e) => {
            const f = e.target.getIframe();
            f.setAttribute("tabindex", "-1");
            f.setAttribute("title", t("Video bumper"));
            e.target.mute();
            e.target.playVideo();
            setInterval(watch, 250);
          },
          onStateChange: (e) => {
            if (e.data === YT.PlayerState.PLAYING) show(true);
            else show(false);
            if (e.data === YT.PlayerState.ENDED) e.target.seekTo(0, true);
            if (e.data === YT.PlayerState.ENDED || e.data === YT.PlayerState.PAUSED) e.target.playVideo();
          },
        },
      });
    };
    if (window.YT && window.YT.Player) return start();
    const prev = window.onYouTubeIframeAPIReady;
    window.onYouTubeIframeAPIReady = () => { if (prev) prev(); start(); };
    const tag = document.createElement("script");
    tag.src = "https://www.youtube.com/iframe_api";
    document.head.appendChild(tag);
  }

  function sparkles(box, n) {
    if (!box) return;
    const r = (a, b) => (a + Math.random() * (b - a)).toFixed(2);
    box.innerHTML = Array.from({ length: n }, () =>
      `<i style="left:${r(0, 100)}%;--s:${r(3, 9)}px;--d:${r(10, 22)}s;--delay:-${r(0, 22)}s;--o:${r(.3, .85)};--x:${r(-60, 60)}px"></i>`).join("");
  }

  function setupCountdown() {
    const m = data.meta || {};
    const el = $("countdown");
    if (!el || !m.startAt) return;
    const start = new Date(m.startAt);
    if (isNaN(start)) return;
    const end = new Date(start.getTime() + (Number(m.durationMinutes) || 120) * 60000);
    const tick = () => {
      const now = new Date();
      const days = Math.round((new Date(start.toDateString()) - new Date(now.toDateString())) / 86400000);
      const mins = Math.floor((start - now) / 60000);
      if (now < start) el.textContent = days > 1 ? t(":n hari lagi", { n: days }) : days === 1 ? t("Besok") : mins >= 60 ? t("Hari ini, :n jam lagi", { n: Math.floor(mins / 60) }) : t(":n menit lagi", { n: mins });
      else if (now < end) el.textContent = t("Konser sedang berlangsung");
      else el.textContent = "";
      el.hidden = !el.textContent;
    };
    tick(); setInterval(tick, 30000);
  }

  function renderRules() {
    const el = $("rulesList");
    if (el && !opt("rules", "showNumbers")) el.classList.add("no-num");
    set("rulesList", (data.houseRules || []).map((r) => `<li><strong>${esc(r.title)}</strong>${r.text ? `<div class="rt" lang="id">${rich(r.text)}</div>` : ""}</li>`).join(""));
  }

  function renderProgram() {
    let n = 0;
    const showComposer = opt("program", "showComposer"), showPerformer = opt("program", "showPerformer");
    set("programList", (data.program || []).map((b) => {
      if (b.type === "intermission") {
        const bt = !b.title || b.title.trim() === "Istirahat" ? t("Istirahat") : b.title;
        const mins = /^\s*(\d+)\s*menit\s*$/.exec(b.time || "");
        const bTime = mins ? t(":n menit", { n: mins[1] }) : b.time;
        return `<div class="prog-break">${esc(bt)}${b.time && b.showTime !== false ? ` <small>${esc(bTime)}</small>` : ""}</div>`;
      }
      n += 1;
      return `
        <article class="prog-session">
          <div class="prog-head">
            <span class="prog-num" aria-hidden="true">${roman(n)}</span>
            <h3 class="prog-title">${esc(b.title)}</h3>
            ${b.time && b.showTime !== false ? `<p class="prog-time">${esc(t("mulai :time", { time: b.time }))}</p>` : ""}
          </div>
          <ol class="prog-items">
            ${(b.items || []).map((it) => `
              <li>
                <span class="prog-no">${esc(it.no)}</span>
                <span class="leader"><span class="t">${esc(it.title)}</span>${it.composer && showComposer ? `<span class="dots"></span><span class="c">${esc(it.composer)}</span>` : ""}</span>
                ${it.performer && showPerformer ? `<span class="prog-who">${esc(it.performer)}</span>` : ""}
              </li>`).join("")}
          </ol>
        </article>`;
    }).join(""));
  }

  function renderAbout() {
    const body = (data.about || {}).body || "";
    const el = set("aboutText", rich(body));
    if (el) { el.classList.add("rt"); el.lang = "id"; }
    const first = el && el.firstElementChild;
    const flowing = first && ["", "left", "justify"].includes(first.style.textAlign);
    if (el && flowing && plain(body) && !/^\[/.test(plain(body))) el.classList.add("dropcap");
  }

  function renderSongs() {
    const o = { no: opt("songs", "showNumber"), kind: opt("songs", "showKind"), tr: opt("songs", "showTranslation"), ref: opt("songs", "showScripture"), note: opt("songs", "showNotes") };
    const el = set("songList", songGroups().map((g) => `
      <div class="song-group">
        <h3 class="song-group-title">${esc(g.title ? t("Sesi :n: :title", { n: roman(g.num), title: g.title }) : t("Sesi :n", { n: roman(g.num) }))}</h3>
        ${g.items.map((it) => {
          const s = it.song;
          const head = `
              <span class="song-no">${o.no ? esc(it.no) : ""}</span>
              <span><span class="song-title">${esc(it.title)}</span>${o.kind && (s.type || s.voice) ? `<span class="song-kind">${[s.type, s.voice].filter(Boolean).map(esc).join(", ")}</span>` : ""}</span>`;
          const body = [
            s.lyrics || (s.translation && o.tr) ? `<div class="song-cols">
                ${s.lyrics ? `<div><h4>${esc(t("Lirik"))}</h4><p class="lyric">${esc(s.lyrics)}</p></div>` : ""}
                ${s.translation && o.tr ? `<div><h4>${esc(t("Terjemahan"))}</h4><p class="lyric tr">${esc(s.translation)}</p></div>` : ""}
              </div>` : "",
            s.scripture && o.ref ? `<p class="song-ref">${esc(s.scripture)}</p>` : "",
            s.notes && o.note ? `<div class="song-note rt" lang="id">${rich(s.notes)}</div>` : "",
          ].join("");
          if (!body) return `<div class="song song-plain"><div class="song-head">${head}</div></div>`;
          return `
          <details class="song">
            <summary>${head}
              ${SVG.plus}
            </summary>
            <div class="song-body">${body}</div>
          </details>`;
        }).join("")}
      </div>`).join(""));
    const btn = $("toggleAll");
    if (!el || !btn) return;
    btn.addEventListener("click", () => {
      const all = [...el.querySelectorAll("details")];
      const openAll = all.some((d) => !d.open);
      all.forEach((d) => (d.open = openAll));
      btn.textContent = openAll ? t("Tutup semua") : t("Buka semua");
    });
  }

  const eyebrowOf = (id, fallback) => esc(($(id) && $(id).dataset.eyebrow) || fallback || "");

  const notes = (p) => (p.notes || []).length ? `<ul class="p-notes">${p.notes.map((n) => `<li>${esc(n)}</li>`).join("")}</ul>` : "";

  function renderComposers() {
    const eb = eyebrowOf("composer");
    const ph = opt("composer", "showPhoto"), yrs = opt("composer", "showYears");
    set("composerBox", (data.composers || []).map((c) => `
      <div class="feature${ph ? "" : " no-photo"}">
        ${ph ? photo(c.photo, c.name) : ""}
        <div>
          ${eb ? `<p class="eyebrow">${eb}</p>` : ""}
          <h2 class="h2">${esc(c.name)}</h2>
          ${notes(c)}
          ${c.years && yrs ? `<p class="feature-meta">${esc(c.years)}</p>` : ""}
          <div class="prose rt" lang="id">${rich(c.bio)}</div>
        </div>
      </div>`).join(""));
  }

  function renderChoir() {
    const c = data.choir || {};
    const eb = eyebrowOf("choir");
    const ph = opt("choir", "showPhoto");
    set("choirBox", `
      <div class="feature flip${ph ? "" : " no-photo"}">
        ${ph ? photo(c.photo, c.name, "group", "wide") : ""}
        <div>
          ${eb ? `<p class="eyebrow">${eb}</p>` : ""}
          <h2 class="h2">${esc(c.name)}</h2>
          <div class="prose rt" lang="id">${rich(c.bio)}</div>
        </div>
      </div>`);
  }

  function renderConductors() {
    const eb = $("conductor") && $("conductor").dataset.eyebrow;
    const ph = opt("conductor", "showPhoto");
    set("conductorList", (data.conductors || []).map((p) => `
      <div class="feature${ph ? "" : " no-photo"}">
        ${ph ? photo(p.photo, p.name) : ""}
        <div>
          <p class="eyebrow">${esc(p.role || eb || "")}</p>
          <h2 class="h2">${esc(p.name)}</h2>
          ${notes(p)}
          <blockquote class="prose rt" lang="id">${rich(p.bio)}</blockquote>
        </div>
      </div>`).join(""));
  }

  function renderSoloists() {
    const ph = opt("soloists", "showPhoto"), bio = opt("soloists", "showBio");
    const el = set("soloistList", (data.soloists || []).map((p) => `
      <article class="person">
        ${ph ? photo(p.photo, p.name) : ""}
        <div>
          ${p.role ? `<p class="eyebrow">${esc(p.role)}</p>` : ""}
          <h3>${esc(p.name)}</h3>
          ${notes(p)}
          ${p.bio && bio ? `<div class="bio rt" lang="id">${rich(p.bio)}</div>` : ""}
        </div>
      </article>`).join(""));
    if (el && (data.soloists || []).length > 1) el.insertAdjacentHTML("afterend", `<p class="swipe-hint">${esc(t("Geser untuk melihat solois lainnya"))}</p>`);
  }

  const initials = (n) => String(n || "").trim().split(/\s+/).slice(0, 2).map((w) => w[0] || "").join("").toUpperCase();
  const memberGroup = (g, showPhotos, hideEmpty) => {
    const people = g.people || [];
    const head = hideEmpty && !String(g.group || "").trim() ? "" : `<h3>${esc(g.group)} <small>${esc(t(":n orang", { n: people.length }))}</small></h3>`;
    if (!showPhotos) {
      return `
        <div class="m-group plain-names">
          ${head}
          <ul class="plain">${people.map((p) => `<li>${esc(p.name)}${p.leader ? ` <span class="star" aria-label="${esc(t("pemimpin"))}">*</span>` : ""}${notes(p)}</li>`).join("")}</ul>
        </div>`;
    }
    return `
      <div class="m-group">
        ${head}
        <ul class="m-grid">
          ${people.map((p) => `
            <li class="m-card${p.leader ? " is-lead" : ""}">
              <div class="m-photo">${p.photo
                ? `<img src="${esc(p.photo)}" alt="${esc(t("Foto :name", { name: p.name }))}" loading="lazy" decoding="async">`
                : `<span aria-hidden="true">${esc(initials(p.name))}</span>`}</div>
              <p class="m-name">${esc(p.name)}${p.leader ? ` <span class="star" aria-label="${esc(t("pemimpin suara"))}">*</span>` : ""}</p>
              ${notes(p)}
            </li>`).join("")}
        </ul>
      </div>`;
  };

  function renderRosters() {
    ["members", "accompanists", "officials"].forEach((key) => {
      const box = $({ members: "memberList", accompanists: "accompList", officials: "officialList" }[key]);
      if (!box) return;
      const showPhotos = opt(key, "showPhotos");
      box.classList.toggle("names-only", !showPhotos);
      box.innerHTML = (data[key] || []).map((g) => memberGroup(g, showPhotos, key === "officials")).join("");
    });
  }

  function renderFooter() {
    const f = data.footer || {};
    set("socialList", (f.socials || []).filter((s) => s.url).map((s) => {
      const icon = SVG[String(s.name).toLowerCase()] || SVG.link;
      return `<li><a href="${esc(s.url)}" target="_blank" rel="noopener" aria-label="${esc(s.name)}">${icon}</a></li>`;
    }).join(""));
    set("contactList", (f.contacts || []).map((c) =>
      `<li><span class="contact-label">${esc(c.label)}:</span> ${link(c.url, esc(c.value))}</li>`).join(""));
    set("sponsorList", (f.sponsors || []).filter((s) => s.visible !== false).map((s) =>
      `<li>${link(s.url, s.logo ? `<img src="${esc(s.logo)}" alt="${esc(s.name)}" loading="lazy">` : esc(s.name))}</li>`).join(""));
  }

  function setupRail() {
    const rail = $("rail");
    const sections = [...document.querySelectorAll("main > section[data-nav]")];
    if (!rail || !sections.length) return;
    rail.innerHTML = `<ul>${sections.map((s) =>
      `<li><a href="#${s.id}" data-id="${s.id}" aria-label="${esc(s.dataset.nav)}"><span class="lbl">${esc(s.dataset.nav)}</span><span class="dot"></span></a></li>`).join("")}</ul>`;

    const links = new Map([...rail.querySelectorAll("a")].map((a) => [a.dataset.id, a]));
    let peekTimer;
    const peek = () => { rail.classList.add("peek"); clearTimeout(peekTimer); peekTimer = setTimeout(() => rail.classList.remove("peek"), 1600); };

    const spy = new IntersectionObserver((entries) => {
      entries.forEach((en) => {
        if (!en.isIntersecting) return;
        links.forEach((a) => a.classList.remove("active"));
        const a = links.get(en.target.id);
        if (a) { a.classList.add("active"); peek(); }
      });
    }, { rootMargin: "-45% 0px -50% 0px" });
    sections.forEach((s) => spy.observe(s));

    const touch = matchMedia("(hover: none)").matches;
    rail.addEventListener("click", (e) => {
      const a = e.target.closest("a");
      if (!a) return;
      if (touch && !rail.classList.contains("open")) {
        e.preventDefault();
        rail.classList.add("open");
        return;
      }
      rail.classList.remove("open");
    });
    document.addEventListener("click", (e) => { if (!e.target.closest("#rail")) rail.classList.remove("open"); });
  }

  function setupScrollUI() {
    const bar = $("topbar"), prog = $("progress"), top = $("toTop"), rail = $("rail");
    let ticking = false;
    const update = () => {
      const y = window.scrollY, max = document.documentElement.scrollHeight - innerHeight;
      bar.classList.toggle("solid", y > 40);
      top.classList.toggle("show", y > innerHeight * 1.2);
      if (rail) rail.classList.toggle("on", y > innerHeight * 0.6);
      prog.style.transform = `scaleX(${max > 0 ? Math.min(1, y / max) : 0})`;
      ticking = false;
    };
    addEventListener("scroll", () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
    update();
  }

  function setupReveal() {
    if (reduceMotion) return;
    const rev = new IntersectionObserver((entries) => {
      entries.forEach((en) => { if (en.isIntersecting) { en.target.classList.add("in"); rev.unobserve(en.target); } });
    }, { rootMargin: "0px 0px -8% 0px" });
    document.querySelectorAll(".sec-head, .prog-session, .feature, .about-text, .greeting")
      .forEach((el) => { el.classList.add("reveal"); rev.observe(el); });
  }

  function syllables(word) {
    const low = word.toLowerCase();
    const isV = (c) => "aiueoéè".includes(c);
    const units = [];
    for (let i = 0; i < low.length;) {
      const two = low.slice(i, i + 2);
      const len = ["ng", "ny", "kh", "sy"].includes(two) ? 2 : 1;
      units.push({ at: i, v: isV(low[i]), len });
      i += len;
    }
    const cuts = [];
    for (let i = 0; i < units.length; i++) {
      if (!units[i].v) continue;
      let j = i + 1;
      while (j < units.length && !units[j].v) j++;
      if (j >= units.length) break;
      const cons = j - i - 1;
      if (cons === 1) cuts.push(units[i + 1].at);
      else if (cons >= 2) cuts.push(units[i + 2].at);
      i = j - 1;
    }
    let out = "", last = 0;
    cuts.filter((c) => c >= 3 && word.length - c >= 3).forEach((c) => { out += word.slice(last, c) + "\u00AD"; last = c; });
    return out + word.slice(last);
  }

  function hyphenate() {
    document.querySelectorAll('.rt[lang="id"]').forEach((el) => {
      const walk = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
      const nodes = [];
      while (walk.nextNode()) nodes.push(walk.currentNode);
      nodes.forEach((n) => { n.nodeValue = n.nodeValue.replace(/[A-Za-zÀ-ÿ]{7,}/g, syllables); });
    });
  }

  autoEyebrows();
  setupHero();
  setupCountdown();
  renderRules();
  renderProgram();
  renderAbout();
  renderSongs();
  renderComposers();
  renderChoir();
  renderConductors();
  renderSoloists();
  renderRosters();
  renderFooter();
  hyphenate();
  setupRail();
  setupScrollUI();
  setupReveal();
}
