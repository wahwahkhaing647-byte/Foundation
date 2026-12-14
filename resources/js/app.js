import "./bootstrap";

import Alpine from "alpinejs";

window.Alpine = Alpine;

Alpine.start();

const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
const revealSelector = [
    "main > section",
    "main > div > section",
    "main > div > div > section",
    "main article",
    "footer",
    "main [role='status']",
    "main [role='alert']",
].join(", ");

if (!reducedMotion && "IntersectionObserver" in window) {
    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;

            entry.target.classList.add("is-visible");
            observer.unobserve(entry.target);
        });
    }, {
        threshold: 0.08,
        rootMargin: "0px 0px -36px 0px",
    });

    const revealElements = document.querySelectorAll(revealSelector);
    document.documentElement.classList.add("motion-ready");

    revealElements.forEach((element) => {
        element.classList.add("motion-reveal");

        const parent = element.parentElement;
        if (parent && getComputedStyle(parent).display.includes("grid")) {
            const siblings = [...parent.children];
            if (siblings.length > 1 && siblings.length <= 8) {
                element.style.setProperty("--motion-delay", `${Math.min(siblings.indexOf(element) * 65, 280)}ms`);
            }
        }

        revealObserver.observe(element);
    });

    const heroHeading = document.querySelector("main h1");
    const heroCopy = heroHeading?.parentElement;
    if (heroCopy) {
        [...heroCopy.children].forEach((element, index) => {
            if (getComputedStyle(element).position === "absolute") return;

            element.classList.add("motion-sequence-item");
            element.style.setProperty("--motion-delay", `${Math.min(index * 90, 360)}ms`);
        });
    }
}

document.querySelectorAll("main [role='status'], main [role='alert']").forEach((element) => {
    if (element.matches("[data-live-status]")) return;
    if (!element.textContent.trim()) return;

    element.classList.add("motion-toast");

    if (element.getAttribute("role") !== "status") return;

    element.classList.add("motion-toast-dismissible");
    const dismissButton = document.createElement("button");
    dismissButton.type = "button";
    dismissButton.className = "motion-toast-dismiss";
    dismissButton.setAttribute("aria-label", "Dismiss notification");
    dismissButton.textContent = "×";
    dismissButton.addEventListener("click", () => {
        element.dataset.state = "leaving";
        window.setTimeout(() => element.remove(), 180);
    }, { once: true });
    element.append(dismissButton);
});

if (!reducedMotion) {
    document.querySelectorAll("main article .text-3xl, main article .text-2xl").forEach((element) => {
        const rawValue = element.textContent.trim();
        if (!/^[\d,]+$/.test(rawValue)) return;

        const target = Number(rawValue.replaceAll(",", ""));
        if (!Number.isSafeInteger(target) || target <= 0) return;

        const animateCounter = () => {
            const startedAt = performance.now();
            const duration = 700;

            const update = (now) => {
                const progress = Math.min((now - startedAt) / duration, 1);
                const eased = 1 - (1 - progress) ** 3;
                element.textContent = Math.round(target * eased).toLocaleString();
                if (progress < 1) window.requestAnimationFrame(update);
            };

            window.requestAnimationFrame(update);
        };

        if ("IntersectionObserver" in window) {
            const counterObserver = new IntersectionObserver((entries, observer) => {
                if (!entries[0].isIntersecting) return;

                observer.disconnect();
                animateCounter();
            }, { threshold: 0.5 });
            counterObserver.observe(element);
        } else {
            animateCounter();
        }
    });
}

