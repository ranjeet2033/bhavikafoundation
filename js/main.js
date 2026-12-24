document.addEventListener('DOMContentLoaded', () => {
    // 1. Sticky Navbar on Scroll
    const navbar = document.querySelector('.navbar-custom');
    if (navbar) {
        window.addEventListener('scroll', () => {
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
    }

    // 2. Animated Stats Counter (for verified database counters)
    const stats = document.querySelectorAll('.stat-number');
    if (stats.length > 0) {
        const countUp = (element) => {
            const target = +element.getAttribute('data-target');
            const suffix = element.getAttribute('data-suffix') || '';
            if (target <= 0) {
                element.textContent = '0' + suffix;
                return;
            }
            const duration = 1200;
            const step = 25;
            const increment = Math.max(1, target / (duration / step));
            let current = 0;

            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    element.textContent = target.toLocaleString('en-IN') + suffix;
                    clearInterval(timer);
                } else {
                    element.textContent = Math.floor(current).toLocaleString('en-IN') + suffix;
                }
            }, step);
        };

        const statsObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    countUp(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.05 });

        stats.forEach(stat => statsObserver.observe(stat));
    }

    // 3. Footer Newsletter AJAX Submit
    const newsletterForm = document.getElementById('newsletterForm');
    const newsletterFeedback = document.getElementById('newsletterFeedback');
    if (newsletterForm && newsletterFeedback) {
        newsletterForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(newsletterForm);
            try {
                const res = await fetch(newsletterForm.getAttribute('action') || 'newsletter-subscribe.php', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: formData
                });
                const data = await res.json();
                newsletterFeedback.classList.remove('d-none', 'text-danger', 'text-accent-green');
                newsletterFeedback.classList.add(data.ok ? 'text-accent-green' : 'text-danger');
                newsletterFeedback.textContent = data.message || 'Subscribed.';
                if (data.ok) {
                    newsletterForm.reset();
                }
            } catch (err) {
                newsletterFeedback.classList.remove('d-none');
                newsletterFeedback.classList.add('text-danger');
                newsletterFeedback.textContent = 'Connection error. Please try again.';
            }
        });
    }
});
