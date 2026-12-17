/**
 * Controller layer of the browser: validates forms, calls the CRUD endpoints
 * of api.php and re-renders the page after every change.
 */
(() => {
  "use strict";
  const PetCare = (window.PetCare = window.PetCare || {});
  const { $, $$, api, toast, today, session, views } = PetCare;

  const text = (formData, key) => String(formData.get(key) ?? "").trim();
  const find = (list, id) => list.find((item) => item.id === Number(id));

  /** Runs an API call, refreshes the cached data, re-renders and reports the result. */
  async function mutate(action, body, successMessage) {
    try {
      await api(action, body);
      await PetCare.refresh();
      PetCare.render();
      toast(successMessage);
    } catch (error) {
      toast(error.message);
    }
  }

  /** Native HTML5 validation first; returns true when the form may be submitted. */
  function formIsValid(form) {
    if (form.checkValidity()) return true;
    form.reportValidity();
    return false;
  }

  /* ---------- pets ---------- */

  function bindPets() {
    const form = $("#petForm");
    if (!form) return;

    const resetForm = () => {
      form.reset();
      form.elements.id.value = "";
      $("#petSubmit").textContent = "Add pet →";
      $("#petFormEyebrow").textContent = "ADD A NEW FRIEND";
      $("#petCancel").hidden = true;
    };

    form.addEventListener("submit", (event) => {
      event.preventDefault();
      if (!formIsValid(form)) return;
      const data = new FormData(form);
      const body = { name: text(data, "name"), species: text(data, "species"), breed: text(data, "breed"), age: text(data, "age"), notes: text(data, "notes") };
      if (!body.name) return toast("Enter a pet name.");
      const id = text(data, "id");
      if (id) mutate("pets_update", { ...body, id: Number(id) }, "Pet updated.");
      else mutate("pets_create", body, "Pet added successfully.");
    });

    $("#petCancel").addEventListener("click", resetForm);

    $$("[data-edit-pet]").forEach((button) =>
      button.addEventListener("click", () => {
        const pet = find(session.data.pets, button.dataset.editPet);
        if (!pet) return;
        for (const key of ["name", "species", "breed", "age", "notes"]) form.elements[key].value = pet[key] ?? "";
        form.elements.id.value = pet.id;
        $("#petSubmit").textContent = "Save changes →";
        $("#petFormEyebrow").textContent = `EDITING ${pet.name.toUpperCase()}`;
        $("#petCancel").hidden = false;
        form.scrollIntoView({ behavior: "smooth", block: "center" });
      }),
    );

    $$("[data-remove-pet]").forEach((button) =>
      button.addEventListener("click", () => {
        const pet = find(session.data.pets, button.dataset.removePet);
        if (!pet || !confirm(`Remove ${pet.name} and its appointments and records?`)) return;
        mutate("pets_delete", { id: pet.id }, "Pet and linked entries removed.");
      }),
    );
  }

  /* ---------- appointments ---------- */

  function bindAppointments() {
    const form = $("#appointmentForm");
    form?.addEventListener("submit", (event) => {
      event.preventDefault();
      if (!formIsValid(form)) return;
      const data = new FormData(form);
      if (text(data, "date") < today()) return toast("The appointment date cannot be in the past.");
      mutate(
        "appointments_create",
        { petId: Number(data.get("petId")), reason: text(data, "reason"), date: text(data, "date"), time: text(data, "time") },
        "Appointment request submitted.",
      );
    });

    const bindAppointmentActions = () => {
      $$("[data-cancel]").forEach((button) =>
        button.addEventListener("click", () => mutate("appointments_cancel", { id: Number(button.dataset.cancel) }, "Request cancelled.")),
      );
      $$("[data-approve],[data-reject]").forEach((button) =>
        button.addEventListener("click", () => {
          const approve = button.hasAttribute("data-approve");
          const id = Number(button.dataset.approve || button.dataset.reject);
          mutate("appointments_review", { id, status: approve ? "Confirmed" : "Rejected" }, approve ? "Appointment confirmed." : "Appointment rejected.");
        }),
      );
    };
    bindAppointmentActions();
    const filter = $("#appointmentFilter");
    filter?.addEventListener("change", () => {
      const rows = session.data.appointments.filter((a) => filter.value === "all" || a.status === filter.value);
      $("#appointmentTable").innerHTML = views.appointmentTable(rows, true);
      bindAppointmentActions();
    });
  }

  /* ---------- care records ---------- */

  function bindRecords() {
    const form = $("#recordForm");
    if (form) {
      const resetForm = () => {
        form.reset();
        form.elements.id.value = "";
        form.elements.date.value = today();
        $("#recordSubmit").textContent = "Add care record →";
        $("#recordFormEyebrow").textContent = "ADD A RECORD";
        $("#recordCancel").hidden = true;
      };

      form.addEventListener("submit", (event) => {
        event.preventDefault();
        if (!formIsValid(form)) return;
        const data = new FormData(form);
        const date = text(data, "date");
        const next = text(data, "next");
        if (date > today()) return toast("The record date cannot be in the future.");
        if (next && next < date) return toast("The next due date cannot be before the record date.");
        const body = { petId: Number(data.get("petId")), type: text(data, "type"), details: text(data, "details"), date, next };
        const id = text(data, "id");
        if (id) mutate("records_update", { ...body, id: Number(id) }, "Care record updated.");
        else mutate("records_create", body, "Care record added successfully.");
      });

      $("#recordCancel").addEventListener("click", resetForm);

      $$("[data-edit-record]").forEach((button) =>
        button.addEventListener("click", () => {
          const record = find(session.data.records, button.dataset.editRecord);
          if (!record) return;
          form.elements.id.value = record.id;
          form.elements.petId.value = record.petId;
          form.elements.type.value = record.type;
          form.elements.date.value = record.date;
          form.elements.next.value = record.next || "";
          form.elements.details.value = record.details;
          $("#recordSubmit").textContent = "Save changes →";
          $("#recordFormEyebrow").textContent = "EDITING RECORD";
          $("#recordCancel").hidden = false;
          form.scrollIntoView({ behavior: "smooth", block: "center" });
        }),
      );
    }

    $$("[data-delete-record]").forEach((button) =>
      button.addEventListener("click", () => {
        if (confirm("Delete this care record?")) mutate("records_delete", { id: Number(button.dataset.deleteRecord) }, "Care record deleted.");
      }),
    );

    const filter = $("#recordFilter");
    filter?.addEventListener("change", () => {
      const rows = session.data.records.filter((r) => filter.value === "all" || r.pet === filter.value);
      $("#recordTable").innerHTML = views.recordTable(rows);
    });
  }

  /* ---------- messages ---------- */

  async function loadMessages() {
    const list = $("#messageList");
    if (!list) return;
    try {
      const result = await api("messages_list");
      list.innerHTML = views.messageList(result.messages);
      if (session.user.role === "admin") {
        const owners = await api("messages_users");
        const select = $("#messageRecipient");
        if (select) {
          select.innerHTML =
            '<option value="">Choose a pet owner</option>' +
            owners.users.map((u) => `<option value="${u.id}">${PetCare.esc(u.name)} (${PetCare.esc(u.email)})</option>`).join("");
        }
      }
    } catch (error) {
      list.textContent = error.message;
    }
  }

  function bindMessages() {
    const form = $("#messageForm");
    if (!form) return;
    form.addEventListener("submit", async (event) => {
      event.preventDefault();
      const error = $("#messageError");
      error.textContent = "";
      if (!formIsValid(form)) return;
      const data = new FormData(form);
      const body = { subject: text(data, "subject"), body: text(data, "body") };
      if (session.user.role === "admin") body.recipient_id = Number(data.get("recipient_id"));
      try {
        await api("messages_send", body);
        form.reset();
        toast("Message sent.");
        loadMessages();
      } catch (e) {
        error.textContent = e.message;
      }
    });
    $("#refreshMessages")?.addEventListener("click", loadMessages);
    loadMessages();
  }

  /* ---------- sign in / register (forms rendered by PHP) ---------- */

  function bindAuth() {
    const submitTo = (formId, errorId, action, fields) => {
      const form = $(formId);
      form?.addEventListener("submit", async (event) => {
        event.preventDefault();
        const error = $(errorId);
        error.textContent = "";
        if (!formIsValid(form)) return;
        const data = new FormData(form);
        try {
          const result = await api(action, Object.fromEntries(fields.map((f) => [f, String(data.get(f) ?? "")])));
          location.href = result.user.role === "admin" ? "admin.php" : "home.php";
        } catch (e) {
          error.textContent = e.message;
        }
      });
    };
    submitTo("#loginForm", "#loginError", "login", ["email", "password"]);
    submitTo("#registerForm", "#registerError", "register", ["name", "email", "password"]);
  }

  PetCare.bind = () => {
    bindPets();
    bindAppointments();
    bindRecords();
    bindMessages();
  };
  PetCare.bindAuth = bindAuth;
})();
