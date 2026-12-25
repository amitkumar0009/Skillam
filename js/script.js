/* ==========================================================================
   Skillam — Unified Interactive Scripts
   ========================================================================== */

function loadComponent(containerId, filePath, callback) {
    const container = document.getElementById(containerId);
    if (!container) return;
    fetch(filePath)
        .then(response => {
            if (!response.ok) throw new Error(`Failed to load ${filePath}`);
            return response.text();
        })
        .then(data => {
            container.innerHTML = data;
            if (typeof callback === "function") callback();
        })
        .catch(error => console.error(`Error loading ${filePath}:`, error));
}

function initNavbar() {
    const header = document.getElementById("skHeader");
    const hamburger = document.getElementById("hamburger");
    const mobileMenu = document.getElementById("mobileMenu");
    const backdrop = document.getElementById("skMobileBackdrop");
    const closeBtn = document.getElementById("skMobileClose");

    if (header) {
        window.addEventListener("scroll", () => {
            header.classList.toggle("scrolled", window.scrollY > 12);
        }, { passive: true });
    }

    // Highlight active page
    const currentFile = (window.location.pathname.split("/").pop() || "index.html").toLowerCase();
    document.querySelectorAll(".sk-nav-link, .sk-mobile-link").forEach(link => {
        const href = (link.getAttribute("href") || "").split("#")[0].toLowerCase();
        if (href && href === currentFile) {
            link.classList.add("active");
        }
    });

    function setMenuOpen(isOpen) {
        if (!mobileMenu || !hamburger) return;
        mobileMenu.classList.toggle("active", isOpen);
        hamburger.classList.toggle("active", isOpen);
        hamburger.setAttribute("aria-expanded", String(isOpen));
        if (backdrop) backdrop.classList.toggle("active", isOpen);
        document.body.style.overflow = isOpen ? "hidden" : "";
    }

    if (hamburger) {
        hamburger.addEventListener("click", () => {
            const isOpen = mobileMenu && mobileMenu.classList.contains("active");
            setMenuOpen(!isOpen);
        });
    }
    if (closeBtn) closeBtn.addEventListener("click", () => setMenuOpen(false));
    if (backdrop) backdrop.addEventListener("click", () => setMenuOpen(false));

    document.addEventListener("keydown", e => {
        if (e.key === "Escape") setMenuOpen(false);
    });

    // Mobile drawer accordions
    document.querySelectorAll(".sk-mobile-accordion-btn").forEach(btn => {
        btn.addEventListener("click", () => {
            const target = document.getElementById(btn.getAttribute("data-target"));
            if (!target) return;
            target.classList.toggle("open");
        });
    });

    // Close drawer on link click
    if (mobileMenu) {
        mobileMenu.querySelectorAll("a").forEach(a => {
            a.addEventListener("click", () => setMenuOpen(false));
        });
    }
}

document.addEventListener("DOMContentLoaded", function () {
    // Load shared components on subpages
    if (document.getElementById("navbar-container")) {
        loadComponent("navbar-container", "navbar.html", initNavbar);
    } else {
        initNavbar();
    }
    loadComponent("footer-container", "footer.html");
    loadComponent("whatsapp-container", "whatsapp.html");

    initHeroRotator();
    initHeroTrackSwitcher();
    initCourseTabs();
    initRevealAnimations();
    initStatCounters();
    initCourseFinder();
    initStudentJourney();
    initBatchCountdown();
    initTestimonials();
    initFaqAccordion();
    initGallery();
    initAdmissionForm();
    initPapPopup();
    initCoursePrefillButtons();
});

/* Hero Animated Text Rotator */
function initHeroRotator() {
    const el = document.getElementById("heroRotator");
    if (!el) return;
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;

    const phrases = [
        "Cabin Crew & Air Hostess",
        "Ground Staff & Airport Ops",
        "Spoken English & Fluency",
        "Computer & IT Skills"
    ];
    let idx = 0;
    setInterval(() => {
        el.style.opacity = "0";
        el.style.transform = "translateY(6px)";
        setTimeout(() => {
            idx = (idx + 1) % phrases.length;
            el.textContent = phrases[idx];
            el.style.opacity = "1";
            el.style.transform = "translateY(0)";
        }, 280);
    }, 3000);
}

