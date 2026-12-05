/**
 * CGT Studio Mail — Canevas central WYSIWYG (12 blocs déverrouillés, édition inline,
 * nettoyage collage intelligent, pilule ⋮⋮ + avec SortableJS, menu rapide /).
 */
(function () {
	'use strict';

	const S = window.CgtMailStudio;
	if (!S) return;

	let sortableInstance = null;
	let slashTargetBlockId = null;
	let slashActiveIndex = 0;

	const SLASH_ACTIONS = [
		{ key: 'red_banner', icon: '🟥', label: 'Bandeau Rouge CGT', kbd: 'En-tête' },
		{ key: 'red_banner_2col', icon: '📢', label: 'Bandeau Rouge + Icône (2 col.)', kbd: 'Appel' },
		{ key: 'heading_h1', icon: 'H1', label: 'Grand Titre H1', kbd: 'Titre' },
		{ key: 'heading_h2', icon: 'H2', label: 'Sous-titre H2', kbd: 'Section' },
		{ key: 'text', icon: 'T', label: 'Corps de texte', kbd: 'Paragraphe' },
		{ key: 'image', icon: '🖼️', label: 'Image / Affiche', kbd: 'Média' },
		{ key: 'callout_box', icon: '📌', label: 'Encart mis en valeur', kbd: 'RDV / Info' },
		{ key: 'media_card', icon: '🗓️', label: 'Carte Média (Agenda / Actu)', kbd: '2 col.' },
		{ key: 'pill_badge', icon: '🏷️', label: 'Pastille Date CE', kbd: 'Convocation' },
		{ key: 'two_columns', icon: '▥', label: '2 Colonnes', kbd: '50/50' },
		{ key: 'table', icon: '▦', label: 'Tableau de données', kbd: 'Grille' },
		{ key: 'button_group', icon: '🔘', label: 'Bouton CTA', kbd: 'Action' },
		{ key: 'divider', icon: '━', label: 'Séparateur horizontal', kbd: 'Ligne' },
		{ key: 'spacer', icon: '↕', label: 'Espacement vertical', kbd: 'Espace' },
		{ key: 'signature', icon: '✍️', label: 'Signature Secrétaire Général', kbd: 'UL CGT' },
		{ key: 'footer_ul', icon: '🏛️', label: 'Pied de page UL (Espace Sabart)', kbd: 'UL CGT' },
		{ key: 'drawer:calendar', icon: '📅', label: 'Importer un événement Calendrier…', kbd: 'Pont' },
		{ key: 'drawer:posts', icon: '📰', label: 'Importer un article cgt-fha.fr…', kbd: 'Pont' },
		{ key: 'drawer:sondages', icon: '📊', label: 'Importer un sondage / inscription…', kbd: 'Pont' }
	];

	function renderCanvas() {
		const container = document.getElementById('cgt-ms-blocks-list');
		if (!container) return;

		container.innerHTML = '';
		const blocks = S.doc.blocks || [];

		blocks.forEach((block, index) => {
			const wrap = document.createElement('div');
			wrap.className = 'cgt-ms-block' + (block.id === S.selectedBlockId ? ' is-selected' : '');
			wrap.dataset.blockId = block.id;
			wrap.dataset.blockType = block.type;

			const st = block.style || {};
			const pt = st.paddingTop !== undefined ? st.paddingTop : (index === 0 ? 24 : 0);
			const pr = st.paddingRight !== undefined ? st.paddingRight : (block.type === 'footer_ul' ? 0 : 24);
			const pb = (st.paddingBottom !== undefined ? st.paddingBottom : 16) + (st.marginBottom || 0);
			const pl = st.paddingLeft !== undefined ? st.paddingLeft : (block.type === 'footer_ul' ? 0 : 24);

			// Pilule latérale ⋮⋮ +
			const pill = document.createElement('div');
			pill.className = 'cgt-ms-gutter-pill';
			pill.innerHTML =
				'<button type="button" class="cgt-mail-drag-handle" title="Glisser pour déplacer">⋮⋮</button>' +
				'<button type="button" class="cgt-ms-gutter-add" title="Ajouter un bloc en dessous (+)">+</button>';
			pill.querySelector('.cgt-ms-gutter-add').addEventListener('click', (e) => {
				e.stopPropagation();
				const rect = e.currentTarget.getBoundingClientRect();
				openSlashMenu(block.id, rect.right + 10, rect.top);
			});
			wrap.appendChild(pill);

			const inner = document.createElement('div');
			inner.className = 'cgt-ms-block-inner';
			inner.style.padding = `${pt}px ${pr}px ${pb}px ${pl}px`;
			if (st.bgColor) inner.style.backgroundColor = st.bgColor;

			inner.appendChild(renderBlockContent(block));
			wrap.appendChild(inner);

			wrap.addEventListener('mousedown', () => {
				if (S.selectedBlockId !== block.id) {
					S.selectBlock(block.id);
				}
			});

			wrap.addEventListener('contextmenu', (e) => {
				e.preventDefault();
				S.selectBlock(block.id);
				S.emit('contextmenu:open', { blockId: block.id, x: e.clientX, y: e.clientY });
			});

			container.appendChild(wrap);
		});

		initSortable(container);
	}

	function renderBlockContent(block) {
		const d = block.data || {};
		const el = document.createElement('div');

		switch (block.type) {
			case 'image':
			case 'banner_image': {
				const align = d.align || 'center';
				el.style.textAlign = align;
				if (!d.src) {
					el.innerHTML = '<div style="padding:28px;background:#f8fafc;border:2px dashed #cbd5e1;border-radius:8px;color:#64748b;font-size:13px;cursor:pointer;">Cliquez sur « Remplacer » ou choisissez une image dans le tiroir Images</div>';
				} else {
					const img = document.createElement('img');
					img.src = d.src;
					img.alt = d.alt || '';
					img.style.width = (d.width || 552) + 'px';
					img.style.maxWidth = '100%';
					img.style.height = 'auto';
					img.style.display = 'inline-block';
					img.style.borderRadius = (d.borderRadius || 0) + 'px';
					if (d.borderWidth > 0) {
						img.style.border = `${d.borderWidth}px solid ${d.borderColor || '#e2e8f0'}`;
					}
					el.appendChild(img);
					if (d.caption) {
						const cap = document.createElement('div');
						cap.style.cssText = 'font-size:13px;color:#555555;margin-top:6px;';
						cap.textContent = d.caption;
						el.appendChild(cap);
					}
				}
				break;
			}

			case 'red_banner': {
				const box = document.createElement('div');
				box.style.backgroundColor = d.bgColor || '#d20012';
				box.style.color = d.textColor || '#ffffff';
				box.style.border = (d.borderWidth > 0) ? `${d.borderWidth}px solid ${d.borderColor || '#dbdbdb'}` : 'none';
				box.style.padding = '12px 16px';
				box.style.display = 'flex';
				box.style.alignItems = 'center';
				box.style.gap = '14px';

				if (d.layout === '2col' && d.iconSrc) {
					const img = document.createElement('img');
					img.className = 'cgt-ms-clickable-icon';
					img.src = d.iconSrc;
					img.alt = d.iconAlt || '';
					img.title = 'Cliquer pour changer l\'icône';
					img.style.width = (d.iconWidth || 56) + 'px';
					img.style.height = 'auto';
					img.style.flex = '0 0 auto';
					img.addEventListener('click', (e) => {
						e.stopPropagation();
						S.selectBlock(block.id);
						S.replaceImageCallback = (item) => {
							block.data.iconSrc = item.file_url || item.url;
							if (item.alt_text || item.title) block.data.iconAlt = item.alt_text || item.title;
							S.emit('blocks:render');
							S.emit('selection:change', block.id);
							S.markDirty(true);
						};
						S.emit('drawer:open', 'media');
						S.toast('Cliquez sur une image dans le tiroir pour remplacer l\'icône');
					});
					box.appendChild(img);
				}

				const ed = makeEditable(d.titleHtml || '', (val) => {
					block.data.titleHtml = val;
					S.markDirty(false);
				}, block.id);
				ed.style.flex = '1';
				ed.style.fontFamily = 'Arial, Helvetica, sans-serif';
				ed.style.fontSize = (d.fontSize || 22) + 'px';
				ed.style.fontWeight = '700';
				ed.style.lineHeight = '1.35';
				ed.style.textAlign = d.align || 'center';
				ed.style.color = d.textColor || '#ffffff';
				box.appendChild(ed);
				el.appendChild(box);
				break;
			}

			case 'text': {
				const ed = makeEditable(d.html || '', (val) => {
					block.data.html = val;
					S.markDirty(false);
				}, block.id, true);
				ed.style.fontFamily = d.fontFamily || 'Arial, Helvetica, sans-serif';
				ed.style.fontSize = (d.fontSize || 16) + 'px';
				ed.style.lineHeight = String(d.lineHeight || 1.4);
				ed.style.color = d.color || '#000000';
				ed.style.textAlign = d.align || 'left';
				el.appendChild(ed);
				break;
			}

			case 'pill_badge': {
				const wrap = document.createElement('div');
				wrap.style.textAlign = d.align || 'center';
				wrap.style.fontFamily = 'Arial, Helvetica, sans-serif';

				const introEd = makeEditable(d.introHtml || '', (v) => { block.data.introHtml = v; S.markDirty(false); }, block.id);
				introEd.style.cssText = 'font-size:16px;margin-bottom:12px;';
				wrap.appendChild(introEd);

				const pill = makeEditable(d.pillText || '', (v) => { block.data.pillText = stripTags(v); S.markDirty(false); }, block.id);
				pill.style.cssText = `display:inline-block;background:${d.pillBg || '#e6e6e6'};color:${d.pillColor || '#000000'};font-size:${d.pillFontSize || 30}px;font-weight:700;padding:6px 22px;border-radius:999px;margin-bottom:12px;`;
				wrap.appendChild(pill);

				const sub1 = makeEditable(d.subline1Html || '', (v) => { block.data.subline1Html = v; S.markDirty(false); }, block.id);
				sub1.style.cssText = `font-size:${d.subline1Size || 26}px;font-weight:700;margin-bottom:6px;`;
				wrap.appendChild(sub1);

				const conn = makeEditable(d.connectorText || '', (v) => { block.data.connectorText = stripTags(v); S.markDirty(false); }, block.id);
				conn.style.cssText = 'font-size:16px;margin-bottom:6px;';
				wrap.appendChild(conn);

				const sub2 = makeEditable(d.subline2Html || '', (v) => { block.data.subline2Html = v; S.markDirty(false); }, block.id);
				sub2.style.cssText = `font-size:${d.subline2Size || 30}px;`;
				wrap.appendChild(sub2);

				el.appendChild(wrap);
				break;
			}

			case 'callout_box': {
				const box = document.createElement('div');
				box.style.backgroundColor = d.bgColor || '#fff5f5';
				box.style.border = `${d.borderWidth || 1}px solid ${d.borderColor || '#e2e8f0'}`;
				if ((d.borderLeftWidth || 0) > 0) {
					box.style.borderLeft = `${d.borderLeftWidth}px solid ${d.borderLeftColor || '#d20012'}`;
				}
				box.style.borderRadius = (d.borderRadius || 8) + 'px';
				box.style.padding = (d.padding || 16) + 'px';
				box.style.fontFamily = 'Arial, Helvetica, sans-serif';

				if (d.badgeText) {
					const bdg = document.createElement('span');
					bdg.textContent = d.badgeText;
					bdg.style.cssText = `display:inline-block;background:${d.badgeBg || '#d20012'};color:${d.badgeColor || '#ffffff'};font-size:11px;font-weight:700;padding:3px 9px;border-radius:4px;text-transform:uppercase;margin-bottom:8px;`;
					box.appendChild(bdg);
				}

				if (d.titleHtml !== undefined) {
					const tEd = makeEditable(d.titleHtml || '', (v) => { block.data.titleHtml = v; S.markDirty(false); }, block.id);
					tEd.style.cssText = 'font-size:18px;font-weight:700;color:#1c1e21;margin-bottom:8px;';
					box.appendChild(tEd);
				}

				const bEd = makeEditable(d.bodyHtml || '', (v) => { block.data.bodyHtml = v; S.markDirty(false); }, block.id, true);
				bEd.style.cssText = 'font-size:15px;line-height:1.45;color:#1c1e21;';
				box.appendChild(bEd);
				el.appendChild(box);
				break;
			}

			case 'media_card': {
				const card = document.createElement('div');
				card.style.backgroundColor = d.bgColor || '#ffffff';
				card.style.border = `${d.borderWidth || 2}px solid ${d.borderColor || '#ff66c4'}`;
				card.style.borderRadius = (d.borderRadius || 10) + 'px';
				card.style.padding = (d.padding || 10) + 'px';
				card.style.display = 'flex';
				card.style.alignItems = (d.imageWidth || 45) <= 64 ? 'center' : 'flex-start';
				card.style.gap = '12px';
				card.style.fontFamily = 'Arial, Helvetica, sans-serif';

				if (d.imageSrc) {
					const img = document.createElement('img');
					img.className = 'cgt-ms-clickable-icon';
					img.src = d.imageSrc;
					img.alt = d.imageAlt || '';
					img.title = 'Cliquer pour changer l\'image / icône';
					img.style.width = (d.imageWidth || 45) + 'px';
					img.style.height = 'auto';
					img.style.flex = '0 0 auto';
					img.style.borderRadius = (d.imageRadius || 4) + 'px';
					img.addEventListener('click', (e) => {
						e.stopPropagation();
						S.selectBlock(block.id);
						S.replaceImageCallback = (item) => {
							block.data.imageSrc = item.file_url || item.url;
							if (item.alt_text || item.title) block.data.imageAlt = item.alt_text || item.title;
							S.emit('blocks:render');
							S.emit('selection:change', block.id);
							S.markDirty(true);
						};
						S.emit('drawer:open', 'media');
						S.toast('Cliquez sur une image dans le tiroir pour remplacer celle de la carte');
					});
					card.appendChild(img);
				}

				const right = document.createElement('div');
				right.style.flex = '1';
				right.style.minWidth = '0';

				const cEd = makeEditable(d.contentHtml || '', (v) => { block.data.contentHtml = v; S.markDirty(false); }, block.id, true);
				cEd.style.cssText = 'font-size:15px;line-height:1.4;color:#000000;';
				right.appendChild(cEd);

				if (d.buttonText && d.buttonUrl) {
					const btn = document.createElement('span');
					btn.textContent = d.buttonText;
					btn.style.cssText = `display:inline-block;margin-top:10px;background:${d.buttonBg || '#d20012'};color:${d.buttonColor || '#ffffff'};font-size:13px;font-weight:700;padding:8px 15px;border-radius:6px;`;
					right.appendChild(btn);
				}

				card.appendChild(right);
				el.appendChild(card);
				break;
			}

			case 'two_columns': {
				const grid = document.createElement('div');
				const ratio = d.ratio || '50-50';
				grid.style.display = 'grid';
				grid.style.gridTemplateColumns = ratio === '33-67' ? '1fr 2fr' : (ratio === '67-33' ? '2fr 1fr' : '1fr 1fr');
				grid.style.gap = (d.gap || 16) + 'px';
				grid.style.alignItems = d.valign === 'middle' ? 'center' : 'start';
				if (d.bgColor) grid.style.backgroundColor = d.bgColor;

				const lEd = makeEditable(d.leftHtml || '', (v) => { block.data.leftHtml = v; S.markDirty(false); }, block.id, true);
				lEd.style.cssText = 'font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.4;border:1px dashed #e2e8f0;padding:8px;border-radius:6px;';
				const rEd = makeEditable(d.rightHtml || '', (v) => { block.data.rightHtml = v; S.markDirty(false); }, block.id, true);
				rEd.style.cssText = 'font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.4;border:1px dashed #e2e8f0;padding:8px;border-radius:6px;';

				grid.appendChild(lEd);
				grid.appendChild(rEd);
				el.appendChild(grid);
				break;
			}

			case 'table': {
				const tbl = document.createElement('table');
				tbl.style.cssText = `width:100%;border-collapse:collapse;font-family:Arial,Helvetica,sans-serif;font-size:14px;border:1px solid ${d.borderColor || '#d1d5db'};`;
				const rows = Array.isArray(d.rows) ? d.rows : [];
				rows.forEach((row, rIdx) => {
					const tr = document.createElement('tr');
					const isHead = !!d.hasHeader && rIdx === 0;
					(row || []).forEach((cellVal, cIdx) => {
						const cell = document.createElement(isHead ? 'th' : 'td');
						cell.style.border = `1px solid ${d.borderColor || '#d1d5db'}`;
						cell.style.padding = '8px 10px';
						cell.style.textAlign = 'left';
						cell.style.backgroundColor = isHead ? (d.headerBg || '#d20012') : (rIdx % 2 === 0 ? (d.stripedBg || '#f8fafc') : '#ffffff');
						cell.style.color = isHead ? (d.headerColor || '#ffffff') : '#000000';
						const cEd = makeEditable(cellVal || '', (v) => {
							block.data.rows[rIdx][cIdx] = v;
							S.markDirty(false);
						}, block.id);
						cell.appendChild(cEd);
						tr.appendChild(cell);
					});
					tbl.appendChild(tr);
				});
				el.appendChild(tbl);
				break;
			}

			case 'button_group': {
				const row = document.createElement('div');
				const align = d.align || 'center';
				row.style.display = 'flex';
				row.style.flexWrap = 'wrap';
				row.style.gap = (d.gap || 10) + 'px';
				row.style.justifyContent = align === 'left' ? 'flex-start' : (align === 'right' ? 'flex-end' : 'center');

				(d.buttons || []).forEach((btn) => {
					const a = document.createElement('span');
					a.textContent = btn.label || 'Bouton';
					a.style.cssText = `display:inline-block;padding:11px 22px;background:${btn.bgColor || '#d20012'};color:${btn.textColor || '#ffffff'};border-radius:${btn.borderRadius !== undefined ? btn.borderRadius : 6}px;font-family:Arial,Helvetica,sans-serif;font-size:${btn.fontSize || 15}px;font-weight:700;text-align:center;`;
					if (d.fullWidth && (d.buttons || []).length === 1) {
						a.style.width = '100%';
					}
					row.appendChild(a);
				});
				el.appendChild(row);
				break;
			}

			case 'divider': {
				const hr = document.createElement('div');
				hr.style.cssText = `margin:8px auto;width:${d.widthPercent || 100}%;border-top:${d.height || 2}px ${d.style || 'solid'} ${d.color || '#d1d5db'};`;
				el.appendChild(hr);
				break;
			}

			case 'spacer': {
				const sp = document.createElement('div');
				sp.style.cssText = `height:${d.height || 20}px;background:repeating-linear-gradient(45deg,rgba(148,163,184,0.08),rgba(148,163,184,0.08) 6px,transparent 6px,transparent 12px);border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:11px;color:#94a3b8;`;
				sp.textContent = `Espace ${d.height || 20}px`;
				el.appendChild(sp);
				break;
			}

			case 'footer_ul': {
				const f = document.createElement('div');
				f.style.cssText = `background:${d.bgColor || '#f5f5f5'};padding:18px 24px;display:flex;justify-content:space-between;align-items:center;gap:16px;font-family:Arial,Helvetica,sans-serif;`;
				const left = document.createElement('div');
				left.style.flex = '1';
				if (d.logoSrc) {
					const img = document.createElement('img');
					img.src = d.logoSrc;
					img.alt = d.logoAlt || 'UL CGT';
					img.style.cssText = `display:block;width:${d.logoWidth || 297}px;max-width:100%;height:auto;margin-bottom:12px;`;
					left.appendChild(img);
				}
				const info = document.createElement('div');
				info.style.cssText = 'font-size:14px;line-height:1.75;color:#000000;';
				info.innerHTML =
					S.escapeHtml(d.address || '') + '<br>' +
					S.escapeHtml(d.phone || '') + '<br>' +
					S.escapeHtml(d.email || '') + '<br>' +
					(d.websiteUrl ? `<span style="color:#1a62ff;text-decoration:underline;">${S.escapeHtml(d.websiteLabel || d.websiteUrl)}</span>` : '') +
					(d.websiteUrl && d.facebookUrl ? ' · ' : '') +
					(d.facebookUrl ? `<span style="color:#1a62ff;text-decoration:underline;">${S.escapeHtml(d.facebookLabel || 'Facebook')}</span>` : '');
				left.appendChild(info);
				f.appendChild(left);

				if (d.rightImageSrc) {
					const rImg = document.createElement('img');
					rImg.src = d.rightImageSrc;
					rImg.alt = d.rightImageAlt || '';
					rImg.style.cssText = `width:${d.rightImageWidth || 180}px;max-width:36%;height:auto;display:block;`;
					f.appendChild(rImg);
				}
				el.appendChild(f);
				break;
			}
		}

		return el;
	}

	function makeEditable(initialHtml, onChange, blockId, enableSlash = false) {
		const div = document.createElement('div');
		div.className = 'cgt-ms-editable';
		div.contentEditable = 'true';
		div.innerHTML = initialHtml;

		div.addEventListener('focus', () => {
			S.activeEditableEl = div;
			if (S.selectedBlockId !== blockId) {
				S.selectBlock(blockId);
			}
		});

		div.addEventListener('input', () => {
			onChange(div.innerHTML);
			if (enableSlash) {
				const txt = (div.textContent || '').trim();
				if (txt === '/') {
					const rect = div.getBoundingClientRect();
					openSlashMenu(blockId, rect.left + 12, rect.bottom + 4, div);
				}
			}
		});

		div.addEventListener('blur', () => {
			S.pushHistory();
		});

		// Nettoyage intelligent du collage (Word / LibreOffice / anciens mails)
		div.addEventListener('paste', (e) => {
			e.preventDefault();
			const cd = e.clipboardData || window.clipboardData;
			const htmlData = cd.getData('text/html');
			const plainData = cd.getData('text/plain');
			let clean = '';
			if (htmlData) {
				clean = cleanPastedHtml(htmlData);
			} else {
				clean = S.escapeHtml(plainData).replace(/\r?\n/g, '<br>');
			}
			document.execCommand('insertHTML', false, clean);
			onChange(div.innerHTML);
		});

		return div;
	}

	function cleanPastedHtml(raw) {
		const tmp = document.createElement('div');
		tmp.innerHTML = raw
			.replace(/<!--[\s\S]*?-->/g, '')
			.replace(/<style[\s\S]*?<\/style>/gi, '')
			.replace(/<script[\s\S]*?<\/script>/gi, '')
			.replace(/<meta[^>]*>/gi, '')
			.replace(/<link[^>]*>/gi, '');

		const allowed = new Set(['P', 'BR', 'STRONG', 'B', 'EM', 'I', 'U', 'S', 'UL', 'OL', 'LI', 'A', 'H1', 'H2', 'H3']);
		function walk(node) {
			if (node.nodeType === 3) {
				return S.escapeHtml(node.nodeValue || '');
			}
			if (node.nodeType !== 1) return '';
			const tag = node.tagName.toUpperCase();
			let inner = '';
			node.childNodes.forEach((c) => { inner += walk(c); });
			if (tag === 'BR') return '<br>';
			if (tag === 'DIV') return inner ? `<p>${inner}</p>` : '';
			if (tag === 'FONT' || tag === 'SPAN') return inner;
			if (!allowed.has(tag)) return inner;
			if (tag === 'A') {
				const href = node.getAttribute('href') || '';
				if (/^(https?:\/\/|mailto:|tel:)/i.test(href)) {
					return `<a href="${S.escapeHtml(href)}">${inner}</a>`;
				}
				return inner;
			}
			const lower = tag.toLowerCase();
			return `<${lower}>${inner}</${lower}>`;
		}
		return walk(tmp);
	}

	function stripTags(html) {
		const d = document.createElement('div');
		d.innerHTML = html;
		return (d.textContent || '').trim();
	}

	function initSortable(container) {
		if (sortableInstance) {
			sortableInstance.destroy();
			sortableInstance = null;
		}
		if (typeof window.Sortable !== 'function') return;

		sortableInstance = window.Sortable.create(container, {
			handle: '.cgt-mail-drag-handle',
			animation: 150,
			ghostClass: 'sortable-ghost',
			onEnd(evt) {
				if (evt.oldIndex === evt.newIndex) return;
				const moved = S.doc.blocks.splice(evt.oldIndex, 1)[0];
				S.doc.blocks.splice(evt.newIndex, 0, moved);
				S.markDirty(true);
				renderCanvas();
			}
		});
	}

	// =========================================================================
	// MENU RAPIDE `/` / `+`
	// =========================================================================

	let slashSourceEditable = null;

	function openSlashMenu(afterBlockId, x, y, sourceEditable = null) {
		slashTargetBlockId = afterBlockId;
		slashSourceEditable = sourceEditable;
		slashActiveIndex = 0;

		const menu = document.getElementById('cgt-ms-slash-menu');
		const input = document.getElementById('cgt-ms-slash-input');
		if (!menu || !input) return;

		menu.hidden = false;
		const left = Math.min(window.innerWidth - 320, Math.max(80, x));
		const top = Math.min(window.innerHeight - 360, Math.max(64, y));
		menu.style.left = left + 'px';
		menu.style.top = top + 'px';

		input.value = '';
		renderSlashList('');
		setTimeout(() => input.focus(), 10);
	}

	function closeSlashMenu() {
		const menu = document.getElementById('cgt-ms-slash-menu');
		if (menu) menu.hidden = true;
		slashSourceEditable = null;
	}

	function renderSlashList(query) {
		const listEl = document.getElementById('cgt-ms-slash-list');
		if (!listEl) return;
		const q = (query || '').trim().toLowerCase();
		const filtered = SLASH_ACTIONS.filter((a) => !q || a.label.toLowerCase().includes(q) || a.kbd.toLowerCase().includes(q));
		if (slashActiveIndex >= filtered.length) slashActiveIndex = 0;

		listEl.innerHTML = '';
		filtered.forEach((action, idx) => {
			const btn = document.createElement('button');
			btn.type = 'button';
			btn.className = 'cgt-ms-slash-item' + (idx === slashActiveIndex ? ' is-active' : '');
			btn.innerHTML =
				`<span class="cgt-ms-slash-item__left"><span>${action.icon}</span><span>${S.escapeHtml(action.label)}</span></span>` +
				`<span class="cgt-ms-slash-item__kbd">${S.escapeHtml(action.kbd)}</span>`;
			btn.addEventListener('click', () => executeSlashAction(action));
			listEl.appendChild(btn);
		});

		listEl._filtered = filtered;
	}

	function executeSlashAction(action) {
		if (slashSourceEditable && (slashSourceEditable.textContent || '').trim() === '/') {
			slashSourceEditable.innerHTML = '';
			const b = S.getBlock(slashTargetBlockId);
			if (b && b.type === 'text') b.data.html = '';
		}
		closeSlashMenu();

		if (action.key.startsWith('drawer:')) {
			const tab = action.key.split(':')[1];
			S.emit('drawer:open', tab);
			return;
		}
		const newBlk = S.createDefaultBlock(action.key);
		S.insertBlocks([newBlk], slashTargetBlockId);
	}

	function bindCanvasEvents() {
		const addBottom = document.getElementById('cgt-ms-add-bottom-btn');
		if (addBottom) {
			addBottom.addEventListener('click', (e) => {
				const last = S.doc.blocks[S.doc.blocks.length - 1];
				const rect = e.currentTarget.getBoundingClientRect();
				openSlashMenu(last ? last.id : null, rect.left + 80, rect.top - 260);
			});
		}

		const slashInput = document.getElementById('cgt-ms-slash-input');
		if (slashInput) {
			slashInput.addEventListener('input', () => {
				slashActiveIndex = 0;
				renderSlashList(slashInput.value);
			});
			slashInput.addEventListener('keydown', (e) => {
				const listEl = document.getElementById('cgt-ms-slash-list');
				const items = (listEl && listEl._filtered) || [];
				if (e.key === 'ArrowDown') {
					e.preventDefault();
					slashActiveIndex = (slashActiveIndex + 1) % Math.max(1, items.length);
					renderSlashList(slashInput.value);
				} else if (e.key === 'ArrowUp') {
					e.preventDefault();
					slashActiveIndex = (slashActiveIndex - 1 + items.length) % Math.max(1, items.length);
					renderSlashList(slashInput.value);
				} else if (e.key === 'Enter' && items[slashActiveIndex]) {
					e.preventDefault();
					executeSlashAction(items[slashActiveIndex]);
				} else if (e.key === 'Escape') {
					e.preventDefault();
					closeSlashMenu();
				}
			});
		}

		document.addEventListener('click', (e) => {
			const menu = document.getElementById('cgt-ms-slash-menu');
			if (menu && !menu.hidden && !menu.contains(e.target) && !e.target.closest('.cgt-ms-gutter-add') && !e.target.closest('#cgt-ms-add-bottom-btn')) {
				closeSlashMenu();
			}
		});
	}

	S.on('studio:ready', () => {
		bindCanvasEvents();
		renderCanvas();
		if (S.doc.blocks && S.doc.blocks.length > 0) {
			S.selectBlock(S.doc.blocks[0].id);
		}
	});
	S.on('blocks:render', renderCanvas);
	S.on('selection:change', (id) => {
		document.querySelectorAll('.cgt-ms-block').forEach((el) => {
			el.classList.toggle('is-selected', el.dataset.blockId === id);
		});
	});
	S.on('overlays:close', closeSlashMenu);
})();
