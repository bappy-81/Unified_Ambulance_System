document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('.app-nav-toggle');
    const navigation = document.getElementById('app-navigation');

    if (toggle && navigation) {
        const closeNavigation = () => {
            toggle.setAttribute('aria-expanded', 'false');
            navigation.classList.remove('is-open');
        };

        toggle.addEventListener('click', () => {
            const isExpanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!isExpanded));
            navigation.classList.toggle('is-open', !isExpanded);
        });

        navigation.addEventListener('click', (event) => {
            if (event.target instanceof Element && event.target.closest('a')) {
                closeNavigation();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
                closeNavigation();
                toggle.focus();
            }
        });
    }

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('.password-toggle').forEach((button) => {
        button.addEventListener('click', () => {
            const field = button.closest('.password-field');
            const input = field?.querySelector('input');
            if (!input) {
                return;
            }

            const isVisible = input.type === 'password';
            input.type = isVisible ? 'text' : 'password';
            button.setAttribute('aria-label', isVisible ? 'Hide password' : 'Show password');
            button.setAttribute('aria-pressed', String(isVisible));
            button.classList.toggle('is-visible', isVisible);
        });
    });

    // --- Dark & Light Theme Mode Handler ---
    (() => {
        const applyTheme = (theme) => {
            document.documentElement.setAttribute('data-theme', theme);
            if (theme === 'dark') {
                document.documentElement.classList.add('dark-theme');
            } else {
                document.documentElement.classList.remove('dark-theme');
            }

            try {
                localStorage.setItem('ueas-theme', theme);
                document.cookie = `ueas_theme=${theme};path=/;max-age=31536000;SameSite=Lax`;
            } catch (e) {}

            const metaTheme = document.querySelector('meta[name="theme-color"]');
            if (metaTheme) {
                metaTheme.setAttribute('content', theme === 'dark' ? '#0b1120' : '#f8fafc');
            }

            document.querySelectorAll('.theme-toggle-btn').forEach((btn) => {
                btn.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');
                btn.setAttribute('title', theme === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode');
            });
        };

        const currentTheme = document.documentElement.getAttribute('data-theme') ||
            localStorage.getItem('ueas-theme') ||
            (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');

        applyTheme(currentTheme);

        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.theme-toggle-btn');
            if (!btn) return;
            const now = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            applyTheme(now);
        });

        if (window.matchMedia) {
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
                if (!localStorage.getItem('ueas-theme')) {
                    applyTheme(e.matches ? 'dark' : 'light');
                }
            });
        }
    })();
});
