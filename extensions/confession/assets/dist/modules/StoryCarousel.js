export function init(element) {
  if (!element) {
    return;
  }

  const activeClass = element.dataset.activeClass || "is-active";
  const slides = Array.from(element.querySelectorAll("[data-story-slide]"));
  const playlistBtns = Array.from(element.querySelectorAll("[data-story-select]"));
  const bars = Array.from(element.querySelectorAll("[data-story-bar]"));
  const prevBtns = Array.from(element.querySelectorAll("[data-story-prev]"));
  const nextBtns = Array.from(element.querySelectorAll("[data-story-next]"));
  const pauseBtn = element.querySelector("[data-story-pause]");
  const fullscreenBtns = Array.from(element.querySelectorAll("[data-story-fullscreen]"));
  const stepCounter = element.querySelector("[data-story-counter]");
  const bodyArea = element.querySelector("[data-story-body]");
  const avatarEl = element.querySelector("[data-story-avatar]");
  const aliasEl = element.querySelector("[data-story-alias]");
  const roleEl = element.querySelector("[data-story-role]");
  const subEl = element.querySelector("[data-story-sub]");
  const playlistTitleEl = element.querySelector("[data-story-playlist-title]");
  const upvotesEl = element.querySelector("[data-story-upvotes-el]");
  const commentsEl = element.querySelector("[data-story-comments-el]");
  const likeBtn = element.querySelector("[data-story-like-btn]");
  const commentLink = element.querySelector("[data-story-comment-link]");
  const shareLink = element.querySelector("[data-story-share-link]");
  const durationMs = Number(element.dataset.storyDuration || "6500");

  if (slides.length === 0) {
    return;
  }

  element.style.setProperty("--story-duration", `${durationMs}ms`);

  let currentIndex = 0;
  let isPaused = false;
  let isHoldPaused = false;
  let timerId = null;

  const isStoryLiked = (storyId, slide) => {
    if (slide && slide.dataset.storyLiked !== undefined) {
      return slide.dataset.storyLiked === "1";
    }
    try {
      const raw = window.localStorage.getItem("cf_reactions_v1");
      const parsed = raw ? JSON.parse(raw) : {};
      return Boolean(parsed && parsed[`confession:${storyId}:upvote`]);
    } catch {
      return false;
    }
  };

  const showSlide = (nextIdx) => {
    const total = slides.length;
    currentIndex = ((nextIdx % total) + total) % total;

    slides.forEach((slide, idx) => {
      const active = idx === currentIndex;
      slide.hidden = !active;
      slide.classList.toggle(activeClass, active);
      if (active) {
        if (bodyArea && slide.dataset.storyMood) {
          const baseClass = bodyArea.dataset.bodyBaseClass || "";
          const moodPrefix = bodyArea.dataset.moodPrefix || "";
          bodyArea.className = `${baseClass} ${moodPrefix}${slide.dataset.storyMood}`.trim();
        }
        if (avatarEl && slide.dataset.storySerial) {
          avatarEl.textContent = slide.dataset.storySerial;
        }
        if (aliasEl && slide.dataset.storyAlias) {
          aliasEl.textContent = slide.dataset.storyAlias;
        }
        if (roleEl && slide.dataset.storyRole) {
          roleEl.textContent = slide.dataset.storyRole;
        }
        if (subEl && slide.dataset.storySub) {
          subEl.textContent = slide.dataset.storySub;
        }
        if (playlistTitleEl && slide.dataset.storyDayTitle) {
          playlistTitleEl.textContent = slide.dataset.storyDayTitle;
        }
        if (upvotesEl && slide.dataset.storyUpvotes) {
          upvotesEl.textContent = slide.dataset.storyUpvotes;
        }
        if (commentsEl && slide.dataset.storyComments) {
          commentsEl.textContent = slide.dataset.storyComments;
        }
        if (likeBtn && slide.dataset.storyId) {
          likeBtn.dataset.targetId = slide.dataset.storyId;
          const liked = isStoryLiked(slide.dataset.storyId, slide);
          likeBtn.classList.toggle("is-liked", liked);
          likeBtn.setAttribute("aria-pressed", liked ? "true" : "false");
        }
        if (commentLink && slide.dataset.storyUrl) {
          commentLink.setAttribute("href", `${slide.dataset.storyUrl}#comments`);
        }
        if (shareLink && slide.dataset.storyUrl) {
          shareLink.setAttribute("href", slide.dataset.storyUrl);
          shareLink.dataset.shareUrl = slide.dataset.storyUrl;
        }
      }
    });

    playlistBtns.forEach((btn) => {
      const targetIdx = Number(btn.dataset.storySelect ?? "-1");
      const active = targetIdx === currentIndex;
      btn.classList.toggle(activeClass, active);
      btn.setAttribute("aria-selected", active ? "true" : "false");
    });

    bars.forEach((bar, idx) => {
      bar.classList.remove(activeClass, "is-complete");
      if (idx < currentIndex) {
        bar.classList.add("is-complete");
      } else if (idx === currentIndex) {
        void bar.offsetWidth;
        bar.classList.add(activeClass);
      }
    });

    if (stepCounter) {
      stepCounter.textContent = `${currentIndex + 1}/${total}`;
    }
  };

  const scheduleNext = () => {
    if (timerId !== null) {
      window.clearInterval(timerId);
    }
    if (durationMs > 0) {
      timerId = window.setInterval(() => {
        if (!isPaused && !isHoldPaused) {
          showSlide(currentIndex + 1);
        }
      }, durationMs);
    }
  };

  prevBtns.forEach((btn) => {
    btn.addEventListener("click", () => {
      showSlide(currentIndex - 1);
      scheduleNext();
    });
  });

  nextBtns.forEach((btn) => {
    btn.addEventListener("click", () => {
      showSlide(currentIndex + 1);
      scheduleNext();
    });
  });

  playlistBtns.forEach((btn, idx) => {
    btn.addEventListener("click", () => {
      const targetIdx = Number(btn.dataset.storySelect ?? idx);
      showSlide(Number.isNaN(targetIdx) ? idx : targetIdx);
      scheduleNext();
    });
  });

  bars.forEach((bar, idx) => {
    bar.addEventListener("click", () => {
      showSlide(idx);
      scheduleNext();
    });
  });

  const syncPauseState = () => {
    element.classList.toggle("is-paused", isPaused || isHoldPaused);
  };

  if (pauseBtn) {
    pauseBtn.addEventListener("click", () => {
      isPaused = !isPaused;
      syncPauseState();
      pauseBtn.setAttribute("aria-pressed", isPaused ? "true" : "false");
      const icon = pauseBtn.querySelector("i");
      if (icon) {
        icon.classList.toggle("fa-pause", !isPaused);
        icon.classList.toggle("fa-play", isPaused);
      }
    });
  }

  const setFullscreen = (active) => {
    element.classList.toggle("is-fullscreen", active);
    document.body.classList.toggle("fs-story-locked", active);
    fullscreenBtns.forEach((btn) => {
      btn.setAttribute("aria-pressed", active ? "true" : "false");
      if (!btn.classList.contains("story-fs-close-btn")) {
        const icon = btn.querySelector("i");
        if (icon) {
          icon.classList.toggle("fa-expand", !active);
          icon.classList.toggle("fa-compress", active);
        }
      }
    });
  };

  if (bodyArea) {
    let startX = null;
    let startY = null;
    const startHold = (event) => {
      isHoldPaused = true;
      syncPauseState();
      startX = event.clientX ?? null;
      startY = event.clientY ?? null;
    };
    const endHold = (event) => {
      if (isHoldPaused && startX !== null && startY !== null && event && typeof event.clientX === "number") {
        const dx = event.clientX - startX;
        const dy = event.clientY - startY;
        if (Math.abs(dx) > 48 && Math.abs(dx) > Math.abs(dy)) {
          showSlide(dx < 0 ? currentIndex + 1 : currentIndex - 1);
          scheduleNext();
        } else if (dy > 85 && Math.abs(dy) > Math.abs(dx) && element.classList.contains("is-fullscreen")) {
          setFullscreen(false);
        }
      }
      isHoldPaused = false;
      syncPauseState();
      startX = null;
      startY = null;
    };
    bodyArea.addEventListener("pointerdown", startHold);
    bodyArea.addEventListener("pointerup", endHold);
    bodyArea.addEventListener("pointerleave", endHold);
    bodyArea.addEventListener("pointercancel", endHold);
  }

  fullscreenBtns.forEach((btn) => {
    btn.addEventListener("click", () => {
      setFullscreen(!element.classList.contains("is-fullscreen"));
    });
  });

  element.addEventListener("click", (event) => {
    if (
      element.classList.contains("is-fullscreen") &&
      (event.target === element || (event.target instanceof HTMLElement && event.target.classList.contains("story-stage-wrap")))
    ) {
      setFullscreen(false);
    }
  });

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && element.classList.contains("is-fullscreen")) {
      setFullscreen(false);
    } else if (element.classList.contains("is-fullscreen") && event.key === "ArrowLeft") {
      showSlide(currentIndex - 1);
      scheduleNext();
    } else if (element.classList.contains("is-fullscreen") && event.key === "ArrowRight") {
      showSlide(currentIndex + 1);
      scheduleNext();
    }
  });

  showSlide(0);
  scheduleNext();
}