/* Hero Interactive Track Switcher */
function initHeroTrackSwitcher() {
    const btns = document.querySelectorAll(".sk-hero-track-btn");
    const img = document.getElementById("heroPreviewImg");
    const title = document.getElementById("heroFloatTitle");
    const desc = document.getElementById("heroFloatDesc");
    const link = document.getElementById("heroFloatLink");
    if (!btns.length || !img || !title || !desc || !link) return;

    const tracks = {
        cabin: {
            img: "images/Smiling Airline Crew at the Airport.png",
            title: "Cabin Crew & Air Hostess Training",
            desc: "Pay After Placement Available • 6–12 Months",
            href: "aviation.html#cabin"
        },
        ground: {
            img: "images/aviation2.webp",
            title: "Airport Ground Staff & AO/CS",
            desc: "Check-in, Boarding & Airline Ops • 6–12 Months",
            href: "aviation.html#ground"
        },
        english: {
            img: "images/english.webp",
            title: "Spoken English & Personality Dev",
            desc: "Fluency, Accent & Interview Prep • 3 Months",
            href: "english.html"
        },
        computer: {
            img: "images/computer.webp",
            title: "Basic & Advanced Computer",
            desc: "100% Practical Lab & Office IT • 3–6 Months",
            href: "computer.html"
        }
    };

    btns.forEach(btn => {
        btn.addEventListener("click", () => {
            const key = btn.getAttribute("data-track");
            const data = tracks[key];
            if (!data) return;
            btns.forEach(b => b.classList.remove("active"));
            btn.classList.add("active");
            img.src = data.img;
            title.textContent = data.title;
            desc.textContent = data.desc;
            link.href = data.href;
        });
    });
}

/* Course Category Filter Tabs */
function initCourseTabs() {
    const tabs = document.querySelectorAll(".sk-course-tab");
    const cards = document.querySelectorAll(".sk-course-card[data-course-cat]");
    if (!tabs.length || !cards.length) return;

    tabs.forEach(tab => {
        tab.addEventListener("click", () => {
            tabs.forEach(t => t.classList.remove("active"));
            tab.classList.add("active");
            const cat = tab.getAttribute("data-course-cat");
            cards.forEach(card => {
                card.classList.toggle("hidden", cat !== "all" && card.getAttribute("data-course-cat") !== cat);
            });
        });
    });
}

/* Scroll Reveal Animations */
function initRevealAnimations() {
    const nodes = document.querySelectorAll(".reveal");
    if (!nodes.length) return;

    if (!("IntersectionObserver" in window) || window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
        nodes.forEach(n => n.classList.add("revealed"));
        return;
    }

    const obs = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add("revealed");
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12 });

    nodes.forEach(n => obs.observe(n));
}

/* Animated Viewport Statistics Counters */
function initStatCounters() {
    const counters = document.querySelectorAll("[data-count]");
    if (!counters.length) return;

    const animateCounter = el => {
        const target = parseInt(el.getAttribute("data-count"), 10);
        const suffix = el.getAttribute("data-suffix") || "";
        if (isNaN(target)) return;

        if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
            el.textContent = target.toLocaleString("en-IN") + suffix;
            return;
        }

        const duration = 1400;
        const start = performance.now();
        function step(now) {
            const progress = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            const val = Math.floor(eased * target);
            el.textContent = val.toLocaleString("en-IN") + suffix;
            if (progress < 1) {
                requestAnimationFrame(step);
            } else {
                el.textContent = target.toLocaleString("en-IN") + suffix;
            }
        }
        requestAnimationFrame(step);
    };

    if (!("IntersectionObserver" in window)) {
        counters.forEach(animateCounter);
        return;
    }

    const obs = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                animateCounter(entry.target);
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.35 });

    counters.forEach(c => obs.observe(c));
}

