/**
 * PG 360° Generator - Zero-Dependency Modern 360° / 3D / Panorama Viewer
 *
 * @package Pg360
 * @since   3.0.0
 */
(function () {
	'use strict';

	class PG360Viewer {
		constructor(wrapper) {
			if (!wrapper || wrapper.__pg360Instance) {
				return;
			}
			const rawConfig = wrapper.getAttribute('data-pg360-config');
			if (!rawConfig) {
				return;
			}

			try {
				this.config = JSON.parse(rawConfig);
			} catch (e) {
				return;
			}

			wrapper.__pg360Instance = this;
			this.wrapper = wrapper;
			this.stage = wrapper.querySelector('.pg360-stage');
			this.imgEl = wrapper.querySelector('.pg360-frame-img');
			this.panoEl = wrapper.querySelector('.pg360-panorama-layer');
			this.preloaderBar = wrapper.querySelector('.pg360-preloader-bar span');
			this.hotspotsLayer = wrapper.querySelector('.pg360-hotspots-layer');
			this.rotateHint = wrapper.querySelector('.pg360-rotate-hint');
			this.shyBtn = wrapper.querySelector('.pg360-shy-trigger');

			this.images = Array.isArray(this.config.images) ? this.config.images : [];
			this.isPanorama = this.config.mode === 'panorama' || this.images.length === 1;
			this.rows = Math.max(1, parseInt(this.config.rows, 10) || 1);
			this.framesPerRow = this.isPanorama
				? 1
				: Math.max(1, Math.floor(this.images.length / this.rows));

			this.currentFrame = 0; // 0 .. framesPerRow - 1
			this.currentRow = 0;   // 0 .. rows - 1
			this.panoOffset = 0;   // pixels
			this.panoWidth = 0;

			this.isLoaded = false;
			this.isPlaying = false;
			this.playTimer = null;
			this.rafInertia = null;
			this.velocityX = 0;
			this.direction = this.config.cw ? -1 : 1;

			this.isDragging = false;
			this.startX = 0;
			this.startY = 0;
			this.accX = 0;
			this.accY = 0;
			this.lastDragTime = 0;

			this.isZoomed = false;
			this.zoomScale = 2.2;
			this.panX = 0;
			this.panY = 0;

			this.hotspotElements = [];
			this.activeTooltip = null;

			this.bindEvents();

			if (this.config.shy && this.shyBtn) {
				this.shyBtn.addEventListener('click', () => {
					this.shyBtn.remove();
					this.initLoader();
				});
			} else {
				this.initLoader();
			}
		}

		initLoader() {
			if (this.isPanorama) {
				const probe = new Image();
				probe.onload = () => {
					this.panoWidth = probe.naturalWidth || this.stage.clientWidth * 2;
					if (this.preloaderBar) {
						this.preloaderBar.style.width = '100%';
						setTimeout(() => {
							if (this.preloaderBar && this.preloaderBar.parentElement) {
								this.preloaderBar.parentElement.style.opacity = '0';
							}
						}, 300);
					}
					this.isLoaded = true;
					this.renderHotspots();
					if (this.config.speed > 0) {
						this.play();
					}
				};
				probe.src = this.images[0];
				return;
			}

			let loaded = 0;
			const total = this.images.length;
			this.cache = new Array(total);

			const onFinishOne = () => {
				loaded += 1;
				if (this.preloaderBar) {
					this.preloaderBar.style.width = Math.round((loaded / total) * 100) + '%';
				}
				if (loaded >= total) {
					this.isLoaded = true;
					if (this.preloaderBar && this.preloaderBar.parentElement) {
						setTimeout(() => {
							this.preloaderBar.parentElement.style.opacity = '0';
						}, 250);
					}
					this.renderHotspots();
					this.updateHotspotsVisibility();
					if (this.config.speed > 0) {
						this.play();
					}
				}
			};

			this.images.forEach((src, index) => {
				const img = new Image();
				img.onload = onFinishOne;
				img.onerror = onFinishOne;
				img.src = src;
				this.cache[index] = img;
			});
		}

		bindEvents() {
			if (this.config.disableRightClick) {
				this.stage.addEventListener('contextmenu', (e) => e.preventDefault());
			}

			if (this.config.interactive) {
				this.stage.addEventListener('pointerdown', (e) => this.onPointerDown(e));
				window.addEventListener('pointermove', (e) => this.onPointerMove(e));
				window.addEventListener('pointerup', (e) => this.onPointerUp(e));

				if (this.config.clickFree) {
					this.stage.addEventListener('mousemove', (e) => this.onHoverSpin(e));
				}

				if (this.config.wheelable) {
					this.stage.addEventListener(
						'wheel',
						(e) => {
							if (!this.isLoaded) return;
							e.preventDefault();
							this.hideRotateHint();
							this.pause();
							const delta = Math.abs(e.deltaY) >= Math.abs(e.deltaX) ? e.deltaY : e.deltaX;
							if (this.isPanorama) {
								this.panoOffset += (delta > 0 ? 25 : -25) * this.direction;
								this.applyPanorama();
							} else {
								this.stepFrame(delta > 0 ? 1 : -1);
							}
						},
						{ passive: false }
					);
				}

				if (this.config.enableZoom) {
					this.stage.addEventListener('dblclick', (e) => {
						if (e.target.closest('.pg360-hotspot')) return;
						this.toggleZoom();
					});
				}
			}

			if (this.config.orientable && window.DeviceOrientationEvent) {
				let lastGamma = null;
				window.addEventListener('deviceorientation', (e) => {
					if (!this.isLoaded || this.isDragging || e.gamma === null) return;
					if (lastGamma !== null && Math.abs(e.gamma - lastGamma) > 2.5) {
						this.stepFrame(e.gamma > lastGamma ? 1 : -1);
					}
					lastGamma = e.gamma;
				});
			}

			// Toolbar buttons
			const buttons = this.wrapper.querySelectorAll('[data-pg360-action]');
			buttons.forEach((btn) => {
				btn.addEventListener('click', (e) => {
					e.stopPropagation();
					const action = btn.getAttribute('data-pg360-action');
					this.hideRotateHint();
					switch (action) {
						case 'prev':
							this.pause();
							this.isPanorama ? (this.panoOffset -= 40, this.applyPanorama()) : this.stepFrame(-1);
							break;
						case 'next':
							this.pause();
							this.isPanorama ? (this.panoOffset += 40, this.applyPanorama()) : this.stepFrame(1);
							break;
						case 'toggle-play':
							this.isPlaying ? this.pause() : this.play();
							break;
						case 'zoom':
							this.toggleZoom();
							break;
						case 'fullscreen':
							this.toggleFullscreen();
							break;
					}
				});
			});

			document.addEventListener('fullscreenchange', () => {
				if (document.fullscreenElement === this.wrapper) {
					this.wrapper.classList.add('is-fullscreen');
				} else {
					this.wrapper.classList.remove('is-fullscreen');
				}
			});
		}

		hideRotateHint() {
			if (this.rotateHint && !this.rotateHint.classList.contains('is-hidden')) {
				this.rotateHint.classList.add('is-hidden');
			}
		}

		onHoverSpin(e) {
			if (!this.isLoaded || this.isDragging || this.isZoomed) return;
			this.hideRotateHint();
			this.pause();
			const rect = this.stage.getBoundingClientRect();
			const relX = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
			if (this.isPanorama) {
				this.panoOffset = relX * (this.panoWidth || rect.width * 2);
				this.applyPanorama();
			} else {
				const target = Math.min(this.framesPerRow - 1, Math.floor(relX * this.framesPerRow));
				this.setFrame(target, this.currentRow);
			}
		}

		onPointerDown(e) {
			if (!this.isLoaded) return;
			if (e.target.closest('.pg360-hotspot') || e.target.closest('.pg360-shy-trigger')) return;
			if (e.button !== 0 && e.pointerType === 'mouse') return;

			this.hideRotateHint();
			this.pause();
			if (this.rafInertia) {
				cancelAnimationFrame(this.rafInertia);
				this.rafInertia = null;
			}

			this.isDragging = true;
			this.startX = e.clientX;
			this.startY = e.clientY;
			this.accX = 0;
			this.accY = 0;
			this.velocityX = 0;
			this.lastDragTime = performance.now();
			this.stage.classList.add('is-grabbing');
			try {
				this.stage.setPointerCapture(e.pointerId);
			} catch (err) {
				// ignore
			}
		}

		onPointerMove(e) {
			if (!this.isDragging) return;
			const dx = e.clientX - this.startX;
			const dy = e.clientY - this.startY;
			const now = performance.now();
			const dt = Math.max(8, now - this.lastDragTime);

			this.startX = e.clientX;
			this.startY = e.clientY;
			this.lastDragTime = now;

			if (this.isZoomed) {
				this.panX = Math.max(-45, Math.min(45, this.panX + (dx / this.stage.clientWidth) * 100));
				this.panY = Math.max(-45, Math.min(45, this.panY + (dy / this.stage.clientHeight) * 100));
				this.applyZoomTransform();
				return;
			}

			if (this.isPanorama) {
				this.panoOffset -= dx * this.direction;
				this.velocityX = (-dx * this.direction) / dt * 16;
				this.applyPanorama();
				return;
			}

			const stageWidth = Math.max(180, this.stage.clientWidth);
			const pxPerFrame = Math.max(6, (stageWidth * 0.85) / this.framesPerRow);
			this.accX += dx;
			this.velocityX = (dx / dt) * 16;

			if (Math.abs(this.accX) >= pxPerFrame) {
				const steps = Math.trunc(this.accX / pxPerFrame);
				this.accX -= steps * pxPerFrame;
				this.stepFrame(steps * this.direction);
			}

			if (this.rows > 1) {
				const stageHeight = Math.max(180, this.stage.clientHeight);
				const pxPerRow = Math.max(18, (stageHeight * 0.65) / this.rows);
				this.accY += dy;
				if (Math.abs(this.accY) >= pxPerRow) {
					const rowSteps = Math.trunc(this.accY / pxPerRow);
					this.accY -= rowSteps * pxPerRow;
					this.setFrame(this.currentFrame, this.currentRow + rowSteps);
				}
			}
		}

		onPointerUp() {
			if (!this.isDragging) return;
			this.isDragging = false;
			this.stage.classList.remove('is-grabbing');

			if (!this.isZoomed && Math.abs(this.velocityX) > 1.5) {
				this.runInertia();
			}
		}

		runInertia() {
			const friction = 0.92;
			let acc = 0;
			const stageWidth = Math.max(180, this.stage.clientWidth);
			const pxPerFrame = Math.max(6, (stageWidth * 0.85) / this.framesPerRow);

			const tick = () => {
				this.velocityX *= friction;
				if (Math.abs(this.velocityX) < 0.25) {
					this.rafInertia = null;
					return;
				}
				if (this.isPanorama) {
					this.panoOffset += this.velocityX;
					this.applyPanorama();
				} else {
					acc += this.velocityX;
					if (Math.abs(acc) >= pxPerFrame) {
						const steps = Math.trunc(acc / pxPerFrame);
						acc -= steps * pxPerFrame;
						this.stepFrame(steps * this.direction);
					}
				}
				this.rafInertia = requestAnimationFrame(tick);
			};
			this.rafInertia = requestAnimationFrame(tick);
		}

		stepFrame(delta) {
			if (this.isPanorama) return;
			this.setFrame(this.currentFrame + delta, this.currentRow);
		}

		setFrame(frameIndex, rowIndex) {
			if (this.isPanorama) return;

			let nextRow = Math.max(0, Math.min(this.rows - 1, rowIndex));
			let nextFrame = frameIndex;

			if (this.config.loop) {
				nextFrame = ((nextFrame % this.framesPerRow) + this.framesPerRow) % this.framesPerRow;
			} else {
				if (nextFrame < 0) nextFrame = 0;
				if (nextFrame >= this.framesPerRow) nextFrame = this.framesPerRow - 1;
			}

			this.currentFrame = nextFrame;
			this.currentRow = nextRow;

			const absIndex = this.currentRow * this.framesPerRow + this.currentFrame;
			const url = this.images[absIndex];
			if (url && this.imgEl && this.imgEl.getAttribute('src') !== url) {
				this.imgEl.setAttribute('src', url);
			}

			this.updateHotspotsVisibility();

			this.wrapper.dispatchEvent(
				new CustomEvent('pg360:frameChange', {
					detail: {
						frame: this.currentFrame,
						row: this.currentRow,
						totalFrames: this.framesPerRow,
						totalRows: this.rows,
					},
				})
			);
		}

		applyPanorama() {
			if (!this.panoEl) return;
			this.panoEl.style.backgroundPosition = `${-this.panoOffset}px center`;
		}

		play() {
			if (this.isPlaying || !this.isLoaded) return;
			this.isPlaying = true;
			this.updatePlayButtonUI();

			const speedVal = Math.max(10, parseInt(this.config.speed, 10) || 35);
			const intervalMs = Math.max(20, Math.round(220 - speedVal * 1.9));
			let bounceDir = this.direction;

			if (this.isPanorama) {
				const stepPano = () => {
					if (!this.isPlaying) return;
					this.panoOffset += Math.max(0.8, speedVal / 25) * this.direction;
					this.applyPanorama();
					this.playTimer = requestAnimationFrame(stepPano);
				};
				this.playTimer = requestAnimationFrame(stepPano);
				return;
			}

			this.playTimer = setInterval(() => {
				if (!this.config.loop) {
					if (this.currentFrame >= this.framesPerRow - 1) bounceDir = -1;
					if (this.currentFrame <= 0) bounceDir = 1;
					this.stepFrame(bounceDir);
				} else {
					this.stepFrame(this.direction);
				}
			}, intervalMs);
		}

		pause() {
			if (!this.isPlaying) return;
			this.isPlaying = false;
			if (this.isPanorama && this.playTimer) {
				cancelAnimationFrame(this.playTimer);
			} else if (this.playTimer) {
				clearInterval(this.playTimer);
			}
			this.playTimer = null;
			this.updatePlayButtonUI();
		}

		updatePlayButtonUI() {
			const playIcon = this.wrapper.querySelector('.pg360-icon-play');
			const pauseIcon = this.wrapper.querySelector('.pg360-icon-pause');
			if (playIcon && pauseIcon) {
				playIcon.style.display = this.isPlaying ? 'none' : 'block';
				pauseIcon.style.display = this.isPlaying ? 'block' : 'none';
			}
		}

		toggleZoom() {
			this.isZoomed = !this.isZoomed;
			if (!this.isZoomed) {
				this.panX = 0;
				this.panY = 0;
			}
			this.stage.classList.toggle('is-zoomed', this.isZoomed);
			this.applyZoomTransform();
		}

		applyZoomTransform() {
			const target = this.imgEl || this.panoEl;
			if (!target) return;
			if (!this.isZoomed) {
				target.style.transform = '';
			} else {
				target.style.transform = `scale(${this.zoomScale}) translate(${this.panX}%, ${this.panY}%)`;
			}
		}

		toggleFullscreen() {
			if (document.fullscreenElement === this.wrapper) {
				document.exitFullscreen().catch(() => {});
			} else if (this.wrapper.requestFullscreen) {
				this.wrapper.requestFullscreen().catch(() => {
					this.wrapper.classList.toggle('is-fullscreen-fallback');
				});
			} else {
				this.wrapper.classList.toggle('is-fullscreen-fallback');
			}
		}

		renderHotspots() {
			if (!this.hotspotsLayer) return;
			this.hotspotsLayer.innerHTML = '';
			this.hotspotElements = [];

			const list = Array.isArray(this.config.annotations) ? this.config.annotations : [];
			const styles = this.config.annotationStyles || {};

			list.forEach((ann) => {
				if (Number(ann.AnnotationDisplay) === 0) return;
				const pin = document.createElement('div');
				pin.className = 'pg360-hotspot';
				pin.style.setProperty('--pg360-ann-icon', styles.iconColor || '#ff4500');
				pin.style.setProperty('--pg360-ann-bg', styles.bgColor || '#0f172a');
				pin.style.setProperty('--pg360-ann-title-color', styles.titleColor || '#ffffff');
				pin.style.setProperty('--pg360-ann-title-size', `${styles.titleSize || 14}px`);
				pin.style.setProperty('--pg360-ann-text-color', styles.textColor || '#e2e8f0');
				pin.style.setProperty('--pg360-ann-text-size', `${styles.textSize || 13}px`);

				const dot = document.createElement('button');
				dot.type = 'button';
				dot.className = 'pg360-hotspot-dot';
				dot.setAttribute('aria-label', ann.AnnotationTitle || 'Hotspot');
				dot.innerHTML = '<span></span>';

				const card = document.createElement('div');
				card.className = 'pg360-hotspot-card';

				if (ann.AnnotationTitle) {
					const titleEl = document.createElement('div');
					titleEl.className = 'pg360-hotspot-title';
					titleEl.textContent = ann.AnnotationTitle;
					card.appendChild(titleEl);
				}

				if (ann.AnnotationText) {
					const textEl = document.createElement('div');
					textEl.className = 'pg360-hotspot-text';
					textEl.textContent = ann.AnnotationText;
					card.appendChild(textEl);
				}

				if (ann.AnnotationUrl) {
					const linkEl = document.createElement('a');
					linkEl.className = 'pg360-hotspot-link';
					linkEl.href = ann.AnnotationUrl;
					linkEl.target = '_blank';
					linkEl.rel = 'noopener noreferrer';
					linkEl.textContent = 'View Details →';
					card.appendChild(linkEl);
				}

				if (ann.AnnotationView) {
					pin.classList.add('is-explicit');
				}

				dot.addEventListener('click', (e) => {
					e.stopPropagation();
					const wasOpen = pin.classList.contains('is-open');
					this.hotspotElements.forEach((h) => h.el.classList.remove('is-open'));
					if (!wasOpen) {
						pin.classList.add('is-open');
					}
				});

				pin.appendChild(dot);
				pin.appendChild(card);
				this.hotspotsLayer.appendChild(pin);

				this.hotspotElements.push({
					el: pin,
					x: parseFloat(ann.PosX) || 0,
					y: parseFloat(ann.PosY) || 0,
					frame: parseInt(ann.FrameIndex, 10) || 0,
					row: parseInt(ann.RowIndex, 10) || 0,
					showAllFrames: !!ann.AnnotationView,
				});
			});

			this.layoutHotspots();
			if (!this.resizeObserver && window.ResizeObserver && this.hotspotElements.length) {
				this.resizeObserver = new ResizeObserver(() => this.layoutHotspots());
				this.resizeObserver.observe(this.stage);
			}
		}

		/**
		 * The box the frame image occupies inside the stage (object-fit: contain).
		 * Hotspot coordinates are percentages of the frame image, so pins stay on
		 * the product whatever the viewer's size or aspect ratio.
		 */
		getImageBox() {
			const sw = this.stage.clientWidth;
			const sh = this.stage.clientHeight;
			const first = this.cache && this.cache[0];
			const iw = (this.imgEl && this.imgEl.naturalWidth) || (first && first.naturalWidth) || 0;
			const ih = (this.imgEl && this.imgEl.naturalHeight) || (first && first.naturalHeight) || 0;
			if (this.isPanorama || !iw || !ih || !sw || !sh) {
				return { left: 0, top: 0, width: sw, height: sh };
			}
			const scale = Math.min(sw / iw, sh / ih);
			const width = iw * scale;
			const height = ih * scale;
			return { left: (sw - width) / 2, top: (sh - height) / 2, width, height };
		}

		layoutHotspots() {
			if (!this.hotspotElements.length) return;
			const box = this.getImageBox();
			this.hotspotElements.forEach((item) => {
				item.el.style.left = `${box.left + (item.x / 100) * box.width}px`;
				item.el.style.top = `${box.top + (item.y / 100) * box.height}px`;
			});
		}

		updateHotspotsVisibility() {
			this.hotspotElements.forEach((item) => {
				if (this.isPanorama || item.showAllFrames) {
					item.el.style.display = 'block';
					return;
				}
				const match = item.frame === this.currentFrame && item.row === this.currentRow;
				item.el.style.display = match ? 'block' : 'none';
				if (!match) {
					item.el.classList.remove('is-open');
				}
			});
		}
	}

	function initElement(wrapper) {
		return new PG360Viewer(wrapper);
	}

	function initAll(root) {
		const scope = root || document;
		const nodes = scope.querySelectorAll('.pg360-wrapper[data-pg360-config]');
		nodes.forEach((node) => initElement(node));
	}

	window.PG360 = {
		Viewer: PG360Viewer,
		initAll: initAll,
		initElement: initElement,
	};

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', () => initAll());
	} else {
		initAll();
	}
})();
