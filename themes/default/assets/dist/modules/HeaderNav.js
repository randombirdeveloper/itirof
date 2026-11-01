export function init(element) {
  if (!element || typeof window === "undefined") {
    return;
  }

  const currentPath = window.location.pathname.replace(/\/+$/, "") || "/";
  const links = Array.from(element.querySelectorAll(".menu-link"));
  if (links.length === 0) {
    return;
  }

  const homePaths = new Set(["", "/", "/en", "/tr", "/en/home", "/tr/anasayfa", "/en/confessions", "/tr/itiraflar"]);
  const isCurrentHome = homePaths.has(currentPath);

  let matchedLink = null;

  for (const link of links) {
    const rawHref = link.getAttribute("href") || "";
    let linkPath = "";
    try {
      linkPath = new URL(rawHref, window.location.origin).pathname.replace(/\/+$/, "") || "/";
    } catch {
      linkPath = rawHref.replace(/\/+$/, "") || "/";
    }

    const isMatch = (linkPath === currentPath) || (isCurrentHome && homePaths.has(linkPath));
    if (isMatch) {
      matchedLink = link;
      break;
    }
  }

  if (matchedLink) {
    links.forEach((l) => {
      if (l !== matchedLink) {
        l.classList.remove("is-active");
        l.removeAttribute("aria-current");
      }
    });
    matchedLink.classList.add("is-active");
    matchedLink.setAttribute("aria-current", "page");
  }

  if (!element.dataset.navBound) {
    element.dataset.navBound = "1";
    window.addEventListener("popstate", () => init(element), { passive: true });
  }
}
