// Load dashboard data
async function loadDashboard() {
    await Promise.all([
        loadStatistics(),
        loadRecentTransactions()
    ]);
}

// Load statistics
async function loadStatistics() {
    try {
        const data = await apiRequest('dashboard.php?action=stats');

        if (data.success) {
            const stats = data.data;

            document.getElementById('totalRevenue').textContent = formatCurrency(stats.total_revenue);
            document.getElementById('activeRentals').textContent = stats.active_rentals;
            document.getElementById('availableItems').textContent = stats.available_items;
            document.getElementById('totalCustomers').textContent = stats.total_customers;
            document.getElementById('todayRevenue').textContent = formatCurrency(stats.today_revenue);
            document.getElementById('todayTransactions').textContent = stats.today_transactions;
        }
    } catch (error) {
        console.error('Failed to load statistics:', error);
    }
}

// Load recent transactions
async function loadRecentTransactions() {
    try {
        const data = await apiRequest('dashboard.php?action=recent&limit=10');

        const tbody = document.getElementById('transactionsTable');

        if (data.success && data.data.length > 0) {
            tbody.innerHTML = data.data.map(transaction => `
                <tr>
                    <td><strong>${transaction.transaction_code}</strong></td>
                    <td>${transaction.customer_name}</td>
                    <td>${formatCurrency(transaction.total_amount)}</td>
                    <td>${getStatusBadge(transaction.status)}</td>
                    <td>${formatDate(transaction.created_at)}</td>
                    <td>
                        <button class="btn btn-secondary" style="padding: 0.5rem 1rem;" onclick="viewTransaction(${transaction.id})">
                            View
                        </button>
                    </td>
                </tr>
            `).join('');
        } else {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" style="text-align: center; padding: var(--spacing-xl); color: var(--text-secondary);">
                        No transactions yet
                    </td>
                </tr>
            `;
        }
    } catch (error) {
        console.error('Failed to load transactions:', error);
        document.getElementById('transactionsTable').innerHTML = `
            <tr>
                <td colspan="6" style="text-align: center; padding: var(--spacing-xl); color: var(--error);">
                    Failed to load transactions
                </td>
            </tr>
        `;
    }
}

// View transaction details
async function viewTransaction(id) {
    try {
        const data = await apiRequest(`transactions.php?id=${id}`);

        if (data.success) {
            const transaction = data.data;

            // Create modal or redirect to receipt
            const hasReceipt = confirm(`Transaction: ${transaction.transaction_code}\nAmount: ${formatCurrency(transaction.total_amount)}\nStatus: ${transaction.status}\n\nView receipt?`);

            if (hasReceipt) {
                window.location.href = `receipt.html?transaction=${id}`;
            }
        }
    } catch (error) {
        console.error('Failed to load transaction:', error);
        showAlert('Failed to load transaction details', 'error');
    }
}

// Initialize dashboard
document.addEventListener('DOMContentLoaded', () => {
    loadDashboard();

    // Refresh data every 30 seconds
    setInterval(loadDashboard, 30000);
});
