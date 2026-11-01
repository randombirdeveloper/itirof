export function init(element) {
  if (!element) {
    return;
  }

  const activeClass = element.dataset.activeClass || "is-active";
  const hiddenClass = element.dataset.hiddenClass || "is-hidden";
  const tabTriggers = Array.from(
    element.querySelectorAll("[data-tab-target], [data-tab-trigger]")
  ).filter((el) => el.closest('[data-module="WidgetTabs"]') === element);
  const tabPanels = Array.from(element.querySelectorAll("[data-tab-panel]")).filter(
    (el) => el.closest('[data-module="WidgetTabs"]') === element
  );

  if (tabTriggers.length > 0 && tabPanels.length > 0) {
    tabTriggers.forEach((trigger) => {
      trigger.addEventListener("click", () => {
        const targetName = trigger.dataset.tabTarget || trigger.dataset.tabTrigger || "";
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

  const syncMirrors = Array.from(element.querySelectorAll("[data-locale-mirror-for]"));
  syncMirrors.forEach((mirror) => {
    const sourceSelector = mirror.dataset.localeMirrorFor || "";
    const source = sourceSelector ? element.querySelector(sourceSelector) : null;
    if (source) {
      const syncVal = () => {
        mirror.value = source.value;
      };
      source.addEventListener("input", syncVal);
      source.addEventListener("change", syncVal);
      syncVal();
    }
  });

  const filterButtons = Array.from(element.querySelectorAll("[data-filter-category]"));

  if (filterButtons.length > 0 && typeof document !== "undefined") {
    filterButtons.forEach((btn) => {
      btn.addEventListener("click", () => {
        const selected = btn.dataset.filterCategory || "all";
        const allFilterButtons = Array.from(document.querySelectorAll("[data-filter-category]"));
        const feedItems = Array.from(document.querySelectorAll("[data-entry-category]"));
        const emptyState = document.querySelector("[data-feed-empty]");

        allFilterButtons.forEach((other) => {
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
        const countBadge = document.querySelector("[data-feed-count]");
        if (countBadge) {
          countBadge.textContent = `(${visibleCount})`;
        }
      });
    });
  }
}

