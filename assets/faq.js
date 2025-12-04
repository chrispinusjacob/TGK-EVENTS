document.addEventListener('DOMContentLoaded', function() {
    // FAQ Accordion
    document.querySelectorAll('.faq-question').forEach(btn => {
        btn.addEventListener('click', function() {
            const answer = this.nextElementSibling;
            const icon = this.querySelector('span');
            const isOpen = !answer.hidden;
            
            // Close all other FAQs
            document.querySelectorAll('.faq-answer').forEach(a => {
                if (a !== answer) {
                    a.hidden = true;
                }
            });
            document.querySelectorAll('.faq-question span').forEach(s => {
                if (s !== icon) s.textContent = '+';
            });
            
            // Toggle current FAQ
            if (!isOpen) {
                answer.hidden = false;
                icon.textContent = '×';
            } else {
                answer.hidden = true;
                icon.textContent = '+';
            }
        });
    });
});