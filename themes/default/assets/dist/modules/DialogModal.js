export function init(element) {
  if (!element || typeof document === "undefined") {
    return;
  }

  const openClass = element.dataset.openClass || "is-open";
  const backdrop = element.querySelector("[data-dialog-backdrop]");
  const panels = Array.from(element.querySelectorAll("[data-dialog-panel]"));
  const triggers = Array.from(element.querySelectorAll("[data-dialog-open]"));
  const closers = Array.from(element.querySelectorAll("[data-dialog-close]"));

  const closeAll = () => {
    panels.forEach((panel) => {
      panel.classList.remove(openClass);
      panel.setAttribute("aria-hidden", "true");
    });
    triggers.forEach((trigger) => {
      trigger.setAttribute("aria-expanded", "false");
    });
    if (backdrop) {
      backdrop.classList.remove(openClass);
    }
  };

  const openPanel = (targetId, triggerBtn) => {
    let opened = false;
    panels.forEach((panel) => {
      const isMatch = panel.dataset.dialogPanel === targetId;
      const shouldOpen = isMatch && !panel.classList.contains(openClass);
      panel.classList.toggle(openClass, shouldOpen);
      panel.setAttribute("aria-hidden", shouldOpen ? "false" : "true");
      if (shouldOpen) {
        opened = true;
        const firstInput = panel.querySelector('input[type="search"], input[type="text"]');
        if (firstInput) {
          setTimeout(() => firstInput.focus(), 10);
        }
      }
    });

    triggers.forEach((btn) => {
      btn.setAttribute("aria-expanded", btn === triggerBtn && opened ? "true" : "false");
    });

    if (backdrop) {
      backdrop.classList.toggle(openClass, opened);
    }
  };

  triggers.forEach((trigger) => {
    trigger.addEventListener("click", (event) => {
      event.stopPropagation();
      const targetId = trigger.dataset.dialogOpen || "";
      if (targetId) {
        openPanel(targetId, trigger);
      }
    });
  });

  closers.forEach((closer) => {
    closer.addEventListener("click", () => {
      closeAll();
    });
  });

  if (backdrop) {
    backdrop.addEventListener("click", () => {
      closeAll();
    });
  }

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
      closeAll();
    } else if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === "k") {
      event.preventDefault();
      const searchTrigger = triggers.find((t) => t.dataset.dialogOpen === "searchWidget");
      openPanel("searchWidget", searchTrigger || null);
    }
  });
}
