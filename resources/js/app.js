import '../css/landing.css';
import './landing.js';
import './dashboard-charts.js';
import './location-picker.js';

const pageProgress = document.createElement('div');
pageProgress.className = 'page-progress';
pageProgress.setAttribute('aria-hidden', 'true');
document.body.append(pageProgress);

let progressResetTimer;
const bookingPollControllers = new Set();
const bookingPollRestarts = new Set();
let bookingPollingPaused = false;

const pauseBookingPolling = () => {
    bookingPollingPaused = true;
    bookingPollControllers.forEach((controller) => controller.abort());
};

const resumeBookingPolling = () => {
    bookingPollingPaused = false;
    bookingPollRestarts.forEach((restart) => restart());
};

const startPageProgress = () => {
    window.clearTimeout(progressResetTimer);
    pageProgress.classList.add('is-active');
    pageProgress.style.width = '72%';
    window.setTimeout(() => {
        if (pageProgress.classList.contains('is-active')) pageProgress.style.width = '88%';
    }, 350);
    progressResetTimer = window.setTimeout(resetPageProgress, 12000);
};
const resetPageProgress = () => {
    window.clearTimeout(progressResetTimer);
    pageProgress.classList.remove('is-active');
    pageProgress.style.width = '0';
};

document.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = event.target.closest?.('a[href]');
    if (!link || link.hasAttribute('download') || link.target.toLowerCase() === '_blank' || link.getAttribute('href').startsWith('#')) return;

    const url = new URL(link.href, window.location.href);
    if (url.origin !== window.location.origin || !['http:', 'https:'].includes(url.protocol)) return;
    if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;
    pauseBookingPolling();
    startPageProgress();
});

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || event.defaultPrevented) return;
    pauseBookingPolling();
    if (form.hasAttribute('data-no-loading') || form.target.toLowerCase() === '_blank'
        || form.method.toLowerCase() === 'dialog') return;
    if (form.dataset.loadingSubmitted === 'true') {
        event.preventDefault();
        return;
    }

    form.dataset.loadingSubmitted = 'true';
    const submitter = event.submitter instanceof HTMLElement
        ? event.submitter
        : form.querySelector('button[type="submit"], button:not([type]), input[type="submit"]');
    submitter?.setAttribute('aria-busy', 'true');
    submitter?.classList.add('is-submitting');
    startPageProgress();
});

window.addEventListener('pageshow', () => {
    resetPageProgress();
    resumeBookingPolling();
    document.querySelectorAll('form[data-loading-submitted="true"]').forEach((form) => {
        delete form.dataset.loadingSubmitted;
        form.querySelectorAll('[aria-busy="true"].is-submitting').forEach((submitter) => {
            submitter.removeAttribute('aria-busy');
            submitter.classList.remove('is-submitting');
        });
    });
});
window.addEventListener('pagehide', pauseBookingPolling);

document.querySelectorAll('img[loading="lazy"]').forEach((image) => {
    if (image.complete) return;
    image.classList.add('is-image-loading');
    image.addEventListener('load', () => image.classList.remove('is-image-loading'), { once: true });
    image.addEventListener('error', () => image.classList.remove('is-image-loading'), { once: true });
});

const registrationRole = document.querySelector('[data-registration-role]');
const googleAuthLink = document.querySelector('[data-google-auth-link]');
const updateGoogleAuthRole = () => {
    if (!registrationRole || !googleAuthLink) return;
    const url = new URL(googleAuthLink.href, window.location.origin);
    url.searchParams.set('role', registrationRole.value);
    googleAuthLink.href = url.toString();
};
registrationRole?.addEventListener('change', updateGoogleAuthRole);
updateGoogleAuthRole();

if ('serviceWorker' in navigator && (window.isSecureContext || ['localhost', '127.0.0.1'].includes(window.location.hostname))) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch((error) => {
            console.warn('FoTook offline support could not start:', error);
        });
    });
}

const mobileSidebarToggle = document.querySelector('[data-mobile-sidebar-toggle]');
const mobileSidebarBackdrop = document.querySelector('[data-mobile-sidebar-backdrop]');
const mobileSidebarClose = document.querySelector('[data-mobile-sidebar-close]');
const workspaceSidebar = document.querySelector('#workspace-sidebar');
const setMobileSidebarOpen = (isOpen) => {
    document.body.classList.toggle('mobile-sidebar-open', isOpen);
    mobileSidebarBackdrop.hidden = !isOpen;
    mobileSidebarToggle.setAttribute('aria-expanded', String(isOpen));
    if (!isOpen) mobileSidebarToggle.focus();
};

