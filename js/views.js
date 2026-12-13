/**
 * View layer: every function returns the HTML of one page (or page part)
 * from the data cached in PetCare.session. Login and register are rendered
 * on the server (app/Views/auth).
 */
(() => {
  "use strict";
  const PetCare = (window.PetCare = window.PetCare || {});
  const { esc, today, icon, cssClass, dueDate, session } = PetCare;

  const isAdmin = () => session.user?.role === "admin";
  const pets = () => session.data.pets;
  const appointments = () => session.data.appointments;
  const records = () => session.data.records;

  const SPECIES = ["Dog", "Cat", "Bird", "Rabbit", "Other"];
  const RECORD_TYPES = ["Vaccination", "Check-up", "Medication", "Dental care", "Wellness", "Other"];
  const REASONS = ["General check-up", "Vaccination", "Illness or concern", "Grooming consultation", "Other"];
  const options = (values) => values.map((v) => `<option>${esc(v)}</option>`).join("");

  function intro(kicker, title, description, action = "") {
    return `<section class="page-intro"><div><span class="eyebrow">${kicker}</span><h1>${title}</h1><p>${description}</p></div>${action}</section>`;
  }

  function message(title, text, href, label) {
    return `<div class="container"><section class="page-message"><h2>${title}</h2><p>${text}</p><a class="button" href="${href}">${label}</a></section></div>`;
  }

  /* ---------- pets ---------- */

  function petCard(p) {
    const actions = isAdmin()
      ? `<small class="small-note">Owner: ${esc(p.owner)}</small>`
      : `<div class="inline-actions">
           <button class="button button-small" type="button" data-edit-pet="${p.id}">Edit</button>
           <button class="button button-small button-danger" type="button" data-remove-pet="${p.id}">Remove pet</button>
         </div>`;
    return `<article class="pet-card">
      <div class="pet-card-top ${p.id % 2 ? "" : "mint"}"><span class="pet-avatar">${icon(p.species)}</span><span class="pet-tag">PET PROFILE</span></div>
      <div class="pet-card-body">
        <h2>${esc(p.name)}</h2>
        <p>${esc(p.breed || "Breed not specified")}</p>
        <div class="pet-facts">
          <div><small>Species</small><strong>${esc(p.species)}</strong></div>
          <div><small>Age</small><strong>${esc(p.age || "Not specified")}</strong></div>
        </div>
        ${p.notes ? `<p class="pet-notes">${esc(p.notes)}</p>` : ""}
        ${actions}
      </div>
    </article>`;
  }

  function petForm() {
    return `<section class="panel" id="addPet">
      <span class="eyebrow" id="petFormEyebrow">ADD A NEW FRIEND</span>
      <h2>Pet details</h2>
      <p class="muted">Fields marked * are required.</p>
      <form id="petForm" class="form-grid">
        <input type="hidden" name="id" value="">
        <label>Pet name *<input name="name" required maxlength="100" placeholder="e.g. Bella"></label>
        <label>Species *<select name="species" required><option value="">Choose species</option>${options(SPECIES)}</select></label>
        <label>Breed<input name="breed" maxlength="100" placeholder="e.g. Persian"></label>
        <label>Age<input name="age" maxlength="40" placeholder="e.g. 1 year"></label>
        <label class="full-width">Notes<textarea name="notes" rows="3" maxlength="2000" placeholder="Personality or care notes"></textarea></label>
        <div class="full-width inline-actions">
          <button class="button" id="petSubmit">Add pet →</button>
          <button class="button button-outline" type="button" id="petCancel" hidden>Cancel editing</button>
        </div>
      </form>
    </section>`;
  }

  function petsPage() {
    const list = pets();
    if (isAdmin()) {
      return `<div class="container">${intro("CLINIC DIRECTORY", "Pet directory", "View the pet profiles associated with user accounts.")}
        <section class="pet-grid">${list.map(petCard).join("")}</section>
        <div class="notice"><span class="notice-icon">i</span><div><strong>Administrator view</strong><p>Pet owners manage their own pet profiles.</p></div></div></div>`;
    }
    const empty = '<div class="empty-state"><div>🐾</div><h3>No pets in your account</h3><p>Add a pet using the form below.</p></div>';
    return `<div class="container">
      ${intro("YOUR LITTLE FAMILY", `My Pets <span class="count-pill">${list.length}</span>`, "Keep important details for each pet in one place.", '<a class="button" href="#addPet">＋ Add a pet</a>')}
      <section class="pet-grid">${list.map(petCard).join("") || empty}</section>
      ${petForm()}
    </div>`;
  }

  /* ---------- appointments ---------- */

  function appointmentActions(a, admin) {
    if (a.status !== "Pending") return admin ? "Reviewed" : "";
    if (admin) {
      return `<button class="button button-small" data-approve="${a.id}">Approve</button>
              <button class="button button-small button-danger" data-reject="${a.id}">Reject</button>`;
    }
    return `<button class="text-link" data-cancel="${a.id}">Cancel request</button>`;
  }

  function appointmentTable(rows, admin = false) {
    const body =
      rows
        .map(
          (a) => `<tr>
            <td><strong>${esc(a.pet)}</strong></td>
            ${admin ? `<td>${esc(a.owner)}</td>` : ""}
            <td>${esc(a.date)}<small class="table-sub">${esc(a.time)}</small></td>
            <td>${esc(a.reason)}</td>
            <td><span class="status ${cssClass(a.status)}">${esc(a.status)}</span></td>
            <td><div class="inline-actions">${appointmentActions(a, admin)}</div></td>
          </tr>`,
        )
        .join("") || `<tr><td colspan="${admin ? 6 : 5}">No appointments to display.</td></tr>`;
    return `<div class="table-wrap"><table><thead><tr><th>Pet</th>${admin ? "<th>Owner</th>" : ""}<th>Date & time</th><th>Reason</th><th>Status</th><th>Actions</th></tr></thead><tbody>${body}</tbody></table></div>`;
  }

  function appointmentForm() {
    if (!pets().length) {
      return '<div class="empty-state"><div>🐾</div><h3>Add a pet first</h3><a class="button" href="pets.php">Add a pet →</a></div>';
    }
    return `<form id="appointmentForm" class="form-grid">
      <label>Pet *<select name="petId" required><option value="">Select your pet</option>${pets().map((p) => `<option value="${p.id}">${esc(p.name)}</option>`).join("")}</select></label>
      <label>Reason *<select name="reason" required><option value="">Choose reason</option>${options(REASONS)}</select></label>
      <label>Date *<input type="date" name="date" min="${today()}" required></label>
      <label>Preferred time *<input type="time" name="time" required></label>
      <div class="full-width"><button class="button">Request appointment →</button></div>
    </form>`;
  }

  function appointmentsPage() {
    if (isAdmin()) {
      return `<div class="container">${intro("CLINIC WORKFLOW", "Appointment requests", "Review requests from all users. Approve or reject pending visits.")}
        <section class="panel">
          <div class="toolbar"><h2>All requests</h2>
            <select id="appointmentFilter" aria-label="Filter status"><option value="all">All statuses</option>${options(["Pending", "Confirmed", "Rejected", "Cancelled"])}</select>
          </div>
          <div id="appointmentTable">${appointmentTable(appointments(), true)}</div>
        </section></div>`;
    }
    return `<div class="container">${intro("PLAN THEIR NEXT VISIT", "My Appointments", "Request a visit for one of your pets and track the clinic's response.")}
      <section class="panel">
        <div class="panel-heading"><div><h2>Your requests</h2><p>Requests remain pending until the admin reviews them.</p></div><span class="count-pill">${appointments().length} total</span></div>
        ${appointmentTable(appointments())}
      </section>
      <section class="panel"><span class="eyebrow">NEW REQUEST</span><h2>Book an appointment</h2><p class="muted">Your request will appear in your appointment list.</p>${appointmentForm()}</section>
    </div>`;
  }

  /* ---------- care records ---------- */

  function recordTable(rows, admin = false) {
    const body =
      rows
        .map((r) => {
          const due = dueDate(r.next);
          return `<tr>
            <td><strong>${esc(r.pet)}</strong></td>
            ${admin ? `<td>${esc(r.owner)}</td>` : ""}
            <td>${esc(r.type)}</td>
            <td>${esc(r.details)}</td>
            <td>${esc(r.date)}</td>
            <td>${esc(r.next || "—")}${r.next ? `<small class="table-sub"><span class="status ${due.kind}">${esc(due.label)}</span></small>` : ""}</td>
            ${admin ? `<td><div class="inline-actions"><button class="button button-small" data-edit-record="${r.id}">Edit</button><button class="button button-small button-danger" data-delete-record="${r.id}">Delete</button></div></td>` : ""}
          </tr>`;
        })
        .join("") || `<tr><td colspan="${admin ? 7 : 6}">No care records available.</td></tr>`;
    return `<div class="table-wrap"><table><thead><tr><th>Pet</th>${admin ? "<th>Owner</th>" : ""}<th>Type</th><th>Details</th><th>Recorded</th><th>Next due</th>${admin ? "<th>Action</th>" : ""}</tr></thead><tbody>${body}</tbody></table></div>`;
  }

  function recordForm() {
    return `<section class="panel" id="recordPanel">
      <span class="eyebrow" id="recordFormEyebrow">ADD A RECORD</span><h2>Care record</h2>
      <form id="recordForm" class="form-grid">
        <input type="hidden" name="id" value="">
        <label>Pet *<select name="petId" required><option value="">Choose a pet</option>${pets().map((p) => `<option value="${p.id}">${esc(p.name)} — ${esc(p.owner)}</option>`).join("")}</select></label>
        <label>Record type *<select name="type" required><option value="">Choose type</option>${options(RECORD_TYPES)}</select></label>
        <label>Record date *<input type="date" name="date" max="${today()}" value="${today()}" required></label>
        <label>Next due date<input type="date" name="next"></label>
        <label class="full-width">Details *<textarea name="details" rows="3" maxlength="2000" required></textarea></label>
        <div class="full-width inline-actions">
          <button class="button" id="recordSubmit">Add care record →</button>
          <button class="button button-outline" type="button" id="recordCancel" hidden>Cancel editing</button>
        </div>
      </form>
    </section>`;
  }

  function planner(list) {
    const alerts = list
      .map((r) => ({ ...r, due: dueDate(r.next) }))
      .filter((r) => ["overdue", "due-today", "due-soon"].includes(r.due.kind))
      .sort((a, b) => a.next.localeCompare(b.next));
    const items = alerts
      .map(
        (r) => `<article class="care-alert">
          <div><strong>${esc(r.pet)} · ${esc(r.type)}</strong><p>${esc(r.details)}</p><small>Next due: ${esc(r.next)}</small></div>
          <div class="care-alert-action"><span class="status ${r.due.kind}">${esc(r.due.label)}</span>${isAdmin() ? "" : '<a class="button button-small" href="appointments.php">Request a visit</a>'}</div>
        </article>`,
      )
      .join("");
    const clear = '<div class="care-clear"><strong>✓ No care dates due in the next 30 days</strong><p>New dates are checked when this page opens.</p></div>';
    return `<section class="panel">
      <div class="panel-heading"><div><span class="eyebrow">DATE-BASED AUTOMATION</span><h2>Preventive care planner</h2><p>Checks next-due dates in the care records.</p></div><span class="count-pill">${alerts.length} alert${alerts.length === 1 ? "" : "s"}</span></div>
      ${alerts.length ? `<div class="care-alert-list">${items}</div>` : clear}
      <p class="care-disclaimer">Organizational reminder only, not medical advice. Confirm care schedules with a veterinarian.</p>
    </section>`;
  }

  function recordsPage() {
    if (isAdmin()) {
      return `<div class="container">${intro("AUTHORIZED STAFF AREA", "Medical records", "Add, edit and remove care records for registered pets.")}
        <section class="panel"><h2>All care records</h2><p>Records appear in user care history and the date-based planner.</p>${recordTable(records(), true)}</section>
        ${recordForm()}</div>`;
    }
    return `<div class="container">${intro("HEALTH & WELLBEING", "My Care Records", "View the care history entered by clinic staff.")}
      ${planner(records())}
      <section class="panel">
        <div class="panel-heading"><div><h2>Medical history</h2><p>For medical advice, contact your veterinarian.</p></div>
          <select id="recordFilter" aria-label="Filter records by pet"><option value="all">All my pets</option>${pets().map((p) => `<option>${esc(p.name)}</option>`).join("")}</select>
        </div>
        <div id="recordTable">${recordTable(records())}</div>
      </section></div>`;
  }

  /* ---------- home and admin dashboard ---------- */

  function statCard(iconClass, symbol, label, value) {
    return `<article class="stat-card"><span class="stat-icon ${iconClass}">${symbol}</span><div><small>${label}</small><strong>${value}</strong></div></article>`;
  }

  function featureCard(href, iconClass, symbol, title, text, action) {
    return `<a class="feature-card" href="${href}"><div class="feature-icon ${iconClass}">${symbol}</div><h3>${title}</h3><p>${text}</p><span class="card-arrow">${action}</span></a>`;
  }

  function homePage() {
    const admin = isAdmin();
    const hero = admin
      ? { kicker: "CLINIC WORKSPACE", title: "Care starts with<br><em>good organization.</em>", text: "Review appointment requests, manage care records, and monitor clinic data.", primary: ["admin-appointments.php", "Review requests →"], secondary: ["admin-records.php", "Manage records"] }
      : { kicker: "YOUR PET'S CARE, IN ONE PLACE", title: "Happy pets start<br>with <em>good care.</em>", text: "Keep pet profiles, veterinary appointments, and important care records organized in one friendly place.", primary: ["pets.php", "Explore my pets →"], secondary: ["appointments.php", "View appointments"] };
    const features = admin
      ? featureCard("admin-appointments.php", "peach", "🗓️", "Appointment requests", "Review pending visits and approve or reject them.", "Review requests →") +
        featureCard("admin-records.php", "green", "💚", "Medical records", "Add care records and next-due dates for pets.", "Manage records →") +
        featureCard("pets.php", "lavender", "🐾", "Pet directory", "View pet profiles and owners.", "View pets →")
      : featureCard("pets.php", "peach", "🐾", "My Pets", "Keep names, breeds, ages, and notes together.", "Explore pets →") +
        featureCard("appointments.php", "green", "🗓️", "Appointments", "Request a visit and track its status.", "Manage visits →") +
        featureCard("records.php", "lavender", "💚", "Care records", "See medical notes and date-based reminders.", "View care history →");

    return `<div class="container">
      <section class="hero">
        <div>
          <span class="eyebrow">${hero.kicker}</span><h1>${hero.title}</h1><p>${hero.text}</p>
          <div class="actions"><a class="button" href="${hero.primary[0]}">${hero.primary[1]}</a><a class="text-link" href="${hero.secondary[0]}">${hero.secondary[1]}</a></div>
          <span class="small-note">✓ Simple · Organized · Pet-first</span>
        </div>
        <div class="hero-art"><span class="hero-pet">🐶</span>
          <div class="floating-card float-one"><strong>💚 Every tail has a story</strong><small>Make their care count</small></div>
          <div class="floating-card float-two"><strong>📅 Care dates checked</strong><small>Turn dates into next steps</small></div>
        </div>
      </section>
      <section class="stats-grid">
        ${statCard("green", "🐾", admin ? "Registered pets" : "My pets", pets().length)}
        ${statCard("peach", "📅", admin ? "All requests" : "My appointments", appointments().length)}
        ${statCard("lavender", "📋", admin ? "Care records" : "My care records", records().length)}
      </section>
      <section class="section-heading"><span class="eyebrow">QUICK ACCESS</span><h2>${admin ? "Clinic tools" : "Everything your pet needs"}</h2><p>${admin ? "Manage requests and care information from admin tools." : "Quick access to your pet profiles and care history."}</p></section>
      <section class="feature-grid">${features}</section>
      ${planner(records())}
      <div class="notice"><span class="notice-icon">✦</span><div><strong>A small reminder for big love</strong><p>For medical advice, always contact your veterinarian.</p></div></div>
    </div>`;
  }

  function adminPage() {
    const pending = appointments().filter((a) => a.status === "Pending").length;
    const latest = appointments().slice().sort((a, b) => b.id - a.id).slice(0, 4);
    return `<div class="container">${intro("ADMINISTRATION", "Admin dashboard", "A separate workspace for clinic administration.")}
      <section class="stats-grid">
        ${statCard("green", "🐾", "Registered pets", pets().length)}
        ${statCard("peach", "📅", "Pending requests", pending)}
        ${statCard("lavender", "📋", "Care records", records().length)}
      </section>
      <section class="feature-grid">
        ${featureCard("admin-appointments.php", "peach", "🗓️", "Review appointments", `${pending} request(s) need a decision.`, "Open requests →")}
        ${featureCard("admin-records.php", "green", "💚", "Manage medical records", "Add next-due dates to activate care alerts.", "Manage records →")}
        ${featureCard("pets.php", "lavender", "🐾", "Pet directory", "View pet profiles and their owners.", "View directory →")}
      </section>
      <section class="panel">
        <div class="panel-heading"><div><h2>Latest requests</h2><p>Use the appointment page to approve or reject requests.</p></div><a class="text-link" href="admin-appointments.php">View all →</a></div>
        ${appointmentTable(latest, true)}
      </section>
      ${planner(records())}
    </div>`;
  }

  /* ---------- messages ---------- */

  function messagesPage() {
    const recipient = isAdmin()
      ? '<label>Send to<select name="recipient_id" id="messageRecipient" required><option value="">Loading pet owners…</option></select></label>'
      : "";
    return `<div class="container">${intro("PETCARE INBOX", "Messages", "Contact the clinic administrator or reply to pet owners.")}
      <section class="panel">
        <form id="messageForm" class="form-grid">
          <label>Subject<input name="subject" maxlength="160" required></label>
          ${recipient}
          <label class="full">Message<textarea name="body" rows="4" maxlength="5000" required></textarea></label>
          <div><button class="button" type="submit">Send message</button></div>
        </form>
        <p id="messageError" role="status"></p>
      </section>
      <section class="panel">
        <div class="panel-heading"><h2>Conversation history</h2><button class="button button-small button-outline" id="refreshMessages" type="button">Refresh</button></div>
        <div id="messageList"><p>Loading messages…</p></div>
      </section></div>`;
  }

  function messageList(messages) {
    if (!messages.length) return "<p>No messages yet.</p>";
    return messages
      .map(
        (m) => `<article class="message-item"><div class="panel-heading"><strong>${esc(m.subject)}</strong><small>${esc(m.sender_name)} → ${esc(m.recipient_name)} · ${esc(m.created_at)}</small></div><p>${esc(m.body).replace(/\n/g, "<br>")}</p></article>`,
      )
      .join("");
  }

  /** Which function renders which page. Login/register are server-rendered. */
  const pages = {
    home: homePage,
    pets: petsPage,
    appointments: appointmentsPage,
    records: recordsPage,
    admin: adminPage,
    "admin-appointments": appointmentsPage,
    "admin-records": recordsPage,
    messages: messagesPage,
  };

  Object.assign(PetCare, { views: { pages, message, appointmentTable, recordTable, messageList } });
})();
