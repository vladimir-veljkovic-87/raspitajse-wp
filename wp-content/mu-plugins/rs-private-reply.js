// WP Private Message builds FormData and clears only the text. Avoid resending the last attachment.
document.addEventListener('formdata', event => {
    if (event.target.matches('form[data-rs-private]')) {
        event.target.elements.namedItem('document').value = '';
    }
}, true);
