/**
 * PG 360° Generator - Classic Editor Shortcode Picker
 *
 * @since 3.0.0
 */
(function () {
	'use strict';

	const cfg = window.pg360PickerData || {};

	document.addEventListener('click', async (e) => {
		const btn = e.target.closest('#pg360-open-picker');
		if (!btn) return;

		e.preventDefault();
		let modal = document.getElementById('pg360-picker-modal');
		if (!modal) {
			modal = document.createElement('div');
			modal.id = 'pg360-picker-modal';
			modal.className = 'pg360-picker-modal';
			modal.innerHTML = `
				<div class="pg360-picker-backdrop"></div>
				<div class="pg360-picker-dialog" role="dialog" aria-modal="true">
					<div class="pg360-picker-head">
						<h3></h3>
						<button type="button" class="pg360-picker-close">&times;</button>
					</div>
					<div class="pg360-picker-list" id="pg360-picker-list"></div>
					<div class="pg360-picker-foot">
						<button type="button" class="button pg360-picker-close" id="pg360-picker-cancel"></button>
						<button type="button" class="button button-primary" id="pg360-picker-insert"></button>
					</div>
				</div>
			`;
			modal.querySelector('.pg360-picker-head h3').textContent = cfg.title || 'Insert 360° View';
			modal.querySelector('#pg360-picker-cancel').textContent = cfg.cancelText || 'Cancel';
			modal.querySelector('#pg360-picker-insert').textContent = cfg.insertText || 'Insert Selected';
			document.body.appendChild(modal);

			modal.querySelectorAll('.pg360-picker-close, .pg360-picker-backdrop').forEach((el) => {
				el.addEventListener('click', () => {
					modal.style.display = 'none';
				});
			});

			modal.querySelector('#pg360-picker-insert').addEventListener('click', () => {
				const checked = modal.querySelectorAll('input[name="pg360_pick"]:checked');
				if (checked.length > 0 && typeof window.send_to_editor === 'function') {
					const tags = Array.from(checked).map((c) => `[pg360 id="${c.value}"]`);
					window.send_to_editor(tags.join('\n'));
				}
				modal.style.display = 'none';
			});
		}

		modal.style.display = 'flex';
		const listEl = document.getElementById('pg360-picker-list');
		listEl.textContent = 'Loading…';

		try {
			const projects = await wp.apiFetch({ path: '/pg360/v1/projects' });
			if (!Array.isArray(projects) || projects.length === 0) {
				listEl.textContent = cfg.emptyText || 'No 360° projects found.';
				return;
			}

			listEl.innerHTML = '';
			projects.forEach((p) => {
				const item = document.createElement('label');
				item.className = 'pg360-picker-item';

				const chk = document.createElement('input');
				chk.type = 'checkbox';
				chk.name = 'pg360_pick';
				chk.value = String(p.ID);
				item.appendChild(chk);

				if (p.images && p.images[0] && p.images[0].ImageURL) {
					const img = document.createElement('img');
					img.src = p.images[0].ImageURL;
					img.alt = '';
					item.appendChild(img);
				}

				const span = document.createElement('span');
				const strong = document.createElement('strong');
				strong.textContent = p.ProjectName || `Project #${p.ID}`;
				const br = document.createElement('br');
				const small = document.createElement('small');
				const count = p.images ? p.images.length : 0;
				small.textContent = `[pg360 id="${p.ID}"] • ${count} frames`;
				span.append(strong, br, small);
				item.appendChild(span);

				listEl.appendChild(item);
			});
		} catch (err) {
			listEl.textContent = err.message || 'Failed to load 360° projects.';
		}
	});
})();
