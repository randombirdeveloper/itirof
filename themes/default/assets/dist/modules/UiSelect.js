export function init(element) {
  if (!element || element.dataset.uiMounted === "1") {
    return;
  }
  element.dataset.uiMounted = "1";

  const nativeSelect = element.querySelector("[data-ui-select-native]");
  const trigger = element.querySelector("[data-ui-select-trigger]");
  const labelNode = element.querySelector("[data-ui-select-label]");
  const popover = element.querySelector("[data-ui-select-popover]");
  const searchInput = element.querySelector("[data-ui-select-search]");
  const optionButtons = Array.from(element.querySelectorAll("[data-ui-select-option]"));

  if (!nativeSelect || !trigger || !popover) {
    return;
  }

  if (nativeSelect.id && typeof CSS !== "undefined" && typeof CSS.escape === "function") {
    const associatedLabel = document.querySelector(`label[for="${CSS.escape(nativeSelect.id)}"]`);
    if (associatedLabel) {
      const labelText = (associatedLabel.textContent || "").trim();
      if (labelText) {
        trigger.setAttribute("aria-label", labelText);
      }
      associatedLabel.addEventListener("click", (event) => {
        event.preventDefault();
        trigger.focus();
      });
    }
  }

  const closePopover = () => {
    element.classList.remove("is-open");
    trigger.setAttribute("aria-expanded", "false");
    popover.hidden = true;
    if (searchInput) {
      searchInput.value = "";
      optionButtons.forEach((btn) => {
        btn.hidden = false;
      });
    }
  };

  const openPopover = () => {
    document.querySelectorAll("[data-ui-select].is-open").forEach((other) => {
      if (other !== element) {
        other.classList.remove("is-open");
        const otherTrigger = other.querySelector("[data-ui-select-trigger]");
        const otherPop = other.querySelector("[data-ui-select-popover]");
        if (otherTrigger) {
          otherTrigger.setAttribute("aria-expanded", "false");
        }
        if (otherPop) {
          otherPop.hidden = true;
        }
      }
    });
    element.classList.add("is-open");
    trigger.setAttribute("aria-expanded", "true");
    popover.hidden = false;
    if (searchInput) {
      searchInput.focus();
    }
  };

  const selectValue = (val, text) => {
    nativeSelect.value = val;
    if (labelNode) {
      labelNode.textContent = text;
    }
    optionButtons.forEach((btn) => {
      const isMatch = (btn.dataset.value || "") === val;
      btn.classList.toggle("is-selected", isMatch);
      btn.setAttribute("aria-selected", isMatch ? "true" : "false");
    });
    nativeSelect.dispatchEvent(new Event("change", { bubbles: true }));
    closePopover();
    trigger.focus();
  };

  trigger.addEventListener("click", (event) => {
    event.preventDefault();
    event.stopPropagation();
    if (popover.hidden) {
      openPopover();
    } else {
      closePopover();
    }
  });

  trigger.addEventListener("keydown", (event) => {
    if (event.key === "ArrowDown" || event.key === "Enter" || event.key === " ") {
      if (popover.hidden) {
        event.preventDefault();
        openPopover();
      }
    } else if (event.key === "Escape") {
      closePopover();
    }
  });

  optionButtons.forEach((btn, idx) => {
    btn.addEventListener("click", (event) => {
      event.preventDefault();
      event.stopPropagation();
      selectValue(btn.dataset.value || "", btn.dataset.label || btn.textContent.trim());
    });
    btn.addEventListener("keydown", (event) => {
      if (event.key === "ArrowDown") {
        event.preventDefault();
        const next = optionButtons[idx + 1] || optionButtons[0];
        if (next) {
          next.focus();
        }
      } else if (event.key === "ArrowUp") {
        event.preventDefault();
        const prev = optionButtons[idx - 1] || optionButtons[optionButtons.length - 1];
        if (prev) {
          prev.focus();
        }
      } else if (event.key === "Escape") {
        closePopover();
        trigger.focus();
      }
    });
  });

  if (searchInput) {
    searchInput.addEventListener("input", () => {
      const query = searchInput.value.trim().toLowerCase();
      optionButtons.forEach((btn) => {
        const label = (btn.dataset.label || "").toLowerCase();
        btn.hidden = query !== "" && !label.includes(query);
      });
    });
  }

  document.addEventListener("click", (event) => {
    if (!element.contains(event.target)) {
      closePopover();
    }
  });
}
