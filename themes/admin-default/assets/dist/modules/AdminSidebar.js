const VALID_STATES = ["expanded", "icons", "collapsed"];

export function init(element) {
  if (!element || typeof document === "undefined") {
    return;
  }

  const storageKey = element.dataset.storageKey || "admin_sidebar_state";
  const defaultState = element.dataset.defaultState || "expanded";
  const activeClass = element.dataset.activeClass || "is-active";
  const sidebarEl = element.matches("[data-admin-sidebar]")
    ? element
    : element.querySelector("[data-admin-sidebar]");

  const normalizeState = (candidate) =>
    VALID_STATES.includes(candidate) ? candidate : defaultState;

  const readStorage = () => {
    try {
      const saved = window.localStorage.getItem(storageKey);
      if (saved) {
        return normalizeState(saved);
      }
      if (typeof window.innerWidth === "number" && window.innerWidth <= 960) {
        return "collapsed";
      }
      return normalizeState(defaultState);
    } catch {
      return normalizeState(defaultState);
    }
  };

  const writeStorage = (state) => {
    try {
      window.localStorage.setItem(storageKey, state);
    } catch {
      return;
    }
  };

  const applyState = (rawState) => {
    const state = normalizeState(rawState);
    element.setAttribute("data-sidebar-state", state);
    if (sidebarEl) {
      sidebarEl.setAttribute("data-sidebar-state", state);
    }
    writeStorage(state);

    element.querySelectorAll("[data-sidebar-set]").forEach((btn) => {
      const target = btn.getAttribute("data-sidebar-set");
      const isMatch = target === state;
      btn.classList.toggle(activeClass, isMatch);
      btn.setAttribute("aria-pressed", isMatch ? "true" : "false");
    });

    element.querySelectorAll("[data-sidebar-cycle]").forEach((btn) => {
      btn.setAttribute("aria-expanded", state === "collapsed" ? "false" : "true");
      btn.setAttribute("data-current-sidebar-state", state);
    });
  };

  applyState(readStorage());

  element.querySelectorAll("[data-sidebar-set]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const target = btn.getAttribute("data-sidebar-set") || defaultState;
      applyState(target);
    });
  });

  element.querySelectorAll("[data-sidebar-cycle]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const current = normalizeState(element.getAttribute("data-sidebar-state") || defaultState);
      const nextIndex = (VALID_STATES.indexOf(current) + 1) % VALID_STATES.length;
      applyState(VALID_STATES[nextIndex]);
    });
  });

  element.querySelectorAll("[data-sidebar-backdrop]").forEach((backdrop) => {
    backdrop.addEventListener("click", () => {
      applyState("collapsed");
    });
  });
}
