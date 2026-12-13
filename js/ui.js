/** Small UI helpers shared by every page script. */
(() => {
  "use strict";
  const PetCare = (window.PetCare = window.PetCare || {});

  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

  const ESCAPES = { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" };
  const esc = (value) => String(value ?? "").replace(/[&<>"']/g, (c) => ESCAPES[c]);

  const pad = (n) => String(n).padStart(2, "0");
  function today() {
    const d = new Date();
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
  }

  function toast(message) {
    const el = $("#toast");
    if (!el) return;
    el.textContent = message;
    el.classList.add("show");
    setTimeout(() => el.classList.remove("show"), 2400);
  }

  const SPECIES_ICONS = { Dog: "🐶", Cat: "🐱", Bird: "🐦", Rabbit: "🐰" };
  const icon = (species) => SPECIES_ICONS[species] || "🐾";
  const cssClass = (text) => String(text).toLowerCase().replace(/\s+/g, "-");

  /** Describes how close a next-due date is: {kind, label}. */
  function dueDate(next) {
    if (!next) return { kind: "unknown", label: "No date set" };
    const days = Math.round((new Date(next + "T00:00:00") - new Date(today() + "T00:00:00")) / 86400000);
    if (Number.isNaN(days)) return { kind: "unknown", label: "Date not set" };
    if (days < 0) return { kind: "overdue", label: `Overdue by ${-days} day${days === -1 ? "" : "s"}` };
    if (days === 0) return { kind: "due-today", label: "Due today" };
    if (days <= 30) return { kind: "due-soon", label: `Due in ${days} day${days === 1 ? "" : "s"}` };
    return { kind: "scheduled", label: `Due in ${days} days` };
  }

  Object.assign(PetCare, { $, $$, esc, today, toast, icon, cssClass, dueDate });
})();
