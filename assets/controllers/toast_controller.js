import { Controller } from '@hotwired/stimulus';

/*
 * Notification éphémère : fermeture manuelle ou automatique (sauf erreurs, qui restent affichées).
 * Usage : <div data-controller="toast" data-toast-timeout-value="6000">… <button data-action="toast#close">
 */
export default class extends Controller {
    static values = { timeout: { type: Number, default: 6000 } };

    connect() {
        if (this.timeoutValue > 0) {
            this.timer = setTimeout(() => this.close(), this.timeoutValue);
        }
    }

    disconnect() {
        clearTimeout(this.timer);
    }

    close() {
        this.element.classList.add('is-leaving');
        this.element.addEventListener('animationend', () => this.element.remove(), { once: true });
    }
}
