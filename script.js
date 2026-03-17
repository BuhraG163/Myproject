// Ключ для хранения товаров в localStorage
const STORAGE_KEY = 'products';

// Загрузка товаров из localStorage
function loadProducts() {
    const data = localStorage.getItem(STORAGE_KEY);
    return data ? JSON.parse(data) : [];
}

// Сохранение товаров в localStorage
function saveProducts(products) {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(products));
}

// Форматирование числа с двумя знаками после запятой
function formatMoney(amount) {
    return Number(amount).toFixed(2);
}

// Расчёт НДС для одной позиции
function calculateItemVat(price, quantity, vatRate) {
    const base = price * quantity;
    const vat = base * vatRate / 100;
    return {
        base: base,
        vat: vat,
        total: base + vat
    };
}

// Обновление таблицы и итогов
function renderTable() {
    const products = loadProducts();
    const tbody = document.getElementById('productTableBody');
    const emptyMsg = document.getElementById('emptyMessage');
    
    tbody.innerHTML = '';
    
    if (products.length === 0) {
        emptyMsg.style.display = 'block';
        document.getElementById('totalWithoutVat').textContent = '0.00';
        document.getElementById('totalVat').textContent = '0.00';
        document.getElementById('totalWithVat').textContent = '0.00';
        return;
    }
    
    emptyMsg.style.display = 'none';
    
    let totalBase = 0;
    let totalVat = 0;
    
    products.forEach((product, index) => {
        const { base, vat, total } = calculateItemVat(product.price, product.quantity, product.vat);
        totalBase += base;
        totalVat += vat;
        
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${escapeHtml(product.name)}</td>
            <td>${formatMoney(product.price)}</td>
            <td>${product.quantity}</td>
            <td>${product.vat}%</td>
            <td>${formatMoney(base)}</td>
            <td>${formatMoney(vat)}</td>
            <td>${formatMoney(total)}</td>
            <td>
                <button class="btn btn-sm btn-warning editBtn" data-index="${index}">✏️</button>
                <button class="btn btn-sm btn-danger deleteBtn" data-index="${index}">🗑️</button>
            </td>
        `;
        tbody.appendChild(row);
    });
    
    document.getElementById('totalWithoutVat').textContent = formatMoney(totalBase);
    document.getElementById('totalVat').textContent = formatMoney(totalVat);
    document.getElementById('totalWithVat').textContent = formatMoney(totalBase + totalVat);
}

// Простая защита от XSS
function escapeHtml(unsafe) {
    return unsafe.replace(/[&<>"']/g, function(m) {
        if (m === '&') return '&amp;';
        if (m === '<') return '&lt;';
        if (m === '>') return '&gt;';
        if (m === '"') return '&quot;';
        return '&#039;';
    });
}

// Добавление товара
document.getElementById('productForm').addEventListener('submit', (e) => {
    e.preventDefault();
    
    const name = document.getElementById('name').value.trim();
    const price = parseFloat(document.getElementById('price').value);
    const quantity = parseInt(document.getElementById('quantity').value, 10);
    const vat = parseInt(document.getElementById('vat').value, 10);
    
    if (!name || isNaN(price) || price <= 0 || isNaN(quantity) || quantity <= 0) {
        alert('Пожалуйста, заполните все поля корректно.');
        return;
    }
    
    const products = loadProducts();
    products.push({ name, price, quantity, vat });
    saveProducts(products);
    
    document.getElementById('name').value = '';
    document.getElementById('price').value = '';
    document.getElementById('quantity').value = '1';
    document.getElementById('vat').value = '20';
    
    renderTable();
});

// Удаление товара (обработчик через делегирование)
document.getElementById('productTableBody').addEventListener('click', (e) => {
    if (e.target.classList.contains('deleteBtn')) {
        const index = e.target.getAttribute('data-index');
        if (index !== null) {
            const products = loadProducts();
            products.splice(index, 1);
            saveProducts(products);
            renderTable();
        }
    }
});

// Редактирование товара
let editModal;
document.addEventListener('DOMContentLoaded', () => {
    editModal = new bootstrap.Modal(document.getElementById('editModal'));
    
    document.getElementById('productTableBody').addEventListener('click', (e) => {
        if (e.target.classList.contains('editBtn')) {
            const index = e.target.getAttribute('data-index');
            const products = loadProducts();
            const product = products[index];
            
            document.getElementById('editIndex').value = index;
            document.getElementById('editName').value = product.name;
            document.getElementById('editPrice').value = product.price;
            document.getElementById('editQuantity').value = product.quantity;
            document.getElementById('editVat').value = product.vat;
            
            editModal.show();
        }
    });
});

// Сохранение изменений после редактирования
document.getElementById('saveEditBtn').addEventListener('click', () => {
    const index = document.getElementById('editIndex').value;
    const name = document.getElementById('editName').value.trim();
    const price = parseFloat(document.getElementById('editPrice').value);
    const quantity = parseInt(document.getElementById('editQuantity').value, 10);
    const vat = parseInt(document.getElementById('editVat').value, 10);
    
    if (!name || isNaN(price) || price <= 0 || isNaN(quantity) || quantity <= 0) {
        alert('Пожалуйста, заполните все поля корректно.');
        return;
    }
    
    const products = loadProducts();
    products[index] = { name, price, quantity, vat };
    saveProducts(products);
    renderTable();
    editModal.hide();
});

// Очистка всех товаров
document.getElementById('clearAllBtn').addEventListener('click', () => {
    if (confirm('Вы уверены, что хотите удалить все товары?')) {
        localStorage.removeItem(STORAGE_KEY);
        renderTable();
    }
});

// Пересчёт
document.getElementById('calculateBtn').addEventListener('click', renderTable);

// Сохранение заказа на сервер
document.getElementById('saveOrderBtn').addEventListener('click', async () => {
    const products = loadProducts();
    if (products.length === 0) {
        alert('Нет товаров для сохранения.');
        return;
    }
    
    try {
        const response = await fetch('api/save_order.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ products })
        });
        
        const result = await response.json();
        if (result.success) {
            alert('Заказ успешно сохранён!');
            localStorage.removeItem(STORAGE_KEY);
            renderTable();
        } else {
            alert('Ошибка при сохранении: ' + result.error);
        }
    } catch (error) {
        alert('Ошибка соединения с сервером.');
        console.error(error);
    }
});

// Первоначальная отрисовка
renderTable();