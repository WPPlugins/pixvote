/* Pixvote block (editor side). Rendering happens on the server. */
(function (wp) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var C = wp.components;
	var ServerSideRender = wp.serverSideRender;
	var data = window.PickPollBlock || { polls: [], i18n: {} };
	var t = data.i18n;

	function pollOptions() {
		return [{ value: 0, label: t.select }].concat(data.polls);
	}

	wp.blocks.registerBlockType('pickpoll/poll', {
		edit: function (props) {
			var attrs = props.attributes;
			var blockProps = useBlockProps();

			var select = el(C.SelectControl, {
				label: t.poll,
				value: attrs.pollId,
				options: pollOptions(),
				onChange: function (v) { props.setAttributes({ pollId: parseInt(v, 10) || 0 }); }
			});

			var body;
			if (!data.polls.length) {
				body = el(C.Placeholder, { icon: 'chart-bar', label: t.title, instructions: t.none },
					el(C.Button, { variant: 'primary', href: data.newUrl, target: '_blank' }, t.create));
			} else if (!attrs.pollId) {
				body = el(C.Placeholder, { icon: 'chart-bar', label: t.title }, select);
			} else {
				body = el(C.Disabled, null,
					el(ServerSideRender, { block: 'pickpoll/poll', attributes: attrs }));
			}

			return el(Fragment, null,
				el(InspectorControls, null,
					el(C.PanelBody, { title: t.title, initialOpen: true },
						select,
						el(C.ToggleControl, {
							label: t.showText,
							checked: attrs.showText,
							onChange: function (v) { props.setAttributes({ showText: v }); }
						})
					)
				),
				el('div', blockProps, body)
			);
		},
		save: function () {
			return null;
		}
	});
})(window.wp);
