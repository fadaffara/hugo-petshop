const adminGallery = document.querySelector('[data-admin-gallery]');

if (adminGallery) {
    const galleryGrid = adminGallery.querySelector('[data-gallery-grid]');
    const categoryFilters = [...adminGallery.querySelectorAll('[data-gallery-filter]')];
    const uploadModal = document.querySelector('[data-gallery-upload-modal]');
    const editModal = document.querySelector('[data-gallery-edit-modal]');
    const deleteModal = document.querySelector('[data-gallery-delete-modal]');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
    const galleryEndpoint = adminGallery.dataset.galleryBaseUrl ?? '/admin/galeri';
    const categoryLabels = {
        grooming: 'Grooming',
        'pet-hotel': 'Pet Hotel',
        toko: 'Area toko',
    };

    if (!galleryGrid || categoryFilters.length === 0 || !uploadModal || !editModal || !deleteModal) {
        throw new Error('Admin gallery markup is incomplete.');
    }

    const uploadDialog = uploadModal.querySelector('[data-gallery-upload-dialog]');
    const uploadTrigger = adminGallery.querySelector('[data-gallery-upload-open]');
    const closeButton = uploadModal.querySelector('[data-gallery-upload-close]');
    const cancelButton = uploadModal.querySelector('[data-gallery-upload-cancel]');
    const uploadForm = uploadModal.querySelector('[data-gallery-upload-form]');
    const uploadTitleInput = uploadModal.querySelector('[data-gallery-upload-title]');
    const fileInput = uploadModal.querySelector('[data-gallery-upload-input]');
    const fileList = uploadModal.querySelector('[data-gallery-upload-file-list]');
    const selectedFilesSection = uploadModal.querySelector('[data-gallery-upload-selected]');
    const fileCount = uploadModal.querySelector('[data-gallery-upload-file-count]');
    const uploadError = uploadModal.querySelector('[data-gallery-upload-error]');
    const dropzone = uploadModal.querySelector('[data-gallery-upload-dropzone]');
    const categoryValue = uploadModal.querySelector('[data-gallery-upload-category-value]');
    const uploadCategoryButtons = [...uploadModal.querySelectorAll('[data-gallery-upload-category]')];
    const uploadVisibilityToggle = uploadModal.querySelector('[data-gallery-upload-visible]');
    const uploadSubmitButton = uploadForm?.querySelector('button[type="submit"]');

    const editDialog = editModal.querySelector('[data-gallery-edit-dialog]');
    const editForm = editModal.querySelector('[data-gallery-edit-form]');
    const editCloseButton = editModal.querySelector('[data-gallery-edit-close]');
    const editCancelButton = editModal.querySelector('[data-gallery-edit-cancel]');
    const editPreview = editModal.querySelector('[data-gallery-edit-preview]');
    const editPreviewFallback = editModal.querySelector('[data-gallery-edit-preview-fallback]');
    const editTitleInput = editModal.querySelector('[data-gallery-edit-title]');
    const editFileInput = editModal.querySelector('[data-gallery-edit-replacement]');
    const editError = editModal.querySelector('[data-gallery-edit-error]');
    const editCategoryButtons = [...editModal.querySelectorAll('[data-gallery-edit-category]')];
    const editCategoryValue = editModal.querySelector('[data-gallery-edit-category-value]');
    const editVisibilityToggle = editModal.querySelector('[data-gallery-edit-visible]');
    const editSubmitButton = editForm?.querySelector('button[type="submit"]');

    const deleteDialog = deleteModal.querySelector('[data-gallery-delete-dialog]');
    const deleteCloseButton = deleteModal.querySelector('[data-gallery-delete-close]');
    const deleteCancelButton = deleteModal.querySelector('[data-gallery-delete-cancel]');
    const deleteConfirmButton = deleteModal.querySelector('[data-gallery-delete-confirm]');
    const deleteTitle = deleteModal.querySelector('[data-gallery-delete-title]');
    const galleryEmptyState = galleryGrid.querySelector('[data-gallery-empty]');

    if (
        !uploadDialog || !uploadTrigger || !closeButton || !cancelButton || !uploadForm || !fileInput ||
        !fileList || !selectedFilesSection || !fileCount || !uploadError || !dropzone || !categoryValue ||
        uploadCategoryButtons.length === 0 || !uploadVisibilityToggle || !editDialog || !editForm ||
        !editCloseButton || !editCancelButton || !editPreview || !editPreviewFallback || !editTitleInput ||
        !editFileInput || !editError || editCategoryButtons.length === 0 || !editCategoryValue ||
        !editVisibilityToggle || !deleteDialog || !deleteCloseButton || !deleteCancelButton ||
        !deleteConfirmButton || !deleteTitle || !galleryEmptyState
    ) {
        throw new Error('Admin gallery modal markup is incomplete.');
    }

    let lastFocusedElement = null;
    let selectedFiles = [];
    let objectUrls = [];
    let activeFilter = categoryFilters.find((filter) => filter.getAttribute('aria-pressed') === 'true') ?? categoryFilters[0];
    let editingCard = null;
    let deletingCard = null;
    let editPreviewObjectUrl = null;
    let editReplacementFile = null;
    const modalEntries = [
        { modal: uploadModal, dialog: uploadDialog },
        { modal: editModal, dialog: editDialog },
        { modal: deleteModal, dialog: deleteDialog },
    ];

    const extractErrorMessage = async (response, fallbackMessage) => {
        try {
            const payload = await response.json();

            if (payload?.errors) {
                const firstFieldErrors = Object.values(payload.errors)[0];

                if (Array.isArray(firstFieldErrors) && firstFieldErrors[0]) {
                    return firstFieldErrors[0];
                }
            }

            if (payload?.message) {
                return payload.message;
            }
        } catch {
            // Ignore JSON parse error
        }

        return fallbackMessage;
    };

    const setSwitchState = (toggle, isEnabled) => {
        const thumb = toggle.querySelector('[data-switch-thumb]');

        if (!thumb) {
            throw new Error('Gallery visibility switch is missing its thumb.');
        }

        toggle.setAttribute('aria-checked', String(isEnabled));
        toggle.classList.toggle('bg-bg-inverse', isEnabled);
        toggle.classList.toggle('bg-bg-subtle', !isEnabled);
        thumb.classList.toggle('ml-auto', isEnabled);
        thumb.classList.toggle('ml-0', !isEnabled);
    };

    const setFilter = (filter) => {
        const category = filter.dataset.galleryFilter;

        if (!category) {
            throw new Error('Gallery category filter is missing its category.');
        }

        activeFilter = filter;

        for (const currentFilter of categoryFilters) {
            const isActive = currentFilter === activeFilter;

            currentFilter.setAttribute('aria-pressed', String(isActive));
            currentFilter.classList.toggle('border-transparent', isActive);
            currentFilter.classList.toggle('bg-bg-inverse', isActive);
            currentFilter.classList.toggle('text-text-inverse', isActive);
            currentFilter.classList.toggle('border-border-default', !isActive);
            currentFilter.classList.toggle('bg-bg-surface', !isActive);
            currentFilter.classList.toggle('text-text-secondary', !isActive);
        }

        let visibleCardCount = 0;

        for (const card of galleryGrid.querySelectorAll('[data-gallery-card]')) {
            card.hidden = category !== 'all' && card.dataset.category !== category;

            if (!card.hidden) {
                visibleCardCount++;
            }
        }

        galleryEmptyState.hidden = visibleCardCount > 0;
    };

    const setCategorySelection = (buttons, valueInput, selectedCategory) => {
        valueInput.value = selectedCategory;

        for (const button of buttons) {
            const isActive = button.dataset.galleryUploadCategory === selectedCategory ||
                button.dataset.galleryEditCategory === selectedCategory;

            button.setAttribute('aria-pressed', String(isActive));
            button.classList.toggle('border-transparent', isActive);
            button.classList.toggle('bg-bg-inverse', isActive);
            button.classList.toggle('text-text-inverse', isActive);
            button.classList.toggle('border-border-default', !isActive);
            button.classList.toggle('bg-bg-surface', !isActive);
            button.classList.toggle('text-text-primary', !isActive);
        }
    };

    const updateCategoryCounts = () => {
        const cards = [...galleryGrid.querySelectorAll('[data-gallery-card]')];
        const counts = cards.reduce((categoryCounts, card) => {
            const category = card.dataset.category;
            categoryCounts.set(category, (categoryCounts.get(category) ?? 0) + 1);

            return categoryCounts;
        }, new Map());

        for (const filter of categoryFilters) {
            const category = filter.dataset.galleryFilter;
            const label = filter.querySelector('[data-gallery-filter-label]');

            if (!category || !label) {
                throw new Error('Gallery category tab is missing its label.');
            }

            const categoryLabel = category === 'all' ? 'Semua' : categoryLabels[category];

            if (!categoryLabel) {
                throw new Error(`Gallery category is not supported: ${category}`); }  const count = category === 'all' ? cards.length : counts.get(category) ?? 0; label.textContent = `${categoryLabel} · ${count}`; } };  const openModal = (modal, focusTarget) => { lastFocusedElement = document.activeElement; modal.classList.remove('hidden'); modal.classList.add('flex'); modal.setAttribute('aria-hidden', 'false'); document.body.classList.add('overflow-hidden'); focusTarget.focus(); };  const closeModal = (modal) => { modal.classList.add('hidden'); modal.classList.remove('flex'); modal.setAttribute('aria-hidden', 'true');  if (modalEntries.every(({ modal: currentModal }) => currentModal.classList.contains('hidden'))) { document.body.classList.remove('overflow-hidden'); }  const focusTarget = lastFocusedElement; lastFocusedElement = null;  if (focusTarget instanceof HTMLElement && document.contains(focusTarget)) { focusTarget.focus(); } else { activeFilter.focus(); } };  const getCardElements = (card) => { const image = card.querySelector('img'); const title = card.querySelector('[data-gallery-title]'); const categoryLabel = card.querySelector('[data-gallery-category-label]'); const visibilityToggle = card.querySelector('[data-gallery-visibility-toggle]');  if (!image || !title || !categoryLabel || !visibilityToggle) { throw new Error('Gallery card markup is incomplete.'); }  return { image, title, categoryLabel, visibilityToggle }; };  const openEditModal = (card) => { const { image, title, visibilityToggle } = getCardElements(card); const category = card.dataset.category;  if (!category || !categoryLabels[category]) { throw new Error('Gallery card has an unsupported category.'); }  if (editPreviewObjectUrl) { URL.revokeObjectURL(editPreviewObjectUrl); editPreviewObjectUrl = null; }  editingCard = card; editReplacementFile = null; editPreview.src = image.src; editPreview.alt = image.alt; editPreview.hidden = false; editPreviewFallback.hidden = true; editTitleInput.value = title.textContent.trim(); editTitleInput.setCustomValidity(''); editFileInput.value = ''; editError.hidden = true; editError.textContent = ''; setCategorySelection(editCategoryButtons, editCategoryValue, category); setSwitchState(editVisibilityToggle, visibilityToggle.getAttribute('aria-checked') === 'true'); openModal(editModal, editTitleInput); };  const closeEditModal = () => { if (editPreviewObjectUrl) { URL.revokeObjectURL(editPreviewObjectUrl); editPreviewObjectUrl = null; }  editingCard = null; editReplacementFile = null; editFileInput.value = ''; closeModal(editModal); };  const openDeleteModal = (card) => { const title = card.querySelector('[data-gallery-title]');  if (!title) { throw new Error('Gallery card is missing its title.'); }  deletingCard = card; deleteTitle.textContent = title.textContent.trim(); openModal(deleteModal, deleteConfirmButton); };  const validateImageFile = (file) => { const allowedExtensions = /\.(jpe?g|png)$/i; const isSupportedType = ['image/jpeg', 'image/png'].includes(file.type) && allowedExtensions.test(file.name); const isWithinSizeLimit = file.size <= 2 * 1024 * 1024;  return isSupportedType && isWithinSizeLimit; };  for (const filter of categoryFilters) { filter.addEventListener('click', () => setFilter(filter)); }  adminGallery.addEventListener('click', async (event) => { if (!(event.target instanceof Element)) { return; }  const editButton = event.target.closest('[data-gallery-edit-open]'); const deleteButton = event.target.closest('[data-gallery-delete-open]'); const toggle = event.target.closest('[data-gallery-visibility-toggle]'); const card = event.target.closest('[data-gallery-card]');  if (!card) { return; }  if (editButton) { openEditModal(card);  return; }  if (deleteButton) { openDeleteModal(card);  return; }  if (toggle && !toggle.disabled) { const galleryId = card.dataset.galleryCard; const nextState = toggle.getAttribute('aria-checked') !== 'true'; toggle.disabled = true; setSwitchState(toggle, nextState);  try { const response = await fetch(`${galleryEndpoint}/${galleryId}/visibility`, { method: 'PATCH', headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json', }, });  if (!response.ok) { throw new Error('Failed to update gallery visibility.'); }  const data = await response.json(); setSwitchState(toggle, Boolean(data.visible)); } catch { setSwitchState(toggle, !nextState); } finally { toggle.disabled = false; } } });  uploadTrigger.addEventListener('click', () => { uploadError.hidden = true; uploadError.textContent = ''; openModal(uploadModal, closeButton); });  closeButton.addEventListener('click', () => closeModal(uploadModal)); cancelButton.addEventListener('click', () => closeModal(uploadModal)); uploadModal.querySelector('[data-gallery-upload-backdrop]')?.addEventListener('click', () => closeModal(uploadModal));  const formatFileSize = (bytes) => { if (bytes >= 1024 * 1024) { return `${(bytes / (1024 * 1024)).toFixed(1).replace('.', ',')} MB`;
        }

        return `${Math.max(1, Math.round(bytes / 1024))} KB`; };  const renderSelectedFiles = () => { for (const objectUrl of objectUrls) { URL.revokeObjectURL(objectUrl); }  objectUrls = []; fileList.replaceChildren();  for (const [index, file] of selectedFiles.entries()) { const previewUrl = URL.createObjectURL(file); objectUrls.push(previewUrl);  const row = document.createElement('div'); row.className = 'flex items-center gap-3 rounded-md border border-border-default bg-bg-surface px-3 py-2.5';  const preview = document.createElement('img'); preview.src = previewUrl; preview.alt = ''; preview.className = 'size-10 w-12 shrink-0 rounded-sm bg-bg-muted object-cover';  const details = document.createElement('span'); details.className = 'flex min-w-0 flex-1 flex-col gap-0.5';  const filename = document.createElement('span'); filename.className = 'truncate text-dashboard-body-strong font-semibold text-text-primary'; filename.textContent = file.name;  const size = document.createElement('span'); size.className = 'text-dashboard-label font-medium text-text-tertiary'; size.textContent = `${formatFileSize(file.size)} · siap diupload`;

            details.append(filename, size);

            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.className = 'grid size-8 shrink-0 place-items-center rounded-pill hover:bg-bg-subtle';
            removeButton.setAttribute('aria-label', `Hapus ${file.name}`);
            removeButton.dataset.galleryUploadRemoveFile = String(index);

            const removeIcon = document.createElement('img');
            removeIcon.src = '/images/admin/gallery-upload/x-remove.svg';
            removeIcon.alt = '';
            removeIcon.className = 'shrink-0';
            removeButton.append(removeIcon);

            row.append(preview, details, removeButton);
            fileList.append(row);
        }

        const selectedCount = selectedFiles.length;

        fileCount.textContent = `Foto dipilih · ${selectedCount}`; selectedFilesSection.hidden = selectedCount === 0; selectedFilesSection.classList.toggle('hidden', selectedCount === 0); selectedFilesSection.classList.toggle('flex', selectedCount > 0); };  const addFiles = (files) => { const validFiles = []; const invalidFiles = [];  for (const file of files) { if (!validateImageFile(file)) { invalidFiles.push(file.name);  continue; }  if (!selectedFiles.some((selectedFile) => selectedFile.name === file.name && selectedFile.size === file.size)) { validFiles.push(file); } }  selectedFiles = [...selectedFiles, ...validFiles]; renderSelectedFiles();  uploadError.hidden = invalidFiles.length === 0; uploadError.textContent = invalidFiles.length > 0 ? `${invalidFiles.join(', ')} tidak dapat dipilih. Gunakan JPG atau PNG dengan ukuran maksimal 2 MB per foto.`
            : '';
    };

    fileInput.addEventListener('change', () => {
        addFiles([...fileInput.files]);
        fileInput.value = '';
    });

    fileList.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const removeButton = event.target.closest('[data-gallery-upload-remove-file]');

        if (!removeButton) {
            return;
        }

        const fileIndex = Number(removeButton.dataset.galleryUploadRemoveFile);
        selectedFiles = selectedFiles.filter((file, index) => index !== fileIndex);
        renderSelectedFiles();
    });

    for (const eventName of ['dragenter', 'dragover']) {
        dropzone.addEventListener(eventName, (event) => {
            event.preventDefault();
            dropzone.classList.add('bg-bg-muted');
        });
    }

    for (const eventName of ['dragleave', 'drop']) {
        dropzone.addEventListener(eventName, (event) => {
            event.preventDefault();
            dropzone.classList.remove('bg-bg-muted');
        });
    }

    dropzone.addEventListener('drop', (event) => {
        if (event.dataTransfer) {
            addFiles([...event.dataTransfer.files]);
        }
    });

    const bindCategoryButtons = (buttons, valueInput) => {
        for (const button of buttons) {
            button.addEventListener('click', () => {
                const category = button.dataset.galleryUploadCategory ?? button.dataset.galleryEditCategory;

                if (!category) {
                    throw new Error('Gallery category button is missing its category.');
                }

                setCategorySelection(buttons, valueInput, category);
            });
        }
    };

    bindCategoryButtons(uploadCategoryButtons, categoryValue);
    bindCategoryButtons(editCategoryButtons, editCategoryValue);

    uploadVisibilityToggle.addEventListener('click', () => {
        setSwitchState(uploadVisibilityToggle, uploadVisibilityToggle.getAttribute('aria-checked') !== 'true');
    });

    editVisibilityToggle.addEventListener('click', () => {
        setSwitchState(editVisibilityToggle, editVisibilityToggle.getAttribute('aria-checked') !== 'true');
    });

    uploadForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (selectedFiles.length === 0) {
            uploadError.textContent = 'Pilih minimal satu foto terlebih dahulu sebelum mengupload.';
            uploadError.hidden = false;

            return;
        }

        uploadError.hidden = true;
        uploadError.textContent = '';

        const formData = new FormData();

        for (const file of selectedFiles) {
            formData.append('photos[]', file);
        }

        formData.append('title', uploadTitleInput?.value.trim() ?? '');
        formData.append('category', categoryValue.value);
        formData.append('visible', uploadVisibilityToggle.getAttribute('aria-checked') === 'true' ? '1' : '0');

        const originalButtonLabel = uploadSubmitButton?.textContent ?? 'Upload foto';

        if (uploadSubmitButton) {
            uploadSubmitButton.disabled = true;
            uploadSubmitButton.textContent = 'Mengupload...';
        }

        try {
            const response = await fetch(galleryEndpoint, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                },
                body: formData,
            });

            if (!response.ok) {
                uploadError.textContent = await extractErrorMessage(response, 'Gagal mengupload foto. Periksa kembali file yang dipilih.');
                uploadError.hidden = false;

                return;
            }

            window.location.reload();
        } catch {
            uploadError.textContent = 'Terjadi kesalahan jaringan saat mengupload foto.';
            uploadError.hidden = false;
        } finally {
            if (uploadSubmitButton) {
                uploadSubmitButton.disabled = false;
                uploadSubmitButton.textContent = originalButtonLabel;
            }
        }
    });

    editCloseButton.addEventListener('click', closeEditModal);
    editCancelButton.addEventListener('click', closeEditModal);
    editModal.querySelector('[data-gallery-edit-backdrop]')?.addEventListener('click', closeEditModal);

    deleteCloseButton.addEventListener('click', () => closeModal(deleteModal));
    deleteCancelButton.addEventListener('click', () => closeModal(deleteModal));
    deleteModal.querySelector('[data-gallery-delete-backdrop]')?.addEventListener('click', () => closeModal(deleteModal));

    editFileInput.addEventListener('change', () => {
        const file = editFileInput.files?.[0];

        if (!file) {
            return;
        }

        if (!validateImageFile(file)) {
            editError.textContent = 'Gunakan file JPG atau PNG dengan ukuran maksimal 2 MB.';
            editError.hidden = false;
            editFileInput.value = '';

            return;
        }

        if (editPreviewObjectUrl) {
            URL.revokeObjectURL(editPreviewObjectUrl);
        }

        editReplacementFile = file;
        editPreviewObjectUrl = URL.createObjectURL(file);
        editPreview.src = editPreviewObjectUrl;
        editPreview.alt = file.name;
        editPreview.hidden = false;
        editPreviewFallback.hidden = true;
        editError.hidden = true;
        editError.textContent = '';
        editFileInput.value = '';
    });

    editTitleInput.addEventListener('input', () => editTitleInput.setCustomValidity(''));

    editForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (!editingCard) {
            throw new Error('No gallery card is selected for editing.');
        }

        const title = editTitleInput.value.trim();

        if (title === '') {
            editTitleInput.setCustomValidity('Masukkan judul atau keterangan foto.');
            editTitleInput.reportValidity();

            return;
        }

        const category = editCategoryValue.value;
        const categoryLabel = categoryLabels[category];

        if (!categoryLabel) {
            throw new Error('Edit form has an unsupported category.');
        }

        const galleryId = editingCard.dataset.galleryCard;
        const formData = new FormData();
        formData.append('_method', 'PUT');
        formData.append('title', title);
        formData.append('category', category);
        formData.append('visible', editVisibilityToggle.getAttribute('aria-checked') === 'true' ? '1' : '0');

        if (editReplacementFile) {
            formData.append('photo', editReplacementFile);
        }

        const originalButtonLabel = editSubmitButton?.textContent ?? 'Simpan perubahan';

        if (editSubmitButton) {
            editSubmitButton.disabled = true;
            editSubmitButton.textContent = 'Menyimpan...';
        }

        try {
            const response = await fetch(`${galleryEndpoint}/${galleryId}`, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json', }, body: formData, });  if (!response.ok) { editError.textContent = await extractErrorMessage(response, 'Gagal menyimpan perubahan foto.'); editError.hidden = false;  return; }  const data = await response.json(); const { image, title: cardTitle, categoryLabel: cardCategoryLabel, visibilityToggle } = getCardElements(editingCard);  const previousObjectUrl = editingCard.dataset.galleryObjectUrl;  if (previousObjectUrl) { URL.revokeObjectURL(previousObjectUrl); delete editingCard.dataset.galleryObjectUrl; }  image.src = data.imageUrl; image.alt = data.alt; cardTitle.textContent = data.title; cardCategoryLabel.textContent = data.categoryLabel; editingCard.dataset.category = data.category; visibilityToggle.setAttribute('aria-label', `Tampilkan ${data.title} di landing`);
            setSwitchState(visibilityToggle, Boolean(data.visible));
            updateCategoryCounts();
            setFilter(activeFilter);
            closeEditModal();
        } catch {
            editError.textContent = 'Terjadi kesalahan jaringan saat menyimpan perubahan.';
            editError.hidden = false;
        } finally {
            if (editSubmitButton) {
                editSubmitButton.disabled = false;
                editSubmitButton.textContent = originalButtonLabel;
            }
        }
    });

    deleteConfirmButton.addEventListener('click', async () => {
        if (!deletingCard) {
            throw new Error('No gallery card is selected for deletion.');
        }

        const galleryId = deletingCard.dataset.galleryCard;
        const originalButtonLabel = deleteConfirmButton.textContent;
        deleteConfirmButton.disabled = true;
        deleteConfirmButton.textContent = 'Menghapus...';

        try {
            const response = await fetch(`${galleryEndpoint}/${galleryId}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                },
            });

            if (!response.ok) {
                throw new Error('Failed to delete gallery item.');
            }

            const objectUrl = deletingCard.dataset.galleryObjectUrl;

            if (objectUrl) {
                URL.revokeObjectURL(objectUrl);
            }

            deletingCard.remove();
            deletingCard = null;
            updateCategoryCounts();
            setFilter(activeFilter);
            lastFocusedElement = activeFilter;
            closeModal(deleteModal);
        } finally {
            deleteConfirmButton.disabled = false;
            deleteConfirmButton.textContent = originalButtonLabel;
        }
    });

    document.addEventListener('keydown', (event) => {
        const openOverlay = modalEntries.find(({ modal }) => !modal.classList.contains('hidden'));

        if (!openOverlay) {
            return;
        }

        if (event.key === 'Escape') {
            if (openOverlay.modal === editModal) {
                closeEditModal();
            } else {
                closeModal(openOverlay.modal);
            }

            return;
        }

        if (event.key !== 'Tab') {
            return;
        }

        const focusableElements = [
            ...openOverlay.dialog.querySelectorAll('button:not(:disabled), input:not(:disabled):not([type="hidden"])'),
        ];
        const firstElement = focusableElements[0];
        const lastElement = focusableElements[focusableElements.length - 1];

        if (event.shiftKey && document.activeElement === firstElement) {
            event.preventDefault();
            lastElement?.focus();
        } else if (!event.shiftKey && document.activeElement === lastElement) {
            event.preventDefault();
            firstElement?.focus();
        }
    });

    setFilter(activeFilter);
}