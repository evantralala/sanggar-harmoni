function festivalAdmin(init) {
  var uid = 0;
  return {
    type: init.type,
    mode: init.mode,
    map: init.map,
    open: init.open,
    cats: (init.cats || []).map(function (c) { c.uid = ++uid; return c; }),
    add: function () {
      this.cats.push({ uid: ++uid, key: '', label: '', price: '0', quota: '100', closesAt: '', active: true, used: 0 });
    },
    remove: function (i) {
      if (this.cats[i].used > 0) return;
      this.cats.splice(i, 1);
    }
  };
}
