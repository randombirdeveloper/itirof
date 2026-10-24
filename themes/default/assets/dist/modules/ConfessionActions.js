export function init(element) {
  if (!element) {
    return;
  }

  const activeClass = element.dataset.activeClass || "is-liked";
  const csrfToken = element.dataset.csrfToken || "";
  const reactionEndpoint = element.dataset.reactionEndpoint || "";

  element.querySelectorAll("[data-char-input]").forEach((textarea) => {
    const counterId = textarea.dataset.charCounter || "";
    const counterEl = counterId ? element.querySelector(`[data-counter-id="${counterId}"]`) : null;
    const maxLen = Number(textarea.getAttribute("maxlength") || "1200");
    textarea.addEventListener("input", () => {
      if (counterEl) {
        counterEl.textContent = `${textarea.value.length} / ${maxLen}`;
      }
    });
  });

  element.querySelectorAll("[data-reply-toggle]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const targetId = btn.dataset.replyToggle || "";
      const box = targetId ? element.querySelector(`[data-reply-box="${targetId}"]`) : null;
      if (box) {
        box.hidden = !box.hidden;
      }
    });
  });

  element.querySelectorAll("[data-reaction-btn]").forEach((btn) => {
    btn.addEventListener("click", async () => {
      const targetType = btn.dataset.targetType || "confession";
      const targetId = Number(btn.dataset.targetId || "0");
      const reactionType = btn.dataset.reactionType || "upvote";
      const countEl = btn.querySelector("[data-reaction-count]");

      if (!reactionEndpoint || targetId <= 0) {
        const isActive = btn.classList.toggle(activeClass);
        if (countEl) {
          const cur = Number(countEl.textContent || "0");
          countEl.textContent = String(Math.max(0, cur + (isActive ? 1 : -1)));
        }
        return;
      }

      try {
        const response = await window.fetch(reactionEndpoint, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "Accept": "application/json",
            "X-CSRF-TOKEN": csrfToken
          },
          body: JSON.stringify({
            target_type: targetType,
            target_id: targetId,
            reaction_type: reactionType,
            _token: csrfToken
          })
        });
        if (!response.ok) {
          return;
        }
        const payload = await response.json();
        const data = payload && payload.data ? payload.data : payload;
        if (data && typeof data.count === "number" && countEl) {
          countEl.textContent = String(data.count);
        }
        if (data && typeof data.active === "boolean") {
          btn.classList.toggle(activeClass, data.active);
        }
      } catch {
        return;
      }
    });
  });
}
