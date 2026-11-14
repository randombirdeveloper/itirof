const VALID_STATES = ["expanded", "icons", "collapsed"];
const DANGER_KEYWORDS = ["delete", "uninstall", "purge", "reset", "remove", "rollback", "ban", "sil", "kaldir"];

function initViewSwitchers(root) {
  const params = new URLSearchParams(window.location.search);
  const initialView = params.get("view") || "";
  const initialEdit = params.get("edit") || "";
  root.querySelectorAll("[data-admin-view-root]").forEach((container) => {
    const tabs = Array.from(container.querySelectorAll("[data-admin-view-tab]"));
    const panels = Array.from(container.querySelectorAll("[data-admin-view-panel]"));
    const editCards = Array.from(container.querySelectorAll("[data-admin-edit-card]"));
    const editEmpty = container.querySelector("[data-admin-edit-empty]");
    if (!tabs.length || !panels.length) return;
    let activeEditKey = initialEdit || (editCards[0] ? editCards[0].getAttribute("data-admin-edit-card") || "" : "");
    const syncEditCards = (itemKey) => {
      if (itemKey) activeEditKey = itemKey;
      if (!editCards.length) return;
      let matched = false;
      editCards.forEach((card) => {
        const isTarget = activeEditKey !== "" && card.getAttribute("data-admin-edit-card") === activeEditKey;
        card.hidden = !isTarget;
        if (isTarget) matched = true;
      });
      if (!matched && editCards[0]) {
        activeEditKey = editCards[0].getAttribute("data-admin-edit-card") || "";
        editCards[0].hidden = false;
        matched = true;
      }
      if (editEmpty) editEmpty.hidden = matched;
    };
    const activateView = (targetKey, pushQuery, editKey) => {
      if (targetKey === "edit") syncEditCards(editKey || activeEditKey);
      tabs.forEach((tab) => {
        const isMatch = tab.getAttribute("data-admin-view-tab") === targetKey;
        tab.classList.toggle("btn-primary", isMatch);
        tab.classList.toggle("btn-secondary", !isMatch);
        tab.classList.toggle("is-active", isMatch);
        tab.setAttribute("aria-selected", isMatch ? "true" : "false");
      });
      panels.forEach((panel) => { panel.hidden = panel.getAttribute("data-admin-view-panel") !== targetKey; });
      if (pushQuery && typeof window.history?.replaceState === "function") {
        const nextUrl = new URL(window.location.href);
        nextUrl.searchParams.set("view", targetKey);
        if (targetKey === "edit" && activeEditKey) nextUrl.searchParams.set("edit", activeEditKey);
        else nextUrl.searchParams.delete("edit");
        window.history.replaceState({}, "", nextUrl.toString());
      }
    };
    syncEditCards(activeEditKey);
    const hasReq = initialView !== "" && tabs.some((t) => t.getAttribute("data-admin-view-tab") === initialView);
    const defaultKey = hasReq ? initialView : (initialEdit && tabs.some((t) => t.getAttribute("data-admin-view-tab") === "edit") ? "edit" : (tabs[0].getAttribute("data-admin-view-tab") || ""));
    if (defaultKey !== "") activateView(defaultKey, false, activeEditKey);
    tabs.forEach((tab) => {
      tab.addEventListener("click", () => {
        const key = tab.getAttribute("data-admin-view-tab") || "";
        if (key !== "") activateView(key, true);
      });
    });
    container.addEventListener("click", (event) => {
      const target = event.target instanceof Element ? event.target : null;
      if (!target) return;
      const openBtn = target.closest("[data-admin-edit-open]");
      if (openBtn && container.contains(openBtn)) {
        const itemKey = openBtn.getAttribute("data-admin-edit-open") || "";
        activateView("edit", true, itemKey);
        return;
      }
      const backBtn = target.closest("[data-admin-edit-back]");
      if (backBtn && container.contains(backBtn)) {
        const backTarget = backBtn.getAttribute("data-admin-edit-back") || (tabs[0] ? tabs[0].getAttribute("data-admin-view-tab") || "list" : "list");
        activateView(backTarget, true);
      }
    });
  });
}

