export function init(element) {
  if (!element) {
    return;
  }

  const rootCsrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || element.dataset.csrfToken || "";

  element.querySelectorAll("[data-poll-vote-btn]").forEach((btn) => {
    btn.addEventListener("click", async () => {
      const card = btn.closest("[data-poll-card]") || element;
      const endpoint = card.dataset.voteEndpoint || element.dataset.voteEndpoint || "";
      const pollId = Number(btn.dataset.pollId || "0");
      const optionId = Number(btn.dataset.optionId || "0");
      if (!endpoint || pollId <= 0 || optionId <= 0) {
        return;
      }

      try {
        const response = await window.fetch(endpoint, {
          method: "POST",
          credentials: "same-origin",
          headers: {
            "Content-Type": "application/json",
            "Accept": "application/json",
            "X-CSRF-Token": rootCsrf
          },
          body: JSON.stringify({
            poll_id: pollId,
            option_id: optionId,
            _csrf: rootCsrf
          })
        });
        const json = await response.json();
        const feedback = card.querySelector("[data-poll-feedback]");
        if (feedback && json && typeof json.message === "string") {
          feedback.textContent = json.message;
          feedback.hidden = false;
        }
        if (!response.ok || !json || !json.data) {
          return;
        }

        const data = json.data;
        const totalEl = card.querySelector("[data-poll-total-count]");
        if (totalEl && typeof data.total_votes === "number") {
          totalEl.textContent = String(data.total_votes);
        }

        if (Array.isArray(data.options)) {
          data.options.forEach((opt) => {
            const optBtn = card.querySelector(`[data-poll-vote-btn][data-option-id="${opt.id}"]`);
            if (!optBtn) {
              return;
            }
            const isVoted = Boolean(opt.is_voted);
            optBtn.classList.toggle("is-voted", isVoted);
            const iconEl = optBtn.querySelector(".poll-option-label i");
            if (iconEl) {
              iconEl.classList.toggle("fa-circle-check", isVoted);
              iconEl.classList.toggle("fa-circle-dot", !isVoted);
            }
            const pctEl = optBtn.querySelector("[data-option-percent]");
            if (pctEl) {
              pctEl.textContent = `${opt.percentage}%`;
            }
            const votesEl = optBtn.querySelector("[data-option-votes]");
            if (votesEl) {
              votesEl.textContent = String(opt.vote_count);
            }
            const progEl = optBtn.querySelector("[data-option-progress]");
            if (progEl) {
              progEl.value = Number(opt.percentage || 0);
            }
          });
        }
      } catch (_err) {
      }
    });
  });
}
