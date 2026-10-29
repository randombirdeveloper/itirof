const resolveModuleUrl = (name) => {
  const suffix = `/modules/${name}.js`;
  const scripts = document.querySelectorAll('script[type="module"][src]');
  for (const script of scripts) {
    const src = script.getAttribute("src") || "";
    if (src.includes(`${suffix}?`) || src.endsWith(suffix)) {
      return src;
    }
  }
  return `./modules/${name}.js`;
};

const scheduleInit = (fn) => {
  if (typeof window !== "undefined" && "requestIdleCallback" in window) {
    window.requestIdleCallback(() => fn(), { timeout: 200 });
  } else {
    setTimeout(fn, 1);
  }
};

const initNode = async (element) => {
  const raw = element.dataset ? element.dataset.module : "";
  if (!raw || !/^[A-Za-z0-9_-]+$/.test(raw) || element.dataset.moduleLoaded === "true") {
    return;
  }
  element.dataset.moduleLoaded = "true";
  try {
    const mod = await import(resolveModuleUrl(raw));
    if (mod && typeof mod.init === "function") {
      mod.init(element);
    }
  } catch {
    element.dataset.moduleState = "error";
  }
};

const mountModules = (root = document) => {
  const nodes = root.querySelectorAll("[data-module]");
  nodes.forEach((element) => {
    scheduleInit(() => initNode(element));
  });
};

if (typeof document !== "undefined") {
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", () => mountModules(document), { passive: true });
  } else {
    mountModules(document);
  }
}

export { mountModules };
