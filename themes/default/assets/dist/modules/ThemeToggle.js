export function init(element) {
  if (!element || typeof document === "undefined") {
    return;
  }

  const root = document.documentElement;
  const activeClass = element.dataset.activeClass || "is-active";
  const switchingClass = element.dataset.switchingClass || "theme-switching";

  const dimensions = [
    {
      storageKey: element.dataset.storageThemeKey || "theme_mode",
      defaultValue: element.dataset.defaultTheme || root.getAttribute("data-theme") || "light",
      rootAttr: "data-theme",
      btnAttr: element.dataset.themeBtnAttr || "data-set-theme",
    },
    {
      storageKey: element.dataset.storageAccentKey || "theme_accent",
      defaultValue: element.dataset.defaultAccent || root.getAttribute("data-theme-accent") || "crimson",
      rootAttr: "data-theme-accent",
      btnAttr: element.dataset.accentBtnAttr || "data-set-accent",
    },
    {
      storageKey: element.dataset.storageFontKey || "theme_font",
      defaultValue: element.dataset.defaultFont || root.getAttribute("data-theme-font") || "dynamic",
      rootAttr: "data-theme-font",
      btnAttr: element.dataset.fontBtnAttr || "data-set-font",
    },
    {
      storageKey: element.dataset.storageNavKey || "theme_nav",
      defaultValue: element.dataset.defaultNav || root.getAttribute("data-theme-nav") || "header",
      rootAttr: "data-theme-nav",
      btnAttr: element.dataset.navBtnAttr || "data-set-nav",
    },
    {
      storageKey: element.dataset.storageColumnsKey || "theme_columns",
      defaultValue: element.dataset.defaultColumns || root.getAttribute("data-theme-columns") || "double",
      rootAttr: "data-theme-columns",
      btnAttr: element.dataset.columnsBtnAttr || "data-set-columns",
    },
  ];

  const readCookie = (key) => {
    try {
      const prefix = `${encodeURIComponent(key)}=`;
      const parts = (document.cookie || "").split(";");
      for (const raw of parts) {
        const item = raw.trim();
        if (item.startsWith(prefix)) {
          return decodeURIComponent(item.slice(prefix.length));
        }
      }
      return "";
    } catch {
      return "";
    }
  };

  const writeCookie = (key, value) => {
    try {
      document.cookie = `${encodeURIComponent(key)}=${encodeURIComponent(value)}; path=/; max-age=31536000; SameSite=Lax`;
    } catch {
      return;
    }
  };

  const clearCookie = (key) => {
    try {
      document.cookie = `${encodeURIComponent(key)}=; path=/; max-age=0; SameSite=Lax`;
    } catch {
      return;
    }
  };

  const readStorage = (key) => {
    try {
      return window.localStorage.getItem(key) || "";
    } catch {
      return "";
    }
  };

  const writeStorage = (key, value) => {
    try {
      window.localStorage.setItem(key, value);
    } catch {
      return;
    }
  };

  const clearStorage = (key) => {
    try {
      window.localStorage.removeItem(key);
    } catch {
      return;
    }
  };

  const finishSwitching = () => {
    if (typeof window.requestAnimationFrame === "function") {
      window.requestAnimationFrame(() => root.classList.remove(switchingClass));
    } else {
      root.classList.remove(switchingClass);
    }
  };

  const applyDimension = (dim, value, persist) => {
    if (!value) {
      return;
    }
    root.classList.add(switchingClass);
    root.setAttribute(dim.rootAttr, value);
    if (persist) {
      writeStorage(dim.storageKey, value);
      writeCookie(dim.storageKey, value);
    }

    element.querySelectorAll(`[${dim.btnAttr}]`).forEach((btn) => {
      const isMatch = btn.getAttribute(dim.btnAttr) === value;
      btn.classList.toggle(activeClass, isMatch);
      btn.setAttribute("aria-pressed", isMatch ? "true" : "false");
    });

    finishSwitching();
  };

  dimensions.forEach((dim) => {
    const cookieVal = readCookie(dim.storageKey);
    const storageVal = readStorage(dim.storageKey);
    const resolved = cookieVal || storageVal || dim.defaultValue;
    if (!cookieVal && storageVal) {
      writeCookie(dim.storageKey, storageVal);
    }
    applyDimension(dim, resolved, false);

    element.querySelectorAll(`[${dim.btnAttr}]`).forEach((btn) => {
      btn.addEventListener("click", () => {
        applyDimension(dim, btn.getAttribute(dim.btnAttr) || dim.defaultValue, true);
      });
    });
  });

  element.querySelectorAll("[data-theme-reset]").forEach((resetBtn) => {
    resetBtn.addEventListener("click", () => {
      dimensions.forEach((dim) => {
        clearStorage(dim.storageKey);
        clearCookie(dim.storageKey);
        applyDimension(dim, dim.defaultValue, false);
      });
    });
  });
}
