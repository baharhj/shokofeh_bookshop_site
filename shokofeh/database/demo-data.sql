/* حساب‌ها، کتاب‌ها و سفارش‌های نمونه (اختیاری). بعد از database.sql و فقط برای تست و ارائه Import کنید. */
-- استفاده از UTF-8 و انتخاب دیتابیس
SET NAMES utf8mb4;
USE shokofeh;

-- حساب‌های نمونه‌ی مشتری و فروشنده (فقط برای تست)
/* ===================== داده‌های اولیه ===================== */
INSERT INTO Users (UserId, RoleId, FirstName, LastName, Email, Phone, PasswordHash) VALUES
 (1, 2, 'Shokofeh', 'Store',  'seller@shokofeh.test',   '+98 912 345 6789', '$2y$10$W3mDvTxRsoSo81dtk6BPWOZ1G9ynSmb4EtYm221dbkWkoYvMz2el.'),
 (2, 1, 'Bahar',    'Hejazi', 'customer@shokofeh.test', '+98 912 111 2233', '$2y$10$PRbGlVcAe/tC8NWv8qqNPe1wmhaQ.Kmf7GVyCPd9ZgkfqVScLkcnq'),
 (3, 2, 'Violet',   'Shelf',  'seller2@shokofeh.test',  '+98 912 222 3344', '$2y$10$CRkY63s/5Wg1sg9YAbUmCuHPOzDtPkoRnn.fj.gyihIX/YmbFrbpG');
-- فروشگاه‌های نمونه
INSERT INTO Sellers (SellerId, UserId, ShopName, Description, ContactEmail, ContactPhone, Address) VALUES
 (1, 1, 'Shokofeh Official Store', 'The main Shokofeh bookstore: teen fiction, fantasy and sci-fi.', 'info@shokofeh.com', '+98 51 12345678', 'Mashhad, Iran'),
 (2, 3, 'Violet Shelf Books',      'Demo second seller used to verify that sellers only see their own data.', 'violet@shokofeh.test', '+98 912 222 3344', 'Mashhad, Iran');
-- کتاب‌های نمونه
INSERT INTO Products (ProductId, SellerId, CategoryId, Title, Author, Publisher, Pages, Language, Description, Price, Stock, SoldCount, InitialRating) VALUES
 (1, 1, 2, 'Scythe',      'Neal Shusterman', 'Simon & Schuster', 448, 'English', 'In a future where humanity has conquered death, two teenagers are chosen to apprentice as Scythes—individuals responsible for population control. A gripping dystopian novel exploring morality, power, and the value of life.', 18.99, 40, 120, 4.7),
 (2, 1, 2, 'Thunderhead',  'Neal Shusterman', 'Simon & Schuster', 512, 'English', 'As corruption spreads through the Scythedom, Citra and Rowan struggle to protect humanity while the all-seeing Thunderhead watches events unfold.', 19.99, 34, 95, 4.8),
 (3, 1, 2, 'The Toll',     'Neal Shusterman', 'Simon & Schuster', 640, 'English', 'The thrilling conclusion to the Arc of a Scythe trilogy where the fate of humanity depends on impossible choices.', 20.99, 30, 88, 4.8),
 (4, 1, 2, 'Gleanings',    'Neal Shusterman', 'Simon & Schuster', 432, 'English', 'A collection of stories expanding the Arc of a Scythe universe with untold adventures and unforgettable characters.', 17.99, 25, 40, 4.7),
 (5, 1, 1, 'The School for Good and Evil', 'Soman Chainani', 'HarperCollins', 488, 'English', 'Best friends Sophie and Agatha are taken to a magical school where children train to become fairy tale heroes or villains—but nothing is as it seems.', 17.99, 45, 150, 4.6),
 (6, 1, 1, 'A World Without Princes', 'Soman Chainani', 'HarperCollins', 448, 'English', 'The second adventure in The School for Good and Evil series, where friendship is tested and the balance between Good and Evil begins to shift.', 17.99, 38, 70, 4.6),
 (7, 1, 5, 'Powerless',    'Lauren Roberts',  'Simon & Schuster', 528, 'English', 'An ordinary girl hides her greatest secret while surviving in a kingdom ruled by the powerful and falling for the prince sworn to destroy her.', 19.99, 50, 210, 4.8),
 (8, 1, 5, 'Powerful',     'Lauren Roberts',  'Simon & Schuster', 384, 'English', 'A companion novel to Powerless revealing untold stories, unforgettable friendships, and impossible sacrifices.', 16.99, 42, 64, 4.6),
 (9,  2, 4, 'Escape Me',  'Author not specified', NULL, NULL, 'English', 'Description coming soon.', 29.99, 15, 12, NULL),
 (10, 2, 4, 'Reckless',   'Author not specified', NULL, NULL, 'English', 'Description coming soon.', 21.99, 20, 18, NULL),
 (11, 2, 4, 'Fearful',    'Author not specified', NULL, NULL, 'English', 'Description coming soon.', 25.99, 3,  9,  NULL),
 (12, 2, 4, 'Fearless',   'Author not specified', NULL, NULL, 'English', 'Description coming soon.', 27.99, 0,  14, NULL);
