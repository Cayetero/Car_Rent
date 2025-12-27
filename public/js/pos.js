// Cart state
let cart = [];
let allItems = [];
let customers = [];

// Item icons mapping
const itemIcons = {
    'Photography': '📷',
    'Drones': '🚁',
    'Computers': '💻',
    'Action Cameras': '📹',
    'Lighting': '💡',
    'Audio': '🎤',
    'Projectors': '📽️'
};

// Initialize POS
document.addEventListener('DOMContentLoaded', async () => {
    await loadItems();
    await loadCustomers();
    setDefaultDates();
});

// Load all items
async function loadItems() {
    try {
        const data = await apiRequest('items.php');

        if (data.success) {
            allItems = data.data;
            renderItems(allItems);
        }
    } catch (error) {
        console.error('Failed to load items:', error);
        showAlert('Failed to load items', 'error');
    }
}

// Render items grid
function renderItems(items) {
    const grid = document.getElementById('itemsGrid');

    if (items.length === 0) {
        grid.innerHTML = `
            <div style="grid-column: 1 / -1; text-align: center; padding: var(--spacing-xl); color: var(--text-secondary);">
                No items available
            </div>
        `;
        return;
    }

    grid.innerHTML = items.map(item => `
        <div class="item-card fade-in" onclick="addToCart(${item.id})">
            <div class="item-image">
                ${itemIcons[item.category] || '📦'}
            </div>
            <div class="item-name">${item.name}</div>
            <div class="item-category">${item.category}</div>
            <div class="item-price">${formatCurrency(item.daily_rate)}/day</div>
            <div style="color: var(--text-secondary); font-size: 0.875rem; margin-top: var(--spacing-xs);">
                ${item.quantity_available} available
            </div>
        </div>
    `).join('');
}

// Filter items
function filterItems() {
    const search = document.getElementById('searchInput').value.toLowerCase();
    const filtered = allItems.filter(item =>
        item.name.toLowerCase().includes(search) ||
        item.category.toLowerCase().includes(search) ||
        item.description.toLowerCase().includes(search)
    );
    renderItems(filtered);
}

// Load customers
async function loadCustomers() {
    try {
        const select = document.getElementById('customerSelect');
        const user = await checkAuth();

        if (!user) return;

        // If Admin or Staff, fetch all customers
        if (user.role === 'admin' || user.role === 'staff') {
            const data = await apiRequest('users.php');
            if (data.success && data.data.length > 0) {
                select.innerHTML = '<option value="">Select Customer...</option>' +
                    data.data.map(c => `<option value="${c.id}">${c.username} (${c.email})</option>`).join('');
                return;
            }
        }

        // Fallback: If customer (or fetch failed), just show current user
        // Note: A customer shouldn't really be accessing POS, but if they do, they can only select themselves
        select.innerHTML = `<option value="${user.id}">${user.username} (${user.email})</option>`;

    } catch (error) {
        console.error('Failed to load customers:', error);
        showAlert('Failed to load customers list', 'error');
    }
}

// Set default rental dates
function setDefaultDates() {
    const now = new Date();
    const tomorrow = new Date(now.getTime() + 24 * 60 * 60 * 1000);

    document.getElementById('rentalStart').value = now.toISOString().slice(0, 16);
    document.getElementById('rentalEnd').value = tomorrow.toISOString().slice(0, 16);
}

// Add item to cart
function addToCart(itemId) {
    const item = allItems.find(i => i.id === itemId);

    if (!item) return;

    if (item.quantity_available <= 0) {
        showAlert('Item is out of stock', 'error');
        return;
    }

    const existingItem = cart.find(i => i.item_id === itemId);

    if (existingItem) {
        if (existingItem.quantity >= item.quantity_available) {
            showAlert('Maximum quantity reached', 'error');
            return;
        }
        existingItem.quantity++;
    } else {
        cart.push({
            item_id: itemId,
            name: item.name,
            rate: parseFloat(item.daily_rate),
            quantity: 1,
            max_quantity: item.quantity_available
        });
    }

    renderCart();
    showAlert(`${item.name} added to cart`, 'success');
}

