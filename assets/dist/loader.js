const mountModules = (root = document) => {
  const nodes = root.querySelectorAll("[data-module]");
  nodes.forEach(async (element) => {
    const raw = element.dataset ? element.dataset.module : "";
    if (!raw || !/^[A-Za-z0-9_-]+$/.test(raw)) {
      return;
    }
    try {
      const mod = await import(`./modules/${raw}.js`);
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
