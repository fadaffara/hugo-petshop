document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const toggle = event.target.closest('[data-service-toggle]');

    if (!toggle) {
        return;
    }

    const panelId = toggle.getAttribute('aria-controls');
    const panel = panelId ? document.getElementById(panelId) : null;
    const openIcon = toggle.querySelector('[data-service-icon-open]');
    const closeIcon = toggle.querySelector('[data-service-icon-close]');
    const serviceName = toggle.dataset.serviceName;

    if (!panel || !openIcon || !closeIcon || !serviceName) {
        throw new Error('Service accordion markup is incomplete.');
    }

    const isExpanded = toggle.getAttribute('aria-expanded') === 'true';
    const shouldExpand = !isExpanded;

    toggle.setAttribute('aria-expanded', String(shouldExpand));
    toggle.setAttribute(
        'aria-label',
        `${shouldExpand ? 'Tutup' : 'Buka'} detail ${serviceName}`,
    );
    panel.hidden = !shouldExpand;
    openIcon.hidden = shouldExpand;
    closeIcon.hidden = !shouldExpand;
});

const faq = document.querySelector('[data-faq]');

if (faq) {
    const faqTabs = [...faq.querySelectorAll('[data-faq-tab]')];
    const faqPanels = [...faq.querySelectorAll('[data-faq-panel]')];

    if (faqTabs.length === 0 || faqTabs.length !== faqPanels.length) {
        throw new Error('FAQ category tabs and panels do not match.');
    }

    const setFaqQuestionState = (question, isOpen) => {
        const answerId = question.getAttribute('aria-controls');
        const answer = answerId ? document.getElementById(answerId) : null;
        const icon = question.querySelector('[data-faq-icon]');

        if (!answer || !faq.contains(answer) || !icon) {
            throw new Error('FAQ accordion markup is incomplete.');
        }

        question.setAttribute('aria-expanded', String(isOpen));
        icon.textContent = isOpen ? '−' : '+';
        answer.setAttribute('aria-hidden', String(!isOpen));
        answer.classList.toggle('grid-rows-[1fr]', isOpen);
        answer.classList.toggle('opacity-100', isOpen);
        answer.classList.toggle('grid-rows-[0fr]', !isOpen);
        answer.classList.toggle('opacity-0', !isOpen);
    };

    const activateFaqCategory = (activeTab) => {
        const category = activeTab.dataset.faqCategory;
        const activePanel = faqPanels.find((panel) => panel.dataset.faqPanel === category);

        if (!category || !activePanel) {
            throw new Error('FAQ category is missing its matching panel.');
        }

        for (const tab of faqTabs) {
            const isActive = tab === activeTab;

            tab.setAttribute('aria-selected', String(isActive));
            tab.setAttribute('tabindex', isActive ? '0' : '-1');
            tab.classList.toggle('border-transparent', isActive);
            tab.classList.toggle('bg-action-primary', isActive);
            tab.classList.toggle('text-action-on-primary', isActive);
            tab.classList.toggle('border-border-strong', !isActive);
            tab.classList.toggle('bg-transparent', !isActive);
            tab.classList.toggle('text-text-primary', !isActive);
        }

        for (const panel of faqPanels) {
            const isActive = panel === activePanel;

            panel.hidden = !isActive;
            panel.toggleAttribute('inert', !isActive);
            panel.setAttribute('aria-hidden', String(!isActive));
        }

        const questions = [...activePanel.querySelectorAll('[data-faq-question]')];

        if (questions.length === 0) {
            throw new Error(`FAQ category has no questions: ${category}`);
        }

        questions.forEach((question, index) => {
            setFaqQuestionState(question, index === 0);
        });

        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches && activePanel.animate) {
            activePanel.animate(
                [
                    { opacity: 0, transform: 'translateY(6px)' },
                    { opacity: 1, transform: 'translateY(0)' },
                ],
                { duration: 180, easing: 'ease-out' },
            );
        }
    };

    faq.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const tab = event.target.closest('[data-faq-tab]');

        if (tab && faq.contains(tab)) {
            activateFaqCategory(tab);

            return;
        }

        const question = event.target.closest('[data-faq-question]');

        if (question && faq.contains(question)) {
            setFaqQuestionState(question, question.getAttribute('aria-expanded') !== 'true');
        }
    });

    faq.addEventListener('keydown', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const currentTab = event.target.closest('[data-faq-tab]');

        if (!currentTab) {
            return;
        }

        const currentIndex = faqTabs.indexOf(currentTab);
        let nextIndex;

        if (event.key === 'ArrowRight') {
            nextIndex = (currentIndex + 1) % faqTabs.length;
        } else if (event.key === 'ArrowLeft') {
            nextIndex = (currentIndex - 1 + faqTabs.length) % faqTabs.length;
        } else if (event.key === 'Home') {
            nextIndex = 0;
        } else if (event.key === 'End') {
            nextIndex = faqTabs.length - 1;
        } else {
            return;
        }

        event.preventDefault();
        faqTabs[nextIndex].focus();
        activateFaqCategory(faqTabs[nextIndex]);
    });
}

