/**
 * PG 360° Generator - Gallery Manager (Edit, HotSpots, Frames, Delete)
 *
 * @since 3.0.0
 */
(function () {
	'use strict';

	const apiFetch = wp.apiFetch;
	let projectsCache = {};

	// Modal helpers
	function openModal(id) {
		const m = document.getElementById(id);
		if (m) m.hidden = false;
	}
	function closeAllModals() {
		document.querySelectorAll('.pg360-modal').forEach((m) => {
			m.hidden = true;
		});
	}
	document.querySelectorAll('.pg360-modal-close, .pg360-modal-backdrop').forEach((el) => {
		el.addEventListener('click', closeAllModals);
	});

	// Shortcode copy
	document.querySelectorAll('.pg360-copy-sc').forEach((btn) => {
		btn.addEventListener('click', async () => {
			const sc = btn.getAttribute('data-shortcode');
			try {
				await navigator.clipboard.writeText(sc);
				const prev = btn.textContent;
				btn.textContent = 'Copied!';
				setTimeout(() => {
					btn.textContent = prev;
				}, 1500);
			} catch (e) {
				window.prompt('Copy shortcode:', sc);
			}
		});
	});

	async function loadProject(id) {
		const data = await apiFetch({ path: `/pg360/v1/projects/${id}` });
		projectsCache[id] = data;
		return data;
	}

	// =========================================================
	// 1. EDIT OPTIONS MODAL
	// =========================================================
	const editForm = document.getElementById('pg360-edit-form');
	const editStatus = document.getElementById('pg360-edit-status');
	const filterSelect = document.getElementById('edit-ColorFilter');
	const filterImg = document.getElementById('edit-filter-preview-img');
	const sliderKeys = ['brightness', 'contrast', 'grayscale', 'saturate', 'sepia', 'opacity'];

	// Tabs switching
	document.querySelectorAll('#pg360-edit-modal .pg360-tab-btn').forEach((btn) => {
		btn.addEventListener('click', () => {
			const tab = btn.getAttribute('data-tab');
			document.querySelectorAll('#pg360-edit-modal .pg360-tab-btn').forEach((b) => b.classList.remove('is-active'));
			document.querySelectorAll('#pg360-edit-modal .pg360-tab-panel').forEach((p) => p.classList.remove('is-active'));
			btn.classList.add('is-active');
			const panel = document.querySelector(`#pg360-edit-modal .pg360-tab-panel[data-panel="${tab}"]`);
			if (panel) panel.classList.add('is-active');
		});
	});

	function updateFilterPreview() {
		if (!filterImg) return;
		const preset = filterSelect.value;
		const map = {
			default: 'none',
			BW: 'grayscale(100%)',
			PGfilter1: 'sepia(80%) contrast(105%)',
			PGfilter2: 'saturate(180%)',
			PGfilter3: 'hue-rotate(310deg) saturate(135%)',
			PGfilter4: 'hue-rotate(85deg) saturate(130%)',
			PGfilter5: 'brightness(110%) contrast(92%) saturate(120%)',
			PGfilter6: 'contrast(145%) brightness(105%)',
		};

		if (preset === 'custom') {
			const vals = {};
			sliderKeys.forEach((k) => {
				const el = document.getElementById(`fs-${k}`);
				vals[k] = el ? el.value : 100;
				const label = document.getElementById(`val-${k}`);
				if (label) label.textContent = vals[k];
			});
			filterImg.style.filter = `brightness(${vals.brightness}%) contrast(${vals.contrast}%) grayscale(${vals.grayscale}%) saturate(${vals.saturate}%) sepia(${vals.sepia}%) opacity(${vals.opacity}%)`;
		} else {
			filterImg.style.filter = map[preset] || 'none';
		}
	}

	if (filterSelect) {
		filterSelect.addEventListener('change', updateFilterPreview);
		sliderKeys.forEach((k) => {
			const slider = document.getElementById(`fs-${k}`);
			if (slider) {
				slider.addEventListener('input', () => {
					filterSelect.value = 'custom';
					const label = document.getElementById(`val-${k}`);
					if (label) label.textContent = slider.value;
					updateFilterPreview();
				});
			}
		});
	}

	const resetFilterBtn = document.getElementById('edit-filter-reset');
	if (resetFilterBtn) {
		resetFilterBtn.addEventListener('click', () => {
			filterSelect.value = 'default';
			const defaults = { brightness: 100, contrast: 100, grayscale: 0, saturate: 100, sepia: 0, opacity: 100 };
			sliderKeys.forEach((k) => {
				const el = document.getElementById(`fs-${k}`);
				const lbl = document.getElementById(`val-${k}`);
				if (el) el.value = defaults[k];
				if (lbl) lbl.textContent = defaults[k];
			});
			updateFilterPreview();
		});
	}

	document.querySelectorAll('.pg360-btn-edit').forEach((btn) => {
		btn.addEventListener('click', async () => {
			const id = btn.getAttribute('data-project-id');
			const p = await loadProject(id);

			document.getElementById('edit-ID').value = p.ID;
			document.getElementById('edit-ProjectName').value = p.ProjectName;
			document.getElementById('edit-CursorShape').value = p.CursorShape || 'grab';
			document.getElementById('edit-ProjectWidth').value = p.ProjectWidth;
			document.getElementById('edit-ProjectHeight').value = p.ProjectHeight;
			document.getElementById('edit-Display360Hint').checked = !!p.Display360Hint;
			document.getElementById('edit-360Hint').value = p['360Hint'] || '';
			document.getElementById('edit-DisplayMouseHint').checked = !!p.DisplayMouseHint;
			document.getElementById('edit-MouseHint').value = p.MouseHint || '';
			document.getElementById('edit-DisableRightClick').checked = !!p.DisableRightClick;

			filterSelect.value = p.ColorFilter || 'default';
			const fs = p.FilterSettings || {};
			sliderKeys.forEach((k) => {
				const val = fs[k] !== undefined ? fs[k] : (k === 'grayscale' || k === 'sepia' ? 0 : 100);
				const el = document.getElementById(`fs-${k}`);
				const lbl = document.getElementById(`val-${k}`);
				if (el) el.value = val;
				if (lbl) lbl.textContent = val;
			});
			if (filterImg && p.images && p.images[0]) {
				filterImg.src = p.images[0].ImageURL;
			}
			updateFilterPreview();

			document.getElementById('edit-Mode').value = p.Mode || 'auto';
			document.getElementById('edit-360Type').value = p['360Type'] || 'loops';
			document.getElementById('edit-NoOfLayer').value = p.NoOfLayer;
			document.getElementById('edit-Speed').value = p.Speed;
			document.getElementById('edit-Preloader').value = p.Preloader;
			document.getElementById('edit-Interactive').checked = !!p.Interactive;
			document.getElementById('edit-DisplayControlBtn').checked = !!p.DisplayControlBtn;
			document.getElementById('edit-EnableZoom').checked = !!p.EnableZoom;
			document.getElementById('edit-CW').checked = !!p.CW;
			document.getElementById('edit-wheelable').checked = !!p.wheelable;
			document.getElementById('edit-ClickFree').checked = !!p.ClickFree;
			document.getElementById('edit-Orientable').checked = !!p.Orientable;
			document.getElementById('edit-Shy').checked = !!p.Shy;

			document.getElementById('edit-saleText').value = p.saleText || '';
			document.getElementById('edit-overlay').checked = !!p.overlay;
			document.getElementById('edit-overlayText').value = p.overlayText || '';
			document.getElementById('edit-EnableWatermark').checked = !!p.EnableWatermark;
			document.getElementById('edit-WatermarkText').value = p.WatermarkText || '';

			editStatus.textContent = '';
			openModal('pg360-edit-modal');
		});
	});

	if (editForm) {
		editForm.addEventListener('submit', async (e) => {
			e.preventDefault();
			const id = document.getElementById('edit-ID').value;
			editStatus.textContent = 'Saving…';

			const payload = {
				ProjectName: document.getElementById('edit-ProjectName').value,
				CursorShape: document.getElementById('edit-CursorShape').value,
				ProjectWidth: parseInt(document.getElementById('edit-ProjectWidth').value, 10),
				ProjectHeight: parseInt(document.getElementById('edit-ProjectHeight').value, 10),
				Display360Hint: document.getElementById('edit-Display360Hint').checked,
				'360Hint': document.getElementById('edit-360Hint').value,
				DisplayMouseHint: document.getElementById('edit-DisplayMouseHint').checked,
				MouseHint: document.getElementById('edit-MouseHint').value,
				DisableRightClick: document.getElementById('edit-DisableRightClick').checked,
				ColorFilter: filterSelect.value,
				FilterSettings: {
					brightness: parseInt(document.getElementById('fs-brightness').value, 10),
					contrast: parseInt(document.getElementById('fs-contrast').value, 10),
					grayscale: parseInt(document.getElementById('fs-grayscale').value, 10),
					saturate: parseInt(document.getElementById('fs-saturate').value, 10),
					sepia: parseInt(document.getElementById('fs-sepia').value, 10),
					opacity: parseInt(document.getElementById('fs-opacity').value, 10),
				},
				Mode: document.getElementById('edit-Mode').value,
				'360Type': document.getElementById('edit-360Type').value,
				NoOfLayer: parseInt(document.getElementById('edit-NoOfLayer').value, 10),
				Speed: parseInt(document.getElementById('edit-Speed').value, 10),
				Preloader: parseInt(document.getElementById('edit-Preloader').value, 10),
				Interactive: document.getElementById('edit-Interactive').checked,
				DisplayControlBtn: document.getElementById('edit-DisplayControlBtn').checked,
				EnableZoom: document.getElementById('edit-EnableZoom').checked,
				CW: document.getElementById('edit-CW').checked,
				wheelable: document.getElementById('edit-wheelable').checked,
				ClickFree: document.getElementById('edit-ClickFree').checked,
				Orientable: document.getElementById('edit-Orientable').checked,
				Shy: document.getElementById('edit-Shy').checked,
				saleText: document.getElementById('edit-saleText').value,
				overlay: document.getElementById('edit-overlay').checked,
				overlayText: document.getElementById('edit-overlayText').value,
				EnableWatermark: document.getElementById('edit-EnableWatermark').checked,
				WatermarkText: document.getElementById('edit-WatermarkText').value,
			};

			try {
				await apiFetch({
					path: `/pg360/v1/projects/${id}`,
					method: 'POST',
					data: payload,
				});
				window.location.reload();
			} catch (err) {
				editStatus.textContent = err.message || 'Save failed.';
				editStatus.className = 'pg360-feedback is-error';
			}
		});
	}

	// =========================================================
	// 2. HOTSPOTS STUDIO MODAL
	// =========================================================
	const hsMount = document.getElementById('pg360-hs-preview-mount');
	const hsForm = document.getElementById('pg360-hs-form');
	const hsList = document.getElementById('pg360-hs-list');
	const hsFrameLabel = document.getElementById('pg360-hs-frame-label');
	const hsPosLabel = document.getElementById('pg360-hs-pos-label');

	function renderHotspotList(project) {
		hsList.innerHTML = '';
		const anns = project.annotations || [];
		if (anns.length === 0) {
			hsList.innerHTML = '<p class="description">No hotspots yet. Click on the preview to pick a position.</p>';
			return;
		}
		anns.forEach((ann) => {
			const row = document.createElement('div');
			row.className = 'pg360-hs-item';
			const info = document.createElement('div');
			info.innerHTML = `<strong>${escapeHtml(ann.AnnotationTitle || 'HotSpot')}</strong><br><small>${
				ann.AnnotationView ? 'All frames' : `Frame ${ann.FrameIndex + 1} / Row ${ann.RowIndex + 1}`
			} • X:${ann.PosX}% Y:${ann.PosY}%</small>`;

			const del = document.createElement('button');
			del.type = 'button';
			del.className = 'button button-small';
			del.textContent = 'Delete';
			del.addEventListener('click', async () => {
				try {
					const updated = await apiFetch({
						path: `/pg360/v1/projects/${project.ID}/annotations/${ann.AnnotationID}`,
						method: 'DELETE',
					});
					projectsCache[project.ID] = updated;
					mountHotspotPreview(updated);
				} catch (err) {
					window.alert(err.message || 'Could not delete hotspot.');
				}
			});

			row.append(info, del);
			hsList.appendChild(row);
		});
	}

	let studioViewer = null;

	function mountHotspotPreview(project) {
		if (studioViewer && studioViewer.destroy) studioViewer.destroy();
		studioViewer = null;
		hsMount.innerHTML = '';
		const card = document.querySelector(`.pg360-project-card[data-project-id="${project.ID}"] .pg360-wrapper`);
		if (!card) return;

		const rawCfg = JSON.parse(card.getAttribute('data-pg360-config'));
		rawCfg.speed = 0;
		rawCfg.shy = false;
		rawCfg.enableZoom = false;
		rawCfg.clickFree = false;
		rawCfg.interactive = true;
		rawCfg.cursor = 'crosshair';
		rawCfg.annotations = project.annotations || [];

		const wrap = document.createElement('div');
		wrap.className = 'pg360-wrapper';
		wrap.style.width = '100%';
		wrap.setAttribute('data-pg360-config', JSON.stringify(rawCfg));

		// Use the same shape as the live viewer so pins land where visitors will see them.
		const liveStage = card.querySelector('.pg360-stage');
		const aspect = (liveStage && liveStage.style.aspectRatio) || '16 / 9';
		const poster = (rawCfg.images && rawCfg.images[0]) || '';
		wrap.innerHTML = `
			<div class="pg360-stage" style="aspect-ratio:${escapeHtml(aspect)};">
				<img class="pg360-frame-img" src="${escapeHtml(poster)}" alt="" draggable="false" />
				<div class="pg360-preloader-bar"><span></span></div>
				<div class="pg360-hotspots-layer"></div>
			</div>
			<div class="pg360-controls">
				<button type="button" class="pg360-ctrl-btn" data-pg360-action="prev" aria-label="Previous">‹</button>
				<button type="button" class="pg360-ctrl-btn" data-pg360-action="next" aria-label="Next">›</button>
			</div>
		`;

		hsMount.appendChild(wrap);
		studioViewer = window.PG360.initElement(wrap);

		wrap.addEventListener('pg360:frameChange', (e) => {
			document.getElementById('hs-frame-index').value = e.detail.frame;
			document.getElementById('hs-row-index').value = e.detail.row;
			hsFrameLabel.textContent = `Frame ${e.detail.frame + 1} / Row ${e.detail.row + 1}`;
		});

		const stage = wrap.querySelector('.pg360-stage');
		// A drag rotates the view; only a click without movement places a pin.
		let downAt = null;
		stage.addEventListener('pointerdown', (e) => {
			downAt = { x: e.clientX, y: e.clientY };
		});
		stage.addEventListener('click', (e) => {
			if (e.target.closest('.pg360-hotspot')) return;
			if (downAt && Math.hypot(e.clientX - downAt.x, e.clientY - downAt.y) > 5) return;
			// Hotspots are stored as a percentage of the frame image, not of the box around it.
			const pos = studioViewer && studioViewer.clientToImage ? studioViewer.clientToImage(e.clientX, e.clientY) : null;
			if (!pos) return;
			const x = pos.x.toFixed(1);
			const y = pos.y.toFixed(1);
			document.getElementById('hs-pos-x').value = x;
			document.getElementById('hs-pos-y').value = y;
			hsPosLabel.textContent = `X: ${x}% • Y: ${y}%`;
		});

		renderHotspotList(project);
	}

	document.querySelectorAll('.pg360-btn-hotspots').forEach((btn) => {
		btn.addEventListener('click', async () => {
			const id = btn.getAttribute('data-project-id');
			document.getElementById('hs-project-id').value = id;
			const project = await loadProject(id);
			mountHotspotPreview(project);
			openModal('pg360-hotspots-modal');
		});
	});

	if (hsForm) {
		hsForm.addEventListener('submit', async (e) => {
			e.preventDefault();
			const id = document.getElementById('hs-project-id').value;
			let updated;
			try {
				updated = await apiFetch({
				path: `/pg360/v1/projects/${id}/annotations`,
				method: 'POST',
				data: {
					AnnotationTitle: document.getElementById('hs-title').value,
					AnnotationText: document.getElementById('hs-text').value,
					AnnotationUrl: document.getElementById('hs-url').value,
					FrameIndex: parseInt(document.getElementById('hs-frame-index').value, 10) || 0,
					RowIndex: parseInt(document.getElementById('hs-row-index').value, 10) || 0,
					PosX: parseFloat(document.getElementById('hs-pos-x').value) || 50,
					PosY: parseFloat(document.getElementById('hs-pos-y').value) || 50,
					AnnotationView: document.getElementById('hs-all-frames').checked ? 1 : 0,
				},
				});
			} catch (err) {
				window.alert(err.message || 'Could not save hotspot.');
				return;
			}
			hsForm.reset();
			projectsCache[id] = updated;
			mountHotspotPreview(updated);
		});
	}

	const hsClearAllBtn = document.getElementById('pg360-hs-clear-all');
	if (hsClearAllBtn) {
		hsClearAllBtn.addEventListener('click', async () => {
			const id = document.getElementById('hs-project-id').value;
			if (!window.confirm('Delete all hotspots for this project?')) return;
			const updated = await apiFetch({
				path: `/pg360/v1/projects/${id}/annotations`,
				method: 'DELETE',
			});
			projectsCache[id] = updated;
			mountHotspotPreview(updated);
		});
	}

	// =========================================================
	// 3. MANAGE FRAMES MODAL
	// =========================================================
	let mfProjectId = 0;
	let mfImages = [];
	const mfGrid = document.getElementById('pg360-mf-grid');

	function renderMfGrid() {
		mfGrid.innerHTML = '';
		mfImages.forEach((img, idx) => {
			const tile = document.createElement('div');
			tile.className = 'pg360-frame-tile';

			const badge = document.createElement('span');
			badge.className = 'pg360-frame-index';
			badge.textContent = `#${idx + 1}`;

			const thumb = document.createElement('img');
			thumb.src = img.ImageURL;
			thumb.alt = '';

			const name = document.createElement('div');
			name.className = 'pg360-frame-name';
			name.textContent = img.ImageURL.split('/').pop();

			const btns = document.createElement('div');
			btns.className = 'pg360-frame-btns';

			const l = document.createElement('button');
			l.type = 'button';
			l.className = 'button';
			l.textContent = '←';
			l.disabled = idx === 0;
			l.addEventListener('click', () => {
				[mfImages[idx - 1], mfImages[idx]] = [mfImages[idx], mfImages[idx - 1]];
				renderMfGrid();
			});

			const r = document.createElement('button');
			r.type = 'button';
			r.className = 'button';
			r.textContent = '→';
			r.disabled = idx === mfImages.length - 1;
			r.addEventListener('click', () => {
				[mfImages[idx], mfImages[idx + 1]] = [mfImages[idx + 1], mfImages[idx]];
				renderMfGrid();
			});

			const del = document.createElement('button');
			del.type = 'button';
			del.className = 'button';
			del.textContent = '×';
			del.style.color = '#dc2626';
			del.disabled = mfImages.length <= 1;
			del.addEventListener('click', () => {
				mfImages.splice(idx, 1);
				renderMfGrid();
			});

			btns.append(l, r, del);
			tile.append(badge, thumb, name, btns);
			mfGrid.appendChild(tile);
		});
	}

	document.querySelectorAll('.pg360-btn-frames').forEach((btn) => {
		btn.addEventListener('click', async () => {
			mfProjectId = btn.getAttribute('data-project-id');
			const p = await loadProject(mfProjectId);
			mfImages = (p.images || []).slice();
			renderMfGrid();
			openModal('pg360-frames-modal');
		});
	});

	const mfAddBtn = document.getElementById('pg360-mf-add');
	if (mfAddBtn) {
		mfAddBtn.addEventListener('click', () => {
			const frame = wp.media({
				title: 'Add 360° Frames',
				button: { text: 'Add Frames' },
				multiple: 'add',
				library: { type: 'image' },
			});
			frame.on('select', () => {
				frame.state().get('selection').each((att) => {
					const d = att.toJSON();
					mfImages.push({ AttachmentID: d.id, ImageURL: d.url });
				});
				renderMfGrid();
			});
			frame.open();
		});
	}

	document.getElementById('pg360-mf-sort').addEventListener('click', () => {
		mfImages.sort((a, b) =>
			a.ImageURL.split('/').pop().localeCompare(b.ImageURL.split('/').pop(), undefined, { numeric: true })
		);
		renderMfGrid();
	});
	document.getElementById('pg360-mf-reverse').addEventListener('click', () => {
		mfImages.reverse();
		renderMfGrid();
	});
	document.getElementById('pg360-mf-save').addEventListener('click', async () => {
		// Existing frames (including legacy frames without an attachment) are referenced
		// by ImageID so they are kept; frames added from the Media Library by AttachmentID.
		const frames = mfImages
			.map((i) => (i.ImageID ? { image_id: i.ImageID } : { attachment_id: i.AttachmentID }))
			.filter((f) => f.image_id || f.attachment_id);
		if (frames.length === 0) {
			return;
		}
		const saveBtn = document.getElementById('pg360-mf-save');
		saveBtn.disabled = true;
		try {
			await apiFetch({
				path: `/pg360/v1/projects/${mfProjectId}`,
				method: 'POST',
				data: { frames },
			});
			window.location.reload();
		} catch (err) {
			saveBtn.disabled = false;
			window.alert(err.message || 'Could not save frame order.');
		}
	});

	// =========================================================
	// 4. DELETE PROJECT MODAL
	// =========================================================
	let deleteTargetId = 0;
	document.querySelectorAll('.pg360-btn-delete').forEach((btn) => {
		btn.addEventListener('click', () => {
			deleteTargetId = btn.getAttribute('data-project-id');
			document.getElementById('pg360-delete-media-chk').checked = false;
			openModal('pg360-delete-modal');
		});
	});

	document.getElementById('pg360-confirm-delete').addEventListener('click', async () => {
		const deleteMedia = document.getElementById('pg360-delete-media-chk').checked ? '1' : '0';
		await apiFetch({
			path: `/pg360/v1/projects/${deleteTargetId}?delete_attachments=${deleteMedia}`,
			method: 'DELETE',
		});
		window.location.reload();
	});

	function escapeHtml(str) {
		return String(str).replace(/[&<>"']/g, (m) => ({
			'&': '&amp;',
			'<': '&lt;',
			'>': '&gt;',
			'"': '&quot;',
			"'": '&#39;',
		}[m]));
	}
})();
