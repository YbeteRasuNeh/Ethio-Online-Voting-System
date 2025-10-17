document.addEventListener('DOMContentLoaded', () => {
    let translations = {};
    const languageSwitcherButton = document.querySelector('.language-switcher button');
    const languageDropdown = document.querySelector('.language-dropdown');

    if (languageSwitcherButton && languageDropdown) {
        languageSwitcherButton.addEventListener('click', (event) => {
            event.stopPropagation();
            languageDropdown.style.display = languageDropdown.style.display === 'block' ? 'none' : 'block';
        });
    }

    // Hide dropdown when user clicks 
    document.addEventListener('click', () => {
        if (languageDropdown) {
            languageDropdown.style.display = 'none';
        }
    });
    const setLanguage = (lang) => {
        document.querySelectorAll('[data-translate-key]').forEach(element => {
            const key = element.getAttribute('data-translate-key');
            if (translations[lang] && translations[lang][key]) {
                element.textContent = translations[lang][key];
            }
        });

        if (languageSwitcherButton && translations[lang] && translations[lang]['lang_button']) {
            languageSwitcherButton.innerHTML = `<i class="fas fa-globe"></i> ${translations[lang]['lang_button']} <i class="fas fa-caret-down"></i>`;
        }

        document.body.className = ''; // Clear previous language classes
        document.body.classList.add(`lang-${lang}`);
        localStorage.setItem('selectedLanguage', lang);
    };


    async function initializeTranslations() {
        try {
            const response = await fetch('languages.json');
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            translations = await response.json();
            const savedLang = localStorage.getItem('selectedLanguage') || 'en';
            setLanguage(savedLang);

        } catch (error) {
            console.error('Could not load or apply translations:', error);
        }
    }

    window.changeLanguage = (lang) => {
        setLanguage(lang);
    };
    initializeTranslations();
});