const adminGallery = document.querySelector('[data-admin-gallery]');

if (adminGallery) {
    const galleryGrid = adminGallery.querySelector('[data-gallery-grid]');
    const categoryFilters = [...adminGallery.querySelectorAll('[data-gallery-filter]')];
    const uploadModal = document.querySelector('[data-gallery-upload-modal]');
    const editModal = document.querySelector('[data-gallery-edit-modal]');
    const deleteModal = document.querySelector('[data-gallery-delete-modal]');
    const categoryLabels = {
        grooming: 'Grooming',
        'pet-hotel': 'Pet Hotel',
        toko: 'Area toko',
    };

    if (
        !galleryGrid || categoryFilters.length === 0 || !uploadModal || !editModal || !deleteModal ||
        galleryGrid.querySelectorAll('[data-gallery-card]').length === 0
    ) {
        throw new Error('Admin gallery markup is incomplete.');
    }

    const uploadDialog = uploadModal.querySelector('[data-gallery-upload-dialog]');
    const uploadTrigger = adminGallery.querySelector('[data-gallery-upload-open]');
    const closeButton = uploadModal.querySelector('[data-gallery-upload-close]');
    const cancelButton = uploadModal.querySelector('[data-gallery-upload-cancel]');
    const uploadForm = uploadModal.querySelector('[data-gallery-upload-form]');
    const fileInput = uploadModal.querySelector('[data-gallery-upload-input]');
    const fileList = uploadModal.querySelector('[data-gallery-upload-file-list]');
    const selectedFilesSection = uploadModal.querySelector('[data-gallery-upload-selected]');
    const fileCount = uploadModal.querySelector('[data-gallery-upload-file-count]');
    const uploadError = uploadModal.querySelector('[data-gallery-upload-error]');
    const dropzone = uploadModal.querySelector('[data-gallery-upload-dropzone]');
    const categoryValue = uploadModal.querySelector('[data-gallery-upload-category-value]');
    const uploadCategoryButtons = [...uploadModal.querySelectorAll('[data-gallery-upload-category]')];
    const uploadVisibilityToggle = uploadModal.querySelector('[data-gallery-upload-visible]');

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
    const modalEntries = [
        { modal: uploadModal, dialog: uploadDialog },
        { modal: editModal, dialog: editDialog },
        { modal: deleteModal, dialog: deleteDialog },
    ];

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

        for (const filter of categoryFilters) {
            const isActive = filter === activeFilter;

            filter.setAttribute('aria-pressed', String(isActive));
            filter.classList.toggle('border-transparent', isActive);
            filter.classList.toggle('bg-bg-inverse', isActive);
            filter.classList.toggle('text-text-inverse', isActive);
            filter.classList.toggle('border-border-default', !isActive);
            filter.classList.toggle('bg-bg-surface', !isActive);
            filter.classList.toggle('text-text-secondary', !isActive);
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
                throw new Error(`Gallery category is not supported: ${category}`);
            }

            const count = category === 'all' ? cards.length : counts.get(category) ?? 0;
            label.textContent = `${categoryLabel} · ${count}`;
        }
    };

    const openModal = (modal, focusTarget) => {
        lastFocusedElement = document.activeElement;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
        focusTarget.focus();
    };

    const closeModal = (modal) => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.setAttribute('aria-hidden', 'true');

        if (modalEntries.every(({ modal: currentModal }) => currentModal.classList.contains('hidden'))) {
            document.body.classList.remove('overflow-hidden');
        }

        const focusTarget = lastFocusedElement;
        lastFocusedElement = null;

        if (focusTarget instanceof HTMLElement && document.contains(focusTarget)) {
            focusTarget.focus();
        } else {
            activeFilter.focus();
        }
    };

    const getCardElements = (card) => {
        const image = card.querySelector('img');
        const title = card.querySelector('[data-gallery-title]');
        const categoryLabel = card.querySelector('[data-gallery-category-label]');
        const visibilityToggle = card.querySelector('[data-gallery-visibility-toggle]');

        if (!image || !title || !categoryLabel || !visibilityToggle) {
            throw new Error('Gallery card markup is incomplete.');
        }

        return { image, title, categoryLabel, visibilityToggle };
    };

    const openEditModal = (card) => {
        const { image, title, visibilityToggle } = getCardElements(card);
        const category = card.dataset.category;

        if (!category || !categoryLabels[category]) {
            throw new Error('Gallery card has an unsupported category.');
        }

        if (editPreviewObjectUrl) {
            URL.revokeObjectURL(editPreviewObjectUrl);
            editPreviewObjectUrl = null;
        }

        editingCard = card;
        editPreview.src = image.src;
        editPreview.alt = image.alt;
        editPreview.hidden = false;
        editPreviewFallback.hidden = true;
        editTitleInput.value = title.textContent.trim();
        editTitleInput.setCustomValidity('');
        editFileInput.value = '';
        editError.hidden = true;
        editError.textContent = '';
        setCategorySelection(editCategoryButtons, editCategoryValue, category);
        setSwitchState(editVisibilityToggle, visibilityToggle.getAttribute('aria-checked') === 'true');
        openModal(editModal, editTitleInput);
    };

    const closeEditModal = () => {
        if (editPreviewObjectUrl) {
            URL.revokeObjectURL(editPreviewObjectUrl);
            editPreviewObjectUrl = null;
        }

        editingCard = null;
        editFileInput.value = '';
        closeModal(editModal);
    };

    const openDeleteModal = (card) => {
        const title = card.querySelector('[data-gallery-title]');

        if (!title) {
            throw new Error('Gallery card is missing its title.');
        }

        deletingCard = card;
        deleteTitle.textContent = title.textContent.trim();
        openModal(deleteModal, deleteConfirmButton);
    };

    const validateImageFile = (file) => {
        const allowedExtensions = /\.(jpe?g|png)$/i;
        const isSupportedType = ['image/jpeg', 'image/png'].includes(file.type) && allowedExtensions.test(file.name);
        const isWithinSizeLimit = file.size <= 2 * 1024 * 1024;

        return isSupportedType && isWithinSizeLimit;
    };

    for (const filter of categoryFilters) {
        filter.addEventListener('click', () => setFilter(filter));
    }

    adminGallery.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const editButton = event.target.closest('[data-gallery-edit-open]');
        const deleteButton = event.target.closest('[data-gallery-delete-open]');
        const toggle = event.target.closest('[data-gallery-visibility-toggle]');
        const card = event.target.closest('[data-gallery-card]');

        if (!card) {
            return;
        }

        if (editButton) {
            openEditModal(card);

            return;
        }

        if (deleteButton) {
            openDeleteModal(card);

            return;
        }

        if (toggle) {
            setSwitchState(toggle, toggle.getAttribute('aria-checked') !== 'true');
        }
    });

    uploadTrigger.addEventListener('click', () => {
        openModal(uploadModal, closeButton);
    });

    closeButton.addEventListener('click', () => closeModal(uploadModal));
    cancelButton.addEventListener('click', () => closeModal(uploadModal));
    uploadModal.querySelector('[data-gallery-upload-backdrop]')?.addEventListener('click', () => closeModal(uploadModal));

    const formatFileSize = (bytes) => {
        if (bytes >= 1024 * 1024) {
            return `${(bytes / (1024 * 1024)).toFixed(1).replace('.', ',')} MB`;
        }

        return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    };

    const renderSelectedFiles = () => {
        for (const objectUrl of objectUrls) {
            URL.revokeObjectURL(objectUrl);
        }

        objectUrls = [];
        fileList.replaceChildren();

        for (const [index, file] of selectedFiles.entries()) {
            const previewUrl = URL.createObjectURL(file);
            objectUrls.push(previewUrl);

            const row = document.createElement('div');
            row.className = 'flex items-center gap-3 rounded-md border border-border-default bg-bg-surface px-3 py-2.5';

            const preview = document.createElement('img');
            preview.src = previewUrl;
            preview.alt = '';
            preview.className = 'size-10 w-12 shrink-0 rounded-sm bg-bg-muted object-cover';

            const details = document.createElement('span');
            details.className = 'flex min-w-0 flex-1 flex-col gap-0.5';

            const filename = document.createElement('span');
            filename.className = 'truncate text-dashboard-body-strong font-semibold text-text-primary';
            filename.textContent = file.name;

            const size = document.createElement('span');
            size.className = 'text-dashboard-label font-medium text-text-tertiary';
            size.textContent = `${formatFileSize(file.size)} · siap diupload`;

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

        fileCount.textContent = `Foto dipilih · ${selectedCount}`;
        selectedFilesSection.hidden = selectedCount === 0;
        selectedFilesSection.classList.toggle('hidden', selectedCount === 0);
        selectedFilesSection.classList.toggle('flex', selectedCount > 0);
    };

    const addFiles = (files) => {
        const validFiles = [];
        const invalidFiles = [];

        for (const file of files) {
            if (!validateImageFile(file)) {
                invalidFiles.push(file.name);

                continue;
            }

            if (!selectedFiles.some((selectedFile) => selectedFile.name === file.name && selectedFile.size === file.size)) {
                validFiles.push(file);
            }
        }

        selectedFiles = [...selectedFiles, ...validFiles];
        renderSelectedFiles();

        uploadError.hidden = invalidFiles.length === 0;
        uploadError.textContent = invalidFiles.length > 0
            ? `${invalidFiles.join(', ')} tidak dapat dipilih. Gunakan JPG atau PNG dengan ukuran maksimal 2 MB per foto.`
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

    uploadForm.addEventListener('submit', (event) => {
        event.preventDefault();
        closeModal(uploadModal);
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

    editForm.addEventListener('submit', (event) => {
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

        const { image, title: cardTitle, categoryLabel: cardCategoryLabel, visibilityToggle } = getCardElements(editingCard);

        if (editPreviewObjectUrl) {
            const previousObjectUrl = editingCard.dataset.galleryObjectUrl;

            if (previousObjectUrl) {
                URL.revokeObjectURL(previousObjectUrl);
            }

            editingCard.dataset.galleryObjectUrl = editPreviewObjectUrl;
            image.src = editPreviewObjectUrl;
            editPreviewObjectUrl = null;
        }

        image.alt = title;
        cardTitle.textContent = title;
        cardCategoryLabel.textContent = categoryLabel;
        editingCard.dataset.category = category;
        visibilityToggle.setAttribute('aria-label', `Tampilkan ${title} di landing`);
        setSwitchState(visibilityToggle, editVisibilityToggle.getAttribute('aria-checked') === 'true');
        updateCategoryCounts();
        setFilter(activeFilter);
        closeEditModal();
    });

    deleteConfirmButton.addEventListener('click', () => {
        if (!deletingCard) {
            throw new Error('No gallery card is selected for deletion.');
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

const scrollSpyHeader = document.querySelector('[data-scroll-spy-header]');
const scrollSpyLinks = [...document.querySelectorAll('[data-scroll-spy-link]')];
const scrollSpySections = scrollSpyLinks
    .map((link) => {
        const sectionId = link.getAttribute('href')?.slice(1);
        const section = sectionId ? document.getElementById(sectionId) : null;

        return section ? { hash: `#${sectionId}`, section } : null;
    })
    .filter((entry) => entry !== null)
    .filter((entry, index, sections) => sections.findIndex(({ hash }) => hash === entry.hash) === index);

function setActiveNavigationLink(hash) {
    for (const link of scrollSpyLinks) {
        const isActive = link.getAttribute('href') === hash;

        link.classList.toggle('border-action-primary', isActive);
        link.classList.toggle('border-transparent', !isActive);
        link.classList.toggle('font-bold', isActive);
        link.classList.toggle('font-normal', !isActive);

        if (isActive) {
            link.setAttribute('aria-current', 'page');
        } else {
            link.removeAttribute('aria-current');
        }
    }
}

function updateActiveNavigationLink() {
    if (scrollSpySections.length === 0) {
        return;
    }

    const headerHeight = scrollSpyHeader?.getBoundingClientRect().height ?? 0;
    const activationLine = window.scrollY + headerHeight + 16;
    let activeSection = scrollSpySections[0];

    for (const entry of scrollSpySections) {
        const sectionTop = entry.section.getBoundingClientRect().top + window.scrollY;

        if (sectionTop > activationLine) {
            break;
        }

        activeSection = entry;
    }

    const isAtPageBottom =
        window.scrollY + window.innerHeight >= document.documentElement.scrollHeight - 2;

    setActiveNavigationLink(
        isAtPageBottom ? scrollSpySections[scrollSpySections.length - 1].hash : activeSection.hash,
    );
}

let scrollSpyFrame;

function scheduleActiveNavigationUpdate() {
    if (scrollSpyFrame) {
        return;
    }

    scrollSpyFrame = window.requestAnimationFrame(() => {
        scrollSpyFrame = undefined;
        updateActiveNavigationLink();
    });
}

for (const link of scrollSpyLinks) {
    link.addEventListener('click', (event) => {
        const hash = link.getAttribute('href');
        const section = scrollSpySections.find((entry) => entry.hash === hash)?.section;

        if (!hash) {
            return;
        }

        setActiveNavigationLink(hash);

        if (!section) {
            return;
        }

        event.preventDefault();
        window.history.pushState(null, '', hash);

        const scrollMarginTop = Number.parseFloat(window.getComputedStyle(section).scrollMarginTop) || 0;
        const scrollTop = section.getBoundingClientRect().top + window.scrollY - scrollMarginTop;

        window.scrollTo({ top: scrollTop, behavior: 'smooth' });
    });
}

window.addEventListener('scroll', scheduleActiveNavigationUpdate, { passive: true });
window.addEventListener('resize', scheduleActiveNavigationUpdate);
window.addEventListener('hashchange', () => {
    if (scrollSpyLinks.some((link) => link.getAttribute('href') === window.location.hash)) {
        setActiveNavigationLink(window.location.hash);
    }
});
scheduleActiveNavigationUpdate();

const gallery = document.querySelector('[data-gallery]');

if (gallery) {
    const galleryRequiredElement = (selector) => {
        const element = gallery.querySelector(selector);

        if (!element) {
            throw new Error(`Gallery is missing required element: ${selector}`);
        }

        return element;
    };

    const mainImage = galleryRequiredElement('[data-gallery-main]');
    const mainImageFallback = galleryRequiredElement('[data-gallery-main-fallback]');
    const categoryCounter = galleryRequiredElement('[data-gallery-counter]');
    const categoryTitle = galleryRequiredElement('[data-gallery-category-title]');
    const infoKicker = galleryRequiredElement('[data-gallery-info-kicker]');
    const infoHeading = galleryRequiredElement('[data-gallery-info-heading]');
    const infoDescription = galleryRequiredElement('[data-gallery-info-description]');
    const infoHighlights = galleryRequiredElement('[data-gallery-info-highlights]');
    const modal = galleryRequiredElement('[data-gallery-modal]');
    const dialog = galleryRequiredElement('[data-gallery-dialog]');
    const modalTrigger = galleryRequiredElement('[data-gallery-open]');
    const modalCloseButton = galleryRequiredElement('[data-gallery-close]');
    const previousButton = galleryRequiredElement('[data-gallery-previous]');
    const nextButton = galleryRequiredElement('[data-gallery-next]');
    const categoryContentElement = galleryRequiredElement('[data-gallery-category-content]');
    const categoryContent = JSON.parse(categoryContentElement.textContent);
    const slides = [...gallery.querySelectorAll('[data-gallery-slide]')];
    const categoryFilters = [...gallery.querySelectorAll('[data-gallery-category-filter]')];
    const modalFilters = [...modal.querySelectorAll('[data-gallery-modal-filter]')];
    const modalPhotos = [...modal.querySelectorAll('[data-gallery-modal-photo]')];
    let activeIndex = slides.length > 0 ? Number(slides[0].dataset.galleryIndex) : -1;
    let lastFocusedElement = null;

    mainImage.addEventListener('load', () => {
        mainImage.hidden = false;
        mainImageFallback.hidden = true;
    });

    mainImage.addEventListener('error', () => {
        mainImage.hidden = true;
        mainImageFallback.hidden = false;
    });

    gallery.addEventListener(
        'error',
        (event) => {
            if (!(event.target instanceof HTMLImageElement)) {
                return;
            }

            const imageWrapper = event.target.closest('[data-gallery-image-wrapper]');

            if (!imageWrapper) {
                return;
            }

            const imageFallback = imageWrapper.querySelector('[data-gallery-photo-fallback]');

            event.target.hidden = true;

            if (imageFallback) {
                imageFallback.hidden = false;
            }
        },
        true,
    );

    const updateCategoryContent = (category) => {
        const content = categoryContent[category];

        if (!content) {
            throw new Error(`Gallery copy is missing for category: ${category}`);
        }

        const highlightTexts = [...infoHighlights.querySelectorAll('[data-gallery-highlight-text]')];

        if (highlightTexts.length !== content.highlights.length) {
            throw new Error(`Gallery highlights do not match category: ${category}`);
        }

        infoKicker.textContent = content.kicker;
        infoHeading.textContent = content.heading;
        infoDescription.textContent = content.description;

        for (const [index, highlight] of content.highlights.entries()) {
            highlightTexts[index].textContent = highlight;
        }
    };

    const updateModalPhotoSelection = (index) => {
        for (const photo of modalPhotos) {
            const isActive = Number(photo.dataset.galleryModalIndex) === index;

            photo.setAttribute('aria-pressed', String(isActive));
            photo.classList.toggle('border-border-strong', isActive);
            photo.classList.toggle('border-transparent', !isActive);
        }
    };

    const setGallerySlide = (index) => {
        const slide = slides.find((item) => Number(item.dataset.galleryIndex) === index);

        if (!slide) {
            throw new RangeError(`Gallery photo index is out of range: ${index}`);
        }

        const imageSource = slide.dataset.galleryImage;
        const category = slide.dataset.galleryCategory;
        const categoryLabel = slide.dataset.galleryCategoryLabel;
        const categoryPosition = slide.dataset.galleryPosition;
        const categoryCount = slide.dataset.galleryCount;
        const imageAlt = slide.dataset.galleryAlt;

        if (!imageSource || !category || !categoryLabel || !categoryPosition || !categoryCount) {
            throw new Error('Gallery photo is missing required metadata.');
        }

        activeIndex = index;
        mainImage.alt = imageAlt ?? '';
        mainImage.hidden = false;
        mainImageFallback.hidden = true;
        mainImage.src = imageSource;
        categoryCounter.textContent = `${categoryLabel} ${categoryPosition}/${categoryCount}`;
        categoryTitle.textContent = categoryLabel;
        updateCategoryContent(category);

        for (const filter of categoryFilters) {
            const isActive = filter.dataset.galleryCategoryFilter === category;

            filter.setAttribute('aria-pressed', String(isActive));
            filter.classList.toggle('border-transparent', isActive);
            filter.classList.toggle('border-border-strong', !isActive);
            filter.classList.toggle('bg-action-primary', isActive);
            filter.classList.toggle('bg-bg-muted', !isActive);
            filter.classList.toggle('text-action-on-primary', isActive);
            filter.classList.toggle('text-text-secondary', !isActive);
        }

        for (const thumbnail of slides) {
            const isActive = Number(thumbnail.dataset.galleryIndex) === index;

            thumbnail.setAttribute('aria-pressed', String(isActive));
            thumbnail.classList.toggle('border-border-strong', isActive);
            thumbnail.classList.toggle('border-border-default', !isActive);
            thumbnail.classList.toggle('ring-2', isActive);
            thumbnail.classList.toggle('ring-action-primary', isActive);
            thumbnail.classList.toggle('opacity-60', !isActive);
        }

        updateModalPhotoSelection(index);
    };

    const setModalFilter = (category) => {
        for (const filter of modalFilters) {
            const isActive = filter.dataset.galleryModalFilter === category;

            filter.setAttribute('aria-pressed', String(isActive));
            filter.classList.toggle('border-transparent', isActive);
            filter.classList.toggle('border-border-strong', !isActive);
            filter.classList.toggle('bg-action-primary', isActive);
            filter.classList.toggle('bg-bg-muted', !isActive);
            filter.classList.toggle('text-action-on-primary', isActive);
            filter.classList.toggle('text-text-secondary', !isActive);
        }

        for (const photo of modalPhotos) {
            const isVisible = category === 'all' || photo.dataset.galleryCategory === category;

            photo.classList.toggle('hidden', !isVisible);
        }
    };

    const closeModal = () => {
        if (modal.classList.contains('hidden')) {
            return;
        }

        modal.classList.add('hidden');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
        lastFocusedElement?.focus();
    };

    modalTrigger.addEventListener('click', () => {
        if (slides.length === 0) {
            return;
        }

        lastFocusedElement = document.activeElement;
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
        setModalFilter('all');
        modalCloseButton.focus();
    });

    modalCloseButton.addEventListener('click', closeModal);
    gallery.querySelector('[data-gallery-backdrop]').addEventListener('click', closeModal);

    previousButton.addEventListener('click', () => {
        if (slides.length > 0) {
            setGallerySlide((activeIndex - 1 + slides.length) % slides.length);
        }
    });

    nextButton.addEventListener('click', () => {
        if (slides.length > 0) {
            setGallerySlide((activeIndex + 1) % slides.length);
        }
    });

    for (const slide of slides) {
        slide.addEventListener('click', () => {
            setGallerySlide(Number(slide.dataset.galleryIndex));
        });
    }

    for (const filter of categoryFilters) {
        filter.addEventListener('click', () => {
            const firstCategorySlide = slides.find(
                (slide) => slide.dataset.galleryCategory === filter.dataset.galleryCategoryFilter,
            );

            if (firstCategorySlide) {
                setGallerySlide(Number(firstCategorySlide.dataset.galleryIndex));
            }
        });
    }

    for (const filter of modalFilters) {
        filter.addEventListener('click', () => {
            setModalFilter(filter.dataset.galleryModalFilter);
        });
    }

    for (const photo of modalPhotos) {
        photo.addEventListener('click', () => {
            setGallerySlide(Number(photo.dataset.galleryModalIndex));
            closeModal();
        });
    }

    document.addEventListener('keydown', (event) => {
        if (modal.classList.contains('hidden')) {
            return;
        }

        if (event.key === 'Escape') {
            closeModal();

            return;
        }

        if (event.key !== 'Tab') {
            return;
        }

        const focusableElements = [...dialog.querySelectorAll('button:not(:disabled)')].filter(
            (element) => !element.classList.contains('hidden'),
        );
        const firstElement = focusableElements[0];
        const lastElement = focusableElements[focusableElements.length - 1];

        if (!firstElement || !lastElement) {
            event.preventDefault();
            dialog.focus();

            return;
        }

        if (event.shiftKey && document.activeElement === firstElement) {
            event.preventDefault();
            lastElement.focus();
        } else if (!event.shiftKey && document.activeElement === lastElement) {
            event.preventDefault();
            firstElement.focus();
        }
    });
}
