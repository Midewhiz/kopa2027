/* Kopa's same-origin session API. No passwords, sessions or privileged keys enter localStorage. */
(() => {
  'use strict';
  const Kopa = window.Kopa = { user: null, csrf: '', metadata: {categories: [], states: []}, mailDelivery: 'configured' };
  async function request(path, options = {}, retry = true) {
    const method = options.method || 'GET';
    const headers = {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'};
    if (method !== 'GET') headers['X-CSRF-TOKEN'] = Kopa.csrf;
    let body = options.body;
    if (body && !(body instanceof FormData)) { headers['Content-Type'] = 'application/json'; body = JSON.stringify(body); }
    let response;
    try { response = await fetch('/api/v1/' + path, {method, headers, body, credentials: 'same-origin', signal: options.signal}); }
    catch (error) { if (error.name === 'AbortError') throw error; throw Error('Kopa could not be reached. Check your connection and try again.'); }
    const result = await response.json().catch(() => ({}));
    if (response.status === 419 && retry) { await Kopa.refresh(); return request(path, options, false); }
    if (!response.ok) {
      if (response.status === 401) Kopa.user = null;
      const message = result.errors ? Object.values(result.errors).flat().join(' ') : result.message;
      const error = Error(message || (response.status === 429 ? 'Please wait before trying again.' : 'This request could not be completed.'));
      error.status = response.status; error.errors = result.errors || {}; throw error;
    }
    return result;
  }
  Kopa.request = request;
  Kopa.refresh = async () => {
    const result = await request('session', {}, false);
    Kopa.user = result.data.user; Kopa.csrf = result.data.csrf_token; Kopa.mailDelivery = result.data.mail_delivery;
  };
  Kopa.ready = Promise.all([Kopa.refresh(), request('metadata').then(result => { Kopa.metadata = result.data; })]);
  // Prevent an unhandled rejection while the deferred page renderer starts.
  Kopa.ready.catch(() => {});
})();
