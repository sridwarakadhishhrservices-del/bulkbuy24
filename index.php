<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BulkBuy24 - The Digital Bridge for Fashion Supply Chain</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        /* Define a custom font */
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        :root {
            /* Define a rich purple/indigo for primary branding */
            --primary-color: #4f46e5; /* Tailwind Indigo-600 */
            --light-color: #eef2ff; /* Tailwind Indigo-50 */
        }
        body {
            font-family: 'Inter', sans-serif;
            background-color: white; 
            color: #1f2937; /* Dark text */
        }
        .text-gradient {
            /* Using high-contrast purple to blue gradient for emphasis */
            background-image: linear-gradient(to right, #4f46e5, #6366f1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        /* Style for the Primary (Wholesale) Button */
        .primary-btn {
            background-color: var(--primary-color);
            color: white;
            box-shadow: 0 10px 15px -3px rgba(79, 70, 229, 0.3), 0 4px 6px -2px rgba(79, 70, 229, 0.05);
        }
        .primary-btn:hover {
            background-color: #4338ca; /* Indigo-700 */
            transform: translateY(-2px);
            box-shadow: 0 15px 20px -5px rgba(79, 70, 229, 0.4);
        }
        /* Style for the Secondary (Retail) Button */
        .secondary-btn {
            border: 2px solid var(--primary-color);
            color: var(--primary-color);
            background-color: white;
        }
        .secondary-btn:hover {
            background-color: var(--light-color);
            transform: translateY(-2px);
        }

        /* Subtle underline effect for the active nav item */
        .nav-link:hover {
            color: var(--primary-color);
        }
    </style>
</head>
<body class="antialiased">

    <nav class="bg-white sticky top-0 z-10 border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <a href="#" class="flex-shrink-0 flex items-center">
                    <span class="text-3xl font-extrabold text-gray-800">BulkBuy<span class="text-indigo-600">24</span></span>
                </a>
                <div class="hidden md:flex space-x-10 items-center text-lg font-medium">
                    <a href="#features" class="nav-link text-gray-600 transition duration-150">Features</a>
                    <a href="#value" class="nav-link text-gray-600 transition duration-150">Why Us?</a>
                    <a href="#contact" class="nav-link text-gray-600 transition duration-150">Contact</a>
                    
                    <a href="#" class="text-gray-600 ml-6 hover:text-indigo-600 transition duration-150">Log In</a>
                    <button class="primary-btn font-semibold py-2.5 px-6 rounded-lg text-base shadow-md transition duration-300 ml-4">
                        Get Started Today
                    </button>
                </div>
                <button id="mobile-menu-button" class="md:hidden text-gray-500 hover:text-indigo-600 focus:outline-none" aria-label="Toggle Menu">
                    <i data-lucide="menu" class="w-6 h-6"></i>
                </button>
            </div>
        </div>
        <div id="mobile-menu" class="hidden md:hidden bg-white shadow-lg">
            <div class="px-2 pt-2 pb-3 space-y-1 sm:px-3 border-t border-gray-100">
                <a href="#features" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">Features</a>
                <a href="#value" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">Why Us?</a>
                <a href="#contact" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">Contact</a>
                <a href="#" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">Log In</a>
                <button class="w-full text-left primary-btn font-semibold py-2 px-3 rounded-lg mt-2">
                    Get Started Today
                </button>
            </div>
        </div>
    </nav>

    <header class="py-24 lg:py-32 bg-light-color" id="hero">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h1 class="text-4xl sm:text-6xl lg:text-7xl font-extrabold leading-tight tracking-tight mb-6">
                The Digital Bridge for India's <span class="text-gradient block mt-2">Fashion Supply Chain.</span>
            </h1>
            <p class="mt-8 text-xl text-gray-600 max-w-4xl mx-auto mb-12 font-semibold">
                **BulkBuy24** is the perfect platform for both **businesses buying in bulk** AND **individuals buying high-quality combos**.
            </p>

            <div class="flex flex-col sm:flex-row justify-center gap-6 mt-12">

                <button data-mode="business" class="open-modal-btn primary-btn font-bold py-4 px-10 rounded-xl text-lg shadow-xl hover:shadow-2xl transition duration-300">
                    Buy for Your Business &rarr;
                </button>

                <button data-mode="individual" class="open-modal-btn secondary-btn font-bold py-4 px-10 rounded-xl text-lg transition duration-300">
                    Shop Premium Combos &rarr;
                </button>
            </div>
            
            <p class="text-lg text-gray-500 mt-16 max-w-2xl mx-auto">
                We make finding great fashion products easy, whether you need thousands or just a few quality pieces.
            </p>
        </div>
    </header>

    <section class="py-24 lg:py-36" id="features">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-3xl sm:text-5xl font-extrabold text-center mb-16 text-gray-800">
                Key Benefits for <span class="text-indigo-600">Every Customer</span>
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-10">
                
                <div class="bg-white p-6 rounded-xl shadow-lg border-t-4 border-indigo-500 text-center">
                    <i data-lucide="factory" class="w-10 h-10 text-indigo-600 mx-auto mb-4"></i>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">Direct From Manufacturer</h3>
                    <p class="text-gray-600">We cut out the middlemen so you get the lowest prices and best quality every time.</p>
                </div>

                <div class="bg-white p-6 rounded-xl shadow-lg border-t-4 border-pink-500 text-center">
                    <i data-lucide="check-circle" class="w-10 h-10 text-pink-600 mx-auto mb-4"></i>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">Quality You Can Trust</h3>
                    <p class="text-gray-600">All products are checked through a strict quality assurance process before shipping.</p>
                </div>

                <div class="bg-white p-6 rounded-xl shadow-lg border-t-4 border-indigo-500 text-center">
                    <i data-lucide="truck" class="w-10 h-10 text-indigo-600 mx-auto mb-4"></i>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">Fast, Reliable Delivery</h3>
                    <p class="text-gray-600">Our logistics network ensures your order is fulfilled quickly and delivered right to your door.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="py-24 lg:py-36 bg-light-color border-t border-gray-200" id="value">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-3xl sm:text-5xl font-extrabold text-center mb-16 text-gray-800">
                Simple Reasons to <span class="text-gradient">Choose BulkBuy24</span>
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-12 items-center">
                
                <div class="p-8 bg-white rounded-2xl shadow-xl border-t-4 border-indigo-600">
                    <h3 class="text-2xl font-bold text-gray-900 mb-4">For Businesses: Bulk Buying Made Easy</h3>
                    <ul class="space-y-4 text-gray-700 text-lg">
                        <li class="flex items-start">
                            <i data-lucide="percent" class="w-5 h-5 text-indigo-600 mt-1 mr-3 flex-shrink-0"></i>
                            <span>Best Wholesale Prices: Get real volume-based discounts.</span>
                        </li>
                        <li class="flex items-start">
                            <i data-lucide="layers" class="w-5 h-5 text-indigo-600 mt-1 mr-3 flex-shrink-0"></i>
                            <span>Reliable Stock: Never worry about Minimum Order Quantities (MOQ).</span>
                        </li>
                        <li class="flex items-start">
                            <i data-lucide="line-chart" class="w-5 h-5 text-indigo-600 mt-1 mr-3 flex-shrink-0"></i>
                            <span>Manage Your Inventory: Tools to help you forecast and order smarter.</span>
                        </li>
                    </ul>
                </div>

                <div class="p-8 bg-white rounded-2xl shadow-xl border-t-4 border-pink-500">
                    <h3 class="text-2xl font-bold text-gray-900 mb-4">For Individuals: Premium Quality Guaranteed</h3>
                    <ul class="space-y-4 text-gray-700 text-lg">
                        <li class="flex items-start">
                            <i data-lucide="shopping-bag" class="w-5 h-5 text-pink-600 mt-1 mr-3 flex-shrink-0"></i>
                            <span>Curated Fashion Combos: Unique bundles you won't find anywhere else.</span>
                        </li>
                        <li class="flex items-start">
                            <i data-lucide="star" class="w-5 h-5 text-pink-600 mt-1 mr-3 flex-shrink-0"></i>
                            <span>Premium Quality Standard: Only the highest-rated materials.</span>
                        </li>
                        <li class="flex items-start">
                            <i data-lucide="credit-card" class="w-5 h-5 text-pink-600 mt-1 mr-3 flex-shrink-0"></i>
                            <span>Secure Payment and Fast Checkout.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section>
    
    <section class="py-24 lg:py-36" id="contact">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="text-3xl sm:text-4xl font-extrabold text-gray-800 mb-6">
                Ready to Join the BulkBuy24 Network?
            </h2>
            <p class="text-xl text-gray-600 mb-8">
                Whether you're a retailer looking to stock up or an individual seeking premium clothing, we're here to help. Contact us today!
            </p>
            
            <div class="flex flex-col sm:flex-row justify-center gap-6">
                <a href="mailto:info@bulkbuy24.com" class="primary-btn font-bold py-4 px-10 rounded-xl text-lg shadow-xl hover:shadow-2xl transition duration-300 inline-flex items-center justify-center">
                    <i data-lucide="mail" class="w-5 h-5 mr-3"></i> Email Our Team
                </a>

                <a href="tel:+919876543210" class="secondary-btn font-bold py-4 px-10 rounded-xl text-lg transition duration-300 inline-flex items-center justify-center">
                    <i data-lucide="phone" class="w-5 h-5 mr-3"></i> Call Us Now
                </a>
            </div>
        </div>
    </section>

    <footer class="bg-gray-800 text-white py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-8">
                <div>
                    <h4 class="text-2xl font-bold mb-4 text-indigo-400">BulkBuy24</h4>
                    <p class="text-sm text-gray-400">The Hybrid Fashion Market.<br>A Tagnest Solution Project.</p>
                </div>
                <div>
                    <h5 class="text-lg font-semibold mb-4">Site Map</h5>
                    <ul class="space-y-2 text-gray-400 text-sm">
                        <li><a href="#features" class="hover:text-indigo-400">Features</a></li>
                        <li><a href="#value" class="hover:text-indigo-400">Why Choose Us?</a></li>
                        <li><a href="#contact" class="hover:text-indigo-400">Contact</a></li>
                    </ul>
                </div>
                <div>
                    <h5 class="text-lg font-semibold mb-4">Get in Touch</h5>
                    <p class="text-sm text-gray-400">info@bulkbuy24.com</p>
                    <p class="text-sm text-gray-400 mt-2">+91 98765 43210</p>
                </div>
                <div>
                    <h5 class="text-lg font-semibold mb-4">Legal</h5>
                    <ul class="space-y-2 text-gray-400 text-sm">
                        <li><a href="#" class="hover:text-indigo-400">Terms of Service</a></li>
                        <li><a href="#" class="hover:text-indigo-400">Privacy Policy</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="mt-12 border-t border-gray-700 pt-8 text-center">
                <p class="text-sm text-gray-400">&copy; 2024 BulkBuy24. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <div id="infoModal" class="fixed inset-0 bg-gray-900 bg-opacity-75 hidden items-center justify-center z-50 transition-opacity duration-300">
        <div class="bg-white rounded-xl shadow-2xl p-8 max-w-lg w-11/12 transform transition-all duration-300 scale-95 border-t-8 border-indigo-600" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
            <div class="flex justify-between items-start mb-6">
                <h3 id="modalTitle" class="text-2xl font-bold text-gray-900">Mode Selection</h3>
                <button id="close-modal-btn" class="text-gray-400 hover:text-indigo-600 p-1 rounded-full">
                    <i data-lucide="x" class="w-6 h-6"></i>
                </button>
            </div>
            <div class="modal-content text-gray-700 space-y-4 text-lg">
                </div>
            <div class="mt-8 text-right">
                <button id="proceed-btn" class="primary-btn font-semibold py-3 px-8 rounded-lg shadow-md transition duration-150">
                    Go to Catalog
                </button>
            </div>
        </div>
    </div>

    <script>
        // Initialize Lucide Icons
        lucide.createIcons();

        const modal = document.getElementById('infoModal');
        const modalTitle = document.getElementById('modalTitle');
        const modalContent = modal.querySelector('.modal-content');
        const openModalBtns = document.querySelectorAll('.open-modal-btn');
        const closeModalBtn = document.getElementById('close-modal-btn');
        const proceedBtn = document.getElementById('proceed-btn');

        // Modal content definitions (Simplified language)
        const contentMap = {
            'business': {
                title: 'Business Wholesale Portal',
                html: `
                    <p>This portal is for retailers and businesses that need to buy in bulk.</p>
                    <ul class="list-disc pl-6 space-y-2 text-gray-600">
                        <li>Access discounted bulk pricing.</li>
                        <li>Manage large orders easily.</li>
                    </ul>
                    <p class="font-bold text-indigo-600 mt-4">You will need a business account to log in.</p>
                `,
                color: 'indigo'
            },
            'individual': {
                title: 'Premium Shopping Portal',
                html: `
                    <p>This portal is for individual buyers who want high-quality fashion combos.</p>
                    <ul class="list-disc pl-6 space-y-2 text-gray-600">
                        <li>Enjoy curated, premium collections.</li>
                        <li>Minimum purchase value applies for exclusive quality.</li>
                    </ul>
                    <p class="font-bold text-pink-600 mt-4">Ready to browse our premium collection?</p>
                `,
                color: 'pink'
            }
        };

        function showModal(mode) {
            const data = contentMap[mode];
            
            // Set modal content
            modalTitle.textContent = data.title;
            modalTitle.classList.remove('text-indigo-600', 'text-pink-600');
            modalTitle.classList.add(`text-${data.color}-600`);
            
            modalContent.innerHTML = data.html;
            
            // Set button mode
            proceedBtn.setAttribute('data-target-mode', mode);
            
            // Show modal
            modal.classList.remove('hidden', 'opacity-0');
            modal.classList.add('flex', 'opacity-100');
        }

        function hideModal() {
            modal.classList.remove('flex', 'opacity-100');
            modal.classList.add('hidden', 'opacity-0');
        }

        openModalBtns.forEach(btn => {
            btn.addEventListener('click', (e) => {
                const mode = e.currentTarget.getAttribute('data-mode');
                showModal(mode);
            });
        });

        closeModalBtn.addEventListener('click', hideModal);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                hideModal();
            }
        });
        
        // --- CORRECT REDIRECT BEHAVIOR ---
        proceedBtn.addEventListener('click', () => {
            const mode = proceedBtn.getAttribute('data-target-mode');
            hideModal(); // Hide modal immediately

            if (mode === 'business') {
                // REDIRECT TO THE WHOLESALE PAGE
                window.location.href = 'buybusiness.php'; 
            } else if (mode === 'individual') {
                // REDIRECT TO THE INDIVIDUAL RETAIL PAGE
                window.location.href = 'buyindividual.php';
            }
        });
        // --- END CORRECT REDIRECT BEHAVIOR ---

        // Mobile Menu Toggle
        const mobileMenuButton = document.getElementById('mobile-menu-button');
        const mobileMenu = document.getElementById('mobile-menu');

        mobileMenuButton.addEventListener('click', () => {
            mobileMenu.classList.toggle('hidden');
        });

        // Smooth scrolling for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();

                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
                
                // Close mobile menu after clicking a link
                if (!mobileMenu.classList.contains('hidden')) {
                     mobileMenu.classList.add('hidden');
                }
            });
        });

    </script>
</body>
</html>