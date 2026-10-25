export function init(element) {
  if (!element || element.dataset.uiMounted === "1") {
    return;
  }
  element.dataset.uiMounted = "1";

  const textarea = element.querySelector("[data-ui-textarea-el]");
  const counter = element.querySelector("[data-ui-textarea-counter]");
  if (!textarea) {
    return;
  }

  const updateState = () => {
    const len = textarea.value.length;
    if (counter) {
      const max = counter.dataset.uiMaxlength || "";
      counter.textContent = max !== "" ? `${len} / ${max}` : String(len);
    }
    const externalId = textarea.dataset ? textarea.dataset.charCounter : "";
    if (externalId) {
      const externalNode = document.querySelector(`[data-counter-id="${externalId}"]`);
      if (externalNode) {
        const maxAttr = textarea.getAttribute("maxlength") || "";
        externalNode.textContent = maxAttr !== "" ? `${len} / ${maxAttr}` : String(len);
      }
    }
  };

  textarea.addEventListener("input", updateState);
  updateState();
}
