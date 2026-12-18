import { Controller } from '@hotwired/stimulus';

/*
 * Recharge le <turbo-frame> parent à intervalle régulier tant que la génération est active.
 * Le contrôleur est placé dans le cadre : il est recréé à chaque réponse et lit donc l'état à jour.
 * Usage : <turbo-frame id="…"><div data-controller="poll" data-poll-url-value="…" data-poll-active-value="true">
 */
export default class extends Controller {
    static values = { url: String, active: Boolean, interval: { type: Number, default: 2000 } };

    connect() {
        if (!this.activeValue) {
            return;
        }
        this.timer = setTimeout(() => {
            const frame = this.element.closest('turbo-frame');
            const url = new URL(this.urlValue, window.location.href).href;
            if (frame.src === url) {
                frame.reload();
            } else {
                frame.src = url;
            }
        }, this.intervalValue);
    }

    disconnect() {
        clearTimeout(this.timer);
    }
}
