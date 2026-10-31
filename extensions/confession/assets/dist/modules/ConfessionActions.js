const STORAGE_KEY = "cf_reactions_v1";
const OP_TOKEN_KEY = "cf_op_tokens_v1";

const loadStore = (key) => {
  try {
    const raw = window.localStorage.getItem(key);
    return raw ? JSON.parse(raw) || {} : {};
  } catch { return {}; }
};

const saveStore = (key, store) => {
  try { window.localStorage.setItem(key, JSON.stringify(store)); } catch { return; }
};

export function init(element) {
  if (!element) { return; }
  const activeClass = element.dataset.activeClass || "is-liked";
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || element.dataset.csrfToken || "";
  const reactionEndpoint = element.dataset.reactionEndpoint || "";
  const store = loadStore(STORAGE_KEY);
  const opStore = loadStore(OP_TOKEN_KEY);

  element.querySelectorAll("[data-spoiler-btn]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const body = btn.closest("[data-spoiler-wrap]")?.querySelector("[data-spoiler-body]");
      if (body) { body.hidden = !body.hidden; }
    });
  });

  element.querySelectorAll("form[data-confession-id]").forEach((form) => {
    const token = opStore[form.dataset.confessionId || ""] || "";
    if (token) {
      const opInput = form.querySelector('input[name="op_token"]');
      const flagInput = form.querySelector('input[name="is_op_reply"]');
      if (opInput) { opInput.value = token; }
      if (flagInput) { flagInput.value = "1"; }
    }
  });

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
        if (!box.hidden) {
          box.querySelector('input[name="body"]')?.focus();
        }
      }
    });
  });

  element.querySelectorAll("form").forEach((form) => {
    const roleSelect = form.querySelector('select[name="author_role_id"]');
    const aliasInput = form.querySelector('input[name="author_alias"]');
    if (roleSelect && aliasInput) {
      aliasInput.addEventListener("input", (event) => {
        if (event.isTrusted) {
          aliasInput.dataset.userEdited = "1";
        }
      });
      roleSelect.addEventListener("change", () => {
        const selectedOpt = roleSelect.options[roleSelect.selectedIndex];
        if (aliasInput.dataset.userEdited !== "1" && selectedOpt && selectedOpt.text) {
          aliasInput.value = selectedOpt.text.trim().toLocaleLowerCase("tr-TR");
          aliasInput.dispatchEvent(new Event("input", { bubbles: true }));
        }
      });
    }
  });

  const showToast = (msg) => {
    const toast = document.getElementById("toastNotice");
    if (!toast || !msg) {
      return;
    }
    toast.textContent = msg;
    toast.classList.add("is-visible");
    window.setTimeout(() => {
      toast.classList.remove("is-visible");
    }, 2200);
  };

  element.querySelectorAll("[data-share-url]").forEach((btn) => {
    btn.addEventListener("click", async (event) => {
      event.preventDefault();
      const rawUrl = btn.dataset.shareUrl || btn.getAttribute("href") || window.location.href;
      const fullUrl = new URL(rawUrl, window.location.origin).href;
      try {
        if (navigator.clipboard && typeof navigator.clipboard.writeText === "function") {
          await navigator.clipboard.writeText(fullUrl);
        }
      } catch {
        return;
      }
      const labelEl = btn.querySelector("[data-share-label]");
      const prevText = labelEl ? labelEl.textContent : "";
      const copiedMsg = document.documentElement.lang === "en" ? "Copied" : "Kopyalandi";
      btn.classList.add(activeClass);
      showToast(copiedMsg);
      if (labelEl) {
        labelEl.textContent = copiedMsg;
      }
      window.setTimeout(() => {
        btn.classList.remove(activeClass);
        if (labelEl && prevText) {
          labelEl.textContent = prevText;
        }
      }, 1600);
    });
  });

  const syncReactionState = (targetType, targetId, reactionType, isActive, newCount) => {
    const key = `${targetType}:${targetId}:${reactionType}`;
    if (isActive) {
      store[key] = 1;
    } else {
      delete store[key];
    }
    saveStore(STORAGE_KEY, store);

    const selector = `[data-reaction-btn][data-target-type="${targetType}"][data-target-id="${targetId}"][data-reaction-type="${reactionType}"]`;
    element.querySelectorAll(selector).forEach((matchingBtn) => {
      matchingBtn.classList.toggle(activeClass, isActive);
      matchingBtn.setAttribute("aria-pressed", isActive ? "true" : "false");
      if (typeof newCount === "number" && reactionType !== "bookmark") {
        const countNode = matchingBtn.querySelector("[data-reaction-count]");
        if (countNode) {
          countNode.textContent = String(newCount);
        }
      }
    });

    if (targetType === "confession" && reactionType === "upvote") {
      element.querySelectorAll(`[data-story-slide][data-story-id="${targetId}"]`).forEach((slide) => {
        slide.dataset.storyLiked = isActive ? "1" : "0";
        if (typeof newCount === "number") {
          slide.dataset.storyUpvotes = String(newCount);
        }
      });
      if (typeof newCount === "number") {
        element.querySelectorAll(`[data-story-playlist-upvotes="${targetId}"]`).forEach((node) => {
          node.textContent = String(newCount);
        });
      }
    }
  };

  element.querySelectorAll("[data-story-slide]").forEach((slide) => {
    const sid = slide.dataset.storyId || "";
    if (sid && store[`confession:${sid}:upvote`]) {
      slide.dataset.storyLiked = "1";
    }
  });

  element.querySelectorAll("[data-reaction-btn]").forEach((btn) => {
    const initType = btn.dataset.targetType || "confession";
    const initId = Number(btn.dataset.targetId || "0");
    const initReaction = btn.dataset.reactionType || "upvote";
    const initActive = Boolean(store[`${initType}:${initId}:${initReaction}`]);
    btn.classList.toggle(activeClass, initActive);
    btn.setAttribute("aria-pressed", initActive ? "true" : "false");

    btn.addEventListener("click", async () => {
      const targetType = btn.dataset.targetType || "confession";
      const targetId = Number(btn.dataset.targetId || "0");
      const reactionType = btn.dataset.reactionType || "upvote";
      const countEl = btn.querySelector("[data-reaction-count]");

      if (!reactionEndpoint || targetId <= 0) {
        const nextActive = !btn.classList.contains(activeClass);
        const cur = countEl ? Number(countEl.textContent || "0") : undefined;
        const nextCount = typeof cur === "number" ? Math.max(0, cur + (nextActive ? 1 : -1)) : undefined;
        syncReactionState(targetType, targetId, reactionType, nextActive, nextCount);
        return;
      }

      try {
        const response = await window.fetch(reactionEndpoint, {
          method: "POST",
          credentials: "same-origin",
          headers: { "Content-Type": "application/json", "Accept": "application/json", "X-CSRF-Token": csrfToken },
          body: JSON.stringify({ target_type: targetType, target_id: targetId, reaction_type: reactionType, _csrf: csrfToken })
        });
        if (!response.ok) {
          return;
        }
        const payload = await response.json();
        const data = payload && payload.data ? payload.data : payload;
        const nextActive = data && typeof data.active === "boolean" ? data.active : !btn.classList.contains(activeClass);
        const nextCount = data && typeof data.count === "number" ? data.count : undefined;
        syncReactionState(targetType, targetId, reactionType, nextActive, nextCount);
      } catch {
        return;
      }
    });
  });

  element.querySelectorAll('form[method="post"]').forEach((form) => {
    if (csrfToken) {
      form.querySelectorAll('input[name="_csrf"]').forEach((csrfInput) => {
        csrfInput.value = csrfToken;
      });
    }
    if (form.dataset.shipCreateForm || form.dataset.franchiseApplyForm || form.dataset.reportForm) {
      return;
    }
    form.addEventListener("submit", async (event) => {
      const action = form.getAttribute("action") || "";
      if (!action || action === "#") {
        return;
      }
      event.preventDefault();
      const submitBtn = form.querySelector('button[type="submit"]');
      if (submitBtn) {
        submitBtn.disabled = true;
      }
      let banner = form.querySelector("[data-form-feedback]");
      if (!banner) {
        banner = document.createElement("div");
        banner.dataset.formFeedback = "1";
        banner.setAttribute("role", "status");
        form.prepend(banner);
      }
      try {
        const formData = new FormData(form);
        if (csrfToken) {
          formData.set("_csrf", csrfToken);
        }
        const response = await window.fetch(action, {
          method: "POST",
          credentials: "same-origin",
          headers: { "Accept": "application/json", "X-CSRF-Token": csrfToken },
          body: formData
        });
        const payload = await response.json();
        const data = payload && payload.data ? payload.data : {};
        const msg = (payload && payload.message) || "";
        if (response.ok) {
          banner.className = "callout-banner variant-emerald";
          banner.textContent = msg;
          if (data && data.id && data.op_token) {
            opStore[String(data.id)] = data.op_token;
            saveStore(OP_TOKEN_KEY, opStore);
          }
          if (data && data.tracking_code) {
            const lookupInput = element.querySelector('[data-appeal-lookup] input[name="tracking_code"]');
            if (lookupInput) {
              lookupInput.value = data.tracking_code;
              lookupInput.dispatchEvent(new Event("input", { bubbles: true }));
            }
            form.reset();
          } else {
            form.reset();
            window.setTimeout(() => { window.location.reload(); }, 600);
          }
        } else {
          let errText = msg;
          if (payload && payload.errors && typeof payload.errors === "object") {
            const firstErr = Object.values(payload.errors).flat()[0];
            if (typeof firstErr === "string" && firstErr) {
              errText = `${msg} (${firstErr})`;
            }
          }
          banner.className = "callout-banner variant-crimson";
          banner.textContent = errText;
        }
      } catch {
        banner.className = "callout-banner variant-crimson";
        banner.textContent = document.documentElement.lang === "en" ? "Request failed." : "Islem sirasinda bir hata olustu.";
      } finally {
        if (submitBtn) {
          submitBtn.disabled = false;
        }
      }
    });
  });
}
