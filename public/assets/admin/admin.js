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
  let cropper = null;
  let quillReady = false;
  const setupQuill = () => {
    if (quillReady) return;
    quillReady = true;
    const P = window.Quill.import("parchment");
    const align = new P.StyleAttributor("align", "text-align", { scope: P.Scope.BLOCK, whitelist: ["left", "center", "right", "justify"] });
    const size = window.Quill.import("attributors/style/size");
    size.whitelist = (boot.sizes || []).map((n) => `${n}px`);
    window.Quill.register({ "formats/align": align, "attributors/style/align": align, "formats/size": size, "attributors/style/size": size }, true);
  };
  const fixAlign = (q, source) => {
    q.getLines().forEach((line) => {
      if (!line.formats().align) q.formatLine(q.getIndex(line), 1, "align", "justify", source);
    });
  };
  let cropBase = 0;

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
    nameWas: "",
    crop: { open: false, ratios: [], ratio: "free", zoom: 0, aspect: 1 },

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

    richEditor(mount, obj, field) {
      if (!mount || mount.dataset.ready || !window.Quill) return;
      mount.dataset.ready = "1";
      setupQuill();
      const bar = document.getElementById("rte-toolbar").content.firstElementChild.cloneNode(true);
      const box = document.createElement("div");
      mount.append(bar, box);
      const q = new window.Quill(box, {
        theme: "snow",
        formats: ["bold", "italic", "underline", "size", "align"],
        modules: { toolbar: { container: bar }, history: { userOnly: true } },
      });
      q.clipboard.dangerouslyPasteHTML(obj[field] || "", "silent");
      fixAlign(q, "silent");
      q.history.clear();
      q.on("text-change", (delta, old, source) => {
        if (source === "user") fixAlign(q, "api");
        obj[field] = q.getText().trim() === "" ? "" : q.root.innerHTML;
      });
    },
    newProgramItem(b) {
      const nums = b.items.map((i) => parseInt(i.no, 10)).filter((n) => !Number.isNaN(n));
      const all = this.data.program.flatMap((x) => x.items || []).map((i) => parseInt(i.no, 10)).filter((n) => !Number.isNaN(n));
      const next = nums.length ? Math.max(...nums) + 1 : (all.length ? Math.max(...all) + 1 : b.items.length + 1);
      return { no: String(next), title: "", composer: "", performer: "", song: { show: true, type: "", voice: "", lyrics: "", translation: "", scripture: "", notes: "" } };
    },
    songCount() {
      const items = this.data.program.filter((b) => b.type === "session").flatMap((b) => b.items);
      return { all: items.length, shown: items.filter((i) => i.song && i.song.show).length };
    },
    uniq(list) { return [...new Set(list.map((n) => String(n || "").trim()).filter(Boolean))]; },
    composerNames() { return this.uniq(this.data.composers.map((c) => c.name)); },
    performerNames() {
      const d = this.data;
      return this.uniq([
        d.choir.name,
        ...d.conductors.map((p) => p.name),
        ...d.soloists.map((p) => p.name),
        ...d.soloists.filter((p) => p.name && p.role).map((p) => `${p.name} (${p.role})`),
        ...d.accompanists.flatMap((g) => g.people.filter((p) => p.leader).map((p) => p.name)),
      ]);
    },
    renamed(before, after) {
      const from = String(before || "").trim(), to = String(after || "").trim();
      if (!from || !to || from === to) return;
      const re = new RegExp(`(^|[^\\p{L}\\p{N}])${from.replace(/[.*+?^${}()|[\]\\]/g, "\\$&")}(?=$|[^\\p{L}\\p{N}])`, "gu");
      let n = 0;
      this.data.program.forEach((b) => (b.items || []).forEach((it) => {
        ["performer", "composer"].forEach((f) => {
          const next = String(it[f] || "").replace(re, (m, pre) => pre + to);
          if (next !== it[f]) { it[f] = next; n += 1; }
        });
      }));
      this.nameWas = to;
      if (n) this.flash(t("Nama juga diganti di :n baris Program.", { n }), "ok");
    },

    bulkAdd(g) {
      const lines = String(g._bulk || "").split("\n").map((l) => l.trim()).filter(Boolean);
      lines.forEach((l) => g.people.push(keyify({ name: l.replace(/\s*\*$/, ""), photo: "", leader: /\*$/.test(l), notes: [] })));
      g._bulk = "";
      if (lines.length) this.flash(t(":n anggota ditambahkan. Jangan lupa Simpan.", { n: lines.length }), "ok");
    },

    sectionName(k) {
      return {
        rules: t("Tata Tertib"), program: t("Program"), about: t("Tentang Karya"), songs: t("Lagu & Makna"),
        composer: t("Komposer"), choir: t("Profil Choir"), conductor: t("Konduktor"), soloists: t("Solois"),
        members: t("Anggota Choir"), accompanists: t("Pengiring"), officials: t("Official"),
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
    autoEyebrow(k) { return ["program", "songs", "soloists", "members", "accompanists", "officials"].includes(k); },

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

    upload(event, obj, field, kind = "image", max = 1600, ratios = null) {
      const file = event.target.files && event.target.files[0];
      event.target.value = "";
      if (!file) return;
      if (kind === "image" && window.Cropper && file.type !== "image/gif") {
        this.openCrop(URL.createObjectURL(file), obj, field, max, ratios, /png|webp/.test(file.type));
        return;
      }
      this.sendFile(file, obj, field, kind, max);
    },
    recrop(obj, field, max = 1600, ratios = null) {
      if (!obj[field] || !window.Cropper) return;
      this.openCrop(obj[field], obj, field, max, ratios, /\.(png|webp)(\?|$)/i.test(obj[field]));
    },
    openCrop(src, obj, field, max, ratios, alpha) {
      const list = Array.isArray(ratios) && ratios.length ? ratios : ["free"];
      this.crop = { open: true, obj, field, max, ratios: list, ratio: list[0], alpha, zoom: 0, aspect: this.ratioValue(list[0]) || 1, src };
      const img = this.$refs.cropImg;
      this.$refs.cropDialog.showModal();
      if (cropper) { cropper.destroy(); cropper = null; }
      img.onload = () => {
        cropper = new window.Cropper(img, {
          aspectRatio: this.ratioValue(this.crop.ratio),
          viewMode: 1,
          dragMode: "move",
          autoCropArea: 1,
          background: false,
          toggleDragModeOnDblclick: false,
          preview: this.$refs.cropPreview,
          ready: () => { cropBase = cropper.getCanvasData().width / cropper.getImageData().naturalWidth; this.crop.zoom = 0; },
          zoom: (e) => { if (cropBase) this.crop.zoom = Math.max(0, Math.min(100, Math.round(((e.detail.ratio / cropBase) - 1) / 4 * 100))); },
          crop: (e) => { if (e.detail.width && e.detail.height) this.crop.aspect = e.detail.width / e.detail.height; },
        });
      };
      img.src = src;
    },
    startParts() {
      const m = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/.exec(this.data.meta.startAt || "");
      return m ? m.slice(1).map(Number) : null;
    },
    autoDate() {
      const p = this.startParts();
      if (!p) return "";
      const en = /^en/.test(document.documentElement.lang);
      const days = en ? ["Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"] : ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"];
      const months = en ? ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"] : ["Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];
      return `${days[new Date(p[0], p[1] - 1, p[2], 12).getDay()]}, ${p[2]} ${months[p[1] - 1]} ${p[0]}`;
    },
    autoTime() {
      const p = this.startParts();
      if (!p) return "";
      return `${String(p[3]).padStart(2, "0")}.${String(p[4]).padStart(2, "0")} ${boot.zone || ""}`.trim();
    },
    ratioValue(r) {
      if (!r || r === "free") return NaN;
      const [a, b] = String(r).split("/").map(Number);
      return b ? a / b : a;
    },
    ratioLabel(r) { return r === "free" ? t("Bebas") : String(r).replace("/", ":").replace(/^1$/, "1:1"); },
    setRatio(r) {
      this.crop.ratio = r;
      if (cropper) cropper.setAspectRatio(this.ratioValue(r));
    },
    cropZoom() {
      if (cropper && cropBase) cropper.zoomTo(cropBase * (1 + (this.crop.zoom / 100) * 4));
    },
    cropRotate() {
      if (cropper) cropper.rotate(90);
    },
    cropClosed() {
      if (cropper) { cropper.destroy(); cropper = null; }
      if (this.crop.src && this.crop.src.startsWith("blob:")) URL.revokeObjectURL(this.crop.src);
      this.crop.open = false;
    },
    cropCancel() { this.$refs.cropDialog.close(); },
    cropApply() {
      if (!cropper) return;
      const { obj, field, max, alpha } = this.crop;
      const canvas = cropper.getCroppedCanvas({ maxWidth: max, maxHeight: max, imageSmoothingEnabled: true, imageSmoothingQuality: "high" });
      if (!canvas) return;
      const done = (blob) => {
        if (!blob) { this.flash(t("Foto gagal diproses."), "error"); return; }
        const ext = blob.type === "image/webp" ? "webp" : blob.type === "image/png" ? "png" : "jpg";
        this.$refs.cropDialog.close();
        this.sendFile(new File([blob], `foto.${ext}`, { type: blob.type }), obj, field, "image", max);
      };
      canvas.toBlob((blob) => {
        if (blob && blob.type === "image/webp") return done(blob);
        canvas.toBlob(done, alpha ? "image/png" : "image/jpeg", 0.88);
      }, "image/webp", 0.86);
    },
    sendFile(file, obj, field, kind, max) {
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
