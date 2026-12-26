/* ==========================================================================
   Skillam Home — Interactive UI Controller
   ========================================================================== */

document.addEventListener("DOMContentLoaded", () => {
    initHomeHeroSwitcher();
    initHomeCourseExplorer();
    initHomeJourney();
    initHomeCampusSwitcher();
});

/* 1. Interactive 3-Academy Hero Switcher */
function initHomeHeroSwitcher() {
    const pills = document.querySelectorAll(".hm-switch-pill");
    const accent = document.getElementById("hmHeroAccent");
    const subtitle = document.getElementById("hmHeroSubtitle");
    const chipsWrap = document.getElementById("hmHeroChips");
    const primaryCta = document.getElementById("hmHeroPrimaryCta");
    const img = document.getElementById("hmHeroImg");
    const badgeTitle = document.getElementById("hmBadgeTitle");
    const badgeSub = document.getElementById("hmBadgeSub");
    const dockTitle = document.getElementById("hmDockTitle");
    const dockDesc = document.getElementById("hmDockDesc");
    const dockLink = document.getElementById("hmDockLink");
    const heroArea = document.querySelector(".hm-hero");

    if (!pills.length || !accent || !img) return;

    const data = {
        aviation: {
            accent: "Aviation & Hospitality",
            color: "#e01923",
            subtitle: "Cabin Crew, Airport Ground Staff & Hospitality programs with grooming, mock interviews, and Pay After Placement support.",
            chips: [
                { icon: "fa-plane-departure", text: "Cabin Crew & Ground Staff" },
                { icon: "fa-shield-halved", text: "Pay After Placement" },
                { icon: "fa-user-tie", text: "Airline Interview Prep" }
            ],
            ctaText: "Explore Aviation",
            ctaHref: "aviation.html",
            img: "images/Smiling Airline Crew at the Airport.png",
            alt: "Skillam Aviation and Cabin Crew Training",
            badgeTitle: "95% Support",
            badgeSub: "Airline Placements",
            dockTitle: "Aviation Academy",
            dockDesc: "6–12 Months • Delhi & Kanpur",
            dockHref: "aviation.html"
        },
        language: {
            accent: "Spoken English & Fluency",
            color: "#0284c7",
            subtitle: "Build natural fluency, confident public speaking, business communication, and IELTS readiness with live speaking labs.",
            chips: [
                { icon: "fa-comments", text: "Daily Speaking Practice" },
                { icon: "fa-microphone-lines", text: "Public Speaking & GD" },
                { icon: "fa-briefcase", text: "Corporate Communication" }
            ],
            ctaText: "Explore Language",
            ctaHref: "english.html",
            img: "images/english-hero.jpg",
            alt: "Skillam English Language and Communication Session",
            badgeTitle: "10,000+",
            badgeSub: "Confident Speakers",
            dockTitle: "Language Academy",
            dockDesc: "3–6 Months • Beginner to Pro",
            dockHref: "english.html"
        },
        computer: {
            accent: "Computer & IT Skills",
            color: "#0b1f3a",
            subtitle: "100% practical lab training in MS Office, Advanced Excel, Web Design, Programming, and IT fundamentals for modern careers.",
            chips: [
                { icon: "fa-laptop-code", text: "100% Practical Labs" },
                { icon: "fa-table", text: "MS Office & Adv. Excel" },
                { icon: "fa-code", text: "Web & Programming" }
            ],
            ctaText: "Explore Computer",
            ctaHref: "computer.html",
            img: "images/computer-hero.jpg",
            alt: "Skillam Computer and IT Practical Lab",
            badgeTitle: "100% Lab",
            badgeSub: "Hands-On Training",
            dockTitle: "Computer & IT Academy",
            dockDesc: "3–12 Months • Job-Ready IT",
            dockHref: "computer.html"
        }
    };

    const keys = ["aviation", "language", "computer"];
    let currentIdx = 0;
    let paused = false;

    function activate(key) {
        const item = data[key];
        if (!item) return;

        pills.forEach(p => {
            const active = p.dataset.academy === key;
            p.classList.toggle("active", active);
            p.setAttribute("aria-pressed", String(active));
        });

        accent.textContent = item.accent;
        accent.style.color = item.color;
        if (subtitle) subtitle.textContent = item.subtitle;

        if (chipsWrap) {
            chipsWrap.innerHTML = item.chips
                .map(c => `<span class="hm-chip"><i class="fas ${c.icon}"></i> ${c.text}</span>`)
                .join("");
        }

        if (primaryCta) {
            primaryCta.textContent = item.ctaText;
            primaryCta.href = item.ctaHref;
        }

        img.style.opacity = "0.55";
        setTimeout(() => {
            img.src = item.img;
            img.alt = item.alt;
            img.style.opacity = "1";
        }, 160);

        if (badgeTitle) badgeTitle.textContent = item.badgeTitle;
        if (badgeSub) badgeSub.textContent = item.badgeSub;
        if (dockTitle) dockTitle.textContent = item.dockTitle;
        if (dockDesc) dockDesc.textContent = item.dockDesc;
        if (dockLink) dockLink.href = item.dockHref;
    }

    pills.forEach((pill, i) => {
        pill.addEventListener("click", () => {
            paused = true;
            currentIdx = i;
            activate(pill.dataset.academy);
        });
    });

    if (heroArea) {
        heroArea.addEventListener("mouseenter", () => { paused = true; });
        heroArea.addEventListener("mouseleave", () => { paused = false; });
    }

    if (!window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
        setInterval(() => {
            if (paused) return;
            currentIdx = (currentIdx + 1) % keys.length;
            activate(keys[currentIdx]);
        }, 4500);
    }
}

