import './bootstrap';

function escapeHtml(value) {
	return String(value)
		.replaceAll('&', '&amp;')
		.replaceAll('<', '&lt;')
		.replaceAll('>', '&gt;')
		.replaceAll('"', '&quot;')
		.replaceAll("'", '&#39;');
}

function asPercentPoints(points) {
	return (points || [])
		.map((point) => `${Math.max(0, Math.min(1, point.x)) * 100},${Math.max(0, Math.min(1, point.y)) * 100}`)
		.join(' ');
}

function createPolygon(points, fill, stroke, strokeWidth = 0.35) {
	const polygon = document.createElementNS('http://www.w3.org/2000/svg', 'polygon');
	polygon.setAttribute('points', asPercentPoints(points));
	polygon.setAttribute('fill', fill);
	polygon.setAttribute('stroke', stroke);
	polygon.setAttribute('stroke-width', String(strokeWidth));
	vectorEffect(polygon);
	return polygon;
}

function createPointCircle(point, color = '#e7c539') {
	const circle = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
	circle.setAttribute('cx', String(point.x * 100));
	circle.setAttribute('cy', String(point.y * 100));
	circle.setAttribute('r', '0.95');
	circle.setAttribute('fill', color);
	circle.setAttribute('stroke', '#ffffff');
	circle.setAttribute('stroke-width', '0.28');
	vectorEffect(circle);
	return circle;
}

function vectorEffect(element) {
	element.setAttribute('vector-effect', 'non-scaling-stroke');
}

function parseZoneFromForm(form) {
	return {
		id: null,
		name: form.querySelector('#zone-name').value.trim(),
		// type: form.querySelector('#zone-type').value, // معلّق مؤقتاً
		description: form.querySelector('#zone-description').value.trim(),
		sort_order: Number(form.querySelector('#zone-sort-order').value || 0),
	};
}