// Remove item from cart
function removeFromCart(itemId) {
    cart = cart.filter(item => item.item_id !== itemId);
    renderCart();
}

// Update item quantity
function updateQuantity(itemId, delta) {
    const item = cart.find(i => i.item_id === itemId);

    if (!item) return;

    const newQuantity = item.quantity + delta;

    if (newQuantity <= 0) {
        removeFromCart(itemId);
        return;
    }

    if (newQuantity > item.max_quantity) {
        showAlert('Maximum quantity reached', 'error');
        return;
    }

    item.quantity = newQuantity;
    renderCart();
}

// Render cart
function renderCart() {
    const cartContainer = document.getElementById('cartItems');

    if (cart.length === 0) {
        cartContainer.innerHTML = `
            <p style="text-align: center; color: var(--text-secondary); padding: var(--spacing-lg);">
                Cart is empty
            </p>
        `;
        updateCartTotal();
        return;
    }

    cartContainer.innerHTML = cart.map(item => {
        const subtotal = item.rate * item.quantity;
        return `
            <div class="cart-item">
                <div style="flex: 1;">
                    <div style="font-weight: 600;">${item.name}</div>
                    <div style="color: var(--text-secondary); font-size: 0.875rem;">
                        ${formatCurrency(item.rate)} × ${item.quantity}
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: var(--spacing-md);">
                    <div class="cart-item-qty">
                        <button class="qty-btn" onclick="updateQuantity(${item.item_id}, -1)">-</button>
                        <span style="min-width: 30px; text-align: center;">${item.quantity}</span>
                        <button class="qty-btn" onclick="updateQuantity(${item.item_id}, 1)">+</button>
                    </div>
                    <div style="font-weight: 600; min-width: 80px; text-align: right;">
                        ${formatCurrency(subtotal)}
                    </div>
                    <button class="btn btn-danger" style="padding: 0.5rem;" onclick="removeFromCart(${item.item_id})">
                        🗑️
                    </button>
                </div>
            </div>
        `;
    }).join('');

    updateCartTotal();
}

// Update cart total
function updateCartTotal() {
    const total = cart.reduce((sum, item) => sum + (item.rate * item.quantity), 0);

    document.getElementById('cartSubtotal').textContent = formatCurrency(total);
    document.getElementById('cartTotal').textContent = formatCurrency(total);
}

// Process transaction
async function processTransaction() {
    if (cart.length === 0) {
        showAlert('Cart is empty', 'error');
        return;
    }

    const customerId = document.getElementById('customerSelect').value;
    const rentalStart = document.getElementById('rentalStart').value;
    const rentalEnd = document.getElementById('rentalEnd').value;
    const paymentMethod = document.getElementById('paymentMethod').value;

    if (!customerId || !rentalStart || !rentalEnd) {
        showAlert('Please fill in all required fields', 'error');
        return;
    }

    const items = cart.map(item => ({
        item_id: item.item_id,
        quantity: item.quantity,
        rate: item.rate,
        subtotal: item.rate * item.quantity
    }));

    try {
        const data = await apiRequest('transactions.php', {
            method: 'POST',
            body: JSON.stringify({
                customer_id: customerId,
                rental_start: rentalStart,
                rental_end: rentalEnd,
                payment_method: paymentMethod,
                items: items
            })
        });

        if (data.success) {
            showAlert('Transaction processed successfully!', 'success');

            // Generate receipt
            await generateReceipt(data.data.id);

            // Clear cart
            cart = [];
            renderCart();

            // Redirect to receipt
            setTimeout(() => {
                window.location.href = `receipt.html?transaction=${data.data.id}`;
            }, 1500);
        } else {
            showAlert(data.message, 'error');
        }
    } catch (error) {
        console.error('Transaction failed:', error);
        showAlert('Transaction failed. Please try again.', 'error');
    }
}

// Generate receipt
async function generateReceipt(transactionId) {
    try {
        await apiRequest('receipts.php', {
            method: 'POST',
            body: JSON.stringify({
                transaction_id: transactionId
            })
        });
    } catch (error) {
        console.error('Failed to generate receipt:', error);
    }
}
