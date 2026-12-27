function tpUploadHasAllowedExtension(filename, accept) {
    const dot = filename.lastIndexOf('.');
    return dot !== -1 && accept.split(',').includes(filename.slice(dot).toLowerCase());
}

const tpUploadInputSelector = 'input[type="file"][data-tp-upload-type-error]';

async function tpUploadQuicklistImage(input, file) {
    const form = input.form;
    const data = new FormData();
    data.append('image', file);
    data.append(input.dataset.tpSessionVar, input.dataset.tpSessionId);

    input.disabled = true;
    try {
        const response = await fetch(input.dataset.tpQuicklistUrl, {
            method: 'POST',
            credentials: 'same-origin',
            body: data,
        });
        if (!response.ok) {
            throw new Error('Image upload failed');
        }

        const result = await response.json();
        if ((result.success !== true && result.success !== 'true') || typeof result.data !== 'string' || !result.data) {
            throw new Error('Invalid image upload response');
        }

        const imageUrl = new URL(result.data, document.baseURI);
        const filename = imageUrl.pathname.split('/').pop();
        for (const list of form.querySelectorAll('.tp_quicklist .tp_thumb')) {
            if (Array.from(list.querySelectorAll('img')).some((image) => image.src === imageUrl.href)) {
                continue;
            }

            const image = document.createElement('img');
            image.src = imageUrl.href;
            image.alt = filename;
            image.title = filename;
            list.append(image);
        }
    } catch {
        alert(input.dataset.tpUploadFailed);
    } finally {
        input.value = '';
        input.disabled = false;
    }
}

async function tpUploadArticleIcon(input, file) {
    const form = input.form;
    const data = new FormData();
    data.append('image', file);
    data.append(input.dataset.tpSessionVar, input.dataset.tpSessionId);

    const preventSubmit = (event) => {
        event.preventDefault();
        event.stopImmediatePropagation();
    };
    form.addEventListener('submit', preventSubmit, true);
    input.disabled = true;

    try {
        const response = await fetch(input.dataset.tpArticleIconUrl, {
            method: 'POST',
            credentials: 'same-origin',
            body: data,
        });
        if (!response.ok) {
            throw new Error('Article icon upload failed');
        }
        const {filename, url} = await response.json();
        if (typeof filename !== 'string' || !filename || typeof url !== 'string' || !url) {
            throw new Error('Invalid article icon upload response');
        }

        const select = form.querySelector('#tp_article_illustration');
        if (select) {
            const option = new Option(filename, filename, false, true);
            option.dataset.preview = url;
            select.add(option);
            select.dispatchEvent(new Event('change', {bubbles: true}));
            form.querySelector('.tp_article_icon img').src = url;
        }
    } catch {
        alert(input.dataset.tpUploadFailed);
    } finally {
        input.value = '';
        input.disabled = false;
        form.removeEventListener('submit', preventSubmit, true);
    }
}

document.addEventListener('change', async (event) => {
    const input = event.target;
    if (input.id === 'tp_article_illustration') {
        const selected = input.selectedOptions[0];
        const preview = input.form.querySelector('#tp-illu');
        if (preview && selected && selected.dataset.preview) {
            preview.src = selected.dataset.preview;
        }
        return;
    }
    if (input.hasAttribute('data-tp-upload-icon')) {
        const preview = input.closest('.tp_upload_icon').querySelector('[data-tp-upload-icon-base]');
        preview.src = preview.dataset.tpUploadIconBase + encodeURIComponent(input.value);
    }
    if (input.checked && input.hasAttribute('data-tp-confirm-delete') && !window.confirm(input.dataset.tpConfirmDelete)) {
        input.checked = false;
    }

    if (!input.matches(tpUploadInputSelector) || (input.form && input.form.id === 'tp_dlupload' && !input.dataset.tpQuicklistUrl)) {
        return;
    }

    const file = input.files[0];
    const invalid = file && !tpUploadHasAllowedExtension(file.name, input.accept);
    input.setCustomValidity(invalid ? input.dataset.tpUploadTypeError : '');
    if (invalid) {
        input.reportValidity();
    } else if (file && input.dataset.tpArticleIconUrl) {
        await tpUploadArticleIcon(input, file);
    } else if (file && input.dataset.tpQuicklistUrl) {
        await tpUploadQuicklistImage(input, file);
    } else if (file && input.hasAttribute('data-tp-upload-auto-submit')) {
        const invalidUpload = input.form.querySelector(tpUploadInputSelector + ':invalid');
        if (invalidUpload) {
            invalidUpload.reportValidity();
        } else {
            input.form.submit();
        }
    }
});

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.hasAttribute('data-tp-confirm-delete') && !window.confirm(form.dataset.tpConfirmDelete)) {
        event.preventDefault();
    }
});

