jQuery(function ($) {
	var $list = $('#sw-atm-list');

	function val($li, key, fallback) {
		var v = $('.sw-color[data-key="' + key + '"]', $li).val();
		return /^#([0-9a-f]{3}){1,2}$/i.test(v || '') ? v : fallback;
	}
	function textOn(hex) {
		var h = hex.replace('#', '');
		if (h.length === 3) { h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2]; }
		var rgb = [0, 2, 4].map(function (i) {
			var v = parseInt(h.substr(i, 2), 16) / 255;
			return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
		});
		var l = 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2];
		return (1.05 / (l + 0.05)) >= ((l + 0.05) / 0.066) ? '#ffffff' : '#1d2327';
	}
	function updatePreview($li) {
		var c1 = val($li, 'color1', '#2271b1');
		var a = val($li, 'color5', c1);
		var mini = $('.sw-mini', $li).get(0);
		if (!mini) { return; }
		var vars = {
			'--c1': c1, '--c2': val($li, 'color2', '#135e96'), '--c3': val($li, 'color3', '#72aee6'),
			'--c4': val($li, 'color4', '#d63638'), '--t1': val($li, 'text1', '#ffffff'), '--t2': val($li, 'text2', '#ffffff'),
			'--a': a, '--ta': textOn(a)
		};
		Object.keys(vars).forEach(function (k) { mini.style.setProperty(k, vars[k]); });
	}
	function refreshAll() { $list.find('.sw-item').each(function () { updatePreview($(this)); }); }
	function initPickers(ctx) {
		$('.sw-color', ctx).each(function () {
			var $li = $(this).closest('.sw-item');
			$(this).wpColorPicker({
				change: function () { setTimeout(function () { updatePreview($li); }, 0); },
				clear: function () { setTimeout(function () { updatePreview($li); }, 0); }
			});
		});
	}
	function renumber() {
		$list.find('.sw-item').each(function (i) {
			$('input,select,textarea', this).each(function () {
				if (this.name) { this.name = this.name.replace(/sw_atm_schemes\[[^\]]+\]/, 'sw_atm_schemes[' + i + ']'); }
			});
		});
	}
	function newId() { return 'sw_atm_' + Math.random().toString(36).slice(2, 8); }
	function fromTemplate(values) {
		var html = $('#tmpl-sw-atm-item').html().replace(/__i__/g, $list.find('.sw-item').length);
		var $el = $($.parseHTML($.trim(html)));
		$('.sw-id', $el).val(newId());
		if (values) {
			$('.sw-name', $el).val(values.name || '');
			$('.sw-color', $el).each(function () {
				var k = $(this).data('key');
				$(this).val(values[k] !== undefined ? values[k] : $(this).val());
			});
		}
		return $el;
	}

	if ($list.length) {
		$list.on('change', '.sw-enabled', function () {
			var $li = $(this).closest('.sw-item');
			$('.sw-body', $li).toggleClass('is-disabled', !this.checked);
		});
		$list.sortable({ handle: '.sw-handle', stop: renumber });
		$list.on('click', '.sw-dup', function () {
			var $li = $(this).closest('.sw-item');
			var values = { name: $('.sw-name', $li).val() };
			$('.sw-color', $li).each(function () { values[$(this).data('key')] = $(this).val(); });
			var $el = fromTemplate(values);
			$('.sw-enabled', $el).prop('checked', $('.sw-enabled', $li).is(':checked'));
			$el.insertAfter($li);
			renumber();
			initPickers($el);
			updatePreview($el);
		});
		$list.on('click', '.sw-del', function () {
			if ($list.find('.sw-item').length > 1) {
				$(this).closest('.sw-item').remove();
				renumber();
			} else {
				window.alert(SW_ATM.i18n.keepOne);
			}
		});
		$('#sw-add').on('click', function () {
			var p = (SW_ATM.presets || {})[$('#sw-preset').val()] || null;
			var $el = fromTemplate(p).appendTo($list);
			renumber();
			initPickers($el);
			updatePreview($el);
		});
		initPickers($list);
		refreshAll();
	}

	// Logo picker.
	var frame;
	$('#sw-logo-choose').on('click', function (e) {
		e.preventDefault();
		if (!frame) {
			frame = wp.media({ title: SW_ATM.i18n.chooseLogo, button: { text: SW_ATM.i18n.useLogo }, library: { type: 'image' }, multiple: false });
			frame.on('select', function () {
				var at = frame.state().get('selection').first().toJSON();
				var url = (at.sizes && at.sizes.medium) ? at.sizes.medium.url : at.url;
				$('#sw-logo-id').val(at.id);
				$('.sw-logo-preview').empty().append($('<img>', { src: url, alt: '' }));
				$('#sw-logo-remove').prop('hidden', false);
			});
		}
		frame.open();
	});
	$('#sw-logo-remove').on('click', function () {
		$('#sw-logo-id').val('0');
		$('.sw-logo-preview').empty();
		$(this).prop('hidden', true);
	});

	// Export.
	$('#sw-copy').on('click', function () {
		var ta = document.getElementById('sw-export');
		var done = function () { $('.sw-copy-status').text(SW_ATM.i18n.copied); };
		if (navigator.clipboard && window.isSecureContext) {
			navigator.clipboard.writeText(ta.value).then(done);
		} else {
			ta.select();
			document.execCommand('copy');
			done();
		}
	});
});
