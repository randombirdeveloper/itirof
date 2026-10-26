export function init(root) {
  if (!root || typeof document === "undefined") {
    return;
  }

  root.querySelectorAll("[data-confession-status-filter]").forEach((select) => {
    select.addEventListener("change", () => {
      const form = select.closest("form");
      if (form) {
        form.submit();
      }
    });
  });
}

export default { init };
