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
