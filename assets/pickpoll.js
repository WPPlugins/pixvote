/* Pixvote — front-end behaviour (no dependencies) */
(function () {
	'use strict';

	var cfg = window.PickPollConfig || {};
	var t = cfg.i18n || {};
	var locale = document.documentElement.lang || undefined;
	var nf, pf;
	try {
		nf = new Intl.NumberFormat(locale);
		pf = new Intl.NumberFormat(locale, { style: 'percent', maximumFractionDigits: 1 });
	} catch (e) {
		nf = new Intl.NumberFormat();
		pf = new Intl.NumberFormat(undefined, { style: 'percent', maximumFractionDigits: 1 });
	}

	// Counted phrases arrive with every plural form of the language they are written in.
	var pr = null;
	try {
		pr = new Intl.PluralRules(cfg.pluralLang || locale);
	} catch (e) {
		pr = null;
	}

	function plural(forms, n) {
		if (typeof forms === 'string') return forms;
		forms = forms || {};
		var category = pr ? pr.select(n) : (n === 1 ? 'one' : 'other');
		return forms[category] || forms.other || '';
	}

	function storageGet(key) {
		try { return window.localStorage.getItem(key); } catch (e) { return null; }
	}

	function storageSet(key, value) {
		try { window.localStorage.setItem(key, value); } catch (e) { /* private mode etc. */ }
	}

	function post(data) {
		var body = new FormData();
		Object.keys(data).forEach(function (k) { body.append(k, data[k]); });
		return fetch(cfg.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' })
			.then(function (res) {
				return res.json().catch(function () { return { success: false, data: {} }; });
			});
	}

	var calm = false;
	try { calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches; } catch (e) { /* old browser */ }

	/** Counts a number up from zero; `write` receives the value for each frame. */
	function countUp(target, write) {
		if (calm || !window.requestAnimationFrame || !target) {
			write(target);
			return;
		}
		var start = null;
		var duration = 1000;
		function frame(now) {
			if (start === null) start = now;
			var k = Math.min(1, (now - start) / duration);
			write(target * (1 - Math.pow(1 - k, 3)));
			if (k < 1) requestAnimationFrame(frame);
		}
		requestAnimationFrame(frame);
	}

	/** A short burst of confetti over the page, drawn on a throw-away canvas. */
	function confetti(root) {
		if (calm || !window.requestAnimationFrame) return;
		var canvas = document.createElement('canvas');
		var ctx = canvas.getContext && canvas.getContext('2d');
		if (!ctx) return;

		var ratio = Math.min(2, window.devicePixelRatio || 1);
		var w = window.innerWidth;
		var h = window.innerHeight;
		canvas.className = 'pkp-confetti';
		canvas.width = w * ratio;
		canvas.height = h * ratio;
		ctx.scale(ratio, ratio);
		document.body.appendChild(canvas);

		var accent = (window.getComputedStyle(root).getPropertyValue('--pkp-accent') || '').trim() || '#1673c9';
		var colors = [accent, '#f5b83d', '#22b07d', '#ef5b7b', '#6c8cff', '#ffffff'];
		var parts = [];
		for (var i = 0; i < 140; i++) {
			var left = i % 2 === 0;
			var angle = (left ? -Math.PI / 3 : -2 * Math.PI / 3) + (Math.random() - 0.5) * 0.9;
			var speed = 9 + Math.random() * 11;
			parts.push({
				x: left ? -10 : w + 10,
				y: h * 0.72,
				vx: Math.cos(angle) * speed,
				vy: Math.sin(angle) * speed,
				size: 6 + Math.random() * 7,
				spin: Math.random() * Math.PI,
				vspin: (Math.random() - 0.5) * 0.4,
				color: colors[i % colors.length],
				round: i % 5 === 0
			});
		}

		var began = null;
		var life = 3200;
		function draw(now) {
			if (began === null) began = now;
			var age = now - began;
			ctx.clearRect(0, 0, w, h);
			ctx.globalAlpha = age > life - 700 ? Math.max(0, (life - age) / 700) : 1;
			parts.forEach(function (p) {
				p.vy += 0.32;
				p.vx *= 0.985;
				p.x += p.vx;
				p.y += p.vy;
				p.spin += p.vspin;
				ctx.save();
				ctx.translate(p.x, p.y);
				ctx.rotate(p.spin);
				ctx.fillStyle = p.color;
				if (p.round) {
					ctx.beginPath();
					ctx.arc(0, 0, p.size / 2, 0, Math.PI * 2);
					ctx.fill();
				} else {
					ctx.fillRect(-p.size / 2, -p.size / 4, p.size, p.size / 2 * (0.6 + Math.abs(Math.cos(p.spin))));
				}
				ctx.restore();
			});
			if (age < life) {
				requestAnimationFrame(draw);
			} else if (canvas.parentNode) {
				canvas.parentNode.removeChild(canvas);
			}
		}
		requestAnimationFrame(draw);
	}

	function toList(value) {
		if (Array.isArray(value)) return value;
		return value ? String(value).split(',') : [];
	}

	function init(root) {
		var pollId = root.getAttribute('data-pickpoll');
		var form = root.querySelector('.pkp-form');
		if (!form || root.pickpollReady) return;
		root.pickpollReady = true;

		var preview = root.getAttribute('data-preview');
		var maxChoices = Math.max(1, parseInt(root.getAttribute('data-max'), 10) || 1);
		var multi = maxChoices > 1;
		var ranked = root.getAttribute('data-order') === 'rank';
		var party = root.getAttribute('data-confetti') === '1';
		var closed = false;
		var cards = Array.prototype.slice.call(root.querySelectorAll('.pkp-card'));
		var inputs = Array.prototype.slice.call(root.querySelectorAll('.pkp-radio'));
		var submit = root.querySelector('.pkp-btn[type="submit"]');
		var selValue = root.querySelector('.pkp-selection-v');
		var selEmpty = selValue.textContent;
		var notice = root.querySelector('.pkp-notice');
		var thanks = root.querySelector('.pkp-thanks');
		var total = root.querySelector('.pkp-total');
		var board = root.querySelector('.pkp-board');
		var lb = root.querySelector('.pkp-lb');
		var keyRound = 'pickpoll_round_' + pollId;
		var locked = false;
		var busy = false;
		var nonce = ''; // handed out by the never cached status request

		function keyVoted(round) {
			return 'pickpoll_voted_' + pollId + '_' + round;
		}

		function lastSeenVote() {
			// The current round is not known yet; use the last one this browser saw.
			var round = storageGet(keyRound);
			return round ? storageGet(keyVoted(round)) : null;
		}

		/* ---- Video: load on click ---- */
		var video = root.querySelector('.pkp-video');
		if (video) {
			video.querySelector('.pkp-video-play').addEventListener('click', function () {
				var iframe = document.createElement('iframe');
				iframe.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(video.getAttribute('data-video')) + '?autoplay=1&rel=0';
				iframe.title = t.videoTitle || 'Video';
				iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture';
				iframe.allowFullscreen = true;
				video.textContent = '';
				video.appendChild(iframe);
			});
		}

		/* ---- Sharing ---- */
		var share = root.querySelector('.pkp-share');
		if (share) {
			var url = window.location.href.split('#')[0];
			var title = share.getAttribute('data-title') || document.title;
			var links = {
				whatsapp: 'https://wa.me/?text=' + encodeURIComponent(title + ' ' + url),
				x: 'https://twitter.com/intent/tweet?text=' + encodeURIComponent(title) + '&url=' + encodeURIComponent(url),
				facebook: 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(url)
			};
			Array.prototype.forEach.call(share.querySelectorAll('[data-share]'), function (btn) {
				var kind = btn.getAttribute('data-share');
				if (links[kind]) {
					btn.href = links[kind];
					return;
				}
				var insta = kind === 'instagram';
				btn.addEventListener('click', function () {
					var note = share.querySelector('.pkp-share-note');
					var done = function () {
						var text = insta ? t.pasteInsta : t.copied;
						btn.classList.add('is-done');
						if (note) { note.textContent = text; }
						setTimeout(function () {
							btn.classList.remove('is-done');
							if (note && note.textContent === text) { note.textContent = ''; }
						}, insta ? 4000 : 2000);
					};
					if (insta) {
						// Instagram has no share link. Phones open their own share sheet (Instagram is in it);
						// elsewhere the link is copied and Instagram opens in a new tab to paste it.
						var touch = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
						if (touch && navigator.share) {
							navigator.share({ title: title, url: url }).catch(function () {});
							return;
						}
						window.open('https://www.instagram.com/', '_blank', 'noopener');
					}
					if (navigator.clipboard && navigator.clipboard.writeText) {
						navigator.clipboard.writeText(url).then(done, function () {});
					} else {
						var field = document.createElement('input');
						field.value = url;
						document.body.appendChild(field);
						field.select();
						try { document.execCommand('copy'); done(); } catch (e) { /* not supported */ }
						document.body.removeChild(field);
					}
				});
			});
		}

		/* ---- Countdown ---- */
		var clock = root.querySelector('.pkp-countdown');
		var clockTimer = null;

		function stopCountdown() {
			if (clockTimer) clearInterval(clockTimer);
			clockTimer = null;
			if (clock) clock.hidden = true;
		}

		function pad(n) {
			return (n < 10 ? '0' : '') + n;
		}

		function tick() {
			var left = Math.floor((parseInt(clock.getAttribute('data-end'), 10) - Date.now()) / 1000);
			if (left <= 0) {
				stopCountdown();
				closed = true;
				if (!preview && !locked) {
					lock(null);
					showNotice(t.ended);
				}
				return;
			}
			clock.querySelector('[data-unit="d"]').textContent = nf.format(Math.floor(left / 86400));
			clock.querySelector('[data-unit="h"]').textContent = pad(Math.floor(left % 86400 / 3600));
			clock.querySelector('[data-unit="m"]').textContent = pad(Math.floor(left % 3600 / 60));
			clock.querySelector('[data-unit="s"]').textContent = pad(left % 60);
			clock.classList.toggle('is-urgent', left < 86400);
		}

		/* ---- Selection ---- */
		function labelOf(card) {
			return card.querySelector('.pkp-card-label').textContent;
		}

		function selected() {
			return inputs.filter(function (r) { return r.checked; });
		}

		function refreshSelection() {
			var picked = selected();
			if (!picked.length) {
				if (!locked) {
					selValue.textContent = selEmpty;
					selValue.classList.add('is-empty');
				}
			} else {
				selValue.textContent = multi
					? t.picked.replace('%1$s', nf.format(picked.length)).replace('%2$s', nf.format(maxChoices))
					: labelOf(picked[0].closest('.pkp-card'));
				selValue.classList.remove('is-empty');
			}
			submit.disabled = !picked.length || locked || busy;
		}

		function showNotice(text, isError) {
			if (!text) {
				notice.hidden = true;
				return;
			}
			notice.textContent = text;
			notice.classList.toggle('is-error', !!isError);
			notice.hidden = false;
		}

		/** Returns false (and reverts the input) when the pick would exceed the limit. */
		function withinLimit(input) {
			if (multi && input.checked && selected().length > maxChoices) {
				input.checked = false;
				showNotice(plural(t.maxReached, maxChoices).replace('%s', nf.format(maxChoices)), true);
				return false;
			}
			if (!locked) showNotice('');
			return true;
		}

		inputs.forEach(function (r) {
			r.addEventListener('change', function () {
				withinLimit(r);
				refreshSelection();
			});
		});

		/* ---- Locking and results ---- */
		function lock(mine) {
			locked = true;
			mine = toList(mine);
			form.classList.add('is-locked');
			inputs.forEach(function (r) {
				r.disabled = true;
				r.checked = false;
			});
			cards.forEach(function (c) {
				var isMine = mine.indexOf(c.getAttribute('data-id')) !== -1;
				c.classList.toggle('is-mine', isMine);
				c.querySelector('.pkp-mine').hidden = !isMine;
			});
			refreshSelection();
		}

		function renderResults(results) {
			if (!results || !results.items) return;
			var max = 0;
			results.items.forEach(function (it) { if (it.votes > max) max = it.votes; });

			// Dense ranking: equal vote counts share a place.
			var levels = results.items.map(function (it) { return it.votes; })
				.filter(function (v, i, a) { return a.indexOf(v) === i; })
				.sort(function (a, b) { return b - a; });

			results.items.forEach(function (it) {
				var card = null;
				cards.forEach(function (c) { if (c.getAttribute('data-id') === it.id) card = c; });
				if (!card) return;
				card.querySelector('.pkp-result').hidden = false;
				var pct = card.querySelector('.pkp-pct');
				countUp(it.percent, function (v) { pct.textContent = pf.format(Math.round(v * 10) / 1000); });
				card.querySelector('.pkp-count').textContent =
					plural(results.unit === 'points' && t.points ? t.points : t.votes, it.votes).replace('%s', nf.format(it.votes));
				card.classList.toggle('is-leader', max > 0 && it.votes === max);

				var place = levels.indexOf(it.votes) + 1;
				var rank = card.querySelector('.pkp-rank');
				if (max > 0) card.setAttribute('data-place', place); else card.removeAttribute('data-place');
				if (ranked && max > 0) {
					rank.textContent = nf.format(place);
					rank.hidden = false;
					card.style.order = place;
				}

				// Crown on the leader. In the ranking view the place number says it already,
				// so there the badge only appears once voting is over ("Winner").
				var lead = card.querySelector('.pkp-lead');
				var leads = max > 0 && it.votes === max && (closed || !ranked);
				lead.hidden = !leads;
				if (leads) lead.querySelector('span').textContent = closed ? t.winner : t.leading;

				var fill = card.querySelector('.pkp-meter-fill');
				requestAnimationFrame(function () {
					requestAnimationFrame(function () { fill.style.width = Math.min(100, it.percent) + '%'; });
				});
			});

			// The number gets its own element so it can be shown large.
			var parts = plural(t.total, results.total).split('%s');
			total.textContent = '';
			total.appendChild(document.createTextNode(parts[0] || ''));
			var big = document.createElement('strong');
			big.textContent = nf.format(results.total);
			total.appendChild(big);
			total.appendChild(document.createTextNode(parts.slice(1).join('%s')));
			total.hidden = false;
			renderBoard(results, levels, max);
		}

		/** Scoreboard above the cards: every option on one line, most votes first. */
		function el(tag, cls, text) {
			var node = document.createElement(tag);
			if (cls) node.className = cls;
			if (text != null) node.textContent = text;
			return node;
		}

		function renderBoard(results, levels, max) {
			if (!board) return;
			var list = board.querySelector('.pkp-board-list');
			var big = board.querySelector('.pkp-board-total strong');
			list.textContent = '';
			countUp(results.total, function (v) { big.textContent = nf.format(Math.round(v)); });
			board.querySelector('.pkp-board-total span').textContent = plural(t.voters, results.total);

			var order = results.items.map(function (it, i) { return { it: it, i: i }; })
				.sort(function (a, b) { return (b.it.votes - a.it.votes) || (a.i - b.i); });

			order.forEach(function (entry, index) {
				var it = entry.it;
				var card = null;
				cards.forEach(function (c) { if (c.getAttribute('data-id') === it.id) card = c; });
				if (!card) return;
				var place = levels.indexOf(it.votes) + 1;
				var leads = max > 0 && it.votes === max;
				var mine = card.classList.contains('is-mine');

				var row = el('li', 'pkp-board-row' + (leads ? ' is-leader' : '') + (mine ? ' is-mine' : ''));
				if (max > 0) row.setAttribute('data-place', place);
				row.style.animationDelay = (index * 70) + 'ms';
				row.appendChild(el('span', 'pkp-board-place', max > 0 ? nf.format(place) : '–'));

				var pic = el('span', 'pkp-board-pic');
				var src = card.querySelector('.pkp-media img');
				if (src) {
					var img = document.createElement('img');
					img.src = src.currentSrc || src.src;
					img.alt = '';
					pic.appendChild(img);
				} else {
					// No picture: the option's first letter stands in for it.
					pic.className += ' is-letter';
					pic.textContent = (labelOf(card) || '?').trim().charAt(0).toUpperCase();
				}
				row.appendChild(pic);

				var main = el('span', 'pkp-board-main');
				var top = el('span', 'pkp-board-top');
				var name = el('span', 'pkp-board-name', labelOf(card));
				if (mine) name.appendChild(el('span', 'pkp-board-mine', t.yourVote));
				top.appendChild(name);
				var numbers = el('span', 'pkp-board-num');
				var pct = el('strong', '', '');
				countUp(it.percent, function (v) { pct.textContent = pf.format(Math.round(v * 10) / 1000); });
				numbers.appendChild(pct);
				numbers.appendChild(el('small', '', plural(results.unit === 'points' && t.points ? t.points : t.votes, it.votes).replace('%s', nf.format(it.votes))));
				top.appendChild(numbers);
				main.appendChild(top);

				var meter = el('span', 'pkp-board-meter');
				var fill = el('span', 'pkp-board-fill');
				meter.appendChild(fill);
				main.appendChild(meter);
				row.appendChild(main);
				list.appendChild(row);

				requestAnimationFrame(function () {
					requestAnimationFrame(function () { fill.style.width = Math.min(100, it.percent) + '%'; });
				});
				// A background tab pauses animation frames; never leave the bar empty.
				setTimeout(function () { fill.style.width = Math.min(100, it.percent) + '%'; }, 400);
			});

			board.hidden = false;
		}

		function showVoted(choices, results, focus) {
			showNotice('');
			lock(choices);
			thanks.hidden = false;
			renderResults(results);
			if (focus) {
				thanks.focus({ preventScroll: true });
				var top = thanks.getBoundingClientRect().top + window.pageYOffset - 100;
				window.scrollTo({ top: top, behavior: 'smooth' });
			}
		}

		function applyStatus(d) {
			nonce = d.nonce || '';
			closed = !d.open;
			if (closed) stopCountdown();
			storageSet(keyRound, d.round);
			var local = storageGet(keyVoted(d.round));
			var mine = toList(d.choices);

			if (d.voted || local) {
				if (d.voted && !local) storageSet(keyVoted(d.round), mine.join(','));
				showVoted(mine.length ? mine : local, d.results, false);
			} else if (!d.open) {
				lock(null);
				showNotice(t[d.reason] || t.closed);
				renderResults(d.results);
			}
			form.classList.remove('is-loading');
			refreshSelection();
		}

		if (clock) {
			tick();
			if (!closed) clockTimer = setInterval(tick, 1000);
		}

		if (preview) {
			// Editor preview: behaves like the real thing but never contacts the server.
			form.classList.remove('is-loading');
			refreshSelection();
		} else {
			post({ action: 'pickpoll_status', poll: pollId, seen: lastSeenVote() ? 1 : 0 })
				.then(function (res) {
					if (res && res.success) {
						applyStatus(res.data);
					} else {
						form.classList.remove('is-loading');
						if (res && res.data && res.data.message) showNotice(res.data.message, true);
					}
				})
				.catch(function () {
					form.classList.remove('is-loading');
					showNotice(t.network, true);
				});
		}

		/* ---- Voting ---- */
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var picked = selected().map(function (r) { return r.value; });
			if (!picked.length || locked || busy) return;

			// Add-ons can listen to these events on the poll: "pickpoll:vote" to send extra fields
			// with the vote, "pickpoll:voted" and "pickpoll:error" to react to the answer, and
			// "pickpoll:preview" to adjust the sample results of the editor's preview.
			function tell(name, detail) {
				try {
					root.dispatchEvent(new CustomEvent(name, { bubbles: true, detail: detail }));
				} catch (e) { /* very old browser */ }
			}

			if (preview) {
				// Show what the very first voter would see.
				var sample = preview === 'results' ? {
					total: 1,
					items: cards.map(function (c) {
						var hit = picked.indexOf(c.getAttribute('data-id')) !== -1;
						return { id: c.getAttribute('data-id'), votes: hit ? 1 : 0, percent: hit ? 100 : 0 };
					})
				} : null;
				if (sample) tell('pickpoll:preview', { poll: pollId, choices: picked, results: sample });
				showVoted(picked, sample, false);
				showNotice(t.preview);
				if (party) confetti(root);
				return;
			}

			busy = true;
			submit.classList.add('is-busy');
			refreshSelection();
			showNotice('');
			var payload = { action: 'pickpoll_vote', poll: pollId, choices: picked.join(',') };
			var extra = { poll: pollId, fields: {} };
			tell('pickpoll:vote', extra);
			Object.keys(extra.fields || {}).forEach(function (k) {
				if (!(k in payload)) payload[k] = extra.fields[k];
			});

			function send() {
				payload.nonce = nonce;
				return post(payload);
			}

			send()
				.then(function (res) {
					if (!res || res.success || !res.data || res.data.code !== 'nonce') return res;
					// The page was open for long, or the visitor logged in meanwhile: get a fresh nonce and try once more.
					return post({ action: 'pickpoll_status', poll: pollId }).then(function (s) {
						nonce = (s && s.success && s.data.nonce) || '';
						return send();
					});
				})
				.then(function (res) {
					var d = (res && res.data) || {};
					if (res && res.success) {
						tell('pickpoll:voted', { poll: pollId, choices: d.choices });
						storageSet(keyRound, d.round);
						storageSet(keyVoted(d.round), toList(d.choices).join(','));
						showVoted(d.choices, d.results, true);
						if (party) confetti(root);
						return;
					}
					if (d.code === 'already') {
						// This browser voted before: show the current state.
						return post({ action: 'pickpoll_status', poll: pollId, seen: 1 }).then(function (s) {
							if (s && s.success) {
								s.data.voted = true;
								applyStatus(s.data);
							}
							showNotice(d.message);
						});
					}
					if (d.code === 'closed') {
						lock(null);
					}
					tell('pickpoll:error', { poll: pollId, code: d.code, message: d.message, data: d.data || {} });
					showNotice(d.message || t.network, !(d.data && d.data.soft));
				})
				.catch(function () {
					showNotice(t.network, true);
				})
				.then(function () {
					busy = false;
					submit.classList.remove('is-busy');
					refreshSelection();
				});
		});

		/* ---- Lightbox ---- */
		if (!lb) return;
		document.body.appendChild(lb); // keep it clear of theme transforms / overflow
		root.pickpollLightbox = lb;
		var lbImg = lb.querySelector('.pkp-lb-img');
		var lbLabel = lb.querySelector('.pkp-lb-label');
		var lbPos = lb.querySelector('.pkp-lb-pos');
		var lbSelect = lb.querySelector('[data-lb-select]');
		var lbClose = lb.querySelector('.pkp-lb-close');
		var current = 0;
		var opener = null;

		function show(i) {
			current = (i + cards.length) % cards.length;
			var card = cards[current];
			var img = card.querySelector('.pkp-media img');
			var checked = card.querySelector('.pkp-radio').checked;
			lbImg.src = img ? (img.getAttribute('data-full') || img.currentSrc || img.src) : '';
			lbImg.alt = img ? img.alt : '';
			lbImg.style.visibility = img ? '' : 'hidden';
			lbLabel.textContent = labelOf(card);
			lbPos.textContent = (current + 1) + ' / ' + cards.length;
			lbSelect.hidden = locked;
			lbSelect.textContent = checked ? (multi ? t.unchoose : t.chosen) : t.choose;
		}

		function open(i) {
			opener = document.activeElement;
			show(i);
			lb.hidden = false;
			document.documentElement.classList.add('pkp-lb-open');
			lbClose.focus();
		}

		function close() {
			lb.hidden = true;
			document.documentElement.classList.remove('pkp-lb-open');
			if (opener && opener.focus) opener.focus();
		}

		root.querySelectorAll('[data-zoom]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				open(parseInt(btn.getAttribute('data-zoom'), 10));
			});
		});

		lb.querySelectorAll('[data-lb-close]').forEach(function (el) {
			el.addEventListener('click', close);
		});
		lb.querySelector('[data-lb-prev]').addEventListener('click', function () { show(current - 1); });
		lb.querySelector('[data-lb-next]').addEventListener('click', function () { show(current + 1); });

		lbSelect.addEventListener('click', function () {
			if (locked) return;
			var input = cards[current].querySelector('.pkp-radio');
			input.checked = multi ? !input.checked : true;
			withinLimit(input);
			refreshSelection();
			close();
		});

		lb.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') { close(); }
			else if (e.key === 'ArrowLeft') { show(current - 1); }
			else if (e.key === 'ArrowRight') { show(current + 1); }
			else if (e.key === 'Tab') {
				var f = Array.prototype.filter.call(lb.querySelectorAll('button'), function (b) { return !b.hidden; });
				var first = f[0];
				var last = f[f.length - 1];
				if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
				else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
			}
		});

		// Swipe between images on touch screens
		var startX = null;
		lbImg.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; }, { passive: true });
		lbImg.addEventListener('touchend', function (e) {
			if (startX === null) return;
			var dx = e.changedTouches[0].clientX - startX;
			if (Math.abs(dx) > 50) show(current + (dx < 0 ? 1 : -1));
			startX = null;
		});
	}

	function boot(scope) {
		Array.prototype.forEach.call((scope || document).querySelectorAll('[data-pickpoll]'), init);
	}

	/** Removes a poll's lightbox from <body> before its markup is replaced (editor preview). */
	function destroy(scope) {
		Array.prototype.forEach.call((scope || document).querySelectorAll('[data-pickpoll]'), function (root) {
			if (root.pickpollLightbox && root.pickpollLightbox.parentNode) {
				root.pickpollLightbox.parentNode.removeChild(root.pickpollLightbox);
			}
		});
	}

	window.PickPoll = { init: boot, destroy: destroy };

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { boot(); });
	} else {
		boot();
	}
})();
