// main.js - Core functionality for SAMMY_STYLEHAUS

// Wait for DOM to be fully loaded
document.addEventListener('DOMContentLoaded', function() {
    // Initialize all components
    initThemeSwitcher();
    initMobileMenu();
    initSearch();
    initCart();
    initModals();
    initProductCards();
    initArticleCards();
    initNewsletter();
    initLazyLoading();
    initSmoothScrolling();
    initCurrentYear();
    
    // Load dynamic content
    loadFeaturedProducts();
    loadLatestArticles();
    
    // Initialize performance monitoring
    initPerformanceMonitoring();
});

// ===== THEME SWITCHER =====
function initThemeSwitcher() {
    const themeToggle = document.querySelector('.theme-toggle');
    const html = document.documentElement;
    
    // Check for saved theme preference or use system preference
    const savedTheme = localStorage.getItem('theme');
    const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    
    if (savedTheme) {
        html.setAttribute('data-theme', savedTheme);
    } else if (systemPrefersDark) {
        html.setAttribute('data-theme', 'dark');
    }
    
    // Toggle theme on button click
    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            
            html.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            
            // Dispatch custom event for other components to react to theme changes
            document.dispatchEvent(new CustomEvent('themeChanged', { detail: newTheme }));
        });
    }
}

// ===== MOBILE MENU =====
function initMobileMenu() {
    const menuToggle = document.querySelector('.menu-toggle');
    const navLinks = document.getElementById('nav-links');
    
    if (menuToggle && navLinks) {
        menuToggle.addEventListener('click', () => {
            const isExpanded = menuToggle.getAttribute('aria-expanded') === 'true';
            
            menuToggle.setAttribute('aria-expanded', !isExpanded);
            navLinks.classList.toggle('active');
            menuToggle.classList.toggle('active');
            
            // Toggle body scroll when menu is open
            document.body.style.overflow = isExpanded ? '' : 'hidden';
        });
        
        // Close menu when clicking on a link
        const links = navLinks.querySelectorAll('a');
        links.forEach(link => {
            link.addEventListener('click', () => {
                menuToggle.setAttribute('aria-expanded', 'false');
                navLinks.classList.remove('active');
                menuToggle.classList.remove('active');
                document.body.style.overflow = '';
            });
        });
    }
}

// ===== SEARCH FUNCTIONALITY =====
function initSearch() {
    const searchBtn = document.querySelector('.search-btn');
    const searchOverlay = document.querySelector('.search-overlay');
    const searchForm = document.querySelector('.search-form');
    
    if (searchBtn && searchOverlay) {
        searchBtn.addEventListener('click', () => {
            const isHidden = searchOverlay.getAttribute('aria-hidden') === 'true';
            
            searchOverlay.setAttribute('aria-hidden', !isHidden);
            searchBtn.setAttribute('aria-expanded', isHidden);
            
            if (isHidden) {
                searchOverlay.querySelector('input').focus();
            }
        });
    }
    
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const searchTerm = this.querySelector('input').value.trim();
            
            if (searchTerm) {
                // In a real implementation, this would redirect to search results
                console.log('Searching for:', searchTerm);
                window.location.href = `/search?q=${encodeURIComponent(searchTerm)}`;
            }
        });
    }
}

// ===== CART FUNCTIONALITY =====
function initCart() {
    const cartBtn = document.querySelector('.cart-btn');
    const cartDrawer = document.getElementById('cart-drawer');
    const cartClose = document.querySelector('.cart-drawer .drawer-close');
    
    // Toggle cart drawer
    if (cartBtn && cartDrawer) {
        cartBtn.addEventListener('click', () => {
            const isHidden = cartDrawer.getAttribute('aria-hidden') === 'true';
            
            cartDrawer.setAttribute('aria-hidden', !isHidden);
            cartBtn.setAttribute('aria-expanded', isHidden);
            
            if (isHidden) {
                // Load cart items when opened
                loadCartItems();
            }
        });
    }
    
    // Close cart drawer
    if (cartClose) {
        cartClose.addEventListener('click', () => {
            cartDrawer.setAttribute('aria-hidden', 'true');
            cartBtn.setAttribute('aria-expanded', 'false');
        });
    }
    
    // Close when clicking outside
    if (cartDrawer) {
        cartDrawer.addEventListener('click', (e) => {
            if (e.target === cartDrawer) {
                cartDrawer.setAttribute('aria-hidden', 'true');
                if (cartBtn) {
                    cartBtn.setAttribute('aria-expanded', 'false');
                }
            }
        });
    }
}

