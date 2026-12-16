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
  const row = (v = "") => ({ k: "r" + seq++, v });

  window.guestRows = function () {
    return {
      rows: [row()],
      add(i) {
        const at = i === undefined ? this.rows.length : i + 1;
        this.rows.splice(at, 0, row());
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
        const first = current ? [row(current)] : [];
        this.rows.splice(i, 1, ...first, ...names.map((n) => row(n)));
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

  window.inviteTemplate = function () {
    return {
      f: {},
      marker: "",
      sample: "",
      q: null,
      init() {
        const boot = JSON.parse(this.$el.querySelector("[data-boot]").textContent);
        this.f = Object.assign({}, boot.form);
        this.marker = boot.marker;
        this.sample = boot.sample;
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
        q.clipboard.dangerouslyPasteHTML(this.f.body || "", "silent");
        fixAlign(q, "silent");
        q.history.clear();
        q.on("text-change", (delta, old, source) => {
          if (source === "user") fixAlign(q, "api");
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
        this.q = q;
      },
      sync() {
        if (this.q) this.f.body = this.q.getText().trim() === "" ? "" : this.q.root.innerHTML;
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
