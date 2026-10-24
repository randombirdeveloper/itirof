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
      if (active && bodyArea && slide.dataset.storyMood) {
        bodyArea.className = `story-body mood-${slide.dataset.storyMood}`;
      }
    });

    playlistBtns.forEach((btn, idx) => {
      const active = idx === currentIndex;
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
