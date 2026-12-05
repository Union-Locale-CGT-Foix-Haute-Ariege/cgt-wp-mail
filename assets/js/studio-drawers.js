/**
 * CGT Studio Mail — Tiroir latéral gauche (8 onglets complets) :
 * 1. Modèles | 2. Éléments | 3. Texte | 4. Images & Dossiers (+ Médiathèque WP)
 * 5. Calendrier | 6. Actualités | 7. Sondages | 8. Favoris & Pièces jointes
 */
(function () {
	'use strict';

	const S = window.CgtMailStudio;
	if (!S) return;

	const TAB_TITLES = {
		templates: 'Modèles de départ',
		elements: 'Éléments & Blocs',
		text: 'Blocs Texte & Charte',
		media: 'Images & Dossiers',
		calendar: 'Calendrier militant',
		posts: 'Actualités & Tracts',
		sondages: 'Sondages & Inscriptions',
		favorites: 'Favoris & Pièces jointes'
	};

	const state = {
		mediaSubTab: 'images', // images | folders | wp
		mediaFolderId: null,
		mediaSearch: '',
		wpMediaType: 'image',
		calSelectedIds: new Set(),
		calStyle: 'agenda_card',
		calIconUrl: '',
		calBorderColor: '#ff66c4',
		sondageShowSeats: true
	};

	function openTab(tabName) {
		const drawer = document.getElementById('cgt-ms-drawer');
		const titleEl = document.getElementById('cgt-ms-drawer-title');
		if (!drawer || !titleEl) return;

		S.activeTab = tabName;
		drawer.classList.remove('is-collapsed');
		titleEl.textContent = TAB_TITLES[tabName] || tabName;

		document.querySelectorAll('.cgt-ms-rail-btn').forEach((b) => {
			b.classList.toggle('is-active', b.dataset.tab === tabName);
		});

		renderDrawerContent(tabName);
	}

	function renderDrawerContent(tabName) {
		const body = document.getElementById('cgt-ms-drawer-content');
		if (!body) return;

		switch (tabName) {
			case 'templates': renderTemplatesTab(body); break;
			case 'elements': renderElementsTab(body); break;
			case 'text': renderTextTab(body); break;
			case 'media': renderMediaTab(body); break;
			case 'calendar': renderCalendarTab(body); break;
			case 'posts': renderPostsTab(body); break;
			case 'sondages': renderSondagesTab(body); break;
			case 'favorites': renderFavoritesTab(body); break;
		}
	}

	// =========================================================================
	// 1. ONGLET MODÈLES
	// =========================================================================

	async function renderTemplatesTab(body) {
		body.innerHTML = '<p style="font-size:12.5px;color:#64748b;">Chargement des modèles…</p>';
		try {
			const res = await S.api('/documents?doc_type=template');
			const items = res.items || [];
			body.innerHTML = '';

			if (!items.length) {
				body.innerHTML = '<p style="font-size:13px;color:#64748b;">Aucun modèle disponible.</p>';
				return;
			}

			items.forEach((tpl) => {
				const card = document.createElement('div');
				card.className = 'cgt-ms-list-card';
				card.innerHTML =
					`<div class="cgt-ms-list-card__title">${S.escapeHtml(tpl.title)}</div>` +
					`<div class="cgt-ms-list-card__meta">${tpl.is_system_template ? '<span class="cgt-ms-badge-sm cgt-ms-badge-sm--red">UL CGT</span>' : '<span class="cgt-ms-badge-sm">Perso</span>'}${(tpl.blocks || []).length} blocs</div>` +
					`<div class="cgt-ms-list-card__btns">` +
					`<button type="button" class="cgt-ms-btn cgt-ms-btn--primary cgt-ms-btn--sm js-load">Charger</button>` +
					`<button type="button" class="cgt-ms-btn cgt-ms-btn--outline cgt-ms-btn--sm js-append">+ Insérer à la suite</button>` +
					`</div>`;

				card.querySelector('.js-load').addEventListener('click', () => {
					if (S.doc.blocks && S.doc.blocks.length > 0) {
						if (!window.confirm('Remplacer le contenu actuel par ce modèle ? (Vous pourrez annuler avec Ctrl+Z.)')) return;
					}
					S.doc.blocks = (tpl.blocks || []).map((b) => Object.assign(S.deepClone(b), { id: S.genId() }));
					if (!S.doc.subject && tpl.subject) {
						S.doc.subject = tpl.subject;
						const se = document.getElementById('cgt-ms-doc-subject');
						if (se) se.value = S.doc.subject;
					}
					S.selectedBlockId = S.doc.blocks[0] ? S.doc.blocks[0].id : null;
					S.emit('blocks:render');
					S.emit('selection:change', S.selectedBlockId);
					S.markDirty(true);
					S.toast('Modèle chargé');
				});

				card.querySelector('.js-append').addEventListener('click', () => {
					S.insertBlocks(tpl.blocks || []);
					S.toast('Blocs du modèle insérés à la suite');
				});

				body.appendChild(card);
			});
		} catch (e) {
			body.innerHTML = `<p style="color:#b91c1c;font-size:13px;">Erreur : ${S.escapeHtml(e.message)}</p>`;
		}
	}

	// =========================================================================
	// 2. ONGLET ÉLÉMENTS & BLOCS
	// =========================================================================

	function renderElementsTab(body) {
		const catalog = [
			{ type: 'red_banner', ico: '🟥', lbl: 'Bandeau Rouge' },
			{ type: 'red_banner_2col', ico: '📢', lbl: 'Bandeau + Icône' },
			{ type: 'text', ico: '📝', lbl: 'Texte riche' },
			{ type: 'image', ico: '🖼️', lbl: 'Image / Affiche' },
			{ type: 'callout_box', ico: '📌', lbl: 'Encart RDV / Info' },
			{ type: 'media_card', ico: '🗓️', lbl: 'Carte Agenda / Média' },
			{ type: 'pill_badge', ico: '🏷️', lbl: 'Pastille Date CE' },
			{ type: 'two_columns', ico: '▥', lbl: '2 Colonnes' },
			{ type: 'table', ico: '▦', lbl: 'Tableau' },
			{ type: 'button_group', ico: '🔘', lbl: 'Bouton CTA' },
			{ type: 'divider', ico: '━', lbl: 'Séparateur' },
			{ type: 'spacer', ico: '↕', lbl: 'Espacement' },
			{ type: 'banner_image', ico: '🚩', lbl: 'Bannière UL CGT' },
			{ type: 'footer_ul', ico: '🏛️', lbl: 'Pied de page UL' }
		];

		body.innerHTML = '<p style="font-size:12px;color:#64748b;margin-top:0;">Cliquez sur une brique pour l\'insérer sous le bloc sélectionné :</p><div class="cgt-ms-elem-grid"></div>';
		const grid = body.querySelector('.cgt-ms-elem-grid');
		catalog.forEach((it) => {
			const b = document.createElement('button');
			b.type = 'button';
			b.className = 'cgt-ms-elem-btn';
			b.innerHTML = `<span class="cgt-ms-elem-ico">${it.ico}</span><span>${S.escapeHtml(it.lbl)}</span>`;
			b.addEventListener('click', () => {
				S.insertBlocks([S.createDefaultBlock(it.type)]);
				S.toast(it.lbl + ' inséré');
			});
			grid.appendChild(b);
		});
	}

	// =========================================================================
	// 3. ONGLET TEXTE
	// =========================================================================

	function renderTextTab(body) {
		const presets = [
			{ type: 'red_banner', title: 'Bandeau Rouge CGT', desc: 'Titre blanc centré sur fond #d20012' },
			{ type: 'heading_h1', title: 'Titre H1', desc: 'Grand titre 26px gras' },
			{ type: 'heading_h2', title: 'Sous-titre H2', desc: 'Section 21px rouge CGT' },
			{ type: 'heading_h3', title: 'Intertitre H3', desc: 'Intertitre 18px gras' },
			{ type: 'text', title: 'Corps de texte', desc: 'Paragraphe Arial 16px éditable' },
			{ type: 'callout_box', title: 'Encart Date / Lieu', desc: 'Encadré rosé avec bordure rouge gauche' },
			{ type: 'signature', title: 'Signature Secrétaire Général', desc: 'Salutations + nom & fonction configurés' },
			{ type: 'footer_ul', title: 'Pied de page UL CGT', desc: 'Logo + Espace Sabart + liens' }
		];

		body.innerHTML = '';
		presets.forEach((p) => {
			const card = document.createElement('div');
			card.className = 'cgt-ms-list-card';
			card.style.cursor = 'pointer';
			card.innerHTML = `<div class="cgt-ms-list-card__title">${S.escapeHtml(p.title)}</div><div class="cgt-ms-list-card__meta" style="margin-bottom:0;">${S.escapeHtml(p.desc)}</div>`;
			card.addEventListener('click', () => {
				S.insertBlocks([S.createDefaultBlock(p.type)]);
				S.toast(p.title + ' ajouté');
			});
			body.appendChild(card);
		});
	}

	// =========================================================================
	// 4. ONGLET IMAGES & DOSSIERS (+ MÉDIATHÈQUE WP)
	// =========================================================================

	function renderMediaTab(body) {
		body.innerHTML =
			`<input type="search" id="cgt-ms-media-search" class="cgt-ms-search" placeholder="Rechercher une image, un tag…" value="${S.escapeHtml(state.mediaSearch)}">` +
			`<div id="cgt-ms-dropzone" class="cgt-ms-dropzone">` +
			`<input type="file" id="cgt-ms-file-input" accept="image/*" multiple hidden>` +
			`<button type="button" id="cgt-ms-upload-trigger" class="cgt-ms-upload-btn">⬆ Importer des fichiers</button>` +
			`<p class="cgt-ms-dropzone-hint">Glissez-déposez vos images ici (conversion auto PNG/JPG Retina email-safe)</p>` +
			`</div>` +
			`<div class="cgt-ms-drawer-tabs">` +
			`<button type="button" class="cgt-ms-drawer-tab ${state.mediaSubTab === 'images' ? 'is-active' : ''}" data-msub="images">Images</button>` +
			`<button type="button" class="cgt-ms-drawer-tab ${state.mediaSubTab === 'folders' ? 'is-active' : ''}" data-msub="folders">Dossiers</button>` +
			`<button type="button" class="cgt-ms-drawer-tab ${state.mediaSubTab === 'wp' ? 'is-active' : ''}" data-msub="wp">Médiathèque WP</button>` +
			`</div>` +
			`<div id="cgt-ms-media-pane"></div>`;

		const searchIn = body.querySelector('#cgt-ms-media-search');
		let stTimer = null;
		searchIn.addEventListener('input', () => {
			state.mediaSearch = searchIn.value;
			clearTimeout(stTimer);
			stTimer = setTimeout(() => loadMediaPane(), 260);
		});

		const fileIn = body.querySelector('#cgt-ms-file-input');
		const dz = body.querySelector('#cgt-ms-dropzone');
		body.querySelector('#cgt-ms-upload-trigger').addEventListener('click', () => fileIn.click());
		fileIn.addEventListener('change', () => uploadFilesList(fileIn.files));

		dz.addEventListener('dragover', (e) => { e.preventDefault(); dz.classList.add('is-dragover'); });
		dz.addEventListener('dragleave', () => dz.classList.remove('is-dragover'));
		dz.addEventListener('drop', (e) => {
			e.preventDefault();
			dz.classList.remove('is-dragover');
			if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length) {
				uploadFilesList(e.dataTransfer.files);
			}
		});

		body.querySelectorAll('[data-msub]').forEach((b) => {
			b.addEventListener('click', () => {
				state.mediaSubTab = b.dataset.msub;
				if (state.mediaSubTab === 'images') state.mediaFolderId = null;
				renderMediaTab(body);
			});
		});

		loadMediaPane();
	}

	async function uploadFilesList(fileList) {
		const files = Array.from(fileList || []);
		if (!files.length) return;
		S.toast('Importation et optimisation email-safe en cours…');
		let ok = 0;
		for (const file of files) {
			const fd = new FormData();
			fd.append('file', file);
			if (state.mediaFolderId) fd.append('folder_id', String(state.mediaFolderId));
			try {
				await S.api('/media/upload', { method: 'POST', body: fd });
				ok++;
			} catch (e) {
				S.toast('Erreur sur ' + file.name + ' : ' + e.message);
			}
		}
		if (ok > 0) {
			S.toast(ok + ' image(s) optimisée(s) et ajoutée(s) !');
			state.mediaSubTab = 'images';
			loadMediaPane();
		}
	}

	async function loadMediaPane() {
		const pane = document.getElementById('cgt-ms-media-pane');
		if (!pane) return;
		pane.innerHTML = '<p style="font-size:12px;color:#64748b;">Chargement…</p>';

		try {
			if (state.mediaSubTab === 'folders') {
				const res = await S.api('/media/folders');
				const folders = res.items || [];
				pane.innerHTML = `<button type="button" id="cgt-ms-new-folder" class="cgt-ms-btn cgt-ms-btn--outline cgt-ms-btn--sm" style="width:100%;margin-bottom:10px;">+ Créer un dossier</button><div id="cgt-ms-folders-list"></div>`;
				pane.querySelector('#cgt-ms-new-folder').addEventListener('click', async () => {
					const name = window.prompt('Nom du nouveau dossier :');
					if (!name || !name.trim()) return;
					await S.api('/media/folders', { method: 'POST', body: { name: name.trim() } });
					loadMediaPane();
				});
				const list = pane.querySelector('#cgt-ms-folders-list');
				folders.forEach((f) => {
					const row = document.createElement('div');
					row.className = 'cgt-ms-folder-row';
					row.innerHTML = `<span>📁 <strong>${S.escapeHtml(f.name)}</strong> (${f.items_count})</span><span><button type="button" class="cgt-ms-mini-ico-btn js-ren" title="Renommer">✏️</button> <button type="button" class="cgt-ms-mini-ico-btn js-del" title="Supprimer">🗑️</button></span>`;
					row.addEventListener('click', (e) => {
						if (e.target.closest('button')) return;
						state.mediaFolderId = f.id;
						state.mediaSubTab = 'images';
						renderMediaTab(document.getElementById('cgt-ms-drawer-content'));
					});
					row.querySelector('.js-ren').addEventListener('click', async () => {
						const nn = window.prompt('Nouveau nom du dossier :', f.name);
						if (!nn || !nn.trim()) return;
						await S.api('/media/folders/' + f.id, { method: 'PUT', body: { name: nn.trim() } });
						loadMediaPane();
					});
					row.querySelector('.js-del').addEventListener('click', async () => {
						if (!window.confirm('Supprimer ce dossier ? Les images seront conservées à la racine.')) return;
						await S.api('/media/folders/' + f.id, { method: 'DELETE' });
						loadMediaPane();
					});
					list.appendChild(row);
				});
				return;
			}

			if (state.mediaSubTab === 'wp') {
				const q = encodeURIComponent(state.mediaSearch || '');
				const res = await S.api(`/media/wp-library?type=${state.wpMediaType}&search=${q}`);
				const items = res.items || [];
				pane.innerHTML =
					`<div style="display:flex;gap:6px;margin-bottom:10px;">` +
					`<button type="button" class="cgt-ms-btn cgt-ms-btn--sm ${state.wpMediaType === 'image' ? 'cgt-ms-btn--primary' : 'cgt-ms-btn--ghost'}" data-wpt="image">Images WP</button>` +
					`<button type="button" class="cgt-ms-btn cgt-ms-btn--sm ${state.wpMediaType === 'pdf' ? 'cgt-ms-btn--primary' : 'cgt-ms-btn--ghost'}" data-wpt="pdf">Tracts PDF WP</button>` +
					`</div><div id="cgt-ms-wp-list"></div>`;
				pane.querySelectorAll('[data-wpt]').forEach((b) => {
					b.addEventListener('click', () => { state.wpMediaType = b.dataset.wpt; loadMediaPane(); });
				});
				const wrap = pane.querySelector('#cgt-ms-wp-list');

				if (state.wpMediaType === 'pdf') {
					items.forEach((pdf) => {
						const c = document.createElement('div');
						c.className = 'cgt-ms-list-card';
						c.innerHTML =
							`<div class="cgt-ms-list-card__title">📄 ${S.escapeHtml(pdf.title || pdf.filename)}</div>` +
							`<div class="cgt-ms-list-card__meta">${S.escapeHtml(pdf.size_human || '')} · ${S.escapeHtml(pdf.date || '')}</div>` +
							`<div class="cgt-ms-list-card__btns">` +
							`<button type="button" class="cgt-ms-btn cgt-ms-btn--primary cgt-ms-btn--sm js-btn">Bouton CTA PDF</button>` +
							`<button type="button" class="cgt-ms-btn cgt-ms-btn--outline cgt-ms-btn--sm js-memo">+ Pense-bête PJ</button>` +
							`</div>`;
						c.querySelector('.js-btn').addEventListener('click', () => {
							const b = S.createDefaultBlock('button_group');
							b.data.buttons = [{ label: 'Télécharger : ' + (pdf.title || 'Tract PDF'), url: pdf.url, bgColor: '#d20012', textColor: '#ffffff', borderRadius: 6, fontSize: 15, borderColor: '' }];
							S.insertBlocks([b]);
							S.toast('Bouton tract PDF inséré');
						});
						c.querySelector('.js-memo').addEventListener('click', () => {
							S.doc.attachments_memo = S.doc.attachments_memo || [];
							S.doc.attachments_memo.push({ title: pdf.title || pdf.filename, url: pdf.url });
							S.markDirty(true);
							S.toast('Ajouté au pense-bête Pièces Jointes !');
						});
						wrap.appendChild(c);
					});
				} else {
					const grid = document.createElement('div');
					grid.className = 'cgt-ms-media-grid';
					items.forEach((it) => {
						const tile = document.createElement('div');
						tile.className = 'cgt-ms-media-tile';
						tile.innerHTML = `<img src="${S.escapeHtml(it.thumb_url)}" alt="${S.escapeHtml(it.alt || it.title)}"><div class="cgt-ms-media-tile__cap">${S.escapeHtml(it.title)}</div>`;
						tile.addEventListener('click', async () => {
							S.toast('Conversion email-safe…');
							try {
								const imported = await S.api('/media/import-wp', { method: 'POST', body: { attachment_id: it.id, folder_id: 0 } });
								handleMediaPick(imported);
							} catch (e) {
								S.toast('Erreur : ' + e.message);
							}
						});
						grid.appendChild(tile);
					});
					wrap.appendChild(grid);
				}
				return;
			}

			// Sous-onglet Images (Médiathèque Mail dédiée)
			const qs = new URLSearchParams();
			if (state.mediaFolderId !== null) qs.set('folder_id', String(state.mediaFolderId));
			if (state.mediaSearch) qs.set('search', state.mediaSearch);
			const res = await S.api('/media/items?' + qs.toString());
			const items = res.items || [];
			const folders = res.folders || [];

			pane.innerHTML = '';
			if (state.mediaFolderId !== null) {
				const fObj = folders.find((f) => f.id === state.mediaFolderId);
				const bar = document.createElement('div');
				bar.style.cssText = 'display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;font-size:12px;';
				bar.innerHTML = `<span>📁 <strong>${S.escapeHtml(fObj ? fObj.name : 'Dossier')}</strong></span><button type="button" class="cgt-ms-btn cgt-ms-btn--ghost cgt-ms-btn--sm">Toutes les images</button>`;
				bar.querySelector('button').addEventListener('click', () => { state.mediaFolderId = null; loadMediaPane(); });
				pane.appendChild(bar);
			}

			const grid = document.createElement('div');
			grid.className = 'cgt-ms-media-grid';
			items.forEach((it) => {
				const tile = document.createElement('div');
				tile.className = 'cgt-ms-media-tile';
				tile.innerHTML =
					`<img src="${S.escapeHtml(it.file_url)}" alt="${S.escapeHtml(it.alt_text || it.title)}">` +
					`<div class="cgt-ms-media-tile__cap">${S.escapeHtml(it.title)}</div>` +
					`<div class="cgt-ms-media-tile__actions">` +
					`<button type="button" class="cgt-ms-mini-ico-btn js-mv" title="Déplacer vers un dossier">📁</button>` +
					`<button type="button" class="cgt-ms-mini-ico-btn js-del" title="Retirer de la liste">✕</button>` +
					`</div>`;

				tile.addEventListener('click', (e) => {
					if (e.target.closest('button')) return;
					handleMediaPick(it);
				});

				tile.querySelector('.js-mv').addEventListener('click', async () => {
					const opts = folders.map((f) => `${f.id}: ${f.name}`).join('\n');
					const chosen = window.prompt('ID du dossier de destination (0 = Racine) :\n' + opts, String(it.folder_id || 0));
					if (chosen === null) return;
					await S.api('/media/items/' + it.id, { method: 'PUT', body: { folder_id: parseInt(chosen, 10) || 0 } });
					S.toast('Image déplacée');
					loadMediaPane();
				});

				tile.querySelector('.js-del').addEventListener('click', async () => {
					if (!window.confirm('Retirer cette image de la médiathèque ? (Le fichier reste sur le serveur pour ne pas casser les mails déjà envoyés.)')) return;
					await S.api('/media/items/' + it.id, { method: 'DELETE' });
					loadMediaPane();
				});

				grid.appendChild(tile);
			});

			if (!items.length) {
				pane.innerHTML += '<p style="font-size:12.5px;color:#64748b;">Aucune image trouvée.</p>';
			} else {
				pane.appendChild(grid);
			}
		} catch (e) {
			pane.innerHTML = `<p style="color:#b91c1c;font-size:12.5px;">Erreur : ${S.escapeHtml(e.message)}</p>`;
		}
	}

	function handleMediaPick(item) {
		if (typeof S.replaceImageCallback === 'function') {
			const cb = S.replaceImageCallback;
			S.replaceImageCallback = null;
			cb(item);
			S.toast('Image remplacée');
			return;
		}
		const blk = S.createDefaultBlock('image');
		blk.data.src = item.file_url || item.url;
		blk.data.alt = item.alt_text || item.title || '';
		blk.data.width = Math.min(552, item.width > 0 ? item.width : 552);
		S.insertBlocks([blk]);
		S.toast('Image insérée dans le mail');
	}

	// =========================================================================
	// 5. ONGLET CALENDRIER (cgt-wp-calendar)
	// =========================================================================

	async function renderCalendarTab(body) {
		body.innerHTML = '<p style="font-size:12.5px;color:#64748b;">Chargement des événements…</p>';
		try {
			const res = await S.api('/bridges/calendar/events');
			if (!res.available) {
				body.innerHTML = '<div class="cgt-ms-list-card"><p style="margin:0;font-size:13px;">L\'extension <strong>cgt-wp-calendar</strong> n\'est pas active sur ce site.</p></div>';
				return;
			}
			const events = res.items || [];
			const icons = res.icons || S.cfg.agendaIcons || [];

			body.innerHTML =
				`<input type="search" id="cgt-ms-cal-search" class="cgt-ms-search" placeholder="Filtrer par titre, lieu…">` +
				`<div style="margin-bottom:8px;"><label style="font-size:12px;font-weight:700;display:block;margin-bottom:4px;">Style d'insertion :</label>` +
				`<select id="cgt-ms-cal-style" class="cgt-ms-input" style="padding:6px 8px;font-size:12.5px;">` +
				`<option value="agenda_card" ${state.calStyle === 'agenda_card' ? 'selected' : ''}>Carte Agenda Militant (icône + bordure)</option>` +
				`<option value="callout_rdv" ${state.calStyle === 'callout_rdv' ? 'selected' : ''}>Encart « 📍 Rendez-vous » (+ inscription)</option>` +
				`<option value="pill_date_ce" ${state.calStyle === 'pill_date_ce' ? 'selected' : ''}>Pastille Date CE (#e6e6e6 centrée)</option>` +
				`</select></div>` +
				`<div style="font-size:11.5px;font-weight:700;margin-bottom:4px;">Icône rapide (auto si vide) :</div>` +
				`<div id="cgt-ms-cal-icons" class="cgt-ms-icon-picker"></div>` +
				`<div style="display:flex;gap:6px;margin-bottom:10px;">` +
				`<button type="button" id="cgt-ms-cal-month" class="cgt-ms-btn cgt-ms-btn--ghost cgt-ms-btn--sm" style="flex:1;">✓ Tout ce mois-ci</button>` +
				`<button type="button" id="cgt-ms-cal-insert" class="cgt-ms-btn cgt-ms-btn--primary cgt-ms-btn--sm" style="flex:1;">Insérer la sélection</button>` +
				`</div><div id="cgt-ms-cal-list"></div>`;

			const iconsWrap = body.querySelector('#cgt-ms-cal-icons');
			const autoBtn = document.createElement('button');
			autoBtn.type = 'button';
			autoBtn.className = 'cgt-ms-icon-opt' + (!state.calIconUrl ? ' is-active' : '');
			autoBtn.textContent = 'Auto';
			autoBtn.style.fontSize = '10px';
			autoBtn.addEventListener('click', () => {
				state.calIconUrl = '';
				iconsWrap.querySelectorAll('.cgt-ms-icon-opt').forEach((x) => x.classList.remove('is-active'));
				autoBtn.classList.add('is-active');
			});
			iconsWrap.appendChild(autoBtn);

			icons.forEach((ic) => {
				const b = document.createElement('button');
				b.type = 'button';
				b.className = 'cgt-ms-icon-opt' + (state.calIconUrl === ic.url ? ' is-active' : '');
				b.title = ic.label;
				b.innerHTML = `<img src="${S.escapeHtml(ic.url)}" alt="${S.escapeHtml(ic.label)}">`;
				b.addEventListener('click', () => {
					state.calIconUrl = ic.url;
					iconsWrap.querySelectorAll('.cgt-ms-icon-opt').forEach((x) => x.classList.remove('is-active'));
					b.classList.add('is-active');
				});
				iconsWrap.appendChild(b);
			});

			const styleSel = body.querySelector('#cgt-ms-cal-style');
			styleSel.addEventListener('change', () => { state.calStyle = styleSel.value; });

			const renderList = (filter) => {
				const list = body.querySelector('#cgt-ms-cal-list');
				list.innerHTML = '';
				const q = (filter || '').toLowerCase();
				const filtered = events.filter((ev) => !q || (ev.title || '').toLowerCase().includes(q) || ((ev.location && ev.location.name) || '').toLowerCase().includes(q));
				if (!filtered.length) {
					list.innerHTML = '<p style="font-size:12.5px;color:#64748b;">Aucun événement à venir trouvé.</p>';
					return;
				}
				filtered.forEach((ev) => {
					const card = document.createElement('label');
					card.className = 'cgt-ms-list-card';
					card.style.display = 'block';
					card.style.cursor = 'pointer';
					const checked = state.calSelectedIds.has(ev.id) ? 'checked' : '';
					card.innerHTML =
						`<div style="display:flex;gap:8px;align-items:flex-start;">` +
						`<input type="checkbox" value="${ev.id}" ${checked} style="margin-top:3px;">` +
						`<div><div class="cgt-ms-list-card__title">${S.escapeHtml(ev.title)}</div>` +
						`<div class="cgt-ms-list-card__meta" style="margin-bottom:0;">${S.escapeHtml((ev.formatted_date_box && ev.formatted_date_box.compact_label) || '')}${ev.location && ev.location.name ? ' — ' + S.escapeHtml(ev.location.name) : ''}</div></div></div>`;
					card.querySelector('input').addEventListener('change', (e) => {
						if (e.target.checked) state.calSelectedIds.add(ev.id);
						else state.calSelectedIds.delete(ev.id);
					});
					list.appendChild(card);
				});
			};

			renderList('');
			body.querySelector('#cgt-ms-cal-search').addEventListener('input', (e) => renderList(e.target.value));

			body.querySelector('#cgt-ms-cal-month').addEventListener('click', () => {
				const ym = new Date().toISOString().slice(0, 7);
				events.forEach((ev) => {
					if ((ev.start_local || '').startsWith(ym)) state.calSelectedIds.add(ev.id);
				});
				renderList(body.querySelector('#cgt-ms-cal-search').value);
				S.toast(state.calSelectedIds.size + ' événement(s) sélectionné(s)');
			});

			body.querySelector('#cgt-ms-cal-insert').addEventListener('click', async () => {
				const ids = Array.from(state.calSelectedIds);
				if (!ids.length) { S.toast('Cochez au moins un événement'); return; }
				try {
					const r = await S.api('/bridges/calendar/render', {
						method: 'POST',
						body: { event_ids: ids, style: state.calStyle, icon_url: state.calIconUrl, border_color: state.calBorderColor }
					});
					if (r.blocks && r.blocks.length) {
						S.insertBlocks(r.blocks);
						state.calSelectedIds.clear();
						renderList(body.querySelector('#cgt-ms-cal-search').value);
						S.toast(ids.length + ' événement(s) inséré(s) en blocs éditables !');
					}
				} catch (e) {
					S.toast('Erreur : ' + e.message);
				}
			});
		} catch (e) {
			body.innerHTML = `<p style="color:#b91c1c;font-size:12.5px;">Erreur : ${S.escapeHtml(e.message)}</p>`;
		}
	}

	// =========================================================================
	// 6. ONGLET ACTUALITÉS & TRACTS (Articles WP)
	// =========================================================================

	async function renderPostsTab(body, search = '') {
		body.innerHTML =
			`<input type="search" id="cgt-ms-posts-search" class="cgt-ms-search" placeholder="Rechercher un article cgt-fha.fr…" value="${S.escapeHtml(search)}">` +
			`<div id="cgt-ms-posts-list"><p style="font-size:12.5px;color:#64748b;">Chargement…</p></div>`;

		const sIn = body.querySelector('#cgt-ms-posts-search');
		let t = null;
		sIn.addEventListener('input', () => {
			clearTimeout(t);
			t = setTimeout(() => loadPosts(sIn.value), 260);
		});

		async function loadPosts(q) {
			const list = body.querySelector('#cgt-ms-posts-list');
			try {
				const res = await S.api('/bridges/posts?search=' + encodeURIComponent(q || ''));
				const items = res.items || [];
				list.innerHTML = '';
				if (!items.length) {
					list.innerHTML = '<p style="font-size:12.5px;color:#64748b;">Aucun article publié trouvé.</p>';
					return;
				}
				items.forEach((p) => {
					const card = document.createElement('div');
					card.className = 'cgt-ms-list-card';
					card.innerHTML =
						`<div class="cgt-ms-list-card__title">${S.escapeHtml(p.title)}</div>` +
						`<div class="cgt-ms-list-card__meta">${S.escapeHtml(p.date)}${p.pdf_attachment ? ' · <span class="cgt-ms-badge-sm cgt-ms-badge-sm--red">PDF détecté</span>' : ''}</div>` +
						`<div class="cgt-ms-list-card__btns">` +
						`<button type="button" class="cgt-ms-btn cgt-ms-btn--primary cgt-ms-btn--sm js-sum">Carte Résumé</button>` +
						`<button type="button" class="cgt-ms-btn cgt-ms-btn--outline cgt-ms-btn--sm js-full">Import complet</button>` +
						`</div>`;

					const doImport = async (mode) => {
						S.toast('Importation de l\'article…');
						const r = await S.api('/bridges/posts/render', { method: 'POST', body: { post_id: p.id, mode } });
						if (r.blocks && r.blocks.length) S.insertBlocks(r.blocks);
						if (r.attachments_memo && r.attachments_memo.length) {
							S.doc.attachments_memo = (S.doc.attachments_memo || []).concat(r.attachments_memo);
							S.markDirty(false);
						}
						S.toast(mode === 'full_import' ? 'Article converti en blocs éditables !' : 'Carte résumé insérée !');
					};

					card.querySelector('.js-sum').addEventListener('click', () => doImport('summary_card'));
					card.querySelector('.js-full').addEventListener('click', () => doImport('full_import'));
					list.appendChild(card);
				});
			} catch (e) {
				list.innerHTML = `<p style="color:#b91c1c;font-size:12.5px;">Erreur : ${S.escapeHtml(e.message)}</p>`;
			}
		}

		loadPosts(search);
	}

	// =========================================================================
	// 7. ONGLET SONDAGES & INSCRIPTIONS (cgt-wp-sondages)
	// =========================================================================

	async function renderSondagesTab(body) {
		body.innerHTML = '<p style="font-size:12.5px;color:#64748b;">Chargement des campagnes ouvertes…</p>';
		try {
			const res = await S.api('/bridges/sondages');
			if (!res.available) {
				body.innerHTML = '<div class="cgt-ms-list-card"><p style="margin:0;font-size:13px;">L\'extension <strong>cgt-wp-sondages</strong> n\'est pas active sur ce site.</p></div>';
				return;
			}
			const items = res.items || [];
			body.innerHTML =
				`<label style="display:flex;align-items:center;gap:6px;font-size:12.5px;margin-bottom:10px;cursor:pointer;">` +
				`<input type="checkbox" id="cgt-ms-sond-seats" ${state.sondageShowSeats ? 'checked' : ''}> Afficher les places restantes sur la carte` +
				`</label><div id="cgt-ms-sond-list"></div>`;

			body.querySelector('#cgt-ms-sond-seats').addEventListener('change', (e) => {
				state.sondageShowSeats = e.target.checked;
			});

			const list = body.querySelector('#cgt-ms-sond-list');
			if (!items.length) {
				list.innerHTML = '<p style="font-size:12.5px;color:#64748b;">Aucune campagne ouverte (publique ou lien privé) pour le moment.</p>';
				return;
			}

			items.forEach((c) => {
				const card = document.createElement('div');
				card.className = 'cgt-ms-list-card';
				const visBadge = c.visibility === 'lien_prive'
					? '<span class="cgt-ms-badge-sm cgt-ms-badge-sm--priv">Lien privé</span>'
					: '<span class="cgt-ms-badge-sm cgt-ms-badge-sm--ok">Public</span>';
				const modeBadge = `<span class="cgt-ms-badge-sm cgt-ms-badge-sm--red">${S.escapeHtml(c.mode)}</span>`;
				const seatsTxt = c.remaining_seats !== null ? ` · ${c.remaining_seats} place(s) rest.` : '';

				card.innerHTML =
					`<div style="margin-bottom:4px;">${modeBadge}${visBadge}</div>` +
					`<div class="cgt-ms-list-card__title">${S.escapeHtml(c.title)}</div>` +
					`<div class="cgt-ms-list-card__meta">${S.escapeHtml(c.event_date_label || c.location || '')}${S.escapeHtml(seatsTxt)}</div>` +
					`<div class="cgt-ms-list-card__btns">` +
					`<button type="button" class="cgt-ms-btn cgt-ms-btn--primary cgt-ms-btn--sm js-cta">Carte CTA</button>` +
					(c.oneclick_compatible ? `<button type="button" class="cgt-ms-btn cgt-ms-btn--outline cgt-ms-btn--sm js-1c">⚡ Sondage 1-clic</button>` : '') +
					`</div>`;

				card.querySelector('.js-cta').addEventListener('click', async () => {
					const r = await S.api('/bridges/sondages/render', {
						method: 'POST',
						body: { campaign_id: c.id, mode: 'cta_card', show_remaining_seats: state.sondageShowSeats }
					});
					if (r.blocks && r.blocks.length) S.insertBlocks(r.blocks);
					S.toast('Carte campagne insérée !');
				});

				const btn1c = card.querySelector('.js-1c');
				if (btn1c) {
					btn1c.addEventListener('click', async () => {
						const r = await S.api('/bridges/sondages/render', {
							method: 'POST',
							body: { campaign_id: c.id, mode: 'oneclick_poll', show_remaining_seats: state.sondageShowSeats }
						});
						if (r.blocks && r.blocks.length) S.insertBlocks(r.blocks);
						S.toast('Bloc Sondage 1-clic inséré !');
					});
				}

				list.appendChild(card);
			});
		} catch (e) {
			body.innerHTML = `<p style="color:#b91c1c;font-size:12.5px;">Erreur : ${S.escapeHtml(e.message)}</p>`;
		}
	}

	// =========================================================================
	// 8. ONGLET FAVORIS & PENSE-BÊTE PIÈCES JOINTES
	// =========================================================================

	async function renderFavoritesTab(body) {
		body.innerHTML =
			`<h3 style="margin:0 0 8px;font-size:13px;">⭐ Mes Blocs favoris</h3>` +
			`<div id="cgt-ms-fav-list"><p style="font-size:12px;color:#64748b;">Chargement…</p></div>` +
			`<hr style="margin:14px 0;border:0;border-top:1px solid #e2e8f0;">` +
			`<h3 style="margin:0 0 6px;font-size:13px;">📎 Pense-bête Pièces jointes (Roundcube)</h3>` +
			`<p style="margin:0 0 8px;font-size:11.5px;color:#64748b;">Rappel des PDF à glisser en pièce jointe lors de l'envoi dans Roundcube.</p>` +
			`<button type="button" id="cgt-ms-add-memo" class="cgt-ms-btn cgt-ms-btn--outline cgt-ms-btn--sm" style="width:100%;margin-bottom:8px;">+ Ajouter un lien PDF</button>` +
			`<div id="cgt-ms-memo-list"></div>`;

		body.querySelector('#cgt-ms-add-memo').addEventListener('click', () => {
			const title = window.prompt('Nom de la pièce jointe (ex. Tract grève PDF) :');
			if (!title || !title.trim()) return;
			const url = window.prompt('URL directe du fichier PDF :', 'https://cgt-fha.fr/wp-content/uploads/');
			if (!url || !url.trim()) return;
			S.doc.attachments_memo = S.doc.attachments_memo || [];
			S.doc.attachments_memo.push({ title: title.trim(), url: url.trim() });
			S.markDirty(true);
			renderMemoList();
		});

		function renderMemoList() {
			const ml = body.querySelector('#cgt-ms-memo-list');
			const memos = S.doc.attachments_memo || [];
			ml.innerHTML = '';
			if (!memos.length) {
				ml.innerHTML = '<p style="font-size:12px;color:#94a3b8;">Aucune pièce jointe mémorisée.</p>';
				return;
			}
			memos.forEach((m, i) => {
				const row = document.createElement('div');
				row.className = 'cgt-ms-list-card';
				row.innerHTML = `<div style="display:flex;justify-content:space-between;align-items:center;gap:6px;"><a href="${S.escapeHtml(m.url)}" target="_blank" rel="noopener" style="font-size:12.5px;font-weight:600;color:#1a62ff;">📄 ${S.escapeHtml(m.title)}</a><button type="button" class="cgt-ms-mini-ico-btn">✕</button></div>`;
				row.querySelector('button').addEventListener('click', () => {
					S.doc.attachments_memo.splice(i, 1);
					S.markDirty(true);
					renderMemoList();
				});
				ml.appendChild(row);
			});
		}

		renderMemoList();

		try {
			const res = await S.api('/saved-blocks');
			const favs = res.items || [];
			const fl = body.querySelector('#cgt-ms-fav-list');
			fl.innerHTML = '';
			if (!favs.length) {
				fl.innerHTML = '<p style="font-size:12px;color:#64748b;">Clic droit sur un bloc → Enregistrer dans Mes Favoris.</p>';
				return;
			}
			favs.forEach((f) => {
				const card = document.createElement('div');
				card.className = 'cgt-ms-list-card';
				card.innerHTML =
					`<div class="cgt-ms-list-card__title">${S.escapeHtml(f.title)}</div>` +
					`<div class="cgt-ms-list-card__btns">` +
					`<button type="button" class="cgt-ms-btn cgt-ms-btn--primary cgt-ms-btn--sm js-ins">+ Insérer</button>` +
					`<button type="button" class="cgt-ms-btn cgt-ms-btn--ghost cgt-ms-btn--sm js-del">Supprimer</button>` +
					`</div>`;
				card.querySelector('.js-ins').addEventListener('click', () => {
					S.insertBlocks([f.block]);
					S.toast('Bloc favori inséré');
				});
				card.querySelector('.js-del').addEventListener('click', async () => {
					if (!window.confirm('Supprimer ce bloc favori ?')) return;
					await S.api('/saved-blocks/' + f.id, { method: 'DELETE' });
					renderFavoritesTab(body);
				});
				fl.appendChild(card);
			});
		} catch (e) {
			body.querySelector('#cgt-ms-fav-list').innerHTML = `<p style="color:#b91c1c;font-size:12px;">Erreur : ${S.escapeHtml(e.message)}</p>`;
		}
	}

	// =========================================================================
	// INITIALISATION DU RAIL GAUCHE
	// =========================================================================

	function bindRail() {
		document.querySelectorAll('.cgt-ms-rail-btn').forEach((btn) => {
			btn.addEventListener('click', () => {
				const tab = btn.dataset.tab;
				const drawer = document.getElementById('cgt-ms-drawer');
				if (S.activeTab === tab && drawer && !drawer.classList.contains('is-collapsed')) {
					drawer.classList.add('is-collapsed');
					btn.classList.remove('is-active');
				} else {
					openTab(tab);
				}
			});
		});

		const closeBtn = document.getElementById('cgt-ms-drawer-close');
		if (closeBtn) {
			closeBtn.addEventListener('click', () => {
				const drawer = document.getElementById('cgt-ms-drawer');
				if (drawer) drawer.classList.add('is-collapsed');
				document.querySelectorAll('.cgt-ms-rail-btn').forEach((b) => b.classList.remove('is-active'));
			});
		}
	}

	S.on('studio:ready', () => {
		bindRail();
		openTab('templates');
	});
	S.on('drawer:open', (tab) => openTab(tab));
	S.on('templates:refresh', () => { if (S.activeTab === 'templates') renderDrawerContent('templates'); });
	S.on('favorites:refresh', () => { if (S.activeTab === 'favorites') renderDrawerContent('favorites'); });
})();
