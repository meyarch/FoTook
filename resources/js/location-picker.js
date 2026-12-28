let mapsPromise;

function loadMaps(key) {
    if (!mapsPromise) {
        mapsPromise = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            const params = new URLSearchParams({ key, libraries: 'places', v: 'weekly' });
            script.src = `https://maps.googleapis.com/maps/api/js?${params}`;
            script.async = true;
            script.onload = () => resolve(window.google.maps);
            script.onerror = reject;
            document.head.append(script);
        });
    }
    return mapsPromise;
}

function distanceKm(first, second) {
    const radians = (degrees) => degrees * Math.PI / 180;
    const a = Math.sin(radians(second.lat - first.lat) / 2) ** 2
        + Math.cos(radians(first.lat)) * Math.cos(radians(second.lat))
        * Math.sin(radians(second.lng - first.lng) / 2) ** 2;
    return 12742 * Math.asin(Math.sqrt(Math.min(1, Math.max(0, a))));
}

document.querySelectorAll('[data-location-picker]').forEach((picker) => {
    const input = picker.querySelector('[data-location-input]');
    const latitude = picker.querySelector('[data-location-lat]');
    const longitude = picker.querySelector('[data-location-lng]');
    const suggestions = picker.querySelector('[data-location-suggestions]');
    const message = picker.querySelector('[data-location-message]');
    const coverageError = picker.querySelector('[data-coverage-error]');
    const mapElement = picker.querySelector('[data-location-map]');
    const radius = picker.querySelector('[data-location-radius]');
    const currentLocation = picker.querySelector('[data-location-current]');
    const findButton = picker.querySelector('[data-location-find]');
    const submitButton = input.form?.querySelector('[data-booking-submit]');
    const packageUnavailable = submitButton?.disabled ?? false;
    const baseLat = Number(picker.dataset.baseLat);
    const baseLng = Number(picker.dataset.baseLng);
    let base = picker.dataset.baseLat !== '' && picker.dataset.baseLng !== ''
        && Number.isFinite(baseLat) && Number.isFinite(baseLng) ? { lat: baseLat, lng: baseLng } : null;
    const baseLocation = picker.dataset.baseLocation?.trim() || '';
    const coverageRequired = picker.dataset.mode === 'booking' && Boolean(base || baseLocation);
    const baseRadius = Number(picker.dataset.baseRadius);
    const key = picker.dataset.mapsKey;
    let maps, map, marker, circle, places, session, timer, forwardRequest;
    let resolving = false, revision = 0, active = -1, lookupError = '';
    let baseLookupError = false;
    let committedText = input.value.trim();
    let choices = [];
    const position = () => {
        if (latitude.value === '' || longitude.value === '') return null;
        const pin = marker?.getPosition?.();
        const point = pin ? { lat: pin.lat(), lng: pin.lng() } : { lat: Number(latitude.value), lng: Number(longitude.value) };

        return Number.isFinite(point.lat) && Number.isFinite(point.lng) ? point : null;
    };

    function fitCoverage() {
        const bounds = circle?.getBounds();
        if (map && circle?.getVisible() && bounds) map.fitBounds(bounds, 24);
    }

    function updateCoverage() {
        const point = position();
        const distance = point && base ? distanceKm(base, point) : null;
        const outside = distance !== null && distance > baseRadius;
        const missingPoint = Boolean(base && !point);
        const invalidCoverage = Boolean(coverageRequired && (!base || !point || resolving || lookupError || baseLookupError || outside));
        const validityMessage = resolving ? 'Finding the address. Please wait.'
            : lookupError
                || (outside ? 'This location is outside the photographer’s coverage radius.' : '')
                || (coverageRequired && (!base || baseLookupError) ? 'Photographer coverage could not be verified.' : '')
                || (missingPoint ? 'Select a shoot location on the map to check coverage.' : '');
        input.setCustomValidity(validityMessage);
        const outsideMessage = `This location is outside the photographer's coverage area (${distance?.toFixed(1) ?? '0.0'} km away; max ${baseRadius} km).`;
        if (outside) message.textContent = '';
        else if (resolving) message.textContent = 'Finding the address…';
        else if (lookupError) message.textContent = lookupError;
        else if (baseLookupError) message.textContent = 'Could not verify the photographer’s coverage area. Please try again later.';
        else if (coverageRequired && !base) message.textContent = 'Photographer coverage location is being checked…';
        else if (missingPoint) message.textContent = 'Select a shoot location on the map to check coverage.';
        else if (distance !== null) message.textContent = `${distance.toFixed(1)} km away · Within coverage.`;
        else message.textContent = '';
        picker.classList.toggle('is-outside-coverage', outside);
        message.classList.toggle('location-message-error', outside);
        if (coverageError) {
            coverageError.hidden = !outside;
            coverageError.textContent = outside ? outsideMessage : '';
        }
        if (submitButton) {
            submitButton.dataset.coverageInvalid = String(invalidCoverage);
            submitButton.classList.toggle('coverage-blocked', invalidCoverage);
            const bookingForm = submitButton.form;
            const missingBookingSelection = !bookingForm?.querySelector('[data-booking-start]')?.value
                || !bookingForm.querySelector('input[name="package_id"]:checked');
            submitButton.disabled = packageUnavailable || invalidCoverage || missingBookingSelection;
        }
        if (picker.dataset.mode === 'booking' && base && point && distance !== null) {
            console.debug('Coverage check:', {
                baseLat: base.lat,
                baseLng: base.lng,
                pinLat: point.lat,
                pinLng: point.lng,
                distanceKm: distance,
                radiusKm: baseRadius,
                inside: distance !== null && distance <= baseRadius,
            });
        }
        if (marker && maps?.SymbolPath) {
            marker.setIcon({
                path: maps.SymbolPath.CIRCLE,
                fillColor: outside ? '#B5533C' : '#E85D26',
                fillOpacity: 1,
                strokeColor: '#FFFFFF',
                strokeWeight: 2,
                scale: 8,
            });
        }
        if (radius) picker.querySelector('[data-radius-value]').textContent = radius.value;
        const center = base || point;
        if (circle && center) {
            const current = circle.getCenter();
            if (!current || current.lat() !== center.lat || current.lng() !== center.lng) circle.setCenter(center);
            const meters = Number(radius?.value || baseRadius) * 1000;
            if (circle.getRadius() !== meters) circle.setRadius(meters);
        }
        if (circle) circle.setVisible(Boolean(center));
    }

    function closeChoices() {
        suggestions.hidden = true;
        suggestions.replaceChildren();
        choices = [];
        active = -1;
        input.removeAttribute('aria-activedescendant');
        input.setAttribute('aria-expanded', 'false');
    }

    function setPoint(point, label) {
        const firstPoint = !position();
        revision++;
        resolving = false;
        lookupError = '';
        committedText = label?.trim() || '';
        latitude.value = point.lat.toFixed(7);
        longitude.value = point.lng.toFixed(7);
        if (label) input.value = label;
        closeChoices();
        if (marker) {
            marker.setPosition(point);
            marker.setMap(map);
        }
        if (map) map.panTo(point);
        updateCoverage();
        if ((radius || picker.dataset.mode === 'discover') && firstPoint) fitCoverage();
    }

    async function geocoder() {
        if (!key) throw new Error('Google Maps is not configured.');
        maps ||= await loadMaps(key);
        const { Geocoder } = await maps.importLibrary('geocoding');
        return new Geocoder();
    }

    function findAddress(force = false) {
        const query = input.value.trim();
        if (!query) return Promise.resolve(false);
        if (!key) {
            message.textContent = 'Maps are not configured. Enter the location manually.';
            return Promise.resolve(false);
        }
        if (forwardRequest?.query === query && forwardRequest.revision === revision) return forwardRequest.promise;
        if (!force && position() && query === committedText && !resolving) return Promise.resolve(true);

        const current = ++revision;
        resolving = true;
        lookupError = '';
        closeChoices();
        updateCoverage();
        const promise = (async () => {
            try {
                const service = await geocoder();
                const result = await service.geocode({ address: query, region: 'my' });
                const place = result.results[0];
                if (!place?.geometry?.location) throw new Error('No matching address found.');
                if (current !== revision) return false;
                setPoint(place.geometry.location.toJSON(), place.formatted_address || query);
                return true;
            } catch (error) {
                console.error('Address geocoding failed:', error);
                if (current === revision) {
                    resolving = false;
                    lookupError = 'Could not find that address. Try a more specific location.';
                    updateCoverage();
                }
                return false;
            } finally {
                if (forwardRequest?.revision === current) forwardRequest = null;
            }
        })();
        forwardRequest = { query, revision: current, promise };
        return promise;
    }

    async function resolvePoint(point) {
        setPoint(point);
        input.value = '';
        resolving = true;
        updateCoverage();
        const current = revision;
        try {
            const service = await geocoder();
            const result = await service.geocode({ location: { lat: point.lat, lng: point.lng } });
            const address = result.results[0]?.formatted_address;
            if (!address) throw new Error('No address found for this location.');
            if (current === revision) input.value = address;
        } catch (error) {
            console.error('Location reverse geocoding failed:', error);
            if (current === revision) input.value = `${point.lat.toFixed(7)}, ${point.lng.toFixed(7)}`;
        } finally {
            if (current === revision) {
                resolving = false;
                committedText = input.value.trim();
                updateCoverage();
            }
        }
    }

    async function choose(index) {
        const choice = choices[index];
        if (!choice) return;
        const current = ++revision;
        closeChoices();
        try {
            const place = choice.toPlace();
            await place.fetchFields({ fields: ['location', 'formattedAddress', 'displayName'] });
            if (current !== revision || !place.location) return;
            setPoint(place.location.toJSON(), place.formattedAddress || place.displayName);
            session = new places.AutocompleteSessionToken();
        } catch {
            message.textContent = 'Could not load that location. Please try another result.';
        }
    }

    function highlight(index) {
        active = index;
        [...suggestions.children].forEach((option, i) => option.setAttribute('aria-selected', String(i === index)));
        input.setAttribute('aria-activedescendant', suggestions.children[index].id);
    }

    input.addEventListener('input', () => {
        revision++;
        resolving = false;
        lookupError = '';
        latitude.value = '';
        longitude.value = '';
        if (marker && !base) marker.setMap(null);
        updateCoverage();
        closeChoices();
        clearTimeout(timer);
        const query = input.value.trim();
        if (!places || query.length < 3) return;
        const current = revision;
        timer = setTimeout(async () => {
            try {
                const result = await places.AutocompleteSuggestion.fetchAutocompleteSuggestions({
                    input: query, includedRegionCodes: ['my'], sessionToken: session,
                });
                if (current !== revision) return;
                closeChoices();
                choices = result.suggestions.map((suggestion) => suggestion.placePrediction).filter(Boolean);
                choices.forEach((choice, index) => {
                    const option = document.createElement('div');
                    option.id = `${input.id}-option-${index}`;
                    option.setAttribute('role', 'option');
                    option.setAttribute('aria-selected', 'false');
                    option.textContent = choice.text.toString();
                    option.addEventListener('pointerdown', (event) => {
                        event.preventDefault();
                        void choose(index);
                    });
                    suggestions.append(option);
                });
                suggestions.hidden = choices.length === 0;
                input.setAttribute('aria-expanded', String(choices.length > 0));
            } catch (error) {
                console.error('Places autocomplete failed:', error);
                message.textContent = 'Suggestions are unavailable. Press Enter or Find on map to locate the address.';
            }
        }, 250);
    });
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeChoices();
        if (event.key === 'Enter' && (suggestions.hidden || active < 0) && input.value.trim() && key) {
            event.preventDefault();
            void findAddress();
            return;
        }
        if (suggestions.hidden || !choices.length) return;
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const next = active < 0
                ? (event.key === 'ArrowDown' ? 0 : choices.length - 1)
                : (active + (event.key === 'ArrowDown' ? 1 : -1) + choices.length) % choices.length;
            highlight(next);
        } else if (event.key === 'Enter' && active >= 0) {
            event.preventDefault();
            void choose(active);
        }
    });
    input.addEventListener('blur', () => {
        closeChoices();
        if (input.value.trim() && key) void findAddress();
    });
    findButton.addEventListener('click', () => void findAddress(true));
    const form = input.form;
    form?.addEventListener('submit', (event) => {
        updateCoverage();
        if (submitButton?.dataset.coverageInvalid === 'true') {
            event.preventDefault();
            input.reportValidity();
        }
    }, true);
    form?.addEventListener('click', (event) => {
        const submitter = event.target.closest('button[type="submit"], input[type="submit"]');
        if (!submitter || !key || !input.value.trim()) return;
        if (position() && input.value.trim() === committedText && !resolving) return;
        event.preventDefault();
        void findAddress().then((found) => {
            if (found && form.isConnected) form.requestSubmit(submitter);
            else input.reportValidity();
        });
    });
    radius?.addEventListener('input', updateCoverage);
    if (!navigator.geolocation) currentLocation.hidden = true;
    currentLocation.addEventListener('click', () => {
        navigator.geolocation.getCurrentPosition(
            (result) => void resolvePoint({ lat: result.coords.latitude, lng: result.coords.longitude }),
            (error) => {
                console.error('Current location unavailable:', error);
                message.textContent = 'Could not access your current location. Search or select a point on the map.';
            },
        );
    });
    updateCoverage();

    async function initialize() {
        if (!key) {
            if (mapElement) message.textContent = 'Maps are unavailable. Enter a location or configure the Maps API key.';
            return;
        }
        try {
            maps = await loadMaps(key);
            const [mapsLibrary, markerLibrary] = await Promise.all([
                maps.importLibrary('maps'), maps.importLibrary('marker'),
            ]);
            try {
                places = await maps.importLibrary('places');
                session = new places.AutocompleteSessionToken();
                input.setAttribute('role', 'combobox');
                input.setAttribute('aria-autocomplete', 'list');
                input.setAttribute('aria-controls', `${input.id}-suggestions`);
                suggestions.id = `${input.id}-suggestions`;
                suggestions.setAttribute('role', 'listbox');
                input.setAttribute('aria-expanded', 'false');
            } catch (error) {
                places = null;
                console.error('Places initialization failed:', error);
                message.textContent = 'Suggestions are unavailable. Press Enter or Find on map.';
            }
            if (!base && picker.dataset.mode === 'booking' && baseLocation) {
                try {
                    const service = await geocoder();
                    const result = await service.geocode({ address: baseLocation, region: 'my' });
                    const point = result.results[0]?.geometry?.location?.toJSON();
                    if (!point || !Number.isFinite(point.lat) || !Number.isFinite(point.lng)) {
                        throw new Error('No coordinates found for the photographer location.');
                    }
                    base = { lat: Number(point.lat), lng: Number(point.lng) };
                    baseLookupError = false;
                    picker.dataset.baseLat = String(base.lat);
                    picker.dataset.baseLng = String(base.lng);
                    updateCoverage();
                } catch (error) {
                    console.error('Photographer coverage geocoding failed:', error);
                    baseLookupError = true;
                    updateCoverage();
                }
            }
            const restoreAddress = () => {
                if (position() && /^\s*-?\d+(?:\.\d+)?\s*,\s*-?\d+(?:\.\d+)?\s*$/.test(input.value)) {
                    void resolvePoint(position());
                }
            };
            if (!mapElement) {
                restoreAddress();
                return;
            }
            const initial = position();
            mapElement.hidden = false;
            map = new mapsLibrary.Map(mapElement, {
                center: initial || base || { lat: 3.139, lng: 101.6869 },
                zoom: 10, mapTypeControl: false, streetViewControl: false,
            });
            marker = new markerLibrary.Marker({ map: initial ? map : null, position: initial || undefined, draggable: true });
            circle = new mapsLibrary.Circle({
                map, center: base || initial || { lat: 3.139, lng: 101.6869 },
                radius: Number(radius?.value || baseRadius) * 1000,
                strokeColor: '#4F5330', strokeOpacity: 0.8, strokeWeight: 2,
                fillColor: '#E85D26', fillOpacity: 0.15,
                visible: Boolean(base || initial),
            });
            const pickMapPoint = (latLng) => void resolvePoint(latLng.toJSON());
            map.addListener('click', (event) => void pickMapPoint(event.latLng));
            marker.addListener('dragend', (event) => void pickMapPoint(event.latLng));
            updateCoverage();
            fitCoverage();
            restoreAddress();
            const panel = picker.closest('details');
            panel?.addEventListener('toggle', () => {
                if (!panel.open) return;
                maps.event.trigger(map, 'resize');
                map.setCenter(position() || base || { lat: 3.139, lng: 101.6869 });
                fitCoverage();
            });
        } catch (error) {
            console.error('Google Maps initialization failed:', error);
            message.textContent = 'Maps could not load. Please try again later.';
        }
    }

    const signup = picker.closest('[data-photographer-signup]');
    if (signup) {
        const role = signup.closest('form').querySelector('[name="role"]');
        let initialized = false;
        const updateRole = () => {
            signup.hidden = role.value !== 'photographer';
            signup.querySelectorAll('input').forEach((field) => { field.disabled = signup.hidden; });
            if (!signup.hidden && !initialized) {
                initialized = true;
                void initialize();
            }
        };
        role.addEventListener('change', updateRole);
        updateRole();
    } else {
        void initialize();
    }
});