function loadCartItems() {
    // In a real implementation, this would fetch cart data from an API
    const cartItemsContainer = document.querySelector('.cart-items');
    const cartEmpty = document.querySelector('.cart-empty');
    const cartSubtotal = document.querySelector('.cart-subtotal-amount');
    const checkoutBtn = document.querySelector('.btn-checkout');
    
    // Mock data - replace with actual API call
    const mockCart = {
        items: [],
        subtotal: 0
    };
    
    // For demo purposes, we'll use an empty cart
    if (mockCart.items.length === 0) {
        cartItemsContainer.innerHTML = '';
        cartEmpty.style.display = 'block';
        cartSubtotal.textContent = '$0.00';
        checkoutBtn.disabled = true;
    } else {
        // Render cart items
        cartEmpty.style.display = 'none';
        checkoutBtn.disabled = false;
        
        // Update cart count in header
        const cartCountElements = document.querySelectorAll('.cart-count');
        cartCountElements.forEach(el => {
            el.textContent = mockCart.items.reduce((total, item) => total + item.quantity, 0);
        });
        
        // Update subtotal
        cartSubtotal.textContent = `$${mockCart.subtotal.toFixed(2)}`;
    }
}

// ===== MODALS & DIALOGS =====
function initModals() {
    // Quick view modal
    const quickViewModal = document.getElementById('quick-view-modal');
    const quickViewTriggers = document.querySelectorAll('[data-quick-view]');
    
    if (quickViewModal) {
        // Close modal when clicking overlay or close button
        const closeButtons = quickViewModal.querySelectorAll('[data-modal-close]');
        closeButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                quickViewModal.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';
            });
        });
        
        // Close when pressing Escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && quickViewModal.getAttribute('aria-hidden') === 'false') {
                quickViewModal.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';
            }
        });
        
        // Open modal for quick view triggers
        if (quickViewTriggers.length > 0) {
            quickViewTriggers.forEach(trigger => {
                trigger.addEventListener('click', (e) => {
                    e.preventDefault();
                    const productId = trigger.dataset.productId;
                    
                    // Load product data and show modal
                    loadQuickViewProduct(productId).then(() => {
                        quickViewModal.setAttribute('aria-hidden', 'false');
                        document.body.style.overflow = 'hidden';
                    });
                });
            });
        }
    }
}

