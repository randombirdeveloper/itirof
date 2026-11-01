export function init(element) {
  if (!element || typeof document === "undefined") {
    return;
  }

  let activeCategory = "all";
  let searchQuery = "";
  let statusFilter = "all";

  const permCards = Array.from(element.querySelectorAll("[data-role-perm-card]"));
  const categorySections = Array.from(element.querySelectorAll("[data-role-category-section]"));
  const categoryTabs = Array.from(element.querySelectorAll("[data-role-cat-tab]"));
  const categoryToggles = Array.from(element.querySelectorAll("[data-role-category-toggle]"));
  const searchInput = element.querySelector("[data-role-perm-search]");
  const statusSelect = element.querySelector("[data-role-perm-filter]");
  const selectedCounter = element.querySelector("[data-role-selected-count]");
  const emptyState = element.querySelector("[data-role-empty-state]");

  const syncCardState = (card) => {
    const checkbox = card.querySelector("[data-role-perm-checkbox]");
    if (!checkbox) {
      return false;
    }
    const granted = Boolean(checkbox.checked);
    card.classList.toggle("is-granted", granted);
    card.setAttribute("data-perm-granted", granted ? "1" : "0");
    return granted;
  };

  const refreshCountersAndToggles = () => {
    let totalGranted = 0;
    const catTotals = {};
    const catGranted = {};

    permCards.forEach((card) => {
      const cat = card.getAttribute("data-perm-category") || "other";
      catTotals[cat] = (catTotals[cat] || 0) + 1;
      const granted = syncCardState(card);
      if (granted) {
        totalGranted += 1;
        catGranted[cat] = (catGranted[cat] || 0) + 1;
      }
    });

    if (selectedCounter) {
      selectedCounter.textContent = String(totalGranted);
    }

    const kpiGranted = element.querySelector("[data-role-kpi-granted]");
    if (kpiGranted) {
      kpiGranted.textContent = String(totalGranted);
    }

    const allCountBadge = element.querySelector('[data-role-cat-count="all"]');
    if (allCountBadge) {
      allCountBadge.textContent = `${totalGranted}/${permCards.length}`;
    }

    let activeCatsCount = 0;
    Object.keys(catTotals).forEach((cat) => {
      const g = catGranted[cat] || 0;
      const t = catTotals[cat] || 0;
      if (g > 0) {
        activeCatsCount += 1;
      }
      const badge = element.querySelector(`[data-role-cat-count="${cat}"]`);
      if (badge) {
        badge.textContent = `${g}/${t}`;
      }
    });

    const kpiActiveCats = element.querySelector("[data-role-kpi-active-cats]");
    if (kpiActiveCats) {
      kpiActiveCats.textContent = String(activeCatsCount);
    }

    categoryToggles.forEach((toggle) => {
      const cat = toggle.getAttribute("data-role-category-toggle") || "";
      const g = catGranted[cat] || 0;
      const t = catTotals[cat] || 0;
      toggle.checked = t > 0 && g === t;
    });
  };

  const applyPermissionFilters = () => {
    if (categorySections.length === 0) {
      return;
    }

    const normalizedSearch = searchQuery.trim().toLowerCase();
    let visibleCardsCount = 0;

    categorySections.forEach((section) => {
      const catKey = section.getAttribute("data-role-category-section") || "";
      const categoryMatches = activeCategory === "all" || activeCategory === catKey;
      let sectionVisibleCards = 0;

      const cards = Array.from(section.querySelectorAll("[data-role-perm-card]"));
      cards.forEach((card) => {
        const searchBlob = (card.getAttribute("data-perm-search") || "").toLowerCase();
        const isGranted = card.getAttribute("data-perm-granted") === "1";

        const matchesSearch = normalizedSearch === "" || searchBlob.includes(normalizedSearch);
        const matchesStatus =
          statusFilter === "all" ||
          (statusFilter === "granted" && isGranted) ||
          (statusFilter === "ungranted" && !isGranted);

        const visible = categoryMatches && matchesSearch && matchesStatus;
        card.hidden = !visible;
        if (visible) {
          sectionVisibleCards += 1;
          visibleCardsCount += 1;
        }
      });

      section.hidden = !categoryMatches || sectionVisibleCards === 0;
    });

    if (emptyState) {
      emptyState.hidden = visibleCardsCount > 0;
    }
  };

  categoryTabs.forEach((tab) => {
    tab.addEventListener("click", () => {
      activeCategory = tab.getAttribute("data-role-cat-tab") || "all";
      categoryTabs.forEach((btn) => {
        const isCurrent = btn === tab;
        btn.classList.toggle("is-active", isCurrent);
        btn.setAttribute("aria-selected", isCurrent ? "true" : "false");
      });
      applyPermissionFilters();
    });
  });

  if (searchInput) {
    searchInput.addEventListener("input", () => {
      searchQuery = searchInput.value || "";
      applyPermissionFilters();
    });
  }

  if (statusSelect) {
    statusSelect.addEventListener("change", () => {
      statusFilter = statusSelect.value || "all";
      applyPermissionFilters();
    });
  }

  permCards.forEach((card) => {
    const checkbox = card.querySelector("[data-role-perm-checkbox]");
    if (!checkbox) {
      return;
    }
    checkbox.addEventListener("change", () => {
      refreshCountersAndToggles();
      applyPermissionFilters();
    });
    card.addEventListener("click", (event) => {
      if (event.target.closest(".ui-check-shell") || event.target.closest("input") || event.target.closest("label")) {
        return;
      }
      checkbox.checked = !checkbox.checked;
      checkbox.dispatchEvent(new Event("change", { bubbles: true }));
    });
  });

  categoryToggles.forEach((toggle) => {
    toggle.addEventListener("change", () => {
      const cat = toggle.getAttribute("data-role-category-toggle") || "";
      const targetState = Boolean(toggle.checked);
      permCards.forEach((card) => {
        if (card.getAttribute("data-perm-category") === cat && !card.hidden) {
          const cb = card.querySelector("[data-role-perm-checkbox]");
          if (cb) {
            cb.checked = targetState;
          }
        }
      });
      refreshCountersAndToggles();
      applyPermissionFilters();
    });
  });

  element.querySelectorAll("[data-role-bulk-select]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const mode = btn.getAttribute("data-role-bulk-select");
      const shouldGrant = mode === "grant";
      permCards.forEach((card) => {
        if (!card.hidden) {
          const cb = card.querySelector("[data-role-perm-checkbox]");
          if (cb) {
            cb.checked = shouldGrant;
          }
        }
      });
      refreshCountersAndToggles();
      applyPermissionFilters();
    });
  });

  const tableSearchInputs = Array.from(element.querySelectorAll("[data-admin-table-search]"));
  const tableFilterSelects = Array.from(element.querySelectorAll("[data-admin-table-filter]"));

  const filterTableRows = (scope) => {
    const sInput = element.querySelector(`[data-admin-table-search="${scope}"]`);
    const fSelect = element.querySelector(`[data-admin-table-filter="${scope}"]`);
    const q = (sInput ? sInput.value : "").trim().toLowerCase();
    const statusVal = fSelect ? fSelect.value : "all";

    element.querySelectorAll(`[data-admin-filter-row="${scope}"]`).forEach((row) => {
      const text = (row.getAttribute("data-filter-text") || "").toLowerCase();
      const rowStatus = row.getAttribute("data-filter-status") || "";
      const matchText = q === "" || text.includes(q);
      const matchStatus = statusVal === "all" || rowStatus === statusVal;
      row.hidden = !(matchText && matchStatus);
    });
  };

  tableSearchInputs.forEach((input) => {
    const scope = input.getAttribute("data-admin-table-search") || "";
    input.addEventListener("input", () => filterTableRows(scope));
  });

  tableFilterSelects.forEach((select) => {
    const scope = select.getAttribute("data-admin-table-filter") || "";
    select.addEventListener("change", () => filterTableRows(scope));
  });

  refreshCountersAndToggles();
  applyPermissionFilters();
}
