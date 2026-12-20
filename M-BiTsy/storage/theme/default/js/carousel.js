<script>
(function () {
    const root = document.getElementById('posterCarousel');
    if (!root) return;

    const track = root.querySelector('.carousel-track');
    const slides = Array.from(root.querySelectorAll('.carousel-slide'));
    const prevBtn = root.querySelector('.carousel-btn.prev');
    const nextBtn = root.querySelector('.carousel-btn.next');

    if (!track || slides.length === 0) return;

    let index = 0;

    function visibleCount() {
        const w = window.innerWidth;
        if (w <= 550) return 2;
        if (w <= 800) return 3;
        if (w <= 1100) return 4;
        return 5; // default show 5
    }

    function maxIndex() {
        return Math.max(0, slides.length - visibleCount());
    }

    function update() {
        const slideWidth = slides[0].getBoundingClientRect().width;
        const gap = 12;
        const offset = index * (slideWidth + gap);
        track.style.transform = `translateX(-${offset}px)`;
    }

    prevBtn.addEventListener('click', () => {
        index = index <= 0 ? maxIndex() : index - 1;
        update();
    });

    nextBtn.addEventListener('click', () => {
        index = index >= maxIndex() ? 0 : index + 1;
        update();
    });

    window.addEventListener('resize', () => {
        if (index > maxIndex()) index = maxIndex();
        update();
    });

    // Optional: autoplay every 4 seconds
    setInterval(() => {
        index = index >= maxIndex() ? 0 : index + 1;
        update();
    }, 4000);

    update();
})();
</script>