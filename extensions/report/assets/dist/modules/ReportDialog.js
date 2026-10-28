export function init(element) {
  if (!element) {
    return;
  }

  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || element.dataset.csrfToken || "";
  const form = element.querySelector("[data-report-form]");
  const typeInput = element.querySelector("[data-report-type-input]");
  const idInput = element.querySelector("[data-report-id-input]");

  const closeModal = () => {
    element.hidden = true;
    if (form) {
      form.reset();
    }
  };

  document.addEventListener("click", (event) => {
    const trigger = event.target.closest("[data-report-trigger]");
    if (trigger) {
      event.preventDefault();
      if (typeInput) {
        typeInput.value = trigger.dataset.targetType || "confession";
      }
      if (idInput) {
        idInput.value = trigger.dataset.targetId || "0";
      }
      element.hidden = false;
      return;
    }

    if (!element.hidden && (event.target === element || event.target.closest("[data-report-close]"))) {
      event.preventDefault();
      closeModal();
    }
  });

  if (form) {
    form.addEventListener("submit", async (event) => {
      const action = form.getAttribute("action") || "";
      if (!action) {
        return;
      }
      event.preventDefault();

      let banner = form.querySelector("[data-report-feedback]");
      if (!banner) {
        banner = document.createElement("div");
        banner.dataset.reportFeedback = "1";
        banner.setAttribute("role", "status");
        form.prepend(banner);
      }

      const submitBtn = form.querySelector('button[type="submit"]');
      if (submitBtn) {
        submitBtn.disabled = true;
      }

      try {
        const formData = new FormData(form);
        if (csrfToken) {
          formData.set("_csrf", csrfToken);
        }
        const response = await window.fetch(action, {
          method: "POST",
          credentials: "same-origin",
          headers: {
            "Accept": "application/json",
            "X-CSRF-Token": csrfToken
          },
          body: formData
        });
        const payload = await response.json();
        const msg = (payload && payload.message) || "";
        banner.className = response.ok ? "callout-banner variant-emerald" : "callout-banner variant-crimson";
        banner.textContent = msg;
        if (response.ok) {
          window.setTimeout(() => {
            closeModal();
          }, 900);
        }
      } catch {
        banner.className = "callout-banner variant-crimson";
        banner.textContent = document.documentElement.lang === "en" ? "Request failed." : "İşlem başarısız oldu.";
      } finally {
        if (submitBtn) {
          submitBtn.disabled = false;
        }
      }
    });
  }
}
