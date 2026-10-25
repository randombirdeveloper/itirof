export function init(element) {
  if (!element || element.dataset.uiMounted === "1") {
    return;
  }
  element.dataset.uiMounted = "1";

  const inputEl = element.querySelector("[data-ui-input-el]");
  if (!inputEl) {
    return;
  }

  const pwdBtn = element.querySelector("[data-ui-password-toggle]");
  const eyeIcon = element.querySelector("[data-ui-eye-icon]");
  if (pwdBtn && eyeIcon) {
    if (inputEl.id) {
      const assocLabel = document.querySelector(`label[for="${CSS.escape(inputEl.id)}"]`);
      if (assocLabel && assocLabel.textContent && assocLabel.textContent.trim() !== "") {
        pwdBtn.setAttribute("aria-label", assocLabel.textContent.trim());
      }
    }
    pwdBtn.addEventListener("click", () => {
      const isPassword = inputEl.type === "password";
      inputEl.type = isPassword ? "text" : "password";
      eyeIcon.classList.toggle("fa-eye", !isPassword);
      eyeIcon.classList.toggle("fa-eye-slash", isPassword);
      inputEl.focus();
    });
  }

  const clearBtn = element.querySelector("[data-ui-input-clear]");
  if (clearBtn) {
    const syncClearState = () => {
      clearBtn.hidden = inputEl.value.length === 0;
    };
    inputEl.addEventListener("input", syncClearState);
    clearBtn.addEventListener("click", () => {
      inputEl.value = "";
      syncClearState();
      inputEl.dispatchEvent(new Event("input", { bubbles: true }));
      inputEl.dispatchEvent(new Event("change", { bubbles: true }));
      inputEl.focus();
    });
    syncClearState();
  }

  const stepButtons = element.querySelectorAll("[data-ui-step]");
  stepButtons.forEach((btn) => {
    btn.addEventListener("click", () => {
      const delta = Number(btn.dataset.uiStep || "1");
      const step = Number(inputEl.step || "1") || 1;
      const current = Number(inputEl.value || "0") || 0;
      let next = current + delta * step;
      if (inputEl.min !== "" && !Number.isNaN(Number(inputEl.min))) {
        next = Math.max(Number(inputEl.min), next);
      }
      if (inputEl.max !== "" && !Number.isNaN(Number(inputEl.max))) {
        next = Math.min(Number(inputEl.max), next);
      }
      inputEl.value = String(next);
      inputEl.dispatchEvent(new Event("input", { bubbles: true }));
      inputEl.dispatchEvent(new Event("change", { bubbles: true }));
    });
  });
}