/* Interactive Pill-Based Course Finder */
function initCourseFinder() {
    const groups = document.querySelectorAll(".sk-finder-pills[data-finder-group]");
    const resultsEl = document.getElementById("finderResults");
    const countEl = document.getElementById("finderCount");
    if (!groups.length || !resultsEl) return;

    const state = { interest: "all", qualification: "all", goal: "all" };

    const courses = [
        {
            name: "Cabin Crew Training",
            category: "aviation",
            qualifications: ["12th", "graduate"],
            goals: ["cabin-crew", "any"],
            duration: "6–12 Months",
            url: "aviation.html#cabin",
            desc: "In-flight safety, grooming, hospitality, and airline interview preparation."
        },
        {
            name: "Ground Staff Training",
            category: "aviation",
            qualifications: ["12th", "graduate"],
            goals: ["airport-ops", "any"],
            duration: "6–12 Months",
            url: "aviation.html#ground",
            desc: "Airport operations, passenger check-in, baggage handling, and airline coordination."
        },
        {
            name: "AO/CS Training",
            category: "aviation",
            qualifications: ["12th", "graduate", "working"],
            goals: ["airport-ops", "any"],
            duration: "6–12 Months",
            url: "aviation.html#aocs",
            desc: "Airport Operations & Customer Service, security protocols, and ticketing."
        },
        {
            name: "Aviation Training",
            category: "aviation",
            qualifications: ["12th", "graduate"],
            goals: ["cabin-crew", "airport-ops", "any"],
            duration: "6 Months",
            url: "aviation.html",
            desc: "Complete aviation career foundation with Pay After Placement support."
        },
        {
            name: "English Language",
            category: "english",
            qualifications: ["10th", "12th", "graduate", "working"],
            goals: ["fluency", "cabin-crew", "airport-ops", "any"],
            duration: "3 Months",
            url: "english.html",
            desc: "Spoken English, grammar, pronunciation, public speaking, and personality development."
        },
        {
            name: "Basic Computer",
            category: "computer",
            qualifications: ["10th", "12th", "graduate", "working"],
            goals: ["office-it", "any"],
            duration: "3 Months",
            url: "computer.html#basic",
            desc: "Windows, MS Office (Word, Excel, PowerPoint), internet & digital literacy."
        },
        {
            name: "Advanced Computer",
            category: "computer",
            qualifications: ["12th", "graduate", "working"],
            goals: ["office-it", "any"],
            duration: "3–6 Months",
            url: "computer.html#advanced",
            desc: "Advanced Excel, IT tools, practical projects, and job-ready computer skills."
        }
    ];

    function render() {
        const filtered = courses.filter(c => {
            const matchInterest = state.interest === "all" || c.category === state.interest;
            const matchQual = state.qualification === "all" || c.qualifications.includes(state.qualification);
            const matchGoal = state.goal === "all" || c.goals.includes(state.goal);
            return matchInterest && matchQual && matchGoal;
        });

        const list = filtered.length ? filtered : courses.slice(0, 3);
        if (countEl) {
            countEl.textContent = filtered.length
                ? `${filtered.length} recommended course${filtered.length > 1 ? "s" : ""} found`
                : "Showing top Skillam programs for your profile";
        }

        resultsEl.innerHTML = list.map(c => `
            <div class="sk-finder-card">
                <span class="sk-finder-match">${filtered.length ? "Best Match" : "Popular Choice"} &bull; ${c.duration}</span>
                <h4 style="margin:0; font-size:1.15rem;">${c.name}</h4>
                <p style="margin:0; font-size:0.94rem; color:#475569;">${c.desc}</p>
                <div style="display:flex; gap:10px; margin-top:auto; padding-top:8px;">
                    <a href="${c.url}" class="sk-btn sk-btn--outline sk-btn--sm" style="flex:1;">Explore</a>
                    <button type="button" class="sk-btn sk-btn--primary sk-btn--sm js-enquire-course" data-course="${c.name}" style="flex:1;">Enquire</button>
                </div>
            </div>
        `).join("");

        bindCoursePrefill(resultsEl);
    }

    groups.forEach(group => {
        const key = group.getAttribute("data-finder-group");
        group.querySelectorAll(".sk-pill-btn").forEach(btn => {
            btn.addEventListener("click", () => {
                group.querySelectorAll(".sk-pill-btn").forEach(b => b.classList.remove("active"));
                btn.classList.add("active");
                state[key] = btn.getAttribute("data-value");
                render();
            });
        });
    });

    render();
}