async function loadQuickViewProduct(productId) {
    // In a real implementation, this would fetch product data from an API
    const quickViewContent = document.getElementById('quick-view-content');
    
    // Show loading state
    quickViewContent.innerHTML = '<div class="loading-spinner"></div>';
    
    try {
        // Mock API call - replace with actual fetch
        // const response = await fetch(`/api/products/${productId}`);
        // const product = await response.json();
        
        // Mock product data
        const product = {
            id: productId,
            name: 'Sustainable Silk Blouse',
            price: 89.99,
            description: 'Made from 100% peace silk, this blouse is both luxurious and ethical.',
            images: [
                { src: '/package/image/Products/pexels-alisson-souto-864951-1759622.jpg', alt: 'Front view of silk blouse' },
                { src: '/package/image/Products/package/image/Products/pexels-anastasiya-gepp-654466-2065195.jpg', alt: 'Back view of silk blouse' }
            ],
            sizes: ['XS', 'S', 'M', 'L', 'XL'],
            colors: ['Ivory', 'Black', 'Emerald']
        };
        
        // Simulate network delay
        await new Promise(resolve => setTimeout(resolve, 500));
        
        // Render product quick view
        quickViewContent.innerHTML = `
            <div class="quick-view-product">
                <div class="product-gallery">
                    <div class="main-image">
                        <img src="${product.images[0].src}" alt="${product.images[0].alt}" loading="lazy">
                    </div>
                    <div class="thumbnail-images">
                        ${product.images.map(img => `
                            <img src="${img.src}" alt="${img.alt}" loading="lazy">
                        `).join('')}
                    </div>
                </div>
                <div class="product-details">
                    <h2 id="quick-view-title">${product.name}</h2>
                    <div class="price">$${product.price.toFixed(2)}</div>
                    <div class="description">${product.description}</div>
                    
                    <form class="product-form">
                        <div class="form-group">
                            <label for="size">Size</label>
                            <select id="size" name="size">
                                ${product.sizes.map(size => `
                                    <option value="${size}">${size}</option>
                                `).join('')}
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Color</label>
                            <div class="color-options">
                                ${product.colors.map(color => `
                                    <input type="radio" name="color" id="color-${color.toLowerCase()}" value="${color}">
                                    <label for="color-${color.toLowerCase()}" style="background-color: ${color.toLowerCase() === 'ivory' ? '#fffff0' : color.toLowerCase()};">
                                        <span class="sr-only">${color}</span>
                                    </label>
                                `).join('')}
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="quantity">Quantity</label>
                            <input type="number" id="quantity" name="quantity" min="1" value="1">
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Add to Cart</button>
                    </form>
                </div>
            </div>
        `;
        
        // Initialize form submission
        const form = quickViewContent.querySelector('.product-form');
        if (form) {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                addToCart(productId, {
                    size: form.elements.size.value,
                    color: form.elements.color.value,
                    quantity: parseInt(form.elements.quantity.value)
                });
            });
        }
        
    } catch (error) {
        console.error('Error loading quick view:', error);
        quickViewContent.innerHTML = `
            <div class="error-message">
                <p>Sorry, we couldn't load this product. Please try again later.</p>
                <button class="btn btn-secondary" data-modal-close>Close</button>
            </div>
        `;
    }
}

function addToCart(productId, options) {
    // In a real implementation, this would send data to your API
    console.log('Adding to cart:', { productId, ...options });
    
    // Show success notification
    showToast('Item added to cart!', 'success');
    
    // Update cart count
    const cartCountElements = document.querySelectorAll('.cart-count');
    cartCountElements.forEach(el => {
        const currentCount = parseInt(el.textContent) || 0;
        el.textContent = currentCount + options.quantity;
    });
    
    // Close quick view modal
    const quickViewModal = document.getElementById('quick-view-modal');
    if (quickViewModal) {
        quickViewModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }
}

// ===== PRODUCT CARDS =====
function initProductCards() {
    // Event delegation for product card actions
    document.addEventListener('click', (e) => {
        // Wishlist button
        if (e.target.closest('.action-btn .fa-heart')) {
            e.preventDefault();
            const productCard = e.target.closest('product-card');
            const productId = productCard ? productCard.dataset.productId : null;
            
            if (productId) {
                toggleWishlist(productId);
            }
        }
        
        // Quick view button
        if (e.target.closest('.action-btn .fa-search')) {
            e.preventDefault();
            const productCard = e.target.closest('product-card');
            const productId = productCard ? productCard.dataset.productId : null;
            
            if (productId) {
                const quickViewModal = document.getElementById('quick-view-modal');
                if (quickViewModal) {
                    loadQuickViewProduct(productId).then(() => {
                        quickViewModal.setAttribute('aria-hidden', 'false');
                        document.body.style.overflow = 'hidden';
                    });
                }
            }
        }
    });
}

