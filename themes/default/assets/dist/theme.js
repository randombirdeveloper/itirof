export function initTheme(root) {
  if (root && root.dataset) {
    root.dataset.themeReady = "1";
  }
}
