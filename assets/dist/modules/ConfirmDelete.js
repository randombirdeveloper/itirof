export function init(element) {
  if (!element || !element.dataset) {
    return;
  }
  element.addEventListener("click", (event) => {
    const message = element.dataset.confirmText || element.dataset.confirm || "";
    if (message && !window.confirm(message)) {
      event.preventDefault();
    }
  });
}