document.querySelectorAll("[data-live-search]").forEach((form) => {
    const results = document.querySelector(form.dataset.results);
    const status = form.parentElement.querySelector("[data-live-status]");
    if (!results || !status) return;

    let timer;
    let controller;
    let requestNumber = 0;

    const buildUrl = () => {
        const url = new URL(form.action, window.location.href);
        const params = new URLSearchParams();

        new FormData(form).forEach((value, key) => {
            if (typeof value === "string" && value.trim() !== "") params.set(key, value);
        });

        url.search = params.toString();
        return url;
    };

    const loadResults = async (url = buildUrl()) => {
        clearTimeout(timer);
        controller?.abort();
        controller = new AbortController();
        const currentRequest = ++requestNumber;
        results.setAttribute("aria-busy", "true");
        status.setAttribute("role", "status");
        status.classList.remove("text-rose-700");
        status.textContent = "Loading results…";

        try {
            const response = await fetch(url, {
                headers: { "X-Requested-With": "XMLHttpRequest", Accept: "text/html" },
                signal: controller.signal,
            });
            if (response.redirected || !response.ok) throw new Error(`Request failed (${response.status}).`);

            results.innerHTML = await response.text();
            window.history.replaceState({}, "", url);
            status.textContent = "Results updated.";
        } catch (error) {
            if (error.name === "AbortError" || currentRequest !== requestNumber) return;

            status.setAttribute("role", "alert");
            status.classList.add("text-rose-700");
            status.textContent = "Could not load results. Please try again.";
        } finally {
            if (currentRequest === requestNumber) results.setAttribute("aria-busy", "false");
        }
    };

    form.addEventListener("submit", (event) => {
        event.preventDefault();
        clearTimeout(timer);
        loadResults();
    });

    form.addEventListener("input", (event) => {
        if (!event.target.matches("[data-live-input]")) return;
        clearTimeout(timer);
        timer = setTimeout(() => loadResults(), 300);
    });

    form.addEventListener("change", (event) => {
        if (event.target.matches("[data-live-filter]")) loadResults();
    });

    form.addEventListener("click", (event) => {
        const clearButton = event.target.closest("[data-live-clear]");
        if (clearButton) {
            event.preventDefault();
            form.querySelectorAll('input[type="search"], select').forEach((input) => { input.value = ""; });
            form.querySelector('[name="sort"]').value = form.dataset.defaultSort;
            form.querySelector('[name="direction"]').value = form.dataset.defaultDirection;
            loadResults();
            return;
        }

        const sortButton = event.target.closest("[data-sort]");
        if (sortButton) {
            const sortInput = form.querySelector('[name="sort"]');
            const directionInput = form.querySelector('[name="direction"]');
            directionInput.value = sortInput.value === sortButton.dataset.sort
                ? (directionInput.value === "asc" ? "desc" : "asc")
                : form.dataset.defaultDirection;
            sortInput.value = sortButton.dataset.sort;
            loadResults();
        }
    });

    results.addEventListener("click", (event) => {
        const link = event.target.closest("a[href]");
        if (!link || !link.href) return;

        const url = new URL(link.href, window.location.href);
        if (url.origin !== window.location.origin || url.pathname !== new URL(form.action).pathname || !url.searchParams.has("page")) return;

        event.preventDefault();
        loadResults(url);
    });
});

const contactForm = document.querySelector("[data-contact-form]");

if (contactForm) {
    const contactTopics = [...document.querySelectorAll("[data-contact-topic]")];
    const subjectSelect = contactForm.querySelector('[name="subject"]');
    const contactStatus = contactForm.querySelector("[data-contact-status]");
    const fallbackLink = contactForm.querySelector("[data-contact-fallback]");

    const setSelectedTopic = (topic) => {
        contactTopics.forEach((button) => {
            const selected = button.dataset.contactTopic === topic;
            button.setAttribute("aria-pressed", String(selected));
        });
    };

    contactTopics.forEach((button) => {
        button.addEventListener("click", () => {
            subjectSelect.value = button.dataset.contactTopic;
            setSelectedTopic(subjectSelect.value);
        });
    });

    subjectSelect.addEventListener("change", () => setSelectedTopic(subjectSelect.value));

    contactForm.addEventListener("submit", (event) => {
        event.preventDefault();
        const recipient = contactForm.dataset.recipient.trim();

        contactStatus.classList.remove("hidden", "bg-rose-50", "text-rose-800");
        contactStatus.classList.add("bg-[#e6f4ee]", "text-[#173F35]");
        contactStatus.setAttribute("role", "status");

        if (!recipient) {
            contactStatus.classList.remove("bg-[#e6f4ee]", "text-[#173F35]");
            contactStatus.classList.add("bg-rose-50", "text-rose-800");
            contactStatus.setAttribute("role", "alert");
            contactStatus.textContent = "We couldn't prepare your message because the contact email is not configured.";
            fallbackLink.classList.add("hidden");
            return;
        }

        const formData = new FormData(contactForm);
        const subject = `[Foundation Contact] ${formData.get("subject")}`;
        const body = [
            `Name: ${formData.get("name")}`,
            `Email: ${formData.get("email")}`,
            "",
            "Message:",
            formData.get("message"),
        ].join("\n");
        const query = new URLSearchParams({ subject, body });
        const mailto = `mailto:${recipient}?${query.toString()}`;

        fallbackLink.href = mailto;
        fallbackLink.classList.remove("hidden");
        contactStatus.textContent = "Your email draft is ready. Send it from your email app to complete your message.";
        window.location.href = mailto;
    });
}

const copyEmailButton = document.querySelector("[data-copy-email]");

if (copyEmailButton) {
    const copyLabel = copyEmailButton.querySelector("[data-copy-label]");
    const copyStatus = document.querySelector("#copy-email-status");
    const recipient = contactForm?.dataset.recipient.trim();
    let resetTimer;

    copyEmailButton.addEventListener("click", async () => {
        clearTimeout(resetTimer);

        try {
            if (!recipient || !navigator.clipboard) {
                throw new Error("Clipboard access is unavailable.");
            }

            await navigator.clipboard.writeText(recipient);
            copyLabel.textContent = "Copied!";
            copyStatus.textContent = "Email address copied to clipboard.";
        } catch {
            copyLabel.textContent = "Copy failed";
            copyStatus.textContent = "Copy failed. Please select and copy the email address manually.";
        }

        resetTimer = window.setTimeout(() => {
            copyLabel.textContent = "Copy Email";
            copyStatus.textContent = "";
        }, 2500);
    });
}