-- عکس جلد هر کتاب
INSERT INTO ProductImages (ProductId, ImagePath, IsPrimary, SortOrder) VALUES
 (1,  'images/books/scythe.jpg', 1, 0),
 (2,  'images/books/thunderhead.jpg', 1, 0),
 (3,  'images/books/the toll.jpg', 1, 0),
 (4,  'images/books/gleanings.jpg', 1, 0),
 (5,  'images/books/school good and evil.jpg', 1, 0),
 (6,  'images/books/school good and evil (2).jpg', 1, 0),
 (7,  'images/books/powerless.jpg', 1, 0),
 (8,  'images/books/powerful.jpg', 1, 0),
 (9,  'images/books/escape me.jpg', 1, 0),
 (10, 'images/books/reckless.jpg', 1, 0),
 (11, 'images/books/fearful.jpg', 1, 0),
 (12, 'images/books/Fearless.jpg', 1, 0);

-- حساب مدیر نمونه
INSERT INTO Users (UserId, RoleId, FirstName, LastName, Email, PasswordHash) VALUES (4, 3, 'Site', 'Admin', 'admin@shokofeh.test', '$2y$10$9/IBdjhCmYUW/y3KBVyaXecBKWxfcDRvhhAG/DYzTXdPMlrR.lcNm');

-- تخفیف نمونه
/* تخفیف نمونه روی یک کتاب (از دیروز تا ۳۰ روز بعد) */
UPDATE Products SET DiscountPrice = 14.99, DiscountStart = DATE_SUB(NOW(), INTERVAL 1 DAY), DiscountEnd = DATE_ADD(NOW(), INTERVAL 30 DAY) WHERE ProductId = 5;

-- کدهای تخفیف نمونه
INSERT INTO Coupons (Code, Description, DiscountType, DiscountValue, MinOrderAmount, MaxUses, ExpiresAt) VALUES
 ('WELCOME10', '10% off your order', 'percent', 10, 0,  NULL, NULL),
 ('SAVE5',     '$5 off orders over $30', 'fixed', 5, 30, 500, NULL);
-- آدرس، سبد و علاقه‌مندی نمونه برای مشتری آزمایشی
INSERT INTO Addresses (AddressId, UserId, Title, FullName, Phone, Country, City, Street, PostalCode, IsDefault) VALUES
 (1, 2, 'Home', 'Bahar Hejazi', '+98 912 111 2233', 'Iran', 'Mashhad', 'Vakilabad Blvd, No. 12', '9187654321', 1);
INSERT INTO Carts (UserId) VALUES (2);
INSERT INTO Wishlists (UserId) VALUES (2);
INSERT INTO WishlistItems (WishlistId, ProductId) VALUES (1, 3);

