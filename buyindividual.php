<?php 
// START OF SECURITY & ROUTING LOGIC
session_start();

// Check 1: Is the user logged in at all? If not, send them to login.
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== TRUE) {
    header("Location: login.php");
    exit();
}

// Check 2: Is the user an Individual type? If not, send them to the business page.
if ($_SESSION['user_type'] === 'Business') {
    header("Location: buybusiness.php");
    exit();
}
// END OF SECURITY & ROUTING LOGIC

// STEP 1: Include the database connection file
// This file provides the PDO connection object: $pdo
include 'db_connect.php'; 

// --- FUNCTION TO GET CART COUNT (NOW USES RETAIL_CART) ---
function get_cart_total_quantity() {
    // *** CRITICAL CHANGE: USE RETAIL_CART ***
    $cart = $_SESSION['retail_cart'] ?? [];
    $total_qty = 0;
    foreach ($cart as $item) {
        $total_qty += $item['quantity'] ?? 0;
    }
    return $total_qty;
}

// Calculate the cart count for display
$cart_count = get_cart_total_quantity();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Retail Catalog - BulkBuy24</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        /* Define a custom font and brand variables */
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        :root {
            /* Primary Brand Color: Indigo, used for a cohesive, premium look across all pages */
            --primary-brand-color: #4f46e5; /* Tailwind Indigo-600 */
            --light-bg: #eef2ff; /* Indigo-50 for background emphasis */
        }
        body {
            font-family: 'Inter', sans-serif;
            background-color: white; 
            color: #1f2937;
        }
        
        /* Gradient for Headings */
        .text-gradient-retail {
            background-image: linear-gradient(to right, var(--primary-brand-color), #ec4899); /* Indigo to Pink */
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Style for the Primary Button */
        .primary-btn {
            background-color: var(--primary-brand-color);
            color: white;
            box-shadow: 0 10px 15px -3px rgba(79, 70, 229, 0.3), 0 4px 6px -2px rgba(79, 70, 229, 0.05);
        }
        .primary-btn:hover {
            background-color: #4338ca; /* Indigo-700 */
            transform: translateY(-2px);
            box-shadow: 0 15px 25px -5px rgba(79, 70, 229, 0.4);
        }

        /* Card Hover Effect */
        .card {
            transition: transform 0.2s, box-shadow 0.2s;
            border: 1px solid #e5e7eb; 
            cursor: pointer; /* Indicates it's clickable */
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 25px -5px rgba(79, 70, 229, 0.15); 
        }

        /* Modal specific styles for zoom/carousel */
        .image-thumb {
            transition: transform 0.1s, border-color 0.1s;
        }
        .image-thumb:hover {
            transform: scale(1.05);
        }
        .main-image-container {
            /* Set a fixed aspect ratio for the main image for stability */
            position: relative;
            padding-bottom: 100%; /* 1:1 Aspect Ratio */
            overflow: hidden;
            background-color: #f3f4f6;
            border-radius: 0.75rem;
        }
        .main-image {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s;
        }

        /* Simple 'Zoom' effect on hover/click in modal */
        .main-image-container:hover .main-image {
            transform: scale(1.1);
            cursor: zoom-in;
        }

    </style>
</head>
<body class="antialiased">

    <nav class="bg-white sticky top-0 z-10 border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <a href="index.php" class="flex-shrink-0 flex items-center">
                    <span class="text-3xl font-extrabold text-gray-800">BulkBuy<span class="text-indigo-600">24</span></span>
                </a>
                
                <div class="flex space-x-6 items-center text-lg font-medium">
                    
                    <span class="text-2xl font-bold text-gray-700 hidden sm:block text-gradient-retail">Retail Shop</span>

                    <a href="cart.php" class="text-gray-600 hover:text-indigo-600 transition duration-300 relative">
                        <i data-lucide="shopping-cart" class="w-7 h-7"></i>
                        <?php if ($cart_count > 0): ?>
                            <span class="absolute -top-2 -right-2 bg-red-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center">
                                <?php echo $cart_count; ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <a href="profile.php" class="text-gray-600 hover:text-indigo-600 transition duration-300">
                        <i data-lucide="user-circle" class="w-7 h-7"></i>
                    </a>
                    
                    <a href="logout.php" class="bg-indigo-600 text-white font-semibold py-2.5 px-6 rounded-lg text-base shadow-md hover:bg-indigo-700 transition duration-300">
                        Log Out
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <main class="py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h1 class="text-4xl sm:text-5xl font-extrabold text-gray-800 mb-4">
                <span class="text-gradient-retail">Retail Catalog</span>: Shop Individual Items
            </h1>
            <p class="text-xl text-gray-600 mb-8">
                Curated selection of products available for single-unit purchase.
            </p>

            <div class="bg-indigo-50 p-6 sm:p-8 rounded-xl flex flex-col sm:flex-row justify-between items-center mb-12 border-l-4 border-pink-500 shadow-md">
                <div>
                    <p class="text-lg font-semibold text-indigo-800">Are you a business looking for bulk pricing?</p>
                    <p class="text-indigo-600 mt-1">Visit our <a href="buybusiness.php" class="font-bold underline hover:text-indigo-900 transition">Wholesale Catalog</a> for exclusive prices.</p>
                </div>
                <a href="buybusiness.php" class="mt-4 sm:mt-0 primary-btn font-semibold py-2.5 px-6 rounded-lg text-base shadow-md transition duration-300">
                    Go to Wholesale
                </a>
            </div>
            
            <p class="text-lg text-gray-700 mb-10">
                <i data-lucide="info" class="w-5 h-5 text-indigo-500 inline-block mr-2"></i> 
                Retail prices are as listed below, inclusive of GST.
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8">
                
                <?php
                    // STEP 2: Fetch the Retail Products and their Main Image
                    // Note: We JOIN the product_images table to get the path for the main image (is_main = 1).
                    // COALESCE provides a safe placeholder path if no image is set.
                    $sql = "SELECT 
                                p.product_id, p.name, p.description, p.retail_combo_price, p.original_retail_price, p.stock_qty, p.sku,
                                COALESCE(pi.image_path, 'https://placehold.co/400x400/e0e7ff/4f46e5?text=BB24') AS main_image_path
                            FROM products p
                            LEFT JOIN product_images pi ON p.product_id = pi.product_id AND pi.is_main = 1
                            WHERE p.status = 'Active' AND p.is_available_b2c = 1 
                            ORDER BY p.name";
                            
                    // *** FIX 1: Use the $pdo object and assign the result to $stmt (PDO statement object) ***
                    $stmt = $pdo->query($sql);

                    // STEP 3: Check if products were found and loop through results
                    // *** FIX 2: Use $stmt->rowCount() to check for results and $stmt->fetch() to get rows (PDO methods) ***
                    if ($stmt->rowCount() > 0) :
                        // PDO::FETCH_ASSOC is the default fetch mode set in db_connect.php
                        while($row = $stmt->fetch()) :
                            // Determine the price to show (combo price, or original if combo is null)
                            $display_price = $row['retail_combo_price'] ?? $row['original_retail_price'];
                            $is_discounted = ($row['retail_combo_price'] !== null && $row['retail_combo_price'] < $row['original_retail_price']);
                ?>
                            <div class="card bg-white rounded-xl shadow-lg overflow-hidden border border-gray-100" 
                                onclick="openProductModal(<?php echo htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8'); ?>)">
                                
                                <div class="h-48 overflow-hidden">
                                    <img src="<?php echo htmlspecialchars($row['main_image_path']); ?>" 
                                        alt="<?php echo htmlspecialchars($row['name']); ?>" 
                                        class="w-full h-full object-cover transition duration-300 hover:scale-[1.05]"
                                        onerror="this.onerror=null; this.src='https://placehold.co/400x400/e0e7ff/4f46e5?text=BB24';">
                                </div>
                                
                                <div class="p-5">
                                    <h2 class="text-xl font-bold text-gray-800 truncate"><?php echo htmlspecialchars($row['name']); ?></h2>
                                    <p class="text-gray-500 text-sm mt-1 h-10 overflow-hidden line-clamp-2"><?php echo htmlspecialchars($row['description']); ?></p>
                                    
                                    <div class="flex items-end justify-between mt-4">
                                        <span class="text-3xl font-extrabold text-pink-600">
                                            ₹<?php echo number_format($display_price, 2); ?>
                                        </span>
                                        <?php if ($is_discounted) : ?>
                                            <span class="text-sm text-gray-400 line-through">
                                                ₹<?php echo number_format($row['original_retail_price'], 2); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="mt-4 text-indigo-600 text-sm font-semibold flex items-center justify-end">
                                        View Details <i data-lucide="chevrons-right" class="w-4 h-4 ml-1"></i>
                                    </div>
                                </div>
                            </div>
                <?php
                        endwhile; 
                    else : 
                ?>
                        <p class="text-lg text-gray-500 sm:col-span-2 lg:col-span-3 xl:col-span-4 text-center py-10">
                            No retail products are currently listed in the catalog.
                        </p>
                <?php
                    endif; 
                ?>

            </div>
        </div>
    </main>
    
    <div id="product-modal" class="fixed inset-0 bg-gray-900 bg-opacity-75 z-50 hidden transition-opacity duration-300">
        <div class="flex items-center justify-center min-h-screen p-4 sm:p-6 lg:p-8">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-4xl max-h-[90vh] overflow-y-auto transform transition-all" role="dialog" aria-modal="true" aria-labelledby="modal-title">
                <button onclick="closeProductModal()" class="absolute top-4 right-4 text-gray-400 hover:text-gray-700 z-10">
                    <i data-lucide="x" class="w-8 h-8"></i>
                </button>
                
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 p-6 sm:p-8">
                    
                    <div class="flex flex-col space-y-4">
                        <div class="main-image-container rounded-xl shadow-lg">
                            <img id="modal-main-image" src="" alt="Main Product Image" class="main-image" onerror="this.onerror=null; this.src='https://placehold.co/400x400/e0e7ff/4f46e5?text=BB24';">
                        </div>
                        
                        <div id="modal-thumbnails" class="flex space-x-2 overflow-x-auto p-1 bg-gray-50 rounded-lg">
                            </div>
                    </div>

                    <div class="flex flex-col justify-between">
                        <div>
                            <span id="modal-sku" class="text-sm font-medium text-gray-500 bg-gray-100 px-3 py-1 rounded-full"></span>
                            <h2 id="modal-title" class="text-4xl font-extrabold text-gray-900 mt-2"></h2>
                            
                            <div class="mt-4 flex items-baseline space-x-3">
                                <span id="modal-price" class="text-4xl font-extrabold text-pink-600"></span>
                                <span id="modal-original-price" class="text-lg text-gray-400 line-through hidden"></span>
                            </div>
                            
                            <h3 class="text-xl font-semibold text-gray-800 mt-6 mb-2">Description</h3>
                            <p id="modal-description" class="text-gray-600 text-base leading-relaxed border-l-2 border-indigo-400 pl-3"></p>
                            
                            <div class="mt-6 p-4 bg-indigo-50 rounded-lg">
                                <p class="text-sm font-medium text-indigo-700 flex items-center">
                                    <i data-lucide="box" class="w-4 h-4 mr-2"></i>
                                    Stock Available: <span id="modal-stock-qty" class="font-bold ml-1"></span> units
                                </p>
                            </div>
                        </div>

                        <form id="modal-add-to-cart-form" method="POST" action="add_to_cart_handler.php" class="mt-8">
                            <input type="hidden" name="product_id" id="modal-product-id">
                            <div class="flex items-center space-x-4 mb-4">
                                <label for="modal-quantity" class="text-lg font-semibold text-gray-700">Quantity:</label>
                                <input type="number" 
                                    name="quantity" 
                                    id="modal-quantity" 
                                    value="1"
                                    min="1" 
                                    required 
                                    class="w-20 p-2 border border-gray-300 rounded-lg text-center font-medium focus:border-indigo-500"
                                >
                            </div>
                            <button type="submit" id="modal-submit-btn" class="w-full primary-btn font-semibold py-3 rounded-xl transition duration-150 text-lg flex items-center justify-center disabled:opacity-50" disabled>
                                <i data-lucide="shopping-bag" class="w-5 h-5 mr-2"></i> Add to Cart
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <footer class="bg-gray-800 text-white py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-8">
                <div>
                    <h4 class="text-2xl font-bold mb-4 text-indigo-400">BulkBuy24</h4>
                    <p class="text-sm text-gray-400">The Hybrid Fashion Market.<br>A Tagnest Solution Project.</p>
                </div>
                <div>
                    <h5 class="text-lg font-semibold mb-4">Quick Links</h5>
                    <ul class="space-y-2 text-gray-400 text-sm">
                        <li><a href="index.html" class="hover:text-indigo-400">Back to Homepage</a></li>
                        <li><a href="#" class="hover:text-indigo-400">My Orders</a></li>
                        <li><a href="#" class="hover:text-indigo-400">Support</a></li>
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

    <script>
        // Initialize Lucide Icons
        lucide.createIcons();

        // --- MODAL FUNCTIONS ---

        // Helper function to fetch all images for a product ID
        async function fetchProductImages(productId) {
            // This needs to be a real AJAX call to your get_images.php file later!
            // For now, we use mock data to ensure the modal functions.
            
            // --- MOCKING DATA FETCH FOR DEMO ---
            return new Promise(resolve => {
                const placeholderImages = [
                    // The main image path is passed in the PHP data, but for demonstration, we'll use placeholders:
                    { image_path: document.getElementById('modal-main-image').src },
                    { image_path: 'https://placehold.co/400x400/4f46e5/ffffff?text=Image+2' },
                    { image_path: 'https://placehold.co/400x400/6366f1/ffffff?text=Image+3' },
                    { image_path: 'https://placehold.co/400x400/818cf8/ffffff?text=Image+4' }
                ];
                // Remove duplicates if the main image path is one of the placeholders
                const uniqueImages = [...new Map(placeholderImages.map(item => [item['image_path'], item])).values()];
                resolve(uniqueImages);
            });
            // --- END MOCK ---
        }
        
        // Opens the product modal and populates it with data
        async function openProductModal(product) {
            const modal = document.getElementById('product-modal');
            const mainImage = document.getElementById('modal-main-image');
            const thumbnailsContainer = document.getElementById('modal-thumbnails');
            const qtyInput = document.getElementById('modal-quantity');
            const submitBtn = document.getElementById('modal-submit-btn');

            // 1. Populate static data
            document.getElementById('modal-product-id').value = product.product_id;
            document.getElementById('modal-title').textContent = product.name;
            document.getElementById('modal-description').innerHTML = product.description.replace(/\n/g, '<br>'); // preserve line breaks
            document.getElementById('modal-sku').textContent = `SKU: ${product.sku || 'N/A'}`;
            document.getElementById('modal-stock-qty').textContent = product.stock_qty;
            
            const displayPrice = product.retail_combo_price || product.original_retail_price;
            document.getElementById('modal-price').textContent = `₹${parseFloat(displayPrice).toFixed(2)}`;

            const originalPriceEl = document.getElementById('modal-original-price');
            const isDiscounted = product.retail_combo_price && product.retail_combo_price < product.original_retail_price;
            if (isDiscounted) {
                originalPriceEl.textContent = `₹${parseFloat(product.original_retail_price).toFixed(2)}`;
                originalPriceEl.classList.remove('hidden');
            } else {
                originalPriceEl.classList.add('hidden');
            }

            // 2. Set stock and availability checks
            const stock = parseInt(product.stock_qty, 10);
            qtyInput.max = stock;
            qtyInput.value = stock > 0 ? 1 : 0;
            qtyInput.disabled = stock <= 0;
            submitBtn.disabled = stock <= 0;
            submitBtn.textContent = stock > 0 ? 'Add to Cart' : 'Out of Stock';

            // 3. Handle Image Carousel
            thumbnailsContainer.innerHTML = ''; // Clear previous thumbnails

            // Set the main image before fetching others
            const initialMainImagePath = product.main_image_path;
            mainImage.src = initialMainImagePath;

            // Fetch images (MOCK DATA USED HERE, NEEDS get_images.php)
            const images = await fetchProductImages(product.product_id);
            
            images.forEach((img) => {
                const thumb = document.createElement('img');
                thumb.src = img.image_path;
                thumb.alt = `Thumbnail`;
                // Check if this image path is the currently displayed main image
                const isMain = img.image_path === initialMainImagePath;
                
                thumb.className = `image-thumb w-16 h-16 object-cover rounded-md border-2 ${isMain ? 'border-indigo-600' : 'border-gray-300'} cursor-pointer hover:border-indigo-500`;
                
                thumb.onclick = () => {
                    // Update main image
                    mainImage.src = img.image_path;
                    
                    // Update border of thumbnails
                    Array.from(thumbnailsContainer.children).forEach(t => t.classList.remove('border-indigo-600'));
                    thumb.classList.add('border-indigo-600');
                };
                thumbnailsContainer.appendChild(thumb);
            });

            // 4. Show modal
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden'); // Prevent background scrolling
        }

        function closeProductModal() {
            document.getElementById('product-modal').classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
    </script>
    
    <?php 
        // We included db_connect.php which creates a PDO object, which does not require an explicit close.
        // I have removed the MySQLi close statement: if (isset($conn)) { $conn->close(); }
    ?>
</body>
</html>