document.addEventListener('reset', (event) => {
    event.target.querySelectorAll(tpUploadInputSelector).forEach((input) => input.setCustomValidity(''));
});

function tpUpdateDownloadSource(container) {
    const source = container.querySelector('input[name="tp_dl_source"]:checked');
    for (const group of container.querySelectorAll('[data-tp-upload-source]')) {
        const active = Boolean(source && group.dataset.tpUploadSource === source.value);
        group.hidden = !active;
        for (const control of group.querySelectorAll('input, select')) {
            control.disabled = !active;
            control.required = active && control.hasAttribute('data-tp-upload-required');
        }
    }
}

const tpEditDownload = document.getElementById('edit-up-item');
if (tpEditDownload) {
    const updateEditSource = () => tpUpdateDownloadSource(tpEditDownload);
    tpEditDownload.addEventListener('change', (event) => {
        if (event.target.name === 'tp_dl_source') {
            updateEditSource();
        }
    });
    updateEditSource();
    window.addEventListener('pageshow', updateEditSource);
}

const tpDownloadForm = document.getElementById('tp_dlupload');
if (tpDownloadForm) {
    const filename = tpDownloadForm.querySelector('[data-tp-upload-filename]');
    const url = tpDownloadForm.elements['tp-dlexternalfile'];
    const category = tpDownloadForm.elements['tp-dluploadcat'];
    const attachment = tpDownloadForm.elements.tp_dluploadattach;
    const topic = tpDownloadForm.elements.create_topic;
    const topicDetails = document.getElementById('create_topic_details');

    function updateAttachment() {
        if (!attachment) {
            return;
        }

        for (const option of attachment.options) {
            if (option.dataset.tpUploadCategory) {
                option.hidden = option.disabled = option.dataset.tpUploadCategory !== category.value;
            }
        }
        if (attachment.selectedOptions[0] && attachment.selectedOptions[0].disabled) {
            attachment.value = '0';
        }
    }

    function updateTopic() {
        if (!topic) {
            return;
        }

        topicDetails.hidden = !topic.checked;
        for (const field of topicDetails.querySelectorAll('input, select, textarea')) {
            field.disabled = !topic.checked;
        }

        if (topic.checked) {
            const textarea = tpDownloadForm.elements.create_topic_body;
            const editor = textarea && window.sceditor && window.sceditor.instance(textarea);
            if (editor) {
                editor.width('100%');
            }
        }
    }

    function setFieldError(input, message) {
        const descriptions = (input.getAttribute('aria-describedby') || '').split(' ');
        const error = document.getElementById(descriptions.find((id) => id.startsWith('tp-upload-error-')));
        if (error) {
            error.textContent = message;
            error.hidden = !message;
        }
        if (message) {
            input.setAttribute('aria-invalid', 'true');
        } else {
            input.removeAttribute('aria-invalid');
        }
    }

    tpDownloadForm.addEventListener('change', (event) => {
        const input = event.target;
        if (input.name === 'tp_dl_source') {
            tpUpdateDownloadSource(tpDownloadForm);
        } else if (input === category) {
            updateAttachment();
            setFieldError(input, '');
        } else if (input === topic) {
            updateTopic();
        } else if (input.matches(tpUploadInputSelector)) {
            const file = input.files[0];
            const invalidType = file && !tpUploadHasAllowedExtension(file.name, input.accept);
            const tooLarge = file && input.dataset.tpUploadMaxBytes && file.size > Number(input.dataset.tpUploadMaxBytes);
            let message = '';
            if (invalidType) {
                message = input.dataset.tpUploadTypeError;
            } else if (tooLarge) {
                message = input.dataset.tpUploadSizeError;
            }
            input.setCustomValidity(message);
            setFieldError(input, message);
            if (filename && input.id === 'tp-dluploadfile') {
                filename.textContent = file ? file.name : '';
            }
        }
    });

    tpDownloadForm.addEventListener('input', (event) => {
        const input = event.target;
        if (input === url) {
            const problem = input.value && !/^https?:\/\//i.test(input.value.trim());
            input.setCustomValidity(problem ? input.dataset.tpUploadUrlError : '');
            setFieldError(input, problem ? input.dataset.tpUploadUrlError : '');
        } else if (input.id === 'tp-dluploadtitle') {
            setFieldError(input, '');
        }
    });

    tpDownloadForm.addEventListener('invalid', (event) => {
        const field = event.target;
        const section = field.closest('details.tp_form_section');
        if (section) {
            section.open = true;
        }
        setFieldError(field, field.validationMessage);
    }, true);

    function restoreControls() {
        tpUpdateDownloadSource(tpDownloadForm);
        updateAttachment();
        updateTopic();
    }

    restoreControls();
    window.addEventListener('pageshow', restoreControls);
    const errors = document.getElementById('tp-upload-errors');
    if (errors) {
        errors.focus();
    }
}
