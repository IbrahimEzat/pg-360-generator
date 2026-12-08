/**
 * PG 360° Generator - New Project Uploader & Frame Sequencer
 *
 * @since 3.0.0
 */
(function () {
	'use strict';

	const cfg = window.pg360AdminConfig || {};
	const dropzone = document.getElementById('pg360-dropzone');
	const fileInput = document.getElementById('pg360-file-input');
	const browseBtn = document.getElementById('pg360-browse-files');
	const mediaLibBtn = document.getElementById('pg360-open-media-lib');
	const framesGrid = document.getElementById('pg360-frames-grid');
	const frameCountEl = document.getElementById('pg360-frame-count');
	const modeBadge = document.getElementById('pg360-mode-badge');
	const layersInput = document.getElementById('pg360-new-layers');
	const nameInput = document.getElementById('pg360-new-name');
	const createBtn = document.getElementById('pg360-create-project');
	const feedbackEl = document.getElementById('pg360-create-feedback');
	const progressBox = document.getElementById('pg360-upload-progress');
	const progressFill = progressBox ? progressBox.querySelector('.pg360-progress-fill') : null;
	const uploadStatus = document.getElementById('pg360-upload-status');

	if (!dropzone || !framesGrid) {
		return;
	}

	let frames = []; // { id, url, thumb, filename }
	let dragIndex = null;

	function updateModeBadge() {
		const count = frames.length;
		const layers = Math.max(1, parseInt(layersInput.value, 10) || 1);
		frameCountEl.textContent = String(count);
		createBtn.disabled = count === 0;

		if (count === 0) {
			modeBadge.textContent = 'Waiting for images…';
		} else if (count === 1) {
			modeBadge.textContent = '360° Stitched Panorama (1 image)';
		} else if (layers > 1) {
			modeBadge.textContent = `3D Multi-Row (${layers} rows × ~${Math.floor(count / layers)} frames)`;
		} else {
			modeBadge.textContent = `360° Interactive Spin (${count} frames)`;
		}
	}

	function renderFrames() {
		updateModeBadge();
		if (frames.length === 0) {
			framesGrid.innerHTML = '<div class="pg360-empty-frames">No frames added yet.</div>';
			return;
		}

		framesGrid.innerHTML = '';
		frames.forEach((frame, idx) => {
			const tile = document.createElement('div');
			tile.className = 'pg360-frame-tile';
			tile.draggable = true;

			tile.addEventListener('dragstart', () => {
				dragIndex = idx;
				tile.style.opacity = '0.5';
			});
			tile.addEventListener('dragend', () => {
				tile.style.opacity = '1';
				dragIndex = null;
			});
			tile.addEventListener('dragover', (e) => e.preventDefault());
			tile.addEventListener('drop', (e) => {
				e.preventDefault();
				if (dragIndex === null || dragIndex === idx) return;
				const [moved] = frames.splice(dragIndex, 1);
				frames.splice(idx, 0, moved);
				renderFrames();
			});

			const badge = document.createElement('span');
			badge.className = 'pg360-frame-index';
			badge.textContent = `#${idx + 1}`;

			const img = document.createElement('img');
			img.src = frame.thumb || frame.url;
			img.alt = frame.filename || '';

			const fname = document.createElement('div');
			fname.className = 'pg360-frame-name';
			fname.title = frame.filename || '';
			fname.textContent = frame.filename || `Frame ${idx + 1}`;

			const btns = document.createElement('div');
			btns.className = 'pg360-frame-btns';

			const leftBtn = document.createElement('button');
			leftBtn.type = 'button';
			leftBtn.className = 'button';
			leftBtn.textContent = '←';
			leftBtn.disabled = idx === 0;
			leftBtn.addEventListener('click', () => {
				if (idx > 0) {
					[frames[idx - 1], frames[idx]] = [frames[idx], frames[idx - 1]];
					renderFrames();
				}
			});

			const rightBtn = document.createElement('button');
			rightBtn.type = 'button';
			rightBtn.className = 'button';
			rightBtn.textContent = '→';
			rightBtn.disabled = idx === frames.length - 1;
			rightBtn.addEventListener('click', () => {
				if (idx < frames.length - 1) {
					[frames[idx], frames[idx + 1]] = [frames[idx + 1], frames[idx]];
					renderFrames();
				}
			});

			const delBtn = document.createElement('button');
			delBtn.type = 'button';
			delBtn.className = 'button';
			delBtn.textContent = '×';
			delBtn.style.color = '#dc2626';
			delBtn.addEventListener('click', () => {
				frames.splice(idx, 1);
				renderFrames();
			});

			btns.append(leftBtn, rightBtn, delBtn);
			tile.append(badge, img, fname, btns);
			framesGrid.appendChild(tile);
		});
	}

	async function uploadFiles(fileList) {
		const valid = Array.from(fileList).filter((f) => f.type.startsWith('image/'));
		if (!valid.length) return;

		// Sort incoming files naturally by filename first
		valid.sort((a, b) => a.name.localeCompare(b.name, undefined, { numeric: true, sensitivity: 'base' }));

		progressBox.hidden = false;
		let done = 0;

		for (const file of valid) {
			uploadStatus.textContent = `Uploading ${done + 1} of ${valid.length}: ${file.name}`;
			const formData = new FormData();
			formData.append('file', file);

			try {
				const res = await fetch(`${cfg.restBase}/upload`, {
					method: 'POST',
					headers: { 'X-WP-Nonce': cfg.restNonce },
					body: formData,
				});
				const data = await res.json();
				if (res.ok && data.id) {
					frames.push(data);
				} else {
					setFeedback(data.message || `Failed to upload ${file.name}`, true);
				}
			} catch (err) {
				setFeedback(`Upload error for ${file.name}`, true);
			}

			done += 1;
			if (progressFill) {
				progressFill.style.width = `${Math.round((done / valid.length) * 100)}%`;
			}
			renderFrames();
		}

		uploadStatus.textContent = `Uploaded ${done} file(s).`;
		setTimeout(() => {
			progressBox.hidden = true;
			if (progressFill) progressFill.style.width = '0%';
		}, 1500);
	}

	function setFeedback(msg, isError) {
		feedbackEl.textContent = msg;
		feedbackEl.className = 'pg360-feedback ' + (isError ? 'is-error' : 'is-success');
	}

	browseBtn.addEventListener('click', () => fileInput.click());
	fileInput.addEventListener('change', (e) => {
		uploadFiles(e.target.files);
		e.target.value = '';
	});

	dropzone.addEventListener('dragover', (e) => {
		e.preventDefault();
		dropzone.classList.add('is-dragover');
	});
	dropzone.addEventListener('dragleave', () => dropzone.classList.remove('is-dragover'));
	dropzone.addEventListener('drop', (e) => {
		e.preventDefault();
		dropzone.classList.remove('is-dragover');
		if (e.dataTransfer && e.dataTransfer.files) {
			uploadFiles(e.dataTransfer.files);
		}
	});

	mediaLibBtn.addEventListener('click', () => {
		const frame = wp.media({
			title: 'Select 360° Frame Images',
			button: { text: 'Add Selected Frames' },
			multiple: 'add',
			library: { type: 'image' },
		});
		frame.on('select', () => {
			const selection = frame.state().get('selection');
			selection.each((att) => {
				const d = att.toJSON();
				frames.push({
					id: d.id,
					url: d.url,
					thumb: d.sizes && d.sizes.medium ? d.sizes.medium.url : d.url,
					filename: d.filename || d.title || `image-${d.id}`,
				});
			});
			renderFrames();
		});
		frame.open();
	});

	document.getElementById('pg360-sort-natural').addEventListener('click', () => {
		frames.sort((a, b) =>
			(a.filename || '').localeCompare(b.filename || '', undefined, { numeric: true, sensitivity: 'base' })
		);
		renderFrames();
	});

	document.getElementById('pg360-reverse-frames').addEventListener('click', () => {
		frames.reverse();
		renderFrames();
	});

	document.getElementById('pg360-clear-frames').addEventListener('click', () => {
		frames = [];
		renderFrames();
	});

	layersInput.addEventListener('input', updateModeBadge);

	createBtn.addEventListener('click', async () => {
		if (frames.length === 0) return;

		createBtn.disabled = true;
		setFeedback('Creating project…', false);

		try {
			const project = await wp.apiFetch({
				path: '/pg360/v1/projects',
				method: 'POST',
				data: {
					ProjectName: nameInput.value.trim() || cfg.defaultName || 'Project',
					attachment_ids: frames.map((f) => f.id),
					settings: {
						NoOfLayer: Math.max(1, parseInt(layersInput.value, 10) || 1),
					},
				},
			});

			setFeedback(`Created "${project.ProjectName}"! Redirecting to Gallery…`, false);
			window.location.href = cfg.galleryUrl;
		} catch (err) {
			createBtn.disabled = false;
			setFeedback(err.message || 'Could not create project.', true);
		}
	});

	renderFrames();
})();
