(() => {
    'use strict';

    if (typeof window === 'undefined' || !window.PerformanceObserver) {
        return;
    }

    const scriptEl = document.currentScript || document.querySelector('script[data-endpoint]');
    const configuredEndpoint = scriptEl && scriptEl.dataset ? (scriptEl.dataset.endpoint || '') : '';

    const run = () => {
        const state = {
            cls: 0,
            lcp: 0,
            inp: 0,
            fcp: 0,
            ttfb: 0
        };

        const getPath = () => window.location.pathname || '/';

        try {
            const nav = performance.getEntriesByType('navigation')[0];
            if (nav) {
                state.ttfb = nav.responseStart - nav.requestStart;
            }
        } catch (_) {}

        try {
            const poFcp = new PerformanceObserver((list) => {
                for (const entry of list.getEntries()) {
                    if (entry.name === 'first-contentful-paint') {
                        state.fcp = entry.startTime;
                        poFcp.disconnect();
                    }
                }
            });
            poFcp.observe({ type: 'paint', buffered: true });
        } catch (_) {}

        try {
            const poLcp = new PerformanceObserver((list) => {
                const entries = list.getEntries();
                const last = entries[entries.length - 1];
                if (last) {
                    state.lcp = last.startTime;
                }
            });
            poLcp.observe({ type: 'largest-contentful-paint', buffered: true });
        } catch (_) {}

        try {
            const poCls = new PerformanceObserver((list) => {
                for (const entry of list.getEntries()) {
                    if (!entry.hadRecentInput) {
                        state.cls += entry.value;
                    }
                }
            });
            poCls.observe({ type: 'layout-shift', buffered: true });
        } catch (_) {}

        try {
            const poInp = new PerformanceObserver((list) => {
                for (const entry of list.getEntries()) {
                    if (entry.duration > state.inp) {
                        state.inp = entry.duration;
                    }
                }
            });
            poInp.observe({ type: 'event', buffered: true, durationThreshold: 40 });
        } catch (_) {}

        let flushed = false;
        const flush = () => {
            if (flushed) {
                return;
            }
            flushed = true;

            const metrics = [];
            if (state.ttfb > 0) {
                metrics.push({
                    metric: 'TTFB',
                    value: Math.round(state.ttfb * 100) / 100,
                    rating: state.ttfb <= 800 ? 'good' : state.ttfb <= 1800 ? 'needs-improvement' : 'poor'
                });
            }
            if (state.fcp > 0) {
                metrics.push({
                    metric: 'FCP',
                    value: Math.round(state.fcp * 100) / 100,
                    rating: state.fcp <= 1800 ? 'good' : state.fcp <= 3000 ? 'needs-improvement' : 'poor'
                });
            }
            if (state.lcp > 0) {
                metrics.push({
                    metric: 'LCP',
                    value: Math.round(state.lcp * 100) / 100,
                    rating: state.lcp <= 2500 ? 'good' : state.lcp <= 4000 ? 'needs-improvement' : 'poor'
                });
            }
            if (state.cls > 0) {
                metrics.push({
                    metric: 'CLS',
                    value: Math.round(state.cls * 100) / 100,
                    rating: state.cls <= 0.1 ? 'good' : state.cls <= 0.25 ? 'needs-improvement' : 'poor'
                });
            }
            if (state.inp > 0) {
                metrics.push({
                    metric: 'INP',
                    value: Math.round(state.inp * 100) / 100,
                    rating: state.inp <= 200 ? 'good' : state.inp <= 500 ? 'needs-improvement' : 'poor'
                });
            }

            if (metrics.length === 0) {
                return;
            }

            const fallbackScript = document.querySelector('script[data-endpoint]');
            const endpoint = configuredEndpoint || (fallbackScript && fallbackScript.dataset ? (fallbackScript.dataset.endpoint || '') : '');
            if (!endpoint) {
                return;
            }
            const payload = JSON.stringify({ metrics, path: getPath() });

            if (navigator.sendBeacon) {
                navigator.sendBeacon(endpoint, new Blob([payload], { type: 'application/json' }));
            } else {
                fetch(endpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: payload,
                    keepalive: true
                }).catch(() => {});
            }
        };

        window.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'hidden') {
                flush();
            }
        });
        window.addEventListener('pagehide', flush);
    };

    if (document.prerendering) {
        document.addEventListener('prerenderingchange', run, { once: true });
    } else {
        run();
    }
})();
