export function init(element) {
  if (!element) {
    return;
  }

  const singleOpen = element.dataset.accordionSingle !== "false";
  const items = Array.from(element.querySelectorAll("details.accordion-item"));

  if (items.length === 0) {
    return;
  }

  items.forEach((details) => {
    details.addEventListener("toggle", () => {
      if (singleOpen && details.open) {
        items.forEach((other) => {
          if (other !== details && other.open) {
            other.open = false;
          }
        });
      }
    });
  });
}