/* 2. Interactive Course Explorer */
function initHomeCourseExplorer() {
    const grid = document.getElementById("hmCoursesGrid");
    const tabs = document.querySelectorAll(".hm-filter-tab");
    const searchInput = document.getElementById("hmCourseSearch");
    if (!grid || !tabs.length) return;

    const courses = [
        {
            cat: "aviation",
            label: "Aviation",
            duration: "6–12 Months",
            title: "Cabin Crew & Air Hostess",
            desc: "In-flight safety, grooming, hospitality, and airline interview mastery.",
            url: "aviation.html#cabin",
            formVal: "Cabin Crew Training"
        },
        {
            cat: "aviation",
            label: "Aviation",
            duration: "6–9 Months",
            title: "Airport Ground Staff & AO/CS",
            desc: "Check-in, boarding, baggage handling, and airport customer operations.",
            url: "aviation.html#ground",
            formVal: "Ground Staff Training"
        },
        {
            cat: "aviation",
            label: "Aviation",
            duration: "6 Months",
            title: "Hospitality & Travel Mgmt",
            desc: "Hotel operations, guest relations, and tourism service excellence.",
            url: "aviation.html#hospitality",
            formVal: "Hospitality Training"
        },
        {
            cat: "language",
            label: "Language",
            duration: "3–6 Months",
            title: "Spoken English & Fluency",
            desc: "Daily speaking labs, pronunciation, grammar, and confidence building.",
            url: "english.html",
            formVal: "English Language"
        },
        {
            cat: "language",
            label: "Language",
            duration: "2–4 Months",
            title: "Business English & IELTS",
            desc: "Corporate communication, GD/PI readiness, and IELTS test prep.",
            url: "english.html",
            formVal: "English Language"
        },
        {
            cat: "computer",
            label: "Computer",
            duration: "3 Months",
            title: "Basic Computer & Office Suite",
            desc: "MS Word, Excel, PowerPoint, internet, and practical office skills.",
            url: "computer.html#basic",
            formVal: "Basic Computer"
        },
        {
            cat: "computer",
            label: "Computer",
            duration: "6–12 Months",
            title: "Advanced Computer & IT",
            desc: "Advanced Excel, programming, web design, and IT career skills.",
            url: "computer.html#advanced",
            formVal: "Advanced Computer"
        }
    ];

    let activeFilter = "all";
    let searchTerm = "";

    function render() {
        const filtered = courses.filter(c => {
            const matchCat = activeFilter === "all" || c.cat === activeFilter;
            const matchQuery = !searchTerm ||
                c.title.toLowerCase().includes(searchTerm) ||
                c.desc.toLowerCase().includes(searchTerm) ||
                c.label.toLowerCase().includes(searchTerm);
            return matchCat && matchQuery;
        });

        if (!filtered.length) {
            grid.innerHTML = `<div style="grid-column:1/-1; text-align:center; padding:32px; color:#475569;">No matching courses found. Try clearing your search.</div>`;
            return;
        }

        grid.innerHTML = filtered.map(c => `
            <article class="hm-course-card">
                <div class="hm-course-top">
                    <span class="hm-course-cat hm-course-cat--${c.cat}">${c.label}</span>
                    <span class="hm-course-dur"><i class="far fa-clock"></i> ${c.duration}</span>
                </div>
                <h3>${c.title}</h3>
                <p>${c.desc}</p>
                <div class="hm-course-actions">
                    <a href="${c.url}" class="sk-btn sk-btn--outline sk-btn--sm" style="flex:1;">Details</a>
                    <button type="button" class="sk-btn sk-btn--primary sk-btn--sm js-hm-enquire" data-course="${c.formVal}" style="flex:1;">Enquire</button>
                </div>
            </article>
        `).join("");

        grid.querySelectorAll(".js-hm-enquire").forEach(btn => {
            btn.addEventListener("click", () => {
                const select = document.getElementById("course");
                const contact = document.getElementById("contact");
                if (select) {
                    const val = btn.dataset.course;
                    const opt = Array.from(select.options).find(o => o.value === val);
                    if (opt) select.value = val;
                }
                if (contact) contact.scrollIntoView({ behavior: "smooth" });
            });
        });
    }

    tabs.forEach(tab => {
        tab.addEventListener("click", () => {
            tabs.forEach(t => t.classList.remove("active"));
            tab.classList.add("active");
            activeFilter = tab.dataset.filter || "all";
            render();
        });
    });

    if (searchInput) {
        searchInput.addEventListener("input", e => {
            searchTerm = e.target.value.trim().toLowerCase();
            render();
        });
    }

    render();
}

