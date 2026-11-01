export function init(element) {
  if (!element || element.dataset.uiMounted === "1") return;
  element.dataset.uiMounted = "1";
  const inputEl = element.querySelector("[data-ui-input-el]");
  if (!inputEl) return;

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
    const syncClearState = () => { clearBtn.hidden = inputEl.value.length === 0; };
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

  element.querySelectorAll("[data-ui-step]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const delta = Number(btn.dataset.uiStep || "1");
      const step = Number(inputEl.step || "1") || 1;
      let next = (Number(inputEl.value || "0") || 0) + delta * step;
      if (inputEl.min !== "" && !Number.isNaN(Number(inputEl.min))) next = Math.max(Number(inputEl.min), next);
      if (inputEl.max !== "" && !Number.isNaN(Number(inputEl.max))) next = Math.min(Number(inputEl.max), next);
      inputEl.value = String(next);
      inputEl.dispatchEvent(new Event("input", { bubbles: true }));
      inputEl.dispatchEvent(new Event("change", { bubbles: true }));
    });
  });

  const fileTrigger = element.querySelector("[data-ui-file-trigger]");
  const fileNameEl = element.querySelector("[data-ui-file-name]");
  const fileClearBtn = element.querySelector("[data-ui-file-clear]");
  if (fileTrigger && fileNameEl) {
    const emptyLabel = fileNameEl.dataset.emptyLabel || "";
    const syncFileState = () => {
      const files = inputEl.files ? Array.from(inputEl.files) : [];
      const hasFiles = files.length > 0;
      fileNameEl.textContent = hasFiles ? files.map((f) => f.name).join(", ") : emptyLabel;
      element.classList.toggle("has-file", hasFiles);
      if (fileClearBtn) fileClearBtn.hidden = !hasFiles;
    };
    fileTrigger.addEventListener("click", () => inputEl.click());
    fileNameEl.addEventListener("click", () => inputEl.click());
    inputEl.addEventListener("change", syncFileState);
    if (fileClearBtn) {
      fileClearBtn.addEventListener("click", (event) => {
        event.stopPropagation();
        inputEl.value = "";
        syncFileState();
        inputEl.dispatchEvent(new Event("change", { bubbles: true }));
      });
    }
    element.addEventListener("dragover", (event) => { event.preventDefault(); element.classList.add("is-dragover"); });
    element.addEventListener("dragleave", () => element.classList.remove("is-dragover"));
    element.addEventListener("drop", (event) => {
      event.preventDefault();
      element.classList.remove("is-dragover");
      if (event.dataTransfer?.files?.length) {
        inputEl.files = event.dataTransfer.files;
        syncFileState();
        inputEl.dispatchEvent(new Event("change", { bubbles: true }));
      }
    });
    syncFileState();
  }
}
