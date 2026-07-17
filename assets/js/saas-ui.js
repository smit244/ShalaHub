/* Global UI Interactions for SchoolOS */

document.addEventListener('DOMContentLoaded', () => {
    
    const getThemeKey = () => 'theme_' + (window.tenantId || 'global');

    // 1. Theme Toggler
    const initTheme = () => {
        const themeKey = getThemeKey();
        const isDark = localStorage.getItem(themeKey) === 'dark' || (!localStorage.getItem(themeKey) && window.matchMedia('(prefers-color-scheme: dark)').matches);
        if (isDark) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
        const themeSwitch = document.getElementById('switch-sun-moon');
        if (themeSwitch) themeSwitch.checked = isDark;
    };
    
    initTheme(); // Run on load

    // Initialize Lucide Icons
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
    
    // Ripple Effect for buttons
    document.querySelectorAll('.role-btn, .btn, button, .nav-item').forEach(btn => {
        btn.addEventListener('mousedown', function (e) {
            const x = e.clientX - e.target.getBoundingClientRect().left;
            const y = e.clientY - e.target.getBoundingClientRect().top;
            
            const ripple = document.createElement('span');
            ripple.style.left = `${x}px`;
            ripple.style.top = `${y}px`;
            ripple.classList.add('ripple');
            
            this.appendChild(ripple);
            setTimeout(() => {
                ripple.remove();
            }, 600);
        });
    });

    window.toggleTheme = function(forceCheckedState = null) {
        const themeKey = getThemeKey();
        const willBeDark = forceCheckedState !== null ? forceCheckedState : !document.documentElement.classList.contains('dark');
        
        if (!willBeDark) {
            document.documentElement.classList.remove('dark');
            localStorage.setItem(themeKey, 'light');
        } else {
            document.documentElement.classList.add('dark');
            localStorage.setItem(themeKey, 'dark');
        }
        
        const themeSwitch = document.getElementById('switch-sun-moon');
        if (themeSwitch && themeSwitch.checked !== willBeDark) {
            themeSwitch.checked = willBeDark;
        }
    };

    // 2. Command Palette (Ctrl + K) visual simulator & Search Logic
    const searchInputs = document.querySelectorAll('header input[type="text"]');
    
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            if(searchInputs.length > 0) {
                searchInputs[0].focus();
            }
        }
    });

    // Implement Global Search functionality
    searchInputs.forEach(input => {
        // Create results container
        const resultsContainer = document.createElement('div');
        resultsContainer.className = 'absolute top-full left-0 right-0 mt-2 bg-[var(--bg-panel)] border border-[var(--border-color)] rounded-xl shadow-glass opacity-0 invisible transition-all duration-200 z-50 overflow-hidden transform scale-95 origin-top';
        
        // Find the parent relative wrapper
        let wrapper = input.closest('.relative') || input.parentElement;
        if (wrapper) {
            if (!wrapper.classList.contains('relative')) {
                wrapper.classList.add('relative');
            }
            wrapper.appendChild(resultsContainer);
            
            let searchTimeout = null;
            input.addEventListener('input', (e) => {
                const query = e.target.value.toLowerCase().trim();
                
                if (query.length === 0) {
                    resultsContainer.classList.add('opacity-0', 'invisible', 'scale-95');
                    resultsContainer.classList.remove('opacity-100', 'visible', 'scale-100');
                    return;
                }
                
                const searchUrl = input.getAttribute('data-search-url');
                
                if (searchUrl) {
                    clearTimeout(searchTimeout);
                    searchTimeout = setTimeout(() => {
                        resultsContainer.innerHTML = '<div class="p-4 text-center text-sm text-[var(--text-muted)]"><i class="fa-solid fa-circle-notch fa-spin mr-2"></i> Searching...</div>';
                        resultsContainer.classList.remove('opacity-0', 'invisible', 'scale-95');
                        resultsContainer.classList.add('opacity-100', 'visible', 'scale-100');
                        
                        fetch(`${searchUrl}?q=${encodeURIComponent(query)}`)
                            .then(res => res.json())
                            .then(data => {
                                let resultsHTML = '<div class="p-2 space-y-1 max-h-[300px] overflow-y-auto sidebar-scroll">';
                                if (data && data.length > 0) {
                                    data.forEach(item => {
                                        resultsHTML += `
                                            <a href="${item.url}" class="flex items-center gap-3 p-2.5 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors text-[var(--text-main)]">
                                                <div class="w-8 h-8 rounded-lg bg-[var(--bg-app)] border border-[var(--border-color)] flex items-center justify-center text-[var(--text-muted)]">
                                                    ${item.icon}
                                                </div>
                                                <div class="flex-1 min-w-0">
                                                    <p class="text-sm font-semibold truncate">${item.name}</p>
                                                    <p class="text-[10px] text-[var(--text-muted)] truncate">${item.subtext}</p>
                                                </div>
                                                <i class="fa-solid fa-arrow-right text-[10px] text-[var(--text-muted)]"></i>
                                            </a>
                                        `;
                                    });
                                } else {
                                    resultsHTML += `
                                        <div class="p-6 text-center">
                                            <i class="fa-solid fa-magnifying-glass text-2xl text-[var(--text-muted)] mb-2 block opacity-50"></i>
                                            <p class="text-sm font-semibold text-[var(--text-main)]">No results found</p>
                                            <p class="text-xs text-[var(--text-muted)] mt-1">Try a different search term</p>
                                        </div>
                                    `;
                                }
                                resultsHTML += '</div>';
                                resultsContainer.innerHTML = resultsHTML;
                            })
                            .catch(() => {
                                resultsContainer.innerHTML = '<div class="p-4 text-center text-sm text-rose-500">Error fetching results</div>';
                            });
                    }, 300);
                } else {
                    // Get all sidebar links
                    const links = document.querySelectorAll('#sidebar .nav-item');
                    let resultsHTML = '<div class="p-2 space-y-1 max-h-[300px] overflow-y-auto sidebar-scroll">';
                    let matchCount = 0;
                    
                    links.forEach(link => {
                        const text = link.innerText.toLowerCase();
                        const href = link.getAttribute('href');
                        const iconHTML = link.querySelector('i')?.outerHTML || '<i class="fa-solid fa-link"></i>';
                        
                        if (text.includes(query) && href && href !== '#') {
                            matchCount++;
                            resultsHTML += `
                                <a href="${href}" class="flex items-center gap-3 p-2.5 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors text-[var(--text-main)]">
                                    <div class="w-8 h-8 rounded-lg bg-[var(--bg-app)] border border-[var(--border-color)] flex items-center justify-center text-[var(--text-muted)]">
                                        ${iconHTML}
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-semibold truncate">${link.innerText}</p>
                                        <p class="text-[10px] text-[var(--text-muted)] truncate">Go to ${link.innerText}</p>
                                    </div>
                                    <i class="fa-solid fa-arrow-right text-[10px] text-[var(--text-muted)]"></i>
                                </a>
                            `;
                        }
                    });
                    
                    if (matchCount === 0) {
                        resultsHTML += `
                            <div class="p-6 text-center">
                                <i class="fa-solid fa-magnifying-glass text-2xl text-[var(--text-muted)] mb-2 block opacity-50"></i>
                                <p class="text-sm font-semibold text-[var(--text-main)]">No results found</p>
                                <p class="text-xs text-[var(--text-muted)] mt-1">Try a different search term</p>
                            </div>
                        `;
                    }
                    
                    resultsHTML += '</div>';
                    resultsContainer.innerHTML = resultsHTML;
                    
                    resultsContainer.classList.remove('opacity-0', 'invisible', 'scale-95');
                    resultsContainer.classList.add('opacity-100', 'visible', 'scale-100');
                }
            });
            
            // Hide on outside click
            document.addEventListener('click', (e) => {
                if (!wrapper.contains(e.target)) {
                    resultsContainer.classList.add('opacity-0', 'invisible', 'scale-95');
                    resultsContainer.classList.remove('opacity-100', 'visible', 'scale-100');
                }
            });
            
            // Show again on focus if there's text
            input.addEventListener('focus', () => {
                if (input.value.trim().length > 0) {
                    resultsContainer.classList.remove('opacity-0', 'invisible', 'scale-95');
                    resultsContainer.classList.add('opacity-100', 'visible', 'scale-100');
                }
            });
        }
    });

    // 3. Staggered Animations on initial load
    const animateElements = document.querySelectorAll('.fade-up');
    animateElements.forEach((el, index) => {
        el.classList.add('animate-slide-up');
        el.style.animationDelay = `${index * 50}ms`;
        el.style.opacity = '0'; // hide initially until animation runs
    });

    // 4. Global Top Loading Bar with Animation (PWA Tab Switch Loader)
    const setupTopLoader = () => {
        // Add Animation Styles
        if (!document.getElementById('pwa-loader-styles')) {
            const style = document.createElement('style');
            style.id = 'pwa-loader-styles';
            style.innerHTML = `
                @keyframes shimmer-loader {
                    0% { background-position: -200% 0; }
                    100% { background-position: 200% 0; }
                }
                #pwa-top-loader::after {
                    content: '';
                    position: absolute;
                    top: 0; left: 0; right: 0; bottom: 0;
                    background-image: linear-gradient(90deg, rgba(255,255,255,0) 0%, rgba(255,255,255,0.6) 50%, rgba(255,255,255,0) 100%);
                    background-size: 200% 100%;
                    animation: shimmer-loader 1.2s infinite linear;
                }
            `;
            document.head.appendChild(style);
        }

        let loader = document.getElementById('pwa-top-loader');
        if (!loader) {
            loader = document.createElement('div');
            loader.id = 'pwa-top-loader';
            loader.style.position = 'fixed';
            loader.style.top = '0';
            loader.style.left = '0';
            loader.style.height = '4px'; // Thicker for better visibility
            loader.style.backgroundColor = 'var(--theme-color, #4f46e5)';
            loader.style.zIndex = '999999';
            loader.style.width = '0%';
            // Slow, smooth CSS transition
            loader.style.transition = 'width 1s cubic-bezier(0.25, 0.8, 0.25, 1), opacity 0.4s ease';
            loader.style.boxShadow = '0 0 12px var(--theme-color, #4f46e5)';
            loader.style.borderRadius = '0 4px 4px 0';
            loader.style.overflow = 'hidden';
            loader.style.pointerEvents = 'none';
            document.body.appendChild(loader);
        }

        // On page load, complete the loader smoothly
        requestAnimationFrame(() => {
            // Give a tiny delay so the transition registers
            setTimeout(() => {
                loader.style.width = '100%';
                setTimeout(() => {
                    loader.style.opacity = '0';
                    setTimeout(() => {
                        loader.style.width = '0%';
                        loader.style.transition = 'none'; // reset without animating backwards
                    }, 400);
                }, 800);
            }, 50);
        });

        // Start animation when any navigation link is clicked
        document.addEventListener('click', (e) => {
            const link = e.target.closest('a');
            if (link) {
                const href = link.getAttribute('href');
                if (href && !href.startsWith('#') && !href.startsWith('javascript') && link.target !== '_blank') {
                    // Start loader
                    loader.style.transition = 'width 1.5s cubic-bezier(0.25, 0.8, 0.25, 1), opacity 0.3s ease';
                    loader.style.opacity = '1';
                    loader.style.width = '15%'; // Initial jump
                    
                    setTimeout(() => {
                        loader.style.width = '50%';
                    }, 200);
                    
                    setTimeout(() => {
                        loader.style.width = '85%'; // Hold at 85% until new page loads
                    }, 800); 
                }
            }
        });
    };
    
    // 5. Dashboard Sticky Header — Scroll Detection
    const setupStickyDashboardHeader = () => {
        const header = document.getElementById('dashboardHeader');
        if (!header) return;

        // Find the scrollable main container (parent of the header)
        const mainContainer = header.closest('main');
        if (!mainContainer) return;

        let lastScrollTop = 0;
        const scrollThreshold = 40;

        mainContainer.addEventListener('scroll', () => {
            const scrollTop = mainContainer.scrollTop;

            if (scrollTop > scrollThreshold) {
                if (!header.classList.contains('scrolled')) {
                    header.classList.add('scrolled');
                }
            } else {
                if (header.classList.contains('scrolled')) {
                    header.classList.remove('scrolled');
                }
            }
            lastScrollTop = scrollTop;
        }, { passive: true });
    };

    setupStickyDashboardHeader();

    // 6. Staggered Entrance Animations for Dashboard Cards
    const setupCardAnimations = () => {
        // Module Cards
        const moduleCards = document.querySelectorAll('.module-card');
        moduleCards.forEach((card, index) => {
            card.style.animationDelay = `${index * 60}ms`;
            card.classList.add('animate-in');
        });

        // Stats Cards (glass-card)
        const statCards = document.querySelectorAll('.glass-card');
        statCards.forEach((card, index) => {
            card.style.animationDelay = `${index * 80}ms`;
            card.classList.add('animate-in');
        });
    };

    setupCardAnimations();

    setupTopLoader();
});

// Mobile Sidebar Toggle (Global Scope)
window.toggleMobileSidebar = function() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    
    if (sidebar && overlay) {
        // Force the transform classes just to be safe
        if (sidebar.classList.contains('-translate-x-full')) {
            sidebar.classList.remove('-translate-x-full');
            sidebar.classList.add('translate-x-0');
            overlay.classList.remove('hidden');
        } else {
            sidebar.classList.add('-translate-x-full');
            sidebar.classList.remove('translate-x-0');
            overlay.classList.add('hidden');
        }
    } else {
        console.warn('Sidebar or Overlay not found', {sidebar, overlay});
    }
};
