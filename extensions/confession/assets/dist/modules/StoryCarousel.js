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
  const stepCounter = element.querySelector("[data-story-counter]");
  const bodyArea = element.querySelector("[data-story-body]");
  const avatarEl = element.querySelector("[data-story-avatar]");
  const aliasEl = element.querySelector("[data-story-alias]");
  const roleEl = element.querySelector("[data-story-role]");
  const subEl = element.querySelector("[data-story-sub]");
  const upvotesEl = element.querySelector("[data-story-upvotes-el]");
  const commentsEl = element.querySelector("[data-story-comments-el]");
  const likeBtn = element.querySelector("[data-story-like-btn]");
  const commentLink = element.querySelector("[data-story-comment-link]");
  const shareLink = element.querySelector("[data-story-share-link]");
  const durationMs = Number(element.dataset.storyDuration || "6500");

  if (slides.length === 0) {
    return;
  }

  let currentIndex = 0;
  let isPaused = false;
  let timerId = null;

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
        if (upvotesEl && slide.dataset.storyUpvotes) {
          upvotesEl.textContent = slide.dataset.storyUpvotes;
        }
        if (commentsEl && slide.dataset.storyComments) {
          commentsEl.textContent = slide.dataset.storyComments;
        }
        if (likeBtn && slide.dataset.storyId) {
          likeBtn.dataset.targetId = slide.dataset.storyId;
        }
        if (commentLink && slide.dataset.storyUrl) {
          commentLink.setAttribute("href", slide.dataset.storyUrl);
        }
        if (shareLink && slide.dataset.storyUrl) {
          shareLink.setAttribute("href", slide.dataset.storyUrl);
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
      bar.classList.toggle(activeClass, idx <= currentIndex);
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
        if (!isPaused) {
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

  if (pauseBtn) {
    pauseBtn.addEventListener("click", () => {
      isPaused = !isPaused;
      pauseBtn.setAttribute("aria-pressed", isPaused ? "true" : "false");
    });
  }

  showSlide(0);
  scheduleNext();
}
