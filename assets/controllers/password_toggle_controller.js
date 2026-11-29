import { Controller } from '@hotwired/stimulus';

/*
* The following line makes this controller "lazy": it won't be downloaded until needed
* See https://symfony.com/bundles/StimulusBundle/current/index.html#lazy-stimulus-controllers
*/

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ['input', 'button']

    toggle() {
        const type = this.inputTarget.type === 'password' ? 'text' : 'password';
        this.inputTarget.type = type;
        this.buttonTarget.textContent = type === 'password' ? 'Pokaż' : 'Ukryj';
    }
}
