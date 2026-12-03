
(() => {
    const file = document.querySelector('#team-photo-file');
    const choose = document.querySelector('#team-photo-choose');
    const remove = document.querySelector('#team-photo-remove');
    const removal = document.querySelector('#team-photo-remove-value');
    const preview = document.querySelector('#team-photo-preview');
    const feedback = document.querySelector('#team-photo-feedback');
    let image = preview.querySelector('img');
    const savedPhoto = image?.getAttribute('src') ?? '';
    let localPhoto = null;
    document.querySelector('#team-photo-file-label').hidden = true;
    document.querySelector('#team-photo-remove-label').hidden = true;
    choose.hidden = false;
    function releasePreview() {
        if (localPhoto) URL.revokeObjectURL(localPhoto);
        localPhoto = null;
    }
    function showPhoto(url) {
        if (url && !image) {
            image = document.createElement('img');
            image.alt = '';
            preview.append(image);
        }
        if (image) {
            image.hidden = !url;
            if (url) image.src = url;
            else image.removeAttribute('src');
        }
    }
    function updateButtons() {
        choose.textContent = savedPhoto || localPhoto ? 'Trocar foto' : 'Adicionar foto';
        remove.hidden = !savedPhoto && !localPhoto;
        remove.textContent = removal.checked && !localPhoto ? 'Desfazer remoção' : 'Remover foto';
    }
    choose.onclick = () => file.click();
    file.onchange = () => {
        const selected = file.files[0];
        if (!selected) return;
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(selected.type) || selected.size > 5 * 1024 * 1024) {
            file.value = '';
            releasePreview();
            showPhoto(removal.checked ? '' : savedPhoto);
            feedback.textContent = 'Escolha uma imagem JPG, PNG ou WebP de até 5 MB.';
            updateButtons();
            return;
        }
        releasePreview();
        localPhoto = URL.createObjectURL(selected);
        removal.checked = false;
        showPhoto(localPhoto);
        feedback.textContent = 'Nova foto selecionada. Salve para aplicar.';
        updateButtons();
    };
    remove.onclick = () => {
        const undo = removal.checked && !localPhoto;
        file.value = '';
        releasePreview();
        removal.checked = !undo && !!savedPhoto;
        showPhoto(undo ? savedPhoto : '');
        feedback.textContent = undo ? 'Foto atual restaurada.' : savedPhoto ? 'A foto será removida ao salvar.' : 'Seleção de foto removida.';
        updateButtons();
    };
    window.addEventListener('pagehide', releasePreview);
    updateButtons();
    const role = document.querySelector('#team-role');
    const field = document.querySelector('#professional-field');
    if (field) {
        const sync = () => {
            field.hidden = role.value !== 'profissional';
            document.querySelector('#professional-id').disabled = role.value !== 'profissional';
        };
        role.onchange = sync;
        sync();
    }
})();
