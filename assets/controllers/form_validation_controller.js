import { Controller } from '@hotwired/stimulus';

/*
 * Champs obligatoires : message d'erreur visible sous le champ, avant l'envoi.
 *
 * Les formulaires sont en « novalidate » : l'infobulle native du navigateur disparaît en une seconde et
 * passe inaperçue. Ce contrôleur (posé sur <body>) affiche à la place le même message que le serveur,
 * dans le design system, et place le focus sur le premier champ en erreur. Le serveur revalide toujours
 * (contraintes Symfony, réponse 422) : ce contrôle n'est qu'un confort.
 */
const MESSAGE = 'Ce champ est obligatoire.';

export default class extends Controller {
    connect() {
        this.element.querySelectorAll('form').forEach((form) => { form.noValidate = true; });
        // Formulaire réaffiché par le serveur avec des erreurs (422) : focus sur le premier champ en erreur.
        this.element.querySelector('[aria-invalid="true"]')?.focus();
    }

    check(event) {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || event.submitter?.formNoValidate) {
            return;
        }
        const missing = [];
        const seen = new Set();
        form.querySelectorAll('input[required], select[required], textarea[required]').forEach((input) => {
            if (input.disabled || input.closest('[hidden]') || seen.has(input.name)) {
                return;
            }
            seen.add(input.name);
            const empty = input.type === 'radio'
                ? !form.querySelector(`input[type="radio"][name="${CSS.escape(input.name)}"]:checked`)
                : input.type === 'checkbox' ? !input.checked : input.value.trim() === '';
            this.mark(input, empty);
            if (empty) {
                missing.push(input);
            }
        });
        if (missing.length > 0) {
            event.preventDefault();
            event.stopImmediatePropagation();
            missing[0].focus();
        }
    }

    mark(input, empty) {
        const row = input.closest('.field') ?? input.parentElement;
        const id = `${input.id || input.name}_required_error`;
        row.querySelector(`#${CSS.escape(id)}`)?.remove();
        const group = input.type === 'radio' ? row.querySelectorAll(`input[name="${CSS.escape(input.name)}"]`) : [input];
        group.forEach((el) => {
            const described = (el.getAttribute('aria-describedby') ?? '').split(' ').filter((t) => t && t !== id);
            if (empty) {
                described.push(id);
                el.setAttribute('aria-invalid', 'true');
            } else if (!row.querySelector('.field-errors')) {
                el.removeAttribute('aria-invalid');
            }
            described.length ? el.setAttribute('aria-describedby', described.join(' ')) : el.removeAttribute('aria-describedby');
        });
        row.classList.toggle('has-error', empty || !!row.querySelector('.field-errors'));
        if (!empty) {
            return;
        }
        const list = document.createElement('ul');
        list.className = 'field-errors';
        list.id = id;
        list.setAttribute('role', 'alert');
        const item = document.createElement('li');
        item.textContent = MESSAGE;
        list.append(item);
        row.append(list);
        const clear = () => { this.mark(input, false); };
        group.forEach((el) => el.addEventListener(input.type === 'radio' || input.type === 'checkbox' ? 'change' : 'input', clear, { once: true }));
    }
}
