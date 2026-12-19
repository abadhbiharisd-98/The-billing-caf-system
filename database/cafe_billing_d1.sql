-- Cloudflare D1 (SQLite) Schema & Seed Data for Simple Cafe Billing System

CREATE TABLE IF NOT EXISTS `categories` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `name` TEXT NOT NULL,
  `description` TEXT NOT NULL
);

INSERT INTO `categories` (`id`, `name`, `description`) VALUES
(1, 'Meals', 'Sample Category '),
(2, 'Bread', 'Bread'),
(3, 'Beverages', 'Beverages');

CREATE TABLE IF NOT EXISTS `orders` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `ref_no` TEXT NOT NULL,
  `total_amount` REAL NOT NULL,
  `amount_tendered` REAL NOT NULL,
  `order_number` INTEGER NOT NULL,
  `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO `orders` (`id`, `ref_no`, `total_amount`, `amount_tendered`, `order_number`, `date_created`) VALUES
(1, '989742510629', 170, 300, 1, '2020-11-02 15:29:46'),
(2, '590267910401', 115, 0, 0, '2020-11-02 16:06:07');

CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `order_id` INTEGER NOT NULL,
  `product_id` INTEGER NOT NULL,
  `qty` INTEGER NOT NULL,
  `price` REAL NOT NULL,
  `amount` REAL NOT NULL
);

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `qty`, `price`, `amount`) VALUES
(1, 1, 4, 1, 70, 70),
(2, 1, 3, 1, 100, 100),
(3, 2, 3, 1, 100, 100),
(4, 2, 2, 1, 15, 15);

CREATE TABLE IF NOT EXISTS `products` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `category_id` INTEGER NOT NULL,
  `name` TEXT NOT NULL,
  `description` TEXT NOT NULL,
  `price` REAL NOT NULL,
  `status` INTEGER NOT NULL DEFAULT 1
);

INSERT INTO `products` (`id`, `category_id`, `name`, `description`, `price`, `status`) VALUES
(1, 1, 'Sample 1', 'Sample 1', 500, 1),
(2, 3, 'Iced Tea', 'Iced Tea', 15, 1),
(3, 1, 'Sample 2', 'Sample 2', 100, 1),
(4, 1, 'Fried Chicken Solo', 'Fried Chicken Solo w/ rice', 70, 1);

CREATE TABLE IF NOT EXISTS `system_settings` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `name` TEXT NOT NULL,
  `email` TEXT NOT NULL,
  `contact` TEXT NOT NULL,
  `cover_img` TEXT NOT NULL,
  `about_content` TEXT NOT NULL
);

INSERT INTO `system_settings` (`id`, `name`, `email`, `contact`, `cover_img`, `about_content`) VALUES
(1, 'Simple Cafe Billing System', '', '', '', '');

CREATE TABLE IF NOT EXISTS `users` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `name` TEXT NOT NULL,
  `username` TEXT NOT NULL,
  `password` TEXT NOT NULL,
  `type` INTEGER NOT NULL DEFAULT 3
);

INSERT INTO `users` (`id`, `name`, `username`, `password`, `type`) VALUES
(1, 'admin', 'admin', '0192023a7bbd73250516f069df18b500', 1),
(2, 'staff', 'staff', 'de9bf5643eabf80f4a56fda3bbb84483', 2);
