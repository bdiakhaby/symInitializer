import { Controller } from '@hotwired/stimulus';

/*
 * Met à jour en direct, avant validation de l'étape, ce qui dépend des choix du formulaire :
 * - le nom du starter (titre, panneau « Vos choix ») selon l'option qui le détermine (ex. frontend) ;
 * - les lignes du panneau « Vos choix » : valeur affichée et visibilité (ex. « Version de React »).
 * Sans JavaScript, la page reste correcte : le serveur affiche les choix enregistrés à chaque étape.
 */
export default class extends Controller {
    static targets = ['name', 'row'];
    static values = { names: Object, nameOption: String };

    connect() {
        this.refresh = this.refresh.bind(this);
        this.element.addEventListener('change', this.refresh);
        this.refresh();
    }

    disconnect() {
        this.element.removeEventListener('change', this.refresh);
    }

    /* Au chargement (sans événement), le serveur a déjà affiché les valeurs : seuls le nom et la visibilité sont recalculés. */
    refresh(event = null) {
        const current = this.currentValues();
        const changed = event?.target?.name?.match(/\[([^\[\]]+)\]$/)?.[1] ?? null;

        if (this.nameOptionValue && current[this.nameOptionValue] in this.namesValue) {
            this.nameTargets.forEach((el) => { el.textContent = this.namesValue[current[this.nameOptionValue]]; });
        }

        this.rowTargets.forEach((row) => {
            const key = row.dataset.option;
            const output = row.querySelector('.v');
            const fromForm = this.formValue(key);
            if (event && fromForm !== null && output) {
                const labels = JSON.parse(row.dataset.labels || '{}');
                output.textContent = labels[fromForm] ?? fromForm;
                // Seule l'option modifiée devient un choix explicite ; les autres gardent leur style « par défaut ».
                if (key === changed) output.classList.remove('pending');
            }
            if (row.dataset.visibleWhen) {
                const expected = JSON.parse(row.dataset.visibleWhen);
                row.hidden = !Object.entries(expected).every(([k, values]) => values.includes(current[k]));
            }
        });
    }

    /* Valeurs connues : celles du panneau (enregistrées ou par défaut), remplacées par celles du formulaire affiché. */
    currentValues() {
        const values = {};
        this.rowTargets.forEach((row) => { values[row.dataset.option] = row.dataset.value; });
        Object.keys(values).forEach((key) => {
            const fromForm = this.formValue(key);
            if (fromForm !== null) values[key] = fromForm;
        });

        return values;
    }

    formValue(key) {
        const field = this.element.querySelector(`form [name$="[${key}]"]:checked, form select[name$="[${key}]"]`);

        return field ? field.value : null;
    }
}