mobileSidebarToggle?.addEventListener('click', () => {
    setMobileSidebarOpen(mobileSidebarToggle.getAttribute('aria-expanded') !== 'true');
});
mobileSidebarBackdrop?.addEventListener('click', () => setMobileSidebarOpen(false));
mobileSidebarClose?.addEventListener('click', () => setMobileSidebarOpen(false));
workspaceSidebar?.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => {
        if (window.matchMedia('(max-width: 768px)').matches) setMobileSidebarOpen(false);
    });
});
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && document.body.classList.contains('mobile-sidebar-open')) {
        setMobileSidebarOpen(false);
    }
});

document.querySelectorAll('[data-notification-menu]').forEach((menu) => {
    const toggle = menu.querySelector('[data-notification-toggle]');
    const popover = menu.querySelector('[data-notification-popover]');
    const close = () => {
        popover.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
    };

    toggle.addEventListener('click', () => {
        popover.hidden = !popover.hidden;
        toggle.setAttribute('aria-expanded', String(!popover.hidden));
    });
    document.addEventListener('pointerdown', (event) => {
        if (!menu.contains(event.target)) close();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') close();
    });
});

document.querySelectorAll('[data-discovery-filters]').forEach((panel) => {
    const trigger = panel.querySelector('summary');
    const close = (restoreFocus = false) => {
        if (!panel.open || panel.classList.contains('is-closing')) return;
        panel.classList.add('is-closing');
        const finish = () => {
            panel.open = false;
            panel.classList.remove('is-closing');
            if (restoreFocus) trigger.focus();
        };
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            finish();
        } else {
            window.setTimeout(finish, 140);
        }
    };

    panel.querySelector('[data-discovery-filter-close]')?.addEventListener('click', () => close(true));
    trigger.addEventListener('click', (event) => {
        if (panel.open) {
            event.preventDefault();
            close();
        }
    });
    document.addEventListener('pointerdown', (event) => {
        if (!panel.contains(event.target)) close();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && panel.open) {
            event.preventDefault();
            close(true);
        }
    });
});

document.querySelectorAll('.ai-match-panel').forEach((panel) => {
    const trigger = panel.querySelector('summary');
    const close = (restoreFocus = false) => {
        panel.open = false;
        if (restoreFocus) trigger.focus();
    };

    panel.querySelector('[data-ai-match-close]')?.addEventListener('click', () => close(true));
    document.addEventListener('pointerdown', (event) => {
        if (panel.open && !panel.contains(event.target)) close();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && panel.open) {
            close(true);
        }
    });
});

document.querySelectorAll('[data-table-search]').forEach((input) => {
    input.addEventListener('input', () => {
        const query = input.value.trim().toLowerCase();
        const table = input.closest('.panel')?.querySelector('[data-filter-table]');
        table?.querySelectorAll('tbody tr').forEach((row) => {
            row.hidden = !row.textContent?.toLowerCase().includes(query);
        });
    });
});

document.querySelectorAll('[data-booking-dialog-open]').forEach((button) => {
    const dialog = document.getElementById(button.dataset.bookingDialogOpen);
    button.addEventListener('click', () => dialog?.showModal());
    dialog?.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
});

document.querySelectorAll('[data-account-dialog-open]').forEach((button) => {
    const dialog = document.getElementById(button.dataset.accountDialogOpen);
    button.addEventListener('click', () => dialog?.showModal());
    dialog?.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
});

document.querySelectorAll('[data-copy-email]').forEach((button) => {
    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(button.dataset.copyEmail);
            button.textContent = 'Copied';
            window.setTimeout(() => { button.textContent = 'Copy'; }, 1500);
        } catch (error) {
            console.error('Could not copy email:', error);
        }
    });
});

document.querySelectorAll('[data-package-dialog-open]').forEach((button) => {
    const dialog = document.getElementById(button.dataset.packageDialogOpen);
    button.addEventListener('click', () => dialog?.showModal());
    dialog?.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
});

document.querySelectorAll('[data-portfolio-upload-dialog]').forEach((dialog) => {
    document.querySelector('[data-portfolio-upload-open]')?.addEventListener('click', () => dialog.showModal());
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
    if (dialog.dataset.openOnError === 'true') dialog.showModal();
});