/* Interactive Student Journey Stepper */
function initStudentJourney() {
    const buttons = document.querySelectorAll(".sk-journey-step-btn");
    const titleEl = document.getElementById("journeyDetailTitle");
    const descEl = document.getElementById("journeyDetailDesc");
    const barEl = document.getElementById("journeyProgressBar");
    if (!buttons.length || !titleEl || !descEl) return;

    const steps = [
        { title: "1. Explore Courses", desc: "Compare Aviation, Spoken English, and Computer programs with our counsellors to pick the career track that fits your goals." },
        { title: "2. Register for Admission", desc: "Complete your admission enquiry online or visit our Delhi or Kanpur centre to reserve your seat in the upcoming batch." },
        { title: "3. Attend Training", desc: "Learn from experienced industry trainers with structured classroom modules, communication practice, and grooming workshops." },
        { title: "4. Complete Practical Sessions", desc: "Participate in cabin simulations, role-plays, computer lab exercises, and real-world customer service scenarios." },
        { title: "5. Prepare for Interviews", desc: "Build your resume and sharpen confidence through mock interviews, group discussions, and personality development sessions." },
        { title: "6. Get Placement Assistance", desc: "Receive dedicated placement support connecting you with airline, hospitality, and corporate interview opportunities." }
    ];

    buttons.forEach((btn, index) => {
        btn.addEventListener("click", () => {
            buttons.forEach(b => b.classList.remove("active"));
            btn.classList.add("active");
            const data = steps[index];
            if (data) {
                titleEl.textContent = data.title;
                descEl.textContent = data.desc;
            }
            if (barEl) {
                barEl.style.width = `${((index + 1) / steps.length) * 100}%`;
            }
        });
    });
}

/* Dynamic Batch Announcement & Live Countdown */
function initBatchCountdown() {
    const dateLabel = document.getElementById("nextBatchDate");
    const dEl = document.getElementById("cdDays");
    const hEl = document.getElementById("cdHours");
    const mEl = document.getElementById("cdMinutes");
    const sEl = document.getElementById("cdSeconds");
    if (!dateLabel || !dEl || !hEl || !mEl || !sEl) return;

    function getNextBatchDate() {
        const now = new Date();
        let target = new Date(now.getFullYear(), now.getMonth(), 15, 10, 0, 0);
        if (now >= target) {
            target = new Date(now.getFullYear(), now.getMonth() + 1, 1, 10, 0, 0);
        }
        return target;
    }

    const targetDate = getNextBatchDate();
    dateLabel.textContent = targetDate.toLocaleDateString("en-IN", {
        day: "numeric",
        month: "long",
        year: "numeric"
    });

    function tick() {
        const diff = Math.max(0, targetDate.getTime() - Date.now());
        const days = Math.floor(diff / (1000 * 60 * 60 * 24));
        const hours = Math.floor((diff / (1000 * 60 * 60)) % 24);
        const mins = Math.floor((diff / (1000 * 60)) % 60);
        const secs = Math.floor((diff / 1000) % 60);

        dEl.textContent = String(days).padStart(2, "0");
        hEl.textContent = String(hours).padStart(2, "0");
        mEl.textContent = String(mins).padStart(2, "0");
        sEl.textContent = String(secs).padStart(2, "0");
    }

    tick();
    setInterval(tick, 1000);
}

