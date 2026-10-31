async function sha256Hex(input) {
    if (!window.crypto || !window.crypto.subtle) {
        return "";
    }
    const bytes = new TextEncoder().encode(input);
    const buffer = await window.crypto.subtle.digest("SHA-256", bytes);
    return Array.from(new Uint8Array(buffer)).map((b) => b.toString(16).padStart(2, "0")).join("");
}

export function init(element) {
    if (!(element instanceof HTMLElement)) {
        return;
    }
    const challengeInput = element.querySelector("[data-pow-challenge]");
    const nonceInput = element.querySelector("[data-pow-nonce]");
    if (!(challengeInput instanceof HTMLInputElement) || !(nonceInput instanceof HTMLInputElement)) {
        return;
    }
    let solving = false;
    const solve = async () => {
        if (solving || nonceInput.value !== "") {
            return;
        }
        solving = true;
        const challenge = String(challengeInput.value || "");
        const payload = challenge.split(".")[0] || "";
        const parts = payload.split(":");
        const diff = Math.max(1, Math.min(4, parseInt(parts[2] || "2", 10) || 2));
        const target = "0".repeat(diff);
        for (let i = 0; i < 250000; i += 1) {
            const candidate = String(i);
            const hash = await sha256Hex(payload + ":" + candidate);
            if (hash.startsWith(target)) {
                nonceInput.value = candidate;
                break;
            }
        }
        solving = false;
    };
    element.addEventListener("focusin", () => {
        void solve();
    }, { once: true });
}