document.querySelectorAll('[data-complaint-workspace]').forEach((workspace) => {
    workspace.querySelectorAll('[data-complaint-select]').forEach((button) => {
        button.addEventListener('click', () => {
            const complaintId = button.dataset.complaintSelect;
            workspace.querySelectorAll('[data-complaint-select]').forEach((item) => {
                const selected = item === button;
                item.classList.toggle('selected', selected);
                item.setAttribute('aria-pressed', String(selected));
            });
            workspace.querySelectorAll('[data-complaint-details]').forEach((details) => {
                details.hidden = details.dataset.complaintDetails !== complaintId;
            });
        });
    });
});

document.querySelectorAll('[data-ai-match]').forEach((form) => {
    const file = form.querySelector('[data-ai-reference]');
    const detected = form.querySelector('[data-ai-detected]');
    const subject = form.querySelector('[data-ai-subject]');
    const mood = form.querySelector('[data-ai-mood]');
    const swatches = form.querySelector('[data-ai-swatches]');
    const status = form.querySelector('[data-ai-status]');
    const results = form.parentElement.querySelector('[data-ai-results]');
    const submit = form.querySelector('[data-ai-submit]');
    const discoverForm = document.querySelector('.discovery-toolbar');
    const filterSummary = form.parentElement.querySelector('[data-ai-filter-summary]');
    const filterCount = form.parentElement.querySelector('[data-ai-filter-count]');
    const filterNames = new Set(['location', 'lat', 'lng', 'style', 'min_price', 'max_price', 'min_rating', 'available_on']);
    const queryNames = new Set(['q', ...filterNames]);
    const submitLabel = submit.textContent;
    const requestHeaders = () => ({
        Accept: 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
    });

    const renderSwatches = (container, profile) => {
        container.replaceChildren();
        profile?.swatches?.forEach((swatch) => {
            const chip = document.createElement('i');
            chip.title = swatch.hex;
            chip.style.backgroundColor = swatch.hex;
            container.append(chip);
        });
    };
    const readResponse = async (response) => {
        const body = await response.text();
        let payload = {};
        try {
            payload = body ? JSON.parse(body) : {};
        } catch {
            payload = {};
        }
        if (!response.ok) {
            const validationError = Object.values(payload.errors ?? {}).flat()[0];
            throw new Error(validationError || payload.message || response.statusText || `Request failed (${response.status}).`);
        }
        return payload;
    };
    const showError = (error, fallback) => {
        console.error('AI Match request failed:', error);
        status.classList.add('is-error');
        status.textContent = `Could not analyze image: ${error.message || fallback}`;
    };
    const activeDiscoverFilters = () => {
        if (!discoverForm) return [];
        return [...new FormData(discoverForm)].filter(([name, value]) => queryNames.has(name) && String(value).trim() !== '');
    };
    const updateFilterSummary = () => {
        const count = new Set(activeDiscoverFilters().map(([name]) => ['location', 'lat', 'lng'].includes(name) ? 'location' : name)).size;
        filterSummary.hidden = count === 0;
        filterCount.textContent = `Filtered by ${count} active ${count === 1 ? 'filter' : 'filters'}.`;
    };
    const appendDiscoverFilters = (data) => {
        activeDiscoverFilters().forEach(([name, value]) => data.set(name, value));
    };
    const clearDiscoverFilters = () => {
        if (!discoverForm) return;
        for (const name of filterNames) {
            discoverForm.querySelectorAll(`[name="${name}"]`).forEach((input) => {
                input.value = '';
            });
        }
        const url = new URL(window.location.href);
        filterNames.forEach((name) => url.searchParams.delete(name));
        window.history.replaceState({}, '', url);
        updateFilterSummary();
    };
    discoverForm?.addEventListener('input', updateFilterSummary);
    discoverForm?.addEventListener('change', updateFilterSummary);
    updateFilterSummary();

    results.addEventListener('click', (event) => {
        if (event.target.closest('[data-ai-clear-rerun]')) {
            clearDiscoverFilters();
            form.requestSubmit();
        }
    });

    file?.addEventListener('change', async () => {
        if (!file.files?.length) return;
        const data = new FormData(form);
        data.set('preview', '1');
        status.textContent = 'Analyzing reference photo…';
        try {
            const response = await fetch(form.action, { method: 'POST', body: data, headers: requestHeaders() });
            const analysis = await readResponse(response);
            subject.textContent = analysis.detected_subject || 'Subject unavailable';
            mood.textContent = analysis.mood_label || 'Pending color analysis';
            form.elements.subject_override.value = analysis.detected_subject;
            renderSwatches(swatches, analysis.color_profile);
            detected.hidden = false;
            status.classList.remove('is-error');
            status.textContent = '';
        } catch (error) {
            showError(error, 'Could not analyze this photo. Try another image.');
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        submit.disabled = true;
        submit.textContent = 'Matching...';
        submit.setAttribute('aria-busy', 'true');
        status.classList.remove('is-error');
        status.textContent = 'Finding matching portfolios…';
        results.replaceChildren();
        try {
            const formData = new FormData(form);
            appendDiscoverFilters(formData);
            const response = await fetch('/customer/discover/ai-match', { method: 'POST', headers: requestHeaders(), body: formData });
            const data = await readResponse(response);
            subject.textContent = data.analysis.detected_subject || 'Subject unavailable';
            mood.textContent = data.analysis.mood_label || 'Pending color analysis';
            detected.hidden = false;
            renderSwatches(swatches, data.analysis.color_profile);
            const matches = Array.isArray(data.matches) ? data.matches : [];
            matches.forEach((match) => {
                const card = document.createElement('article');
                card.className = 'ai-match-card';
                const image = document.createElement('img');
                image.src = match.image_url;
                image.alt = match.title;
                const thumbnail = document.createElement('a');
                thumbnail.href = match.url;
                thumbnail.append(image);
                const copy = document.createElement('div');
                copy.className = 'ai-match-result-copy';
                const heading = document.createElement('div');
                heading.className = 'ai-match-result-heading';
                const name = document.createElement('a');
                name.href = match.url;
                name.className = 'ai-match-photographer';
                name.textContent = match.name;
                const score = document.createElement('span');
                score.className = 'ai-match-score';
                score.textContent = `${match.match}% match`;
                heading.append(name, score);
                const badges = document.createElement('p');
                badges.textContent = `${match.subject || 'Subject unavailable'} · ${match.mood || 'Pending color analysis'}`;
                badges.className = 'ai-tag';
                const colors = document.createElement('div');
                colors.className = 'ai-swatches';
                renderSwatches(colors, match.color_profile);
                copy.append(heading, badges, colors);
                card.append(thumbnail, copy);
                results.append(card);
            });
            if (!matches.length) {
                const empty = document.createElement('div');
                empty.className = 'ai-match-empty';
                const message = document.createElement('p');
                message.textContent = 'No photographers match both your reference photo and active filters.';
                empty.append(message);
                if (activeDiscoverFilters().length > 0) {
                    const clear = document.createElement('button');
                    clear.type = 'button';
                    clear.className = 'button button-outline';
                    clear.dataset.aiClearRerun = '';
                    clear.textContent = 'Clear filters & re-run';
                    empty.append(clear);
                }
                results.append(empty);
            }
            status.textContent = '';
        } catch (error) {
            showError(error, 'Matching failed. Check the image and try again.');
        } finally {
            submit.disabled = false;
            submit.textContent = submitLabel;
            submit.removeAttribute('aria-busy');
        }
    });
});

document.querySelectorAll('[data-photo-drop]').forEach((zone) => {
    const input = zone.querySelector('[data-photo-files]');
    const label = zone.querySelector('[data-photo-drop-label]');
    const preview = zone.querySelector('[data-photo-preview]');
    let previewUrl = null;
    const updateLabel = () => {
        const file = input.files[0];
        label.textContent = file ? file.name : 'Choose one photo (up to 20 MB)';
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = file ? URL.createObjectURL(file) : null;
        preview.src = previewUrl || '';
        preview.hidden = !previewUrl;
    };
    input.addEventListener('change', updateLabel);
    zone.addEventListener('dragover', (event) => {
        event.preventDefault();
        zone.classList.add('is-dragging');
    });
    zone.addEventListener('dragleave', () => zone.classList.remove('is-dragging'));
    zone.addEventListener('drop', (event) => {
        event.preventDefault();
        zone.classList.remove('is-dragging');
        if (event.dataTransfer?.files.length) {
            const transfer = new DataTransfer();
            transfer.items.add(event.dataTransfer.files[0]);
            input.files = transfer.files;
            updateLabel();
        }
    });
});

document.querySelectorAll('input[name="package_id"]').forEach((input) => {
    const updateSummary = () => {
        const selected = document.querySelector('input[name="package_id"]:checked');
        if (!selected) return;

        document.querySelectorAll('input[name="package_id"]').forEach((choice) => {
            choice.closest('.package-option')?.classList.toggle('selected', choice === selected);
        });
        document.querySelector('[data-booking-picker]')?.dispatchEvent(new Event('booking-package-change'));

        const price = Number(selected.dataset.price);
        const fee = Math.round(price * 5) / 100;
        const format = (amount) => `MYR ${amount.toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
        document.querySelector('[data-selected-price]')?.replaceChildren(format(price));
        document.querySelector('[data-service-fee]')?.replaceChildren(format(fee));
        document.querySelector('[data-total-price]')?.replaceChildren(format(price + fee));
    };

    input.addEventListener('change', updateSummary);
    updateSummary();
});

document.querySelectorAll('[data-booking-picker]').forEach((picker) => {
    const dateInput = picker.querySelector('[data-booking-date]');
    const timeSelect = picker.querySelector('[data-booking-time]');
    const startsAtInput = picker.querySelector('[data-booking-start]');
    const submitButton = picker.querySelector('[data-booking-submit]');
    const calendar = picker.querySelector('[data-booking-calendar]');
    const monthLabel = picker.querySelector('[data-booking-month-label]');
    const feedback = picker.querySelector('[data-booking-calendar-feedback]');
    const bookedTimesLabel = picker.querySelector('[data-booking-booked-times]');
    const schedule = JSON.parse(picker.dataset.schedule || '{}');
    const blocked = JSON.parse(picker.dataset.blocked || '[]');
    const minBookingAt = new Date(picker.dataset.minBookingAt);
    const bookingBufferMs = 60 * 60 * 1000;
    const selectedPackage = () => document.querySelector('input[name="package_id"]:checked');
    const updateSubmitButton = () => {
        const blocked = !startsAtInput.value || !selectedPackage() || submitButton.dataset.coverageInvalid === 'true';
        submitButton.disabled = blocked;
        submitButton.classList.toggle('coverage-blocked', submitButton.dataset.coverageInvalid === 'true');
    };
    let visibleMonth = new Date(minBookingAt.getFullYear(), minBookingAt.getMonth(), 1);
    const parseBookedTime = (value) => new Date(value.slice(0, 19));

    const slotsForDay = (day, duration) => {
        const date = new Date(`${day}T00:00:00`);
        const daySchedule = schedule[date.getDay()];
        if (blocked.some((slot) => slot.status === 'unavailable' && slot.start.slice(0, 10) === day)) return [];
        let startMinute = 0;
        let endMinute = 24 * 60;
        if (picker.dataset.mode === 'custom') {
            if (!daySchedule?.enabled) return [];
            const [startHour, startPart] = daySchedule.start.split(':').map(Number);
            const [endHour, endPart] = daySchedule.end.split(':').map(Number);
            startMinute = Math.ceil((startHour * 60 + startPart) / 60) * 60;
            endMinute = endHour * 60 + endPart;
        }

        const times = [];
        for (let minute = startMinute; minute + duration <= endMinute; minute += 60) {
            const hour = String(Math.floor(minute / 60)).padStart(2, '0');
            const part = String(minute % 60).padStart(2, '0');
            const value = `${day}T${hour}:${part}`;
            const starts = new Date(value);
            const ends = new Date(starts.getTime() + duration * 60000);
            const bufferedStart = new Date(starts.getTime() - bookingBufferMs);
            const bufferedEnd = new Date(ends.getTime() + bookingBufferMs);
            const overlapsBooking = blocked.some((slot) => slot.status === 'booked' && parseBookedTime(slot.start) < bufferedEnd && parseBookedTime(slot.end) > bufferedStart);
            if (starts >= minBookingAt && !overlapsBooking) times.push({ value, starts });
        }

        return times;
    };

    const updateBookedTimes = (day) => {
        const dayStart = new Date(`${day}T00:00:00`);
        const dayEnd = new Date(dayStart.getTime() + 24 * 60 * 60 * 1000);
        const times = [...new Set(blocked.filter((slot) => {
            return slot.status === 'booked' && parseBookedTime(slot.start) < dayEnd && parseBookedTime(slot.end) > dayStart;
        }).map((slot) => {
            const start = parseBookedTime(slot.start).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
            const end = parseBookedTime(slot.end).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
            return `${start}–${end}`;
        }))];
        bookedTimesLabel.hidden = !day || times.length === 0;
        bookedTimesLabel.textContent = times.length ? `Photographer already booked: ${times.join(', ')}` : '';
    };

    const updateTimes = () => {
        const day = dateInput.value;
        const packageChoice = selectedPackage();
        const duration = Number(packageChoice?.dataset.duration) || 60;
        updateBookedTimes(day);
        timeSelect.replaceChildren(new Option(day ? 'Select a time' : 'Choose a date first', ''));
        startsAtInput.value = '';
        updateSubmitButton();
        timeSelect.disabled = !day || !packageChoice;
        if (!day || !packageChoice) return;

        const times = slotsForDay(day, duration);
        for (const time of times) timeSelect.add(new Option(time.starts.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }), time.value));
        if (!times.length) timeSelect.replaceChildren(new Option('No available times', ''));
    };

    const dateStatus = (day) => {
        const date = new Date(`${day}T00:00:00`);
        if (blocked.some((slot) => slot.status === 'unavailable' && slot.start.slice(0, 10) === day)) return 'unavailable';
        if (picker.dataset.mode === 'custom' && !schedule[date.getDay()]?.enabled) return 'unavailable';
        const duration = Number(selectedPackage()?.dataset.duration) || 15;
        const times = slotsForDay(day, duration);
        if (times.length) return 'available';
        return blocked.some((slot) => slot.status === 'booked' && slot.start.slice(0, 10) === day) ? 'booked' : 'unavailable';
    };

    const renderCalendar = () => {
        const year = visibleMonth.getFullYear();
        const month = visibleMonth.getMonth();
        monthLabel.textContent = visibleMonth.toLocaleDateString([], { month: 'long', year: 'numeric' });
        calendar.replaceChildren();
        const offset = (new Date(year, month, 1).getDay() + 6) % 7;
        for (let blank = 0; blank < offset; blank++) {
            const emptyDay = document.createElement('span');
            emptyDay.className = 'customer-calendar-blank';
            emptyDay.setAttribute('aria-hidden', 'true');
            calendar.append(emptyDay);
        }

        const dayCount = new Date(year, month + 1, 0).getDate();
        for (let number = 1; number <= dayCount; number++) {
            const day = `${year}-${String(month + 1).padStart(2, '0')}-${String(number).padStart(2, '0')}`;
            const status = dateStatus(day);
            const hasBookedSlots = blocked.some((slot) => slot.status === 'booked' && slot.start.slice(0, 10) === day);
            const button = document.createElement('button');
            button.type = 'button';
            button.className = `customer-calendar-day calendar-${status}${day === dateInput.value ? ' is-selected' : ''}`;
            button.disabled = status === 'unavailable';
            button.title = status === 'booked' ? 'Booked — select to view booked times' : status === 'unavailable' ? 'Unavailable — outside working hours or blocked' : hasBookedSlots ? 'Some times are booked; select a remaining time' : 'Available';
            button.setAttribute('aria-label', `${new Date(`${day}T00:00:00`).toLocaleDateString([], { weekday: 'long', month: 'long', day: 'numeric' })}: ${status}${hasBookedSlots ? ', some times booked' : ''}`);
            button.setAttribute('aria-pressed', String(day === dateInput.value));
            const numberLabel = document.createElement('span');
            numberLabel.textContent = String(number);
            button.append(numberLabel);
            if (status === 'booked' || (status === 'available' && hasBookedSlots)) {
                const bookedLabel = document.createElement('small');
                bookedLabel.textContent = status === 'booked' ? 'Booked' : 'Booked times';
                button.append(bookedLabel);
            }
            button.addEventListener('click', () => {
                dateInput.value = day;
                updateTimes();
                renderCalendar();
                feedback.textContent = selectedPackage() ? 'Choose an available start time.' : 'Date selected. Choose a package to see available times.';
            });
            calendar.append(button);
        }

        const minMonth = new Date(minBookingAt.getFullYear(), minBookingAt.getMonth(), 1);
        picker.querySelector('[data-booking-month-prev]').disabled = visibleMonth <= minMonth;
    };

    dateInput?.addEventListener('change', updateTimes);
    timeSelect?.addEventListener('change', () => {
        startsAtInput.value = timeSelect.value;
        updateSubmitButton();
    });
    picker.addEventListener('booking-package-change', () => {
        updateTimes();
        renderCalendar();
    });
    picker.querySelector('[data-booking-month-prev]')?.addEventListener('click', () => {
        visibleMonth = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() - 1, 1);
        renderCalendar();
    });
    picker.querySelector('[data-booking-month-next]')?.addEventListener('click', () => {
        visibleMonth = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() + 1, 1);
        renderCalendar();
    });
    updateTimes();
    renderCalendar();
});

document.querySelector('[data-weekly-hours]')?.closest('[data-availability-manager]')?.querySelectorAll('input[name="availability_mode"]').forEach((input) => {
    input.addEventListener('change', () => {
        const panel = document.querySelector('[data-weekly-hours]');
        panel.hidden = input.value !== 'custom';
    });
});

document.querySelector('[data-calendar-month]')?.addEventListener('change', (event) => {
    window.location.search = new URLSearchParams({ month: event.currentTarget.value });
});

document.querySelectorAll('.calendar-day input[name="unavailable_dates[]"]').forEach((input) => {
    input.addEventListener('change', () => {
        const day = input.closest('.calendar-day');
        day?.classList.toggle('unavailable-day', input.checked);
        const status = day?.querySelector('small');
        if (status) status.textContent = input.checked ? 'Unavailable' : 'Open';
    });
});

const updateExpirationCountdowns = () => {
    let needsRefresh = false;
    document.querySelectorAll('[data-expiry-countdown]').forEach((element) => {
        const expiresAt = new Date(element.dataset.expiryCountdown).getTime();
        const remaining = expiresAt - Date.now();
        if (!Number.isFinite(expiresAt)) return;
        if (remaining <= 0) {
            element.textContent = 'expired — refreshing';
            needsRefresh = true;
            return;
        }

        const totalMinutes = Math.floor(remaining / 60000);
        const days = Math.floor(totalMinutes / 1440);
        const hours = Math.floor((totalMinutes % 1440) / 60);
        const minutes = totalMinutes % 60;
        const timeLeft = days > 0 ? `${days}d ${hours}h` : `${hours}h ${String(minutes).padStart(2, '0')}m`;
        element.textContent = `${element.dataset.countdownLabel || 'Time remaining'} ${timeLeft}`;
        element.classList.toggle('expiry-soon', remaining < 12 * 60 * 60 * 1000);
    });

    if (needsRefresh) window.location.reload();
};

if (document.querySelector('[data-expiry-countdown]')) {
    updateExpirationCountdowns();
    window.setInterval(updateExpirationCountdowns, 30000);
}

document.addEventListener('click', (event) => {
    const toggle = event.target instanceof Element ? event.target.closest('[data-profile-image-menu-toggle]') : null;
    if (!toggle) return;

    event.stopPropagation();
    const control = toggle.closest('[data-profile-image-control]');
    const menu = control?.querySelector('[data-profile-image-menu]');
    if (!control || !menu) return;
    const isOpen = !menu.hidden;
    menu.hidden = isOpen;
    control.querySelectorAll('[data-profile-image-menu-toggle]').forEach((button) => button.setAttribute('aria-expanded', String(!isOpen)));
});

document.querySelectorAll('[data-profile-image-control]').forEach((control) => {
    const input = control.querySelector('[data-profile-image-input]');
    const menu = control.querySelector('[data-profile-image-menu]');
    const toggles = control.querySelectorAll('[data-profile-image-menu-toggle]');
    const viewButton = control.querySelector('[data-profile-image-view]');
    const changeButton = control.querySelector('[data-profile-image-change]');
    const preview = control.querySelector('[data-profile-image-preview]');
    const initial = control.querySelector('[data-profile-image-initial]');
    const error = control.querySelector('[data-profile-image-error]');
    const originalSource = preview?.getAttribute('src') || '';
    let previewObjectUrl = null;

    if (!input || !menu || !changeButton || !preview || !error) return;

    const closeMenu = () => {
        menu.hidden = true;
        toggles.forEach((button) => button.setAttribute('aria-expanded', 'false'));
    };

    changeButton.addEventListener('click', (event) => {
        event.stopPropagation();
        closeMenu();
    });

    changeButton.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' && event.key !== ' ') return;
        event.preventDefault();
        closeMenu();
        input.click();
    });

    viewButton.addEventListener('click', (event) => {
        event.stopPropagation();
        const dialog = control.closest('form')?.parentElement?.querySelector('[data-profile-image-lightbox]')
            || document.querySelector('[data-profile-image-lightbox]');
        const image = dialog?.querySelector('[data-profile-image-lightbox-image]');
        if (!dialog || !image || !preview?.src) return;
        image.src = preview.src;
        image.alt = preview.alt;
        dialog.showModal();
        closeMenu();
    });

    input.addEventListener('change', () => {
        const file = input.files?.[0];
        if (!file) return;
        closeMenu();

        const maxBytes = Number(input.dataset.maxBytes);
        const maxMegabytes = Math.round(maxBytes / 1024 / 1024);
        const supportedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!supportedTypes.includes(file.type) || file.size > maxBytes) {
            error.textContent = !supportedTypes.includes(file.type)
                ? 'Choose a JPG, PNG, or WebP image.'
                : `Image must be ${maxMegabytes} MB or smaller.`;
            error.hidden = false;
            input.value = '';
            if (previewObjectUrl) URL.revokeObjectURL(previewObjectUrl);
            previewObjectUrl = null;
            preview.src = originalSource;
            preview.hidden = !originalSource;
            if (initial) initial.hidden = Boolean(originalSource);
            viewButton.hidden = !originalSource;
            return;
        }

        error.textContent = '';
        error.hidden = true;
        if (previewObjectUrl) URL.revokeObjectURL(previewObjectUrl);
        previewObjectUrl = URL.createObjectURL(file);
        preview.src = previewObjectUrl;
        preview.hidden = false;
        preview.alt = `${file.name} preview`;
        if (initial) initial.hidden = true;
        if (viewButton) viewButton.hidden = false;
        const unsaved = control.closest('form')?.querySelector('[data-profile-image-unsaved]');
        if (unsaved) unsaved.hidden = false;
    });
});

document.addEventListener('pointerdown', (event) => {
    document.querySelectorAll('[data-profile-image-control]').forEach((control) => {
        if (!control.contains(event.target)) {
            const menu = control.querySelector('[data-profile-image-menu]');
            if (menu) menu.hidden = true;
            control.querySelectorAll('[data-profile-image-menu-toggle]').forEach((button) => button.setAttribute('aria-expanded', 'false'));
        }
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        document.querySelectorAll('[data-profile-image-menu]').forEach((menu) => {
            menu.hidden = true;
            menu.closest('[data-profile-image-control]')?.querySelectorAll('[data-profile-image-menu-toggle]').forEach((button) => button.setAttribute('aria-expanded', 'false'));
        });
    }
});

document.querySelectorAll('[data-profile-image-lightbox]').forEach((dialog) => {
    dialog.querySelector('[data-profile-image-lightbox-close]')?.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
});

document.querySelectorAll('[data-booking-live]').forEach((booking) => {
    let pollTimer;
    let controller;

    const schedulePoll = (delay = 30000) => {
        window.clearTimeout(pollTimer);
        if (!bookingPollingPaused && document.visibilityState === 'visible') {
            pollTimer = window.setTimeout(pollBooking, delay);
        }
    };

    const pollBooking = async () => {
        if (controller || bookingPollingPaused || document.visibilityState !== 'visible') {
            return;
        }

        controller = new AbortController();
        bookingPollControllers.add(controller);
        try {
            const response = await fetch(booking.dataset.bookingLive, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                signal: controller.signal,
            });
            if (!response.ok) return;
            const state = await response.json();
            if (state.status !== booking.dataset.status || state.payment_status !== booking.dataset.paymentStatus) {
                window.location.reload();
            }
        } catch {
            // A later poll will retry transient network failures.
        } finally {
            bookingPollControllers.delete(controller);
            controller = null;
            schedulePoll();
        }
    };

    const restart = () => schedulePoll(0);
    bookingPollRestarts.add(restart);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState !== 'visible') {
            window.clearTimeout(pollTimer);
            controller?.abort();
        } else {
            schedulePoll(0);
        }
    });
    schedulePoll(0);
});

const landingMarquee = document.querySelector('.landing-marquee');

if (landingMarquee) {
    const landingMarqueeTrack = landingMarquee.querySelector('.landing-marquee-track');
    let marqueeIsInView = true;

    const updateLandingMarquee = () => {
        landingMarqueeTrack.style.animationPlayState = document.hidden || !marqueeIsInView ? 'paused' : '';
    };

    document.addEventListener('visibilitychange', updateLandingMarquee);
    new IntersectionObserver(([entry]) => {
        marqueeIsInView = entry.isIntersecting;
        updateLandingMarquee();
    }).observe(landingMarquee);
}
