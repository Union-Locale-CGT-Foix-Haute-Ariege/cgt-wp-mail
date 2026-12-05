/**
 * CGT Studio Mail — Noyau applicatif (état global, Undo/Redo 60 états, autosave, raccourcis, API REST).
 */
(function () {
	'use strict';

	const cfg = window.cgtMailStudioConfig || {};
	const MAX_HISTORY = 60;

	const S = {
		cfg: cfg,
		doc: deepClone(cfg.document || {
			id: 0,
			doc_type: 'mail',
			title: 'Nouveau mail',
			subject: '',
			preheader: '',
			canvas_settings: { outerBg: '#f0f1f5', sheetBg: '#ffffff', width: 600, contentPadding: 24, fontFamily: 'Arial, Helvetica, sans-serif' },
			blocks: [],
			attachments_memo: []
		}),
		selectedBlockId: null,
		activeEditableEl: null,
		copiedBlock: null,
		history: [],
		historyIndex: -1,
		isDirty: false,
		isSaving: false,
		saveTimer: null,
		viewport: 'desktop',
		activeTab: 'templates',
		replaceImageCallback: null,
		listeners: {},

		on(event, fn) {
			if (!this.listeners[event]) this.listeners[event] = [];
			this.listeners[event].push(fn);
		},

		emit(event, payload) {
			(this.listeners[event] || []).forEach((fn) => fn(payload));
		},

		genId() {
			return 'blk_' + Math.random().toString(36).slice(2, 11);
		},

		deepClone: deepClone,

		escapeHtml(str) {
			return String(str || '')
				.replace(/&/g, '&amp;')
				.replace(/</g, '&lt;')
				.replace(/>/g, '&gt;')
				.replace(/"/g, '&quot;');
		},

		toast(msg) {
			const el = document.getElementById('cgt-ms-toast');
			if (!el) return;
			el.textContent = msg;
			el.hidden = false;
			clearTimeout(el._t);
			el._t = setTimeout(() => { el.hidden = true; }, 2400);
		},

		async api(path, options) {
			const opts = Object.assign({ method: 'GET', headers: {} }, options || {});
			opts.headers['X-WP-Nonce'] = this.cfg.nonce || '';
			if (opts.body && !(opts.body instanceof FormData)) {
				opts.headers['Content-Type'] = 'application/json';
				opts.body = JSON.stringify(opts.body);
			}
			const url = (this.cfg.restUrl || '').replace(/\/$/, '') + path;
			const res = await fetch(url, opts);
			const data = await res.json().catch(() => ({}));
			if (!res.ok) {
				throw new Error(data.message || ('Erreur HTTP ' + res.status));
			}
			return data;
		},

		pushHistory() {
			const snap = JSON.stringify({
				title: this.doc.title,
				subject: this.doc.subject,
				preheader: this.doc.preheader,
				blocks: this.doc.blocks,
				attachments_memo: this.doc.attachments_memo || []
			});
			if (this.historyIndex >= 0 && this.history[this.historyIndex] === snap) {
				return;
			}
			if (this.historyIndex < this.history.length - 1) {
				this.history = this.history.slice(0, this.historyIndex + 1);
			}
			this.history.push(snap);
			if (this.history.length > MAX_HISTORY) {
				this.history.shift();
			}
			this.historyIndex = this.history.length - 1;
			this.updateHistoryButtons();
		},

		undo() {
			if (this.historyIndex <= 0) return;
			this.historyIndex--;
			this.restoreSnapshot(this.history[this.historyIndex]);
			this.toast('Annulé');
		},

		redo() {
			if (this.historyIndex >= this.history.length - 1) return;
			this.historyIndex++;
			this.restoreSnapshot(this.history[this.historyIndex]);
			this.toast('Rétabli');
		},

		restoreSnapshot(snapStr) {
			const snap = JSON.parse(snapStr);
			this.doc.title = snap.title;
			this.doc.subject = snap.subject;
			this.doc.preheader = snap.preheader;
			this.doc.blocks = snap.blocks;
			this.doc.attachments_memo = snap.attachments_memo || [];

			const titleEl = document.getElementById('cgt-ms-doc-title');
			const subjEl = document.getElementById('cgt-ms-doc-subject');
			if (titleEl) titleEl.value = this.doc.title || '';
			if (subjEl) subjEl.value = this.doc.subject || '';

			this.updateHistoryButtons();
			this.emit('blocks:render');
			this.emit('selection:change');
			this.markDirty(false);
		},

		updateHistoryButtons() {
			const btnU = document.getElementById('cgt-ms-undo');
			const btnR = document.getElementById('cgt-ms-redo');
			if (btnU) btnU.disabled = this.historyIndex <= 0;
			if (btnR) btnR.disabled = this.historyIndex >= this.history.length - 1;
		},

		markDirty(recordHistory = true) {
			if (recordHistory) {
				this.pushHistory();
			}
			this.isDirty = true;
			this.updateSaveUi('dirty');
			clearTimeout(this.saveTimer);
			this.saveTimer = setTimeout(() => {
				this.saveDocument(true);
			}, 1800);
		},

		updateSaveUi(state) {
			const wrap = document.getElementById('cgt-ms-save-now');
			const lbl = document.getElementById('cgt-ms-save-label');
			if (!wrap || !lbl) return;
			wrap.classList.remove('is-dirty', 'is-saving');
			if (state === 'dirty') {
				wrap.classList.add('is-dirty');
				lbl.textContent = 'Modifications…';
			} else if (state === 'saving') {
				wrap.classList.add('is-saving');
				lbl.textContent = 'Enregistrement…';
			} else if (state === 'error') {
				wrap.classList.add('is-dirty');
				lbl.textContent = 'Erreur sauvegarde';
			} else {
				lbl.textContent = 'Enregistré';
			}
		},

		async saveDocument(silent = false) {
			if (this.isSaving) return;
			clearTimeout(this.saveTimer);
			this.isSaving = true;
			this.updateSaveUi('saving');

			try {
				const path = this.doc.id > 0 ? '/documents/' + this.doc.id : '/documents';
				const method = this.doc.id > 0 ? 'PUT' : 'POST';
				const saved = await this.api(path, {
					method: method,
					body: {
						id: this.doc.id,
						doc_type: this.doc.doc_type || 'mail',
						title: this.doc.title || 'Mail sans titre',
						subject: this.doc.subject || '',
						preheader: this.doc.preheader || '',
						canvas_settings: this.doc.canvas_settings || {},
						blocks: this.doc.blocks || [],
						attachments_memo: this.doc.attachments_memo || []
					}
				});
				this.doc.id = saved.id;
				this.isDirty = false;
				this.updateSaveUi('saved');
				if (!silent) {
					this.toast('Document enregistré');
				}
			} catch (err) {
				this.updateSaveUi('error');
				if (!silent) {
					this.toast('Erreur : ' + err.message);
				}
			} finally {
				this.isSaving = false;
			}
		},

		getBlock(id) {
			return (this.doc.blocks || []).find((b) => b.id === id) || null;
		},

		getBlockIndex(id) {
			return (this.doc.blocks || []).findIndex((b) => b.id === id);
		},

		selectBlock(id) {
			this.selectedBlockId = id;
			this.emit('selection:change', id);
		},

		insertBlocks(newBlocks, afterBlockId = null) {
			const list = Array.isArray(newBlocks) ? newBlocks : [newBlocks];
			const cloned = list.map((b) => {
				const c = deepClone(b);
				c.id = this.genId();
				return c;
			});

			let idx = this.doc.blocks.length;
			const refId = afterBlockId || this.selectedBlockId;
			if (refId) {
				const found = this.getBlockIndex(refId);
				if (found >= 0) idx = found + 1;
			}

			this.doc.blocks.splice(idx, 0, ...cloned);
			this.selectedBlockId = cloned[cloned.length - 1] ? cloned[cloned.length - 1].id : this.selectedBlockId;
			this.emit('blocks:render');
			this.emit('selection:change', this.selectedBlockId);
			this.markDirty(true);
		},

		duplicateBlock(id) {
			const idx = this.getBlockIndex(id);
			if (idx < 0) return;
			const copy = deepClone(this.doc.blocks[idx]);
			copy.id = this.genId();
			this.doc.blocks.splice(idx + 1, 0, copy);
			this.selectedBlockId = copy.id;
			this.emit('blocks:render');
			this.emit('selection:change', copy.id);
			this.markDirty(true);
		},

		deleteBlock(id) {
			const idx = this.getBlockIndex(id);
			if (idx < 0) return;
			this.doc.blocks.splice(idx, 1);
			const next = this.doc.blocks[idx] || this.doc.blocks[idx - 1] || null;
			this.selectedBlockId = next ? next.id : null;
			this.emit('blocks:render');
			this.emit('selection:change', this.selectedBlockId);
			this.markDirty(true);
		},

		moveBlock(id, delta) {
			const idx = this.getBlockIndex(id);
			if (idx < 0) return;
			const target = idx + delta;
			if (target < 0 || target >= this.doc.blocks.length) return;
			const item = this.doc.blocks.splice(idx, 1)[0];
			this.doc.blocks.splice(target, 0, item);
			this.emit('blocks:render');
			this.emit('selection:change', id);
			this.markDirty(true);
		},

		createDefaultBlock(type) {
			const baseStyle = { paddingTop: 0, paddingRight: 24, paddingBottom: 16, paddingLeft: 24, marginBottom: 0, bgColor: '' };
			const id = this.genId();
			switch (type) {
				case 'banner_image':
					return Object.assign(deepClone(this.cfg.defaultHeader || {}), { id });
				case 'image':
					return {
						id, type: 'image', style: deepClone(baseStyle),
						data: {
							src: (this.cfg.defaultHeader && this.cfg.defaultHeader.data && this.cfg.defaultHeader.data.src) || '',
							alt: 'Visuel CGT', width: 552, align: 'center', linkUrl: '', caption: '', borderRadius: 0, borderWidth: 0, borderColor: '#e2e8f0', isBanner: false
						}
					};
				case 'red_banner':
					return {
						id, type: 'red_banner', style: deepClone(baseStyle),
						data: { layout: '1col', titleHtml: 'Titre du bandeau CGT', iconSrc: '', iconAlt: '', iconWidth: 56, bgColor: '#d20012', textColor: '#ffffff', fontSize: 22, align: 'center', borderColor: '#dbdbdb', borderWidth: 2 }
					};
				case 'red_banner_2col':
					return {
						id, type: 'red_banner', style: deepClone(baseStyle),
						data: { layout: '2col', titleHtml: 'Appel à la mobilisation', iconSrc: (this.cfg.agendaIcons && this.cfg.agendaIcons[0] && this.cfg.agendaIcons[0].url) || '', iconAlt: 'Action', iconWidth: 54, bgColor: '#d20012', textColor: '#ffffff', fontSize: 22, align: 'center', borderColor: '#d20012', borderWidth: 0 }
					};
				case 'heading_h1':
					return { id, type: 'text', style: deepClone(baseStyle), data: { html: '<h1>Titre principal</h1>', fontFamily: 'Arial, Helvetica, sans-serif', fontSize: 16, lineHeight: 1.35, color: '#000000', align: 'left' } };
				case 'heading_h2':
					return { id, type: 'text', style: deepClone(baseStyle), data: { html: '<h2>Sous-titre de section</h2>', fontFamily: 'Arial, Helvetica, sans-serif', fontSize: 16, lineHeight: 1.35, color: '#d20012', align: 'left' } };
				case 'heading_h3':
					return { id, type: 'text', style: deepClone(baseStyle), data: { html: '<h3>Intertitre</h3>', fontFamily: 'Arial, Helvetica, sans-serif', fontSize: 16, lineHeight: 1.35, color: '#1c1e21', align: 'left' } };
				case 'text':
					return { id, type: 'text', style: deepClone(baseStyle), data: { html: '<p>Tapez votre texte ici…</p>', fontFamily: 'Arial, Helvetica, sans-serif', fontSize: 16, lineHeight: 1.4, color: '#000000', align: 'left' } };
				case 'pill_badge':
					return {
						id, type: 'pill_badge', style: deepClone(baseStyle),
						data: { introHtml: 'Rendez-vous le', pillText: '15 mai 2026', pillBg: '#e6e6e6', pillColor: '#000000', pillFontSize: 30, subline1Html: '<strong>14h00</strong>', subline1Size: 26, connectorText: 'à', subline2Html: 'Tarascon-sur-Ariège', subline2Size: 28, align: 'center' }
					};
				case 'callout_box':
					return {
						id, type: 'callout_box', style: deepClone(baseStyle),
						data: { badgeText: 'INFO UL CGT', badgeBg: '#d20012', badgeColor: '#ffffff', titleHtml: 'Encart mis en valeur', bodyHtml: '<p>📅 <strong>Date :</strong> À préciser<br>📍 <strong>Lieu :</strong> Espace Sabart, Tarascon-sur-Ariège</p>', bgColor: '#fff5f5', borderColor: '#f1d0d4', borderWidth: 1, borderLeftColor: '#d20012', borderLeftWidth: 4, borderRadius: 8, padding: 16 }
					};
				case 'media_card':
					return {
						id, type: 'media_card', style: deepClone(baseStyle),
						data: { imageSrc: (this.cfg.agendaIcons && this.cfg.agendaIcons[0] && this.cfg.agendaIcons[0].url) || '', imageAlt: 'Icône', imageWidth: 45, imageRadius: 4, contentHtml: '<p style="font-size:18px;"><strong>Titre de l\'événement ou de la carte</strong></p><p>Date — Heure — Lieu</p>', buttonText: '', buttonUrl: '', buttonBg: '#d20012', buttonColor: '#ffffff', bgColor: '#ffffff', borderColor: '#ff66c4', borderWidth: 2, borderRadius: 10, padding: 10 }
					};
				case 'two_columns':
					return {
						id, type: 'two_columns', style: deepClone(baseStyle),
						data: { ratio: '50-50', leftHtml: '<p><strong>Colonne gauche</strong></p><p>Texte libre modifiable…</p>', rightHtml: '<p><strong>Colonne droite</strong></p><p>Texte libre modifiable…</p>', gap: 16, valign: 'top', bgColor: '' }
					};
				case 'table':
					return {
						id, type: 'table', style: deepClone(baseStyle),
						data: { hasHeader: true, headerBg: '#d20012', headerColor: '#ffffff', borderColor: '#d1d5db', stripedBg: '#f8fafc', colWidths: [], rows: [['Date / Horaire', 'Lieu', 'Action'], ['Vendredi 14h00', 'Foix — Villote', 'Rassemblement'], ['Lundi 17h30', 'UL Tarascon', 'Réunion syndicale']] }
					};
				case 'button_group':
					return {
						id, type: 'button_group', style: deepClone(baseStyle),
						data: { align: 'center', gap: 10, fullWidth: false, buttons: [{ label: 'En savoir plus sur cgt-fha.fr', url: 'https://cgt-fha.fr/', bgColor: '#d20012', textColor: '#ffffff', borderRadius: 6, fontSize: 15, borderColor: '' }] }
					};
				case 'divider':
					return {
						id, type: 'divider', style: deepClone(baseStyle),
						data: { height: 2, style: 'solid', color: '#d1d5db', widthPercent: 100, align: 'center' }
					};
				case 'spacer':
					return {
						id, type: 'spacer', style: { paddingTop: 0, paddingRight: 0, paddingBottom: 0, paddingLeft: 0, marginBottom: 0, bgColor: '' },
						data: { height: 24 }
					};
				case 'signature':
					return Object.assign(deepClone(this.cfg.defaultSig || {}), { id });
				case 'footer_ul':
					return Object.assign(deepClone(this.cfg.defaultFooter || {}), { id });
				default:
					return this.createDefaultBlock('text');
			}
		},

		initTopbarAndShortcuts() {
			const titleEl = document.getElementById('cgt-ms-doc-title');
			const subjEl = document.getElementById('cgt-ms-doc-subject');

			if (titleEl) {
				titleEl.addEventListener('input', () => {
					this.doc.title = titleEl.value;
					this.markDirty(false);
				});
			}
			if (subjEl) {
				subjEl.addEventListener('input', () => {
					this.doc.subject = subjEl.value;
					this.markDirty(false);
				});
			}

			const copySubj = document.getElementById('cgt-ms-copy-subject');
			if (copySubj) {
				copySubj.addEventListener('click', () => {
					const val = (this.doc.subject || '').trim();
					if (!val) {
						this.toast('Objet vide');
						return;
					}
					navigator.clipboard.writeText(val).then(() => this.toast('Objet copié !'));
				});
			}

			const btnUndo = document.getElementById('cgt-ms-undo');
			const btnRedo = document.getElementById('cgt-ms-redo');
			const btnSave = document.getElementById('cgt-ms-save-now');
			if (btnUndo) btnUndo.addEventListener('click', () => this.undo());
			if (btnRedo) btnRedo.addEventListener('click', () => this.redo());
			if (btnSave) btnSave.addEventListener('click', () => this.saveDocument(false));

			document.querySelectorAll('.cgt-ms-vp-btn').forEach((btn) => {
				btn.addEventListener('click', () => {
					this.viewport = btn.getAttribute('data-viewport') || 'desktop';
					document.querySelectorAll('.cgt-ms-vp-btn').forEach((b) => b.classList.toggle('is-active', b === btn));
					const sheet = document.getElementById('cgt-ms-sheet');
					if (sheet) sheet.classList.toggle('is-mobile', this.viewport === 'mobile');
				});
			});

			const btnSaveTpl = document.getElementById('cgt-ms-save-template');
			if (btnSaveTpl) {
				btnSaveTpl.addEventListener('click', async () => {
					const name = window.prompt('Nom du nouveau modèle réutilisable :', (this.doc.title || 'Mon modèle') + ' (Modèle)');
					if (!name || !name.trim()) return;
					await this.saveDocument(true);
					try {
						await this.api('/documents/' + this.doc.id + '/save-as-template', {
							method: 'POST',
							body: { title: name.trim() }
						});
						this.toast('Modèle « ' + name.trim() + ' » enregistré !');
						this.emit('templates:refresh');
					} catch (e) {
						this.toast('Erreur : ' + e.message);
					}
				});
			}

			// Fermeture modales
			document.querySelectorAll('[data-close-modal]').forEach((btn) => {
				btn.addEventListener('click', () => {
					const m = document.getElementById(btn.getAttribute('data-close-modal'));
					if (m) m.hidden = true;
				});
			});

			// Raccourcis clavier globaux
			document.addEventListener('keydown', (e) => {
				const mod = e.ctrlKey || e.metaKey;
				const inInput = /^(INPUT|TEXTAREA|SELECT)$/.test((document.activeElement && document.activeElement.tagName) || '');
				const inEditable = !!(document.activeElement && document.activeElement.isContentEditable);

				if (mod && e.key.toLowerCase() === 's') {
					e.preventDefault();
					this.saveDocument(false);
					return;
				}
				if (mod && !e.shiftKey && e.key.toLowerCase() === 'z' && !inInput) {
					e.preventDefault();
					this.undo();
					return;
				}
				if (mod && (e.key.toLowerCase() === 'y' || (e.shiftKey && e.key.toLowerCase() === 'z')) && !inInput) {
					e.preventDefault();
					this.redo();
					return;
				}
				if (mod && e.key.toLowerCase() === 'k') {
					e.preventDefault();
					this.emit('modal:link');
					return;
				}
				if (mod && e.key.toLowerCase() === 'd' && this.selectedBlockId && !inInput) {
					e.preventDefault();
					this.duplicateBlock(this.selectedBlockId);
					return;
				}
				if (e.altKey && e.key === 'ArrowUp' && this.selectedBlockId) {
					e.preventDefault();
					this.moveBlock(this.selectedBlockId, -1);
					return;
				}
				if (e.altKey && e.key === 'ArrowDown' && this.selectedBlockId) {
					e.preventDefault();
					this.moveBlock(this.selectedBlockId, 1);
					return;
				}
				if (mod && e.key.toLowerCase() === 'c' && this.selectedBlockId && !inInput && !inEditable) {
					const blk = this.getBlock(this.selectedBlockId);
					if (blk) {
						this.copiedBlock = deepClone(blk);
						this.toast('Bloc copié');
					}
					return;
				}
				if (mod && e.key.toLowerCase() === 'v' && this.copiedBlock && !inInput && !inEditable) {
					e.preventDefault();
					this.insertBlocks([this.copiedBlock], this.selectedBlockId);
					this.toast('Bloc collé en dessous');
					return;
				}
				if (e.key === 'Delete' && this.selectedBlockId && !inInput && !inEditable) {
					e.preventDefault();
					this.deleteBlock(this.selectedBlockId);
					return;
				}
				if (e.key === 'Escape') {
					this.emit('overlays:close');
				}
			});
		}
	};

	function deepClone(obj) {
		return JSON.parse(JSON.stringify(obj));
	}

	window.CgtMailStudio = S;

	document.addEventListener('DOMContentLoaded', () => {
		S.pushHistory();
		S.initTopbarAndShortcuts();
		S.emit('studio:ready');
	});
})();
