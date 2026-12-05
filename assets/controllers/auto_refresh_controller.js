import { Controller } from '@hotwired/stimulus';

/*
 * Reloads the live <turbo-frame>s (teams, group tables, brackets, group page) every 20 s ± 3 s.
 * Each frame names its URL in data-refresh-src (not `src`, which would load it right away). The frames use
 * refresh="morph", so a reload keeps focus and scroll. Paused while the tab is hidden; on return the frames
 * reload at once when the last reload is older than the interval.
 */
export default class extends Controller {
    static targets = ['frame'];

    static values = {
        interval: { type: Number, default: 20000 },
        jitter: { type: Number, default: 3000 },
    };

    connect() {
        this.lastRefresh = Date.now();
        this.onVisibilityChange = this.visibilityChanged.bind(this);
        this.onFrameMissing = this.frameMissing.bind(this);
        document.addEventListener('visibilitychange', this.onVisibilityChange);
        this.element.addEventListener('turbo:frame-missing', this.onFrameMissing);
        this.schedule();
    }

    disconnect() {
        clearTimeout(this.timer);
        document.removeEventListener('visibilitychange', this.onVisibilityChange);
        this.element.removeEventListener('turbo:frame-missing', this.onFrameMissing);
    }

    schedule() {
        clearTimeout(this.timer);
        if (document.hidden) {
            return;
        }
        const delay = this.intervalValue + (Math.random() * 2 - 1) * this.jitterValue;
        this.timer = setTimeout(() => this.refresh(), delay);
    }

    refresh() {
        if (document.hidden) {
            return;
        }
        this.lastRefresh = Date.now();
        this.frameTargets.forEach((frame) => {
            const url = frame.dataset.refreshSrc;
            if (!url) {
                return;
            }
            if (frame.getAttribute('src')) {
                frame.reload();
            } else {
                frame.src = url;
            }
        });
        this.schedule();
    }

    visibilityChanged() {
        if (document.hidden) {
            clearTimeout(this.timer);
        } else if (Date.now() - this.lastRefresh >= this.intervalValue) {
            this.refresh();
        } else {
            this.schedule();
        }
    }

    // An error page without the frame must not replace the live content with Turbo's "Content missing".
    frameMissing(event) {
        if (this.frameTargets.includes(event.target)) {
            event.preventDefault();
        }
    }
}
