export function init(element) {
  if (!element || typeof document === "undefined") {
    return;
  }

  const root = document.documentElement;
  const themeKey = element.dataset.storageThemeKey || "cf-theme-mode";
  const accentKey = element.dataset.storageAccentKey || "cf-theme-accent";
  const defaultTheme = element.dataset.defaultTheme || "light";
  const defaultAccent = element.dataset.defaultAccent || "crimson";
  const themeBtnAttr = element.dataset.themeBtnAttr || "data-set-theme";
  const accentBtnAttr = element.dataset.accentBtnAttr || "data-set-accent";
  const activeClass = element.dataset.activeClass || "is-active";
  const switchingClass = element.dataset.switchingClass || "theme-switching";

  const readStorage = (key, fallback) => {
    try {
      return window.localStorage.getItem(key) || fallback;
    } catch {
      return fallback;
    }
  };

  const writeStorage = (key, value) => {
    try {
      window.localStorage.setItem(key, value);
    } catch {
      return;
    }
  };

  const applyTheme = (mode) => {
    if (!mode) {
      return;
    }
    root.classList.add(switchingClass);
    root.setAttribute("data-theme", mode);
    writeStorage(themeKey, mode);

    element.querySelectorAll(`[${themeBtnAttr}]`).forEach((btn) => {
      const isMatch = btn.getAttribute(themeBtnAttr) === mode;
      btn.classList.toggle(activeClass, isMatch);
      btn.setAttribute("aria-pressed", isMatch ? "true" : "false");
    });

    if (typeof window.requestAnimationFrame === "function") {
      window.requestAnimationFrame(() => root.classList.remove(switchingClass));
    } else {
      root.classList.remove(switchingClass);
    }
  };

  const applyAccent = (accent) => {
    if (!accent) {
      return;
    }
    root.classList.add(switchingClass);
    root.setAttribute("data-theme-accent", accent);
    writeStorage(accentKey, accent);

    element.querySelectorAll(`[${accentBtnAttr}]`).forEach((btn) => {
      const isMatch = btn.getAttribute(accentBtnAttr) === accent;
      btn.classList.toggle(activeClass, isMatch);
      btn.setAttribute("aria-pressed", isMatch ? "true" : "false");
    });

    if (typeof window.requestAnimationFrame === "function") {
      window.requestAnimationFrame(() => root.classList.remove(switchingClass));
    } else {
      root.classList.remove(switchingClass);
    }
  };

  applyTheme(readStorage(themeKey, defaultTheme));
  applyAccent(readStorage(accentKey, defaultAccent));

  element.querySelectorAll(`[${themeBtnAttr}]`).forEach((btn) => {
    btn.addEventListener("click", () => {
      applyTheme(btn.getAttribute(themeBtnAttr) || defaultTheme);
    });
  });

  element.querySelectorAll(`[${accentBtnAttr}]`).forEach((btn) => {
    btn.addEventListener("click", () => {
      applyAccent(btn.getAttribute(accentBtnAttr) || defaultAccent);
    });
  });
}
