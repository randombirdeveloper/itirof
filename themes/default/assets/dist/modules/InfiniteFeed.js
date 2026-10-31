export function init(element) {
  if (!element || typeof window === "undefined") {
    return;
  }

  const stream = element.querySelector(".feed-stream");
  const nav = element.querySelector(".feed-pagination");
  if (!stream || !nav) {
    return;
  }

  let loading = false;
  const bindNextLink = (paginationEl) => {
    const nextLink = paginationEl.querySelector('a[rel="next"]');
    if (!nextLink) {
      return;
    }
    nextLink.addEventListener("click", async (event) => {
      const href = nextLink.getAttribute("href");
      if (!href || loading) {
        return;
      }
      event.preventDefault();
      loading = true;
      nextLink.setAttribute("aria-busy", "true");
      try {
        const res = await window.fetch(href, { credentials: "same-origin" });
        if (!res.ok) {
          window.location.href = href;
          return;
        }
        const html = await res.text();
        const doc = new DOMParser().parseFromString(html, "text/html");
        const nextArticles = doc.querySelectorAll(".feed-stream > article, [data-feed-item]");
        nextArticles.forEach((article) => {
          stream.appendChild(article);
        });
        const nextNav = doc.querySelector(".feed-pagination");
        if (nextNav) {
          paginationEl.replaceChildren(...Array.from(nextNav.childNodes));
          bindNextLink(paginationEl);
        } else {
          paginationEl.remove();
        }
        window.history.replaceState({}, "", href);
      } catch {
        window.location.href = href;
      } finally {
        loading = false;
      }
    });
  };

  bindNextLink(nav);
}
