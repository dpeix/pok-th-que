import { Controller } from '@hotwired/stimulus';

/*
 * Collapses the side menu. A cookie keeps the state, so that the server renders the next pages
 * with the same state and the menu does not flash open after each Turbo navigation.
 */
export default class extends Controller {
    static targets = ['toggle'];
    static classes = ['collapsed'];

    toggle() {
        const collapsed = this.element.classList.toggle(this.collapsedClass);
        this.toggleTarget.setAttribute('aria-expanded', String(!collapsed));
        document.cookie = collapsed
            ? 'menu=collapsed; path=/; max-age=31536000; SameSite=Lax'
            : 'menu=; path=/; max-age=0; SameSite=Lax';
    }
}
