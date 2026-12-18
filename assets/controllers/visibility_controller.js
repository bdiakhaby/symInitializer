import { Controller } from '@hotwired/stimulus';

/*
 * Affiche une ligne de formulaire seulement si sa condition est vraie.
 * <fieldset data-visible-when='{"frontend":["react"]}'> : visible si le choix « frontend » vaut « react ».
 * Sans JavaScript, toutes les lignes restent visibles ; le serveur ignore de toute façon une option non applicable.
 */
export default class extends Controller {
    connect() {
        this.refresh = this.refresh.bind(this);
        this.element.addEventListener('change', this.refresh);
        this.refresh();
    }

    disconnect() {
        this.element.removeEventListener('change', this.refresh);
    }

    refresh() {
        this.element.querySelectorAll('[data-visible-when]').forEach((row) => {
            const expected = JSON.parse(row.dataset.visibleWhen);
            row.hidden = !Object.entries(expected).every(([key, values]) => values.includes(this.valueOf(key)));
        });
    }

    valueOf(key) {
        const field = this.element.querySelector(`[name$="[${key}]"]:checked, select[name$="[${key}]"]`);
        return field ? field.value : null;
    }
}
