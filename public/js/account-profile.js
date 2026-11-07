export function initAccountProfile() {
const avatarInput = document.getElementById('avatar');
        if (!avatarInput) return () => {};
        const avatarFileName = document.getElementById('avatar-file-name');
        const avatarTargets = document.querySelectorAll('.avatar-preview');
        const avatarXInput = document.getElementById('avatar_position_x');
        const avatarYInput = document.getElementById('avatar_position_y');
        const avatarScaleInput = document.getElementById('avatar_scale');
        const cropOpen = document.getElementById('avatar-crop-open');
        const cropModal = document.getElementById('avatar-crop-modal');
        const cropStage = document.getElementById('crop-stage');
        const cropClose = document.getElementById('avatar-crop-close');
        const cropCancel = document.getElementById('avatar-crop-cancel');
        const cropSave = document.getElementById('avatar-crop-save');
        const scaleSlider = document.getElementById('avatar_scale_slider');

        let cropImage = document.getElementById('crop-image');
        cropImage?.addEventListener('load', syncCropImage);
        let committedImageSrc = cropImage?.src || null;
        let crop = {
            x: Number(avatarXInput?.value || 50),
            y: Number(avatarYInput?.value || 50),
            scale: Number(avatarScaleInput?.value || 100),
        };
        let committedCrop = { ...crop };
        let previewUrl = null;
        let hasPendingAvatar = false;
        let dragState = null;
        let cropFrame = null;

        function clamp(value, min, max) {
            return Math.max(min, Math.min(max, value));
        }

        function transformBounds(image) {
            const rect = image?.parentElement?.getBoundingClientRect();
            const frameWidth = rect?.width || 0;
            const frameHeight = rect?.height || 0;
            const naturalWidth = image?.naturalWidth || frameWidth;
            const naturalHeight = image?.naturalHeight || frameHeight;

            if (!frameWidth || !frameHeight || !naturalWidth || !naturalHeight) {
                return { baseWidth: 0, baseHeight: 0, maxX: 0, maxY: 0 };
            }

            const baseScale = Math.max(frameWidth / naturalWidth, frameHeight / naturalHeight);
            const zoomScale = crop.scale / 100;
            const renderedWidth = naturalWidth * baseScale * zoomScale;
            const renderedHeight = naturalHeight * baseScale * zoomScale;

            return {
                baseWidth: naturalWidth * baseScale,
                baseHeight: naturalHeight * baseScale,
                maxX: Math.max(0, (renderedWidth - frameWidth) / 2),
                maxY: Math.max(0, (renderedHeight - frameHeight) / 2),
            };
        }

        function offsetFromPercent(percent, maxOffset) {
            return maxOffset > 0 ? ((percent - 50) / 50) * maxOffset : 0;
        }

        function percentFromOffset(offset, maxOffset) {
            return maxOffset > 0 ? clamp(50 + (offset / maxOffset) * 50, 0, 100) : 50;
        }

        function styleAvatarImage(image) {
            const bounds = transformBounds(image);
            const offsetX = offsetFromPercent(crop.x, bounds.maxX);
            const offsetY = offsetFromPercent(crop.y, bounds.maxY);

            image.style.width = `${bounds.baseWidth}px`;
            image.style.height = `${bounds.baseHeight}px`;
            image.style.objectPosition = '';
            image.style.transform = `translate3d(-50%, -50%, 0) translate3d(${offsetX}px, ${offsetY}px, 0) scale(${crop.scale / 100})`;
            image.style.transformOrigin = 'center';
        }

        function syncHiddenFields() {
            if (avatarXInput) avatarXInput.value = Math.round(crop.x);
            if (avatarYInput) avatarYInput.value = Math.round(crop.y);
            if (avatarScaleInput) avatarScaleInput.value = Math.round(crop.scale);
            if (scaleSlider) scaleSlider.value = Math.round(crop.scale);
        }

        function syncCropImage() {
            if (cropImage) {
                styleAvatarImage(cropImage);
            }
            syncHiddenFields();
        }

        function scheduleCropImageSync() {
            if (cropFrame) {
                return;
            }

            cropFrame = requestAnimationFrame(() => {
                cropFrame = null;
                syncCropImage();
            });
        }

        function commitAvatarPreview(src = null) {
            avatarTargets.forEach((target) => {
                const image = target.querySelector('img');
                if (image) {
                    if (src) {
                        image.src = src;
                    }
                    styleAvatarImage(image);
                }
            });
            syncHiddenFields();
        }

        function ensureCropImage(src) {
            if (!cropStage) return null;

            if (!cropImage) {
                cropStage.innerHTML = '';
                cropImage = document.createElement('img');
                cropImage.id = 'crop-image';
                cropImage.alt = '';
                cropImage.addEventListener('load', syncCropImage);
                cropStage.appendChild(cropImage);
            }

            if (src) {
                cropImage.src = src;
            }

            styleAvatarImage(cropImage);
            return cropImage;
        }

        function replacePreviewImages(src) {
            avatarTargets.forEach((target) => {
                target.innerHTML = '';
                const image = document.createElement('img');
                image.src = src;
                image.alt = '';
                image.addEventListener('load', () => styleAvatarImage(image));
                styleAvatarImage(image);
                target.appendChild(image);
            });
        }

        function openCropModal() {
            if (!cropImage) {
                avatarInput?.click();
                return;
            }

            committedCrop = { ...crop };
            cropModal?.classList.add('open');
            cropModal?.setAttribute('aria-hidden', 'false');
            requestAnimationFrame(syncCropImage);
        }

        function closeCropModal(shouldRevert = true) {
            if (shouldRevert) {
                crop = { ...committedCrop };
                if (hasPendingAvatar) {
                    if (avatarInput) {
                        avatarInput.value = '';
                    }
                    if (avatarFileName) {
                        avatarFileName.textContent = '';
                    }
                    if (previewUrl) {
                        URL.revokeObjectURL(previewUrl);
                        previewUrl = null;
                    }
                    if (committedImageSrc) {
                        ensureCropImage(committedImageSrc);
                    } else if (cropStage) {
                        cropStage.innerHTML = '<div class="account-avatar-icon"></div>';
                        cropImage = null;
                    }
                    hasPendingAvatar = false;
                }
                syncCropImage();
            }

            cropModal?.classList.remove('open');
            cropModal?.setAttribute('aria-hidden', 'true');
        }

        cropOpen?.addEventListener('click', openCropModal);
        cropClose?.addEventListener('click', () => closeCropModal(true));
        cropCancel?.addEventListener('click', () => closeCropModal(true));
        cropSave?.addEventListener('click', () => {
            committedCrop = { ...crop };
            if (previewUrl) {
                committedImageSrc = previewUrl;
                hasPendingAvatar = false;
                commitAvatarPreview(previewUrl);
            } else {
                commitAvatarPreview();
            }
            closeCropModal(false);
        });

        cropModal?.addEventListener('click', (event) => {
            if (event.target === cropModal) {
                closeCropModal(true);
            }
        });

        scaleSlider?.addEventListener('input', function () {
            crop.scale = Number(this.value);
            const bounds = cropImage ? transformBounds(cropImage) : { maxX: 0, maxY: 0 };
            if (bounds.maxX <= 0) crop.x = 50;
            if (bounds.maxY <= 0) crop.y = 50;
            syncCropImage();
        });

        cropStage?.addEventListener('pointerdown', (event) => {
            if (!cropImage) return;

            event.preventDefault();
            const bounds = transformBounds(cropImage);
            dragState = {
                startX: event.clientX,
                startY: event.clientY,
                offsetX: offsetFromPercent(crop.x, bounds.maxX),
                offsetY: offsetFromPercent(crop.y, bounds.maxY),
                maxX: bounds.maxX,
                maxY: bounds.maxY,
            };
            cropStage.classList.add('dragging');
            cropStage.setPointerCapture?.(event.pointerId);
        });

        cropStage?.addEventListener('pointermove', (event) => {
            if (!dragState) return;

            const dx = event.clientX - dragState.startX;
            const dy = event.clientY - dragState.startY;
            const nextOffsetX = clamp(dragState.offsetX + dx, -dragState.maxX, dragState.maxX);
            const nextOffsetY = clamp(dragState.offsetY + dy, -dragState.maxY, dragState.maxY);

            crop.x = percentFromOffset(nextOffsetX, dragState.maxX);
            crop.y = percentFromOffset(nextOffsetY, dragState.maxY);
            scheduleCropImageSync();
        });

        function stopDrag(event) {
            if (!dragState) return;

            dragState = null;
            cropStage?.classList.remove('dragging');
            if (event?.pointerId !== undefined) {
                cropStage?.releasePointerCapture?.(event.pointerId);
            }
        }

        cropStage?.addEventListener('pointerup', stopDrag);
        cropStage?.addEventListener('pointercancel', stopDrag);
        cropStage?.addEventListener('lostpointercapture', stopDrag);

        avatarInput?.addEventListener('change', function () {
            const file = this.files?.[0];
            if (!file) {
                return;
            }

            avatarFileName.textContent = file.name;
            if (previewUrl && previewUrl !== committedImageSrc) {
                URL.revokeObjectURL(previewUrl);
            }

            previewUrl = URL.createObjectURL(file);
            hasPendingAvatar = true;
            crop = { x: 50, y: 50, scale: 110 };
            ensureCropImage(previewUrl);
            openCropModal();
        });

        avatarTargets.forEach((target) => {
            const image = target.querySelector('img');
            image?.addEventListener('load', () => styleAvatarImage(image));
        });

        syncCropImage();
        commitAvatarPreview();

        return () => {
            if (cropFrame) cancelAnimationFrame(cropFrame);
            for (const src of new Set([previewUrl, committedImageSrc])) {
                if (src?.startsWith('blob:')) URL.revokeObjectURL(src);
            }
        };
}
