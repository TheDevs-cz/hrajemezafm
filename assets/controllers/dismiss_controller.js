import { Controller } from '@hotwired/stimulus';

/* Removes a message box (registration success „Zavřít“). */
export default class extends Controller {
    close() {
        this.element.remove();
    }
}
