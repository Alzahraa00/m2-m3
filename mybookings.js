'use strict';
const search = document.getElementById('booking-search');
if (search) {
    const rows = Array.from(document.querySelectorAll('.booking-row'));
    const count = document.getElementById('booking-count');
    const empty = document.getElementById('empty-bookings');
    search.addEventListener('input', () => {
        const query = search.value.trim().toLowerCase();
        let visible = 0;
        rows.forEach(row => {
            const searchable = Array.from(row.cells).slice(0, 6).map(cell => cell.textContent).join(' ').toLowerCase();
            row.hidden = !searchable.includes(query);
            if (!row.hidden) visible++;
        });
        count.textContent = `${visible} booking(s)`;
        empty.hidden = visible !== 0;
    });
}
document.querySelectorAll('.cancel-delete').forEach(button => {
    button.addEventListener('click', () => {
        button.closest('details').open = false;
    });
});
const form = document.getElementById('edit-form');
if (form) {
    const date = form.elements.booking_date;
    const start = form.elements.start_time;
    const end = form.elements.end_time;
    const error = document.getElementById('form-error');
    const preview = document.getElementById('duration-preview');
    form.noValidate = true;
    function minutes(value) {
        const parts = value.split(':').map(Number);
        return parts[0] * 60 + parts[1];
    }
    function duration() { return minutes(end.value) - minutes(start.value); }
    function refreshPreview() {
        const value = duration();
        preview.textContent = start.value && end.value && value > 0 ? `Duration: ${Math.floor(value / 60)} h ${value % 60} min` : '';
    }
    [date, start, end].forEach(field => field.addEventListener('change', refreshPreview));
    refreshPreview();
    form.addEventListener('submit', event => {
        let message = '';
        if (!date.value || !date.validity.valid || date.value < date.min) message = 'Choose a valid date, today or later.';
        else if (!start.value || !end.value || !start.validity.valid || !end.validity.valid || duration() < 60 || duration() > 360) message = 'Select a duration between 1 and 6 hours on the same day.';
        error.textContent = message;
        error.hidden = !message;
        if (message) event.preventDefault();
    });
}
