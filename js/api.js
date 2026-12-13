/**
 * Data layer: talks to api.php and keeps the signed-in user and the cached
 * pets / appointments / records for the current page.
 */
(() => {
  "use strict";
  const PetCare = (window.PetCare = window.PetCare || {});

  const session = {
    user: null,
    csrf: "",
    data: { pets: [], appointments: [], records: [] },
  };

  /** GET when no body is given, otherwise POST with the CSRF token. */
  async function api(action, body = null) {
    const options = { method: body === null ? "GET" : "POST", headers: { "Content-Type": "application/json" } };
    if (body !== null) {
      options.body = JSON.stringify(body);
      if (session.csrf) options.headers["X-CSRF-Token"] = session.csrf;
    }
    const response = await fetch(`api.php?action=${encodeURIComponent(action)}`, options);
    const result = await response.json();
    if (!response.ok || result.ok === false) throw new Error(result.message || "Request failed.");
    if (result.csrf) session.csrf = result.csrf;
    return result;
  }

  async function refresh() {
    const result = await api("bootstrap");
    session.user = result.user;
    session.data = result.state;
  }

  Object.assign(PetCare, { session, api, refresh });
})();
