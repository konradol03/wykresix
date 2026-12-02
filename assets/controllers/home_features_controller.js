import { Controller } from '@hotwired/stimulus';
export default class extends Controller {
    static targets = ['dialog', 'title', 'description'];
    open(event) {
        this.titleTarget.textContent = event.params.title;
        this.descriptionTarget.textContent = event.params.description;
        this.dialogTarget.showModal();
    }
    close() {
        this.dialogTarget.close();
    }
}
