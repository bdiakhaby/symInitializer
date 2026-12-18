import { Controller } from '@hotwired/stimulus';

/* Menu de navigation repliable sur mobile. */
export default class extends Controller {
    static targets = ['button'];

    toggle() {
        const open = this.element.classList.toggle('is-open');
        this.buttonTarget.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
}
