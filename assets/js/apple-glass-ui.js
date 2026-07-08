// Apple Glassmorphism UI Transformations
document.addEventListener('DOMContentLoaded', () => {
    
    // 1. Generate Floating Glass Bottom Navigation on Mobile (DISABLED to avoid double nav)
    function generateBottomNav() {
        // Disabled: The app already has includes/bottom_nav.php which handles role-based routing and Menu toggle.
    }

    // 2. Transform standard tables into Mobile Rounded Cards
    function transformTables() {
        if (window.innerWidth > 768) return;
        
        const tables = document.querySelectorAll('table:not(.no-mobile-transform)');
        tables.forEach(table => {
            const headers = Array.from(table.querySelectorAll('thead th')).map(th => th.innerText.trim());
            const rows = Array.from(table.querySelectorAll('tbody tr'));
            
            if (rows.length === 0 || rows[0].querySelectorAll('td').length === 1) return; // Skip empty tables
            
            const cardContainer = document.createElement('div');
            cardContainer.className = 'mobile-card-list space-y-4';
            
            rows.forEach(row => {
                const cells = Array.from(row.querySelectorAll('td'));
                const card = document.createElement('div');
                card.className = 'glass-card p-4 rounded-[24px] relative overflow-hidden';
                
                let cardHtml = '<div class="flex flex-col gap-2">';
                cells.forEach((cell, index) => {
                    if (index >= headers.length) return;
                    const header = headers[index] || '';
                    
                    // Style first item as title
                    if (index === 0) {
                        cardHtml += `<div class="font-bold text-lg text-gray-900">${cell.innerHTML}</div>`;
                    } else if (header.toLowerCase().includes('action')) {
                        cardHtml += `<div class="mt-3 pt-3 border-t border-gray-100 flex gap-2 justify-end">${cell.innerHTML}</div>`;
                    } else {
                        cardHtml += `<div class="flex justify-between items-center text-sm"><span class="text-gray-500 font-medium">${header}</span><span class="text-gray-800 text-right font-medium">${cell.innerHTML}</span></div>`;
                    }
                });
                cardHtml += '</div>';
                card.innerHTML = cardHtml;
                cardContainer.appendChild(card);
            });
            
            // Hide original table, insert cards
            table.style.display = 'none';
            table.parentNode.insertBefore(cardContainer, table.nextSibling);
        });
    }

    // 3. Smooth Page Transitions
    document.body.style.opacity = '0';
    document.body.style.transition = 'opacity 0.4s ease';
    requestAnimationFrame(() => {
        document.body.style.opacity = '1';
    });

    // Run functions
    generateBottomNav();
    transformTables();
    
    // Listen for resize
    window.addEventListener('resize', () => {
        // Disabled bottom nav regeneration
    });
});
