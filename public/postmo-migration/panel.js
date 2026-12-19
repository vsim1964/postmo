'use strict';
document.querySelectorAll('.choose').forEach(button => button.addEventListener('click', () => {
    const field = document.getElementById(button.dataset.field);
    if (field) { field.value = button.dataset.url; field.focus(); }
}));
