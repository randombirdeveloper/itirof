export function init(element) {
  if (!element || typeof document === "undefined") {
    return;
  }

  const root = document.documentElement;
  const totalSteps = Number.parseInt(element.dataset.totalSteps || "5", 10) || 5;
  let currentStep = Number.parseInt(element.dataset.currentStep || "1", 10) || 1;

  const stepTriggers = Array.from(element.querySelectorAll("[data-install-step-trigger]"));
  const stepPanels = Array.from(element.querySelectorAll("[data-install-step-panel]"));
  const prevBtn = element.querySelector("[data-install-prev]");
  const nextBtn = element.querySelector("[data-install-next]");
  const currentIndicator = element.querySelector("[data-install-step-current]");
  const selectedExtCountEl = element.querySelector("[data-install-selected-ext-count]");

  const goToStep = (target) => {
    const clamped = Math.max(1, Math.min(totalSteps, target));
    currentStep = clamped;
    element.dataset.currentStep = String(clamped);

    stepTriggers.forEach((btn) => {
      const num = Number.parseInt(btn.getAttribute("data-install-step-trigger") || "1", 10);
      const isActive = num === clamped;
      btn.classList.toggle("is-active", isActive);
      btn.classList.toggle("is-completed", num < clamped);
      btn.setAttribute("aria-current", isActive ? "step" : "false");
    });

    stepPanels.forEach((panel) => {
      const num = Number.parseInt(panel.getAttribute("data-install-step-panel") || "1", 10);
      const isActive = num === clamped;
      panel.classList.toggle("is-active", isActive);
      panel.hidden = !isActive;
    });

    if (currentIndicator) {
      currentIndicator.textContent = String(clamped);
    }
    if (prevBtn) {
      prevBtn.disabled = clamped <= 1;
    }
    if (nextBtn) {
      nextBtn.disabled = clamped >= totalSteps;
      nextBtn.hidden = clamped >= totalSteps;
    }
  };

  stepTriggers.forEach((btn) => {
    btn.addEventListener("click", () => {
      const num = Number.parseInt(btn.getAttribute("data-install-step-trigger") || "1", 10);
      goToStep(num);
    });
  });

  if (prevBtn) {
    prevBtn.addEventListener("click", () => goToStep(currentStep - 1));
  }
  if (nextBtn) {
    nextBtn.addEventListener("click", () => goToStep(currentStep + 1));
  }

  const extCheckboxes = Array.from(element.querySelectorAll("[data-install-ext]"));
  const syncExtState = () => {
    let selectedCount = 0;
    extCheckboxes.forEach((cb) => {
      const slug = cb.getAttribute("data-install-ext") || "";
      const card = slug ? element.querySelector(`[data-install-ext-card="${slug}"]`) : null;
      if (cb.checked) {
        selectedCount += 1;
      }
      if (card) {
        card.classList.toggle("is-selected", Boolean(cb.checked));
      }
    });
    if (selectedExtCountEl) {
      selectedExtCountEl.textContent = String(selectedCount);
    }
  };

  const checkDepsRecursively = (slug, visited = new Set()) => {
    if (!slug || visited.has(slug)) {
      return;
    }
    visited.add(slug);
    const cb = element.querySelector(`[data-install-ext="${slug}"]`);
    if (!cb) {
      return;
    }
    cb.checked = true;
    const rawDeps = cb.getAttribute("data-install-ext-deps") || "";
    rawDeps
      .split(",")
      .map((s) => s.trim())
      .filter(Boolean)
      .forEach((dep) => checkDepsRecursively(dep, visited));
  };

  extCheckboxes.forEach((cb) => {
    cb.addEventListener("change", () => {
      if (cb.checked) {
        checkDepsRecursively(cb.getAttribute("data-install-ext") || "");
      }
      syncExtState();
    });
  });

  const selectAllBtn = element.querySelector("[data-install-ext-all]");
  const selectNoneBtn = element.querySelector("[data-install-ext-none]");
  if (selectAllBtn) {
    selectAllBtn.addEventListener("click", () => {
      extCheckboxes.forEach((cb) => {
        cb.checked = true;
      });
      syncExtState();
    });
  }
  if (selectNoneBtn) {
    selectNoneBtn.addEventListener("click", () => {
      extCheckboxes.forEach((cb) => {
        cb.checked = false;
      });
      syncExtState();
    });
  }

  const attrMap = {
    mode: "data-theme",
    accent: "data-theme-accent",
    font: "data-theme-font",
    nav: "data-theme-nav",
    columns: "data-theme-columns",
  };

  const syncSelectControl = (dim, value) => {
    const selectEl = element.querySelector(`select[data-install-theme-select="${dim}"]`);
    if (!selectEl || selectEl.value === value) {
      return;
    }
    selectEl.value = value;
    const shell = selectEl.closest("[data-ui-select]");
    if (!shell) {
      return;
    }
    const labelEl = shell.querySelector("[data-ui-select-label]");
    shell.querySelectorAll("[data-ui-select-option]").forEach((opt) => {
      const isMatch = opt.getAttribute("data-value") === value;
      opt.classList.toggle("is-selected", isMatch);
      opt.setAttribute("aria-selected", isMatch ? "true" : "false");
      if (isMatch && labelEl) {
        labelEl.textContent = opt.getAttribute("data-label") || value;
      }
    });
  };

  element.querySelectorAll("select[data-install-theme-select]").forEach((selectEl) => {
    selectEl.addEventListener("change", () => {
      const dim = selectEl.getAttribute("data-install-theme-select") || "";
      const rootAttr = attrMap[dim];
      if (rootAttr && selectEl.value) {
        root.setAttribute(rootAttr, selectEl.value);
      }
    });
  });

  element.querySelectorAll("[data-install-theme-pick]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const raw = btn.getAttribute("data-install-theme-pick") || "";
      const [dim, val] = raw.split(":");
      if (!dim || !val) {
        return;
      }
      const rootAttr = attrMap[dim];
      if (rootAttr) {
        root.setAttribute(rootAttr, val);
      }
      element.querySelectorAll(`[data-install-theme-pick^="${dim}:"]`).forEach((peer) => {
        peer.classList.toggle("is-active", peer === btn);
      });
      syncSelectControl(dim, val);
    });
  });

  syncExtState();
  goToStep(currentStep);
}
