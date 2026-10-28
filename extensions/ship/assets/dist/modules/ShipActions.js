export function init(element) {
  if (!element) {
    return;
  }

  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || element.dataset.csrfToken || "";
  const voteEndpoint = element.dataset.voteEndpoint || "";

  element.querySelectorAll("[data-ship-vote-btn]").forEach((btn) => {
    btn.addEventListener("click", async () => {
      const shipId = Number(btn.dataset.shipId || "0");
      if (!voteEndpoint || shipId <= 0) {
        return;
      }

      try {
        const response = await window.fetch(voteEndpoint, {
          method: "POST",
          credentials: "same-origin",
          headers: {
            "Content-Type": "application/json",
            "Accept": "application/json",
            "X-CSRF-Token": csrfToken
          },
          body: JSON.stringify({
            ship_id: shipId,
            _csrf: csrfToken
          })
        });
        if (!response.ok) {
          return;
        }
        const payload = await response.json();
        const data = payload && payload.data ? payload.data : {};
        if (typeof data.vote_count === "number") {
          const span = btn.querySelector("span");
          if (span) {
            span.textContent = String(data.vote_count);
          }
        }
      } catch {
        return;
      }
    });
  });

  const createForm = element.querySelector("[data-ship-create-form]");
  if (createForm) {
    createForm.addEventListener("submit", async (event) => {
      const action = createForm.getAttribute("action") || "";
      if (!action) {
        return;
      }
      event.preventDefault();

      let banner = createForm.querySelector("[data-ship-feedback]");
      if (!banner) {
        banner = document.createElement("div");
        banner.dataset.shipFeedback = "1";
        banner.setAttribute("role", "status");
        createForm.prepend(banner);
      }

      try {
        const formData = new FormData(createForm);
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
        banner.className = response.ok ? "callout-banner variant-emerald" : "callout-banner variant-crimson";
        banner.textContent = (payload && payload.message) || "";
        if (response.ok) {
          window.setTimeout(() => {
            window.location.reload();
          }, 700);
        }
      } catch {
        banner.className = "callout-banner variant-crimson";
        banner.textContent = document.documentElement.lang === "en" ? "Request failed." : "İşlem başarısız oldu.";
      }
    });
  }
}
