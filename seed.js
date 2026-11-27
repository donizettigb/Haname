/* Seed marker: db.js loads the JSON catalog and keeps an embedded fallback. */
(function (root) {
  root.HANAME_SEED = root.HANAME_SEED || { version: 1, source: 'local-demo' };
}(typeof window !== 'undefined' ? window : globalThis));
