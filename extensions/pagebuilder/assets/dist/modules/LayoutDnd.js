const restoreItem = (fromList, item, oldIndex) => {
  if (!fromList || !item) {
    return;
  }
  const refNode = fromList.children[oldIndex] || null;
  fromList.insertBefore(item, refNode);
};

const announce = (root, text) => {
  const selector = root.dataset.liveSelector || "";
  if (!selector) {
    return;
  }
  const region = root.querySelector(selector);
  if (region) {
    region.textContent = text || "";
  }
};

const syncVersionInputs = (root, nextVersion, nextTreeJson) => {
  root.dataset.version = String(nextVersion);
  const selector = root.dataset.versionSelector || "[data-version-input]";
  root.querySelectorAll(selector).forEach((el) => {
    el.value = String(nextVersion);
  });
  if (typeof nextTreeJson === "string" && nextTreeJson !== "") {
    root.querySelectorAll('[name="tree_json"]').forEach((el) => {
      el.value = nextTreeJson;
    });
  }
};

const readCsrfToken = (root) => {
  const selector = root.dataset.csrfSelector || "";
  if (!selector || typeof document === "undefined") {
    return "";
  }
  const meta = document.querySelector(selector);
  return meta ? meta.getAttribute("content") || "" : "";
};

const submitMove = async (root, item, fromList, oldIndex, toList, newIndex) => {
  const moveUrl = root.dataset.moveUrl || "";
  const nodeId = item && item.dataset ? item.dataset.nodeId || "" : "";
  const parentId = toList && toList.dataset ? toList.dataset.parentId || "" : "";
  const version = Number.parseInt(root.dataset.version || "1", 10);

  if (!moveUrl || !nodeId) {
    restoreItem(fromList, item, oldIndex);
    return false;
  }

  try {
    const response = await fetch(moveUrl, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-CSRF-Token": readCsrfToken(root),
      },
      body: JSON.stringify({
        version,
        node: nodeId,
        parent: parentId !== "" ? parentId : null,
        index: newIndex,
      }),
    });

    if (!response.ok) {
      restoreItem(fromList, item, oldIndex);
      announce(root, root.dataset.msgRejected || "");
      return false;
    }

    const data = await response.json();
    if (data && typeof data.version === "number") {
      syncVersionInputs(root, data.version, data.draft_tree_json);
    }
    announce(root, root.dataset.msgMoved || "");
    return true;
  } catch {
    restoreItem(fromList, item, oldIndex);
    announce(root, root.dataset.msgRejected || "");
    return false;
  }
};

const resolveKeyboardTarget = (root, item, key) => {
  const listSelector = root.dataset.listSelector || "";
  const itemSelector = root.dataset.itemSelector || "";
  const fromList = item.parentElement;
  if (!fromList || !listSelector || !itemSelector) {
    return null;
  }
  const siblings = Array.from(fromList.children);
  const oldIndex = siblings.indexOf(item);
  if (oldIndex < 0) {
    return null;
  }

  if (key === "ArrowUp" && oldIndex > 0) {
    return { fromList, oldIndex, toList: fromList, newIndex: oldIndex - 1 };
  }
  if (key === "ArrowDown" && oldIndex < siblings.length - 1) {
    return { fromList, oldIndex, toList: fromList, newIndex: oldIndex + 1 };
  }
  if (key === "ArrowLeft") {
    const parentItem = fromList.parentElement ? fromList.parentElement.closest(itemSelector) : null;
    const outerList = parentItem ? parentItem.parentElement : null;
    if (parentItem && outerList && outerList.matches(listSelector)) {
      const outerSiblings = Array.from(outerList.children);
      const parentIndex = outerSiblings.indexOf(parentItem);
      return { fromList, oldIndex, toList: outerList, newIndex: parentIndex + 1 };
    }
  }
  if (key === "ArrowRight" && oldIndex > 0) {
    const prevSibling = siblings[oldIndex - 1];
    const childList = prevSibling ? prevSibling.querySelector(listSelector) : null;
    if (childList) {
      return { fromList, oldIndex, toList: childList, newIndex: childList.children.length };
    }
  }

  return null;
};

const bindKeyboardMove = (root) => {
  const itemSelector = root.dataset.itemSelector || "";
  if (!itemSelector) {
    return;
  }
  root.addEventListener("keydown", async (event) => {
    if (!event.altKey) {
      return;
    }
    const keys = ["ArrowUp", "ArrowDown", "ArrowLeft", "ArrowRight"];
    if (!keys.includes(event.key)) {
      return;
    }
    const target = event.target instanceof HTMLElement ? event.target.closest(itemSelector) : null;
    if (!target) {
      return;
    }
    const plan = resolveKeyboardTarget(root, target, event.key);
    if (!plan) {
      return;
    }
    event.preventDefault();
    const { fromList, oldIndex, toList, newIndex } = plan;
    const refIndex = toList === fromList && newIndex > oldIndex ? newIndex + 1 : newIndex;
    const refNode = toList.children[refIndex] || null;
    toList.insertBefore(target, refNode);
    target.focus();
    await submitMove(root, target, fromList, oldIndex, toList, newIndex);
    target.focus();
  });
};

