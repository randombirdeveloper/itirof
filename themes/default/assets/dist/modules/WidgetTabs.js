export function init(element) {
  if (!element) {
    return;
  }

  const activeClass = element.dataset.activeClass || "is-active";
  const hiddenClass = element.dataset.hiddenClass || "is-hidden";
  const tabTriggers = Array.from(element.querySelectorAll("[data-tab-target]"));
  const tabPanels = Array.from(element.querySelectorAll("[data-tab-panel]"));

  if (tabTriggers.length > 0 && tabPanels.length > 0) {
    tabTriggers.forEach((trigger) => {
      trigger.addEventListener("click", () => {
        const targetName = trigger.dataset.tabTarget || "";
        tabTriggers.forEach((btn) => {
          const isMatch = btn === trigger;
          btn.classList.toggle(activeClass, isMatch);
          btn.setAttribute("aria-selected", isMatch ? "true" : "false");
        });
        tabPanels.forEach((panel) => {
          const isMatch = panel.dataset.tabPanel === targetName;
          panel.hidden = !isMatch;
          panel.classList.toggle(hiddenClass, !isMatch);
        });
      });
    });
  }

  const filterButtons = Array.from(element.querySelectorAll("[data-filter-category]"));
  const feedItems = Array.from(element.querySelectorAll("[data-entry-category]"));
  const emptyState = element.querySelector("[data-feed-empty]");

  if (filterButtons.length > 0 && feedItems.length > 0) {
    filterButtons.forEach((btn) => {
      btn.addEventListener("click", () => {
        const selected = btn.dataset.filterCategory || "all";
        filterButtons.forEach((other) => {
          const isMatch = other.dataset.filterCategory === selected;
          other.classList.toggle(activeClass, isMatch);
          other.setAttribute("aria-pressed", isMatch ? "true" : "false");
        });

        let visibleCount = 0;
        feedItems.forEach((card) => {
          const category = card.dataset.entryCategory || "";
          const show = selected === "all" || category === selected;
          card.hidden = !show;
          if (show) {
            visibleCount += 1;
          }
        });

        if (emptyState) {
          emptyState.hidden = visibleCount > 0;
        }
      });
    });
  }
}