function initSweetConfirm(root) {
  const modal = root.querySelector("[data-sweet-confirm-modal]");
  if (!modal) return;
  const titleEl = modal.querySelector("[data-sweet-confirm-title]");
  const descEl = modal.querySelector("[data-sweet-confirm-desc]");
  const iconWrap = modal.querySelector("[data-sweet-confirm-icon]");
  const iconEl = iconWrap ? iconWrap.querySelector("i") : null;
  const acceptBtn = modal.querySelector("[data-sweet-confirm-accept]");
  const cancelBtn = modal.querySelector("[data-sweet-confirm-cancel]");
  let pendingForm = null;
  let pendingSubmitter = null;

  const closeModal = () => {
    modal.hidden = true;
    modal.classList.remove("is-open");
    const promptWrap = modal.querySelector("[data-sweet-confirm-prompt]");
    if (promptWrap) promptWrap.hidden = true;
    pendingForm = null;
    pendingSubmitter = null;
  };
  const isDestructiveForm = (form, submitter) => {
    const action = (form.getAttribute("action") || "").toLowerCase();
    return DANGER_KEYWORDS.some((kw) => action.includes(kw))
      || Boolean(submitter && (submitter.classList.contains("btn-danger") || submitter.classList.contains("danger")));
  };

  root.addEventListener("submit", (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.closest(".admin-main")) return;
    if ((form.getAttribute("method") || "get").toLowerCase() !== "post") return;
    if (form.hasAttribute("data-no-confirm") || form.dataset.sweetConfirmed === "1") {
      delete form.dataset.sweetConfirmed;
      return;
    }
    event.preventDefault();
    event.stopPropagation();
    pendingForm = form;
    pendingSubmitter = event.submitter instanceof HTMLElement ? event.submitter : null;

    const destructive = isDestructiveForm(form, pendingSubmitter);
    const defaultTitle = modal.getAttribute(destructive ? "data-title-delete" : "data-title-default") || "";
    const defaultDesc = modal.getAttribute(destructive ? "data-desc-delete" : "data-desc-default") || "";
    const submitterLabel = pendingSubmitter ? pendingSubmitter.textContent.trim() : "";
    if (titleEl) titleEl.textContent = form.getAttribute("data-confirm-title") || defaultTitle;
    if (descEl) descEl.textContent = form.getAttribute("data-confirm-message") || (submitterLabel ? `${defaultDesc} (${submitterLabel})` : defaultDesc);
    if (iconWrap) iconWrap.classList.toggle("is-danger", destructive);
    if (iconEl) iconEl.className = destructive ? "fa-solid fa-triangle-exclamation" : "fa-solid fa-circle-question";
    if (acceptBtn) {
      acceptBtn.classList.toggle("btn-danger", destructive);
      acceptBtn.classList.toggle("btn-primary", !destructive);
    }
    modal.hidden = false;
    modal.classList.add("is-open");
    if (acceptBtn instanceof HTMLElement) acceptBtn.focus();
  }, true);

  if (cancelBtn) cancelBtn.addEventListener("click", closeModal);
  modal.addEventListener("click", (event) => { if (event.target === modal) closeModal(); });
  document.addEventListener("keydown", (event) => { if (event.key === "Escape" && !modal.hidden) closeModal(); });
  if (acceptBtn) {
    acceptBtn.addEventListener("click", () => {
      if (!pendingForm) { closeModal(); return; }
      const formToSubmit = pendingForm;
      const submitterToUse = pendingSubmitter;
      closeModal();
      formToSubmit.dataset.sweetConfirmed = "1";
      if (typeof formToSubmit.requestSubmit === "function") {
        if (submitterToUse && formToSubmit.contains(submitterToUse)) formToSubmit.requestSubmit(submitterToUse);
        else formToSubmit.requestSubmit();
      } else {
        formToSubmit.submit();
      }
    });
  }
}

function initDropdowns(root) {
  const shells = Array.from(root.querySelectorAll("[data-admin-dropdown]"));
  if (!shells.length) return;
  const closeAll = (except) => {
    shells.forEach((shell) => {
      if (shell === except) return;
      shell.classList.remove("is-open");
      const toggle = shell.querySelector("[data-admin-dropdown-toggle]");
      const menu = shell.querySelector("[data-admin-dropdown-menu]");
      if (toggle) toggle.setAttribute("aria-expanded", "false");
      if (menu) menu.hidden = true;
    });
  };
  shells.forEach((shell) => {
    const toggle = shell.querySelector("[data-admin-dropdown-toggle]");
    const menu = shell.querySelector("[data-admin-dropdown-menu]");
    if (!toggle || !menu) return;
    toggle.addEventListener("click", (event) => {
      event.preventDefault();
      event.stopPropagation();
      const isOpen = shell.classList.contains("is-open") || toggle.getAttribute("aria-expanded") === "true";
      closeAll(shell);
      const next = !isOpen;
      shell.classList.toggle("is-open", next);
      toggle.setAttribute("aria-expanded", next ? "true" : "false");
      menu.hidden = !next;
    });
    menu.addEventListener("click", (event) => { event.stopPropagation(); });
  });
  document.addEventListener("click", (event) => {
    if (!(event.target instanceof Element && event.target.closest("[data-admin-dropdown]"))) closeAll();
  });
  document.addEventListener("keydown", (event) => { if (event.key === "Escape") closeAll(); });
}

