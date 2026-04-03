document.addEventListener('DOMContentLoaded', () => {

    const productsGrid = document.getElementById('products-grid');

    const searchInput = document.getElementById('product-search');

    const categoryButtons = document.querySelectorAll('.category-btn');

    const currentDateEl = document.getElementById('current-date');

    const cartItemsEl = document.getElementById('cart-items');

    const subtotalEl = document.getElementById('subtotal');

    const taxEl = document.getElementById('tax');

    const grandTotalEl = document.getElementById('grand-total');

    const orderTypeBtns = document.querySelectorAll('.tab-btn');

    const paymentMethodBtns = document.querySelectorAll('.method-btn');

    const punchOrderBtn = document.getElementById('punch-order-btn');

    const tableIdSelect = document.getElementById('table-id');

    const staffIdSelect = document.getElementById('staff-id');

    const orderNumberSpan = document.getElementById('order-number');

    const customerInfoDiv = document.getElementById('customer-info');

    const custPhoneInput = document.getElementById('cust-phone');

    const custNameInput = document.getElementById('cust-name');

    const receiptModal = document.getElementById('receiptModal');

    const receiptPreviewContent = document.getElementById('receipt-preview-content');

    const confirmPrintBtn = document.getElementById('confirm-print-btn');

    const pendingCountEl = document.getElementById('pending-count');



     let currentCategoryId = 'all';

    let searchQuery = '';

    let cart = [];

    let orderType = 'Dine In';

    let paymentMethod = 'Card';

    let lastOrderId = null;

    let resumeOrderId = null;



// Give focus to search input on load

    searchInput.focus();



    // Automatically refocus the search bar when clicking anywhere outside of other inputs

    document.addEventListener('click', (e) => {

        setTimeout(() => {

            const activeTag = document.activeElement ? document.activeElement.tagName : '';

            if (activeTag !== 'INPUT' && activeTag !== 'SELECT' && activeTag !== 'TEXTAREA') {

                searchInput.focus();

            }

        }, 10);

    });



    // Ensure any keypress instantly focuses the search bar if not in another input

    document.addEventListener('keydown', (e) => {

        const activeTag = document.activeElement ? document.activeElement.tagName : '';

        if (activeTag !== 'INPUT' && activeTag !== 'SELECT' && activeTag !== 'TEXTAREA') {

            searchInput.focus();

        }

    });





    // Initial load

    fetchProducts();

    updatePendingCount();

    checkResumeOrder();



    // Set Current Date

    const options = { weekday: 'long', year: 'numeric', month: 'short', day: 'numeric' };

    currentDateEl.innerText = new Date().toLocaleDateString('en-US', options);



    // Search event

    searchInput.addEventListener('input', (e) => {

        searchQuery = e.target.value;

        fetchProducts();

    });



    // Category click

    categoryButtons.forEach(btn => {

        btn.addEventListener('click', () => {

            categoryButtons.forEach(b => b.classList.remove('active'));

            btn.classList.add('active');

            currentCategoryId = btn.dataset.id;

            fetchProducts();

        });

    });



    // Order Type click

    orderTypeBtns.forEach(btn => {

        btn.addEventListener('click', () => {

            orderTypeBtns.forEach(b => b.classList.remove('active'));

            btn.classList.add('active');

            orderType = btn.dataset.type;



            if (orderType === 'Dine In') {

                tableIdSelect.closest('.table-selector').style.display = 'block';

                staffIdSelect.closest('.staff-selector').style.display = 'block';

                customerInfoDiv.style.display = 'none';

                tableIdSelect.disabled = false;

                staffIdSelect.disabled = false;

            } else {

                tableIdSelect.closest('.table-selector').style.display = 'none';

                staffIdSelect.closest('.staff-selector').style.display = 'none';

                tableIdSelect.disabled = true;

                staffIdSelect.disabled = true;

                tableIdSelect.value = '';

                staffIdSelect.value = '';



                if (orderType === 'Delivery') {

                    customerInfoDiv.style.display = 'block';

                } else {

                    customerInfoDiv.style.display = 'none';

                }

            }

            calculateTotals(); // Recalculate totals as service charges might change

        });

    });



    // Autocomplete customer name from phone

    custPhoneInput.addEventListener('change', (e) => {

        const phone = e.target.value;

        const options = document.querySelectorAll('#recent-customers option');

        options.forEach(opt => {

            if (opt.value === phone) {

                custNameInput.value = opt.innerText;

            }

        });

    });



    const discountInput = document.getElementById('discount-percent');



    // Payment Method click

    paymentMethodBtns.forEach(btn => {

        btn.addEventListener('click', () => {

            paymentMethodBtns.forEach(b => b.classList.remove('active'));

            btn.classList.add('active');

            paymentMethod = btn.dataset.method;

        });

    });



    // Discount Input Event (Fix for scope issue)

    if (discountInput) {

        discountInput.addEventListener('input', calculateTotals);

    }



    function fetchProducts() {

        const url = `ajax/fetch_products.php?search=${searchQuery}&category_id=${currentCategoryId}`;

        productsGrid.innerHTML = '<div class="loader">Searching...</div>';

        fetch(url)

            .then(res => res.json())

            .then(data => { renderProducts(data); })

            .catch(err => {

                console.error('Error fetching products:', err);

                productsGrid.innerHTML = '<div class="error">Failed to load products.</div>';

            });

    }



    function renderProducts(products) {

        if (products.length === 0) {

            productsGrid.innerHTML = '<div class="no-items">No products found.</div>';

            return;

        }

        const grouped = {};

        products.forEach(p => {

            const match = p.name.match(/^(.*?)\s*(\((.*?)\)|\[(.*?)\]|with\s+(.*)|No\s+(.*))$/i);

            const baseName = match ? match[1].trim() : p.name;

            const variantName = match ? (match[3] || match[4] || match[5] || match[6] || "").trim() : "Standard";

            if (!grouped[baseName]) { grouped[baseName] = { name: baseName, variants: [] }; }

            grouped[baseName].variants.push({ ...p, variantName });

        });



        productsGrid.innerHTML = Object.values(grouped).map((group, index) => {

            const placeholderImg = "https://img.freepik.com/free-photo/gourmet-pepperoni-pizza-with-fresh-ingredients-ready-eat-generated-by-ai_188544-38321.jpg";

            const displayImg = group.variants[0].image_url || placeholderImg;

            const firstVariant = group.variants[0];

            return `

            <div class="product-card" id="card-${index}">

                <div class="card-img-wrapper" style="width:120px; height:120px; margin:0 auto 10px; border-radius:50%; overflow:hidden; border:2px solid var(--accent);">

                    <img src="${displayImg}" alt="${group.name}" style="width:100%; height:100%; object-fit:cover;">

                </div>

                <h3 class="product-name" style="font-size: 1rem; height: 2.4em; overflow: hidden;">${group.name}</h3>

                <div class="variant-selector" style="display:flex; gap:5px; justify-content:center; flex-wrap:wrap; margin-bottom:10px;">

                    ${group.variants.map((v, vIdx) => `

                        <div class="variant-item">

                            <input type="radio" name="variant-${index}" id="v-${index}-${vIdx}" 

                                   value='${JSON.stringify(v).replace(/'/g, "&apos;")}' 

                                   ${vIdx === 0 ? 'checked' : ''} 

                                   onchange="updateCardPrice(${index}, this)">

                            <label class="variant-label" for="v-${index}-${vIdx}" style="font-size: 10px; padding: 4px 8px;">${v.variantName}</label>

                        </div>

                    `).join('')}

                </div>

                <p class="product-price" id="price-${index}" style="font-weight:bold; color:var(--accent);">Rs. ${parseFloat(firstVariant.price).toFixed(2)}</p>

                <button class="add-cart-btn" onclick="addToCartFromCard(${index})" style="width:100%; margin-top:10px; padding:8px; border-radius:8px;">Add to Cart</button>

            </div>

            `;

        }).join('');

    }



    window.updateCardPrice = (index, input) => {

        const variant = JSON.parse(input.value);

        document.getElementById(`price-${index}`).innerText = `Rs. ${parseFloat(variant.price).toFixed(2)}`;

    };



    window.addToCartFromCard = (index) => {

        const checkedInput = document.querySelector(`input[name="variant-${index}"]:checked`);

        if (checkedInput) {

            const variant = JSON.parse(checkedInput.value);

            addToCart(variant);

        }

    };



    window.addToCart = (product) => {

        const existing = cart.find(item => item.id === product.id);

        if (existing) { existing.quantity++; } else {

            const match = product.name.match(/^(.*?)\s*(\(.*\)|\[.*\])$/);

            const shortName = match ? match[1].trim() : product.name;

            const variantSuffix = product.name.match(/\((.*?)\)|\[(.*?)\]/);

            const size = variantSuffix ? (variantSuffix[1] || variantSuffix[2]) : "";



            // Store category name for discount exclusion logic

            const categoryName = product.category_name || "";



            cart.push({

                ...product,

                displayName: shortName,

                size: size,

                quantity: 1,

                category_name: categoryName

            });

        }

        updateCart();

    };



    window.updateQty = (id, delta) => {

        const item = cart.find(item => item.id == id);

        if (item) {

            item.quantity += delta;

            if (item.quantity <= 0) { cart = cart.filter(i => i.id != id); }

        }

        updateCart();

    };



    function updateCart() {

        if (cart.length === 0) { cartItemsEl.innerHTML = '<div class="empty-cart">No items in cart</div>'; } else {

            cartItemsEl.innerHTML = cart.map(item => `

                <div class="cart-item">

                    <div class="cart-item-info">

                        <div class="cart-item-text">

                            <span class="cart-item-name">${item.displayName} 

                                <small style="color:var(--accent); font-weight:bold;">${item.size ? '[' + item.size + ']' : ''}</small>

                            </span>

                            <span class="cart-item-price">Rs. ${parseFloat(item.price).toFixed(2)}</span>

                        </div>

                    </div>

                    <div class="quantity-controls">

                        <button class="qty-btn" onclick="updateQty('${item.id}', -1)">-</button>

                        <span>${item.quantity}</span>

                        <button class="qty-btn" onclick="updateQty('${item.id}', 1)">+</button>

                    </div>

                </div>

            `).join('');

        }

        calculateTotals();

    }



    function calculateTotals() {

        // Calculate total stats

        const subtotal = cart.reduce((acc, item) => acc + (item.price * item.quantity), 0);



        // Calculate Discountable Subtotal (Exclude Drinks)

        const discountableSubtotal = cart.reduce((acc, item) => {

            const cat = (item.category_name || "").toLowerCase();

            const name = (item.displayName || "").toLowerCase();



            // Check if item is a drink

            const isDrink = cat.includes('drink') || cat.includes('beverage') ||

                name.includes('drink') || name.includes('bottle') ||

                name.includes('liter') || name.includes('ltr');



            if (!isDrink) {

                return acc + (item.price * item.quantity);

            }

            return acc;

        }, 0);



        // Get service charge percentage from hidden field (we'll add this) or default to 2.5%

        const taxPercent = parseFloat(document.getElementById('service-charge-percent')?.value || 2.5) / 100;

        const tax = (orderType === 'Dine In') ? (subtotal * taxPercent) : 0; // Service Charge applies ONLY to Dine In



        // Get discount percentage

        const discountPercent = parseFloat(document.getElementById('discount-percent')?.value || 0) / 100;



        // Apply discount only on food items (not drinks)

        const discountAmount = discountableSubtotal * discountPercent;



        const total = subtotal + tax - discountAmount;



        subtotalEl.innerText = `Rs. ${subtotal.toFixed(2)}`;

        taxEl.innerText = `Rs. ${tax.toFixed(2)}`;



        const discountAmountEl = document.getElementById('discount-amount');

        if (discountAmountEl) {

            discountAmountEl.innerText = `Rs. ${discountAmount.toFixed(2)}`;

        }



        grandTotalEl.innerText = `Rs. ${total.toFixed(2)}`;

    }



    function updatePendingCount() {

        fetch('ajax/active_orders.php')

            .then(res => res.json())

            .then(data => {

                if (data.success && pendingCountEl) {

                    pendingCountEl.innerText = data.orders.length;

                    pendingCountEl.style.display = data.orders.length > 0 ? 'flex' : 'none';

                }

            });

    }



    const confirmationModal = document.getElementById('orderConfirmationModal');

    const finalConfirmBtn = document.getElementById('final-confirm-btn');

    const confirmationDetails = document.getElementById('confirmation-details');



    punchOrderBtn.addEventListener('click', () => {

        if (cart.length === 0) { alert('Please add items to cart first.'); return; }

        if (orderType === 'Dine In' && !staffIdSelect.value) { alert('Please select staff member.'); return; }



        // Build Confirmation Summary

        let summaryHtml = '<table style="width:100%; font-size:12px;">';

        cart.forEach(item => {

            summaryHtml += `<tr>

                <td style="padding:2px;">${item.displayName} ${item.size ? '(' + item.size + ')' : ''}</td>

                <td style="padding:2px; text-align:center;">x${item.quantity}</td>

                <td style="padding:2px; text-align:right;">${(item.price * item.quantity).toFixed(0)}</td>

            </tr>`;

        });

        summaryHtml += '</table><hr style="border:0; border-top:1px dashed #666; margin:5px 0;">';

        summaryHtml += `<div style="display:flex; justify-content:space-between; font-weight:bold;">

            <span>Grand Total:</span>

            <span>${grandTotalEl.innerText}</span>

        </div>`;



        confirmationDetails.innerHTML = summaryHtml;

        confirmationModal.style.display = 'flex';

    });



    finalConfirmBtn.addEventListener('click', () => {

        processOrder();

    });



    function processOrder() {

        const orderData = {

            order_id: resumeOrderId,

            order_number: orderNumberSpan.innerText,

            table_id: tableIdSelect.value,

            staff_id: staffIdSelect.value,

            customer_name: custNameInput.value,

            customer_phone: custPhoneInput.value,

            order_type: orderType,

            payment_method: paymentMethod,

            cart: cart,

            status: 'pending',

            subtotal: parseFloat(subtotalEl.innerText.replace('Rs. ', '')),

            tax: parseFloat(taxEl.innerText.replace('Rs. ', '')),

            discount_percent: parseFloat(document.getElementById('discount-percent')?.value || 0),

            discount: parseFloat(document.getElementById('discount-amount')?.innerText.replace('Rs. ', '') || 0),

            grand_total: parseFloat(grandTotalEl.innerText.replace('Rs. ', ''))

        };



        // Disable buttons

        finalConfirmBtn.disabled = true;

        finalConfirmBtn.innerText = 'Processing...';



        fetch('ajax/process_order.php', {

            method: 'POST',

            headers: { 'Content-Type': 'application/json' },

            body: JSON.stringify(orderData)

        })

            .then(res => res.json())

            .then(data => {

                if (data.success) {

                    // alert('Order Sent to Kitchen'); // Removed alert per flow preference

                    // Trigger KOT Printing

                    window.open(`print_receipt.php?order_id=${data.order_id}&type=kot`, '_blank', 'width=450,height=700');

                    resetPOS();

                    updatePendingCount();

                    confirmationModal.style.display = 'none';

                } else {

                    alert('Error: ' + data.message);

                }

            })

            .catch(err => alert("Network Error"))

            .finally(() => {

                finalConfirmBtn.disabled = false;

                finalConfirmBtn.innerText = 'Confirm & Print KOT';

            });

    }



    function checkResumeOrder() {

        const urlParams = new URLSearchParams(window.location.search);

        const orderId = urlParams.get('resume_order_id');

        if (orderId) {

            resumeOrderId = orderId;

            loadOrderForResume(orderId);

        }

    }



    function loadOrderForResume(orderId) {

        fetch(`ajax/get_order_details.php?order_id=${orderId}`)

            .then(res => res.json())

            .then(data => {

                if (data.success) {

                    const order = data.order;

                    orderNumberSpan.innerText = order.order_number;

                    tableIdSelect.value = order.table_id || '';

                    staffIdSelect.value = order.staff_id || '';

                    custNameInput.value = order.customer_name || '';

                    custPhoneInput.value = order.customer_phone || '';

                    orderType = order.order_type;



                    // Update UI buttons

                    orderTypeBtns.forEach(btn => {

                        btn.classList.toggle('active', btn.dataset.type === orderType);

                    });



                    // Trigger order type UI change logic

                    const activeBtn = Array.from(orderTypeBtns).find(btn => btn.dataset.type === orderType);

                    if (activeBtn) activeBtn.click();



                    cart = order.items.map(i => {

                        const match = i.product_name.match(/^(.*?)\s*(\(.*\)|\[.*\])$/);

                        const shortName = match ? match[1].trim() : i.product_name;

                        const variantSuffix = i.product_name.match(/\((.*?)\)|\[(.*?)\]/);

                        const size = variantSuffix ? (variantSuffix[1] || variantSuffix[2]) : "";

                        return {

                            id: i.product_id,

                            displayName: shortName,

                            size: size,

                            price: i.price,

                            quantity: i.quantity,

                            created_at: i.created_at

                        };

                    });

                    updateCart();

                    punchOrderBtn.innerText = 'Update Order (Punch Again)';

                }

            });

    }



    function resetPOS() {

        cart = [];

        resumeOrderId = null;

        updateCart();

        tableIdSelect.value = '';

        staffIdSelect.value = '';

        custNameInput.value = '';

        custPhoneInput.value = '';



        // Clear URL if we were resuming

        window.history.replaceState({}, document.title, window.location.pathname);



        // Refresh order number

        location.reload();

    }



    window.onclick = function (event) {

        if (event.target == receiptModal) receiptModal.style.display = 'none';

    };

});

