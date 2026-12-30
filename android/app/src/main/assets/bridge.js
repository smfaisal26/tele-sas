// Android WebView has no navigator.share and no window.print: route both to the app (TeleApp).
(function () {
  if (!window.TeleApp || window.top !== window) return;
  var waiting = null;
  TeleApp.onmessage = function (e) {
    var w = waiting; waiting = null;
    if (!w) return;
    if (e.data === 'ok') w.resolve(); else w.reject(new Error(e.data));
  };
  function read(file) {
    return new Promise(function (resolve, reject) {
      var r = new FileReader();
      r.onload = function () { resolve({ name: file.name, type: file.type, data: String(r.result).split(',')[1] || '' }); };
      r.onerror = function () { reject(r.error); };
      r.readAsDataURL(file);
    });
  }
  navigator.canShare = function (d) { return !!d && !!(d.text || d.url || (d.files && d.files.length)); };
  navigator.share = function (d) {
    return Promise.all(Array.from((d && d.files) || []).map(read)).then(function (files) {
      return new Promise(function (resolve, reject) {
        if (waiting) waiting.reject(new Error('replaced'));
        waiting = { resolve: resolve, reject: reject };
        TeleApp.postMessage(JSON.stringify({ type: 'share', text: [d.text, d.url].filter(Boolean).join(' '), files: files }));
      });
    });
  };
  window.print = function () { TeleApp.postMessage(JSON.stringify({ type: 'print' })); };
})();
