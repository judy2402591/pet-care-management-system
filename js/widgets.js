/** Page-independent widgets: navigation behaviour, chatbot and appointment reminders. */
(() => {
  "use strict";
  const PetCare = (window.PetCare = window.PetCare || {});
  const { $, $$, api, toast, session } = PetCare;

  /* ---------- dynamic menu (rendered by PHP, behaviour added here) ---------- */

  function setupNavigation() {
    const nav = $("#mainNav");
    const toggle = $(".menu-toggle");
    toggle?.addEventListener("click", () => {
      const open = nav.classList.toggle("open");
      toggle.setAttribute("aria-expanded", String(open));
    });

    $$(".nav-parent").forEach((button) =>
      button.addEventListener("click", (event) => {
        event.stopPropagation();
        const group = button.closest(".nav-group");
        const open = !group.classList.contains("open");
        $$(".nav-group.open").forEach((g) => g.classList.remove("open"));
        group.classList.toggle("open", open);
        button.setAttribute("aria-expanded", String(open));
      }),
    );
    document.addEventListener("click", () => $$(".nav-group.open").forEach((g) => g.classList.remove("open")));

    // Highlight the parent group of the active page.
    $$(".nav-group").forEach((group) => group.classList.toggle("has-active", !!$("a.active", group)));

    $("[data-logout]")?.addEventListener("click", async (event) => {
      event.preventDefault();
      try {
        await api("logout", {});
      } catch {
        /* the session may already be gone */
      }
      location.href = "login.php";
    });
  }

  /* ---------- FAQ chatbot (answers come from ChatbotService on the server) ---------- */

  function addChatMessage(message, who) {
    const area = $("#chatMessages");
    const el = document.createElement("div");
    el.className = who === "user" ? "user-message" : "bot-message";
    el.textContent = message;
    area.appendChild(el);
    area.scrollTop = area.scrollHeight;
  }

  function setupChatbot() {
    if ($("#petcareChat")) return;
    document.body.insertAdjacentHTML(
      "beforeend",
      `<aside class="petcare-chat" id="petcareChat">
        <button class="chat-launcher" id="chatLauncher" type="button" aria-label="Open PetCare assistant">💬</button>
        <section class="chat-window" id="chatWindow" hidden aria-label="PetCare chatbot">
          <header class="chat-head"><div><strong>🐾 PetCare Assistant</strong><small>Here to help you</small></div><button type="button" id="chatClose" aria-label="Close chatbot">×</button></header>
          <div class="chat-messages" id="chatMessages" aria-live="polite"><div class="bot-message">Hi! I'm your PetCare assistant. Ask me about appointments, pets, care records or reminders.</div></div>
          <form id="chatForm" class="chat-form"><input id="chatInput" maxlength="300" autocomplete="off" placeholder="Type your question..." aria-label="Your message" required><button type="submit" aria-label="Send message">➤</button></form>
        </section>
      </aside>`,
    );
    $("#chatLauncher").addEventListener("click", () => {
      const chat = $("#chatWindow");
      chat.hidden = !chat.hidden;
      if (!chat.hidden) $("#chatInput").focus();
    });
    $("#chatClose").addEventListener("click", () => ($("#chatWindow").hidden = true));
    $("#chatForm").addEventListener("submit", async (event) => {
      event.preventDefault();
      const input = $("#chatInput");
      const message = input.value.trim();
      if (!message) return;
      addChatMessage(message, "user");
      input.value = "";
      try {
        addChatMessage((await api("chat", { message })).reply, "bot");
      } catch {
        addChatMessage("Sorry, I could not connect right now. Please try again.", "bot");
      }
    });
  }

  /* ---------- product-owner feedback bonus ---------- */
  function setupFeedback() {
    if (!session.user || $("#petcareFeedback")) return;
    const panel = document.createElement("section");
    panel.id = "petcareFeedback";
    panel.className = "panel feedback-panel";
    panel.innerHTML = `<div class="panel-heading"><div><span class="eyebrow">HELP US IMPROVE</span><h2>Share your feedback</h2><p>Rate your PetCare experience and tell the product team what could be better.</p></div></div>
      <form id="feedbackForm" class="form-grid"><label>Rating *<select name="rating" required><option value="">Choose 1–5</option><option value="5">5 – Excellent</option><option value="4">4 – Good</option><option value="3">3 – Okay</option><option value="2">2 – Needs work</option><option value="1">1 – Poor</option></select></label>
      <label>What is your feedback about? *<select name="category" required><option value="">Choose a topic</option><option>Usability</option><option>Features</option><option>Performance</option><option>Design</option><option>Other</option></select></label>
      <label class="full">Comments<textarea name="comment" maxlength="1500" rows="3" placeholder="What worked well? What should we improve?"></textarea></label>
      <div><button class="button" type="submit">Submit feedback</button></div><p id="feedbackStatus" role="status" aria-live="polite"></p></form>`;
    $("#app")?.appendChild(panel);
    $("#feedbackForm")?.addEventListener("submit", async (event) => {
      event.preventDefault();
      const form = event.currentTarget;
      if (!form.reportValidity()) return;
      const data = new FormData(form);
      try {
        await api("feedback_submit", { rating: Number(data.get("rating")), category: data.get("category"), comment: data.get("comment") });
        form.reset(); $("#feedbackStatus").textContent = "Thank you — your feedback has been submitted.";
      } catch (error) { $("#feedbackStatus").textContent = error.message; }
    });
    if (session.user.role === "admin") {
      const list = document.createElement("div"); list.className = "panel"; list.innerHTML = "<h2>Product owner feedback</h2><div id='feedbackAdminList'>Loading feedback…</div>";
      $("#app")?.appendChild(list);
      api("feedback_list").then(({feedback}) => { $("#feedbackAdminList").innerHTML = feedback.length ? feedback.map(f => `<article class="message-item"><strong>${String(f.rating)}/5 · ${escText(f.category)} · ${escText(f.name)}</strong><p>${escText(f.comment || "No comment")}</p><small>${escText(f.created_at)}</small></article>`).join("") : "<p>No feedback submitted yet.</p>"; }).catch(() => { $("#feedbackAdminList").textContent = "Could not load feedback."; });
    }
  }
  function escText(value) { const el = document.createElement("span"); el.textContent = String(value ?? ""); return el.innerHTML; }

  /* ---------- reminders (created in MySQL by cron/send_reminders.php, polled here) ---------- */

  const shown = new Set();

  async function checkReminders() {
    try {
      const { notifications } = await api("notifications");
      for (const n of notifications) {
        if (shown.has(n.id)) continue;
        shown.add(n.id);
        toast(n.message);
        if ("Notification" in window && Notification.permission === "granted") {
          new Notification(n.title, { body: n.message, tag: `petcare-${n.id}` });
        }
        await api("read_notification", { id: n.id });
      }
    } catch (error) {
      console.warn("Notification check failed", error);
    }
  }

  function setupReminders() {
    if (session.user?.role !== "user" || $("#petcareReminderPanel")) return;
    const panel = document.createElement("section");
    panel.id = "petcareReminderPanel";
    panel.className = "panel reminder-panel";
    panel.innerHTML = `<div class="panel-heading"><div><span class="eyebrow">NEVER MISS A VISIT</span><h2>Appointment reminders</h2><p>Get a reminder 30 minutes before a confirmed appointment. Reminders are created by the server; keep PetCare open for browser pop-ups.</p></div><button class="button button-small" id="enableNotifications" type="button">Enable reminders</button></div><p class="reminder-status" id="reminderStatus" aria-live="polite"></p>`;
    $("#app").appendChild(panel);

    const status = $("#reminderStatus");
    $("#enableNotifications").addEventListener("click", async () => {
      if (!("Notification" in window)) {
        status.textContent = "This browser does not support notifications. In-page reminders will still work.";
        return;
      }
      try {
        const permission = await Notification.requestPermission();
        status.textContent =
          permission === "granted"
            ? "Browser notifications enabled. Keep PetCare open for pop-up alerts."
            : "Notifications were not enabled. Check your browser site settings.";
        if (permission === "granted") checkReminders();
      } catch {
        status.textContent = "Could not request notification permission.";
      }
    });
    if ("Notification" in window && Notification.permission === "granted") status.textContent = "Browser notifications are enabled.";

    checkReminders();
    if (!setupReminders.timer) setupReminders.timer = window.setInterval(checkReminders, 30000);
  }

  PetCare.widgets = { setupNavigation, setupChatbot, setupReminders, setupFeedback };
})();
