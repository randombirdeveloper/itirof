export function init(element) {
  if (!element || typeof document === "undefined") {
    return;
  }

  const form = element.matches("[data-admin-settings-form]")
    ? element
    : element.querySelector("[data-admin-settings-form]");
  if (!form) {
    return;
  }

  const urlInput = form.querySelector("#settingsSiteUrl");
  const confirmRow = form.querySelector("[data-site-url-confirm-row]");
  const confirmInput = form.querySelector("#settingsSiteUrlConfirm");
  const mismatchEl = form.querySelector("[data-site-url-match-error]");
  if (!urlInput || !confirmRow || !confirmInput) {
    return;
  }

  const rawInitial = (urlInput.dataset.initialUrl || urlInput.value || "").trim();

  const normalizeUrl = (u) => {
    return (u || "").trim().toLowerCase().replace(/\/+$/, "");
  };

  const isUrlChanged = () => {
    const cur = urlInput.value.trim();
    return cur !== "" && normalizeUrl(cur) !== normalizeUrl(rawInitial);
  };

  const syncConfirmVisibility = () => {
    const changed = isUrlChanged();
    confirmRow.hidden = !changed;
    if (changed) {
      confirmInput.setAttribute("required", "required");
    } else {
      confirmInput.removeAttribute("required");
      confirmInput.value = "";
      if (mismatchEl) {
        mismatchEl.hidden = true;
      }
    }
  };

  urlInput.addEventListener("input", syncConfirmVisibility);
  urlInput.addEventListener("change", syncConfirmVisibility);
  syncConfirmVisibility();

  confirmInput.addEventListener("input", () => {
    if (!isUrlChanged()) {
      return;
    }
    const match = normalizeUrl(urlInput.value) === normalizeUrl(confirmInput.value);
    if (mismatchEl) {
      mismatchEl.hidden = match;
    }
  });

  const modal = document.querySelector("[data-sweet-confirm-modal]");
  const titleEl = modal ? modal.querySelector("[data-sweet-confirm-title]") : null;
  const descEl = modal ? modal.querySelector("[data-sweet-confirm-desc]") : null;
  const iconWrap = modal ? modal.querySelector("[data-sweet-confirm-icon]") : null;
  const iconEl = iconWrap ? iconWrap.querySelector("i") : null;
  const acceptBtn = modal ? modal.querySelector("[data-sweet-confirm-accept]") : null;
  const cancelBtn = modal ? modal.querySelector("[data-sweet-confirm-cancel]") : null;
  const promptWrap = modal ? modal.querySelector("[data-sweet-confirm-prompt]") : null;
  const promptInput = modal ? modal.querySelector("[data-sweet-confirm-prompt-input]") : null;
  const promptError = modal ? modal.querySelector("[data-sweet-confirm-prompt-error]") : null;

  form.addEventListener("submit", (event) => {
    if (!isUrlChanged() || form.dataset.sweetConfirmed === "1") {
      return;
    }

    const currentTargetUrl = urlInput.value.trim().replace(/\/+$/, "");
    const confirmedUrl = confirmInput.value.trim().replace(/\/+$/, "");

    if (normalizeUrl(currentTargetUrl) !== normalizeUrl(confirmedUrl)) {
      event.preventDefault();
      event.stopImmediatePropagation();
      if (mismatchEl) {
        mismatchEl.hidden = false;
      }
      confirmInput.focus();

      if (modal) {
        if (titleEl) {
          titleEl.textContent = form.dataset.mismatchTitle || "Site Adresleri Uyuşmuyor!";
        }
        if (descEl) {
          descEl.textContent = form.dataset.mismatchDesc || "Girdiğiniz yeni site adresi ile doğrulama adresi eşleşmiyor.";
        }
        if (iconWrap) {
          iconWrap.classList.add("is-danger");
        }
        if (iconEl) {
          iconEl.className = "fa-solid fa-triangle-exclamation";
        }
        if (promptWrap) {
          promptWrap.hidden = true;
        }
        modal.hidden = false;
        modal.classList.add("is-open");
      }
      return;
    }

    event.preventDefault();
    event.stopImmediatePropagation();

    if (!modal || !promptWrap) {
      form.dataset.sweetConfirmed = "1";
      form.requestSubmit();
      return;
    }

    let promptInput = promptWrap.querySelector("[data-sweet-confirm-prompt-input]");
    if (!promptInput) {
      promptInput = document.createElement("input");
      promptInput.type = "text";
      promptInput.className = "ui-input ui-input-control";
      promptInput.setAttribute("data-sweet-confirm-prompt-input", "");
      promptInput.autocomplete = "off";
      promptInput.spellcheck = false;
      promptWrap.insertBefore(promptInput, promptError);
    }

    if (titleEl) {
      titleEl.textContent = form.dataset.changeTitle || "Site Adresi Değiştiriliyor!";
    }
    if (descEl) {
      descEl.textContent = form.dataset.changeDesc || "Site adresini değiştirmek üzeresiniz. Lütfen yeni adresi tekrar girin:";
    }
    if (iconWrap) {
      iconWrap.classList.add("is-danger");
    }
    if (iconEl) {
      iconEl.className = "fa-solid fa-triangle-exclamation";
    }
    if (acceptBtn) {
      acceptBtn.classList.remove("btn-primary");
      acceptBtn.classList.add("btn-danger");
    }

    promptWrap.hidden = false;
    promptInput.value = "";
    promptInput.placeholder = currentTargetUrl;
    if (promptError) {
      promptError.hidden = true;
      promptError.textContent = "";
    }

    modal.hidden = false;
    modal.classList.add("is-open");
    setTimeout(() => promptInput.focus(), 80);

    const cleanupPromptListeners = () => {
      acceptBtn?.removeEventListener("click", onPromptAccept);
      promptInput?.removeEventListener("keydown", onPromptKey);
      cancelBtn?.removeEventListener("click", onPromptCancel);
      if (promptWrap) {
        promptWrap.hidden = true;
      }
    };

    const onPromptCancel = () => {
      cleanupPromptListeners();
    };

    const onPromptAccept = (e) => {
      e.preventDefault();
      e.stopPropagation();

      const entered = promptInput.value.trim().replace(/\/+$/, "");
      if (normalizeUrl(entered) !== normalizeUrl(currentTargetUrl)) {
        if (promptError) {
          promptError.hidden = false;
          promptError.textContent = form.dataset.promptError || "Girdiğiniz adres yeni site adresiyle eşleşmedi!";
        }
        promptInput.focus();
        return;
      }

      cleanupPromptListeners();
      modal.hidden = true;
      modal.classList.remove("is-open");
      form.dataset.sweetConfirmed = "1";
      form.requestSubmit();
    };

    const onPromptKey = (e) => {
      if (e.key === "Enter") {
        e.preventDefault();
        onPromptAccept(e);
      }
    };

    acceptBtn?.addEventListener("click", onPromptAccept);
    promptInput?.addEventListener("keydown", onPromptKey);
    cancelBtn?.addEventListener("click", onPromptCancel, { once: true });
  }, true);
}
