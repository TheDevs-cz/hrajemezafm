import { Controller } from '@hotwired/stimulus';

/*
 * On a phone the admin tabs scroll sideways. Brings the current tab into the middle of the tab bar. Only the bar
 * scrolls, never the page, so the jump to a #fragment after saving a result stays untouched.
 */
/* stimulusFetch: 'lazy' */
export default class extends Controller {
    connect() {
        const current = this.element.querySelector('[aria-current]');
        if (!current || this.element.scrollWidth <= this.element.clientWidth) {
            return;
        }
        this.element.scrollLeft = current.offsetLeft - (this.element.clientWidth - current.offsetWidth) / 2;
    }
}