function toggleWishlist(productId) {
    // In a real implementation, this would update wishlist via API
    console.log('Toggling wishlist for product:', productId);
    
    // Show feedback to user
    const heartIcon = document.querySelector(`product-card[data-product-id="${productId}"] .fa-heart`);
    if (heartIcon) {
        const isInWishlist = heartIcon.classList.contains('fas');
        
        if (isInWishlist) {
            heartIcon.classList.replace('fas', 'far');
            showToast('Removed from wishlist', 'info');
        } else {
            heartIcon.classList.replace('far', 'fas');
            showToast('Added to wishlist', 'success');
        }
    }
}

// ===== ARTICLE CARDS =====
function initArticleCards() {
    // Event delegation for article card interactions
    document.addEventListener('click', (e) => {
        // Bookmark button (if implemented)
        if (e.target.closest('.article-bookmark')) {
            e.preventDefault();
            const articleCard = e.target.closest('article-card');
            const articleId = articleCard ? articleCard.dataset.articleId : null;
            
            if (articleId) {
                toggleBookmark(articleId);
            }
        }
    });
}

function toggleBookmark(articleId) {
    // In a real implementation, this would update saved articles via API
    console.log('Toggling bookmark for article:', articleId);
    showToast('Article saved for later', 'success');
}

// ===== NEWSLETTER FORM =====
function initNewsletter() {
    const newsletterForm = document.getElementById('newsletter-form');
    
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const email = this.elements.email.value.trim();
            const consent = this.elements.consent.checked;
            const messageEl = document.getElementById('newsletter-message');
            
            if (!email) {
                showFormError(messageEl, 'Please enter your email address');
                return;
            }
            
            if (!consent) {
                showFormError(messageEl, 'Please agree to receive emails');
                return;
            }
            
            // In a real implementation, this would send data to your API
            console.log('Subscribing email:', email);
            
            // Simulate API call
            setTimeout(() => {
                messageEl.innerHTML = `
                    <div class="success-message">
                        <i class="fas fa-check-circle"></i>
                        <span>Thank you for subscribing! Check your email for a 15% discount code.</span>
                    </div>
                `;
                
                // Reset form
                this.reset();
                
                // Track conversion
                if (window.analytics) {
                    window.analytics.track('Newsletter Subscription', { email });
                }
            }, 1000);
        });
    }
}

function showFormError(element, message) {
    if (element) {
        element.innerHTML = `
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i>
                <span>${message}</span>
            </div>
        `;
    }
}

// ===== LAZY LOADING =====
function initLazyLoading() {
    // Lazy load images with Intersection Observer
    const lazyImages = document.querySelectorAll('[data-bg-src], [loading="lazy"]');
    
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    
                    // For background images
                    if (img.hasAttribute('data-bg-src')) {
                        const bgSrc = img.getAttribute('data-bg-src');
                        const bgSrcset = img.getAttribute('data-bg-srcset');
                        
                        if (bgSrcset) {
                            img.style.backgroundImage = `url(${getBestImageSource(bgSrcset)})`;
                        } else if (bgSrc) {
                            img.style.backgroundImage = `url(${bgSrc})`;
                        }
                        
                        img.removeAttribute('data-bg-src');
                        img.removeAttribute('data-bg-srcset');
                    }
                    
                    // For regular images
                    if (img.hasAttribute('data-src')) {
                        img.src = img.getAttribute('data-src');
                        img.removeAttribute('data-src');
                    }
                    
                    observer.unobserve(img);
                }
            });
        }, {
            rootMargin: '200px 0px'
        });
        
        lazyImages.forEach(img => imageObserver.observe(img));
    } else {
        // Fallback for browsers without IntersectionObserver
        lazyImages.forEach(img => {
            if (img.hasAttribute('data-bg-src')) {
                img.style.backgroundImage = `url(${img.getAttribute('data-bg-src')})`;
            } else if (img.hasAttribute('data-src')) {
                img.src = img.getAttribute('data-src');
            }
        });
    }
}

function getBestImageSource(srcset) {
    // Simple implementation - in a real app you'd consider viewport width, DPI, etc.
    const sources = srcset.split(', ');
    return sources[0].split(' ')[0];
}

