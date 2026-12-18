import { Controller } from '@hotwired/stimulus';

/* Copie le texte d'un élément dans le presse-papiers. */
export default class extends Controller {
    static targets = ['source', 'label'];

    async copy() {
        try {
            await navigator.clipboard.writeText(this.sourceTarget.textContent.trim());
            const previous = this.labelTarget.textContent;
            this.labelTarget.textContent = 'Copié';
            setTimeout(() => { this.labelTarget.textContent = previous; }, 1500);
        } catch {
            // Presse-papiers indisponible (contexte non sécurisé) : le texte reste sélectionnable.
        }
    }
}
