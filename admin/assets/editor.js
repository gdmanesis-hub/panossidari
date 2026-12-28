/* Minimal rich-text editor for <textarea data-rich>: Bold, Heading (h3), Bullet list, Link.
   The server sanitises everything (includes/sanitize.php); this only makes editing pleasant. */
(function () {
  'use strict';
  var buttons = [
    { cmd: 'bold', label: 'B', title: 'Έντονα' },
    { cmd: 'h3', label: 'Επικεφαλίδα', title: 'Επικεφαλίδα' },
    { cmd: 'ul', label: '• Λίστα', title: 'Λίστα με κουκκίδες' },
    { cmd: 'link', label: 'Σύνδεσμος', title: 'Σύνδεσμος (https://… ή /σελίδα)' }
  ];

  document.querySelectorAll('textarea[data-rich]').forEach(function (ta) {
    var wrap = document.createElement('div');
    wrap.className = 'rich';
    var bar = document.createElement('div');
    bar.className = 'rich__bar';
    bar.setAttribute('role', 'toolbar');
    bar.setAttribute('aria-label', 'Μορφοποίηση');
    var area = document.createElement('div');
    area.className = 'rich__area';
    area.contentEditable = 'true';
    area.setAttribute('role', 'textbox');
    area.setAttribute('aria-multiline', 'true');
    var label = document.querySelector('label[for="' + ta.id + '"]');
    if (label) area.setAttribute('aria-label', label.textContent.replace('*', '').trim());
    area.innerHTML = ta.value;

    function sync() { ta.value = area.innerHTML; ta.dispatchEvent(new Event('input', { bubbles: true })); }

    buttons.forEach(function (b) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.textContent = b.label;
      btn.title = b.title;
      btn.addEventListener('mousedown', function (e) { e.preventDefault(); }); // keep the selection
      btn.addEventListener('click', function () {
        area.focus();
        if (b.cmd === 'bold') document.execCommand('bold');
        if (b.cmd === 'ul') document.execCommand('insertUnorderedList');
        if (b.cmd === 'h3') {
          var cur = (document.queryCommandValue('formatBlock') || '').toLowerCase();
          document.execCommand('formatBlock', false, cur === 'h3' ? 'p' : 'h3');
        }
        if (b.cmd === 'link') {
          var url = window.prompt('Διεύθυνση συνδέσμου (https://… ή /σελίδα). Κενό = αφαίρεση συνδέσμου:', 'https://');
          if (url === null) return;
          url = url.trim();
          if (url === '' || url === 'https://') document.execCommand('unlink');
          else {
            // Relative links must be URL-safe (the server rejects raw Greek/spaces); don't double-encode.
            if (url.charAt(0) === '/') {
              var alreadyEncoded = false;
              try { alreadyEncoded = url !== decodeURI(url); } catch (err) { alreadyEncoded = true; }
              if (!alreadyEncoded) url = encodeURI(url);
            }
            document.execCommand('createLink', false, url);
          }
        }
        sync();
      });
      bar.appendChild(btn);
    });

    // Paste as plain text: no fonts/colours from Word or web pages
    area.addEventListener('paste', function (e) {
      e.preventDefault();
      var text = (e.clipboardData || window.clipboardData).getData('text/plain');
      document.execCommand('insertText', false, text);
    });
    // Dropped content (text, links, images, files) is inserted as plain text only
    area.addEventListener('drop', function (e) {
      e.preventDefault();
      var text = e.dataTransfer ? e.dataTransfer.getData('text/plain') : '';
      if (text) document.execCommand('insertText', false, text);
    });
    area.addEventListener('input', sync);
    area.addEventListener('focus', function () { document.execCommand('defaultParagraphSeparator', false, 'p'); });

    wrap.appendChild(bar);
    wrap.appendChild(area);
    ta.hidden = true;
    ta.parentNode.insertBefore(wrap, ta);
    if (ta.form) {
      // Copy only: sync() fires an input event, which would mark the form unsaved again (admin.js) and prompt on save
      ta.form.addEventListener('submit', function () { ta.value = area.innerHTML; });
    }
  });
})();