function initMapEditor() {
	const mount = document.querySelector('[data-map-editor]');
	const data = window.mapEditorData;

	if (!mount || !data) {
		return;
	}

	const overlay = document.getElementById('editor-overlay');
	const zoneList = document.getElementById('zone-list');
	const form = document.getElementById('zone-form');
	const deleteForm = document.getElementById('zone-delete-form');
	const formTitle = document.getElementById('zone-form-title');
	const submitBtn = document.getElementById('zone-submit');
	const methodInput = document.getElementById('zone-form-method');
	const polygonInput = document.getElementById('zone-form-polygon');
	const undoBtn = document.getElementById('btn-undo-point');
	const clearBtn = document.getElementById('btn-clear-points');
	const newModeBtn = document.getElementById('btn-new-mode');
	const statusEl = document.getElementById('editor-status');
	const draftCountEl = document.getElementById('draft-points-count');

	const nameInput = document.getElementById('zone-name');
	// const typeInput = document.getElementById('zone-type'); // معلّق مؤقتاً
	const descInput = document.getElementById('zone-description');
	const colorInput = document.getElementById('zone-color');
	const resetColorBtn = document.getElementById('btn-reset-color');
	const sortInput = document.getElementById('zone-sort-order');
	const DEFAULT_COLOR = '#4d9b97';

	const zones = Array.isArray(data.zones) ? data.zones : [];
	let draftPoints = [];
	let selectedZoneId = null;
	let hoverZoneId = null;

	function setEditorStatus(text) {
		if (statusEl) {
			statusEl.textContent = text;
		}
	}

	function updateDraftCount() {
		if (draftCountEl) {
			draftCountEl.textContent = `النقاط الحالية: ${draftPoints.length}`;
		}
	}

	function getSelectedZone() {
		return zones.find((zone) => zone.id === selectedZoneId) || null;
	}

	function fillFormForCreate() {
		selectedZoneId = null;
		formTitle.textContent = 'منطقة جديدة';
		submitBtn.textContent = 'حفظ المنطقة';
		form.action = data.createAction;
		methodInput.value = 'POST';

		nameInput.value = '';
		// typeInput.value = 'booth'; // معلّق مؤقتاً
		descInput.value = '';
		if (colorInput) colorInput.value = DEFAULT_COLOR;
		sortInput.value = '0';

		deleteForm.style.display = 'none';
		setEditorStatus('وضع الرسم مفعل: اضغط على الخريطة لإضافة نقاط.');
	}

	function fillFormForEdit(zone) {
		selectedZoneId = zone.id;
		formTitle.textContent = 'تعديل المنطقة';
		submitBtn.textContent = 'تحديث المنطقة';
		form.action = zone.updateAction;
		methodInput.value = 'PATCH';

		nameInput.value = zone.name || '';
		// typeInput.value = zone.type || 'booth'; // معلّق مؤقتاً
		descInput.value = zone.description || '';
		if (colorInput) colorInput.value = zone.color || DEFAULT_COLOR;
		sortInput.value = String(zone.sort_order || 0);

		deleteForm.action = zone.deleteAction;
		deleteForm.style.display = 'grid';
		setEditorStatus(`تعديل المنطقة: ${zone.name}`);
	}

	function renderZoneList() {
		zoneList.innerHTML = '';

		if (zones.length === 0) {
			const li = document.createElement('li');
			li.className = 'zone-list-empty';
			li.textContent = 'لا توجد مناطق محفوظة بعد.';
			zoneList.appendChild(li);
			return;
		}

		zones.forEach((zone) => {
			const li = document.createElement('li');
			const button = document.createElement('button');
			button.type = 'button';
			button.className = zone.id === selectedZoneId ? 'is-active' : '';
			button.textContent = zone.name;
			button.addEventListener('click', () => {
				draftPoints = [];
				fillFormForEdit(zone);
				renderEditor();
			});
			button.addEventListener('mouseenter', () => {
				hoverZoneId = zone.id;
				renderEditor();
			});
			button.addEventListener('mouseleave', () => {
				hoverZoneId = null;
				renderEditor();
			});
			li.appendChild(button);
			zoneList.appendChild(li);
		});
	}

	if (resetColorBtn) {
		resetColorBtn.addEventListener('click', () => {
			if (colorInput) colorInput.value = DEFAULT_COLOR;
		});
	}

	function renderEditor() {
		overlay.innerHTML = '';

		zones.forEach((zone) => {
			const isActive = zone.id === selectedZoneId;
			const isHover = zone.id === hoverZoneId;
			const baseColor = zone.color || DEFAULT_COLOR;
			const fillColor = isActive ? baseColor + 'aa' : (isHover ? baseColor + '77' : baseColor + '44');
			const strokeColor = baseColor;
			const poly = createPolygon(
				zone.polygon_json,
				fillColor,
				strokeColor,
				isActive ? 0.65 : (isHover ? 0.55 : 0.35)
			);

			poly.style.cursor = 'pointer';
			poly.addEventListener('mouseenter', () => {
				hoverZoneId = zone.id;
				renderEditor();
			});
			poly.addEventListener('mouseleave', () => {
				hoverZoneId = null;
				renderEditor();
			});
			poly.addEventListener('click', (event) => {
				event.stopPropagation();
				draftPoints = [];
				fillFormForEdit(zone);
				renderEditor();
			});

			overlay.appendChild(poly);
		});

		if (draftPoints.length > 0 && !selectedZoneId) {
			overlay.appendChild(createPolygon(draftPoints, 'rgba(69,150,207,0.22)', '#4596cf', 0.5));

			draftPoints.forEach((point) => {
				overlay.appendChild(createPointCircle(point));
			});
		}

		renderZoneList();
		updateDraftCount();
		polygonInput.value = JSON.stringify(selectedZoneId ? (getSelectedZone()?.polygon_json || []) : draftPoints);
	}

	overlay.addEventListener('click', (event) => {
		if (selectedZoneId) {
			return;
		}

		const rect = overlay.getBoundingClientRect();
		const x = Math.max(0, Math.min(1, (event.clientX - rect.left) / rect.width));
		const y = Math.max(0, Math.min(1, (event.clientY - rect.top) / rect.height));
		draftPoints.push({ x: Number(x.toFixed(6)), y: Number(y.toFixed(6)) });
		setEditorStatus(`تمت إضافة نقطة رقم ${draftPoints.length}.`);
		renderEditor();
	});

	undoBtn.addEventListener('click', () => {
		if (selectedZoneId) {
			return;
		}

		draftPoints = draftPoints.slice(0, -1);
		setEditorStatus('تم التراجع عن آخر نقطة.');
		renderEditor();
	});

	clearBtn.addEventListener('click', () => {
		if (selectedZoneId) {
			return;
		}

		draftPoints = [];
		setEditorStatus('تم مسح جميع النقاط.');
		renderEditor();
	});

	form.addEventListener('submit', (event) => {
		if (!selectedZoneId && draftPoints.length < 3) {
			event.preventDefault();
			alert('يجب تحديد 3 نقاط على الأقل لرسم المنطقة.');
			setEditorStatus('تعذر الحفظ: يجب إضافة 3 نقاط على الأقل.');
			return;
		}

		const draftPayload = parseZoneFromForm(form);
		if (!draftPayload.name) {
			event.preventDefault();
			alert('اسم المنطقة مطلوب.');
			setEditorStatus('تعذر الحفظ: اسم المنطقة مطلوب.');
		}
	});

	if (newModeBtn) {
		newModeBtn.addEventListener('click', () => {
			draftPoints = [];
			fillFormForCreate();
			hoverZoneId = null;
			renderEditor();
		});
	}

	fillFormForCreate();
	renderEditor();
}