-- دو سفارش نمونه
/* دو سفارش نمونه برای مشتری آزمایشی: یکی تحویل‌شده (برای ثبت نظر) و یکی پرداخت‌شده (جدید برای فروشنده) */
INSERT INTO Orders (OrderId, OrderNumber, UserId, AddressId, ShipFullName, ShipPhone, ShipCountry, ShipCity, ShipAddress, ShipPostalCode,
                        Subtotal, DiscountAmount, ShippingCost, TaxAmount, TotalAmount, Status, CreatedAt) VALUES
 (1, 'SHK-20260101-0001', 2, 1, 'Bahar Hejazi', '+98 912 111 2233', 'Iran', 'Mashhad', 'Vakilabad Blvd, No. 12', '9187654321',
     38.98, 0, 0, 3.51, 42.49, 'delivered', DATE_SUB(NOW(), INTERVAL 20 DAY)),
 (2, 'SHK-20260102-0002', 2, 1, 'Bahar Hejazi', '+98 912 111 2233', 'Iran', 'Mashhad', 'Vakilabad Blvd, No. 12', '9187654321',
     19.99, 0, 0, 1.80, 21.79, 'paid', DATE_SUB(NOW(), INTERVAL 1 DAY));
-- کتاب‌های آن سفارش‌ها
INSERT INTO OrderItems (OrderItemId, OrderId, ProductId, SellerId, ProductTitle, UnitPrice, Quantity, LineTotal, Status) VALUES
 (1, 1, 1, 1, 'Scythe',      18.99, 1, 18.99, 'delivered'),
 (2, 1, 7, 1, 'Powerless',   19.99, 1, 19.99, 'delivered'),
 (3, 2, 2, 1, 'Thunderhead', 19.99, 1, 19.99, 'paid');
-- پرداخت‌های آن‌ها
INSERT INTO Payments (OrderId, Method, Amount, Status, TransactionRef, PaidAt) VALUES
 (1, 'test', 42.49, 'paid', 'TEST-SEED-0001', DATE_SUB(NOW(), INTERVAL 20 DAY)),
 (2, 'test', 21.79, 'paid', 'TEST-SEED-0002', DATE_SUB(NOW(), INTERVAL 1 DAY));

-- تاریخچه‌ی وضعیت آن‌ها
INSERT INTO OrderStatusHistory (OrderId, Status, Note, CreatedAt) VALUES
 (1, 'paid',      'Test payment received', DATE_SUB(NOW(), INTERVAL 20 DAY)),
 (1, 'processing','Seller confirmed the order', DATE_SUB(NOW(), INTERVAL 19 DAY)),
 (1, 'shipped',   'Handed to courier', DATE_SUB(NOW(), INTERVAL 18 DAY)),
 (1, 'delivered', 'Delivered', DATE_SUB(NOW(), INTERVAL 15 DAY)),
 (2, 'paid',      'Test payment received', DATE_SUB(NOW(), INTERVAL 1 DAY));

-- یک نظر نمونه
INSERT INTO Reviews (ProductId, UserId, Rating, Comment, CreatedAt) VALUES
 (1, 2, 5, 'Amazing story and great writing. Could not put it down!', DATE_SUB(NOW(), INTERVAL 10 DAY));

-- اعلان‌های نمونه
INSERT INTO Notifications (UserId, Title, Body, Link) VALUES
 (2, 'Welcome to Shokofeh', 'Your account is ready. Happy reading!', NULL),
 (2, 'Order SHK-20260102-0002 received', 'Your payment was received and the seller will process your order soon.', 'customer/orders.php?id=2'),
 (1, 'New order SHK-20260102-0002', 'A customer ordered Thunderhead.', 'seller/orders.php?id=2');

SELECT 'Demo data loaded. DELETE OR CHANGE THE DEMO PASSWORDS BEFORE GOING LIVE.' AS Info;

-- محاسبه‌ی تعداد فروش از روی سفارش‌های نمونه
UPDATE Products p SET InitialRating = NULL,
  SoldCount = (SELECT COALESCE(SUM(oi.Quantity), 0) FROM OrderItems oi WHERE oi.ProductId = p.ProductId AND oi.Status <> 'cancelled')
  WHERE p.ProductId BETWEEN 1 AND 12;
