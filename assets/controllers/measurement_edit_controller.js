import { Controller } from '@hotwired/stimulus';

/*
* The following line makes this controller "lazy": it won't be downloaded until needed
* See https://symfony.com/bundles/StimulusBundle/current/index.html#lazy-stimulus-controllers
*/

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ['display', 'form', 'editButton', 'saveButton', 'cancelButton', 'deleteButton'];

    toggle() {
        this.displayTarget.classList.add('d-none');
        this.formTarget.classList.remove('d-none');
        this.editButtonTarget.classList.add('d-none');
        this.saveButtonTarget.classList.remove('d-none');
        this.cancelButtonTarget.classList.remove('d-none');
        this.deleteButtonTarget.classList.add('d-none');
    }

    save() {
        this.formTarget.querySelector('form').submit();
    }

    cancel() {
        this.displayTarget.classList.remove('d-none');
        this.formTarget.classList.add('d-none');
        this.editButtonTarget.classList.remove('d-none');
        this.saveButtonTarget.classList.add('d-none');
        this.cancelButtonTarget.classList.add('d-none');
        this.deleteButtonTarget.classList.remove('d-none');
    }
}
