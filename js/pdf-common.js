// SPDX-License-Identifier: PolyForm-Shield-1.0.0

(function () {
  'use strict';


  function note(anchor, text) {
    var id = anchor.getAttribute('data-pdf-note-id');
    var el = id ? document.getElementById(id) : null;
    if (!text) { if (el) el.parentNode.removeChild(el); anchor.removeAttribute('data-pdf-note-id'); return; }
    if (!el) {
      el = document.createElement('p');
      el.className = 'pdf-note';
      el.setAttribute('role', 'status');
      el.id = 'pdf-note-' + Math.random().toString(36).slice(2);
      anchor.setAttribute('data-pdf-note-id', el.id);
      anchor.insertAdjacentElement('afterend', el);
    }
    el.textContent = text;
  }

  function ready() {
    if (typeof window.jspdf === 'undefined') {
      window.alert('The PDF library is still loading — try again in a second.');
      return false;
    }
    return true;
  }

  function readData(clicked, dataEl) {
    try { return JSON.parse(dataEl.textContent || '{}'); } catch (e) { note(clicked, DATA_NOTE); return undefined; }
  }


  function makeSafe(map, re) {
    return function (s) {
      return String(s == null ? '' : s)
        .replace(re, function (c) { return map[c]; })
        .replace(/[^\x09\x0a\x0d\x20-\xff]/g, '');
    };
  }


  function a4(safe) {
    var pdf = new window.jspdf.jsPDF({ unit: 'mm', format: 'a4' });
    var _text = pdf.text.bind(pdf);
    pdf.text = function (txt) {
      var rest = Array.prototype.slice.call(arguments, 1);
      return _text.apply(null, [Array.isArray(txt) ? txt.map(safe) : safe(txt)].concat(rest));
    };
    var _split = pdf.splitTextToSize.bind(pdf);
    pdf.splitTextToSize = function (txt) {
      var rest = Array.prototype.slice.call(arguments, 1);
      return _split.apply(null, [safe(txt)].concat(rest));
    };
    return pdf;
  }

  function fitLogo(biz, lw, lh) {
    if (biz.logoW && biz.logoH) {
      var r = biz.logoW / biz.logoH;
      if (r >= lw / lh) lh = lw / r; else lw = lh * r;
    }
    return { w: lw, h: lh };
  }

  var LOGO_NOTE = 'Your logo could not be drawn in the PDF, so it was left out. Upload it again in Settings.';
  var DATA_NOTE = 'The PDF could not be made: this page\'s data did not read correctly. Reload the page and try again.';

  window.CwhPdf = {
    note: note,
    ready: ready,
    readData: readData,
    makeSafe: makeSafe,
    a4: a4,
    fitLogo: fitLogo,
    LOGO_NOTE: LOGO_NOTE
  };
}());