function calcPolygonCentroid(points) {
	if (!points || points.length === 0) return { x: 50, y: 50 };
	const x = points.reduce((s, p) => s + p.x * 100, 0) / points.length;
	const y = points.reduce((s, p) => s + p.y * 100, 0) / points.length;
	return { x, y };
}

function createZoneLabel(zone, active) {
	const centroid = calcPolygonCentroid(zone.polygon_json);

	// White outline for readability on any zone color
	const shadow = document.createElementNS('http://www.w3.org/2000/svg', 'text');
	shadow.setAttribute('x', String(centroid.x));
	shadow.setAttribute('y', String(centroid.y));
	shadow.setAttribute('text-anchor', 'middle');
	shadow.setAttribute('dominant-baseline', 'middle');
	shadow.setAttribute('font-size', active ? '3.4' : '3.0');
	shadow.setAttribute('font-weight', 'bold');
	shadow.setAttribute('fill', 'none');
	shadow.setAttribute('stroke', 'rgba(255,255,255,0.9)');
	shadow.setAttribute('stroke-width', '1.6');
	shadow.setAttribute('stroke-linejoin', 'round');
	shadow.setAttribute('pointer-events', 'none');
	shadow.setAttribute('paint-order', 'stroke');
	shadow.textContent = zone.name;

	const text = document.createElementNS('http://www.w3.org/2000/svg', 'text');
	text.setAttribute('x', String(centroid.x));
	text.setAttribute('y', String(centroid.y));
	text.setAttribute('text-anchor', 'middle');
	text.setAttribute('dominant-baseline', 'middle');
	text.setAttribute('font-size', active ? '3.4' : '3.0');
	text.setAttribute('font-weight', 'bold');
	text.setAttribute('fill', active ? '#0d2035' : '#1a2535');
	text.setAttribute('pointer-events', 'none');
	text.textContent = zone.name;

	// Wrap both in a group
	const g = document.createElementNS('http://www.w3.org/2000/svg', 'g');
	g.appendChild(shadow);
	g.appendChild(text);
	return g;
}

