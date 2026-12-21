(function () {
  const tr = (key) => (typeof window.t === "function" ? window.t(key) : key);

  const copyText = async (text) => {
    try {
      await navigator.clipboard.writeText(text);
      return true;
    } catch (e) {
      const area = document.createElement("textarea");
      area.value = text;
      area.setAttribute("readonly", "");
      area.style.position = "fixed";
      area.style.opacity = "0";
      document.body.appendChild(area);
      area.select();
      let ok = false;
      try { ok = document.execCommand("copy"); } catch (err) { ok = false; }
      area.remove();
      return ok;
    }
  };

  document.addEventListener("click", async (e) => {
    const btn = e.target.closest("[data-copy]");
    if (!btn) return;
    e.preventDefault();
    const ok = await copyText(btn.dataset.copy);
    if (!ok) return;
    if (!btn.dataset.label) btn.dataset.label = btn.textContent;
    btn.textContent = tr("Tersalin");
    btn.classList.add("copied");
    clearTimeout(btn._t);
    btn._t = setTimeout(() => { btn.textContent = btn.dataset.label; btn.classList.remove("copied"); }, 1600);
  });

  let seq = 0;
  const row = (v = "", s = 2) => ({ k: "r" + seq++, v, s });

  window.guestRows = function (initial) {
    const start = (initial || []).map((v) => row(v));
    return {
      rows: start.length ? start : [row()],
      add(i) {
        const at = i === undefined ? this.rows.length : i + 1;
        this.rows.splice(at, 0, row("", (this.rows[at - 1] || {}).s || 2));
        this.$nextTick(() => setTimeout(() => {
          const inputs = this.$root.querySelectorAll(".inv-row input");
          if (inputs[at]) inputs[at].focus();
        }));
      },
      remove(i) {
        this.rows.splice(i, 1);
        if (!this.rows.length) this.rows.push(row());
      },
      paste(e, i) {
        const text = (e.clipboardData || window.clipboardData).getData("text");
        if (!/[\r\n]/.test(text)) return;
        e.preventDefault();
        const names = text.split(/\r\n|\r|\n/).map((s) => s.replace(/^\s*(?:\d+[.)]|[-*•])\s+/, "").trim()).filter(Boolean);
        if (!names.length) return;
        const current = this.rows[i].v.trim();
        const s = this.rows[i].s || 2;
        const first = current ? [row(current, s)] : [];
        this.rows.splice(i, 1, ...first, ...names.map((n) => row(n, s)));
      },
    };
  };

  let quillReady = false;
  const setupQuill = (sizes) => {
    if (quillReady || !window.Quill) return;
    quillReady = true;
    const P = window.Quill.import("parchment");
    const align = new P.StyleAttributor("align", "text-align", { scope: P.Scope.BLOCK, whitelist: ["left", "center", "right", "justify"] });
    const size = window.Quill.import("attributors/style/size");
    size.whitelist = (sizes || []).map((n) => `${n}px`);
    window.Quill.register({ "formats/align": align, "attributors/style/align": align, "formats/size": size, "attributors/style/size": size }, true);
  };

  const fixAlign = (q, source) => {
    q.getLines().forEach((line) => {
      if (!line.formats().align) q.formatLine(q.getIndex(line), 1, "align", "center", source);
    });
  };

  const escapeHtml = (s) => String(s).replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c]);

  window.inviteForm = function () {
    let quill = null;
    return {
      f: {},
      templates: {},
      blank: {},
      sel: "new",
      marker: "",
      sample: "",
      destroyUrl: "",
      confirmText: "",
      dirty: false,
      saving: false,
      init() {
        const boot = JSON.parse(this.$el.querySelector("[data-boot]").textContent);
        this.templates = boot.templates;
        this.blank = boot.blank;
        this.sel = String(boot.selected);
        this.f = Object.assign({}, boot.form);
        this.marker = boot.marker;
        this.sample = boot.sample;
        this.destroyUrl = boot.destroy;
        this.confirmText = boot.confirm;
        this.dirty = !!boot.dirty;
        window.addEventListener("beforeunload", (e) => {
          if (!this.dirty || this.saving) return;
          e.preventDefault();
          e.returnValue = "";
        });
        if (!window.Quill) return;
        setupQuill(boot.sizes);
        const mount = this.$el.querySelector(".rte-mount");
        const bar = document.getElementById("rte-toolbar").content.firstElementChild.cloneNode(true);
        const box = document.createElement("div");
        mount.append(bar, box);
        const q = new window.Quill(box, {
          theme: "snow",
          formats: ["bold", "italic", "underline", "size", "align"],
          modules: { toolbar: { container: bar }, history: { userOnly: true } },
        });
        quill = q;
        this.load(this.f.body);
        q.on("text-change", (delta, old, source) => {
          if (source === "user") {
            fixAlign(q, "api");
            this.dirty = true;
          }
          this.sync();
        });
        bar.querySelector("[data-token]").addEventListener("click", () => {
          const range = q.getSelection(true);
          const at = range ? range.index : q.getLength() - 1;
          if (range && range.length) q.deleteText(range.index, range.length, "user");
          q.insertText(at, this.marker, { bold: true }, "user");
          q.setSelection(at + this.marker.length, 0, "silent");
          q.format("bold", false, "silent");
        });
      },
      load(html) {
        if (!quill) return;
        quill.setContents([], "silent");
        quill.clipboard.dangerouslyPasteHTML(html || "", "silent");
        fixAlign(quill, "silent");
        quill.history.clear();
        this.sync();
      },
      pick(id) {
        const t = this.templates[id];
        if (!t) return;
        this.sel = String(id);
        this.f = { occasion: t.occasion, name: t.name, greeting: t.greeting, title: t.title, body: t.body, closing: t.closing, button: t.button };
        this.load(t.body);
        this.dirty = true;
      },
      newTemplate() {
        this.sel = "new";
        this.f = Object.assign({}, this.blank, { occasion: this.f.occasion || this.blank.occasion });
        this.load(this.blank.body);
        this.dirty = true;
        this.$nextTick(() => {
          const el = this.$root.querySelector('input[name="tpl[name]"]');
          if (el) { el.scrollIntoView({ block: "center" }); el.focus(); }
        });
      },
      own() {
        return this.sel !== "new" && !!(this.templates[this.sel] || {}).own;
      },
      destroy() {
        if (!this.own()) return;
        const name = (this.templates[this.sel] || {}).name || "";
        if (!confirm(this.confirmText.replace(":name", name))) return;
        const form = document.createElement("form");
        form.method = "POST";
        form.action = this.destroyUrl.replace("__ID__", encodeURIComponent(this.sel));
        const token = document.createElement("input");
        token.type = "hidden";
        token.name = "_token";
        token.value = document.querySelector('#inviteForm input[name="_token"]').value;
        form.appendChild(token);
        document.body.appendChild(form);
        this.saving = true;
        form.submit();
      },
      submit() {
        this.sync();
        this.saving = true;
      },
      sync() {
        if (quill) this.f.body = quill.getText().trim() === "" ? "" : quill.root.innerHTML;
      },
      fill(s) {
        return String(s || "").split(this.marker).join(this.sample);
      },
      preview() {
        return String(this.f.body || "").split(escapeHtml(this.marker)).join(escapeHtml(this.sample));
      },
    };
  };
})();

window.inviteDetails = function () {
  let n = 0;
  const key = () => "d" + n++;
  return {
    d: {},
    ev: {},
    rows: [],
    init() {
      const boot = JSON.parse(this.$el.querySelector("[data-boot]").textContent);
      this.d = Object.assign({}, boot.details);
      this.ev = boot.event;
      this.rows = (boot.rundown || []).map((r) => ({ k: key(), time: r.time, text: r.text }));
    },
    fromEvent() {
      this.d = Object.assign({}, this.ev);
    },
    addRow() {
      this.rows.push({ k: key(), time: "", text: "" });
      this.$nextTick(() => setTimeout(() => {
        const inputs = this.$root.querySelectorAll(".run-row .run-time");
        if (inputs.length) inputs[inputs.length - 1].focus();
      }));
    },
  };
};