const submitPaletteAdd = async (root, compType, toList, newIndex) => {
  const addUrl = root.dataset.addUrl || "";
  const parentId = toList && toList.dataset ? toList.dataset.parentId || "" : "";
  const version = Number.parseInt(root.dataset.version || "1", 10);
  if (!addUrl || !compType) {
    return false;
  }
  try {
    const response = await fetch(addUrl, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-CSRF-Token": readCsrfToken(root),
      },
      body: JSON.stringify({
        version,
        type: compType,
        parent: parentId !== "" ? parentId : null,
        index: newIndex,
        props: {},
      }),
    });
    if (!response.ok) {
      announce(root, root.dataset.msgRejected || "");
      return false;
    }
    const data = await response.json();
    if (data && typeof data.version === "number") {
      syncVersionInputs(root, data.version);
    }
    announce(root, root.dataset.msgMoved || "");
    if (typeof window !== "undefined" && window.location && typeof window.location.reload === "function") {
      window.location.reload();
    }
    return true;
  } catch {
    announce(root, root.dataset.msgRejected || "");
    return false;
  }
};

const bindSortableLists = (root) => {
  const SortableRef = typeof globalThis !== "undefined" ? globalThis.Sortable : null;
  const listSelector = root.dataset.listSelector || "";
  const itemSelector = root.dataset.itemSelector || "";
  const handleSelector = root.dataset.handleSelector || "";
  const groupName = root.dataset.module || "LayoutDnd";

  if (!SortableRef || typeof SortableRef.create !== "function" || !listSelector) {
    return;
  }

  const paletteEl = root.querySelector(root.dataset.paletteSelector || ".pb-palette-list");
  if (paletteEl) {
    SortableRef.create(paletteEl, {
      group: { name: groupName, pull: "clone", put: false },
      draggable: "[data-palette-component]",
      filter: ".pb-node-drawer, button, input, textarea, select, .ui-select-shell",
      preventOnFilter: false,
      sort: false,
      animation: 150,
    });
  }

  const lists = root.querySelectorAll(listSelector);
  lists.forEach((list) => {
    SortableRef.create(list, {
      group: { name: groupName, pull: true, put: true },
      draggable: itemSelector,
      handle: handleSelector,
      animation: 150,
      fallbackOnBody: true,
      swapThreshold: 0.65,
      onAdd: async (evt) => {
        const compType = evt && evt.item && evt.item.dataset ? evt.item.dataset.paletteComponent || "" : "";
        if (!compType) {
          return;
        }
        if (evt.item && typeof evt.item.remove === "function") {
          evt.item.remove();
        }
        const newIdx = typeof evt.newIndex === "number" ? evt.newIndex : 0;
        await submitPaletteAdd(root, compType, evt.to, newIdx);
      },
      onEnd: async (evt) => {
        if (!evt || !evt.item || !evt.from || !evt.to) {
          return;
        }
        if (evt.item.dataset && evt.item.dataset.paletteComponent) {
          return;
        }
        const oldIdx = typeof evt.oldIndex === "number" ? evt.oldIndex : 0;
        const newIdx = typeof evt.newIndex === "number" ? evt.newIndex : 0;
        if (evt.from === evt.to && oldIdx === newIdx) {
          return;
        }
        await submitMove(root, evt.item, evt.from, oldIdx, evt.to, newIdx);
      },
    });
  });
};

const bindNodeDrawers = (root) => {
  root.addEventListener("click", (event) => {
    const saveBtn = event.target instanceof HTMLElement ? event.target.closest("[data-pb-save-draft]") : null;
    if (saveBtn) {
      event.preventDefault();
      const form = root.querySelector(`#${CSS.escape(saveBtn.dataset.pbSaveDraft || "pb-save-draft-form")}`);
      if (form && typeof form.requestSubmit === "function") {
        form.requestSubmit();
      } else if (form && typeof form.submit === "function") {
        form.submit();
      }
      return;
    }
    const btn = event.target instanceof HTMLElement ? event.target.closest("[data-pb-node-toggle]") : null;
    if (!btn) {
      return;
    }
    event.preventDefault();
    const key = btn.dataset.pbNodeToggle || "";
    if (!key) {
      return;
    }
    const drawer = root.querySelector(`[data-pb-drawer="${CSS.escape(key)}"]`);
    if (drawer) {
      drawer.hidden = !drawer.hidden;
      btn.classList.toggle("is-active", !drawer.hidden);
    }
  });
};

export function init(root) {
  if (!root || !root.dataset) {
    return;
  }
  bindSortableLists(root);
  bindKeyboardMove(root);
  bindNodeDrawers(root);
}

export { init as mount };
