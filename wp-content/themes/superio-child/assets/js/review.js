document.addEventListener('click', event => {
    const button = event.target.closest('.rs-review-open');
    if (!button) return;
    const dialog = button.nextElementSibling;
    dialog.addEventListener('close', () => button.focus(), {once:true});
    dialog.showModal();
});
document.addEventListener('change', event => {
    const file = event.target;
    if (!file.matches('form.reply-message-form[data-rs-private] input[type=file]')) return;
    const output = file.form.querySelector('[role=alert]');
    if (!output) return;
    const invalid = file.files.length && !/\.(pdf|docx?)$/i.test(file.files[0].name);
    output.textContent = invalid ? rsReviewLabels.file : '';
    if (invalid) file.value = '';
});
