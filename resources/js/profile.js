document.querySelectorAll('[data-profile-upload]').forEach((form) => {
    const fileInput = form.querySelector('[data-profile-file]');
    const fileStatus = form.querySelector('[data-profile-file-status]');
    const cropDialog = form.querySelector('[data-profile-crop-dialog]');
    const cropViewport = cropDialog?.querySelector('[data-crop-viewport]');
    const cropImage = cropDialog?.querySelector('[data-crop-image]');
    const zoomInput = cropDialog?.querySelector('[data-crop-zoom]');
    const zoomValue = cropDialog?.querySelector('[data-crop-zoom-value]');
    let pendingUrl = null;
    let previewUrl = null;
    let confirmedFile = null;
    let baseScale = 1;
    let zoom = 1;
    let imageX = 0;
    let imageY = 0;
    const activePointers = new Map();
    let dragState = null;
    let pinchState = null;

    if (!(fileInput instanceof HTMLInputElement)
        || !(cropDialog instanceof HTMLDialogElement)
        || !(cropViewport instanceof HTMLElement)
        || !(cropImage instanceof HTMLImageElement)
        || !(zoomInput instanceof HTMLInputElement)) {
        return;
    }

    const positionImage = () => {
        const viewportSize = cropViewport.clientWidth;
        const imageWidth = cropImage.naturalWidth * baseScale * zoom;
        const imageHeight = cropImage.naturalHeight * baseScale * zoom;

        imageX = Math.min(0, Math.max(viewportSize - imageWidth, imageX));
        imageY = Math.min(0, Math.max(viewportSize - imageHeight, imageY));
        cropImage.style.width = `${imageWidth}px`;
        cropImage.style.height = `${imageHeight}px`;
        cropImage.style.left = `${imageX}px`;
        cropImage.style.top = `${imageY}px`;
    };

    const setZoom = (requestedZoom, focusX = cropViewport.clientWidth / 2, focusY = cropViewport.clientHeight / 2) => {
        const previousZoom = zoom;
        zoom = Math.min(3, Math.max(1, requestedZoom));
        imageX = focusX - (focusX - imageX) * (zoom / previousZoom);
        imageY = focusY - (focusY - imageY) * (zoom / previousZoom);
        zoomInput.value = String(zoom);
        if (zoomValue) zoomValue.value = `${zoom.toFixed(1)}×`;
        positionImage();
    };

    const centerImage = () => {
        const viewportSize = cropViewport.clientWidth;
        baseScale = Math.max(viewportSize / cropImage.naturalWidth, viewportSize / cropImage.naturalHeight);
        imageX = (viewportSize - cropImage.naturalWidth * baseScale * zoom) / 2;
        imageY = (viewportSize - cropImage.naturalHeight * baseScale * zoom) / 2;
        positionImage();
    };

    const restoreConfirmedFile = () => {
        const transfer = new DataTransfer();
        if (confirmedFile) transfer.items.add(confirmedFile);
        fileInput.files = transfer.files;
        if (fileStatus) fileStatus.textContent = confirmedFile?.name ?? 'Belum ada file dipilih';
    };

    const closeCropDialog = () => {
        cropDialog.close();
        if (pendingUrl) URL.revokeObjectURL(pendingUrl);
        pendingUrl = null;
        activePointers.clear();
        dragState = null;
        pinchState = null;
        restoreConfirmedFile();
    };

    fileInput.addEventListener('change', () => {
        const selectedFile = fileInput.files?.[0];
        if (!selectedFile) {
            restoreConfirmedFile();
            return;
        }

        if (!selectedFile.type.startsWith('image/')) {
            restoreConfirmedFile();
            if (fileStatus) fileStatus.textContent = 'Pilih file gambar JPG, PNG, atau WebP.';
            return;
        }

        if (pendingUrl) URL.revokeObjectURL(pendingUrl);
        pendingUrl = URL.createObjectURL(selectedFile);
        cropImage.onload = () => {
            zoom = 1;
            zoomInput.value = '1';
            if (zoomValue) zoomValue.value = '1×';
            cropDialog.showModal();
            requestAnimationFrame(centerImage);
        };
        cropImage.onerror = () => {
            if (pendingUrl) URL.revokeObjectURL(pendingUrl);
            pendingUrl = null;
            restoreConfirmedFile();
            if (fileStatus) fileStatus.textContent = 'Foto tidak bisa dibuka. Coba file gambar lain.';
        };
        cropImage.src = pendingUrl;
    });

    zoomInput.addEventListener('input', () => {
        setZoom(Number(zoomInput.value));
    });

    cropViewport.addEventListener('wheel', (event) => {
        event.preventDefault();
        const viewportBounds = cropViewport.getBoundingClientRect();
        const zoomStep = event.ctrlKey ? 0.01 : 0.002;
        setZoom(zoom - event.deltaY * zoomStep, event.clientX - viewportBounds.left, event.clientY - viewportBounds.top);
    }, { passive: false });

    let safariGestureZoom = 1;
    cropViewport.addEventListener('gesturestart', (event) => {
        event.preventDefault();
        safariGestureZoom = zoom;
    });
    cropViewport.addEventListener('gesturechange', (event) => {
        event.preventDefault();
        const viewportBounds = cropViewport.getBoundingClientRect();
        const focusX = Number.isFinite(event.clientX) ? event.clientX - viewportBounds.left : viewportBounds.width / 2;
        const focusY = Number.isFinite(event.clientY) ? event.clientY - viewportBounds.top : viewportBounds.height / 2;
        setZoom(safariGestureZoom * event.scale, focusX, focusY);
    });
    cropViewport.addEventListener('gestureend', (event) => {
        event.preventDefault();
    });

    const pointerDistance = (first, second) => Math.hypot(second.x - first.x, second.y - first.y);

    const startPinch = () => {
        const [first, second] = [...activePointers.values()];
        const viewportBounds = cropViewport.getBoundingClientRect();
        const midpointX = (first.x + second.x) / 2 - viewportBounds.left;
        const midpointY = (first.y + second.y) / 2 - viewportBounds.top;
        const displayedScale = baseScale * zoom;

        pinchState = {
            distance: pointerDistance(first, second),
            zoom,
            anchorX: (midpointX - imageX) / displayedScale,
            anchorY: (midpointY - imageY) / displayedScale,
        };
        dragState = null;
    };

    cropViewport.addEventListener('pointerdown', (event) => {
        if (event.button !== 0 && event.pointerType === 'mouse') return;
        activePointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
        cropViewport.setPointerCapture(event.pointerId);

        if (activePointers.size >= 2) {
            startPinch();
            return;
        }

        dragState = { pointerId: event.pointerId, x: event.clientX, y: event.clientY, imageX, imageY };
    });

    cropViewport.addEventListener('pointermove', (event) => {
        if (!activePointers.has(event.pointerId)) return;
        if (event.cancelable) event.preventDefault();
        activePointers.set(event.pointerId, { x: event.clientX, y: event.clientY });

        if (activePointers.size >= 2) {
            if (!pinchState) startPinch();
            const [first, second] = [...activePointers.values()];
            const viewportBounds = cropViewport.getBoundingClientRect();
            const midpointX = (first.x + second.x) / 2 - viewportBounds.left;
            const midpointY = (first.y + second.y) / 2 - viewportBounds.top;
            const zoomRatio = pointerDistance(first, second) / pinchState.distance;
            zoom = Math.min(3, Math.max(1, pinchState.zoom * zoomRatio));
            imageX = midpointX - pinchState.anchorX * baseScale * zoom;
            imageY = midpointY - pinchState.anchorY * baseScale * zoom;
            zoomInput.value = String(zoom);
            if (zoomValue) zoomValue.value = `${zoom.toFixed(1)}×`;
            positionImage();
            return;
        }

        if (dragState?.pointerId === event.pointerId) {
            imageX = dragState.imageX + event.clientX - dragState.x;
            imageY = dragState.imageY + event.clientY - dragState.y;
            positionImage();
        }
    }, { passive: false });

    const preventNativePinch = (event) => {
        if (event.cancelable) event.preventDefault();
    };

    cropDialog.addEventListener('touchstart', (event) => {
        if (event.touches.length > 1) preventNativePinch(event);
    }, { passive: false });
    cropDialog.addEventListener('touchmove', (event) => {
        if (event.touches.length > 1 && cropViewport.contains(event.target)) preventNativePinch(event);
    }, { passive: false });
    cropDialog.addEventListener('gesturestart', preventNativePinch);
    cropDialog.addEventListener('gesturechange', preventNativePinch);

    const finishPointer = (event) => {
        activePointers.delete(event.pointerId);
        pinchState = null;
        const [remainingPointerId, remainingPointer] = [...activePointers.entries()][0] ?? [];
        dragState = remainingPointer
            ? { pointerId: remainingPointerId, x: remainingPointer.x, y: remainingPointer.y, imageX, imageY }
            : null;
    };

    cropViewport.addEventListener('pointerup', finishPointer);
    cropViewport.addEventListener('pointercancel', finishPointer);

    cropDialog.querySelectorAll('[data-crop-cancel]').forEach((button) => {
        button.addEventListener('click', closeCropDialog);
    });
    cropDialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        closeCropDialog();
    });
    cropDialog.addEventListener('click', (event) => {
        if (event.target === cropDialog) closeCropDialog();
    });

    cropDialog.querySelector('[data-crop-apply]')?.addEventListener('click', () => {
        const canvas = document.createElement('canvas');
        const outputSize = 512;
        const imageScale = baseScale * zoom;
        const sourceSize = cropViewport.clientWidth / imageScale;
        const sourceX = Math.max(0, -imageX / imageScale);
        const sourceY = Math.max(0, -imageY / imageScale);
        canvas.width = outputSize;
        canvas.height = outputSize;

        const context = canvas.getContext('2d');
        if (!context) return;
        context.drawImage(cropImage, sourceX, sourceY, sourceSize, sourceSize, 0, 0, outputSize, outputSize);
        canvas.toBlob((blob) => {
            if (!blob) return;

            confirmedFile = new File([blob], 'foto-profil.jpg', { type: 'image/jpeg', lastModified: Date.now() });
            const transfer = new DataTransfer();
            transfer.items.add(confirmedFile);
            fileInput.files = transfer.files;
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = URL.createObjectURL(blob);
            document.querySelectorAll('[data-profile-avatar]').forEach((avatar) => {
                const image = document.createElement('img');
                image.src = previewUrl;
                image.alt = '';
                avatar.replaceChildren(image);
            });
            if (fileStatus) fileStatus.textContent = confirmedFile.name;
            cropDialog.close();
            if (pendingUrl) URL.revokeObjectURL(pendingUrl);
            pendingUrl = null;
        }, 'image/jpeg', 0.92);
    });

    form.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        toggle.dataset.label = toggle.getAttribute('aria-label') ?? '';
        toggle.addEventListener('click', () => {
            const passwordField = document.getElementById(toggle.dataset.passwordToggle);
            if (!(passwordField instanceof HTMLInputElement)) return;

            const isVisible = passwordField.type === 'password';
            passwordField.type = isVisible ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', String(isVisible));
            const passwordLabel = toggle.dataset.label.replace(/^(Tampilkan|Sembunyikan) /, '');
            toggle.setAttribute('aria-label', `${isVisible ? 'Sembunyikan' : 'Tampilkan'} ${passwordLabel}`);
            toggle.querySelector('[data-eye]')?.toggleAttribute('hidden', isVisible);
            toggle.querySelector('[data-eye-slash]')?.toggleAttribute('hidden', !isVisible);
        });
    });

    window.addEventListener('resize', () => {
        if (cropDialog.open) centerImage();
    });
});
