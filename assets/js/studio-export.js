/**
 * CGT Studio Mail — Modale d'Export « Prêt à envoyer » (Roundcube <>,
 * copie visuelle ClipboardItem Thunderbird/Client mail, téléchargement .html, texte brut).
 */
(function () {
	'use strict';

	const S = window.CgtMailStudio;
	if (!S) return;

	let lastCompiled = {
		roundcube_html: '',
		full_html: '',
		plain_text: ''
	};

	async function openExportModal() {
		const modal = document.getElementById('cgt-ms-export-modal');
		if (!modal) return;

		await S.saveDocument(true);

		try {
			lastCompiled = await S.api('/compile', {
				method: 'POST',
				body: {
					blocks: S.doc.blocks || [],
					canvas_settings: S.doc.canvas_settings || {},
					subject: S.doc.subject || '',
					preheader: S.doc.preheader || ''
				}
			});
		} catch (e) {
			S.toast('Erreur compilation : ' + e.message);
			return;
		}

		const subjVal = document.getElementById('cgt-ms-export-subject-val');
		if (subjVal) subjVal.textContent = S.doc.subject || '(Aucun objet saisi)';

		const attBox = document.getElementById('cgt-ms-export-attachments-box');
		const memos = S.doc.attachments_memo || [];
		if (attBox) {
			if (memos.length) {
				attBox.hidden = false;
				attBox.innerHTML = '<strong>📎 Pense-bête Pièces jointes à glisser dans Roundcube :</strong><ul style="margin:6px 0 0 18px;padding:0;">' +
					memos.map((m) => `<li><a href="${S.escapeHtml(m.url)}" target="_blank" rel="noopener" download style="color:#1a62ff;">${S.escapeHtml(m.title)}</a></li>`).join('') +
					'</ul>';
			} else {
				attBox.hidden = true;
			}
		}

		const codeTa = document.getElementById('cgt-ms-export-code-ta');
		const textTa = document.getElementById('cgt-ms-export-text-ta');
		const iframe = document.getElementById('cgt-ms-export-iframe');

		if (codeTa) codeTa.value = lastCompiled.roundcube_html || '';
		if (textTa) textTa.value = lastCompiled.plain_text || '';
		if (iframe) iframe.srcdoc = lastCompiled.full_html || lastCompiled.roundcube_html || '';

		modal.hidden = false;
	}

	async function copyText(str, okMsg) {
		try {
			await navigator.clipboard.writeText(str);
			S.toast(okMsg);
		} catch (e) {
			const ta = document.createElement('textarea');
			ta.value = str;
			document.body.appendChild(ta);
			ta.select();
			document.execCommand('copy');
			document.body.removeChild(ta);
			S.toast(okMsg);
		}
	}

	async function copyVisualHtml() {
		const html = lastCompiled.roundcube_html || '';
		const plain = lastCompiled.plain_text || '';
		if (navigator.clipboard && window.ClipboardItem) {
			try {
				const item = new window.ClipboardItem({
					'text/html': new Blob([html], { type: 'text/html' }),
					'text/plain': new Blob([plain], { type: 'text/plain' })
				});
				await navigator.clipboard.write([item]);
				S.toast('Rendu visuel copié ! Collez directement dans Thunderbird ou votre client mail.');
				return;
			} catch (e) {
				// Repli ci-dessous
			}
		}

		// Repli sélection DOM temporaire
		const tmp = document.createElement('div');
		tmp.style.cssText = 'position:fixed;left:-9999px;top:0;';
		tmp.innerHTML = html;
		document.body.appendChild(tmp);
		const range = document.createRange();
		range.selectNodeContents(tmp);
		const sel = window.getSelection();
		sel.removeAllRanges();
		sel.addRange(range);
		document.execCommand('copy');
		sel.removeAllRanges();
		document.body.removeChild(tmp);
		S.toast('Rendu visuel copié !');
	}

	function downloadHtmlFile() {
		const blob = new Blob([lastCompiled.full_html || ''], { type: 'text/html;charset=utf-8' });
		const url = URL.createObjectURL(blob);
		const a = document.createElement('a');
		const slug = (S.doc.title || 'mail-ul-cgt').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'mail-ul-cgt';
		a.href = url;
		a.download = slug + '.html';
		document.body.appendChild(a);
		a.click();
		document.body.removeChild(a);
		URL.revokeObjectURL(url);
		S.toast('Fichier .html téléchargé');
	}

	function bindExportEvents() {
		const openBtn = document.getElementById('cgt-ms-open-export');
		if (openBtn) openBtn.addEventListener('click', openExportModal);

		const copySubj = document.getElementById('cgt-ms-export-copy-subject');
		if (copySubj) copySubj.addEventListener('click', () => copyText(S.doc.subject || '', 'Objet copié !'));

		const copyRc = document.getElementById('cgt-ms-copy-roundcube');
		if (copyRc) {
			copyRc.addEventListener('click', () => {
				copyText(lastCompiled.roundcube_html || '', '✓ Code HTML Roundcube (<>) copié !');
			});
		}

		const copyVis = document.getElementById('cgt-ms-copy-visual');
		if (copyVis) copyVis.addEventListener('click', copyVisualHtml);

		const dlBtn = document.getElementById('cgt-ms-download-html');
		if (dlBtn) dlBtn.addEventListener('click', downloadHtmlFile);

		const copyPlain = document.getElementById('cgt-ms-copy-plain');
		if (copyPlain) copyPlain.addEventListener('click', () => copyText(lastCompiled.plain_text || '', 'Texte brut copié !'));

		document.querySelectorAll('.cgt-ms-export-tab').forEach((tab) => {
			tab.addEventListener('click', () => {
				const target = tab.dataset.exportTab;
				document.querySelectorAll('.cgt-ms-export-tab').forEach((t) => t.classList.toggle('is-active', t === tab));
				document.querySelectorAll('.cgt-ms-export-panel').forEach((p) => p.classList.toggle('is-active', p.dataset.exportPanel === target));
			});
		});
	}

	S.on('studio:ready', bindExportEvents);
})();
