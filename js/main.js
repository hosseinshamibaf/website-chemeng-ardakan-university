document.addEventListener("DOMContentLoaded", () => {
  const menuButton = document.querySelector(".menu-toggle");
  const nav = document.querySelector(".main-nav");

  menuButton?.addEventListener("click", () => {
    const isOpen = nav.classList.toggle("open");
    menuButton.setAttribute("aria-expanded", String(isOpen));
  });

  nav?.querySelectorAll("a").forEach(link => {
    link.addEventListener("click", () => {
      nav.classList.remove("open");
      menuButton?.setAttribute("aria-expanded", "false");
    });
  });

  // Reveal sections as they enter the viewport.
  const revealItems = document.querySelectorAll(".reveal");
  if ("IntersectionObserver" in window) {
    const observer = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add("is-visible");
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });
    revealItems.forEach(item => observer.observe(item));
  } else {
    revealItems.forEach(item => item.classList.add("is-visible"));
  }

  // Show the floating inquiry link after the hero section.
  const floatingCta = document.querySelector(".floating-cta");
  const hero = document.querySelector(".hero");
  if ("IntersectionObserver" in window && hero && floatingCta) {
    const heroObserver = new IntersectionObserver(([entry]) => {
      floatingCta.classList.toggle("visible", !entry.isIntersecting);
    }, { threshold: 0.15 });
    heroObserver.observe(hero);
  }

  // Front-end demo only. Connect this form to a backend before publishing.
  const form = document.getElementById("inquiryForm");
  const notice = document.getElementById("formNotice");
  form?.addEventListener("submit", event => {
    event.preventDefault();
    const data = new FormData(form);
    const name = String(data.get("name") || "").trim();
    const phone = String(data.get("phone") || "").trim();
    const phoneDigits = phone.replace(/[^\d+]/g, "");

    if (name.length < 3) {
      notice.textContent = "لطفاً نام و نام خانوادگی را به‌درستی وارد کنید.";
      notice.classList.add("notice-error");
      form.elements.name.focus();
      return;
    }
    if (phoneDigits.replace(/\D/g, "").length < 10) {
      notice.textContent = "لطفاً یک شماره تماس معتبر وارد کنید.";
      notice.classList.add("notice-error");
      form.elements.phone.focus();
      return;
    }

    notice.classList.remove("notice-error");
    notice.textContent = "اعتبارسنجی فرم انجام شد. برای دریافت واقعی درخواست‌ها، فرم باید به بک‌اند یا سرویس ثبت سفارش متصل شود.";
  });
});