function initSidebarAccordions(root) {
  const groups = Array.from(root.querySelectorAll("[data-admin-nav-group]"));
  if (!groups.length) return;
  groups.forEach((group) => {
    const toggle = group.querySelector("[data-sidebar-group-toggle]");
    const list = group.querySelector("[data-sidebar-group-list]");
    if (!toggle || !list) return;
    if (group.querySelector(".is-active") || group.classList.contains("is-open")) {
      group.classList.add("is-open");
      toggle.setAttribute("aria-expanded", "true");
      list.hidden = false;
    }
    toggle.addEventListener("click", (event) => {
      event.preventDefault();
      event.stopPropagation();
      const isExpanded = toggle.getAttribute("aria-expanded") === "true" || group.classList.contains("is-open");
      const next = !isExpanded;
      toggle.setAttribute("aria-expanded", next ? "true" : "false");
      group.classList.toggle("is-open", next);
      list.hidden = !next;
    });
  });
}

export function init(element) {
  if (!element || typeof document === "undefined") return;
  const storageKey = element.dataset.storageKey || "admin_sidebar_state";
  const defaultState = element.dataset.defaultState || "expanded";
  const activeClass = element.dataset.activeClass || "is-active";
  const sidebarEl = element.matches("[data-admin-sidebar]") ? element : element.querySelector("[data-admin-sidebar]");
  const normalizeState = (candidate) => VALID_STATES.includes(candidate) ? candidate : defaultState;

  const readStorage = () => {
    try {
      const saved = window.localStorage.getItem(storageKey);
      if (saved) return normalizeState(saved);
      if (typeof window.innerWidth === "number" && window.innerWidth <= 960) return "collapsed";
      return normalizeState(defaultState);
    } catch {
      return normalizeState(defaultState);
    }
  };
  const writeStorage = (state) => {
    try { window.localStorage.setItem(storageKey, state); } catch { return; }
  };
  const applyState = (rawState) => {
    const state = normalizeState(rawState);
    element.setAttribute("data-sidebar-state", state);
    const activeSidebar = sidebarEl || (element.matches("[data-admin-sidebar]") ? element : element.querySelector("[data-admin-sidebar]"));
    if (activeSidebar) activeSidebar.setAttribute("data-sidebar-state", state);
    writeStorage(state);
    element.querySelectorAll("[data-sidebar-set]").forEach((btn) => {
      const isMatch = btn.getAttribute("data-sidebar-set") === state;
      btn.classList.toggle(activeClass, isMatch);
      btn.setAttribute("aria-pressed", isMatch ? "true" : "false");
    });
    element.querySelectorAll("[data-sidebar-cycle]").forEach((btn) => {
      btn.setAttribute("aria-expanded", state === "collapsed" ? "false" : "true");
      btn.setAttribute("data-current-sidebar-state", state);
    });
  };

  const cycleSidebar = () => {
    const current = normalizeState(element.getAttribute("data-sidebar-state") || defaultState);
    const nextIdx = (VALID_STATES.indexOf(current) + 1) % VALID_STATES.length;
    applyState(VALID_STATES[nextIdx]);
  };

  applyState(readStorage());

  element.addEventListener("click", (event) => {
    const target = event.target instanceof Element ? event.target : null;
    if (!target) return;

    const cycleBtn = target.closest("[data-sidebar-cycle]");
    if (cycleBtn && element.contains(cycleBtn)) {
      event.preventDefault();
      cycleSidebar();
      return;
    }

    const setBtn = target.closest("[data-sidebar-set]");
    if (setBtn && element.contains(setBtn)) {
      event.preventDefault();
      applyState(setBtn.getAttribute("data-sidebar-set") || defaultState);
      return;
    }

    const backdrop = target.closest("[data-sidebar-backdrop]");
    if (backdrop && element.contains(backdrop)) {
      event.preventDefault();
      applyState("collapsed");
    }
  });

  document.querySelectorAll("[data-sidebar-cycle]").forEach((btn) => {
    if (!element.contains(btn)) {
      btn.addEventListener("click", (e) => {
        e.preventDefault();
        cycleSidebar();
      });
    }
  });
  initViewSwitchers(element);
  initSweetConfirm(element);
  initDropdowns(element);
  initSidebarAccordions(element);
}