// ===== SMOOTH SCROLLING =====
function initSmoothScrolling() {
    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            
            const targetId = this.getAttribute('href');
            const targetElement = document.querySelector(targetId);
            
            if (targetElement) {
                targetElement.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
                
                // Update URL without jumping
                if (targetId !== '#') {
                    history.pushState(null, null, targetId);
                }
            }
        });
    });
}

// ===== DYNAMIC CONTENT LOADING =====
function loadFeaturedProducts() {
    const productsContainer = document.getElementById('featured-products');
    const loadingSkeleton = productsContainer.querySelector('.products-loading');
    const productTemplate = document.getElementById('product-template');
    
    if (!productsContainer || !productTemplate) return;
    
    // Show loading skeleton
    loadingSkeleton.style.display = 'grid';
    
    // In a real implementation, this would fetch from your API
    // fetch('/api/products/featured')
    //     .then(response => response.json())
    //     .then(products => { ... });
    
    // Mock data
    const mockProducts = [
        {
            id: 'prod-1',
            name: 'Organic Cotton T-Shirt',
            category: 'Tops',
            image: '/package/image/Products/pexels-athena-2043590.jpg',
            badge: 'Bestseller',
            price: { current: 29.99, old: 39.99 }
        },
        {
            id: 'prod-2',
            name: 'Recycled Denim Jeans',
            category: 'Bottoms',
            image: '/package/image/Products/pexels-godisable-jacob-226636-965324.jpg',
            badge: 'New',
            price: { current: 89.99, old: null }
        },
        {
            id: 'prod-3',
            name: 'Bamboo Fiber Blazer',
            category: 'Outerwear',
            image: '/package/image/Products/pexels-harsh-kushwaha-804217-1689731.jpg',
            badge: 'Sustainable',
            price: { current: 129.99, old: 149.99 }
        },
        {
            id: 'prod-4',
            name: 'Hemp Canvas Tote',
            category: 'Accessories',
            image: '/package/image/Products/pexels-olga-petrova-129200401-12375732.jpg',
            badge: '',
            price: { current: 24.99, old: null }
        }
    ];
    
    // Simulate network delay
    setTimeout(() => {
        // Hide loading skeleton
        loadingSkeleton.style.display = 'none';
        
        // Render products
        productsContainer.innerHTML = '';
        mockProducts.forEach(product => {
            const productHtml = productTemplate.innerHTML
                .replace(/{id}/g, product.id)
                .replace(/{name}/g, product.name)
                .replace(/{category}/g, product.category)
                .replace(/{image}/g, product.image)
                .replace(/{badge}/g, product.badge)
                .replace(/{price.current}/g, product.price.current)
                .replace(/{price.old}/g, product.price.old || '');
            
            const productElement = document.createElement('div');
            productElement.innerHTML = productHtml;
            productElement.querySelector('product-card').dataset.productId = product.id;
            productsContainer.appendChild(productElement.firstElementChild);
        });
    }, 1500);
}

