/**
 * CGT Studio Mail — Barre flottante contextuelle (Texte / Image / Bloc / Tableau / Bouton)
 * + Palette officielle UL CGT + Modale Lien (Ctrl+K) + Menu contextuel clic droit complet.
 */
(function () {
	'use strict';

	const S = window.CgtMailStudio;
	if (!S) return;

	let savedSelectionRange = null;

	function renderToolbar() {
		const bar = document.getElementById('cgt-ms-toolbar');
		if (!bar) return;

		const blk = S.selectedBlockId ? S.getBlock(S.selectedBlockId) : null;
		if (!blk) {
			bar.innerHTML = '<span class="cgt-ms-toolbar-hint">Cliquez sur un bloc de la feuille pour afficher ses réglages contextuels</span>';
			return;
		}

		bar.innerHTML = '';

		if (blk.type === 'image' || blk.type === 'banner_image') {
			buildImageToolbar(bar, blk);
		} else if (blk.type === 'table') {
			buildTextToolbar(bar, blk, true);
			addSep(bar);
			buildTableToolbar(bar, blk);
		} else if (blk.type === 'button_group') {
			buildButtonGroupToolbar(bar, blk);
		} else if (blk.type === 'divider') {
			buildDividerToolbar(bar, blk);
		} else if (blk.type === 'spacer') {
			buildSpacerToolbar(bar, blk);
		} else {
			buildTextToolbar(bar, blk, false);
			addSep(bar);
			buildContainerToolbar(bar, blk);
		}
	}

	function addSep(bar) {
		const s = document.createElement('span');
		s.className = 'cgt-ms-tb-sep';
		bar.appendChild(s);
	}

	function addBtn(bar, html, title, onClick, isActive = false) {
		const b = document.createElement('button');
		b.type = 'button';
		b.className = 'cgt-ms-tb-btn' + (isActive ? ' is-active' : '');
		b.innerHTML = html;
		b.title = title;
		b.addEventListener('mousedown', (e) => e.preventDefault());
		b.addEventListener('click', onClick);
		bar.appendChild(b);
		return b;
	}

	function addColorPicker(bar, label, currentHex, onSelect) {
		const wrap = document.createElement('div');
		wrap.className = 'cgt-ms-color-wrap';

		const btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'cgt-ms-color-swatch-btn';
		btn.title = label;
		btn.innerHTML = `<span>${S.escapeHtml(label)}</span><span class="cgt-ms-color-dot" style="background:${S.escapeHtml(currentHex || '#000000')};"></span>`;
		btn.addEventListener('mousedown', (e) => e.preventDefault());

		const pop = document.createElement('div');
		pop.className = 'cgt-ms-palette-pop';
		pop.hidden = true;

		const grid = document.createElement('div');
		grid.className = 'cgt-ms-palette-grid';
		(S.cfg.palette || []).forEach((c) => {
			const sw = document.createElement('button');
			sw.type = 'button';
			sw.className = 'cgt-ms-swatch';
			sw.style.backgroundColor = c.hex;
			sw.title = `${c.label} (${c.hex})`;
			sw.addEventListener('mousedown', (e) => e.preventDefault());
			sw.addEventListener('click', () => {
				onSelect(c.hex);
				btn.querySelector('.cgt-ms-color-dot').style.background = c.hex;
				pop.hidden = true;
			});
			grid.appendChild(sw);
		});
		pop.appendChild(grid);

		const custom = document.createElement('div');
		custom.className = 'cgt-ms-palette-custom';
		const colIn = document.createElement('input');
		colIn.type = 'color';
		colIn.value = /^#[0-9a-fA-F]{6}$/.test(currentHex || '') ? currentHex : '#d20012';
		const hexIn = document.createElement('input');
		hexIn.type = 'text';
		hexIn.value = colIn.value;
		hexIn.placeholder = '#d20012';

		colIn.addEventListener('input', () => {
			hexIn.value = colIn.value;
			onSelect(colIn.value);
			btn.querySelector('.cgt-ms-color-dot').style.background = colIn.value;
		});
		hexIn.addEventListener('change', () => {
			if (/^#[0-9a-fA-F]{6}$/.test(hexIn.value.trim())) {
				colIn.value = hexIn.value.trim();
				onSelect(colIn.value);
				btn.querySelector('.cgt-ms-color-dot').style.background = colIn.value;
			}
		});
		custom.appendChild(colIn);
		custom.appendChild(hexIn);
		pop.appendChild(custom);

		btn.addEventListener('click', (e) => {
			e.stopPropagation();
			document.querySelectorAll('.cgt-ms-palette-pop').forEach((p) => { if (p !== pop) p.hidden = true; });
			pop.hidden = !pop.hidden;
		});

		wrap.appendChild(btn);
		wrap.appendChild(pop);
		bar.appendChild(wrap);
	}

	function execFmt(cmd, val = null) {
		if (S.activeEditableEl) {
			S.activeEditableEl.focus();
		}
		document.execCommand(cmd, false, val);
		if (S.activeEditableEl) {
			S.activeEditableEl.dispatchEvent(new Event('input', { bubbles: true }));
		}
	}

	function buildTextToolbar(bar, blk, compact) {
		const d = blk.data || {};

		if (!compact) {
			const lvl = document.createElement('select');
			lvl.className = 'cgt-ms-tb-select';
			lvl.title = 'Niveau typographique';
			lvl.innerHTML = '<option value="P">Corps</option><option value="H1">Titre H1</option><option value="H2">Titre H2</option><option value="H3">Titre H3</option>';
			lvl.addEventListener('change', () => execFmt('formatBlock', '<' + lvl.value + '>'));
			bar.appendChild(lvl);

			const font = document.createElement('select');
			font.className = 'cgt-ms-tb-select';
			font.title = 'Police email-safe';
			['Arial, Helvetica, sans-serif', 'Verdana, Geneva, sans-serif', 'Tahoma, Geneva, sans-serif', "'Trebuchet MS', Helvetica, sans-serif", 'Georgia, serif'].forEach((f) => {
				const opt = document.createElement('option');
				opt.value = f;
				opt.textContent = f.split(',')[0].replace(/'/g, '');
				if ((d.fontFamily || '').startsWith(opt.textContent)) opt.selected = true;
				font.appendChild(opt);
			});
			font.addEventListener('change', () => {
				blk.data.fontFamily = font.value;
				S.emit('blocks:render');
				S.markDirty(true);
			});
			bar.appendChild(font);

			// Taille [ - ] 16 [ + ]
			const num = document.createElement('div');
			num.className = 'cgt-ms-tb-num';
			const fsVal = d.fontSize || 16;
			num.innerHTML = `<button type="button">−</button><input type="number" min="11" max="42" value="${fsVal}"><button type="button">+</button>`;
			const inp = num.querySelector('input');
			const applyFs = (v) => {
				const n = Math.max(11, Math.min(42, parseInt(v, 10) || 16));
				inp.value = n;
				blk.data.fontSize = n;
				S.emit('blocks:render');
				S.markDirty(true);
			};
			num.children[0].addEventListener('click', () => applyFs((parseInt(inp.value, 10) || 16) - 1));
			num.children[2].addEventListener('click', () => applyFs((parseInt(inp.value, 10) || 16) + 1));
			inp.addEventListener('change', () => applyFs(inp.value));
			bar.appendChild(num);
			addSep(bar);
		}

		addColorPicker(bar, 'A', d.color || '#000000', (hex) => {
			if (window.getSelection && window.getSelection().toString().length > 0) {
				execFmt('foreColor', hex);
			} else {
				blk.data.color = hex;
				if (blk.type === 'red_banner') blk.data.textColor = hex;
				S.emit('blocks:render');
				S.markDirty(true);
			}
		});

		addColorPicker(bar, '🖍', '#fff59d', (hex) => execFmt('hiliteColor', hex));

		addSep(bar);
		addBtn(bar, '<strong>B</strong>', 'Gras (Ctrl+B)', () => execFmt('bold'));
		addBtn(bar, '<em>I</em>', 'Italique (Ctrl+I)', () => execFmt('italic'));
		addBtn(bar, '<u>U</u>', 'Souligné (Ctrl+U)', () => execFmt('underline'));
		addBtn(bar, '<s>S</s>', 'Barré', () => execFmt('strikeThrough'));

		addSep(bar);
		addBtn(bar, '≡', 'Aligner à gauche', () => setAlign(blk, 'left'), d.align === 'left');
		addBtn(bar, '≣', 'Centrer', () => setAlign(blk, 'center'), d.align === 'center');
		addBtn(bar, '⫸', 'Aligner à droite', () => setAlign(blk, 'right'), d.align === 'right');
		addBtn(bar, '☰', 'Justifier', () => setAlign(blk, 'justify'), d.align === 'justify');

		addSep(bar);
		addBtn(bar, '•≡', 'Liste à puces', () => execFmt('insertUnorderedList'));
		addBtn(bar, '1.', 'Liste numérotée', () => execFmt('insertOrderedList'));

		if (!compact) {
			const lh = document.createElement('select');
			lh.className = 'cgt-ms-tb-select';
			lh.title = 'Interligne';
			[1.2, 1.35, 1.4, 1.6, 1.8, 2.0].forEach((v) => {
				const opt = document.createElement('option');
				opt.value = String(v);
				opt.textContent = '↕ ' + v;
				if (Number(d.lineHeight || 1.4) === v) opt.selected = true;
				lh.appendChild(opt);
			});
			lh.addEventListener('change', () => {
				blk.data.lineHeight = parseFloat(lh.value);
				S.emit('blocks:render');
				S.markDirty(true);
			});
			bar.appendChild(lh);
		}

		addBtn(bar, '🔗', 'Lien (Ctrl+K)', () => openLinkModal());
		addBtn(bar, '🧹', 'Effacer le formatage', () => execFmt('removeFormat'));
	}

	function setAlign(blk, align) {
		blk.data.align = align;
		S.emit('blocks:render');
		S.emit('selection:change', blk.id);
		S.markDirty(true);
	}

	function buildImageToolbar(bar, blk) {
		const d = blk.data || {};
		addBtn(bar, '🔄 Remplacer', 'Choisir une autre image dans la médiathèque', () => {
			S.replaceImageCallback = (item) => {
				blk.data.src = item.file_url || item.url;
				if (item.alt_text || item.title) blk.data.alt = item.alt_text || item.title;
				S.emit('blocks:render');
				S.markDirty(true);
			};
			S.emit('drawer:open', 'media');
			S.toast('Cliquez sur une image dans le tiroir pour remplacer celle sélectionnée');
		});

		addSep(bar);
		[
			{ lbl: '552px', w: 552 },
			{ lbl: '360px', w: 360 },
			{ lbl: '180px', w: 180 },
			{ lbl: '48px', w: 48 }
		].forEach((p) => {
			addBtn(bar, p.lbl, 'Largeur ' + p.lbl, () => {
				blk.data.width = p.w;
				S.emit('blocks:render');
				S.emit('selection:change', blk.id);
				S.markDirty(true);
			}, Number(d.width) === p.w);
		});

		const num = document.createElement('div');
		num.className = 'cgt-ms-tb-num';
		num.innerHTML = `<button type="button">−</button><input type="number" min="24" max="552" value="${d.width || 552}"><button type="button">+</button>`;
		const inp = num.querySelector('input');
		const setW = (v) => {
			const n = Math.max(24, Math.min(552, parseInt(v, 10) || 552));
			inp.value = n;
			blk.data.width = n;
			S.emit('blocks:render');
			S.markDirty(true);
		};
		num.children[0].addEventListener('click', () => setW((parseInt(inp.value, 10) || 552) - 20));
		num.children[2].addEventListener('click', () => setW((parseInt(inp.value, 10) || 552) + 20));
		inp.addEventListener('change', () => setW(inp.value));
		bar.appendChild(num);

		addSep(bar);
		addBtn(bar, 'Gauche', 'Aligner à gauche', () => setAlign(blk, 'left'), d.align === 'left');
		addBtn(bar, 'Centré', 'Centrer', () => setAlign(blk, 'center'), d.align === 'center');
		addBtn(bar, 'Droite', 'Aligner à droite', () => setAlign(blk, 'right'), d.align === 'right');

		addSep(bar);
		const rad = document.createElement('select');
		rad.className = 'cgt-ms-tb-select';
		rad.title = 'Coins arrondis';
		[0, 4, 8, 12, 24].forEach((r) => {
			const o = document.createElement('option');
			o.value = String(r);
			o.textContent = 'Arrondi ' + r + 'px';
			if (Number(d.borderRadius || 0) === r) o.selected = true;
			rad.appendChild(o);
		});
		rad.addEventListener('change', () => {
			blk.data.borderRadius = parseInt(rad.value, 10);
			S.emit('blocks:render');
			S.markDirty(true);
		});
		bar.appendChild(rad);

		addBtn(bar, '🔗 Lien', 'Lien cliquable (Ctrl+K)', () => openLinkModal());
		addBtn(bar, 'ALT', 'Texte alternatif', () => {
			const val = window.prompt('Texte alternatif (accessibilité & clients mail sans images) :', d.alt || '');
			if (val !== null) {
				blk.data.alt = val;
				S.emit('blocks:render');
				S.markDirty(true);
			}
		});
	}

	function addIconPicker(bar, currentSrc, onPickUrl, onPickMedia) {
		const wrap = document.createElement('div');
		wrap.className = 'cgt-ms-color-wrap';

		const btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'cgt-ms-tb-btn';
		btn.title = 'Changer l\'icône du bandeau';
		btn.innerHTML = '🖼️ Icône ▾';
		btn.addEventListener('mousedown', (e) => e.preventDefault());

		const pop = document.createElement('div');
		pop.className = 'cgt-ms-icon-pop';
		pop.hidden = true;

		const title = document.createElement('div');
		title.className = 'cgt-ms-icon-pop-title';
		title.textContent = 'Icônes rapides';
		pop.appendChild(title);

		const grid = document.createElement('div');
		grid.className = 'cgt-ms-icon-pop-grid';
		(S.cfg.agendaIcons || []).forEach((ic) => {
			const b = document.createElement('button');
			b.type = 'button';
			b.className = 'cgt-ms-icon-pop-btn' + (currentSrc === ic.url ? ' is-active' : '');
			b.title = ic.label;
			b.innerHTML = `<img src="${S.escapeHtml(ic.url)}" alt="${S.escapeHtml(ic.label)}">`;
			b.addEventListener('mousedown', (e) => e.preventDefault());
			b.addEventListener('click', () => {
				onPickUrl(ic.url, ic.label);
				pop.hidden = true;
			});
			grid.appendChild(b);
		});
		pop.appendChild(grid);

		const browseBtn = document.createElement('button');
		browseBtn.type = 'button';
		browseBtn.className = 'cgt-ms-btn cgt-ms-btn--outline cgt-ms-btn--sm';
		browseBtn.style.width = '100%';
		browseBtn.textContent = '📁 Parcourir la médiathèque…';
		browseBtn.addEventListener('click', () => {
			pop.hidden = true;
			onPickMedia();
		});
		pop.appendChild(browseBtn);

		btn.addEventListener('click', (e) => {
			e.stopPropagation();
			document.querySelectorAll('.cgt-ms-palette-pop, .cgt-ms-icon-pop').forEach((p) => { if (p !== pop) p.hidden = true; });
			pop.hidden = !pop.hidden;
		});

		wrap.appendChild(btn);
		wrap.appendChild(pop);
		bar.appendChild(wrap);
	}

	function triggerBannerIconReplace(blk) {
		S.replaceImageCallback = (item) => {
			blk.data.iconSrc = item.file_url || item.url;
			if (item.alt_text || item.title) blk.data.iconAlt = item.alt_text || item.title;
			S.emit('blocks:render');
			S.emit('selection:change', blk.id);
			S.markDirty(true);
		};
		S.emit('drawer:open', 'media');
		S.toast('Cliquez sur une image dans le tiroir pour changer l\'icône du bandeau');
	}

	function buildContainerToolbar(bar, blk) {
		const d = blk.data || {};
		if (blk.type === 'red_banner') {
			addColorPicker(bar, 'Fond', d.bgColor || '#d20012', (hex) => {
				blk.data.bgColor = hex;
				S.emit('blocks:render');
				S.markDirty(true);
			});
			addBtn(bar, d.layout === '2col' ? '1 col.' : '2 col. + Icône', 'Basculer 1 colonne / 2 colonnes avec icône', () => {
				blk.data.layout = d.layout === '2col' ? '1col' : '2col';
				if (blk.data.layout === '2col' && !blk.data.iconSrc && S.cfg.agendaIcons && S.cfg.agendaIcons[0]) {
					blk.data.iconSrc = S.cfg.agendaIcons[0].url;
				}
				S.emit('blocks:render');
				S.emit('selection:change', blk.id);
				S.markDirty(true);
			});
			if (d.layout === '2col') {
				addIconPicker(
					bar,
					d.iconSrc || '',
					(url, label) => {
						blk.data.iconSrc = url;
						blk.data.iconAlt = label || 'Icône';
						S.emit('blocks:render');
						S.emit('selection:change', blk.id);
						S.markDirty(true);
					},
					() => triggerBannerIconReplace(blk)
				);

				const iwSel = document.createElement('select');
				iwSel.className = 'cgt-ms-tb-select';
				iwSel.title = 'Taille de l\'icône';
				[44, 54, 68, 80].forEach((sz) => {
					const o = document.createElement('option');
					o.value = String(sz);
					o.textContent = 'Icône ' + sz + 'px';
					if (Number(d.iconWidth || 54) === sz) o.selected = true;
					iwSel.appendChild(o);
				});
				iwSel.addEventListener('change', () => {
					blk.data.iconWidth = parseInt(iwSel.value, 10);
					S.emit('blocks:render');
					S.markDirty(true);
				});
				bar.appendChild(iwSel);
			}
		} else if (blk.type === 'callout_box' || blk.type === 'media_card') {
			addColorPicker(bar, 'Fond', d.bgColor || '#ffffff', (hex) => {
				blk.data.bgColor = hex;
				S.emit('blocks:render');
				S.markDirty(true);
			});
			addColorPicker(bar, 'Bordure', d.borderLeftColor || d.borderColor || '#d20012', (hex) => {
				if (blk.type === 'callout_box') blk.data.borderLeftColor = hex;
				else blk.data.borderColor = hex;
				S.emit('blocks:render');
				S.markDirty(true);
			});
			if (blk.type === 'media_card') {
				addBtn(bar, '🖼️ Icône', 'Changer l\'image/icône de cette carte', () => {
					S.replaceImageCallback = (item) => {
						blk.data.imageSrc = item.file_url || item.url;
						S.emit('blocks:render');
						S.markDirty(true);
					};
					S.emit('drawer:open', 'media');
					S.toast('Cliquez sur une image dans le tiroir pour mettre à jour la carte');
				});
			}
		} else if (blk.type === 'two_columns') {
			const rat = document.createElement('select');
			rat.className = 'cgt-ms-tb-select';
			['50-50', '33-67', '67-33'].forEach((r) => {
				const o = document.createElement('option');
				o.value = r;
				o.textContent = 'Colonnes ' + r;
				if ((d.ratio || '50-50') === r) o.selected = true;
				rat.appendChild(o);
			});
			rat.addEventListener('change', () => {
				blk.data.ratio = rat.value;
				S.emit('blocks:render');
				S.markDirty(true);
			});
			bar.appendChild(rat);
		} else if (blk.type === 'footer_ul') {
			addColorPicker(bar, 'Fond', d.bgColor || '#f5f5f5', (hex) => {
				blk.data.bgColor = hex;
				S.emit('blocks:render');
				S.markDirty(true);
			});
			addBtn(bar, '✏️ Coordonnées', 'Modifier adresse, téléphone, e-mail', () => {
				const addr = window.prompt('Adresse :', d.address || '');
				if (addr !== null) blk.data.address = addr;
				const tel = window.prompt('Téléphone :', d.phone || '');
				if (tel !== null) blk.data.phone = tel;
				const mail = window.prompt('E-mail :', d.email || '');
				if (mail !== null) blk.data.email = mail;
				S.emit('blocks:render');
				S.markDirty(true);
			});
		}

		// Espacement bas rapide
		const padSel = document.createElement('select');
		padSel.className = 'cgt-ms-tb-select';
		padSel.title = 'Marge basse du bloc';
		[0, 8, 16, 24, 36].forEach((m) => {
			const o = document.createElement('option');
			o.value = String(m);
			o.textContent = 'Bas ' + m + 'px';
			if (Number((blk.style && blk.style.paddingBottom) !== undefined ? blk.style.paddingBottom : 16) === m) o.selected = true;
			padSel.appendChild(o);
		});
		padSel.addEventListener('change', () => {
			if (!blk.style) blk.style = {};
			blk.style.paddingBottom = parseInt(padSel.value, 10);
			S.emit('blocks:render');
			S.markDirty(true);
		});
		bar.appendChild(padSel);
	}

	function buildTableToolbar(bar, blk) {
		const d = blk.data || {};
		addBtn(bar, '+ Ligne', 'Ajouter une ligne', () => {
			const cols = (d.rows && d.rows[0]) ? d.rows[0].length : 2;
			d.rows.push(Array(cols).fill('Nouvelle cellule'));
			S.emit('blocks:render');
			S.markDirty(true);
		});
		addBtn(bar, '− Ligne', 'Supprimer la dernière ligne', () => {
			if (d.rows.length > 1) {
				d.rows.pop();
				S.emit('blocks:render');
				S.markDirty(true);
			}
		});
		addBtn(bar, '+ Col.', 'Ajouter une colonne', () => {
			d.rows.forEach((r, i) => r.push(i === 0 && d.hasHeader ? 'Colonne' : 'Valeur'));
			S.emit('blocks:render');
			S.markDirty(true);
		});
		addBtn(bar, '− Col.', 'Supprimer la dernière colonne', () => {
			if (d.rows[0] && d.rows[0].length > 1) {
				d.rows.forEach((r) => r.pop());
				S.emit('blocks:render');
				S.markDirty(true);
			}
		});
		addBtn(bar, 'En-tête', 'Activer/désactiver l\'en-tête coloré', () => {
			d.hasHeader = !d.hasHeader;
			S.emit('blocks:render');
			S.emit('selection:change', blk.id);
			S.markDirty(true);
		}, !!d.hasHeader);
		addColorPicker(bar, 'En-tête', d.headerBg || '#d20012', (hex) => {
			d.headerBg = hex;
			S.emit('blocks:render');
			S.markDirty(true);
		});
	}

	function buildButtonGroupToolbar(bar, blk) {
		const d = blk.data || {};
		const first = (d.buttons && d.buttons[0]) || null;

		addBtn(bar, '✏️ Éditer bouton(s)', 'Modifier texte et lien des boutons', () => {
			(d.buttons || []).forEach((b, i) => {
				const lbl = window.prompt(`Texte du bouton #${i + 1} :`, b.label || '');
				if (lbl !== null) b.label = lbl;
				const url = window.prompt(`URL du bouton #${i + 1} :`, b.url || 'https://cgt-fha.fr/');
				if (url !== null) b.url = url;
			});
			S.emit('blocks:render');
			S.markDirty(true);
		});

		addBtn(bar, '+ Bouton', 'Ajouter un bouton côte à côte', () => {
			d.buttons = d.buttons || [];
			d.buttons.push({ label: 'Nouveau bouton', url: 'https://cgt-fha.fr/', bgColor: '#1c1e21', textColor: '#ffffff', borderRadius: 6, fontSize: 14, borderColor: '' });
			S.emit('blocks:render');
			S.markDirty(true);
		});

		if ((d.buttons || []).length > 1) {
			addBtn(bar, '− Dernier', 'Supprimer le dernier bouton', () => {
				d.buttons.pop();
				S.emit('blocks:render');
				S.markDirty(true);
			});
		}

		addSep(bar);
		if (first) {
			addColorPicker(bar, 'Couleur', first.bgColor || '#d20012', (hex) => {
				first.bgColor = hex;
				S.emit('blocks:render');
				S.markDirty(true);
			});
		}
		addBtn(bar, 'Gauche', 'Aligner à gauche', () => setAlign(blk, 'left'), d.align === 'left');
		addBtn(bar, 'Centré', 'Centrer', () => setAlign(blk, 'center'), d.align === 'center');
		addBtn(bar, 'Droite', 'Aligner à droite', () => setAlign(blk, 'right'), d.align === 'right');
		addBtn(bar, 'Pleine largeur', 'Bouton pleine largeur', () => {
			d.fullWidth = !d.fullWidth;
			S.emit('blocks:render');
			S.emit('selection:change', blk.id);
			S.markDirty(true);
		}, !!d.fullWidth);
	}

	function buildDividerToolbar(bar, blk) {
		const d = blk.data || {};
		addColorPicker(bar, 'Couleur', d.color || '#d1d5db', (hex) => {
			d.color = hex;
			S.emit('blocks:render');
			S.markDirty(true);
		});
		const stSel = document.createElement('select');
		stSel.className = 'cgt-ms-tb-select';
		[['solid', 'Continu'], ['dashed', 'Tirets'], ['dotted', 'Pointillés']].forEach(([v, l]) => {
			const o = document.createElement('option');
			o.value = v;
			o.textContent = l;
			if ((d.style || 'solid') === v) o.selected = true;
			stSel.appendChild(o);
		});
		stSel.addEventListener('change', () => {
			d.style = stSel.value;
			S.emit('blocks:render');
			S.markDirty(true);
		});
		bar.appendChild(stSel);

		const hSel = document.createElement('select');
		hSel.className = 'cgt-ms-tb-select';
		[1, 2, 3, 4, 6].forEach((h) => {
			const o = document.createElement('option');
			o.value = String(h);
			o.textContent = h + 'px';
			if (Number(d.height || 2) === h) o.selected = true;
			hSel.appendChild(o);
		});
		hSel.addEventListener('change', () => {
			d.height = parseInt(hSel.value, 10);
			S.emit('blocks:render');
			S.markDirty(true);
		});
		bar.appendChild(hSel);
	}

	function buildSpacerToolbar(bar, blk) {
		const d = blk.data || {};
		const num = document.createElement('div');
		num.className = 'cgt-ms-tb-num';
		num.innerHTML = `<button type="button">−</button><input type="number" min="8" max="80" value="${d.height || 24}"><button type="button">+</button>`;
		const inp = num.querySelector('input');
		const setH = (v) => {
			const n = Math.max(8, Math.min(80, parseInt(v, 10) || 24));
			inp.value = n;
			d.height = n;
			S.emit('blocks:render');
			S.markDirty(true);
		};
		num.children[0].addEventListener('click', () => setH((parseInt(inp.value, 10) || 24) - 4));
		num.children[2].addEventListener('click', () => setH((parseInt(inp.value, 10) || 24) + 4));
		inp.addEventListener('change', () => setH(inp.value));
		bar.appendChild(num);
	}

	// =========================================================================
	// MODALE LIEN (Ctrl+K)
	// =========================================================================

	function openLinkModal() {
		const modal = document.getElementById('cgt-ms-link-modal');
		const urlIn = document.getElementById('cgt-ms-link-url');
		if (!modal || !urlIn) return;

		const blk = S.selectedBlockId ? S.getBlock(S.selectedBlockId) : null;
		const sel = window.getSelection();
		savedSelectionRange = (sel && sel.rangeCount > 0 && S.activeEditableEl && S.activeEditableEl.contains(sel.anchorNode))
			? sel.getRangeAt(0).cloneRange()
			: null;

		if (blk && (blk.type === 'image' || blk.type === 'banner_image')) {
			urlIn.value = blk.data.linkUrl || '';
		} else {
			urlIn.value = 'https://';
		}

		modal.hidden = false;
		setTimeout(() => urlIn.focus(), 20);
	}

	function bindLinkModal() {
		const applyBtn = document.getElementById('cgt-ms-link-apply');
		const removeBtn = document.getElementById('cgt-ms-link-remove');
		const urlIn = document.getElementById('cgt-ms-link-url');
		const modal = document.getElementById('cgt-ms-link-modal');
		if (!applyBtn || !modal) return;

		applyBtn.addEventListener('click', () => {
			const url = (urlIn.value || '').trim();
			const blk = S.selectedBlockId ? S.getBlock(S.selectedBlockId) : null;
			if (blk && (blk.type === 'image' || blk.type === 'banner_image')) {
				blk.data.linkUrl = url;
				S.emit('blocks:render');
				S.markDirty(true);
			} else if (savedSelectionRange && url) {
				const sel = window.getSelection();
				sel.removeAllRanges();
				sel.addRange(savedSelectionRange);
				execFmt('createLink', url);
			}
			modal.hidden = true;
		});

		removeBtn.addEventListener('click', () => {
			const blk = S.selectedBlockId ? S.getBlock(S.selectedBlockId) : null;
			if (blk && (blk.type === 'image' || blk.type === 'banner_image')) {
				blk.data.linkUrl = '';
				S.emit('blocks:render');
				S.markDirty(true);
			} else if (savedSelectionRange) {
				const sel = window.getSelection();
				sel.removeAllRanges();
				sel.addRange(savedSelectionRange);
				execFmt('unlink');
			}
			modal.hidden = true;
		});
	}

	// =========================================================================
	// MENU CONTEXTUEL CLIC DROIT COMPLET (STYLE CANVA)
	// =========================================================================

	function openContextMenu(payload) {
		const menu = document.getElementById('cgt-ms-context-menu');
		if (!menu) return;
		const blk = S.getBlock(payload.blockId);
		if (!blk) return;

		const isImg = blk.type === 'image' || blk.type === 'banner_image';
		menu.innerHTML = '';

		const items = [
			{ label: '📋 Copier le bloc', kbd: 'Ctrl+C', fn: () => { S.copiedBlock = S.deepClone(blk); S.toast('Bloc copié'); } },
			{ label: '📥 Coller en dessous', kbd: 'Ctrl+V', fn: () => { if (S.copiedBlock) S.insertBlocks([S.copiedBlock], blk.id); else S.toast('Aucun bloc copié'); } },
			{ label: '⧉ Dupliquer', kbd: 'Ctrl+D', fn: () => S.duplicateBlock(blk.id) },
			{ divider: true },
			{ label: '↑ Monter', kbd: 'Alt+↑', fn: () => S.moveBlock(blk.id, -1) },
			{ label: '↓ Descendre', kbd: 'Alt+↓', fn: () => S.moveBlock(blk.id, 1) }
		];

		if (isImg) {
			items.push({ divider: true });
			items.push({ label: '↔ Pleine largeur (552px)', kbd: '', fn: () => { blk.data.width = 552; S.emit('blocks:render'); S.markDirty(true); } });
			items.push({ label: '🔗 Lien', kbd: 'Ctrl+K', fn: () => openLinkModal() });
			items.push({ label: '♿ Texte alternatif', kbd: '', fn: () => {
				const alt = window.prompt('Texte alternatif (alt) :', blk.data.alt || '');
				if (alt !== null) { blk.data.alt = alt; S.emit('blocks:render'); S.markDirty(true); }
			} });
		} else {
			items.push({ divider: true });
			if (blk.type === 'red_banner' && blk.data && blk.data.layout === '2col') {
				items.push({ label: '🖼️ Changer l\'icône', kbd: '', fn: () => triggerBannerIconReplace(blk) });
			} else if (blk.type === 'media_card') {
				items.push({ label: '🖼️ Changer l\'image / icône', kbd: '', fn: () => {
					S.replaceImageCallback = (item) => {
						blk.data.imageSrc = item.file_url || item.url;
						S.emit('blocks:render');
						S.markDirty(true);
					};
					S.emit('drawer:open', 'media');
					S.toast('Cliquez sur une image dans le tiroir pour mettre à jour la carte');
				} });
			}
			items.push({ label: '🔗 Lien', kbd: 'Ctrl+K', fn: () => openLinkModal() });
		}

		items.push({ divider: true });
		items.push({ label: '⭐ Enregistrer dans Mes Favoris', kbd: '', fn: () => saveBlockToFavorites(blk) });
		items.push({ label: '🗑️ Supprimer', kbd: 'Delete', danger: true, fn: () => S.deleteBlock(blk.id) });

		items.forEach((it) => {
			if (it.divider) {
				const d = document.createElement('div');
				d.className = 'cgt-ms-ctx-divider';
				menu.appendChild(d);
				return;
			}
			const b = document.createElement('button');
			b.type = 'button';
			b.className = 'cgt-ms-ctx-item' + (it.danger ? ' cgt-ms-ctx-item--danger' : '');
			b.innerHTML = `<span>${it.label}</span><span class="cgt-ms-ctx-kbd">${it.kbd}</span>`;
			b.addEventListener('click', () => {
				menu.hidden = true;
				it.fn();
			});
			menu.appendChild(b);
		});

		menu.hidden = false;
		const left = Math.min(window.innerWidth - 250, Math.max(8, payload.x));
		const top = Math.min(window.innerHeight - 320, Math.max(8, payload.y));
		menu.style.left = left + 'px';
		menu.style.top = top + 'px';
	}

	async function saveBlockToFavorites(blk) {
		const title = window.prompt('Nom de ce bloc dans Mes Favoris :', 'Mon bloc favori');
		if (!title || !title.trim()) return;
		try {
			await S.api('/saved-blocks', {
				method: 'POST',
				body: { title: title.trim(), category: 'general', block: blk }
			});
			S.toast('Bloc ajouté à Mes Favoris !');
			S.emit('favorites:refresh');
		} catch (e) {
			S.toast('Erreur : ' + e.message);
		}
	}

	function closeOverlays() {
		const ctx = document.getElementById('cgt-ms-context-menu');
		if (ctx) ctx.hidden = true;
		document.querySelectorAll('.cgt-ms-palette-pop, .cgt-ms-icon-pop').forEach((p) => { p.hidden = true; });
	}

	document.addEventListener('click', (e) => {
		if (!e.target.closest('.cgt-ms-context-menu')) {
			const ctx = document.getElementById('cgt-ms-context-menu');
			if (ctx) ctx.hidden = true;
		}
		if (!e.target.closest('.cgt-ms-color-wrap')) {
			document.querySelectorAll('.cgt-ms-palette-pop, .cgt-ms-icon-pop').forEach((p) => { p.hidden = true; });
		}
	});

	S.on('studio:ready', bindLinkModal);
	S.on('selection:change', renderToolbar);
	S.on('contextmenu:open', openContextMenu);
	S.on('modal:link', openLinkModal);
	S.on('overlays:close', closeOverlays);
})();
