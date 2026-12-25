/* Pixvote — admin screens (overview, poll editor) */
jQuery(function ($) {
	var L = window.PickPollAdmin || {};

	/* ---------- Copy buttons ---------- */

	function copyText(text, done) {
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(text).then(done, function () {});
			return;
		}
		var $field = $('<input>').val(text).appendTo('body');
		$field[0].select();
		try { document.execCommand('copy'); done(); } catch (e) { /* not supported */ }
		$field.remove();
	}

	$(document).on('click', '.pp-copy', function () {
		var $label = $(this).find('span').last();
		var original = $label.text();
		copyText($(this).attr('data-copy'), function () {
			var $button = $label.closest('.pp-copy').addClass('is-copied');
			$label.text(L.copied);
			setTimeout(function () { $label.text(original); $button.removeClass('is-copied'); }, 1800);
		});
	});

	/* ---------- Results page: the ranking and other views of it, as tabs ---------- */

	$('.pp-has-views').each(function () {
		var $panel = $(this);
		var show = function (view) {
			if (!$panel.find('.pp-view[data-view="' + view + '"]').length) view = 'ranking';
			$panel.find('.pp-view').each(function () { this.hidden = this.getAttribute('data-view') !== view; });
			$panel.find('.pp-views button').each(function () {
				var on = this.getAttribute('data-view') === view;
				$(this).toggleClass('is-current', on).attr('aria-selected', on ? 'true' : 'false');
			});
			try { window.sessionStorage.setItem('pickpollResultsView', view); } catch (err) {}
		};
		$panel.on('click', '.pp-views button', function () { show(this.getAttribute('data-view')); });
		var kept = 'ranking';
		try { kept = window.sessionStorage.getItem('pickpollResultsView') || 'ranking'; } catch (err) {}
		show(kept);
	});

	/* ---------- Results page: numbers count up once ---------- */

	if (!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) {
		$('.pp-wrap [data-count], .pp-rhero [data-count]').each(function () {
			var el = this;
			var target = parseInt(el.getAttribute('data-count'), 10) || 0;
			var finalText = el.textContent;
			if (target < 2 || !window.requestAnimationFrame || document.hidden) return;
			var start = null;
			var duration = 900;
			function frame(now) {
				if (start === null) start = now;
				var t = Math.min(1, (now - start) / duration);
				var eased = 1 - Math.pow(1 - t, 3);
				if (el.textContent === finalText && t > 0) return;
				if (t < 1) {
					el.textContent = Math.round(target * eased).toLocaleString();
					window.requestAnimationFrame(frame);
				} else {
					el.textContent = finalText;
				}
			}
			el.textContent = '0';
			window.requestAnimationFrame(frame);
			// A tab in the background pauses animation frames: never leave a half-counted number.
			setTimeout(function () { start = -Infinity; el.textContent = finalText; }, duration + 400);
		});
	}

	// Resetting votes cannot be undone from the screen: always ask first.
	$(document).on('click', '.pickpoll-reset', function (e) {
		if (!window.confirm(L.confirmReset)) e.preventDefault();
	});

	/* ---------- Settings page: the small preview follows the choices ---------- */

	var $settings = $('.pp-settings-form');
	if ($settings.length) {
		var $mock = $settings.find('.pp-mock');
		var syncMock = function () {
			$mock.attr('data-style', $settings.find('[name="pickpoll[style]"]:checked').val())
				.attr('data-cols', $settings.find('[name="pickpoll[columns]"]:checked').val())
				.attr('data-shape', $settings.find('[name="pickpoll[image_shape]"]:checked').val());
			var color = $settings.find('.pickpoll-color').val();
			if (/^#[0-9a-f]{3,8}$/i.test(color)) $mock[0].style.setProperty('--mock-accent', color);
		};
		$settings.on('change input', syncMock);
		if ($.fn.wpColorPicker) {
			$settings.find('.pickpoll-color').wpColorPicker({
				change: function (event, ui) { $mock[0].style.setProperty('--mock-accent', ui.color.toString()); },
				clear: function () { $mock[0].style.setProperty('--mock-accent', '#1673c9'); }
			});
		}
		$settings.on('click', '.pickpoll-restore', function (e) {
			if (!window.confirm(L.confirmRestore)) e.preventDefault();
		});

		// Tabs: one group of panels at a time. The tab stays the same after saving.
		var $tabs = $settings.find('.pp-tab');
		var $panes = $settings.find('.pp-tabpane');
		var showTab = function (tab) {
			if (!$panes.filter('[data-tab="' + tab + '"]').length) tab = 'look';
			$panes.each(function () { this.hidden = this.getAttribute('data-tab') !== tab; });
			$tabs.each(function () {
				var on = this.getAttribute('data-tab') === tab;
				$(this).toggleClass('is-current', on).attr('aria-selected', on ? 'true' : 'false');
			});
			$settings.attr('data-tab', tab);
			try { window.sessionStorage.setItem('pickpollSettingsTab', tab); } catch (err) {}
		};
		$tabs.on('click', function () {
			showTab(this.getAttribute('data-tab'));
			var top = $settings.offset().top - 50;
			if (window.pageYOffset > top) window.scrollTo(0, top);
		});
		var remembered = 'look';
		try { remembered = window.sessionStorage.getItem('pickpollSettingsTab') || 'look'; } catch (err) {}
		showTab(/^#(look|more|info)$/.test(window.location.hash) ? window.location.hash.slice(1) : remembered);
		return;
	}

	$('.pickpoll-copy').on('focus click', function () {
		this.select();
	});

	/* ---------- Poll editor ---------- */

	var $list = $('.pickpoll-choices');
	if (!$list.length) return;

	var $form = $('#post');
	var $frame = $('.pp-preview-frame');
	var timer = null;
	var request = null;

	function renderPreview() {
		if (!$frame.length) return;
		if (window.tinyMCE) window.tinyMCE.triggerSave();

		var data = new FormData($form[0]);
		data.set('action', 'pickpoll_preview');
		data.set('pickpoll_preview_nonce', L.previewNonce);
		// Polylang takes an admin request without this mark for a visitor's and answers in the language of its cookie.
		data.set('pll_ajax_backend', '1');

		if (request) request.abort();
		$frame.addClass('is-loading');
		request = $.ajax({ url: L.ajaxUrl, method: 'POST', data: data, processData: false, contentType: false })
			.done(function (res) {
				if (!res || !res.success) return;
				var frame = $frame[0];
				var scroll = 0;
				try { scroll = frame.contentWindow.scrollY || 0; } catch (e) { /* first load */ }
				$frame.one('load', function () {
					try { frame.contentWindow.scrollTo(0, scroll); } catch (e) { /* ignore */ }
					$frame.removeClass('is-loading');
				});
				frame.srcdoc = res.data.html;
				$('#pickpoll-preview').toggleClass('is-empty', !!res.data.empty);
				$('.pp-preview-none').prop('hidden', !res.data.empty);
			})
			.fail(function (xhr, status) {
				if (status === 'abort') return;
				$frame.removeClass('is-loading');
				$frame[0].srcdoc = '<p style="font:15px sans-serif;color:#646970;text-align:center;margin:60px 20px">' + $('<i>').text(L.previewError).html() + '</p>';
			});
	}

	/* The three-step guide on a new poll: tick off what is done. */
	var $steps = $('.pp-steps');

	function updateSteps() {
		if (!$steps.length) return;
		// An option counts once it has a name or an image.
		var ready = $list.children().filter(function () {
			return $.trim($(this).find('input[name="pickpoll_choice_label[]"]').val()) !== '' || $(this).find('.pickpoll-image-url').val() !== '';
		}).length;
		var done = {
			title: $.trim($('#title').val()) !== '',
			options: ready >= 2
		};
		var next = !done.title ? 'title' : (!done.options ? 'options' : 'publish');
		$steps.children().each(function () {
			var key = $(this).attr('data-step');
			$(this).toggleClass('is-done', !!done[key]).toggleClass('is-next', key === next);
		});
		var count = (done.title ? 1 : 0) + (done.options ? 1 : 0);
		var $ring = $('.pp-ring');
		if ($ring.length) {
			$ring[0].style.setProperty('--pp-ring', count / 3);
			$ring.toggleClass('is-ready', count === 2).find('strong').text(count);
		}
	}

	// A step is also a shortcut to the part of the page it talks about.
	$steps.on('click', 'button', function () {
		var key = $(this).parent().attr('data-step');
		var $target = key === 'title' ? $('#title') : $(key === 'options' ? '#pickpoll-choices' : '#submitdiv');
		if (!$target.length) return;
		var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		window.scrollTo({ top: Math.max(0, $target.offset().top - 120), behavior: calm ? 'auto' : 'smooth' });
		if (key === 'title') {
			$target.trigger('focus');
		} else {
			$target.addClass('pp-flashbox');
			setTimeout(function () { $target.removeClass('pp-flashbox'); }, 1400);
		}
	});

	// The big title in the hero follows the title field.
	var $heroTitle = $('.pp-edit-title');
	if ($heroTitle.length) {
		$('#title').on('input', function () {
			var text = $.trim(this.value);
			$heroTitle.text(text !== '' ? text : $heroTitle.attr('data-empty'));
		});
	}

	$form.on('input change', updateSteps);
	updateSteps();

	/* Without any image the poll is a written list: image settings do not apply. */
	function updateImageMode() {
		var any = $list.find('.pickpoll-image-url').filter(function () { return this.value !== ''; }).length > 0;
		$(document.body).toggleClass('pp-no-images', !any);
	}
	updateImageMode();

	function queuePreview() {
		updateSteps();
		updateImageMode();
		clearTimeout(timer);
		timer = setTimeout(renderPreview, 450);
	}

	$('.pickpoll-color').wpColorPicker({
		change: function () { setTimeout(queuePreview, 0); },
		clear: queuePreview
	});

	$list.sortable({
		handle: '.pickpoll-handle',
		placeholder: 'pickpoll-placeholder',
		axis: 'y',
		update: queuePreview
	});

	$('.pickpoll-add').on('click', function () {
		$list.append($('#pickpoll-choice-tpl').html());
		$list.children().last().find('input[type="text"]').trigger('focus');
	});

	$list.on('click', '.pickpoll-remove', function () {
		if ($list.children().length <= 2) {
			window.alert(L.minOptions);
			return;
		}
		$(this).closest('.pickpoll-choice').remove();
		queuePreview();
	});

	$list.on('click', '.pickpoll-unpick', function () {
		var $row = $(this).closest('.pickpoll-choice');
		$row.find('.pickpoll-image-id').val('0');
		$row.find('.pickpoll-image-url').val('');
		$row.find('.pickpoll-thumb').empty();
		$(this).prop('hidden', true);
		queuePreview();
	});

	$list.on('click', '.pickpoll-pick, .pickpoll-thumb', function () {
		var $row = $(this).closest('.pickpoll-choice');
		var frame = wp.media({
			title: L.mediaTitle,
			button: { text: L.mediaButton },
			library: { type: 'image' },
			multiple: false
		});
		frame.on('select', function () {
			var a = frame.state().get('selection').first().toJSON();
			var url = (a.sizes && a.sizes.large) ? a.sizes.large.url : a.url;
			$row.find('.pickpoll-image-id').val(a.id);
			$row.find('.pickpoll-image-url').val(url);
			$row.find('.pickpoll-thumb').html($('<img alt="">').attr('src', url));
			$row.find('.pickpoll-unpick').prop('hidden', false);
			var $label = $row.find('input[name="pickpoll_choice_label[]"]');
			if (!$label.val() && a.title) $label.val(a.title);
			queuePreview();
		});
		frame.open();
	});

	$('.pp-stepper').on('click', 'button', function () {
		var $input = $(this).siblings('input');
		var min = parseInt($input.attr('min'), 10);
		var max = parseInt($input.attr('max'), 10);
		var value = (parseInt($input.val(), 10) || 0) + parseInt($(this).attr('data-step'), 10);
		$input.val(Math.max(min, Math.min(max, value))).trigger('change');
	});


	// Any change in the poll's own fields refreshes the preview.
	$form.on('input change', '#title, [name^="pickpoll"]', queuePreview);

	// The introduction is a rich-text editor with its own events.
	$(document).on('tinymce-editor-init', function (event, editor) {
		if (editor.id === 'pickpoll_intro') {
			editor.on('input change keyup undo redo', queuePreview);
		}
	});

	$('.pp-seg button').on('click', function () {
		$(this).addClass('is-current').attr('aria-pressed', 'true')
			.siblings().removeClass('is-current').attr('aria-pressed', 'false');
		$frame.css('width', $(this).attr('data-preview-width'));
	});

	renderPreview();
});
