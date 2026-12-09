document.addEventListener("alpine:init", () => {
  window.Alpine.directive("sortable", (el, { expression }, { evaluate, cleanup }) => {
    if (!window.Sortable) return;
    const sortable = window.Sortable.create(el, {
      handle: ".drag",
      draggable: ".sort-item",
      animation: 180,
      delay: 120,
      delayOnTouchOnly: true,
      ghostClass: "sort-ghost",
      chosenClass: "sort-chosen",
      dragClass: "sort-drag",
      onEnd(evt) {
        const from = evt.oldDraggableIndex, to = evt.newDraggableIndex;
        if (from == null || to == null || from === to) return;
        const item = evt.item, parent = evt.from;
        item.remove();
        const rest = parent.querySelectorAll(":scope > .sort-item");
        if (rest[from]) parent.insertBefore(item, rest[from]);
        else if (rest.length) rest[rest.length - 1].after(item);
        else parent.appendChild(item);
        const list = evaluate(expression);
        const [moved] = list.splice(from, 1);
        list.splice(to, 0, moved);
      },
    });
    cleanup(() => sortable.destroy());
  });
});
window.concertAdmin = function () {
  const boot = JSON.parse(document.getElementById("admin-boot").textContent);
  const csrf = document.querySelector('meta[name="csrf-token"]').content;
  let seq = 0;
  const key = () => `k${Date.now().toString(36)}${(seq++).toString(36)}`;

  const keyify = (v) => {
    if (Array.isArray(v)) return v.map(keyify);
    if (v && typeof v === "object") {
      const o = {};
      for (const [k, val] of Object.entries(v)) o[k] = keyify(val);
      if (!o._k) o._k = key();
      return o;
    }
    return v;
  };
  const strip = (v) => {
    if (Array.isArray(v)) return v.map(strip);
    if (v && typeof v === "object") {
      const o = {};
      for (const [k, val] of Object.entries(v)) if (k !== "_k" && k !== "_bulk") o[k] = strip(val);
      return o;
    }
    return v;
  };

  const loadedFonts = new Set();

  return {
    data: keyify(boot.data),
    name: boot.name,
    live: boot.live,
    unpublished: boot.unpublished,
    presets: boot.presets,
    customThemes: boot.customThemes || [],
    glyphs: boot.glyphs || {},
    fonts: boot.fonts,
    urls: boot.urls,
    tab: boot.tabs.includes(location.hash.slice(1)) ? location.hash.slice(1) : "acara",
    saving: false,
    publishing: false,
    dirty: false,
    status: "",
    statusType: "",
    progress: {},

    init() {
      this.$watch("data", () => { this.dirty = true; }, { deep: true });
      this.$watch("name", () => { this.dirty = true; });
      this.$watch("tab", (t) => { history.replaceState(null, "", `#${t}`); window.scrollTo({ top: 0 }); });
      ["headingFont", "bodyFont", "accentFont"].forEach((f) => this.loadFont(this.data.theme[f]));

      this.$watch("data.theme", () => this.paintAdmin(), { deep: true });
      window.addEventListener("beforeunload", (e) => { if (this.dirty) { e.preventDefault(); e.returnValue = ""; } });
      window.addEventListener("keydown", (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "s") { e.preventDefault(); this.save(); }
      });
    },

    add(list, item) { list.push(keyify(JSON.parse(JSON.stringify(item)))); },
    remove(list, i, what = t("item ini")) { if (confirm(t("Hapus :what?", { what }))) list.splice(i, 1); },
    duplicate(list, i) { list.splice(i + 1, 0, keyify(strip(JSON.parse(JSON.stringify(list[i]))))); },

    bulkAdd(g) {
      const lines = String(g._bulk || "").split("\n").map((l) => l.trim()).filter(Boolean);
      lines.forEach((l) => g.people.push(keyify({ name: l.replace(/\s*\*$/, ""), photo: "", leader: /\*$/.test(l), })));
      g._bulk = "";
      if (lines.length) this.flash(t(":n anggota ditambahkan. Jangan lupa Simpan.", { n: lines.length }), "ok");
    },

    sectionName(k) {
      return {
        rules: t("Tata Tertib"), program: t("Program"), about: t("Tentang Karya"), songs: t("Lagu & Makna"),
        composer: t("Komposer"), choir: t("Profil Choir"), conductor: t("Konduktor"), soloists: t("Solois"),
        members: t("Anggota Choir"), accompanists: t("Pengiring"),
      }[k] || k;
    },
    optKeys(s) { return Object.keys(s.options || {}).filter((k) => k !== "_k"); },
    optionLabel(name) {
      return {
        showNumbers: t("Nomor urut"), showComposer: t("Nama komposer"), showPerformer: t("Nama pengisi"),
        showNumber: t("Nomor lagu"), showKind: t("Jenis & suara (Chorus, SATB)"), showTranslation: t("Terjemahan"),
        showScripture: t("Sumber / keterangan"), showNotes: t("Catatan makna"), showPhoto: t("Foto"), showYears: t("Tahun hidup"),
        showBio: t("Bio"), showPhotos: t("Foto"), showCount: t("Jumlah orang (label otomatis)"),
      }[name] || name;
    },
    nameTitled(k) { return ["composer", "choir", "conductor"].includes(k); },
    autoEyebrow(k) { return ["program", "songs", "soloists", "members", "accompanists"].includes(k); },

    applyPreset(p, id) {
      if (!p) return;
      const t = this.data.theme;
      ["bg", "bgSoft", "card", "ink", "accent", "headingFont", "bodyFont", "accentFont", "ornament", "sparkles", "grain",
        "icon", "iconOwnColor", "iconBg", "iconColor"]
        .forEach((k) => { if (p[k] !== undefined) t[k] = p[k]; });

      if (p.ornamentImage !== undefined) t.ornamentImage = p.ornamentImage;
      if (p.ornamentStrength !== undefined) t.ornamentStrength = p.ornamentStrength;

      if (p.icon === undefined) Object.assign(t, { icon: "auto", iconOwnColor: false, iconBg: p.bg, iconColor: p.accent });
      t.preset = id;
      ["headingFont", "bodyFont", "accentFont"].forEach((f) => this.loadFont(t[f]));
    },

    iconGlyph() {
      const t = this.data.theme;
      if (t.icon !== "auto") return t.icon;
      return ["lebaran", "paskah", "jepang", "merdeka"].includes(t.ornament) ? t.ornament : "star";
    },
    iconBg() { return this.data.theme.iconOwnColor ? this.data.theme.iconBg : this.data.theme.bg; },
    iconFg() { return this.data.theme.iconOwnColor ? this.data.theme.iconColor : this.data.theme.accent; },

    async saveTheme() {
      const label = (prompt(t("Nama tema:"), "") || "").trim();
      if (!label) return;
      const res = await this.post(this.urls.themeSave, { label: label.slice(0, 40), theme: strip(this.data.theme) });
      if (res.ok) {
        this.customThemes = res.body.themes;
        this.data.theme.preset = res.body.id;
        this.flash(`Tema "${label}" tersimpan.`, "ok");
      } else this.flash(res.body.message || t("Tema gagal disimpan."), "error");
    },
    async deleteTheme(p) {
      if (!confirm(t("Hapus tema \":name\"? Event yang sudah memakai tema ini tidak berubah.", { name: p.label }))) return;
      const res = await this.post(this.urls.themeDelete.replace("__ID__", p.id), {});
      if (res.ok) { this.customThemes = res.body.themes; if (this.data.theme.preset === p.id) this.markCustom(); }
      else this.flash(res.body.message || t("Gagal menghapus tema."), "error");
    },
    markCustom() { this.data.theme.preset = "custom"; },
    loadFont(name) {
      if (!name || loadedFonts.has(name)) return;
      loadedFonts.add(name);
      const l = document.createElement("link");
      l.rel = "stylesheet";
      l.href = `https://fonts.googleapis.com/css2?family=${encodeURIComponent(name).replace(/%20/g, "+")}&display=swap`;
      document.head.appendChild(l);
    },
    isHex(v) { return /^#[0-9a-fA-F]{6}$/.test(v || ""); },
    isLight(hex) {
      if (!this.isHex(hex)) return false;
      const c = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255)
        .map((v) => (v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4));
      return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2] > 0.4;
    },
    paintAdmin() {
      const t = this.data.theme, root = document.documentElement.style;
      if (this.isHex(t.bg)) root.setProperty("--bg", t.bg);
      if (this.isHex(t.ink)) root.setProperty("--ink", t.ink);
      if (this.isHex(t.accent)) {
        root.setProperty("--accent", t.accent);
        root.setProperty("--on-accent", this.isLight(t.accent) ? "#14110a" : "#ffffff");
      }
      root.setProperty("--heading", `"${t.headingFont}", "Inter", sans-serif`);
      root.setProperty("--flourish", `"${t.accentFont}", Georgia, serif`);
      root.colorScheme = this.isLight(t.bg) ? "light" : "dark";
    },

    ytId(url) {
      const u = (url || "").trim();
      if (/^[A-Za-z0-9_-]{11}$/.test(u)) return u;
      const m = u.match(/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/);
      return m ? m[1] : "";
    },

    upload(event, obj, field, kind = "image", max = 1600) {
      const file = event.target.files && event.target.files[0];
      event.target.value = "";
      if (!file) return;
      const id = obj._k + field;
      const fd = new FormData();
      fd.append("file", file);
      fd.append("kind", kind);
      fd.append("max", max);

      const xhr = new XMLHttpRequest();
      xhr.open("POST", this.urls.upload);
      xhr.setRequestHeader("X-CSRF-TOKEN", csrf);
      xhr.setRequestHeader("Accept", "application/json");
      this.progress[id] = 0;
      xhr.upload.onprogress = (e) => { if (e.lengthComputable) this.progress[id] = Math.round((e.loaded / e.total) * 100); };
      xhr.onload = () => {
        delete this.progress[id];
        let res = {};
        try { res = JSON.parse(xhr.responseText); } catch (e) {}
        if (xhr.status >= 200 && xhr.status < 300 && res.url) {
          obj[field] = res.url;
          this.flash(res.warning || t("File terupload. Jangan lupa Simpan."), res.warning ? "warn" : "ok");
        } else {
          const msg = (res.errors && Object.values(res.errors)[0][0]) || res.message || t("Upload gagal.");
          this.flash(xhr.status === 413 ? t("File terlalu besar untuk server.") : msg, "error");
        }
      };
      xhr.onerror = () => { delete this.progress[id]; this.flash(t("Upload gagal, cek koneksi."), "error"); };
      xhr.send(fd);
    },
    busy(obj, field) { return this.progress[obj._k + field] !== undefined; },
    pct(obj, field) { return this.progress[obj._k + field] ?? 0; },

    async post(url, body) {
      try {
        const res = await fetch(url, {
          method: "POST",
          headers: { "Content-Type": "application/json", Accept: "application/json", "X-CSRF-TOKEN": csrf },
          body: JSON.stringify(body),
        });
        const out = await res.json().catch(() => ({}));
        if (res.status === 419 || res.status === 401) {
          return { ok: false, body: { message: t("Sesi login habis. Muat ulang halaman lalu login lagi (perubahan belum tersimpan).") } };
        }
        return { ok: res.ok, body: out };
      } catch (e) {
        return { ok: false, body: { message: t("Gagal terhubung, cek koneksi internet.") } };
      }
    },

    async save() {
      if (this.saving) return false;
      this.saving = true;
      try {
        const res = await this.post(this.urls.save, { name: this.name, data: strip(this.data) });
        if (!res.ok) { this.flash(res.body.message || t("Gagal menyimpan."), "error"); return false; }
        this.live = res.body.live;
        this.unpublished = res.body.unpublished;
        this.$nextTick(() => { this.dirty = false; });
        this.flash(t("Tersimpan pukul :time", { time: res.body.savedAt }), "ok");
        return true;
      } finally {
        this.saving = false;
      }
    },

    async preview() {

      const win = window.open("", "_blank");
      if (this.dirty && !(await this.save())) { if (win) win.close(); return; }
      if (win) win.location.href = this.urls.preview; else window.open(this.urls.preview, "_blank");
    },

    async publish() {
      if (this.publishing) return;
      const q = this.live ? t("Tayangkan perubahan ke penonton?") : t("Tayangkan event ini? Event yang sedang tayang akan diganti.");
      if (!confirm(q)) return;
      if (this.dirty && !(await this.save())) return;
      this.publishing = true;
      try {
        const res = await this.post(this.urls.publish, {});
        if (!res.ok) { this.flash(res.body.message || t("Gagal menayangkan."), "error"); return; }
        this.live = true;
        this.unpublished = false;
        this.flash(t("Sudah tayang."), "ok");
      } finally {
        this.publishing = false;
      }
    },

    statusText() {
      if (this.status) return this.status;
      if (this.dirty) return t("Belum disimpan");
      if (!this.live) return t("Draft, belum tayang");
      return this.unpublished ? t("Tersimpan, belum tayang") : t("Sudah tayang");
    },
    statusClass() {
      if (this.status) return this.statusType;
      if (this.dirty) return "dirty";
      return this.live && !this.unpublished ? "live" : "draft";
    },

    confirmSubmit(e, question) {
      const lose = this.dirty ? "\n\n" + t("Perubahan yang belum disimpan akan hilang.") : "";
      if (!confirm(question + lose)) { e.preventDefault(); return; }
      this.dirty = false;
    },

    flash(msg, type = "ok") {
      this.status = msg;
      this.statusType = type;
      if (type === "ok") setTimeout(() => { if (this.status === msg) this.status = ""; }, 5000);
    },
  };
};
