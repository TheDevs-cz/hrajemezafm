import { Controller } from '@hotwired/stimulus';

/* Admin flash bar „Zavřít“: removes the bar. Without JS the button is a link that reloads the page without it. */
/* stimulusFetch: 'lazy' */
export default class extends Controller {
    close(event) {
        event.preventDefault();
        this.element.remove();
    }
}
