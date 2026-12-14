(() => {
	const logoButton = document.getElementById('pelican-choose-logo');
	if (logoButton && window.wp?.media) {
		const input = document.getElementById('pelican-logo');
		const preview = document.getElementById('pelican-logo-preview');
		const placeholder = document.getElementById('pelican-logo-placeholder');
		const remove = document.getElementById('pelican-remove-logo');
		const status = document.getElementById('pelican-logo-status');
		const { title, button, invalid, selected, removed } = logoButton.dataset;
		let frame;

		logoButton.addEventListener('click', () => {
			if (!frame) {
				frame = window.wp.media({
					title,
					button: { text: button },
					multiple: false,
					library: { type: ['image/jpeg', 'image/png'] },
				});
				frame.on('select', () => {
					const attachment = frame.state().get('selection').first()?.toJSON();
					if (!attachment || !['image/jpeg', 'image/png'].includes(attachment.mime)) {
						status.textContent = invalid;
						return;
					}

					input.value = attachment.id;
					preview.src = attachment.sizes?.thumbnail?.url || attachment.url;
					preview.hidden = false;
					placeholder.hidden = true;
					remove.hidden = false;
					status.textContent = selected;
				});
				frame.on('close', () => logoButton.focus());
			}
			frame.open();
		});

		remove.addEventListener('click', () => {
			input.value = '';
			preview.removeAttribute('src');
			preview.hidden = true;
			placeholder.hidden = false;
			remove.hidden = true;
			status.textContent = removed;
			logoButton.focus();
		});
	}

	const pdf = document.querySelector('.pelican-admin [data-pdf-url]');
	if (!pdf) {
		return;
	}
	const status = pdf.querySelector('.pelican-pdf-status');
	const frame = pdf.querySelector('iframe');
	status.textContent = pdf.dataset.pdfLoading;

	fetch(pdf.dataset.pdfUrl, { credentials: 'same-origin' })
		.then((response) => {
			if (!response.ok || !response.headers.get('content-type')?.startsWith('application/pdf')) {
				throw new Error('PDF request failed');
			}
			return response.blob();
		})
		.then((documentBlob) => {
			const url = URL.createObjectURL(documentBlob);
			frame.src = url;
			frame.hidden = false;
			status.textContent = pdf.dataset.pdfReady;
			window.addEventListener('pagehide', (event) => {
				if (!event.persisted) {
					URL.revokeObjectURL(url);
				}
			});
		})
		.catch(() => {
			status.textContent = pdf.dataset.pdfError;
		});
})();
