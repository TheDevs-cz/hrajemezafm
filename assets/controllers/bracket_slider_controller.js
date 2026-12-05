import { Controller } from '@hotwired/stimulus';

const ROUNDS = ['Čtvrtfinále', 'Semifinále', 'Finále'];
const SWIPE_DISTANCE = 40;

/*
 * Bracket section: main / losers switch and the mobile round slider (arrows, swipe, dots).
 * The state is kept on this element (data-active, data-round, --ri), which sits outside the auto-refreshed
 * <turbo-frame id="bracket">, so CSS applies it to the reloaded frame content without any re-render.
 */
export default class extends Controller {
    static targets = ['typeButton', 'prev', 'next', 'roundName'];

    connect() {
        this.round = Number(this.element.dataset.round || 0);
        this.render();
    }

    selectType(event) {
        const type = event.currentTarget.dataset.type;
        this.element.dataset.active = type;
        this.typeButtonTargets.forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.type === type));
        });
        this.round = 0;
        this.render();
    }

    prev() {
        this.go(this.round - 1);
    }

    next() {
        this.go(this.round + 1);
    }

    touchStart(event) {
        this.startX = event.touches && event.touches[0] ? event.touches[0].clientX : null;
    }

    touchEnd(event) {
        const touch = event.changedTouches && event.changedTouches[0];
        if (this.startX == null || !touch) {
            return;
        }
        const dx = touch.clientX - this.startX;
        this.startX = null;
        if (Math.abs(dx) < SWIPE_DISTANCE) {
            return;
        }
        this.go(dx < 0 ? this.round + 1 : this.round - 1);
    }

    go(round) {
        this.round = Math.max(0, Math.min(ROUNDS.length - 1, round));
        this.render();
    }

    render() {
        this.element.dataset.round = String(this.round);
        this.element.style.setProperty('--ri', String(this.round));
        this.roundNameTarget.textContent = ROUNDS[this.round];
        this.prevTarget.setAttribute('aria-disabled', String(this.round === 0));
        this.nextTarget.setAttribute('aria-disabled', String(this.round === ROUNDS.length - 1));
    }
}
