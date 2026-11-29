/**
 * Sorani OCR web demo: pick, drop or paste an image, then POST it to /demo/ocr.
 */
const form = document.getElementById('ocr-form');
const fileInput = document.getElementById('file');
const dropzone = document.getElementById('dropzone');
const preview = document.getElementById('preview');
const hint = document.getElementById('dropzone-hint');
const fileName = document.getElementById('file-name');
const runButton = document.getElementById('run');
const runLabel = document.getElementById('run-label');
const spinner = document.getElementById('spinner');
const errorBox = document.getElementById('error');
const resultSection = document.getElementById('result-section');
const resultBox = document.getElementById('result');
const durationLabel = document.getElementById('duration');
const modelVersionLabel = document.getElementById('model-version');

const maxBytes = Number(form.dataset.maxKb) * 1024;
const acceptedTypes = ['image/png', 'image/jpeg', 'image/webp', 'image/tiff', 'image/bmp'];

let selectedFile = null;
let previewUrl = null;

function showError(message) {
    errorBox.textContent = message;
    errorBox.classList.toggle('hidden', !message);
}

function selectFile(file) {
    showError('');

    if (!file) {
        return;
    }

    if (!acceptedTypes.includes(file.type)) {
        showError('Please choose a PNG, JPG, WebP, TIFF or BMP image.');
        return;
    }

    if (file.size > maxBytes) {
        showError(`The image is too large. The limit is ${Math.round(maxBytes / 1024 / 1024)} MB.`);
        return;
    }

    selectedFile = file;

    if (previewUrl) {
        URL.revokeObjectURL(previewUrl);
    }

    previewUrl = URL.createObjectURL(file);
    preview.src = previewUrl;
    preview.classList.remove('hidden');
    hint.classList.add('hidden');
    fileName.textContent = file.name || 'Pasted image';
    fileName.classList.remove('hidden');
    runButton.disabled = false;
}

function setLoading(loading) {
    runButton.disabled = loading || !selectedFile;
    spinner.classList.toggle('hidden', !loading);
    runLabel.textContent = loading ? 'Recognizing…' : 'Run OCR';
    form.setAttribute('aria-busy', String(loading));
}

function firstErrorMessage(body, status) {
    const error = body?.error;

    if (error?.details) {
        const first = Object.values(error.details).flat()[0];

        if (first) {
            return first;
        }
    }

    if (error?.message) {
        return error.message;
    }

    return status === 429 ? 'Too many requests. Please wait a minute.' : 'Something went wrong. Please try again.';
}

fileInput.addEventListener('change', () => selectFile(fileInput.files[0]));

dropzone.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        fileInput.click();
    }
});

['dragenter', 'dragover'].forEach((type) => dropzone.addEventListener(type, (event) => {
    event.preventDefault();
    dropzone.dataset.dragging = '';
}));

['dragleave', 'drop'].forEach((type) => dropzone.addEventListener(type, (event) => {
    event.preventDefault();
    delete dropzone.dataset.dragging;
}));

dropzone.addEventListener('drop', (event) => selectFile(event.dataTransfer.files[0]));

document.addEventListener('paste', (event) => {
    if (event.target === resultBox) {
        return;
    }

    const item = [...event.clipboardData.items].find((entry) => entry.kind === 'file' && entry.type.startsWith('image/'));

    if (item) {
        event.preventDefault();
        selectFile(item.getAsFile());
    }
});

form.addEventListener('submit', async (event) => {
    event.preventDefault();

    if (!selectedFile) {
        return;
    }

    const data = new FormData();
    data.append('file', selectedFile, selectedFile.name || 'pasted.png');
    data.append('mode', form.elements.mode.value);

    showError('');
    setLoading(true);

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: data,
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
        });

        const body = await response.json().catch(() => null);

        if (!response.ok) {
            showError(firstErrorMessage(body, response.status));
            return;
        }

        resultBox.value = body.data.text;
        durationLabel.textContent = `${(body.data.duration_ms / 1000).toFixed(2)} s`;
        modelVersionLabel.textContent = body.data.model_version;
        resultSection.classList.remove('hidden');
        resultBox.focus();
    } catch {
        showError('Could not reach the server. Please try again.');
    } finally {
        setLoading(false);
    }
});

document.getElementById('copy').addEventListener('click', async (event) => {
    await navigator.clipboard.writeText(resultBox.value);
    event.target.textContent = 'Copied';
    setTimeout(() => (event.target.textContent = 'Copy'), 1500);
});

document.getElementById('download').addEventListener('click', () => {
    const url = URL.createObjectURL(new Blob([resultBox.value], { type: 'text/plain;charset=utf-8' }));
    const link = Object.assign(document.createElement('a'), { href: url, download: 'ocr-result.txt' });
    link.click();
    URL.revokeObjectURL(url);
});
