document.addEventListener('DOMContentLoaded', function() {
    // Typewriter animation
    const typewriter = document.querySelector('.typewriter');
    if (typewriter) {
        const words = typewriter.dataset.words.split(',');
        let currentWordIndex = 0;
        let currentCharIndex = 0;
        let isDeleting = false;
        
        function type() {
            const currentWord = words[currentWordIndex];
            
            if (isDeleting) {
                typewriter.textContent = currentWord.substring(0, currentCharIndex - 1);
                currentCharIndex--;
            } else {
                typewriter.textContent = currentWord.substring(0, currentCharIndex + 1);
                currentCharIndex++;
            }
            
            let typeSpeed = isDeleting ? 50 : 100;
            
            if (!isDeleting && currentCharIndex === currentWord.length) {
                typeSpeed = 2000;
                isDeleting = true;
            } else if (isDeleting && currentCharIndex === 0) {
                isDeleting = false;
                currentWordIndex = (currentWordIndex + 1) % words.length;
                typeSpeed = 500;
            }
            
            setTimeout(type, typeSpeed);
        }
        
        type();
    }
});