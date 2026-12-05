import { Controller } from '@hotwired/stimulus';

// Signed parameters that carry the registration success text (see RegistrationController).
const SUCCESS_PARAMETERS = ['potvrzeni', '_hash', '_expiration'];

/*
 * Removes a message box (registration success „Zavřít“). The success box also drops its signed parameters from
 * the address bar, so a reload or a shared link does not show it again.
 */
export default class extends Controller {
    connect() {
        const url = new URL(window.location.href);
        if (!SUCCESS_PARAMETERS.some((name) => url.searchParams.has(name))) {
            return;
        }
        SUCCESS_PARAMETERS.forEach((name) => url.searchParams.delete(name));
        window.history.replaceState(window.history.state, '', url);
    }

    close() {
        this.element.remove();
    }
}
