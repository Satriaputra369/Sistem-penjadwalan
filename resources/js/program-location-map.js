const mapElement = document.querySelector('[data-program-location-map]');

if (mapElement && mapElement.dataset.mapProvider === 'google') {
    const latitudeInput = document.getElementById('program-latitude');
    const longitudeInput = document.getElementById('program-longitude');
    const placeIdInput = document.getElementById('program-google-place-id');
    const locationAddressInput = document.getElementById('program-location-address');
    const locationAnchorInput = document.getElementById('program-location-anchor');
    const manualLatitudeInput = document.getElementById('dialog-latitude');
    const manualLongitudeInput = document.getElementById('dialog-longitude');
    const statusElement = document.querySelector('[data-location-map-status]');
    const currentLocationButton = document.querySelector('[data-use-current-location]');
    const locationDialog = document.querySelector('[data-location-dialog]');
    const locationOpeners = document.querySelectorAll('[data-open-location-dialog]');
    const locationClosers = locationDialog.querySelectorAll('[data-close-location-dialog]');
    const applyPointButton = locationDialog.querySelector('[data-apply-location-point]');
    const unmarkedSummary = document.querySelector('[data-location-unmarked]');
    const markedSummary = document.querySelector('[data-location-marked]');
    const addressPreview = document.querySelector('[data-location-address-preview]');
    const anchorPreview = document.querySelector('[data-location-anchor-preview]');
    const pointError = document.querySelector('[data-location-error]');
    const locationButton = document.getElementById('program-location-open');
    const googleMapsLink = locationDialog.querySelector('[data-location-google-link]');
    const autocompleteContainer = locationDialog.querySelector('[data-google-place-autocomplete]');
    const searchStatusElement = locationDialog.querySelector('[data-location-search-status]');
    const addressInput = locationDialog.querySelector('[data-location-address]');
    const addressHelp = locationDialog.querySelector('[data-location-address-help]');
    const anchorInput = locationDialog.querySelector('[data-location-anchor]');
    const mapApiKey = mapElement.dataset.googleMapsApiKey?.trim() ?? '';
    const mapId = mapElement.dataset.googleMapsMapId?.trim() || 'DEMO_MAP_ID';
    let activeOpener = null;
    let map = null;
    let marker = null;
    let MarkerClass = null;
    let infoWindow = null;
    let draftPoint = null;
    let draftPlaceId = '';
    let committedPoint = false;
    let mapsReady;

    const parseCoordinates = (latitudeValue, longitudeValue) => {
        const latitude = Number(latitudeValue);
        const longitude = Number(longitudeValue);

        if (latitudeValue === '' || longitudeValue === ''
            || !Number.isFinite(latitude) || !Number.isFinite(longitude)
            || latitude < -90 || latitude > 90
            || longitude < -180 || longitude > 180) {
            return null;
        }

        return { latitude, longitude };
    };

    const readFormPoint = () => parseCoordinates(latitudeInput.value, longitudeInput.value);

    const updateApplyButton = () => {
        applyPointButton.disabled = draftPoint === null || addressInput.value.trim() === '';
    };

    const updateLocationSummary = () => {
        const hasSavedPoint = placeIdInput.value.trim() !== '' || readFormPoint() !== null;
        const hasLocation = hasSavedPoint && locationAddressInput.value.trim() !== '';

        unmarkedSummary.hidden = hasLocation;
        markedSummary.hidden = !hasLocation;
        if (hasLocation) {
            addressPreview.textContent = locationAddressInput.value.trim();
            anchorPreview.textContent = locationAnchorInput.value.trim();
            anchorPreview.hidden = locationAnchorInput.value.trim() === '';
            pointError.hidden = true;
            pointError.textContent = '';
        }
    };

    const updateGoogleMapsLink = () => {
        googleMapsLink.hidden = draftPoint === null;
        if (draftPlaceId !== '') {
            googleMapsLink.href = 'https://www.google.com/maps/search/?api=1&query=Google+Maps&query_place_id='
                + encodeURIComponent(draftPlaceId);
        } else if (draftPoint) {
            googleMapsLink.href = 'https://www.google.com/maps/search/?api=1&query='
                + draftPoint.latitude + ',' + draftPoint.longitude;
        } else {
            googleMapsLink.removeAttribute('href');
        }
    };

    const setMarker = (point) => {
        if (!map) {
            return;
        }

        const position = { lat: point.latitude, lng: point.longitude };
        if (!marker) {
            marker = new MarkerClass({ map, position });
        } else {
            marker.position = position;
            marker.map = map;
        }
    };

    const setDraftPoint = (latitude, longitude, { center = true, source = 'manual' } = {}) => {
        const selectedPoint = parseCoordinates(latitude, longitude);
        if (!selectedPoint) {
            clearDraftPoint();
            return false;
        }

        draftPoint = {
            latitude: Number(selectedPoint.latitude.toFixed(7)),
            longitude: Number(selectedPoint.longitude.toFixed(7)),
        };

        if (source !== 'google-place' && source !== 'restore-google') {
            draftPlaceId = '';
            if (source !== 'restore-manual') {
                addressInput.value = '';
                anchorInput.value = '';
            }
            manualLatitudeInput.value = draftPoint.latitude.toFixed(7);
            manualLongitudeInput.value = draftPoint.longitude.toFixed(7);
            infoWindow?.close();
            addressHelp.hidden = false;
        } else {
            manualLatitudeInput.value = '';
            manualLongitudeInput.value = '';
        }

        statusElement.textContent = source === 'google-place' || source === 'restore-google'
            ? 'Tempat dipilih di Google Maps. Isi alamat yang akan disimpan secara manual.'
            : 'Pin dipilih: ' + draftPoint.latitude.toFixed(7) + ', ' + draftPoint.longitude.toFixed(7);
        setMarker(draftPoint);
        if (center && map) {
            map.setCenter({ lat: draftPoint.latitude, lng: draftPoint.longitude });
            map.setZoom(17);
        }
        updateGoogleMapsLink();
        updateApplyButton();

        return true;
    };

    function clearDraftPoint({ keepManualValues = false } = {}) {
        draftPoint = null;
        draftPlaceId = '';
        if (!keepManualValues) {
            manualLatitudeInput.value = '';
            manualLongitudeInput.value = '';
        }
        if (marker) {
            marker.map = null;
        }
        infoWindow?.close();
        updateApplyButton();
        updateGoogleMapsLink();
    }

    const placeInfoContent = (place) => {
        const content = document.createElement('div');
        const name = document.createElement('strong');
        const address = document.createElement('div');

        name.textContent = place.displayName?.text ?? 'Tempat terpilih';
        address.textContent = place.formattedAddress ?? '';
        content.append(name, address);

        return content;
    };

    const applyGooglePlace = async (place, source = 'google-place') => {
        await place.fetchFields({ fields: ['id', 'location', 'displayName', 'formattedAddress'] });

        if (!place.id || !place.location) {
            searchStatusElement.textContent = 'Lokasi tempat tidak tersedia. Pilih titik langsung di peta.';
            return;
        }

        draftPlaceId = place.id;
        const latitude = typeof place.location.lat === 'function' ? place.location.lat() : place.location.lat;
        const longitude = typeof place.location.lng === 'function' ? place.location.lng() : place.location.lng;
        if (!setDraftPoint(latitude, longitude, { source })) {
            return;
        }

        if (source === 'google-place') {
            addressInput.value = '';
            anchorInput.value = '';
            addressHelp.hidden = false;
            searchStatusElement.textContent = 'Hasil Google Maps dipilih. Ketik alamat secara manual untuk disimpan.';
            infoWindow.setContent(placeInfoContent(place));
            infoWindow.open({ map, anchor: marker });
        } else {
            searchStatusElement.textContent = '';
        }

        updateApplyButton();
    };

    const restoreDraftToFormPoint = async () => {
        addressInput.value = locationAddressInput.value;
        anchorInput.value = locationAnchorInput.value;
        addressHelp.hidden = false;
        searchStatusElement.textContent = '';

        if (placeIdInput.value.trim() !== '') {
            try {
                const { Place } = await google.maps.importLibrary('places');
                const place = new Place({ id: placeIdInput.value.trim() });
                await applyGooglePlace(place, 'restore-google');
            } catch {
                statusElement.textContent = 'Tempat tersimpan tidak dapat dimuat dari Google Maps.';
            }
            return;
        }

        const point = readFormPoint();
        if (point) {
            draftPlaceId = '';
            setDraftPoint(point.latitude, point.longitude, { center: false, source: 'restore-manual' });
            map?.setCenter({ lat: point.latitude, lng: point.longitude });
            map?.setZoom(16);
            addressHelp.hidden = true;
        } else {
            clearDraftPoint();
            map?.setCenter({ lat: -6.9, lng: 107.6 });
            map?.setZoom(9);
            statusElement.textContent = '';
        }
        updateApplyButton();
    };

    const loadMapsAPI = () => new Promise((resolve, reject) => {
        if (window.google?.maps?.importLibrary) {
            resolve();
            return;
        }

        const script = document.createElement('script');
        const scriptUrl = new URL('https://maps.googleapis.com/maps/api/js');
        scriptUrl.searchParams.set('key', mapApiKey);
        scriptUrl.searchParams.set('v', 'weekly');
        scriptUrl.searchParams.set('loading', 'async');
        scriptUrl.searchParams.set('language', 'id');
        scriptUrl.searchParams.set('region', 'ID');
        script.src = scriptUrl.toString();
        script.async = true;
        script.onerror = () => reject(new Error('Google Maps gagal dimuat.'));
        script.onload = resolve;
        document.head.append(script);
    });

    const initializeMap = async () => {
        if (!mapApiKey) {
            throw new Error('Tambahkan GOOGLE_MAPS_BROWSER_API_KEY ke .env untuk mengaktifkan Google Maps.');
        }

        await loadMapsAPI();
        const [{ Map }, { AdvancedMarkerElement }, { PlaceAutocompleteElement }] = await Promise.all([
            google.maps.importLibrary('maps'),
            google.maps.importLibrary('marker'),
            google.maps.importLibrary('places'),
        ]);
        MarkerClass = AdvancedMarkerElement;

        map = new Map(mapElement, {
            center: { lat: -6.9, lng: 107.6 },
            zoom: 9,
            mapId,
            streetViewControl: false,
            mapTypeControl: false,
            fullscreenControl: false,
        });
        infoWindow = new google.maps.InfoWindow();
        map.addListener('click', (event) => {
            setDraftPoint(event.latLng.lat(), event.latLng.lng(), { source: 'manual' });
            searchStatusElement.textContent = 'Titik peta dipilih. Isi alamat secara manual.';
        });

        const autocomplete = new PlaceAutocompleteElement({ includedRegionCodes: ['id'] });
        autocomplete.placeholder = 'Cari alamat atau nama tempat';
        autocomplete.style.width = '100%';
        autocompleteContainer.append(autocomplete);
        autocomplete.addEventListener('gmp-select', async ({ placePrediction }) => {
            searchStatusElement.textContent = 'Memuat tempat dari Google Maps…';
            try {
                await applyGooglePlace(placePrediction.toPlace());
            } catch {
                searchStatusElement.textContent = 'Tempat tidak dapat dimuat. Coba pilih hasil lain.';
            }
        });

        mapElement.setAttribute('aria-label', 'Peta Google Maps. Pilih hasil pencarian atau klik peta untuk memilih titik.');
        updateGoogleMapsLink();
    };

    const openLocationDialog = async (event) => {
        activeOpener = event.currentTarget;
        committedPoint = false;
        if (!locationDialog.open) {
            locationDialog.showModal();
        }

        try {
            mapsReady ??= initializeMap();
            await mapsReady;
            await restoreDraftToFormPoint();
            autocompleteContainer.querySelector('gmp-place-autocomplete')?.focus();
        } catch (error) {
            statusElement.textContent = error.message || 'Google Maps tidak dapat dimuat.';
        }
    };

    locationOpeners.forEach((button) => button.addEventListener('click', openLocationDialog));
    locationClosers.forEach((button) => button.addEventListener('click', () => locationDialog.close()));
    addressInput.addEventListener('input', updateApplyButton);
    anchorInput.addEventListener('input', updateApplyButton);
    applyPointButton.addEventListener('click', () => {
        if (!draftPoint || addressInput.value.trim() === '') {
            addressInput.focus();
            return;
        }

        placeIdInput.value = draftPlaceId;
        if (draftPlaceId !== '') {
            latitudeInput.value = '';
            longitudeInput.value = '';
        } else {
            latitudeInput.value = draftPoint.latitude.toFixed(7);
            longitudeInput.value = draftPoint.longitude.toFixed(7);
        }
        locationAddressInput.value = addressInput.value.trim();
        locationAnchorInput.value = anchorInput.value.trim();
        [placeIdInput, latitudeInput, longitudeInput, locationAddressInput, locationAnchorInput].forEach((input) => {
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
        updateLocationSummary();
        committedPoint = true;
        locationDialog.close();
    });
    locationDialog.addEventListener('close', () => {
        if (!committedPoint && map) {
            void restoreDraftToFormPoint();
        }

        activeOpener?.focus();
        activeOpener = null;
        committedPoint = false;
    });
    locationDialog.addEventListener('click', (event) => {
        if (event.target === locationDialog) {
            locationDialog.close();
        }
    });

    [latitudeInput, longitudeInput, placeIdInput].forEach((input) => {
        input.addEventListener('input', updateLocationSummary);
    });

    const updateDraftFromManualCoordinates = () => {
        if (manualLatitudeInput.value === '' && manualLongitudeInput.value === '') {
            clearDraftPoint({ keepManualValues: true });
            statusElement.textContent = '';
            return;
        }

        const point = parseCoordinates(manualLatitudeInput.value, manualLongitudeInput.value);
        if (!point) {
            clearDraftPoint({ keepManualValues: true });
            statusElement.textContent = 'Masukkan koordinat latitude dan longitude yang valid.';
            return;
        }

        setDraftPoint(point.latitude, point.longitude, { source: 'manual-coordinate' });
        updateApplyButton();
    };
    [manualLatitudeInput, manualLongitudeInput].forEach((input) => {
        input.addEventListener('input', updateDraftFromManualCoordinates);
        input.addEventListener('change', updateDraftFromManualCoordinates);
    });

    currentLocationButton.addEventListener('click', () => {
        if (!navigator.geolocation) {
            statusElement.textContent = 'Browser ini tidak mendukung lokasi perangkat.';
            return;
        }

        statusElement.textContent = 'Meminta izin lokasi perangkat…';
        navigator.geolocation.getCurrentPosition(
            ({ coords }) => {
                setDraftPoint(coords.latitude, coords.longitude, { source: 'manual' });
                searchStatusElement.textContent = 'Titik lokasi perangkat dipilih. Isi alamat secara manual.';
            },
            () => {
                statusElement.textContent = 'Lokasi perangkat tidak tersedia. Klik peta untuk memilih titik.';
            },
            { enableHighAccuracy: true, timeout: 10000 },
        );
    });

    updateLocationSummary();
    if (pointError.textContent.trim() !== '') {
        locationOpeners[0]?.focus();
    }

}

if (mapElement && mapElement.dataset.mapProvider === 'osm') {
    const latitudeInput = document.getElementById('program-latitude');
    const longitudeInput = document.getElementById('program-longitude');
    const placeIdInput = document.getElementById('program-google-place-id');
    const locationAddressInput = document.getElementById('program-location-address');
    const locationAnchorInput = document.getElementById('program-location-anchor');
    const manualLatitudeInput = document.getElementById('dialog-latitude');
    const manualLongitudeInput = document.getElementById('dialog-longitude');
    const statusElement = document.querySelector('[data-location-map-status]');
    const currentLocationButton = document.querySelector('[data-use-current-location]');
    const locationDialog = document.querySelector('[data-location-dialog]');
    const locationOpeners = document.querySelectorAll('[data-open-location-dialog]');
    const locationClosers = locationDialog.querySelectorAll('[data-close-location-dialog]');
    const applyPointButton = locationDialog.querySelector('[data-apply-location-point]');
    const unmarkedSummary = document.querySelector('[data-location-unmarked]');
    const markedSummary = document.querySelector('[data-location-marked]');
    const addressPreview = document.querySelector('[data-location-address-preview]');
    const anchorPreview = document.querySelector('[data-location-anchor-preview]');
    const pointError = document.querySelector('[data-location-error]');
    const locationButton = document.getElementById('program-location-open');
    const googleMapsLink = locationDialog.querySelector('[data-location-google-link]');
    const searchInput = locationDialog.querySelector('#location-search');
    const searchButton = locationDialog.querySelector('[data-search-location]');
    const searchStatusElement = locationDialog.querySelector('[data-location-search-status]');
    const addressInput = locationDialog.querySelector('[data-location-address]');
    const addressHelp = locationDialog.querySelector('[data-location-address-help]');
    const anchorInput = locationDialog.querySelector('[data-location-anchor]');
    let activeOpener = null;
    let map = null;
    let marker = null;
    let draftPoint = null;
    let committedPoint = false;
    let searchTimer = null;
    let searchRequestController = null;
    let searchSequence = 0;
    let reverseTimer = null;
    let reverseRequestController = null;
    let reverseSequence = 0;

    const parseCoordinates = (latitudeValue, longitudeValue) => {
        const latitude = Number(latitudeValue);
        const longitude = Number(longitudeValue);

        if (latitudeValue === '' || longitudeValue === ''
            || !Number.isFinite(latitude) || !Number.isFinite(longitude)
            || latitude < -90 || latitude > 90
            || longitude < -180 || longitude > 180) {
            return null;
        }

        return { latitude, longitude };
    };

    const readFormPoint = () => parseCoordinates(latitudeInput.value, longitudeInput.value);
    const cancelLocationSearch = () => {
        window.clearTimeout(searchTimer);
        searchRequestController?.abort();
        searchRequestController = null;
        searchSequence += 1;
    };
    const cancelReverseGeocode = () => {
        window.clearTimeout(reverseTimer);
        reverseRequestController?.abort();
        reverseRequestController = null;
        reverseSequence += 1;
    };
    const updateApplyButton = () => {
        applyPointButton.disabled = draftPoint === null || addressInput.value.trim() === '';
    };

    const updateLocationSummary = () => {
        const hasLocation = readFormPoint() !== null && locationAddressInput.value.trim() !== '';

        unmarkedSummary.hidden = hasLocation;
        markedSummary.hidden = !hasLocation;
        if (hasLocation) {
            addressPreview.textContent = locationAddressInput.value.trim();
            anchorPreview.textContent = locationAnchorInput.value.trim();
            anchorPreview.hidden = locationAnchorInput.value.trim() === '';
            pointError.hidden = true;
            pointError.textContent = '';
        }
    };

    const updateGoogleMapsLink = () => {
        googleMapsLink.hidden = draftPoint === null;
        if (draftPoint) {
            googleMapsLink.href = 'https://www.google.com/maps/search/?api=1&query='
                + draftPoint.latitude + ',' + draftPoint.longitude;
        } else {
            googleMapsLink.removeAttribute('href');
        }
    };

    const setDraftPoint = (latitude, longitude, { center = true, source = 'user', address = '' } = {}) => {
        const point = parseCoordinates(String(latitude), String(longitude));
        if (!point) {
            clearDraftPoint();
            return false;
        }

        draftPoint = {
            latitude: Number(point.latitude.toFixed(7)),
            longitude: Number(point.longitude.toFixed(7)),
        };
        manualLatitudeInput.value = draftPoint.latitude.toFixed(7);
        manualLongitudeInput.value = draftPoint.longitude.toFixed(7);

        if (source === 'search') {
            cancelReverseGeocode();
            addressInput.value = address.slice(0, 200);
            anchorInput.value = '';
            addressHelp.hidden = true;
        } else if (source === 'restore') {
            addressHelp.hidden = true;
        } else {
            addressInput.value = '';
            anchorInput.value = '';
            addressHelp.hidden = false;
            queueReverseGeocode(draftPoint);
        }

        statusElement.textContent = 'Pin dipilih: ' + draftPoint.latitude.toFixed(7) + ', ' + draftPoint.longitude.toFixed(7);
        updateApplyButton();
        updateGoogleMapsLink();

        if (map) {
            const mapPoint = [draftPoint.latitude, draftPoint.longitude];
            if (!marker) {
                marker = window.L.marker(mapPoint, { draggable: true, keyboard: true }).addTo(map);
                marker.on('dragend', () => {
                    const movedPoint = marker.getLatLng();
                    setDraftPoint(movedPoint.lat, movedPoint.lng, { center: false, source: 'user' });
                });
            } else {
                marker.setLatLng(mapPoint);
            }

            if (center) {
                map.setView(mapPoint, 16);
            }
        }

        return true;
    };

    function clearDraftPoint({ keepManualValues = false } = {}) {
        draftPoint = null;
        cancelReverseGeocode();
        if (!keepManualValues) {
            manualLatitudeInput.value = '';
            manualLongitudeInput.value = '';
        }
        if (marker && map) {
            map.removeLayer(marker);
            marker = null;
        }
        updateApplyButton();
        updateGoogleMapsLink();
    }

    const queueReverseGeocode = (point) => {
        cancelReverseGeocode();
        const currentSequence = reverseSequence;

        reverseTimer = window.setTimeout(async () => {
            reverseRequestController = new AbortController();
            try {
                const reverseUrl = new URL(locationDialog.dataset.reverseUrl, window.location.origin);
                reverseUrl.searchParams.set('latitude', point.latitude.toFixed(7));
                reverseUrl.searchParams.set('longitude', point.longitude.toFixed(7));
                const response = await fetch(reverseUrl, {
                    headers: { Accept: 'application/json' },
                    signal: reverseRequestController.signal,
                });
                const result = await response.json();

                if (currentSequence !== reverseSequence || !response.ok) {
                    return;
                }

                if (result.found && typeof result.address === 'string' && result.address.trim() !== '') {
                    addressInput.value = result.address.slice(0, 200);
                    addressHelp.hidden = true;
                } else {
                    addressInput.value = '';
                    addressHelp.hidden = false;
                }
            } catch (error) {
                if (error.name === 'AbortError' || currentSequence !== reverseSequence) {
                    return;
                }
                addressInput.value = '';
                addressHelp.hidden = false;
            }

            updateApplyButton();
        }, 500);
    };

    const resetDraftToFormPoint = () => {
        addressInput.value = locationAddressInput.value;
        anchorInput.value = locationAnchorInput.value;
        searchInput.value = locationAddressInput.value;
        searchStatusElement.textContent = '';

        const point = readFormPoint();
        if (point) {
            setDraftPoint(point.latitude, point.longitude, { center: false, source: 'restore' });
            map?.setView([point.latitude, point.longitude], 16);
        } else {
            clearDraftPoint();
            map?.setView([-6.9, 107.6], 9);
            statusElement.textContent = placeIdInput.value.trim() !== ''
                ? 'Pilih ulang titik di OpenStreetMap untuk mengganti lokasi Google yang tersimpan.'
                : '';
        }
        updateApplyButton();
    };

    const initializeMap = () => {
        if (!window.L) {
            statusElement.textContent = 'Peta OpenStreetMap tidak dapat dimuat. Isi koordinat secara manual.';
            return false;
        }

        map = window.L.map(mapElement, { zoomControl: true }).setView([-6.9, 107.6], 9);
        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors',
        }).addTo(map);
        map.on('click', (event) => setDraftPoint(event.latlng.lat, event.latlng.lng, { source: 'user' }));
        mapElement.setAttribute('aria-label', 'Peta OpenStreetMap. Klik peta untuk memilih titik lokasi.');

        return true;
    };

    const openLocationDialog = (event) => {
        activeOpener = event.currentTarget;
        committedPoint = false;
        if (!locationDialog.open) {
            locationDialog.showModal();
        }
        map ??= initializeMap() ? map : null;
        window.requestAnimationFrame(() => {
            map?.invalidateSize();
            resetDraftToFormPoint();
            searchInput.focus();
        });
    };

    const queueLocationSearch = (query) => {
        cancelLocationSearch();
        const requestedQuery = query.trim();
        if (requestedQuery.length < 3) {
            searchStatusElement.textContent = 'Masukkan minimal 3 karakter untuk mencari alamat.';
            return;
        }

        const currentSequence = searchSequence;
        searchStatusElement.textContent = 'Mencari alamat…';
        searchTimer = window.setTimeout(async () => {
            searchRequestController = new AbortController();
            try {
                const searchUrl = new URL(locationDialog.dataset.searchUrl, window.location.origin);
                searchUrl.searchParams.set('q', requestedQuery);
                const response = await fetch(searchUrl, {
                    headers: { Accept: 'application/json' },
                    signal: searchRequestController.signal,
                });
                const result = await response.json();

                if (currentSequence !== searchSequence) {
                    return;
                }
                if (!response.ok) {
                    throw new Error('Location search unavailable.');
                }
                if (!result.found) {
                    clearDraftPoint();
                    map?.setView([-6.9, 107.6], 9);
                    searchStatusElement.textContent = 'Alamat tidak ditemukan. Cari lagi atau pilih titik di peta.';
                    return;
                }

                setDraftPoint(result.latitude, result.longitude, {
                    source: 'search',
                    address: result.display_name || requestedQuery,
                });
                searchStatusElement.textContent = 'Periksa alamat dan pin sebelum melanjutkan.';
            } catch (error) {
                if (error.name === 'AbortError' || currentSequence !== searchSequence) {
                    return;
                }
                searchStatusElement.textContent = 'Pencarian alamat tidak tersedia. Pilih titik di peta.';
            }
        }, 500);
    };

    locationOpeners.forEach((button) => button.addEventListener('click', openLocationDialog));
    locationClosers.forEach((button) => button.addEventListener('click', () => locationDialog.close()));
    searchButton.addEventListener('click', () => queueLocationSearch(searchInput.value));
    searchInput.addEventListener('input', () => {
        cancelLocationSearch();
        searchStatusElement.textContent = '';
    });
    searchInput.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            queueLocationSearch(searchInput.value);
        }
    });
    addressInput.addEventListener('input', updateApplyButton);
    anchorInput.addEventListener('input', updateApplyButton);
    applyPointButton.addEventListener('click', () => {
        if (!draftPoint || addressInput.value.trim() === '') {
            addressInput.focus();
            return;
        }

        placeIdInput.value = '';
        latitudeInput.value = draftPoint.latitude.toFixed(7);
        longitudeInput.value = draftPoint.longitude.toFixed(7);
        locationAddressInput.value = addressInput.value.trim();
        locationAnchorInput.value = anchorInput.value.trim();
        [placeIdInput, latitudeInput, longitudeInput, locationAddressInput, locationAnchorInput].forEach((input) => {
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
        updateLocationSummary();
        committedPoint = true;
        locationDialog.close();
    });
    locationDialog.addEventListener('close', () => {
        cancelLocationSearch();
        cancelReverseGeocode();
        if (!committedPoint && map) {
            resetDraftToFormPoint();
        }
        activeOpener?.focus();
        activeOpener = null;
        committedPoint = false;
    });
    locationDialog.addEventListener('click', (event) => {
        if (event.target === locationDialog) {
            locationDialog.close();
        }
    });

    [latitudeInput, longitudeInput].forEach((input) => {
        input.addEventListener('input', () => {
            updateLocationSummary();
            if (!locationDialog.open) {
                const point = readFormPoint();
                if (point) {
                    manualLatitudeInput.value = point.latitude.toFixed(7);
                    manualLongitudeInput.value = point.longitude.toFixed(7);
                }
            }
        });
    });

    const updateDraftFromManualCoordinates = () => {
        if (manualLatitudeInput.value === '' && manualLongitudeInput.value === '') {
            clearDraftPoint({ keepManualValues: true });
            statusElement.textContent = '';
            return;
        }

        const point = parseCoordinates(manualLatitudeInput.value, manualLongitudeInput.value);
        if (!point) {
            clearDraftPoint({ keepManualValues: true });
            statusElement.textContent = 'Masukkan koordinat latitude dan longitude yang valid.';
            return;
        }
        setDraftPoint(point.latitude, point.longitude, { source: 'user' });
    };
    [manualLatitudeInput, manualLongitudeInput].forEach((input) => {
        input.addEventListener('input', updateDraftFromManualCoordinates);
        input.addEventListener('change', updateDraftFromManualCoordinates);
    });
    currentLocationButton.addEventListener('click', () => {
        if (!navigator.geolocation) {
            statusElement.textContent = 'Browser ini tidak mendukung lokasi perangkat.';
            return;
        }
        statusElement.textContent = 'Meminta izin lokasi perangkat…';
        navigator.geolocation.getCurrentPosition(
            ({ coords }) => setDraftPoint(coords.latitude, coords.longitude, { source: 'user' }),
            () => {
                statusElement.textContent = 'Lokasi perangkat tidak tersedia. Klik peta untuk memilih pin.';
            },
            { enableHighAccuracy: true, timeout: 10000 },
        );
    });

    updateLocationSummary();
    if (pointError.textContent.trim() !== '') {
        locationOpeners[0]?.focus();
    }
}
