document.addEventListener('DOMContentLoaded', () => {
    const menuToggle = document.querySelector('.menu-toggle');
    const navLinks = document.querySelector('.nav-links');

    if (menuToggle && navLinks) {
        menuToggle.addEventListener('click', () => {
            navLinks.classList.toggle('active');
        });
    }

    const electionEndDate = new Date("December 5, 2024 18:00:00").getTime();
    const daysEl = document.querySelector('.timer-unit .number:nth-child(1)');
    const hoursEl = document.querySelector('.countdown-timer .timer-unit:nth-child(2) .number');
    const minutesEl = document.querySelector('.countdown-timer .timer-unit:nth-child(3) .number');
    const secondsEl = document.querySelector('.countdown-timer .timer-unit:nth-child(4) .number');
    const countdownContainer = document.querySelector('.countdown-timer');

    const countdownInterval = setInterval(() => {
        const now = new Date().getTime();
        const distance = electionEndDate - now;

        if (distance < 0) {
            clearInterval(countdownInterval);
            if (countdownContainer) {
                countdownContainer.innerHTML = "<h3 style='font-size: 1.5rem;'>The voting period has ended.</h3>";
            }
            return;
        }

        const days = Math.floor(distance / (1000 * 60 * 60 * 24));
        const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((distance % (1000 * 60)) / 1000);

        if (daysEl) daysEl.innerHTML = days < 10 ? '0' + days : days;
        if (hoursEl) hoursEl.innerHTML = hours < 10 ? '0' + hours : hours;
        if (minutesEl) minutesEl.innerHTML = minutes < 10 ? '0' + minutes : minutes;
        if (secondsEl) secondsEl.innerHTML = seconds < 10 ? '0' + seconds : seconds;

    }, 1000);
});