function initPublicMap() {
	const mount = document.querySelector('[data-public-map]');
	const data = window.publicMapData;
	if (!mount || !data) {
		return;
	}

	const overlay = document.getElementById('public-overlay');
	const list = document.getElementById('public-zone-list');
	const detail = document.getElementById('public-zone-detail');
	const search = document.getElementById('public-zone-search');
	const status = document.getElementById('public-map-status');

	const zones = Array.isArray(data.zones) ? data.zones : [];
	let selectedZoneId = null;
	let hoverZoneId = null;

	function setPublicStatus(text) {
		if (status) {
			status.textContent = text;
		}
	}

	function setDetails(zone) {
		if (!zone) {
			detail.classList.remove('has-data');
			detail.innerHTML = `
				<div class="pv-detail-empty">
					<div class="pv-detail-empty-icon"><i class="fa-solid fa-map-pin"></i></div>
					<p class="pv-detail-empty-text">اضغط على أي منطقة لعرض تفاصيلها</p>
				</div>`;
			setPublicStatus('لا توجد منطقة محددة');
			return;
		}

		detail.classList.add('has-data');
		const dot = zone.color ? `<span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:${escapeHtml(zone.color)};margin-inline-end:.45rem;flex-shrink:0;border:1px solid rgba(0,0,0,0.1)"></span>` : '';
		detail.innerHTML = `
			<p style="font-size:.68rem;font-weight:700;letter-spacing:.09em;text-transform:uppercase;color:#9bb3c8;margin:0 0 .4rem">المنطقة المختارة</p>
			<h3 style="font-size:1rem;font-weight:800;color:#1a2535;margin:0 0 .5rem;display:flex;align-items:center">${dot}${escapeHtml(zone.name)}</h3>
			${zone.description
				? `<p style="font-size:.86rem;color:#4a6a85;line-height:1.6;margin:0">${escapeHtml(zone.description)}</p>`
				: `<p style="font-size:.82rem;color:#a8bfcf;margin:0">لا يوجد وصف لهذه المنطقة.</p>`}
		`;
		setPublicStatus(`المنطقة المختارة: ${zone.name}`);
	}

	function renderList(items) {
		list.innerHTML = '';

		if (items.length === 0) {
			const li = document.createElement('li');
			li.className = 'zone-list-empty';
			li.textContent = 'لا توجد نتائج مطابقة للبحث.';
			list.appendChild(li);
			return;
		}

		items.forEach((zone) => {
			const li = document.createElement('li');
			const button = document.createElement('button');
			button.type = 'button';
			button.className = zone.id === selectedZoneId ? 'is-active' : '';
			button.textContent = zone.name;
			button.addEventListener('click', () => {
				selectedZoneId = zone.id;
				setDetails(zone);
				renderMap(items);
				renderList(items);
			});
			button.addEventListener('mouseenter', () => {
				hoverZoneId = zone.id;
				renderMap(items);
			});
			button.addEventListener('mouseleave', () => {
				hoverZoneId = null;
				renderMap(items);
			});
			li.appendChild(button);
			list.appendChild(li);
		});
	}

	function renderMap(items) {
		overlay.innerHTML = '';
		items.forEach((zone) => {
			const active = zone.id === selectedZoneId;
			const hover = zone.id === hoverZoneId;

			const fillColor = zone.color
				? (active ? zone.color + 'aa' : (hover ? zone.color + '88' : zone.color + '55'))
				: (active ? 'rgba(69,150,207,0.4)' : (hover ? 'rgba(231,197,57,0.3)' : 'rgba(77,155,151,0.2)'));
			const strokeColor = zone.color
				? zone.color
				: (active ? '#31719d' : (hover ? '#e7c539' : '#317c77'));

			const polygon = createPolygon(
				zone.polygon_json,
				fillColor,
				strokeColor,
				active ? 0.65 : (hover ? 0.55 : 0.35)
			);

			polygon.style.cursor = 'pointer';
			polygon.addEventListener('mouseenter', () => {
				hoverZoneId = zone.id;
				setPublicStatus(`معاينة: ${zone.name}`);
				renderMap(items);
			});
			polygon.addEventListener('mouseleave', () => {
				hoverZoneId = null;
				setPublicStatus(selectedZoneId ? `المنطقة المختارة: ${items.find((item) => item.id === selectedZoneId)?.name || ''}` : 'لا توجد منطقة محددة');
				renderMap(items);
			});
			polygon.addEventListener('click', () => {
				selectedZoneId = zone.id;
				setDetails(zone);
				renderMap(items);
				renderList(items);
			});

			overlay.appendChild(polygon);

			// إظهار اسم المنطقة فقط عند hover أو active
			if (hover || active) {
				overlay.appendChild(createZoneLabel(zone, active));
			}
		});
	}

	search.addEventListener('input', () => {
		const value = search.value.trim().toLowerCase();
		const filtered = value === ''
			? zones
			: zones.filter((zone) => zone.name.toLowerCase().includes(value));

		if (selectedZoneId && !filtered.some((zone) => zone.id === selectedZoneId)) {
			selectedZoneId = null;
			setDetails(null);
		}

		setPublicStatus(filtered.length === 0 ? 'لا توجد نتائج مطابقة' : `عدد النتائج: ${filtered.length}`);

		renderMap(filtered);
		renderList(filtered);
	});

	setDetails(null);
	setPublicStatus(zones.length === 0 ? 'لا توجد مناطق منشورة على هذه الخريطة' : 'لا توجد منطقة محددة');
	renderMap(zones);
	renderList(zones);
}

function initCopyButtons() {
	const buttons = document.querySelectorAll('[data-copy-text]');
	if (!buttons.length) {
		return;
	}

	buttons.forEach((button) => {
		button.addEventListener('click', async () => {
			const text = button.getAttribute('data-copy-text');
			if (!text) {
				return;
			}

			const original = button.textContent;
			try {
				if (navigator.clipboard && window.isSecureContext) {
					await navigator.clipboard.writeText(text);
				} else {
					const textarea = document.createElement('textarea');
					textarea.value = text;
					textarea.setAttribute('readonly', '');
					textarea.style.position = 'fixed';
					textarea.style.opacity = '0';
					document.body.appendChild(textarea);
					textarea.focus();
					textarea.select();
					document.execCommand('copy');
					textarea.remove();
				}
				button.textContent = 'تم نسخ الرابط';
			} catch (error) {
				button.textContent = 'تعذر النسخ';
			}

			setTimeout(() => {
				button.textContent = original;
			}, 2000);
		});
	});
}

initMapEditor();
initPublicMap();
initCopyButtons();
