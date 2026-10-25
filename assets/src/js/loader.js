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

const mountModules = (root = document) => {
  const nodes = root.querySelectorAll("[data-module]");
  nodes.forEach(async (element) => {
    const raw = element.dataset ? element.dataset.module : "";
    if (!raw || !/^[A-Za-z0-9_-]+$/.test(raw)) {
      return;
    }
    try {
      const mod = await import(resolveModuleUrl(raw));
      if (mod && typeof mod.init === "function") {
        mod.init(element);
      }
    } catch {
      element.dataset.moduleState = "error";
    }
  });
};

if (typeof document !== "undefined") {
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", () => mountModules(document));
  } else {
    mountModules(document);
  }
}

export { mountModules };
