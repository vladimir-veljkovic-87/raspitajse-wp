jQuery(function ($) {
    const labels = rsJobLabels;
    for (const application of document.querySelectorAll('.job-apply-internal-form')) {
        const file = application.querySelector('.cv_file');
        application.querySelector('textarea')?.setAttribute('aria-label',labels.message);
        if (!file) continue;
        file.setAttribute('aria-label',labels.file);
        const error = document.createElement('p');
        error.setAttribute('role','alert');
        error.className = 'text-danger';
        file.closest('.upload-file-btn-wrapper').after(error);
        file.addEventListener('change', () => {
            const selected = file.files[0];
            const options = window.wp_job_board_pro_opts;
            if (!selected || !options) return;
            const message = selected.size > Number(options.cv_file_size_allow) ? options.cv_file_size_error :
                options.cv_file_types.indexOf(selected.type) < 0 ? options.cv_file_types_error : '';
            error.textContent = message;
            if (message) file.value = '';
        });
    }
});
