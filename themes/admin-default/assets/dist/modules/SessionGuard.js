export function init(root) {
  if (typeof window === "undefined" || typeof document === "undefined") {
    return;
  }

  const pingMeta = document.querySelector('meta[name="admin-session-ping-url"]');
  if (!pingMeta) {
    return;
  }

  const pingUrl = pingMeta.getAttribute("content");
  if (!pingUrl || pingUrl === "#") {
    return;
  }

  const intervalMs = 300000;
  let timerId = null;

  const ping = async () => {
    try {
      const response = await fetch(pingUrl, {
        method: "GET",
        headers: {
          "Accept": "application/json",
          "X-Requested-With": "XMLHttpRequest",
        },
      });

      if (response.ok) {
        const payload = await response.json();
        const csrfToken = payload?.csrf_token;
        if (typeof csrfToken === "string" && csrfToken !== "") {
          const csrfMeta = document.querySelector('meta[name="csrf-token"]');
          if (csrfMeta) {
            csrfMeta.setAttribute("content", csrfToken);
          }
          document.querySelectorAll('input[name="_csrf"]').forEach((field) => {
            field.value = csrfToken;
          });
        }
        return;
      }

      if (response.status === 401) {
        if (timerId !== null) {
          clearInterval(timerId);
          timerId = null;
        }
        window.location.reload();
      }
    } catch {
      return;
    }
  };

  const schedule = () => {
    if (timerId !== null) {
      clearInterval(timerId);
    }
    timerId = setInterval(ping, intervalMs);
  };

  document.addEventListener("visibilitychange", () => {
    if (document.visibilityState === "visible") {
      ping();
      schedule();
    }
  });

  schedule();
}

export default { init };
