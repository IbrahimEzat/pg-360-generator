(function (wp) {
	'use strict';

	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment, useEffect, useState } = wp.element;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, SelectControl, RangeControl, Placeholder, Spinner } = wp.components;
	const { __ } = wp.i18n;
	const apiFetch = wp.apiFetch;

	registerBlockType('pg360/viewer', {
		edit: function (props) {
			const { attributes, setAttributes } = props;
			const { projectId, width, autoplayMode, autoplay } = attributes;
			// Blocks saved by 3.0.0 only stored `autoplay` when it was switched off.
			const effectiveMode = autoplayMode && autoplayMode !== 'project' ? autoplayMode : autoplay === false ? 'off' : 'project';
			const blockProps = useBlockProps();

			const [projects, setProjects] = useState([]);
			const [loading, setLoading] = useState(true);

			useEffect(() => {
				let mounted = true;
				apiFetch({ path: '/pg360/v1/projects' })
					.then((data) => {
						if (mounted) {
							setProjects(Array.isArray(data) ? data : []);
							setLoading(false);
						}
					})
					.catch(() => {
						if (mounted) {
							setProjects([]);
							setLoading(false);
						}
					});
				return () => {
					mounted = false;
				};
			}, []);

			const options = [
				{ label: __('— Select a 360° Project —', 'pg-360-generator'), value: 0 },
			].concat(
				projects.map((p) => ({
					label: `${p.ProjectName} (${p.images ? p.images.length : 0} frames)`,
					value: Number(p.ID),
				}))
			);

			// Blocks saved by 3.x store the old project ID; match it too.
			const selected =
				projects.find((p) => Number(p.ID) === Number(projectId)) ||
				projects.find((p) => Number(p.LegacyID) === Number(projectId));

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __('360° Viewer Settings', 'pg-360-generator'), initialOpen: true },
						el(SelectControl, {
							label: __('360° Project', 'pg-360-generator'),
							value: selected ? Number(selected.ID) : Number(projectId),
							options: options,
							onChange: (val) => setAttributes({ projectId: parseInt(val, 10) || 0 }),
						}),
						el(RangeControl, {
							label: __('Display Width (%)', 'pg-360-generator'),
							value: width,
							min: 20,
							max: 100,
							onChange: (val) => setAttributes({ width: val }),
						}),
						el(SelectControl, {
							label: __('Auto-Rotate on Load', 'pg-360-generator'),
							value: effectiveMode,
							options: [
								{ label: __('Use project setting', 'pg-360-generator'), value: 'project' },
								{ label: __('Always on', 'pg-360-generator'), value: 'on' },
								{ label: __('Off', 'pg-360-generator'), value: 'off' },
							],
							onChange: (val) => setAttributes({ autoplayMode: val, autoplay: undefined }),
						})
					)
				),
				el(
					'div',
					blockProps,
					loading
						? el(Placeholder, { icon: 'image-rotate', label: __('360° Generator', 'pg-360-generator') }, el(Spinner))
						: selected
							? el(
									'div',
									{
										style: {
											width: `${width}%`,
											margin: '0 auto',
											border: '1px solid #e2e8f0',
											borderRadius: '10px',
											padding: '12px',
											background: '#f8fafc',
											textAlign: 'center',
										},
									},
									selected.images && selected.images[0]
										? el('img', {
												src: selected.images[0].ImageURL,
												alt: selected.ProjectName,
												style: {
													maxHeight: '320px',
													width: 'auto',
													margin: '0 auto 8px',
													display: 'block',
													borderRadius: '6px',
												},
										  })
										: null,
									el(
										'div',
										{ style: { fontSize: '13px', fontWeight: 600, color: '#0f172a' } },
										`360° Project: ${selected.ProjectName} (${selected.images ? selected.images.length : 0} frames)`
									),
									el(
										'div',
										{ style: { fontSize: '12px', color: '#64748b' } },
										__('Interactive 360° spin is active on the published page.', 'pg-360-generator')
									)
							  )
							: el(
									Placeholder,
									{
										icon: 'image-rotate',
										label: __('360° Generator Viewer', 'pg-360-generator'),
										instructions: __('Choose a 360° project from the block settings or dropdown below.', 'pg-360-generator'),
									},
									el(SelectControl, {
										value: Number(projectId),
										options: options,
										onChange: (val) => setAttributes({ projectId: parseInt(val, 10) || 0 }),
									})
							  )
				)
			);
		},
		save: function () {
			return null;
		},
	});
})(window.wp);