function loadLatestArticles() {
    const articlesContainer = document.getElementById('latest-articles');
    const loadingSkeleton = articlesContainer.querySelector('.articles-loading');
    const articleTemplate = document.getElementById('article-template');
    
    if (!articlesContainer || !articleTemplate) return;
    
    // Show loading skeleton
    loadingSkeleton.style.display = 'flex';
    
    // In a real implementation, this would fetch from your API
    // fetch('/api/articles/latest')
    //     .then(response => response.json())
    //     .then(articles => { ... });
    
    // Mock data
    const mockArticles = [
        {
            slug: 'sustainable-materials-2023',
            title: 'Top Sustainable Materials for 2023',
            excerpt: 'Discover the most innovative eco-friendly fabrics revolutionizing fashion this year.',
            image: '../images/articles/materials.jpg',
            date: 'May 15, 2023',
            datetime: '2023-05-15'
        },
        {
            slug: 'capsule-wardrobe-guide',
            title: 'Building a Sustainable Capsule Wardrobe',
            excerpt: 'Learn how to create a versatile, eco-conscious wardrobe with just 30 pieces.',
            image: '../images/articles/wardrobe.jpg',
            date: 'April 28, 2023',
            datetime: '2023-04-28'
        },
        {
            slug: 'ethical-brands-spotlight',
            title: '5 Ethical Brands You Should Know',
            excerpt: 'We spotlight fashion brands leading the way in sustainability and fair labor practices.',
            image: '../images/articles/brands.jpg',
            date: 'April 10, 2023',
            datetime: '2023-04-10'
        }
    ];
    
    // Simulate network delay
    setTimeout(() => {
        // Hide loading skeleton
        loadingSkeleton.style.display = 'none';
        
        // Render articles
        articlesContainer.innerHTML = '';
        mockArticles.forEach(article => {
            const articleHtml = articleTemplate.innerHTML
                .replace(/{slug}/g, article.slug)
                .replace(/{title}/g, article.title)
                .replace(/{excerpt}/g, article.excerpt)
                .replace(/{image}/g, article.image)
                .replace(/{date}/g, article.date)
                .replace(/{datetime}/g, article.datetime);
            
            const articleElement = document.createElement('div');
            articleElement.innerHTML = articleHtml;
            articlesContainer.appendChild(articleElement.firstElementChild);
        });
    }, 1500);
}

// ===== UTILITY FUNCTIONS =====
function initCurrentYear() {
    const yearElement = document.getElementById('current-year');
    if (yearElement) {
        yearElement.textContent = new Date().getFullYear();
    }
}

function showToast(message, type = 'info', persistent = false) {
    const toast = document.getElementById('notification-toast');
    if (!toast) return;
    
    // Clear previous toast
    toast.innerHTML = '';
    toast.className = 'toast';
    
    // Create toast content
    const toastContent = document.createElement('div');
    toastContent.className = `toast-content ${type}`;
    toastContent.innerHTML = `
        <i class="fas ${getToastIcon(type)}"></i>
        <span>${message}</span>
    `;
    
    toast.appendChild(toastContent);
    toast.style.display = 'block';
    
    // Show toast
    setTimeout(() => {
        toast.classList.add('show');
    }, 10);
    
    // Hide after delay if not persistent
    if (!persistent) {
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => {
                toast.style.display = 'none';
            }, 300);
        }, 5000);
    }
}

function getToastIcon(type) {
    const icons = {
        success: 'fa-check-circle',
        error: 'fa-exclamation-circle',
        warning: 'fa-exclamation-triangle',
        info: 'fa-info-circle'
    };
    return icons[type] || 'fa-info-circle';
}

function initPerformanceMonitoring() {
    // Measure time to interactive
    const perfObserver = new PerformanceObserver((list) => {
        for (const entry of list.getEntries()) {
            if (entry.entryType === 'longtask') {
                console.log('Long task detected:', entry);
                
                if (window.analytics) {
                    window.analytics.track('Long Task', {
                        duration: entry.duration,
                        startTime: entry.startTime,
                        name: entry.name
                    });
                }
            }
        }
    });
    
    perfObserver.observe({ entryTypes: ['longtask'] });
    
    // Track largest contentful paint
    new PerformanceObserver((entryList) => {
        const entries = entryList.getEntries();
        const lastEntry = entries[entries.length - 1];
        
        console.log('LCP:', lastEntry.startTime);
        
        if (window.analytics) {
            window.analytics.track('LCP', {
                value: lastEntry.startTime,
                url: window.location.href
            });
        }
    }).observe({ type: 'largest-contentful-paint', buffered: true });
}

// Export for testing purposes
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        initThemeSwitcher,
        initMobileMenu,
        initSearch,
        initCart,
        initModals,
        initProductCards,
        initArticleCards,
        initNewsletter,
        initLazyLoading,
        initSmoothScrolling,
        initCurrentYear,
        loadFeaturedProducts,
        loadLatestArticles,
        showToast
    };
}