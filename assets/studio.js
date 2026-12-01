/* Theme Agent — progressive enhancements for standalone admin screens. */
(function () {
	'use strict';
	document.addEventListener('DOMContentLoaded', function () {
		var cfg = window.TABAdmin || {};
		function byId(id) { return document.getElementById(id); }
		function text(el, message, error) {
			if (!el) return;
			el.textContent = message;
			el.classList.toggle('tab-result-error', !!error);
		}
		function request(payload) {
			if (!cfg.ajaxUrl) return Promise.reject(new Error('WordPress AJAX URL unavailable.'));
			return fetch(cfg.ajaxUrl, {
				method: 'POST', credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: new URLSearchParams(payload).toString()
			}).then(function (r) {
				return r.json().then(function (data) {
					if (!r.ok || !data.success) throw new Error(data && data.data && data.data.message ? data.data.message : 'Request unsuccessful.');
					return data.data;
				});
			});
		}
		document.querySelectorAll('[data-tab-confirm]').forEach(function (button) {
			button.addEventListener('click', function (event) {
				if (!window.confirm(button.getAttribute('data-tab-confirm'))) event.preventDefault();
			});
		});

		var previewButton = byId('tab-import-preview');
		if (previewButton) {
			previewButton.addEventListener('click', function () {
				var form = previewButton.closest('form');
				var panel = byId('tab-import-preview-results');
				if (!form || !panel) return;
				var file = form.querySelector('[name="template_zip"]');
				if (!file || !file.files.length) { panel.hidden = false; text(panel, 'Select a ZIP before previewing.', true); return; }
				var data = new FormData(form);
				data.set('action', 'tab_preview_template');
				panel.hidden = false;
				text(panel, 'Reading the archive without modifying the theme…');
				previewButton.disabled = true;
				fetch(cfg.ajaxUrl, { method: 'POST', body: data, credentials: 'same-origin' }).then(function (res) {
				return res.json().then(function (result) {
					if (!res.ok || !result.success) throw new Error(result.data && result.data.message ? result.data.message : 'Preview failed.');
					return result.data;
				});
				}).then(function (result) {
					panel.replaceChildren();
					function line(title, value) { var p = document.createElement('p'); var b = document.createElement('strong'); b.textContent = title + ': '; p.appendChild(b); p.appendChild(document.createTextNode(value)); panel.appendChild(p); }
					line('HTML source', result.html_file);
					line('Package', result.files_in_archive + ' relevant archive entries; ' + result.assets_referenced + ' referenced media');
					line('Selected assets', result.css_bytes_selected + ' CSS bytes, ' + result.js_bytes_selected + ' JS bytes; ' + result.scripts_skipped + ' scripts skipped');
					if (result.dependencies.length) line('Dependencies to verify', result.dependencies.join(', '));
					if (result.fields.length) {
						var fieldTitle = document.createElement('strong'); fieldTitle.textContent = 'Detected custom fields (source order)'; panel.appendChild(fieldTitle);
						var list = document.createElement('ol');
						result.fields.forEach(function (field) { var li = document.createElement('li'); li.textContent = field.label + ' · ' + field.type + (field.subfields ? ' (' + field.subfields + ' subfields)' : '') + ' · ' + field.name; list.appendChild(li); }); panel.appendChild(list);
					}
					var details = document.createElement('details'); var summary = document.createElement('summary'); summary.textContent = 'View structural HTML preview (scripts disabled)'; details.appendChild(summary);
					var iframe = document.createElement('iframe'); iframe.setAttribute('sandbox', ''); iframe.setAttribute('referrerpolicy', 'no-referrer'); iframe.setAttribute('title', 'Template structure preview'); iframe.srcdoc = result.preview_html; details.appendChild(iframe); panel.appendChild(details);
					line('Important', result.notice);
				}).catch(function (error) { text(panel, error.message, true); }).finally(function () { previewButton.disabled = false; });
			});
		}
		var testButton = byId('tab-ai-test');
		if (testButton) {
			testButton.addEventListener('click', function () {
				var status = byId('tab-ai-test-status');
				text(status, 'Testing selected provider with a short request…');
				testButton.disabled = true;
				request({ action: 'tab_ai_generate', nonce: cfg.aiNonce, test: '1' }).then(function (data) {
					text(status, 'Connected · ' + data.provider + ' / ' + data.model + ' · ' + data.tokens + ' tokens · Reply: ' + data.text);
				}).catch(function (error) { text(status, 'Connection test failed: ' + error.message, true); }).finally(function () { testButton.disabled = false; });
			});
		}
		var studio = byId('tab-ai-studio-form');
		if (studio) {
			var source = byId('tab-studio-source');
			var count = byId('tab-studio-count');
			var output = byId('tab-ai-studio-result');
			var state = byId('tab-ai-result-state');
			var status = byId('tab-ai-studio-status');
			var copy = byId('tab-ai-copy');
			var download = byId('tab-ai-download');
			var last = '';
			source.addEventListener('input', function () { if (count) count.textContent = String(source.value.length); });
			studio.addEventListener('submit', function (event) {
				event.preventDefault();
				if (!studio.reportValidity()) return;
				var submit = studio.querySelector('[type="submit"]');
				submit.disabled = true;
				text(status, 'Analyzing the supplied section…');
				text(state, 'Working');
				request({ action: 'tab_ai_generate', nonce: cfg.aiNonce, task: byId('tab-studio-task').value, source: source.value, consent: byId('tab-studio-consent').checked ? '1' : '' }).then(function (data) {
					last = data.text;
					text(output, last);
					text(status, data.cached ? 'Loaded a previously validated provider response from cache.' : 'AI review ready. Verify all suggestions before use.');
					text(state, data.cached ? 'Cached' : 'Generated');
					copy.disabled = false; download.disabled = false;
				}).catch(function (error) {
					text(status, error.message, true);
					text(state, 'Failed');
				}).finally(function () { submit.disabled = false; });
			});
			copy.addEventListener('click', function () {
				if (!last || !navigator.clipboard) return;
				navigator.clipboard.writeText(last).then(function () { text(status, 'Review copied.'); }).catch(function () { text(status, 'Clipboard access denied. Select and copy the review manually.', true); });
			});
			download.addEventListener('click', function () {
				if (!last) return;
				var file = new Blob(['# Theme Agent Blueprint AI review\n\n' + last + '\n'], { type: 'text/markdown;charset=utf-8' });
				var url = URL.createObjectURL(file);
				var a = document.createElement('a');
				a.href = url; a.download = 'theme-agent-ai-review.md'; document.body.appendChild(a); a.click(); a.remove();
				setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
			});
		}

		var reviewButton = byId('tab-review-inspect');
		if (reviewButton) {
			var selectReview = byId('tab-review-id');
			var exportId = byId('tab-review-export-id');
			selectReview.addEventListener('change', function () { if (exportId) exportId.value = selectReview.value; });
			reviewButton.addEventListener('click', function () {
				var status = byId('tab-review-status');
				var root = byId('tab-review-results');
				text(status, 'Reading tracked files…');
				reviewButton.disabled = true;
				request({ action: 'tab_review_changes', nonce: cfg.reviewNonce, id: selectReview.value }).then(function (data) {
					root.replaceChildren(); root.hidden = false;
					var title = document.createElement('h3'); title.textContent = data.name + ' · ' + data.theme + ' · ' + data.state; root.appendChild(title);
					var table = document.createElement('table'); table.className = 'widefat striped';
					var head = document.createElement('thead'); var header = document.createElement('tr'); ['File', 'Type', 'Status', 'Bytes'].forEach(function (textValue) { var cell = document.createElement('th'); cell.textContent = textValue; header.appendChild(cell); }); head.appendChild(header); table.appendChild(head);
					var tbody = document.createElement('tbody');
					data.files.forEach(function (item) { var tr = document.createElement('tr'); [item.path, item.mode + (item.owned ? ' (owned)' : ' (shared)'), item.status, String(item.bytes)].forEach(function (val) { var td = document.createElement('td'); td.textContent = val; tr.appendChild(td); }); tbody.appendChild(tr); }); table.appendChild(tbody); root.appendChild(table);
					text(status, data.files.length + ' tracked files inspected. A modified file may need manual conflict review.');
				}).catch(function (error) { text(status, error.message, true); }).finally(function () { reviewButton.disabled = false; });
			});
		}
		var envButton = byId('tab-env-test');
		if (envButton) {
			envButton.addEventListener('click', function () {
				var result = byId('tab-env-test-result');
				var password = byId('tab-env-app-password');
				if (!password.value.trim()) { text(result, 'Enter an Application Password before testing.', true); return; }
				envButton.disabled = true; text(result, 'Checking the remote REST endpoint securely…');
				request({ action: 'tab_environment_test', nonce: cfg.environmentNonce, environment: byId('tab-env-select').value, application_password: password.value }).then(function (data) {
					text(result, data.message + ' Remote: ' + data.site + ' · Theme: ' + data.theme + ' · Plugin: ' + data.version);
				}).catch(function (error) { text(result, error.message, true); }).finally(function () { password.value = ''; envButton.disabled = false; });
			});
		}
	});
}());
