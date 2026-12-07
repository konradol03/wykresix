import { Controller } from '@hotwired/stimulus';
import { Chart, registerables } from 'chart.js';
import 'chartjs-adapter-date-fns';
import zoomPlugin from 'chartjs-plugin-zoom';
Chart.register(...registerables, zoomPlugin);
export default class extends Controller {
    static targets = ['canvas'];
    static values = {
        data: Array,
        name: String,
        unit: String,
        preview: {
            type: Boolean,
            default: false
        }
    };

    connect() {
        const values = this.dataValue.map(point => point.y);
        const minY = values.length ? Math.min(...values) : 0;
        const maxY = values.length ? Math.max(...values) : 1;
        const padding = (maxY - minY) * 0.1 || 1;
        this.chart = new Chart(this.canvasTarget, {
            type: 'line',
            data: {
                datasets: [{
                    label: this.nameValue,
                    data: this.dataValue,
                    borderColor: '#ff8c2b',
                    backgroundColor: '#ff8c2b',
                    borderJoinStyle: 'round',
                    borderCapStyle: 'round',
                    pointRadius: this.previewValue ? 2 : 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: this.previewValue ? false :{
                        callbacks: {
                            label: (context) => {
                                return `${context.formattedValue} ${this.unitValue}`;
                            }
                        }
                    },
                    zoom:this.previewValue ? false : {
                        pan: {
                            enabled: true,
                            mode: 'x',
                            threshold: 0
                        },
                        zoom: {
                            wheel: {
                                enabled: true
                            },
                            pinch: {
                                enabled: true
                            },
                            mode: 'x'
                        },
                        limits: {
                            x: {
                                min: 'original',
                                max: 'original',
                                minRange: 24 * 60 * 60 * 1000
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        display: !this.previewValue,
                        type: 'time',
                        bounds: 'data',
                        offset: false,
                        time: {
                            unit: 'day',
                            round: false,
                            tooltipFormat: 'dd.MM.yyyy',
                            displayFormats: {
                                day: 'dd.MM.yyyy'
                            }
                        },
                        ticks: {
                            source: 'auto'
                        },
                        title: {
                            display: true,
                            text: 'Data'
                        }
                    },
                    y: {
                        display: !this.previewValue,
                        min: minY - padding,
                        max: maxY + padding,
                        title: {
                            display: true,
                            text: this.unitValue
                        }
                    }
                }
            }
        });
    }
    disconnect() {
        this.chart?.destroy();
    }
    zoomIn() {
        this.chart?.zoom({ x: 1.2 });
    }
    zoomOut() {
        this.chart?.zoom({ x: 0.8 });
    }
    panLeft() {
        const distance = this.chart.chartArea.width * 0.05;
        this.chart.pan({ x: distance }, undefined, 'default');
    }

    panRight() {
        const distance = this.chart.chartArea.width * 0.05;
        this.chart.pan({ x: -distance }, undefined, 'default');
    }
}
