/**
 * 360° Generator: WooCommerce product gallery integration.
 *
 * - Button mode: moves the "360° view" button over the gallery and opens the
 *   view in a <dialog> lightbox. The viewer starts the first time it opens.
 * - Gallery mode: marks the 360° slide's thumbnail so it is recognisable, and
 *   while the 360° slide is showing, the gallery's zoom button opens the
 *   viewer full screen (the image lightbox has no entry for it).
 */
(function () {
	'use strict';

	function setupButton(button) {
		const dialog = document.getElementById(button.getAttribute('aria-controls'));
		if (!dialog || typeof dialog.showModal !== 'function') {
			return;
		}
		const gallery = button.closest('.woocommerce-product-gallery');
		if (gallery) {
			gallery.appendChild(button);
		}
		// The dialog lives at the end of <body> so no gallery styles reach it.
		document.body.appendChild(dialog);
		button.hidden = false;

		const body = dialog.querySelector('.pg360-wc-body');
		const template = dialog.querySelector('.pg360-wc-template');
		let started = false;

		button.addEventListener('click', () => {
			dialog.showModal();
			if (!started && template && body && window.PG360) {
				body.appendChild(template.content.cloneNode(true));
				const wrapper = body.querySelector('.pg360-wrapper');
				if (wrapper) {
					window.PG360.initElement(wrapper);
				}
				started = true;
			}
			const stage = body && body.querySelector('.pg360-stage');
			if (stage) {
				stage.focus({ preventScroll: true });
			}
		});

		dialog.querySelector('.pg360-wc-close').addEventListener('click', () => dialog.close());
		// Click on the backdrop closes it.
		dialog.addEventListener('click', (event) => {
			if (event.target === dialog) {
				dialog.close();
			}
		});
		dialog.addEventListener('close', () => button.focus());
	}

	function labelThumbnail(slide) {
		const gallery = slide.closest('.woocommerce-product-gallery');
		if (!gallery) {
			return;
		}
		const index = Array.from(slide.parentNode.children)
			.filter((el) => el.classList.contains('woocommerce-product-gallery__image'))
			.indexOf(slide);
		// Flexslider builds the thumbnail list after load.
		let tries = 0;
		const mark = () => {
			const thumbs = gallery.querySelectorAll('.flex-control-thumbs li');
			if (thumbs[index]) {
				thumbs[index].classList.add('pg360-wc-thumb');
				thumbs[index].setAttribute('data-pg360-label', slide.getAttribute('data-pg360-label') || '360°');
			} else if (tries++ < 20) {
				setTimeout(mark, 250);
			}
		};
		mark();
	}

	function routeZoomButton(slide) {
		const gallery = slide.closest('.woocommerce-product-gallery');
		if (!gallery) {
			return;
		}
		gallery.addEventListener(
			'click',
			(event) => {
				const trigger = event.target.closest('.woocommerce-product-gallery__trigger');
				if (!trigger) {
					return;
				}
				const active = gallery.querySelector('.flex-active-slide');
				if (active ? active !== slide : slide !== gallery.querySelector('.woocommerce-product-gallery__image')) {
					return;
				}
				const fullscreen = slide.querySelector('[data-pg360-action="fullscreen"]');
				if (fullscreen) {
					event.preventDefault();
					event.stopImmediatePropagation();
					fullscreen.click();
				}
			},
			true
		);
	}

	function init() {
		document.querySelectorAll('.pg360-wc-open[aria-controls]').forEach(setupButton);
		document.querySelectorAll('.pg360-wc-slide').forEach((slide) => {
			labelThumbnail(slide);
			routeZoomButton(slide);
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
