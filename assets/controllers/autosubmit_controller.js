import { Controller } from '@hotwired/stimulus';

/*
 * Submits the form when a filter changes, and after a short pause in typing for the text fields.
 */
export default class extends Controller {
    submit() {
        this.element.requestSubmit();
    }

    debouncedSubmit() {
        clearTimeout(this.timeout);
        this.timeout = setTimeout(() => this.submit(), 300);
    }

    disconnect() {
        clearTimeout(this.timeout);
    }
}
