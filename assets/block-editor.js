(function (wp) {
	'use strict';

	if (!wp || !wp.blocks || !wp.element || !wp.blockEditor || !wp.components) {
		return;
	}

	var registerBlockType = wp.blocks.registerBlockType;
	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var useMemo = wp.element.useMemo;
	var Fragment = wp.element.Fragment;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var TextControl = wp.components.TextControl;
	var Button = wp.components.Button;
	var __ = wp.i18n ? wp.i18n.__ : function (s) { return s; };

	var data = window.calcHubBlockData || {};
	var tools = Array.isArray(data.tools) ? data.tools : [];
	var defaultTheme = data.defaultTheme === 'dark' ? 'dark' : 'light';
	var defaultCredit = data.defaultCredit === '1' || data.defaultCredit === true;
	var embedBaseUrl = data.embedBaseUrl || 'https://calc-hub.xyz/embed/';
	var siteBaseUrl = data.siteBaseUrl || 'https://calc-hub.xyz/c/';

	registerBlockType('calchub/calculator', {
		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var clientId = props.clientId || 'preview';

			var toolSlug = attributes.tool || 'loan';
			var themeAttr = attributes.theme || '';
			var creditAttr = attributes.credit || '';

			var searchState = useState('');
			var search = searchState[0];
			var setSearch = searchState[1];

			var catState = useState('');
			var category = catState[0];
			var setCategory = catState[1];

			var pickerState = useState(false);
			var showPicker = pickerState[0];
			var setShowPicker = pickerState[1];

			var heightState = useState(480);
			var iframeHeight = heightState[0];
			var setIframeHeight = heightState[1];

			var wid = 'calchub-preview-' + String(clientId).replace(/[^a-zA-Z0-9_-]/g, '');

			useEffect(function () {
				function onMessage(event) {
					if (event.origin !== 'https://calc-hub.xyz') {
						return;
					}
					var d = event.data;
					if (!d || d.type !== 'calchub-resize' || d.wid !== wid || !d.height) {
						return;
					}
					var nextH = Math.max(260, Math.min(2400, Number(d.height) || 480));
					setIframeHeight(nextH);
				}
				window.addEventListener('message', onMessage);
				return function () {
					window.removeEventListener('message', onMessage);
				};
			}, [wid]);

			var categories = useMemo(function () {
				var seen = {};
				var list = [{ label: __('All Categories', 'calc-hub-calculators') + ' (' + tools.length + ')', value: '' }];
				for (var i = 0; i < tools.length; i++) {
					var cat = tools[i].category;
					if (cat && !seen[cat]) {
						seen[cat] = true;
						list.push({ label: cat, value: cat });
					}
				}
				return list;
			}, []);

			var currentTool = useMemo(function () {
				for (var i = 0; i < tools.length; i++) {
					if (tools[i].slug === toolSlug) {
						return tools[i];
					}
				}
				return { slug: toolSlug, name: toolSlug, category: 'CalcHub' };
			}, [toolSlug]);

			var filteredOptions = useMemo(function () {
				var q = search.trim().toLowerCase();
				var opts = [];
				var hasCurrent = false;

				for (var i = 0; i < tools.length; i++) {
					var t = tools[i];
					if (category && t.category !== category) {
						continue;
					}
					if (q) {
						var hay = (t.name + ' ' + t.slug + ' ' + t.category).toLowerCase();
						if (hay.indexOf(q) === -1) {
							continue;
						}
					}
					if (t.slug === toolSlug) {
						hasCurrent = true;
					}
					opts.push({
						label: t.name + ' (' + t.category + ')',
						value: t.slug
					});
				}

				if (!hasCurrent && currentTool && opts.length > 0) {
					opts.unshift({
						label: '★ ' + currentTool.name + ' (' + __('Current', 'calc-hub-calculators') + ')',
						value: currentTool.slug
					});
				}

				if (opts.length === 0) {
					opts.push({
						label: __('No matching calculators found', 'calc-hub-calculators'),
						value: toolSlug
					});
				}

				return opts;
			}, [search, category, toolSlug, currentTool]);

			var effectiveTheme = themeAttr === 'dark' || themeAttr === 'light' ? themeAttr : defaultTheme;
			var showCredit = creditAttr === 'true' ? true : (creditAttr === 'false' ? false : defaultCredit);
			var iframeSrc = embedBaseUrl + encodeURIComponent(toolSlug) + '?theme=' + encodeURIComponent(effectiveTheme) + '&wid=' + encodeURIComponent(wid);
			var toolPageUrl = siteBaseUrl + encodeURIComponent(toolSlug);

			var blockProps = useBlockProps({
				style: {
					border: '1px solid #dcdcde',
					borderRadius: '8px',
					backgroundColor: effectiveTheme === 'dark' ? '#111827' : '#ffffff',
					overflow: 'hidden'
				}
			});

			var pickerControls = el(
				Fragment,
				null,
				el(TextControl, {
					label: __('Search Calculators (158 tools)', 'calc-hub-calculators'),
					placeholder: __('e.g. mortgage, bmi, percentage, ohm...', 'calc-hub-calculators'),
					value: search,
					onChange: function (val) { setSearch(val); }
				}),
				el(SelectControl, {
					label: __('Filter by Category', 'calc-hub-calculators'),
					value: category,
					options: categories,
					onChange: function (val) { setCategory(val); }
				}),
				el(SelectControl, {
					label: __('Select Calculator', 'calc-hub-calculators'),
					value: toolSlug,
					options: filteredOptions,
					onChange: function (val) {
						if (val) {
							setAttributes({ tool: val });
						}
					}
				})
			);

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __('Calculator Settings', 'calc-hub-calculators'), initialOpen: true },
						pickerControls,
						el(SelectControl, {
							label: __('Theme', 'calc-hub-calculators'),
							value: themeAttr,
							options: [
								{ label: __('Use site default', 'calc-hub-calculators') + ' (' + defaultTheme + ')', value: '' },
								{ label: __('Light', 'calc-hub-calculators'), value: 'light' },
								{ label: __('Dark', 'calc-hub-calculators'), value: 'dark' }
							],
							onChange: function (val) { setAttributes({ theme: val }); }
						}),
						el(SelectControl, {
							label: __('Attribution Link', 'calc-hub-calculators'),
							value: creditAttr,
							options: [
								{ label: __('Use site default', 'calc-hub-calculators') + ' (' + (defaultCredit ? __('Show', 'calc-hub-calculators') : __('Hide', 'calc-hub-calculators')) + ')', value: '' },
								{ label: __('Show "Powered by CalcHub" link', 'calc-hub-calculators'), value: 'true' },
								{ label: __('Hide link', 'calc-hub-calculators'), value: 'false' }
							],
							onChange: function (val) { setAttributes({ credit: val }); }
						})
					)
				),
				el(
					'div',
					blockProps,
					el(
						'div',
						{
							style: {
								display: 'flex',
								flexWrap: 'wrap',
								alignItems: 'center',
								justifyContent: 'space-between',
								gap: '8px',
								padding: '10px 14px',
								backgroundColor: '#f6f7f7',
								borderBottom: '1px solid #dcdcde',
								color: '#1d2327',
								fontSize: '13px',
								fontFamily: '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif'
							}
						},
						el(
							'div',
							null,
							el('strong', null, 'CalcHub: ' + currentTool.name),
							el('span', { style: { marginLeft: '8px', color: '#646970' } }, currentTool.category + ' · [' + toolSlug + ']')
						),
						el(
							'div',
							{ style: { display: 'flex', alignItems: 'center', gap: '8px' } },
							el(
								Button,
								{
									variant: 'secondary',
									size: 'small',
									onClick: function () { setShowPicker(!showPicker); }
								},
								showPicker ? __('Hide Picker', 'calc-hub-calculators') : __('Change Calculator', 'calc-hub-calculators')
							)
						)
					),
					showPicker
						? el(
							'div',
							{
								style: {
									padding: '14px',
									backgroundColor: '#ffffff',
									borderBottom: '1px solid #dcdcde'
								}
							},
							pickerControls
						)
						: null,
					el('iframe', {
						src: iframeSrc,
						title: currentTool.name,
						style: {
							width: '100%',
							height: iframeHeight + 'px',
							border: '0',
							display: 'block',
							pointerEvents: 'none'
						}
					}),
					showCredit
						? el(
							'p',
							{
								style: {
									margin: '0',
									padding: '8px 12px',
									fontSize: '12px',
									color: '#6b7280',
									borderTop: '1px solid #e5e7eb',
									backgroundColor: '#ffffff'
								}
							},
							'Powered by ',
							el('a', { href: toolPageUrl, target: '_blank', rel: 'noopener' }, currentTool.name),
							' — CalcHub'
						)
						: null
				)
			);
		},
		save: function () {
			return null;
		}
	});
})(window.wp);
