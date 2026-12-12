/**
 * Floating icons of the Social Icons block (Pro). Only loaded on pages that show them.
 *
 * The server prints each widget hidden, with its settings in data-config. This script moves it to <body>,
 * shows it once the delay and business hours allow, and opens and closes it.
 */
(function () {
	"use strict";

	const ROOT = ".cozy-addons-social-float[data-config]";

	const toMinutes = (time) => {
		const [hours, minutes] = time.split(":").map(Number);
		return hours * 60 + minutes;
	};

	// Checked in the browser, in the site's timezone, so it also works on cached pages.
	function isOpenNow(hours) {
		const now = new Date(Date.now() + hours.offset * 60000);
		const day = now.getUTCDay();
		const minute = now.getUTCHours() * 60 + now.getUTCMinutes();
		const from = toMinutes(hours.from);
		const to = toMinutes(hours.to);

		if (to > from) {
			return hours.days.includes(day) && minute >= from && minute < to;
		}

		// Overnight: the hours after midnight belong to the day before.
		return (
			(hours.days.includes(day) && minute >= from) ||
			(hours.days.includes((day + 6) % 7) && minute < to)
		);
	}

	function init(root) {
		let config;
		try {
			config = JSON.parse(root.getAttribute("data-config"));
		} catch (e) {
			return;
		}
		// Each widget starts once, even if the script runs again.
		root.removeAttribute("data-config");

		const content = root.querySelector("[data-content]");
		const toggle = root.querySelector("[data-toggle]");
		const close = root.querySelector("[data-close]");
		const status = root.querySelector("[data-status]");
		let ready = !(config.delay > 0);

		// A transformed parent would otherwise become the container of the fixed position.
		document.body.appendChild(root);

		const isOpen = () => !content.hidden;

		function setOpen(open, returnFocus) {
			if (!toggle || open === isOpen()) {
				return;
			}
			content.hidden = !open;
			root.classList.toggle("is-open", open);
			toggle.setAttribute("aria-expanded", open ? "true" : "false");

			if (open) {
				// The content comes before the button, so keyboard users are taken to it.
				const target = content.matches("[role=dialog]")
					? content
					: content.querySelector("a");
				if (target) {
					target.focus({ preventScroll: true });
				}
			} else if (returnFocus) {
				toggle.focus({ preventScroll: true });
			}
		}

		function update() {
			const online = !config.hours || isOpenNow(config.hours);
			const visible =
				ready && (online || "hide" !== config.hours.mode);

			if (!visible) {
				setOpen(false);
			}
			root.hidden = !visible;

			if (status) {
				status.classList.toggle("is-online", online);
			}
		}

		if (toggle) {
			toggle.addEventListener("click", () => setOpen(!isOpen(), true));
			document.addEventListener("pointerdown", (event) => {
				if (!root.contains(event.target)) {
					setOpen(false);
				}
			});
			document.addEventListener("keydown", (event) => {
				if ("Escape" === event.key) {
					setOpen(false, true);
				}
			});
		}
		if (close) {
			close.addEventListener("click", () => setOpen(false, true));
		}

		// Sticky bar: space below the page content while it shows, so it does not cover the footer. Its height is 0
		// when it is hidden: wider screens, the delay, or outside business hours.
		if (config.bar && window.ResizeObserver) {
			new ResizeObserver(() => {
				const height = root.offsetHeight;
				document.documentElement.style.setProperty(
					"--cozy-addons-social-bar",
					`${height}px`,
				);
				document.body.classList.toggle("cozy-addons-social-has-bar", height > 0);
			}).observe(root);
		}

		update();

		if (!ready) {
			setTimeout(() => {
				ready = true;
				update();
			}, config.delay * 1000);
		}
		if (config.hours) {
			setInterval(update, 60000);
		}
	}

	function start() {
		document.querySelectorAll(ROOT).forEach(init);
	}

	if ("loading" === document.readyState) {
		document.addEventListener("DOMContentLoaded", start);
	} else {
		start();
	}
})();
