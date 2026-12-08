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

document.querySelectorAll('[data-package-dialog-open]').forEach((button) => {
    const dialog = document.getElementById(button.dataset.packageDialogOpen);
    button.addEventListener('click', () => dialog?.showModal());
    dialog?.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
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
        const payload = await response.json().catch(() => ({}));
        if (!response.ok) {
            const validationError = Object.values(payload.errors ?? {}).flat()[0];
            throw new Error(validationError || payload.message || `Request failed (${response.status}).`);
        }
        return payload;
    };

    file?.addEventListener('change', async () => {
        if (!file.files?.length) return;
        const data = new FormData(form);
        data.set('preview', '1');
        status.textContent = 'Analyzing reference photo…';
        try {
            const response = await fetch(form.action, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
            const analysis = await readResponse(response);
            subject.textContent = analysis.detected_subject;
            mood.textContent = analysis.mood_label;
            form.elements.subject_override.value = analysis.detected_subject;
            renderSwatches(swatches, analysis.color_profile);
            detected.hidden = false;
            status.textContent = '';
        } catch (error) {
            status.textContent = error.message || 'Could not analyze this photo. Try another image.';
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        status.textContent = 'Finding matching portfolios…';
        results.replaceChildren();
        try {
            const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
            const data = await readResponse(response);
            subject.textContent = data.analysis.detected_subject;
            mood.textContent = data.analysis.mood_label;
            detected.hidden = false;
            renderSwatches(swatches, data.analysis.color_profile);
            data.matches.forEach((match) => {
                const card = document.createElement('article');
                card.className = 'ai-match-card';
                const image = document.createElement('img');
                image.src = match.image_url;
                image.alt = match.title;
                const thumbnail = document.createElement('a');
                thumbnail.href = match.url;
                thumbnail.append(image);
                const copy = document.createElement('div');
                const name = document.createElement('a');
                name.href = match.url;
                name.className = 'ai-match-photographer';
                name.textContent = `${match.name} · ${match.match}% match`;
                const badges = document.createElement('p');
                badges.textContent = `${match.subject || 'Subject unavailable'} · ${match.mood || 'Vibe unavailable'}`;
                badges.className = 'ai-tag';
                const colors = document.createElement('div');
                colors.className = 'ai-swatches';
                renderSwatches(colors, match.color_profile);
                copy.append(name, badges, colors);
                card.append(thumbnail, copy);
                results.append(card);
            });
            if (!data.matches.length) results.textContent = 'No analyzed portfolios are available yet.';
            status.textContent = '';
        } catch (error) {
            status.textContent = error.message || 'Matching failed. Check the image and try again.';
        }
    });
});

document.querySelectorAll('[data-photo-drop]').forEach((zone) => {
    const input = zone.querySelector('[data-photo-files]');
    const label = zone.querySelector('[data-photo-drop-label]');
    const updateLabel = () => {
        label.textContent = input.files.length ? `${input.files.length} photo(s) selected` : 'Drop photos here or choose files (up to 20)';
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
            input.files = event.dataTransfer.files;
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
    const schedule = JSON.parse(picker.dataset.schedule || '{}');
    const blocked = JSON.parse(picker.dataset.blocked || '[]');
    const minBookingAt = new Date(picker.dataset.minBookingAt);
    const selectedPackage = () => document.querySelector('input[name="package_id"]:checked');
    let visibleMonth = new Date(minBookingAt.getFullYear(), minBookingAt.getMonth(), 1);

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
            startMinute = startHour * 60 + startPart;
            endMinute = endHour * 60 + endPart;
        }

        const times = [];
        for (let minute = startMinute; minute + duration <= endMinute; minute += 30) {
            const hour = String(Math.floor(minute / 60)).padStart(2, '0');
            const part = String(minute % 60).padStart(2, '0');
            const value = `${day}T${hour}:${part}`;
            const starts = new Date(value);
            const ends = new Date(starts.getTime() + duration * 60000);
            const overlapsBooking = blocked.some((slot) => slot.status === 'booked' && new Date(slot.start) < ends && new Date(slot.end) > starts);
            if (starts >= minBookingAt && !overlapsBooking) times.push({ value, starts });
        }

        return times;
    };

    const updateTimes = () => {
        const day = dateInput.value;
        const packageChoice = selectedPackage();
        const duration = Number(packageChoice?.dataset.duration) || 60;
        timeSelect.replaceChildren(new Option(day ? 'Select a time' : 'Choose a date first', ''));
        startsAtInput.value = '';
        submitButton.disabled = true;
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
            button.disabled = status !== 'available';
            button.title = status === 'booked' ? 'Booked — no times remain' : status === 'unavailable' ? 'Unavailable — outside working hours or blocked' : hasBookedSlots ? 'Some times are booked; select a remaining time' : 'Available';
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
        submitButton.disabled = !startsAtInput.value;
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

document.querySelectorAll('[data-booking-live]').forEach((booking) => {
    const pollBooking = async () => {
        if (document.hidden) {
            return;
        }

        try {
            const response = await fetch(booking.dataset.bookingLive, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!response.ok) {
                return;
            }

            const state = await response.json();
            if (state.status !== booking.dataset.status) {
                window.location.reload();
            }
        } catch {
            // A later poll will retry transient network failures.
        }
    };

    window.setInterval(pollBooking, 5000);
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
