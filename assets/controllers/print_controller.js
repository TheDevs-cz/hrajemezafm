import { Controller } from '@hotwired/stimulus';

/* Opens the print dialog (parental consent template; „Uložit jako PDF“ is part of the browser dialog). */
export default class extends Controller {
    print() {
        window.print();
    }
}
