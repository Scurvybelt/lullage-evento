import Alpine from 'alpinejs';

window.Alpine = Alpine;

/** Formulario público: vista previa del ticket, validación en el cliente y estado de carga. */
Alpine.data('ticketForm', (opts = {}) => ({
    preview: null,
    fileError: '',
    fileName: '',
    sending: false,
    maxMb: opts.maxMb ?? 10,
    allowed: ['image/jpeg', 'image/png', 'image/webp'],

    pick(event) {
        const file = event.target.files[0];
        this.fileError = '';
        this.preview = null;
        this.fileName = '';
        if (!file) return;
        if (!this.allowed.includes(file.type)) {
            this.fileError = 'El archivo debe ser una imagen JPG, PNG o WEBP.';
            event.target.value = '';
            return;
        }
        if (file.size > this.maxMb * 1024 * 1024) {
            this.fileError = `La imagen pesa más de ${this.maxMb} MB. Toma la foto con menor resolución.`;
            event.target.value = '';
            return;
        }
        this.fileName = file.name;
        this.preview = URL.createObjectURL(file);
    },

    submit(event) {
        const form = event.target;
        if (!form.checkValidity()) {
            event.preventDefault();
            form.reportValidity();
            return;
        }
        if (this.sending) {
            event.preventDefault();
            return;
        }
        this.sending = true;
    },
}));

/** Visor con zoom para el administrador. */
Alpine.data('zoomViewer', () => ({
    open: false,
    zoom: 1,
    step(delta) {
        this.zoom = Math.min(4, Math.max(0.5, +(this.zoom + delta).toFixed(2)));
    },
}));

/** Editor de clases dentro del formulario de eventos. */
Alpine.data('classEditor', (initial = []) => ({
    rows: initial.length ? initial : [{ id: null, name: '', schedule: '', capacity: 10, description: '' }],
    add() {
        this.rows.push({ id: null, name: '', schedule: '', capacity: 10, description: '' });
    },
    remove(i) {
        this.rows.splice(i, 1);
    },
}));

/** Botón que copia un texto al portapapeles. */
Alpine.data('copyButton', (text) => ({
    done: false,
    async copy() {
        try {
            await navigator.clipboard.writeText(text);
            this.done = true;
            setTimeout(() => (this.done = false), 2000);
        } catch (e) {
            window.prompt('Copia la liga:', text);
        }
    },
}));

Alpine.start();
