-- 7aBaSLa Store : base de données du lab (FAUSSES données uniquement)
-- Création : sqlite3 data/app.db < init.sql
-- Relancer ce fichier remet la base à zéro.

PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    username      TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    full_name     TEXT NOT NULL,
    email         TEXT NOT NULL,
    phone         TEXT,
    role          TEXT NOT NULL DEFAULT 'customer' CHECK (role IN ('customer', 'admin')),
    avatar        TEXT,
    created_at    TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE products (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT NOT NULL,
    category    TEXT NOT NULL,
    description TEXT NOT NULL,
    price       REAL NOT NULL,
    stock       INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE reviews (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    rating     INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment    TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE orders (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    status     TEXT NOT NULL DEFAULT 'paid',
    address    TEXT NOT NULL,
    card_last4 TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE order_items (
    order_id   INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    product_id INTEGER NOT NULL REFERENCES products(id),
    quantity   INTEGER NOT NULL,
    unit_price REAL NOT NULL
);

CREATE TABLE messages (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    name       TEXT NOT NULL,
    email      TEXT NOT NULL,
    subject    TEXT NOT NULL,
    body       TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- Comptes de test (mots de passe faibles exprès, listés dans README.md)
INSERT INTO users (username, password_hash, full_name, email, phone, role) VALUES
('admin',   '$2y$10$QbAepTZX/TQzH.0RbOnbQuo5nGxGeoipD8Fr3hcJqeX29RuqwKS8K', 'Store Administrator', 'admin@store.7abasla.lab',   '+212 600-000001', 'admin'),
('alice',   '$2y$10$5sdjQLr4ht14QnIB3dFMPOUSh9UCfp3z0nWmjrcXXYsZYazy0JYvK', 'Alice Martin',        'alice@example.lab',         '+212 600-000002', 'customer'),
('bob',     '$2y$10$ik8ZtJNuMA8xS2/tZQ8HWe/.BFaywRw0EjZ0bclqFHVEKSisg8eai', 'Bob Haddad',          'bob@example.lab',           '+212 600-000003', 'customer'),
('charlie', '$2y$10$ZZSr4NKdE1gU.rsKZuKpDO4.IjAMjO/PedzerRhHiRQGkgfbXlC92', 'Charlie Benali',      'charlie@example.lab',       '+212 600-000004', 'customer');

INSERT INTO products (name, category, description, price, stock) VALUES
('Laptop ProBook 14',      'Laptops',     '14-inch business laptop, 16 GB RAM, 512 GB SSD.',        8990.00, 12),
('Laptop Air 13',          'Laptops',     'Light 13-inch laptop for students, 8 GB RAM.',           6490.00, 20),
('Mechanical Keyboard K7', 'Accessories', 'Backlit mechanical keyboard, blue switches, AZERTY.',      690.00, 45),
('Wireless Mouse M2',      'Accessories', 'Silent wireless mouse, USB receiver, 18-month battery.',   199.00, 80),
('27-inch Monitor QHD',    'Monitors',    '27-inch IPS monitor, 2560x1440, 75 Hz, HDMI and DP.',     2790.00,  9),
('USB-C Dock 8-in-1',      'Accessories', 'USB-C dock with HDMI, Ethernet, 3 USB-A, SD reader.',      549.00, 30),
('Home Router AX3000',     'Networking',  'Wi-Fi 6 router, 4 gigabit ports, WPA3.',                  1190.00, 15),
('8-port Gigabit Switch',  'Networking',  'Unmanaged metal switch, 8 x 1 Gb/s ports.',                349.00, 25);

INSERT INTO reviews (product_id, user_id, rating, comment) VALUES
(1, 2, 5, 'Fast and quiet, perfect for work.'),
(1, 3, 4, 'Good laptop, the battery could be better.'),
(3, 4, 5, 'Great keyboard, very nice to type on.'),
(7, 2, 3, 'Works well but the setup page is slow.');

INSERT INTO orders (user_id, status, address, card_last4, created_at) VALUES
(2, 'delivered', '12 Rue des Lilas, Tanger',      '4242', '2026-11-02 10:15:00'),
(3, 'shipped',   '5 Avenue Hassan II, Tetouan',   '1881', '2026-12-01 16:40:00'),
(2, 'paid',      '12 Rue des Lilas, Tanger',      '4242', '2026-12-10 09:05:00'),
(4, 'delivered', '88 Boulevard Pasteur, Tanger',  '0005', '2026-12-12 18:20:00');

INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES
(1, 1, 1, 8990.00), (1, 4, 1, 199.00),
(2, 3, 2, 690.00),
(3, 5, 1, 2790.00), (3, 6, 1, 549.00),
(4, 7, 1, 1190.00), (4, 8, 1, 349.00);

INSERT INTO messages (name, email, subject, body) VALUES
('Bob Haddad', 'bob@example.lab', 'Delivery', 'Hello, when will my order #2 arrive?');