/* Interactive Testimonials Carousel */
function initTestimonials() {
    const track = document.getElementById("testimonialTrack");
    const prevBtn = document.getElementById("testiPrev");
    const nextBtn = document.getElementById("testiNext");
    const indicator = document.getElementById("testiIndicator");
    if (!track) return;

    const slides = track.querySelectorAll(".sk-testimonial-slide");
    if (!slides.length) return;

    let index = 0;
    let timer = null;

    function goTo(i) {
        index = (i + slides.length) % slides.length;
        track.style.transform = `translateX(-${index * 100}%)`;
        if (indicator) indicator.textContent = `${index + 1} / ${slides.length}`;
    }

    if (prevBtn) prevBtn.addEventListener("click", () => goTo(index - 1));
    if (nextBtn) nextBtn.addEventListener("click", () => goTo(index + 1));

    function startAuto() {
        if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
        timer = setInterval(() => goTo(index + 1), 5500);
    }

    track.addEventListener("mouseenter", () => clearInterval(timer));
    track.addEventListener("mouseleave", startAuto);
    goTo(0);
    startAuto();
}

/* Smooth FAQ Accordion */
function initFaqAccordion() {
    const items = document.querySelectorAll(".sk-faq-item");
    if (!items.length) return;

    items.forEach(item => {
        const btn = item.querySelector(".sk-faq-btn");
        const panel = item.querySelector(".sk-faq-panel");
        if (!btn || !panel) return;

        btn.addEventListener("click", () => {
            const isOpen = item.classList.contains("active");

            items.forEach(other => {
                other.classList.remove("active");
                const otherBtn = other.querySelector(".sk-faq-btn");
                const otherPanel = other.querySelector(".sk-faq-panel");
                if (otherBtn) otherBtn.setAttribute("aria-expanded", "false");
                if (otherPanel) otherPanel.style.maxHeight = null;
            });

            if (!isOpen) {
                item.classList.add("active");
                btn.setAttribute("aria-expanded", "true");
                panel.style.maxHeight = panel.scrollHeight + "px";
            }
        });
    });
}

/* Gallery Category Filters & Lightbox */
function initGallery() {
    const filterBtns = document.querySelectorAll(".sk-filter-btn");
    const items = document.querySelectorAll(".sk-gallery-item");
    const lightbox = document.getElementById("skLightbox");
    const lightboxImg = document.getElementById("skLightboxImg");
    const closeBtn = document.getElementById("skLightboxClose");
    const prevBtn = document.getElementById("skLightboxPrev");
    const nextBtn = document.getElementById("skLightboxNext");

    if (filterBtns.length && items.length) {
        filterBtns.forEach(btn => {
            btn.addEventListener("click", () => {
                filterBtns.forEach(b => b.classList.remove("active"));
                btn.classList.add("active");
                const filter = btn.getAttribute("data-filter");
                items.forEach(item => {
                    const cat = item.getAttribute("data-category");
                    item.classList.toggle("hidden", filter !== "all" && cat !== filter);
                });
            });
        });
    }

    if (!lightbox || !lightboxImg || !items.length) return;

    let visibleItems = Array.from(items);
    let currentIdx = 0;

    function openAt(idx) {
        visibleItems = Array.from(items).filter(i => !i.classList.contains("hidden"));
        if (!visibleItems.length) return;
        currentIdx = (idx + visibleItems.length) % visibleItems.length;
        const img = visibleItems[currentIdx].querySelector("img");
        if (img) {
            lightboxImg.src = img.src;
            lightboxImg.alt = img.alt || "Skillam Gallery Photo";
        }
        lightbox.classList.add("active");
    }

    items.forEach(item => {
        item.addEventListener("click", () => {
            visibleItems = Array.from(items).filter(i => !i.classList.contains("hidden"));
            openAt(visibleItems.indexOf(item));
        });
    });

    if (closeBtn) closeBtn.addEventListener("click", () => lightbox.classList.remove("active"));
    if (prevBtn) prevBtn.addEventListener("click", () => openAt(currentIdx - 1));
    if (nextBtn) nextBtn.addEventListener("click", () => openAt(currentIdx + 1));

    lightbox.addEventListener("click", e => {
        if (e.target === lightbox) lightbox.classList.remove("active");
    });

    document.addEventListener("keydown", e => {
        if (!lightbox.classList.contains("active")) return;
        if (e.key === "Escape") lightbox.classList.remove("active");
        if (e.key === "ArrowLeft") openAt(currentIdx - 1);
        if (e.key === "ArrowRight") openAt(currentIdx + 1);
    });
}

