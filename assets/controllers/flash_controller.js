import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static values = {
        duration: { type: Number, default: 5000 }
    };

    connect() {
        this.timeout = setTimeout(
            () => this.dismiss(),
            this.durationValue
        );
    }

    disconnect() {
        clearTimeout(this.timeout);
    }

    dismiss() {
        clearTimeout(this.timeout);

        this.element.classList.add('opacity-0', 'translate-x-8');

        setTimeout(() => {
            this.element.remove();
        }, 300);
    }
}
