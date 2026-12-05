import { Controller } from '@hotwired/stimulus';

/* Shows the chosen logo before upload in the <img> with the id given by `imageId`. */
/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static values = { imageId: String };

    show() {
        const image = document.getElementById(this.imageIdValue);
        const file = this.element.files && this.element.files[0];
        if (!image) {
            return;
        }
        if (this.objectUrl) {
            URL.revokeObjectURL(this.objectUrl);
            this.objectUrl = null;
        }
        if (!file || !file.type.startsWith('image/')) {
            return;
        }
        this.objectUrl = URL.createObjectURL(file);
        image.src = this.objectUrl;
        image.hidden = false;
    }

    disconnect() {
        if (this.objectUrl) {
            URL.revokeObjectURL(this.objectUrl);
        }
    }
}