/* Course Enquiry Pre-fill */
function bindCoursePrefill(scope) {
    (scope || document).querySelectorAll(".js-enquire-course").forEach(btn => {
        btn.addEventListener("click", () => {
            const courseName = btn.getAttribute("data-course");
            const select = document.getElementById("course");
            const contact = document.getElementById("contact");
            if (select && courseName) {
                const match = Array.from(select.options).find(o => o.value === courseName);
                if (match) select.value = courseName;
            }
            if (contact) contact.scrollIntoView({ behavior: "smooth" });
        });
    });
}

function initCoursePrefillButtons() {
    bindCoursePrefill(document);
}

/* Admission / Contact Form Submission (Preserves Google Apps Script Integration) */
function initAdmissionForm() {
    const form = document.getElementById("contact-form");
    const statusBox = document.getElementById("success-message");
    if (!form || !statusBox) return;

    const submitBtn = form.querySelector("button[type='submit']");

    form.addEventListener("submit", function (event) {
        event.preventDefault();

        const name = (form.querySelector("#name")?.value || "").trim();
        const email = (form.querySelector("#email")?.value || "").trim();
        const phone = (form.querySelector("#phone")?.value || "").trim();
        const course = (form.querySelector("#course")?.value || "").trim();

        if (name.length < 2) {
            statusBox.className = "sk-form-status error";
            statusBox.textContent = "Please enter your full name.";
            return;
        }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            statusBox.className = "sk-form-status error";
            statusBox.textContent = "Please enter a valid email address.";
            return;
        }
        if (phone.replace(/\D/g, "").length < 10) {
            statusBox.className = "sk-form-status error";
            statusBox.textContent = "Please enter a valid 10-digit phone number.";
            return;
        }
        if (!course) {
            statusBox.className = "sk-form-status error";
            statusBox.textContent = "Please select a course.";
            return;
        }

        const formData = new FormData(form);
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = "Submitting Enquiry...";
        }
        statusBox.className = "sk-form-status loading";
        statusBox.textContent = "Sending your admission enquiry...";

        fetch("https://script.google.com/macros/s/AKfycbze23gRD-LPNKW2w-7TGhUGb8dpWpuBdhITpDGlaRokgJAqBNFW3Rr9B7Ni9aFT7qAD8Q/exec", {
            method: "POST",
            body: formData
        })
        .then(response => {
            if (!response.ok) throw new Error("Network response was not ok");
            return response.text();
        })
        .then(() => {
            statusBox.className = "sk-form-status success";
            statusBox.textContent = "Thank you! Your admission enquiry has been sent. Our counsellor will contact you shortly.";
            form.reset();
        })
        .catch(error => {
            console.error("Submission error:", error);
            statusBox.className = "sk-form-status error";
            statusBox.textContent = "Unable to submit right now. Please try again or call +91 81308 46706.";
        })
        .finally(() => {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = "Submit Admission Enquiry";
            }
        });
    });
}

/* Pay After Placement Popup */
function initPapPopup() {
    const popup = document.getElementById("pap-popup");
    if (!popup) return;
    const closeBtn = popup.querySelector(".pap-close");

    function showPopup() {
        setTimeout(() => popup.classList.add("show"), 6000);
    }

    if (!sessionStorage.getItem("popupShown")) {
        showPopup();
        sessionStorage.setItem("popupShown", "true");
    }

    if (closeBtn) closeBtn.addEventListener("click", () => popup.classList.remove("show"));
    popup.addEventListener("click", e => {
        if (e.target === popup) popup.classList.remove("show");
    });
}
