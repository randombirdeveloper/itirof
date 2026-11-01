export function init(root) {
  if (!root || typeof document === "undefined") return;
  const list = root.matches("[data-admin-table-system]")
    ? [root]
    : Array.from(root.querySelectorAll("[data-admin-table-system]"));
  list.forEach((s) => initTableInstance(s));
}

function initTableInstance(system) {
  const scope = system.getAttribute("data-admin-table-system") || "default";
  const modeKey = `admin_table_view_mode_${scope}`;
  const defaultMode = system.getAttribute("data-default-view-mode") || "table";

  const modeButtons = Array.from(system.querySelectorAll("[data-view-mode-btn]"));
  const searchInput = system.querySelector("[data-table-search]");
  const filterSelects = Array.from(system.querySelectorAll("[data-table-filter]"));
  const sortSelect = system.querySelector("[data-table-sort]");
  const countBadge = system.querySelector("[data-table-count]");
  const bulkBar = system.querySelector("[data-admin-bulk-bar]");
  const bulkCount = system.querySelector("[data-bulk-selected-count]");
  const masterChecks = Array.from(system.querySelectorAll("[data-select-all]"));
  const clearBtn = system.querySelector("[data-bulk-deselect]");
  const bulkButtons = Array.from(system.querySelectorAll("[data-bulk-action]"));
  const tbody = system.querySelector("tbody");
  const cardsGrid = system.querySelector(".admin-cards-grid");

  const getItems = () => Array.from(system.querySelectorAll("[data-table-item]"));
  const getItemChecks = () => Array.from(system.querySelectorAll("[data-item-select]"));

  const applyViewMode = (mode) => {
    const valid = mode === "cards" ? "cards" : "table";
    system.setAttribute("data-view-mode", valid);
    try {
      window.localStorage.setItem(modeKey, valid);
      document.cookie = `${modeKey}=${valid}; Path=/; SameSite=Lax; Max-Age=31536000`;
    } catch {}

    modeButtons.forEach((btn) => {
      const match = btn.getAttribute("data-view-mode-btn") === valid;
      btn.classList.toggle("is-active", match);
      btn.setAttribute("aria-pressed", match ? "true" : "false");
    });
  };

  try {
    applyViewMode(window.localStorage.getItem(modeKey) || defaultMode);
  } catch {
    applyViewMode(defaultMode);
  }

  modeButtons.forEach((btn) => {
    btn.addEventListener("click", () => applyViewMode(btn.getAttribute("data-view-mode-btn") || "table"));
  });

  const syncBulkState = () => {
    const all = getItemChecks();
    const visible = all.filter((cb) => {
      const item = cb.closest("[data-table-item]");
      return item && !item.hidden;
    });
    const checked = visible.filter((cb) => cb.checked);
    const count = checked.length;

    if (bulkCount) bulkCount.textContent = String(count);
    if (bulkBar) {
      bulkBar.hidden = count === 0;
      bulkBar.classList.toggle("is-active", count > 0);
    }
    masterChecks.forEach((m) => {
      m.checked = visible.length > 0 && count === visible.length;
      m.indeterminate = count > 0 && count < visible.length;
    });
  };

  const applyFilters = () => {
    const q = (searchInput ? searchInput.value : "").trim().toLowerCase();
    const fVals = {};
    filterSelects.forEach((sel) => {
      fVals[sel.getAttribute("data-table-filter") || "status"] = sel.value;
    });

    const items = getItems();
    let visibleCount = 0;

    items.forEach((item) => {
      const text = (item.getAttribute("data-filter-text") || item.textContent || "").toLowerCase();
      const status = item.getAttribute("data-filter-status") || "";
      const matchQ = q === "" || text.includes(q);
      const matchS = !fVals.status || fVals.status === "all" || status === fVals.status;
      const ok = matchQ && matchS;
      item.hidden = !ok;
      if (ok) {
        visibleCount += 1;
      } else {
        const cb = item.querySelector("[data-item-select]");
        if (cb) cb.checked = false;
      }
    });

    if (countBadge) countBadge.textContent = `${visibleCount} / ${items.length}`;
    const emptyBox = system.querySelector("[data-table-empty]");
    if (emptyBox) emptyBox.hidden = visibleCount > 0;
    syncBulkState();
  };

  if (searchInput) searchInput.addEventListener("input", applyFilters);
  filterSelects.forEach((sel) => sel.addEventListener("change", applyFilters));

  const syncItem = (cb, checked) => {
    cb.closest("tr")?.classList.toggle("is-selected", checked);
    cb.closest(".admin-data-card")?.classList.toggle("is-selected", checked);
    const id = cb.getAttribute("data-item-select");
    if (id) {
      system.querySelectorAll(`[data-item-select="${id}"]`).forEach((other) => {
        if (other !== cb) {
          other.checked = checked;
          other.closest("tr")?.classList.toggle("is-selected", checked);
          other.closest(".admin-data-card")?.classList.toggle("is-selected", checked);
        }
      });
    }
  };

  system.addEventListener("change", (e) => {
    const el = e.target instanceof Element ? e.target : null;
    if (!el) return;
    if (el.matches("[data-select-all]")) {
      const checked = Boolean(el.checked);
      getItemChecks().forEach((cb) => {
        const item = cb.closest("[data-table-item]");
        if (item && !item.hidden) {
          cb.checked = checked;
          syncItem(cb, checked);
        }
      });
      syncBulkState();
      return;
    }
    if (el.matches("[data-item-select]")) {
      syncItem(el, Boolean(el.checked));
      syncBulkState();
    }
  });

  if (clearBtn) {
    clearBtn.addEventListener("click", () => {
      getItemChecks().forEach((cb) => {
        cb.checked = false;
        syncItem(cb, false);
      });
      syncBulkState();
    });
  }

  bulkButtons.forEach((btn) => {
    btn.addEventListener("click", async () => {
      const checked = getItemChecks().filter((cb) => {
        const item = cb.closest("[data-table-item]");
        return item && !item.hidden && cb.checked;
      });
      if (!checked.length) return;
      const msg = btn.getAttribute("data-confirm-text") || `${checked.length} items`;
      if (!window.confirm(msg)) return;
      btn.disabled = true;

      const bulkForm = system.querySelector("[data-bulk-action-form]");
      if (bulkForm && typeof bulkForm.requestSubmit === "function") {
        const box = bulkForm.querySelector("[data-bulk-inputs]") || bulkForm;
        box.querySelectorAll('input[name="selected_ids[]"]').forEach((i) => i.remove());
        checked.forEach((cb) => {
          const inp = document.createElement("input");
          inp.type = "hidden";
          inp.name = "selected_ids[]";
          inp.value = cb.getAttribute("data-item-select") || cb.value;
          box.appendChild(inp);
        });
        bulkForm.requestSubmit();
        return;
      }

      for (const cb of checked) {
        const form = cb.closest("[data-table-item]")?.querySelector("form[action*='delete']");
        if (form && typeof form.requestSubmit === "function") {
          try {
            await fetch(form.action, { method: "POST", body: new FormData(form), headers: { "X-Requested-With": "XMLHttpRequest" } });
          } catch {}
        }
      }
      window.location.reload();
    });
  });

  const sortItems = (key, dir) => {
    const isAsc = dir === "asc";
    const cmp = (a, b) => {
      const vA = (a.getAttribute(`data-sort-${key}`) || a.textContent || "").trim();
      const vB = (b.getAttribute(`data-sort-${key}`) || b.textContent || "").trim();
      const nA = parseFloat(vA.replace(/[^0-9.-]/g, ""));
      const nB = parseFloat(vB.replace(/[^0-9.-]/g, ""));
      const isNum = !isNaN(nA) && !isNaN(nB) && !isNaN(Number(vA.replace(/#/g, "")));
      return isNum ? (isAsc ? nA - nB : nB - nA) : (isAsc ? vA.localeCompare(vB) : vB.localeCompare(vA));
    };

    if (tbody) {
      const rows = Array.from(tbody.querySelectorAll("tr[data-table-item]"));
      rows.sort(cmp);
      rows.forEach((r) => tbody.appendChild(r));
    }
    if (cardsGrid) {
      const cards = Array.from(cardsGrid.querySelectorAll(".admin-data-card[data-table-item]"));
      cards.sort(cmp);
      cards.forEach((c) => cardsGrid.appendChild(c));
    }
  };

  const headers = Array.from(system.querySelectorAll("th[data-sort-key]"));
  headers.forEach((th) => {
    th.classList.add("sortable-th");
    if (!th.querySelector(".sort-icon")) {
      const icon = document.createElement("i");
      icon.className = "fa-solid fa-sort sort-icon";
      icon.setAttribute("aria-hidden", "true");
      th.appendChild(icon);
    }

    th.addEventListener("click", () => {
      const key = th.getAttribute("data-sort-key") || "id";
      const current = th.getAttribute("data-sort-dir") || "none";
      const next = current === "asc" ? "desc" : "asc";

      headers.forEach((o) => {
        o.setAttribute("data-sort-dir", "none");
        o.removeAttribute("aria-sort");
        const ico = o.querySelector(".sort-icon");
        if (ico) ico.className = "fa-solid fa-sort sort-icon";
      });

      th.setAttribute("data-sort-dir", next);
      th.setAttribute("aria-sort", next === "asc" ? "ascending" : "descending");
      const ico = th.querySelector(".sort-icon");
      if (ico) ico.className = `fa-solid fa-sort-${next === "asc" ? "up" : "down"} sort-icon`;

      sortItems(key, next);
      if (sortSelect) sortSelect.value = `${key}_${next}`;
    });
  });

  if (sortSelect) {
    sortSelect.addEventListener("change", () => {
      const val = sortSelect.value;
      if (!val || val === "default") return;
      const parts = val.split("_");
      const dir = parts.pop() || "asc";
      const key = parts.join("_");
      const match = headers.find((th) => th.getAttribute("data-sort-key") === key);
      if (match) match.click();
      else sortItems(key, dir);
    });
  }

  applyFilters();
}

export default { init };
