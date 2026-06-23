// report_file_preview.js
document.addEventListener('DOMContentLoaded', function () {
  const fileInput = document.querySelector('input[type="file"][name="attachments[]"]');
  if (!fileInput) return;

  const fileListEl = document.getElementById('fileList');
  const errorEl = document.getElementById('fileError');

  const MAX_FILES = 10;
  const MAX_SIZE = 5 * 1024 * 1024; // 5MB
  const IMAGE_TYPES = ['jpg', 'jpeg', 'png', 'gif'];

  let dt = new DataTransfer();

  function showError(msg) {
    if (!errorEl) return;
    errorEl.textContent = msg;
    errorEl.style.display = 'block';
    setTimeout(() => { errorEl.style.display = 'none'; }, 3000);
  }

  function formatBytes(bytes) {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
  }

  function renderList() {
    fileListEl.innerHTML = '';

    Array.from(dt.files).forEach((file, idx) => {
      const item = document.createElement('div');
      item.className = 'file-item';
      item.dataset.index = idx;

      const ext = file.name.split('.').pop().toLowerCase();
      const isImage = IMAGE_TYPES.includes(ext);
      let previewBox;

      if (isImage) {
        previewBox = document.createElement('img');
        previewBox.className = 'file-thumb';

        const reader = new FileReader();
        reader.onload = e => { previewBox.src = e.target.result; };
        reader.readAsDataURL(file);
      } else {
        previewBox = document.createElement('div');
        previewBox.className = 'file-icon';
      }
      item.appendChild(previewBox);

      const name = document.createElement('div');
      name.className = 'file-name';
      name.textContent = file.name;

      const meta = document.createElement('div');
      meta.className = 'file-meta';
      meta.textContent = formatBytes(file.size);

      const removeBtn = document.createElement('button');
      removeBtn.type = 'button';
      removeBtn.className = 'file-remove';
      removeBtn.textContent = 'X';
      removeBtn.addEventListener('click', () => removeFileAtIndex(idx));

      item.appendChild(name);
      item.appendChild(meta);
      item.appendChild(removeBtn);

      fileListEl.appendChild(item);
    });

    fileInput.files = dt.files;
  }

  function removeFileAtIndex(index) {
    const newDt = new DataTransfer();
    Array.from(dt.files).forEach((f, i) => {
      if (i !== index) newDt.items.add(f);
    });
    dt = newDt;
    renderList();
  }

  function handleNewFiles(files) {
    let added = 0;

    for (let f of files) {
      if (dt.files.length + added >= MAX_FILES) {
        showError(`Chỉ được tải tối đa ${MAX_FILES} tệp.`);
        break;
      }

      if (f.size > MAX_SIZE) {
        showError(`File "${f.name}" vượt quá 5MB.`);
        continue;
      }

      dt.items.add(f);
      added++;
    }

    renderList();
  }

  fileInput.addEventListener('change', e => {
    if (e.target.files) handleNewFiles(e.target.files);
    fileInput.value = ''; // cho phép chọn lại cùng file sau
    renderList();
  });

  // Drag & Drop (không bắt buộc)
  const dropZone = fileInput.closest('.file-input-wrapper') || fileInput.parentElement;

  dropZone.addEventListener('dragover', e => {
    e.preventDefault();
    dropZone.classList.add('dragover');
  });
  dropZone.addEventListener('dragleave', () => dropZone.classList.remove('dragover'));
  dropZone.addEventListener('drop', e => {
    e.preventDefault();
    dropZone.classList.remove('dragover');
    if (e.dataTransfer.files) handleNewFiles(e.dataTransfer.files);
  });
});
