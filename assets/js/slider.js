document.addEventListener('DOMContentLoaded', function() {
    const wrappers = document.querySelectorAll('.anatomy-slider-wrapper');
    
    wrappers.forEach(wrapper => {
        const container = wrapper.closest('.anatomy-slider-container');
        if (!container) return;

        const prevBtn = container.querySelector('.prev-btn');
        const nextBtn = container.querySelector('.next-btn');
        const dotsContainer = container.querySelector('.anatomy-slider-dots');
        
        const cards = wrapper.querySelectorAll('.anatomy-card');
        const totalCards = cards.length;
        if (totalCards === 0) return;

        // Generate dots if dots container exists
        if (dotsContainer) {
            dotsContainer.innerHTML = '';
            for (let i = 0; i < totalCards; i++) {
                const dot = document.createElement('div');
                dot.classList.add('anatomy-dot');
                if (i === 0) dot.classList.add('active');
                dot.addEventListener('click', () => {
                    const card = cards[i];
                    if (card) {
                        wrapper.scrollTo({
                            left: card.offsetLeft - wrapper.offsetLeft,
                            behavior: 'smooth'
                        });
                    }
                });
                dotsContainer.appendChild(dot);
            }
        }

        function updateSliderState() {
            const scrollLeft = wrapper.scrollLeft;
            const maxScroll = wrapper.scrollWidth - wrapper.clientWidth;
            
            // Update button disabled state
            if (prevBtn) prevBtn.disabled = scrollLeft <= 5;
            if (nextBtn) nextBtn.disabled = scrollLeft >= maxScroll - 5;
            
            // Sync active dot based on closest card in view
            if (dotsContainer) {
                const dots = dotsContainer.querySelectorAll('.anatomy-dot');
                let activeIndex = 0;
                let minDistance = Infinity;
                
                cards.forEach((card, index) => {
                    const cardCenter = card.offsetLeft + card.clientWidth / 2;
                    const wrapperCenter = wrapper.scrollLeft + wrapper.clientWidth / 2;
                    const distance = Math.abs(cardCenter - wrapperCenter);
                    
                    if (distance < minDistance) {
                        minDistance = distance;
                        activeIndex = index;
                    }
                });
                
                dots.forEach((dot, index) => {
                    if (index === activeIndex) {
                        dot.classList.add('active');
                    } else {
                        dot.classList.remove('active');
                    }
                });
            }
        }
        
        // Listeners
        wrapper.addEventListener('scroll', updateSliderState);
        window.addEventListener('resize', updateSliderState);
        
        // Initial setup
        setTimeout(updateSliderState, 150);
        
        // Button actions
        if (prevBtn) {
            prevBtn.addEventListener('click', () => {
                const card = wrapper.querySelector('.anatomy-card');
                const cardWidth = card ? card.clientWidth + 24 : 320; // card width + gap
                wrapper.scrollBy({ left: -cardWidth, behavior: 'smooth' });
            });
        }
        
        if (nextBtn) {
            nextBtn.addEventListener('click', () => {
                const card = wrapper.querySelector('.anatomy-card');
                const cardWidth = card ? card.clientWidth + 24 : 320; // card width + gap
                wrapper.scrollBy({ left: cardWidth, behavior: 'smooth' });
            });
        }
    });

    // Initialize Player Sliders
    const playerWrappers = document.querySelectorAll('.player-slider-wrapper');
    
    playerWrappers.forEach(wrapper => {
        const container = wrapper.closest('.player-slider-container');
        if (!container) return;

        const prevBtn = container.querySelector('.prev-btn');
        const nextBtn = container.querySelector('.next-btn');
        const dotsContainer = container.querySelector('.player-slider-dots');
        
        function getVisibleCards() {
            return Array.from(wrapper.querySelectorAll('.player-showcase-card')).filter(card => card.style.display !== 'none');
        }
        
        let lastVisibleCount = -1;
        
        function updateSliderState() {
            const cards = getVisibleCards();
            const totalCards = cards.length;
            
            // Regenerate dots only if the count of visible cards changed
            if (dotsContainer && lastVisibleCount !== totalCards) {
                dotsContainer.innerHTML = '';
                for (let i = 0; i < totalCards; i++) {
                    const dot = document.createElement('div');
                    dot.classList.add('player-dot');
                    dot.addEventListener('click', () => {
                        const card = cards[i];
                        if (card) {
                            wrapper.scrollTo({
                                left: card.offsetLeft - wrapper.offsetLeft,
                                behavior: 'smooth'
                            });
                        }
                    });
                    dotsContainer.appendChild(dot);
                }
                lastVisibleCount = totalCards;
            }

            const scrollLeft = wrapper.scrollLeft;
            const maxScroll = wrapper.scrollWidth - wrapper.clientWidth;
            
            if (prevBtn) prevBtn.disabled = scrollLeft <= 5 || totalCards <= 1;
            if (nextBtn) nextBtn.disabled = scrollLeft >= maxScroll - 5 || totalCards <= 1;
            
            if (dotsContainer && totalCards > 0) {
                const dots = dotsContainer.querySelectorAll('.player-dot');
                let activeIndex = 0;
                let minDistance = Infinity;
                
                cards.forEach((card, index) => {
                    const cardCenter = card.offsetLeft + card.clientWidth / 2;
                    const wrapperCenter = wrapper.scrollLeft + wrapper.clientWidth / 2;
                    const distance = Math.abs(cardCenter - wrapperCenter);
                    
                    if (distance < minDistance) {
                        minDistance = distance;
                        activeIndex = index;
                    }
                });
                
                dots.forEach((dot, index) => {
                    if (index === activeIndex) {
                        dot.classList.add('active');
                    } else {
                        dot.classList.remove('active');
                    }
                });
            }
        }
        
        wrapper.addEventListener('scroll', updateSliderState);
        window.addEventListener('resize', updateSliderState);
        
        // Initial setup
        setTimeout(updateSliderState, 150);
        
        if (prevBtn) {
            prevBtn.addEventListener('click', () => {
                const cards = getVisibleCards();
                if (cards.length > 0) {
                    const cardWidth = cards[0].clientWidth + 24;
                    wrapper.scrollBy({ left: -cardWidth, behavior: 'smooth' });
                }
            });
        }
        
        if (nextBtn) {
            nextBtn.addEventListener('click', () => {
                const cards = getVisibleCards();
                if (cards.length > 0) {
                    const cardWidth = cards[0].clientWidth + 24;
                    wrapper.scrollBy({ left: cardWidth, behavior: 'smooth' });
                }
            });
        }
    });
});
