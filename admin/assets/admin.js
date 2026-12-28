(function () {
  'use strict';

  // Confirm destructive buttons: <button data-confirm="…">
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-confirm]');
    if (b && !window.confirm(b.getAttribute('data-confirm'))) e.preventDefault();
  });

  // Warn before leaving a form with unsaved changes
  var dirty = false;
  document.querySelectorAll('form[data-dirty-check]').forEach(function (f) {
    f.addEventListener('input', function () { dirty = true; });
    f.addEventListener('change', function () { dirty = true; });
    f.addEventListener('submit', function () { dirty = false; });
  });
  // A form re-rendered after a rejected save holds unsaved input from the start
  if (document.querySelector('form[data-dirty-check] .notice--error')) dirty = true;
  window.addEventListener('beforeunload', function (e) {
    if (dirty) { e.preventDefault(); e.returnValue = ''; }
  });

  // Character counters: data-counter="min,max"
  document.querySelectorAll('[data-counter]').forEach(function (el) {
    var parts = el.getAttribute('data-counter').split(','), min = +parts[0], max = +parts[1];
    var out = document.createElement('p');
    out.className = 'counter';
    out.setAttribute('aria-live', 'polite');
    el.insertAdjacentElement('afterend', out);
    function update() {
      var n = el.value.length;
      out.textContent = n + ' χαρακτήρες (ιδανικά ' + min + '–' + max + ')';
      out.classList.toggle('counter--ok', n >= min && n <= max);
    }
    el.addEventListener('input', update);
    update();
  });

  // Repeaters (variable lists in schema forms). Without JS each row has an order number, a "Διαγραφή" box and
  // the form ends with one blank row for a new item. With JS the order number is driven by ↑/↓ buttons and
  // the blank row opens with a "+ Προσθήκη" button.
  document.querySelectorAll("[data-repeater]").forEach(function (list) {
    function items() {
      return Array.prototype.filter.call(list.children, function (c) { return c.hasAttribute("data-item"); });
    }
    function controls(item) { return item.querySelector(":scope > [data-item-controls]"); }
    function orderInput(item) { var c = controls(item); return c ? c.querySelector("input[name$=\"[__order]\"]") : null; }
    // Order numbers and the "Στοιχείο N" titles follow the on-screen order
    function renumber() {
      items().forEach(function (it, i) {
        var o = orderInput(it);
        if (o) o.value = i + 1;
        var t = it.querySelector(":scope > .item__title");
        if (t) t.textContent = t.textContent.replace(/\d+$/, String(i + 1));
      });
    }
    function changed() { list.dispatchEvent(new Event("change", { bubbles: true })); }
    var blank = list.querySelector(":scope > [data-item-new]");

    // After a rejected save the rows come back in posted order: show them in the order that was chosen
    var all = items();
    all.map(function (it, i) { var o = orderInput(it); var n = o ? parseInt(o.value, 10) : NaN; return [isNaN(n) ? 1e9 : n, i, it]; })
      .sort(function (a, b) { return a[0] - b[0] || a[1] - b[1]; })
      .forEach(function (r) { list.insertBefore(r[2], blank); });
    renumber();

    items().forEach(function (it) {
      var c = controls(it);
      if (!c) return;
      var o = orderInput(it);
      if (o && o.closest(".field")) o.closest(".field").hidden = true;
      var box = document.createElement("div");
      box.className = "item__moves";
      [["up", "↑", "Μετακίνηση πάνω"], ["down", "↓", "Μετακίνηση κάτω"]].forEach(function (d) {
        var b = document.createElement("button");
        b.type = "button";
        b.className = "btn btn--ghost btn--small";
        b.textContent = d[1];
        b.title = d[2];
        b.setAttribute("aria-label", d[2]);
        b.addEventListener("click", function () {
          var rows = items(), i = rows.indexOf(it);
          if (d[0] === "up" && i > 0) list.insertBefore(it, rows[i - 1]);
          else if (d[0] === "down" && i < rows.length - 1) list.insertBefore(rows[i + 1], it);
          else return;
          renumber();
          changed();
          b.focus();
        });
        box.appendChild(b);
      });
      c.insertBefore(box, c.firstChild);
      var rm = c.querySelector("input[type=checkbox][name$=\"[__remove]\"]");
      if (rm) {
        var sync = function () { it.classList.toggle("item--removed", rm.checked); };
        rm.addEventListener("change", sync);
        sync();
      }
    });

    if (blank) {
      blank.hidden = true;
      var add = document.createElement("button");
      add.type = "button";
      add.className = "btn btn--ghost btn--small item__add";
      add.textContent = "+ Προσθήκη";
      add.addEventListener("click", function () {
        blank.hidden = false;
        add.hidden = true;
        var first = blank.querySelector("input:not([type=hidden]), textarea, select, [contenteditable]");
        if (first) first.focus();
      });
      blank.insertAdjacentElement("afterend", add);
    }
  });
})();
