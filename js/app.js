/** Page bootstrap: loads the session, renders the current page and wires it up. */
(() => {
  "use strict";
  const PetCare = (window.PetCare = window.PetCare || {});
  const { $, esc, api, session, views, widgets } = PetCare;
  const page = document.body.dataset.page || "home";
  const AUTH_PAGES = ["login", "register"];

  /** Draws the current page into #app and attaches its event handlers. */
  PetCare.render = () => {
    const app = $("#app");
    if (!app || AUTH_PAGES.includes(page)) return;
    app.innerHTML = (views.pages[page] || views.pages.home)();
    PetCare.bind();
    widgets.setupReminders();
    widgets.setupFeedback();
  };

  async function start() {
    const me = await api("me");
    session.user = me.user;
    session.csrf = me.csrf || "";

    if (AUTH_PAGES.includes(page)) {
      PetCare.bindAuth();
      return;
    }
    if (!session.user) {
      location.replace("login.php");
      return;
    }
    await PetCare.refresh();
    widgets.setupNavigation();
    widgets.setupChatbot();
    PetCare.render();
  }

  start().catch((error) => {
    const app = $("#app");
    if (app) {
      app.innerHTML = views.message(
        "PetCare could not connect",
        `${esc(error.message)} Check that Apache and MySQL are running and that you completed install.php.`,
        "login.php",
        "Back to sign in",
      );
    }
  });
})();
