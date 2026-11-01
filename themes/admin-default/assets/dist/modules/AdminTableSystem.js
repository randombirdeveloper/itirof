export function init(root) {
  if (!root || typeof document === "undefined") return;

  const systems = root.matches("[data-admin-table-system]")
    ? [root]
    : Array.from(root.querySelectorAll("[data-admin-table-system]"));

  systems.forEach((system) => {
    initTableInstance(system);
  });
}

function initTableInstance(system) {
  const scope = system.getAttribute("data-admin-table-system") || "default";
  const modeKey = `admin_table_view_mode_${scope}`;
  const defaultMode = system.getAttribute("data-default-view-mode") || "table";

  const modeButtons = Array.from(system.querySelectorAll("[data-view-mode-btn]"));
  const searchInput = system.querySelector("[data-table-search]");
  const filterSelects = Array.from(system.querySelectorAll("[data-table-filter]"));
  const countBadge = system.querySelector("[data-table-count]");
  const bulkBar = system.querySelector("[data-admin-bulk-bar]");
  const bulkCount = system.querySelector("[data-bulk-selected-count]");
  const masterChecks = Array.from(system.querySelectorAll("[data-select-all]"));
  const clearBtn = system.querySelector("[data-bulk-deselect]");
  const bulkDeleteBtn = system.querySelector("[data-bulk-delete]");

  const getItems = () => Array.from(system.querySelectorAll("[data-table-item]"));
  const getItemChecks = () => Array.from(system.querySelectorAll("[data-item-select]"));

  const applyViewMode = (mode) => {
    const validMode = mode === "cards" ? "cards" : "table";
    system.setAttribute("data-view-mode", validMode);
    try { window.localStorage.setItem(modeKey, validMode); } catch {}

    modeButtons.forEach((btn) => {
      const isMatch = btn.getAttribute("data-view-mode-btn") === validMode;
      btn.classList.toggle("is-active", isMatch);
      btn.setAttribute("aria-pressed", isMatch ? "true" : "false");
    });
  };

  try {
    const saved = window.localStorage.getItem(modeKey);
    applyViewMode(saved || defaultMode);
  } catch {
    applyViewMode(defaultMode);
  }

  modeButtons.forEach((btn) => {
    btn.addEventListener("click", () => {
      applyViewMode(btn.getAttribute("data-view-mode-btn") || "table");
    });
  });

  const syncBulkState = () => {
    const allChecks = getItemChecks();
    const visibleChecks = allChecks.filter((cb) => {
      const item = cb.closest("[data-table-item]");
      return item && !item.hidden;
    });

    const checkedVisible = visibleChecks.filter((cb) => cb.checked);
    const count = checkedVisible.length;

    if (bulkCount) bulkCount.textContent = String(count);
    if (bulkBar) {
      bulkBar.hidden = count === 0;
      bulkBar.classList.toggle("is-active", count > 0);
    }

    masterChecks.forEach((master) => {
      master.checked = visibleChecks.length > 0 && count === visibleChecks.length;
      master.indeterminate = count > 0 && count < visibleChecks.length;
    });
  };

  const applyFilters = () => {
    const q = (searchInput ? searchInput.value : "").trim().toLowerCase();
    const filterValues = {};
    filterSelects.forEach((sel) => {
      filterValues[sel.getAttribute("data-table-filter") || "status"] = sel.value;
    });

    const items = getItems();
    let visibleCount = 0;

    items.forEach((item) => {
      const text = (item.getAttribute("data-filter-text") || item.textContent || "").toLowerCase();
      const status = item.getAttribute("data-filter-status") || "";
      const matchesQuery = q === "" || text.includes(q);
      const matchesStatus = !filterValues.status || filterValues.status === "all" || status === filterValues.status;
      const visible = matchesQuery && matchesStatus;

      item.hidden = !visible;
      if (visible) visibleCount += 1;
      else {
        const cb = item.querySelector("[data-item-select]");
        if (cb) cb.checked = false;
      }
    });

    if (countBadge) {
      countBadge.textContent = `${visibleCount} / ${items.length}`;
    }

    const emptyBox = system.querySelector("[data-table-empty]");
    if (emptyBox) emptyBox.hidden = visibleCount > 0;

    syncBulkState();
  };

  if (searchInput) {
    searchInput.addEventListener("input", applyFilters);
  }
  filterSelects.forEach((sel) => sel.addEventListener("change", applyFilters));

  system.addEventListener("change", (e) => {
    const target = e.target instanceof Element ? e.target : null;
    if (!target) return;

    if (target.matches("[data-select-all]")) {
      const shouldCheck = Boolean(target.checked);
      getItemChecks().forEach((cb) => {
        const item = cb.closest("[data-table-item]");
        if (item && !item.hidden) {
          cb.checked = shouldCheck;
          syncItemCheckedState(cb, shouldCheck);
        }
      });
      syncBulkState();
      return;
    }

    if (target.matches("[data-item-select]")) {
      syncItemCheckedState(target, Boolean(target.checked));
      syncBulkState();
    }
  });

  const syncItemCheckedState = (checkbox, isChecked) => {
    const row = checkbox.closest("tr");
    if (row) row.classList.toggle("is-selected", isChecked);
    const card = checkbox.closest(".admin-data-card");
    if (card) card.classList.toggle("is-selected", isChecked);

    const itemId = checkbox.getAttribute("data-item-select");
    if (itemId) {
      system.querySelectorAll(`[data-item-select="${itemId}"]`).forEach((other) => {
        if (other !== checkbox) other.checked = isChecked;
      });
    }
  };

  if (clearBtn) {
    clearBtn.addEventListener("click", () => {
      getItemChecks().forEach((cb) => {
        cb.checked = false;
        syncItemCheckedState(cb, false);
      });
      syncBulkState();
    });
  }

  if (bulkDeleteBtn) {
    bulkDeleteBtn.addEventListener("click", async () => {
      const checkedBoxes = getItemChecks().filter((cb) => {
        const item = cb.closest("[data-table-item]");
        return item && !item.hidden && cb.checked;
      });

      if (!checkedBoxes.length) return;
      const count = checkedBoxes.length;
      const confirmMsg = bulkDeleteBtn.getAttribute("data-confirm-text") || `${count} öğeyi kalıcı olarak silmek istediğinizden emin misiniz?`;
      if (!window.confirm(confirmMsg)) return;

      bulkDeleteBtn.disabled = true;

      for (const cb of checkedBoxes) {
        const form = cb.closest("[data-table-item]")?.querySelector("form[action*='delete']");
        if (form && typeof form.requestSubmit === "function") {
          try {
            const formData = new FormData(form);
            await fetch(form.action, { method: "POST", body: formData, headers: { "X-Requested-With": "XMLHttpRequest" } });
          } catch {}
        }
      }

      window.location.reload();
    });
  }

  applyFilters();
}

export default { init };
