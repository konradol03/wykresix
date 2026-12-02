import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['banner'];
    connect() {
        const consent = localStorage.getItem('cookieConsent');
        this.bannerTarget.hidden =
            consent === 'accepted' || consent === 'rejected';
    }
    accept() {
        localStorage.setItem('cookieConsent', 'accepted');
        this.bannerTarget.hidden = true;
    }
    reject() {
        localStorage.setItem('cookieConsent', 'rejected');
        this.bannerTarget.hidden = true;
    }
    show() {
        this.bannerTarget.hidden = false;
    }
}
