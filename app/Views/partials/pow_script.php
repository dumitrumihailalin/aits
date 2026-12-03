<?php
/**
 * Invisible, self-hosted anti-bot check (proof-of-work) for a public form.
 * The form needs: <input type="hidden" name="pow" id="{fieldId}">,
 * a status element and a submit button. See App\Libraries\ProofOfWork.
 *
 * Vars: formId, fieldId, statusId, buttonId
 */
$cfg = [
    'form'   => $formId,
    'field'  => $fieldId,
    'status' => $statusId,
    'button' => $buttonId,
    'url'    => base_url('pow-challenge'),
    'ok'     => lang('Landing.f_ready'),
    'fail'   => lang('Landing.err_bot'),
];
?>
<script>
(function (cfg) {
  var K = [], H0 = [];
  (function () {
    var n = 2, c = 0;
    function isPrime(x) { for (var f = 2; f * f <= x; f++) if (x % f === 0) return false; return true; }
    while (c < 64) {
      if (isPrime(n)) { if (c < 8) H0[c] = (Math.pow(n, 1 / 2) * 4294967296) | 0; K[c++] = (Math.pow(n, 1 / 3) * 4294967296) | 0; }
      n++;
    }
  })();

  function sha256(s) {
    var H = H0.slice(), l = s.length, words = [], i, j;
    for (i = 0; i < l; i++) words[i >> 2] |= s.charCodeAt(i) << ((3 - (i & 3)) * 8);
    words[l >> 2] |= 0x80 << ((3 - (l & 3)) * 8);
    var n = ((l + 9 + 63) >> 6) << 4;
    words[n - 1] = l * 8;
    var w = new Array(64);
    for (j = 0; j < n; j += 16) {
      var a = H[0], b = H[1], c = H[2], d = H[3], e = H[4], f = H[5], g = H[6], h = H[7];
      for (i = 0; i < 64; i++) {
        if (i < 16) w[i] = words[j + i] | 0;
        else {
          var x = w[i - 15], y = w[i - 2];
          var s0 = ((x >>> 7) | (x << 25)) ^ ((x >>> 18) | (x << 14)) ^ (x >>> 3);
          var s1 = ((y >>> 17) | (y << 15)) ^ ((y >>> 19) | (y << 13)) ^ (y >>> 10);
          w[i] = (w[i - 16] + s0 + w[i - 7] + s1) | 0;
        }
        var S1 = ((e >>> 6) | (e << 26)) ^ ((e >>> 11) | (e << 21)) ^ ((e >>> 25) | (e << 7));
        var t1 = (h + S1 + ((e & f) ^ (~e & g)) + K[i] + w[i]) | 0;
        var S0 = ((a >>> 2) | (a << 30)) ^ ((a >>> 13) | (a << 19)) ^ ((a >>> 22) | (a << 10));
        var t2 = (S0 + ((a & b) ^ (a & c) ^ (b & c))) | 0;
        h = g; g = f; f = e; e = (d + t1) | 0; d = c; c = b; b = a; a = (t1 + t2) | 0;
      }
      H[0] = (H[0] + a) | 0; H[1] = (H[1] + b) | 0; H[2] = (H[2] + c) | 0; H[3] = (H[3] + d) | 0;
      H[4] = (H[4] + e) | 0; H[5] = (H[5] + f) | 0; H[6] = (H[6] + g) | 0; H[7] = (H[7] + h) | 0;
    }
    var out = '';
    for (i = 0; i < 8; i++) out += ('00000000' + (H[i] >>> 0).toString(16)).slice(-8);
    return out;
  }

  var form = document.getElementById(cfg.form);
  if (!form) return;
  var field = document.getElementById(cfg.field);
  var status = document.getElementById(cfg.status);
  var btn = document.getElementById(cfg.button);
  var solved = false, waiting = false;

  function solve(ch) {
    var n = 0;
    (function chunk() {
      var end = Math.min(n + 4000, ch.maxnumber);
      for (; n <= end; n++) {
        if (sha256(ch.salt + n) === ch.challenge) {
          field.value = btoa(JSON.stringify({ algorithm: ch.algorithm, challenge: ch.challenge, number: n, salt: ch.salt, signature: ch.signature }));
          solved = true;
          if (status) { status.className = 'pow-status ok'; status.innerHTML = '<i class="bi bi-shield-check"></i> ' + cfg.ok; }
          if (waiting) { btn.disabled = false; form.submit(); }
          return;
        }
      }
      if (n > ch.maxnumber) { if (status) status.textContent = cfg.fail; btn.disabled = false; return; }
      setTimeout(chunk, 0);
    })();
  }

  fetch(cfg.url, { credentials: 'same-origin', cache: 'no-store' })
    .then(function (r) { return r.json(); })
    .then(solve)
    .catch(function () { if (status) status.textContent = cfg.fail; });

  form.addEventListener('submit', function (ev) {
    if (!form.checkValidity()) { ev.preventDefault(); form.reportValidity(); return; }
    if (!solved) { ev.preventDefault(); waiting = true; btn.disabled = true; }
    else { btn.disabled = true; }
  });
})(<?= json_encode($cfg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>);
</script>
