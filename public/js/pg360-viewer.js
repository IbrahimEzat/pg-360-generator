/**
 * 360° Generator viewer engine (v4).
 *
 * Dependency-free viewer for 360° spins, multi-row 3D views, flat panoramas,
 * equirectangular 360° spheres (WebGL), and still images with hotspots.
 *
 * - Canvas rendering: flicker-free frame swaps, crisp zoom.
 * - Responsive sources: picks the smallest image that is sharp at the current
 *   size and pixel density; loads the full-size frame only when zooming in.
 * - Lazy, progressive loading: starts near the viewport and spreads requests
 *   across the spin (every 8th frame, then 4th, 2nd, rest) so it is usable early.
 * - Pointer, touch, pinch, wheel, keyboard, gyroscope; inertia.
 * - Accessible: focusable stage, keyboard control, live announcements,
 *   real buttons for hotspots, reduced-motion support.
 * - Pauses when off-screen or in a background tab; destroy() cleans up.
 *
 * Public API: window.PG360 = { Viewer, initAll, initElement, version }.
 * Events on the wrapper: pg360:ready, pg360:frameChange, pg360:zoom.
 *
 * @package Pg360
 * @since   4.0.0
 */
(function () {
	'use strict';

	const VERSION = '4.0.0';
	const ZOOM_MAX = 4;
	const DBL_ZOOM = 2.5;
	const CONCURRENCY = 6;
	const PITCH_LIMIT = 1.45;

	const ICONS = {
		pin: '<circle cx="12" cy="12" r="4" fill="currentColor"/>',
		info: '<path d="M12 11v6M12 7.5v.01" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>',
		tag: '<path d="M4 12V5h7l9 9-7 7-9-9z" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="8.5" cy="8.5" r="1.4" fill="currentColor"/>',
		star: '<path d="M12 4l2.4 5 5.4.6-4 3.7 1.1 5.4L12 16l-4.9 2.7 1.1-5.4-4-3.7 5.4-.6z" fill="currentColor"/>',
		cart: '<path d="M4 5h2l2 10h9l2-7H7" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="9.5" cy="19" r="1.4" fill="currentColor"/><circle cx="16.5" cy="19" r="1.4" fill="currentColor"/>',
		plus: '<path d="M12 6v12M6 12h12" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/>',
	};

	const clamp = (v, min, max) => Math.min(max, Math.max(min, v));
	const mod = (n, m) => ((n % m) + m) % m;
	const prefersReducedMotion = () =>
		!!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

	/**
	 * Normalise frames from the v4 config (`frames`) or the 3.x config (`images`).
	 *
	 * @param {Object} cfg Viewer config.
	 * @return {Array<{src:string,w:number,h:number,set:Array}>} Frames.
	 */
	function readFrames(cfg) {
		if (Array.isArray(cfg.frames) && cfg.frames.length) {
			return cfg.frames.map((f) => ({
				src: f.src,
				w: f.w || 0,
				h: f.h || 0,
				// Smallest first; unknown widths (0) count as the largest.
				set:
					Array.isArray(f.set) && f.set.length
						? f.set.slice().sort((a, b) => (a[1] || Infinity) - (b[1] || Infinity))
						: [[f.src, f.w || 0]],
			}));
		}
		return (Array.isArray(cfg.images) ? cfg.images : []).map((src) => ({ src, w: 0, h: 0, set: [[src, 0]] }));
	}

	/**
	 * Smallest source at least `target` px wide (or the largest available).
	 */
	function pickSource(frame, target) {
		let best = frame.set[frame.set.length - 1];
		for (const candidate of frame.set) {
			if (candidate[1] && candidate[1] >= target) {
				best = candidate;
				break;
			}
		}
		return best[0] || frame.src;
	}

	/**
	 * Order frame indices so the whole spin becomes usable quickly.
	 */
	function progressiveOrder(rows, perRow, startRow) {
		const order = [];
		const seen = new Set();
		const rowOrder = [startRow];
		for (let d = 1; d < rows; d++) {
			if (startRow - d >= 0) rowOrder.push(startRow - d);
			if (startRow + d < rows) rowOrder.push(startRow + d);
		}
		for (const step of [8, 4, 2, 1]) {
			for (const r of rowOrder) {
				for (let f = 0; f < perRow; f += step) {
					const idx = r * perRow + f;
					if (!seen.has(idx)) {
						seen.add(idx);
						order.push(idx);
					}
				}
			}
		}
		return order;
	}

	/* ------------------------------------------------------------------ */
	/* WebGL equirectangular renderer                                      */
	/* ------------------------------------------------------------------ */

	const SPHERE_VS = 'attribute vec2 p;varying vec2 v;void main(){v=p;gl_Position=vec4(p,0.0,1.0);}';
	const SPHERE_FS = [
		'precision highp float;',
		'varying vec2 v;uniform sampler2D t;uniform float yaw;uniform float pitch;uniform float tf;uniform float aspect;',
		'void main(){',
		'vec3 d=normalize(vec3(v.x*tf*aspect,v.y*tf,-1.0));',
		'float cp=cos(pitch),sp=sin(pitch);d=vec3(d.x,d.y*cp-d.z*sp,d.y*sp+d.z*cp);',
		'float cy=cos(yaw),sy=sin(yaw);d=vec3(d.x*cy-d.z*sy,d.y,d.x*sy+d.z*cy);',
		'float lon=atan(d.x,-d.z);float lat=asin(clamp(d.y,-1.0,1.0));',
		'gl_FragColor=texture2D(t,vec2(fract(lon/6.2831853+0.5),0.5-lat/3.1415927));',
		'}',
	].join('');

	class SphereRenderer {
		constructor(canvas) {
			const gl = canvas.getContext('webgl', { antialias: false, premultipliedAlpha: false });
			if (!gl) throw new Error('webgl');
			this.gl = gl;
			const compile = (type, src) => {
				const s = gl.createShader(type);
				gl.shaderSource(s, src);
				gl.compileShader(s);
				if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) throw new Error('shader');
				return s;
			};
			const prog = gl.createProgram();
			gl.attachShader(prog, compile(gl.VERTEX_SHADER, SPHERE_VS));
			gl.attachShader(prog, compile(gl.FRAGMENT_SHADER, SPHERE_FS));
			gl.linkProgram(prog);
			if (!gl.getProgramParameter(prog, gl.LINK_STATUS)) throw new Error('link');
			gl.useProgram(prog);
			this.u = {};
			['yaw', 'pitch', 'tf', 'aspect', 't'].forEach((n) => {
				this.u[n] = gl.getUniformLocation(prog, n);
			});
			const buf = gl.createBuffer();
			gl.bindBuffer(gl.ARRAY_BUFFER, buf);
			gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);
			const loc = gl.getAttribLocation(prog, 'p');
			gl.enableVertexAttribArray(loc);
			gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);
			this.tex = gl.createTexture();
			gl.bindTexture(gl.TEXTURE_2D, this.tex);
			gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
			gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
			gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
			gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
			this.maxSize = gl.getParameter(gl.MAX_TEXTURE_SIZE) || 4096;
		}

		/** Upload an image; throws on cross-origin images without CORS. */
		setImage(img) {
			const gl = this.gl;
			let source = img;
			const w = img.naturalWidth;
			const h = img.naturalHeight;
			if (w > this.maxSize || h > this.maxSize) {
				const scale = this.maxSize / Math.max(w, h);
				const c = document.createElement('canvas');
				c.width = Math.floor(w * scale);
				c.height = Math.floor(h * scale);
				c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
				source = c;
			}
			gl.bindTexture(gl.TEXTURE_2D, this.tex);
			gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGB, gl.RGB, gl.UNSIGNED_BYTE, source);
		}

		draw(width, height, yaw, pitch, fov) {
			const gl = this.gl;
			gl.viewport(0, 0, width, height);
			gl.uniform1f(this.u.yaw, yaw);
			gl.uniform1f(this.u.pitch, pitch);
			gl.uniform1f(this.u.tf, Math.tan(fov / 2));
			gl.uniform1f(this.u.aspect, width / Math.max(1, height));
			gl.uniform1i(this.u.t, 0);
			gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
		}
	}

	/* ------------------------------------------------------------------ */
	/* Viewer                                                              */
	/* ------------------------------------------------------------------ */

	class PG360Viewer {
		/**
		 * @param {HTMLElement} wrapper  `.pg360-wrapper` element with `data-pg360-config`.
		 * @param {Object}      [config] Optional config (overrides the data attribute).
		 */
		constructor(wrapper, config) {
			if (!wrapper) return;
			if (wrapper.__pg360Instance) return wrapper.__pg360Instance;

			let cfg = config;
			if (!cfg) {
				try {
					cfg = JSON.parse(wrapper.getAttribute('data-pg360-config') || 'null');
				} catch (e) {
					cfg = null;
				}
			}
			if (!cfg) return;

			wrapper.__pg360Instance = this;
			this.wrapper = wrapper;
			this.config = cfg;
			this.i18n = Object.assign(
				{
					label: '360° view',
					roledescription: '360° viewer',
					frameOf: 'Frame %1$d of %2$d',
					rowOf: 'row %1$d of %2$d',
					zoom: 'Zoom %d%%',
					viewDetails: 'View details',
					hotspot: 'Hotspot',
					keyboardHelp: 'Use arrow keys to rotate, plus and minus to zoom, space to play or pause.',
				},
				cfg.i18n || {}
			);

			this.stage = wrapper.querySelector('.pg360-stage');
			this.poster = wrapper.querySelector('.pg360-frame-img');
			this.preloaderBar = wrapper.querySelector('.pg360-preloader-bar span');
			this.hotspotsLayer = wrapper.querySelector('.pg360-hotspots-layer');
			this.rotateHint = wrapper.querySelector('.pg360-rotate-hint');
			this.shyBtn = wrapper.querySelector('.pg360-shy-trigger');
			if (!this.stage) return;

			this.frames = readFrames(cfg);
			this.mode = this.resolveMode();
			this.rows = this.isSpin() ? Math.max(1, parseInt(cfg.rows, 10) || 1) : 1;
			this.perRow = this.isSpin() ? Math.max(1, Math.floor(this.frames.length / this.rows)) : 1;
			this.direction = cfg.cw ? -1 : 1;

			this.frame = 0;
			this.row = 0;
			this.cache = new Array(this.frames.length);
			this.hiCache = new Array(this.frames.length);
			this.loadedCount = 0;
			this.ready = false;
			this.fullyLoaded = false;

			this.zoom = { s: 1, ox: 0, oy: 0 };
			this.pano = { offset: 0 };
			this.sphere = { yaw: 0, pitch: 0, fov: 1.4 };

			this.playing = false;
			this.wantsAutoplay = (parseInt(cfg.speed, 10) || 0) > 0 && !prefersReducedMotion();
			this.userPaused = false;
			this.visible = false;

			this.pointers = new Map();
			this.drag = null;
			this.velocity = 0;
			this.hotspots = [];
			this.controller = new AbortController();

			this.setupDom();
			this.bindEvents();
			this.observe();
		}

		/* ---------- setup ---------- */

		resolveMode() {
			const m = this.config.mode;
			if (m === 'sphere' || m === 'panorama' || m === 'still') return m;
			if (this.frames.length === 1) return 'panorama';
			return 'spin';
		}

		isSpin() {
			return this.mode === 'spin' || this.mode === '360' || this.mode === '3d';
		}

		setupDom() {
			const stage = this.stage;
			stage.setAttribute('tabindex', '0');
			stage.setAttribute('role', 'application');
			stage.setAttribute('aria-roledescription', this.i18n.roledescription);
			stage.setAttribute('aria-label', `${this.config.name || this.i18n.label}. ${this.i18n.keyboardHelp}`);
			stage.style.cursor = this.config.cursor || 'grab';
			stage.classList.add(`pg360-mode-${this.isSpin() ? 'spin' : this.mode}`);
			if (this.rows > 1 || this.mode === 'sphere') stage.classList.add('pg360-touch-none');

			this.canvas = document.createElement('canvas');
			this.canvas.className = 'pg360-canvas';
			this.canvas.setAttribute('aria-hidden', 'true');
			stage.insertBefore(this.canvas, stage.firstChild);

			if (this.mode === 'sphere') {
				try {
					this.gl = new SphereRenderer(this.canvas);
				} catch (e) {
					this.mode = 'panorama';
				}
			}
			if (!this.gl) {
				this.ctx = this.canvas.getContext('2d');
			}

			this.live = document.createElement('div');
			this.live.className = 'pg360-sr-only';
			this.live.setAttribute('aria-live', 'polite');
			this.wrapper.appendChild(this.live);

			// Remove the 3.x panorama background layer if a cached page still has it.
			const legacyPano = this.wrapper.querySelector('.pg360-panorama-layer');
			if (legacyPano) legacyPano.style.display = 'none';
		}

		on(target, type, handler, options) {
			target.addEventListener(type, handler, Object.assign({ signal: this.controller.signal }, options || {}));
		}

		bindEvents() {
			const cfg = this.config;
			const stage = this.stage;

			if (cfg.disableRightClick) this.on(stage, 'contextmenu', (e) => e.preventDefault());

			if (cfg.interactive !== false) {
				this.on(stage, 'pointerdown', (e) => this.onPointerDown(e));
				this.on(stage, 'pointermove', (e) => this.onPointerMove(e));
				this.on(stage, 'pointerup', (e) => this.onPointerUp(e));
				this.on(stage, 'pointercancel', (e) => this.onPointerUp(e));
				this.on(stage, 'wheel', (e) => this.onWheel(e), { passive: false });
				this.on(stage, 'keydown', (e) => this.onKeyDown(e));
				if (cfg.clickFree) this.on(stage, 'mousemove', (e) => this.onHover(e));
				if (cfg.enableZoom) {
					this.on(stage, 'dblclick', (e) => {
						if (e.target.closest('.pg360-hotspot')) return;
						this.toggleZoom(e.clientX, e.clientY);
					});
				}
			}

			this.wrapper.querySelectorAll('[data-pg360-action]').forEach((btn) => {
				this.on(btn, 'click', (e) => {
					e.stopPropagation();
					this.hideHint();
					this.runAction(btn.getAttribute('data-pg360-action'));
				});
			});

			this.on(document, 'fullscreenchange', () => {
				this.wrapper.classList.toggle('is-fullscreen', document.fullscreenElement === this.wrapper);
				this.resize();
			});
			this.on(document, 'visibilitychange', () => this.syncPlayback());
			this.on(document, 'pointerdown', (e) => {
				if (!e.target.closest || !this.wrapper.contains(e.target)) this.closeHotspots();
			});

			if (this.shyBtn && cfg.shy) {
				this.on(this.shyBtn, 'click', () => {
					this.shyBtn.remove();
					this.shyBtn = null;
					this.start();
				});
			}
		}

		observe() {
			if ('ResizeObserver' in window) {
				this.resizeObserver = new ResizeObserver(() => this.resize());
				this.resizeObserver.observe(this.stage);
			} else {
				this.on(window, 'resize', () => this.resize());
			}

			const startWhenVisible = (visible) => {
				this.visible = visible;
				if (visible && !this.started && !(this.config.shy && this.shyBtn)) this.start();
				this.syncPlayback();
			};

			if ('IntersectionObserver' in window) {
				this.intersection = new IntersectionObserver(
					(entries) => startWhenVisible(entries[entries.length - 1].isIntersecting),
					{ rootMargin: '200px 0px' }
				);
				this.intersection.observe(this.wrapper);
			} else {
				startWhenVisible(true);
			}
			this.resize();
		}

		/* ---------- loading ---------- */

		targetWidth() {
			const dpr = Math.min(2, window.devicePixelRatio || 1);
			const w = this.stage.clientWidth || 800;
			if (this.mode === 'sphere') return w * dpr * 3; // A sphere shows about a third of the image.
			if (this.mode === 'panorama') return (this.stage.clientHeight || 400) * dpr * 4;
			return w * dpr;
		}

		start() {
			if (this.started) return;
			this.started = true;
			this.wrapper.classList.add('is-loading');

			const target = this.targetWidth();
			const order = this.isSpin() ? progressiveOrder(this.rows, this.perRow, 0) : [0];
			const total = this.isSpin() ? this.rows * this.perRow : 1;
			let next = 0;
			let active = 0;

			const pump = () => {
				while (active < CONCURRENCY && next < order.length) {
					const idx = order[next++];
					active++;
					this.loadImage(pickSource(this.frames[idx], target)).then((img) => {
						active--;
						if (img) this.cache[idx] = img;
						this.loadedCount++;
						this.onFrameLoaded(idx, total);
						if (!this.destroyed) pump();
					});
				}
			};
			pump();
		}

		loadImage(src) {
			return new Promise((resolve) => {
				const img = new Image();
				img.decoding = 'async';
				img.onload = () => {
					const done = () => resolve(img);
					if (img.decode) img.decode().then(done, done);
					else done();
				};
				img.onerror = () => resolve(null);
				img.src = src;
			});
		}

		onFrameLoaded(idx, total) {
			if (this.destroyed) return;
			if (this.preloaderBar) this.preloaderBar.style.width = `${Math.round((this.loadedCount / total) * 100)}%`;

			if (!this.ready && this.cache[0]) {
				this.ready = true;
				if (this.mode === 'sphere') {
					try {
						this.gl.setImage(this.cache[0]);
					} catch (e) {
						// Cross-origin image without CORS: fall back to a flat panorama.
						this.fallbackToPanorama();
					}
				}
				this.wrapper.classList.add('is-ready');
				this.renderHotspots();
				this.resize();
				this.emit('pg360:ready', { mode: this.mode, frames: total });
			}

			if (idx === this.currentIndex()) this.requestDraw();

			if (this.loadedCount >= total) {
				this.fullyLoaded = true;
				this.wrapper.classList.remove('is-loading');
				if (this.preloaderBar && this.preloaderBar.parentElement) {
					setTimeout(() => {
						if (this.preloaderBar) this.preloaderBar.parentElement.style.opacity = '0';
					}, 250);
				}
				this.syncPlayback();
			}
		}

		fallbackToPanorama() {
			this.gl = null;
			const fresh = this.canvas.cloneNode(false);
			this.canvas.replaceWith(fresh);
			this.canvas = fresh;
			this.ctx = this.canvas.getContext('2d');
			this.mode = 'panorama';
			this.stage.classList.remove('pg360-mode-sphere', 'pg360-touch-none');
			this.stage.classList.add('pg360-mode-panorama');
		}

		loadHiRes(idx) {
			if (this.hiCache[idx] || this.hiLoading === idx) return;
			const frame = this.frames[idx];
			const largest = frame.set[frame.set.length - 1][0] || frame.src;
			if (this.cache[idx] && this.cache[idx].src === largest) return;
			this.hiLoading = idx;
			this.loadImage(largest).then((img) => {
				this.hiLoading = null;
				if (img && !this.destroyed) {
					this.hiCache[idx] = img;
					if (idx === this.currentIndex()) this.requestDraw();
				}
			});
		}

		/* ---------- geometry ---------- */

		currentIndex() {
			return this.row * this.perRow + this.frame;
		}

		/** Nearest loaded frame in the current row (fills gaps while loading). */
		drawableImage() {
			const base = this.row * this.perRow;
			const idx = this.currentIndex();
			if (this.zoom.s > 1.05 && this.hiCache[idx]) return this.hiCache[idx];
			if (this.cache[idx]) return this.cache[idx];
			for (let d = 1; d <= this.perRow / 2; d++) {
				const a = this.cache[base + mod(this.frame + d, this.perRow)];
				if (a) return a;
				const b = this.cache[base + mod(this.frame - d, this.perRow)];
				if (b) return b;
			}
			return null;
		}

		naturalSize() {
			const img = this.cache[0] || this.drawableImage();
			if (img) return { w: img.naturalWidth, h: img.naturalHeight };
			const f = this.frames[0] || {};
			return { w: f.w || 0, h: f.h || 0 };
		}

		/**
		 * The rectangle (stage px) the frame image occupies, including zoom.
		 * Flat panoramas return one tile of the scrolling image.
		 */
		getImageBox() {
			const W = this.stage.clientWidth;
			const H = this.stage.clientHeight;
			const { w: iw, h: ih } = this.naturalSize();
			if (!iw || !ih || !W || !H) return { left: 0, top: 0, width: W, height: H };

			if (this.mode === 'panorama') {
				const height = H * this.zoom.s;
				const width = (iw * height) / ih;
				return { left: -mod(this.pano.offset, width), top: (H - height) / 2 + this.zoom.oy, width, height };
			}

			const base = Math.min(W / iw, H / ih);
			const width = iw * base * this.zoom.s;
			const height = ih * base * this.zoom.s;
			return { left: (W - width) / 2 + this.zoom.ox, top: (H - height) / 2 + this.zoom.oy, width, height };
		}

		/**
		 * Convert a point in the viewer (client px) to image percentages.
		 * Used by the admin HotSpots Studio. Returns null outside the image.
		 */
		clientToImage(clientX, clientY) {
			const rect = this.stage.getBoundingClientRect();
			const px = clientX - rect.left;
			const py = clientY - rect.top;

			if (this.mode === 'sphere') {
				const W = rect.width;
				const H = rect.height;
				const tf = Math.tan(this.sphere.fov / 2);
				let d = [((px / W) * 2 - 1) * tf * (W / H), (1 - (py / H) * 2) * tf, -1];
				const n = Math.hypot(d[0], d[1], d[2]);
				d = d.map((c) => c / n);
				const cp = Math.cos(this.sphere.pitch);
				const sp = Math.sin(this.sphere.pitch);
				d = [d[0], d[1] * cp - d[2] * sp, d[1] * sp + d[2] * cp];
				const cy = Math.cos(this.sphere.yaw);
				const sy = Math.sin(this.sphere.yaw);
				d = [d[0] * cy - d[2] * sy, d[1], d[0] * sy + d[2] * cy];
				const lon = Math.atan2(d[0], -d[2]);
				const lat = Math.asin(clamp(d[1], -1, 1));
				return { x: mod(lon / (2 * Math.PI) + 0.5, 1) * 100, y: (0.5 - lat / Math.PI) * 100 };
			}

			const box = this.getImageBox();
			let rx = (px - box.left) / box.width;
			const ry = (py - box.top) / box.height;
			if (this.mode === 'panorama') rx = mod(rx, 1);
			if (rx < 0 || rx > 1 || ry < 0 || ry > 1) return null;
			return { x: rx * 100, y: ry * 100 };
		}

		/** Stage position for image percentages; null when not visible. */
		project(x, y) {
			const W = this.stage.clientWidth;
			const H = this.stage.clientHeight;

			if (this.mode === 'sphere') {
				const lon = (x / 100 - 0.5) * 2 * Math.PI;
				const lat = (0.5 - y / 100) * Math.PI;
				let d = [Math.cos(lat) * Math.sin(lon), Math.sin(lat), -Math.cos(lat) * Math.cos(lon)];
				const cy = Math.cos(-this.sphere.yaw);
				const sy = Math.sin(-this.sphere.yaw);
				d = [d[0] * cy - d[2] * sy, d[1], d[0] * sy + d[2] * cy];
				const cp = Math.cos(-this.sphere.pitch);
				const sp = Math.sin(-this.sphere.pitch);
				d = [d[0], d[1] * cp - d[2] * sp, d[1] * sp + d[2] * cp];
				if (d[2] >= -0.01) return null;
				const tf = Math.tan(this.sphere.fov / 2);
				const sx = d[0] / -d[2] / (tf * (W / H));
				const sy2 = d[1] / -d[2] / tf;
				if (Math.abs(sx) > 1.05 || Math.abs(sy2) > 1.05) return null;
				return { left: ((sx + 1) / 2) * W, top: ((1 - sy2) / 2) * H };
			}

			const box = this.getImageBox();
			let left = box.left + (x / 100) * box.width;
			const top = box.top + (y / 100) * box.height;
			if (this.mode === 'panorama') {
				left = mod(left, box.width);
				if (left > W && left - box.width >= -20) left -= box.width;
			}
			if (left < -20 || left > W + 20 || top < -20 || top > H + 20) return null;
			return { left, top };
		}

		/* ---------- drawing ---------- */

		resize() {
			if (!this.canvas || this.destroyed) return;
			const dpr = Math.min(2, window.devicePixelRatio || 1);
			const W = this.stage.clientWidth;
			const H = this.stage.clientHeight;
			const cw = Math.max(1, Math.round(W * dpr));
			const ch = Math.max(1, Math.round(H * dpr));
			if (this.canvas.width !== cw || this.canvas.height !== ch) {
				this.canvas.width = cw;
				this.canvas.height = ch;
			}
			this.dpr = dpr;
			this.clampZoom();
			this.requestDraw();
		}

		requestDraw() {
			if (this.drawQueued || this.destroyed) return;
			this.drawQueued = true;
			requestAnimationFrame(() => {
				this.drawQueued = false;
				this.draw();
			});
		}

		draw() {
			if (!this.ready || this.destroyed) return;
			const W = this.canvas.width;
			const H = this.canvas.height;

			if (this.gl) {
				this.gl.draw(W, H, this.sphere.yaw, this.sphere.pitch, this.sphere.fov);
				this.layoutHotspots();
				return;
			}

			const ctx = this.ctx;
			const img = this.drawableImage();
			ctx.setTransform(1, 0, 0, 1, 0, 0);
			ctx.clearRect(0, 0, W, H);
			if (!img) return;

			const box = this.getImageBox();
			const s = this.dpr;
			ctx.imageSmoothingQuality = 'high';
			if (this.mode === 'panorama') {
				for (let x = box.left; x < this.stage.clientWidth; x += box.width) {
					ctx.drawImage(img, x * s, box.top * s, box.width * s, box.height * s);
				}
			} else {
				ctx.drawImage(img, box.left * s, box.top * s, box.width * s, box.height * s);
			}
			this.layoutHotspots();
		}

		/* ---------- navigation ---------- */

		goTo(frame, row = this.row, source = 'api') {
			if (!this.isSpin()) return;
			const nextRow = clamp(row, 0, this.rows - 1);
			let nextFrame = frame;
			if (this.config.loop !== false) nextFrame = mod(nextFrame, this.perRow);
			else nextFrame = clamp(nextFrame, 0, this.perRow - 1);
			if (nextFrame === this.frame && nextRow === this.row) return;

			this.frame = nextFrame;
			this.row = nextRow;
			if (this.zoom.s > 1.5) this.loadHiRes(this.currentIndex());
			this.requestDraw();
			this.updateHotspotVisibility();
			if (source === 'keyboard') this.announce(this.frameLabel());
			this.emit('pg360:frameChange', {
				frame: this.frame,
				row: this.row,
				totalFrames: this.perRow,
				totalRows: this.rows,
			});
		}

		step(delta) {
			if (this.isSpin()) this.goTo(this.frame + delta, this.row);
		}

		rotateBy(px) {
			if (this.mode === 'panorama') {
				this.pano.offset += px;
				this.requestDraw();
			} else if (this.mode === 'sphere') {
				const W = this.stage.clientWidth || 1;
				const H = this.stage.clientHeight || 1;
				this.sphere.yaw += (px / W) * this.sphere.fov * (W / H);
				this.requestDraw();
			}
		}

		frameLabel() {
			const fmt = (tpl, ...args) => {
				let i = 0;
				return tpl.replace(/%(\d+\$)?d/g, (m, pos) => String(pos ? args[parseInt(pos, 10) - 1] : args[i++]));
			};
			let text = fmt(this.i18n.frameOf, this.frame + 1, this.perRow);
			if (this.rows > 1) text += `, ${fmt(this.i18n.rowOf, this.row + 1, this.rows)}`;
			return text;
		}

		announce(text) {
			clearTimeout(this.announceTimer);
			this.announceTimer = setTimeout(() => {
				if (this.live) this.live.textContent = text;
			}, 250);
		}

		/* ---------- playback ---------- */

		play() {
			this.userPaused = false;
			this.wantsAutoplay = true;
			this.syncPlayback(true);
		}

		pause(byUser = true) {
			if (byUser) this.userPaused = true;
			this.stopLoop();
		}

		toggle() {
			if (this.playing) this.pause();
			else this.play();
		}

		syncPlayback(force) {
			const canPlay =
				this.ready &&
				(this.fullyLoaded || force || !this.isSpin()) &&
				this.wantsAutoplay &&
				!this.userPaused &&
				this.visible &&
				!document.hidden;
			if (canPlay && !this.playing) this.startLoop();
			else if (!canPlay && this.playing) this.stopLoop();
		}

		startLoop() {
			this.playing = true;
			this.updateButtons();
			const speed = Math.max(10, parseInt(this.config.speed, 10) || 35);
			const frameMs = Math.max(20, Math.round(220 - speed * 1.9));
			let last = performance.now();
			let acc = 0;
			let bounce = this.direction;

			const tick = (now) => {
				if (!this.playing) return;
				const dt = Math.min(100, now - last);
				last = now;
				if (this.isSpin()) {
					acc += dt;
					while (acc >= frameMs) {
						acc -= frameMs;
						if (this.config.loop === false) {
							if (this.frame >= this.perRow - 1) bounce = -1;
							if (this.frame <= 0) bounce = 1;
							this.step(bounce);
						} else {
							this.step(this.direction);
						}
					}
				} else if (this.mode === 'panorama') {
					this.rotateBy(Math.max(0.8, speed / 25) * this.direction * (dt / 16.7));
				} else if (this.mode === 'sphere') {
					this.sphere.yaw += (speed / 100) * 0.35 * this.direction * (dt / 1000);
					this.requestDraw();
				}
				this.loop = requestAnimationFrame(tick);
			};
			this.loop = requestAnimationFrame(tick);
		}

		stopLoop() {
			this.playing = false;
			cancelAnimationFrame(this.loop);
			this.updateButtons();
		}

		/* ---------- zoom ---------- */

		zoomTo(scale, clientX, clientY) {
			if (!this.config.enableZoom || this.mode === 'still' && !this.ready) return;
			if (this.mode === 'sphere') {
				this.sphere.fov = clamp(1.4 / scale, 0.35, 1.6);
				this.zoom.s = clamp(scale, 1, ZOOM_MAX);
				this.requestDraw();
				this.afterZoom();
				return;
			}

			const rect = this.stage.getBoundingClientRect();
			const cx = (clientX === undefined ? rect.left + rect.width / 2 : clientX) - rect.left;
			const cy = (clientY === undefined ? rect.top + rect.height / 2 : clientY) - rect.top;
			const before = this.getImageBox();
			const next = clamp(scale, 1, ZOOM_MAX);
			const ratio = next / this.zoom.s;

			// Keep the point under the pointer fixed.
			const newLeft = cx - (cx - before.left) * ratio;
			const newTop = cy - (cy - before.top) * ratio;
			this.zoom.s = next;
			const after = this.getImageBox();
			this.zoom.ox += newLeft - after.left;
			this.zoom.oy += newTop - after.top;
			if (this.mode === 'panorama') {
				this.pano.offset -= newLeft - after.left;
				this.zoom.ox = 0;
			}
			this.clampZoom();
			this.requestDraw();
			this.afterZoom();
		}

		afterZoom() {
			const zoomed = this.zoom.s > 1.01;
			this.stage.classList.toggle('is-zoomed', zoomed);
			if (zoomed && this.isSpin()) this.loadHiRes(this.currentIndex());
			if (zoomed && this.mode === 'still') this.loadHiRes(0);
			this.updateButtons();
			this.emit('pg360:zoom', { scale: this.zoom.s });
		}

		clampZoom() {
			if (this.zoom.s <= 1.001) {
				this.zoom.s = 1;
				this.zoom.ox = 0;
				this.zoom.oy = 0;
				return;
			}
			const W = this.stage.clientWidth;
			const H = this.stage.clientHeight;
			const s = this.zoom.s;
			this.zoom.s = 1;
			const base = this.getImageBox();
			this.zoom.s = s;
			const maxX = Math.max(0, (base.width * s - W) / 2);
			const maxY = Math.max(0, (base.height * s - H) / 2);
			this.zoom.ox = clamp(this.zoom.ox, -maxX, maxX);
			this.zoom.oy = clamp(this.zoom.oy, -maxY, maxY);
		}

		toggleZoom(clientX, clientY) {
			this.zoomTo(this.zoom.s > 1.01 ? 1 : DBL_ZOOM, clientX, clientY);
		}

		panBy(dx, dy) {
			if (this.mode === 'panorama') this.pano.offset -= dx;
			else this.zoom.ox += dx;
			this.zoom.oy += dy;
			this.clampZoom();
			this.requestDraw();
		}

		/* ---------- input ---------- */

		onPointerDown(e) {
			if (!this.ready) return;
			if (e.target.closest('.pg360-hotspot') || e.target.closest('.pg360-shy-trigger')) return;
			if (e.pointerType === 'mouse' && e.button !== 0) return;

			this.requestGyroPermission();
			this.hideHint();
			this.pause(false);
			cancelAnimationFrame(this.inertia);
			this.pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
			try {
				this.stage.setPointerCapture(e.pointerId);
			} catch (err) {
				// Ignore: the pointer may already be released.
			}

			if (this.pointers.size === 2 && this.config.enableZoom) {
				const [a, b] = [...this.pointers.values()];
				this.pinch = { dist: Math.hypot(a.x - b.x, a.y - b.y), scale: this.zoom.s };
				this.drag = null;
				return;
			}

			this.drag = { x: e.clientX, y: e.clientY, accX: 0, accY: 0, t: performance.now(), moved: 0 };
			this.velocity = 0;
			this.stage.classList.add('is-grabbing');
		}

		onPointerMove(e) {
			if (!this.pointers.has(e.pointerId)) return;
			this.pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });

			if (this.pinch && this.pointers.size === 2) {
				const [a, b] = [...this.pointers.values()];
				const dist = Math.hypot(a.x - b.x, a.y - b.y);
				this.zoomTo(this.pinch.scale * (dist / this.pinch.dist), (a.x + b.x) / 2, (a.y + b.y) / 2);
				return;
			}

			const d = this.drag;
			if (!d) return;
			const dx = e.clientX - d.x;
			const dy = e.clientY - d.y;
			const now = performance.now();
			const dt = Math.max(8, now - d.t);
			d.x = e.clientX;
			d.y = e.clientY;
			d.t = now;
			d.moved += Math.abs(dx) + Math.abs(dy);

			if (this.zoom.s > 1.01 && this.mode !== 'sphere') {
				this.panBy(dx, dy);
				return;
			}

			if (this.mode === 'panorama') {
				this.rotateBy(-dx * this.direction);
				this.velocity = ((-dx * this.direction) / dt) * 16;
				return;
			}

			if (this.mode === 'sphere') {
				const W = this.stage.clientWidth || 1;
				const H = this.stage.clientHeight || 1;
				this.sphere.yaw -= (dx / W) * this.sphere.fov * (W / H);
				this.sphere.pitch = clamp(this.sphere.pitch + (dy / H) * this.sphere.fov, -PITCH_LIMIT, PITCH_LIMIT);
				this.velocity = ((-dx * this.direction) / dt) * 16;
				this.requestDraw();
				return;
			}

			if (!this.isSpin()) return;
			const W = Math.max(180, this.stage.clientWidth);
			const pxPerFrame = Math.max(6, (W * 0.85) / this.perRow);
			d.accX += dx;
			this.velocity = (dx / dt) * 16;
			if (Math.abs(d.accX) >= pxPerFrame) {
				const steps = Math.trunc(d.accX / pxPerFrame);
				d.accX -= steps * pxPerFrame;
				this.step(steps * this.direction);
			}
			if (this.rows > 1) {
				const H = Math.max(180, this.stage.clientHeight);
				const pxPerRow = Math.max(18, (H * 0.65) / this.rows);
				d.accY += dy;
				if (Math.abs(d.accY) >= pxPerRow) {
					const rowSteps = Math.trunc(d.accY / pxPerRow);
					d.accY -= rowSteps * pxPerRow;
					this.goTo(this.frame, this.row + rowSteps);
				}
			}
		}

		onPointerUp(e) {
			this.pointers.delete(e.pointerId);
			if (this.pointers.size < 2) this.pinch = null;
			if (this.pointers.size > 0) return;
			this.stage.classList.remove('is-grabbing');
			const moved = this.drag ? this.drag.moved : 0;
			this.drag = null;
			if (moved > 3 && this.zoom.s <= 1.01 && Math.abs(this.velocity) > 1.5) this.runInertia();
		}

		runInertia() {
			const friction = 0.92;
			const W = Math.max(180, this.stage.clientWidth);
			const pxPerFrame = Math.max(6, (W * 0.85) / this.perRow);
			let acc = 0;
			const tick = () => {
				this.velocity *= friction;
				if (Math.abs(this.velocity) < 0.25 || this.destroyed) return;
				if (this.mode === 'panorama') {
					this.rotateBy(this.velocity);
				} else if (this.mode === 'sphere') {
					this.rotateBy(this.velocity * this.direction);
				} else if (this.isSpin()) {
					acc += this.velocity;
					if (Math.abs(acc) >= pxPerFrame) {
						const steps = Math.trunc(acc / pxPerFrame);
						acc -= steps * pxPerFrame;
						this.step(steps * this.direction);
					}
				}
				this.inertia = requestAnimationFrame(tick);
			};
			this.inertia = requestAnimationFrame(tick);
		}

		onWheel(e) {
			if (!this.ready) return;
			const zoomGesture = e.ctrlKey || this.zoom.s > 1.01;
			if (zoomGesture && this.config.enableZoom) {
				e.preventDefault();
				this.zoomTo(this.zoom.s * Math.exp(-e.deltaY * 0.0025), e.clientX, e.clientY);
				return;
			}
			if (!this.config.wheelable) return;
			e.preventDefault();
			this.hideHint();
			this.pause(false);
			const delta = Math.abs(e.deltaY) >= Math.abs(e.deltaX) ? e.deltaY : e.deltaX;
			if (this.isSpin()) this.step(delta > 0 ? 1 : -1);
			else this.rotateBy((delta > 0 ? 25 : -25) * this.direction);
		}

		onHover(e) {
			if (!this.ready || this.drag || this.zoom.s > 1.01) return;
			this.hideHint();
			this.pause(false);
			const rect = this.stage.getBoundingClientRect();
			const rel = clamp((e.clientX - rect.left) / rect.width, 0, 1);
			if (this.isSpin()) this.goTo(Math.min(this.perRow - 1, Math.floor(rel * this.perRow)), this.row);
			else if (this.mode === 'panorama') {
				this.pano.offset = rel * this.getImageBox().width;
				this.requestDraw();
			}
		}

		onKeyDown(e) {
			if (e.target !== this.stage) return;
			const zoomed = this.zoom.s > 1.01 && this.mode !== 'sphere';
			const key = e.key;
			let handled = true;
			this.hideHint();

			switch (key) {
				case 'ArrowLeft':
				case 'ArrowRight': {
					const dir = key === 'ArrowLeft' ? -1 : 1;
					this.pause(false);
					if (zoomed) this.panBy(-dir * 40, 0);
					else if (this.isSpin()) this.goTo(this.frame + dir * this.direction, this.row, 'keyboard');
					else this.rotateBy(dir * 40);
					break;
				}
				case 'ArrowUp':
				case 'ArrowDown': {
					const dir = key === 'ArrowUp' ? -1 : 1;
					if (zoomed) this.panBy(0, -dir * 40);
					else if (this.rows > 1) this.goTo(this.frame, this.row + dir, 'keyboard');
					else if (this.mode === 'sphere') {
						this.sphere.pitch = clamp(this.sphere.pitch - dir * 0.08, -PITCH_LIMIT, PITCH_LIMIT);
						this.requestDraw();
					} else handled = false;
					break;
				}
				case 'Home':
					this.goTo(0, this.row, 'keyboard');
					break;
				case 'End':
					this.goTo(this.perRow - 1, this.row, 'keyboard');
					break;
				case '+':
				case '=':
					this.zoomTo(this.zoom.s * 1.25);
					this.announce(this.i18n.zoom.replace('%d', Math.round(this.zoom.s * 100)).replace('%%', '%'));
					break;
				case '-':
				case '_':
					this.zoomTo(this.zoom.s / 1.25);
					this.announce(this.i18n.zoom.replace('%d', Math.round(this.zoom.s * 100)).replace('%%', '%'));
					break;
				case '0':
					this.zoomTo(1);
					break;
				case ' ':
					this.toggle();
					break;
				case 'f':
				case 'F':
					this.toggleFullscreen();
					break;
				case 'Escape':
					if (this.closeHotspots()) break;
					if (this.zoom.s > 1.01) this.zoomTo(1);
					else handled = false;
					break;
				default:
					handled = false;
			}
			if (handled) e.preventDefault();
		}

		/* ---------- gyroscope ---------- */

		requestGyroPermission() {
			if (!this.config.orientable || this.gyroBound || !window.DeviceOrientationEvent) return;
			this.gyroBound = true;
			const bind = () => {
				let last = null;
				this.on(window, 'deviceorientation', (e) => {
					if (!this.ready || this.drag || !this.visible || e.gamma === null) return;
					if (last !== null) {
						const delta = e.gamma - last;
						if (this.isSpin() && Math.abs(delta) > 2.5) {
							this.step(delta > 0 ? 1 : -1);
							last = e.gamma;
						} else if (!this.isSpin() && Math.abs(delta) > 0.5) {
							this.rotateBy(delta * 4);
							last = e.gamma;
						}
					} else {
						last = e.gamma;
					}
				});
			};
			// iOS 13+ needs an explicit permission request from a user gesture.
			if (typeof DeviceOrientationEvent.requestPermission === 'function') {
				DeviceOrientationEvent.requestPermission()
					.then((state) => {
						if (state === 'granted') bind();
					})
					.catch(() => {});
			} else {
				bind();
			}
		}

		/* ---------- controls ---------- */

		runAction(action) {
			switch (action) {
				case 'prev':
				case 'next': {
					const dir = action === 'prev' ? -1 : 1;
					this.pause(false);
					if (this.isSpin()) this.step(dir);
					else this.rotateBy(dir * 40);
					break;
				}
				case 'toggle-play':
					this.toggle();
					break;
				case 'zoom':
					this.toggleZoom();
					break;
				case 'fullscreen':
					this.toggleFullscreen();
					break;
			}
		}

		updateButtons() {
			const play = this.wrapper.querySelector('[data-pg360-action="toggle-play"]');
			if (play) {
				play.setAttribute('aria-pressed', this.playing ? 'true' : 'false');
				const p = play.querySelector('.pg360-icon-play');
				const q = play.querySelector('.pg360-icon-pause');
				if (p && q) {
					p.style.display = this.playing ? 'none' : 'block';
					q.style.display = this.playing ? 'block' : 'none';
				}
			}
			const zoom = this.wrapper.querySelector('[data-pg360-action="zoom"]');
			if (zoom) zoom.setAttribute('aria-pressed', this.zoom.s > 1.01 ? 'true' : 'false');
		}

		toggleFullscreen() {
			if (document.fullscreenElement === this.wrapper) {
				document.exitFullscreen().catch(() => {});
			} else if (this.wrapper.requestFullscreen) {
				this.wrapper.requestFullscreen().catch(() => this.wrapper.classList.toggle('is-fullscreen-fallback'));
			} else {
				this.wrapper.classList.toggle('is-fullscreen-fallback');
				this.resize();
			}
		}

		hideHint() {
			if (this.rotateHint) this.rotateHint.classList.add('is-hidden');
		}

		/* ---------- hotspots ---------- */

		renderHotspots() {
			if (!this.hotspotsLayer) return;
			this.hotspotsLayer.textContent = '';
			this.hotspots = [];
			const styles = this.config.annotationStyles || {};
			const list = Array.isArray(this.config.annotations) ? this.config.annotations : [];
			const uid = `pg360-${this.config.id || Math.random().toString(36).slice(2)}`;

			list.forEach((ann, i) => {
				if (Number(ann.AnnotationDisplay) === 0) return;
				const pin = document.createElement('div');
				pin.className = 'pg360-hotspot';
				if (ann.AnnotationID) pin.setAttribute('data-hotspot-id', String(ann.AnnotationID));
				pin.style.setProperty('--pg360-ann-icon', styles.iconColor || '#ff4500');
				pin.style.setProperty('--pg360-ann-bg', styles.bgColor || '#0f172a');
				pin.style.setProperty('--pg360-ann-title-color', styles.titleColor || '#ffffff');
				pin.style.setProperty('--pg360-ann-title-size', `${styles.titleSize || 14}px`);
				pin.style.setProperty('--pg360-ann-text-color', styles.textColor || '#e2e8f0');
				pin.style.setProperty('--pg360-ann-text-size', `${styles.textSize || 13}px`);

				const cardId = `${uid}-hs-${i}`;
				const dot = document.createElement('button');
				dot.type = 'button';
				dot.className = 'pg360-hotspot-dot';
				dot.setAttribute('aria-label', ann.AnnotationTitle || this.i18n.hotspot);
				dot.setAttribute('aria-expanded', 'false');
				dot.setAttribute('aria-controls', cardId);
				const icon = ICONS[ann.AnnotationIcon] || ICONS.pin;
				dot.innerHTML = `<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false">${icon}</svg>`;

				const card = document.createElement('div');
				card.className = 'pg360-hotspot-card';
				card.id = cardId;
				if (ann.AnnotationTitle) {
					const t = document.createElement('div');
					t.className = 'pg360-hotspot-title';
					t.textContent = ann.AnnotationTitle;
					card.appendChild(t);
				}
				if (ann.AnnotationText) {
					const t = document.createElement('div');
					t.className = 'pg360-hotspot-text';
					t.textContent = ann.AnnotationText;
					card.appendChild(t);
				}
				if (ann.AnnotationUrl && /^https?:\/\//i.test(ann.AnnotationUrl)) {
					const a = document.createElement('a');
					a.className = 'pg360-hotspot-link';
					a.href = ann.AnnotationUrl;
					a.target = '_blank';
					a.rel = 'noopener noreferrer';
					a.textContent = `${this.i18n.viewDetails} →`;
					card.appendChild(a);
				}

				this.on(dot, 'click', (e) => {
					e.stopPropagation();
					const open = pin.classList.contains('is-open');
					this.closeHotspots();
					if (!open) {
						pin.classList.add('is-open');
						dot.setAttribute('aria-expanded', 'true');
					}
				});
				this.on(pin, 'keydown', (e) => {
					if (e.key === 'Escape' && this.closeHotspots()) {
						e.stopPropagation();
						dot.focus();
					}
				});

				pin.append(dot, card);
				this.hotspotsLayer.appendChild(pin);
				this.hotspots.push({
					el: pin,
					dot,
					x: parseFloat(ann.PosX) || 0,
					y: parseFloat(ann.PosY) || 0,
					frame: parseInt(ann.FrameIndex, 10) || 0,
					frameEnd: ann.FrameEnd === null || ann.FrameEnd === undefined ? null : parseInt(ann.FrameEnd, 10),
					row: parseInt(ann.RowIndex, 10) || 0,
					all: !!Number(ann.AnnotationView),
				});
			});
			this.updateHotspotVisibility();
			this.layoutHotspots();
		}

		closeHotspots() {
			let closed = false;
			this.hotspots.forEach((h) => {
				if (h.el.classList.contains('is-open')) {
					h.el.classList.remove('is-open');
					h.dot.setAttribute('aria-expanded', 'false');
					closed = true;
				}
			});
			return closed;
		}

		updateHotspotVisibility() {
			this.hotspots.forEach((h) => {
				const last = h.frameEnd === null || isNaN(h.frameEnd) ? h.frame : h.frameEnd;
				h.onFrame =
					!this.isSpin() || h.all || (h.row === this.row && this.frame >= h.frame && this.frame <= last);
				if (!h.onFrame) h.el.classList.remove('is-open');
			});
			this.layoutHotspots();
		}

		layoutHotspots() {
			if (!this.hotspots.length) return;
			const H = this.stage.clientHeight;
			this.hotspots.forEach((h) => {
				const pos = h.onFrame ? this.project(h.x, h.y) : null;
				if (!pos) {
					h.el.hidden = true;
					return;
				}
				h.el.hidden = false;
				h.el.style.left = `${pos.left}px`;
				h.el.style.top = `${pos.top}px`;
				h.el.classList.toggle('is-below', pos.top < H * 0.4);
			});
		}

		/* ---------- lifecycle ---------- */

		emit(name, detail) {
			this.wrapper.dispatchEvent(new CustomEvent(name, { detail }));
		}

		destroy() {
			if (this.destroyed) return;
			this.destroyed = true;
			this.stopLoop();
			cancelAnimationFrame(this.inertia);
			clearTimeout(this.announceTimer);
			this.controller.abort();
			if (this.resizeObserver) this.resizeObserver.disconnect();
			if (this.intersection) this.intersection.disconnect();
			if (this.canvas) this.canvas.remove();
			if (this.live) this.live.remove();
			if (this.hotspotsLayer) this.hotspotsLayer.textContent = '';
			['tabindex', 'role', 'aria-roledescription', 'aria-label'].forEach((a) => this.stage.removeAttribute(a));
			this.wrapper.classList.remove('is-ready', 'is-loading', 'is-fullscreen', 'is-fullscreen-fallback');
			this.cache = [];
			this.hiCache = [];
			delete this.wrapper.__pg360Instance;
		}
	}

	function initElement(wrapper, config) {
		if (!wrapper) return null;
		return wrapper.__pg360Instance || new PG360Viewer(wrapper, config);
	}

	function initAll(root) {
		const scope = root || document;
		return Array.from(scope.querySelectorAll('.pg360-wrapper[data-pg360-config]')).map((el) => initElement(el));
	}

	window.PG360 = { Viewer: PG360Viewer, initAll, initElement, version: VERSION };

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', () => initAll());
	} else {
		initAll();
	}
})();
