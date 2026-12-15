import { Controller } from '@hotwired/stimulus';
import { Chart, registerables } from 'chart.js';
import 'chartjs-adapter-date-fns';
Chart.register(...registerables);

export default class extends Controller {
    static targets = ['from', 'to', 'image'];
    static values = { data: Array, unit: String };

    makeImage() {
        const from = this.fromTarget.value;
        const to = this.toTarget.value;
        const data = this.dataValue.filter(point => point.x >= from && point.x <= to);

        const canvas = document.createElement('canvas');
        canvas.width = 800;
        canvas.height = 400;

        const chart = new Chart(canvas, {
            type: 'line',
            data: {
                datasets: [{ data: data, borderColor: '#ff8c2b', backgroundColor: '#ff8c2b' }]
            },
            options: {
                responsive: false,
                animation: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { type: 'time', time: { unit: 'day', displayFormats: { day: 'dd.MM.yyyy' } }, title: { display: true, text: 'Data' } },
                    y: { title: { display: true, text: this.unitValue } }
                }
            }
        });

        this.imageTarget.value = chart.toBase64Image();
        chart.destroy();
    }
}