/* 3. Interactive Student Journey */
function initHomeJourney() {
    const btns = document.querySelectorAll(".hm-step-btn");
    const img = document.getElementById("hmJourneyImg");
    const title = document.getElementById("hmJourneyTitle");
    const desc = document.getElementById("hmJourneyDesc");
    if (!btns.length || !img || !title || !desc) return;

    const steps = {
        1: {
            img: "images/front Air h.webp",
            title: "1. Free Career Counselling",
            desc: "Meet our mentors in Delhi or Kanpur to match your strengths with Aviation, Spoken English, or Computer tracks."
        },
        2: {
            img: "images/computer-hero.jpg",
            title: "2. 100% Practical Training",
            desc: "Learn through live speaking clubs, grooming studios, cabin simulations, and hands-on computer labs."
        },
        3: {
            img: "images/english-hero.jpg",
            title: "3. Mock Interviews & Grooming",
            desc: "Sharpen your body language, English fluency, and HR answers with real airline & corporate panels."
        },
        4: {
            img: "images/Smiling Airline Crew at the Airport.png",
            title: "4. Placement Assistance",
            desc: "Get dedicated interview scheduling, resume support, and Pay After Placement guidance for eligible tracks."
        }
    };

    btns.forEach(btn => {
        btn.addEventListener("click", () => {
            btns.forEach(b => b.classList.remove("active"));
            btn.classList.add("active");
            const data = steps[btn.dataset.step];
            if (!data) return;
            img.src = data.img;
            title.textContent = data.title;
            desc.textContent = data.desc;
        });
    });
}

/* 4. Interactive Campus Switcher */
function initHomeCampusSwitcher() {
    const tabs = document.querySelectorAll(".hm-campus-tab");
    const map = document.getElementById("hmCampusMap");
    const name = document.getElementById("hmCampusName");
    const address = document.getElementById("hmCampusAddress");
    const phone = document.getElementById("hmCampusPhone");
    if (!tabs.length || !map) return;

    const campuses = {
        delhi: {
            map: "https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3502.3544868518443!2d77.02373029678955!3d28.619135999999994!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x390d05eb7542b41b%3A0xda54a26bb29a46f0!2sSkillam%20Education%20and%20Technology!5e0!3m2!1sen!2sin!4v1744286611968!5m2!1sen!2sin",
            name: "Delhi Campus — Dwarka Mor",
            address: "Metro Pillar No. 796, Dwarka Mor, Plot No. 456 1st Floor, New Delhi, Delhi 110078",
            phone: "011-4506 6413, +91 81308 46706"
        },
        kanpur: {
            map: "https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3572.916074614512!2d80.29815247525411!3d26.42618477694054!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x399c47c7c6c274c7%3A0x96246d0cd5a59170!2sSkillam%20Education%20and%20Technology!5e0!3m2!1sen!2sin!4v1759064351138!5m2!1sen!2sin",
            name: "Kanpur Campus — Barra",
            address: "Ground Floor, C-915, Thana Road, near Little Gems School, New, Barra, Kanpur, Uttar Pradesh 208027",
            phone: "011-4506 6413, +91 88400 32052"
        }
    };

    tabs.forEach(tab => {
        tab.addEventListener("click", () => {
            tabs.forEach(t => t.classList.remove("active"));
            tab.classList.add("active");
            const c = campuses[tab.dataset.campus];
            if (!c) return;
            map.src = c.map;
            if (name) name.textContent = c.name;
            if (address) address.textContent = c.address;
            if (phone) phone.textContent = c.phone;
        });
    });
}
