(() => {
    const input = document.getElementById('commentFiles');
    const drop  = document.getElementById('commentDrop');
    const list  = document.getElementById('commentFileList');
    const error = document.getElementById('commentFileError');

    if (!input || !drop) return;

    const MAX_FILES = 5;
    const MAX_SIZE  = 5 * 1024 * 1024; // 5MB
    const IMAGE_EXT = ['jpg','jpeg','png','gif'];

    let files = [];

    const render = () => {
        list.innerHTML = '';
        files.forEach((f, idx) => {
            const ext = f.name.split('.').pop().toLowerCase();
            const item = document.createElement('div');
            item.className = 'file-item';

            if (IMAGE_EXT.includes(ext)) {
                const img = document.createElement('img');
                img.src = URL.createObjectURL(f);
                img.onload = () => URL.revokeObjectURL(img.src);
                item.appendChild(img);
            } else {
                const icon = document.createElement('div');
                icon.className = 'file-icon';
                icon.textContent = '📄';
                item.appendChild(icon);
            }

            const name = document.createElement('span');
            name.textContent = f.name;
            item.appendChild(name);

            const del = document.createElement('button');
            del.type = 'button';
            del.textContent = '✕';
            del.onclick = () => {
                files.splice(idx, 1);
                sync();
            };
            item.appendChild(del);

            list.appendChild(item);
        });
    };

    const sync = () => {
        const dt = new DataTransfer();
        files.forEach(f => dt.items.add(f));
        input.files = dt.files;
        render();
    };

    const addFiles = (newFiles) => {
        error.textContent = '';
        for (const f of newFiles) {
            if (files.length >= MAX_FILES) {
                error.textContent = `Tối đa ${MAX_FILES} tệp`;
                break;
            }
            if (f.size > MAX_SIZE) {
                error.textContent = `File ${f.name} vượt quá 5MB`;
                continue;
            }
            files.push(f);
        }
        sync();
    };

    input.addEventListener('change', e => addFiles(e.target.files));

    drop.addEventListener('click', () => input.click());
    drop.addEventListener('dragover', e => e.preventDefault());
    drop.addEventListener('drop', e => {
        e.preventDefault();
        addFiles(e.dataTransfer.files);
    });
})();
