import { Controller } from '@hotwired/stimulus';

/*
 * Mobile menu of the landing header: the hamburger toggles the dropdown (aria-expanded + hidden).
 * Anchor items, Escape and a click outside close it.
 */
export default class extends Controller {
    static targets = ['button', 'panel'];

    toggle() {
        if (this.isOpen) {
            this.close();
        } else {
            this.panelTarget.hidden = false;
            this.buttonTarget.setAttribute('aria-expanded', 'true');
        }
    }

    close(event) {
        if (!this.isOpen) {
            return;
        }
        this.panelTarget.hidden = true;
        this.buttonTarget.setAttribute('aria-expanded', 'false');
        if (event && event.type === 'keydown') {
            this.buttonTarget.focus();
        }
    }

    closeOutside(event) {
        if (this.isOpen && !this.element.contains(event.target)) {
            this.close();
        }
    }

    get isOpen() {
        return !this.panelTarget.hidden;
    }
}
