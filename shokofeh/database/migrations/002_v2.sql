/* =====================================================================
   ارتقای شکوفه به نسخه‌ی ۲. امن است: فقط ستون و جدول اضافه می‌کند و داده‌ای را حذف نمی‌کند.
   روی MySQL 8 و MariaDB کار می‌کند و چند بار اجرا کردنش مشکلی ندارد.
   در phpMyAdmin دیتابیس shokofeh را انتخاب و این فایل را Import کنید.
   اول از دیتابیس نسخه‌ی پشتیبان بگیرید.
   ===================================================================== */
-- استفاده از UTF-8
SET NAMES utf8mb4;

-- نقش مدیر
/* ---------- نقش مدیر ---------- */
INSERT IGNORE INTO UserRoles (RoleId, RoleName) VALUES (3, 'admin');

-- ستون‌های جدید فقط اگر وجود نداشته باشند اضافه می‌شوند
/* ---------- ستون‌های جدید ---------- */
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Users' AND COLUMN_NAME = 'AvatarPath') = 0,
  'ALTER TABLE Users ADD COLUMN AvatarPath VARCHAR(300) NULL', 'SELECT 1'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Users' AND COLUMN_NAME = 'SessionVersion') = 0,
  'ALTER TABLE Users ADD COLUMN SessionVersion INT UNSIGNED NOT NULL DEFAULT 1', 'SELECT 1'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Categories' AND COLUMN_NAME = 'CreatedAt') = 0,
  'ALTER TABLE Categories ADD COLUMN CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, ADD COLUMN UpdatedAt DATETIME NULL', 'SELECT 1'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

SET @q = IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Products' AND INDEX_NAME = 'IX_Products_Listing') = 0,
  'ALTER TABLE Products ADD INDEX IX_Products_Listing (IsDeleted, IsPublished, CreatedAt)', 'SELECT 1'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

-- جدول ورود با «مرا به خاطر بسپار»
/* ---------- جدول‌های جدید ---------- */
CREATE TABLE IF NOT EXISTS RememberTokens (
    TokenId       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    UserId        INT UNSIGNED NOT NULL,
    Selector      CHAR(24)     NOT NULL,
    ValidatorHash CHAR(64)     NOT NULL,
    ExpiresAt     DATETIME     NOT NULL,
    CreatedAt     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (TokenId),
    UNIQUE KEY UQ_Remember_Selector (Selector),
    KEY IX_Remember_User (UserId),
    CONSTRAINT FK_Remember_User FOREIGN KEY (UserId) REFERENCES Users(UserId) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول محدود کردن تلاش‌های تکراری
CREATE TABLE IF NOT EXISTS RateLimits (
    Bucket    CHAR(64)     NOT NULL,
    Hits      INT UNSIGNED NOT NULL,
    ExpiresAt DATETIME     NOT NULL,
    PRIMARY KEY (Bucket),
    KEY IX_RateLimits_Expires (ExpiresAt)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- تنظیمات فروشگاه
CREATE TABLE IF NOT EXISTS Settings (
    SettingKey   VARCHAR(60)   NOT NULL,
    SettingValue VARCHAR(2000) NOT NULL,
    UpdatedAt    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (SettingKey)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- بنرهای صفحه‌ی اصلی
CREATE TABLE IF NOT EXISTS Banners (
    BannerId   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    Placement  VARCHAR(10)  NOT NULL DEFAULT 'hero',
    Tag        VARCHAR(60)  NULL,
    Title      VARCHAR(150) NOT NULL,
    Body       VARCHAR(300) NULL,
    ImagePath  VARCHAR(300) NOT NULL,
    LinkUrl    VARCHAR(300) NULL,
    ButtonText VARCHAR(40)  NULL,
    SortOrder  INT          NOT NULL DEFAULT 0,
    IsActive   TINYINT(1)   NOT NULL DEFAULT 1,
    CreatedAt  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt  DATETIME     NULL,
    PRIMARY KEY (BannerId),
    KEY IX_Banners_Show (Placement, IsActive, SortOrder)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- لینک‌های منو
CREATE TABLE IF NOT EXISTS MenuItems (
    MenuItemId INT UNSIGNED NOT NULL AUTO_INCREMENT,
    Label      VARCHAR(40)  NOT NULL,
    Url        VARCHAR(300) NOT NULL,
    SortOrder  INT          NOT NULL DEFAULT 0,
    IsActive   TINYINT(1)   NOT NULL DEFAULT 1,
    CreatedAt  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt  DATETIME     NULL,
    PRIMARY KEY (MenuItemId),
    UNIQUE KEY UQ_MenuItems_Url (Url)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- صفحه‌های متنی قابل ویرایش
CREATE TABLE IF NOT EXISTS Pages (
    Slug      VARCHAR(60)  NOT NULL,
    Title     VARCHAR(150) NOT NULL,
    Intro     VARCHAR(300) NULL,
    Body      TEXT         NOT NULL,
    CreatedAt DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt DATETIME     NULL,
    PRIMARY KEY (Slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- منو، بنر و متن‌های پیش‌فرض
/* ---------- محتوای پیش‌فرض (اگر قبلا ویرایش کرده‌اید دست نمی‌خورد) ---------- */
INSERT IGNORE INTO MenuItems (Label, Url, SortOrder) VALUES
 ('How To Buy', 'buy-guide.php', 10), ('About', 'about.php', 20), ('Contact', 'contact.php', 30);

INSERT IGNORE INTO Banners (BannerId, Placement, Tag, Title, Body, ImagePath, LinkUrl, ButtonText, SortOrder) VALUES
 (1, 'hero', 'New collection', 'Discover your next favorite book', 'Fantasy, science fiction, dystopian and young adult stories in one calm place.', 'images/purplebook (2).jpg', 'products.php', 'Shop now', 1),
 (2, 'hero', 'Best sellers', 'Read more. Learn more.', 'See what other readers are buying right now.', 'images/purplebook (3).jpg', 'products.php?sort=bestselling', 'Explore best sellers', 2),
 (3, 'hero', 'Your library', 'Build your personal library', 'Save favorites to your wishlist and track every order.', 'images/purplebook (4).jpg', 'products.php?sort=newest', 'See new arrivals', 3);

INSERT IGNORE INTO Pages (Slug, Title, Intro, Body) VALUES
('about', 'About Shokofeh', 'Learn more about our mission, vision and passion for books.',
'## Who we are\nShokofeh is an online bookstore. Our goal is to make reading enjoyable and accessible for everyone.\n\n## Our mission\nHelping people discover knowledge through books.\n\n## Our vision\nTo become a bookstore that readers trust and love to visit.'),
('buy-guide', 'How To Buy', 'Follow these simple steps to complete your purchase.',
'## 1. Find your book\nBrowse the categories or use the search box. Each book page shows author, publisher, price and availability.\n\n## 2. Add to cart\nPress "Add to cart". You can change the quantity or remove items at any time.\n\n## 3. Enter your address\nContinue to checkout, log in, and enter or choose a delivery address.\n\n## 4. Pay\nChoose a payment method and confirm the order. Online payment is currently in test mode: no money is charged.\n\n## 5. Track your order\nOpen "My Orders" in your account to follow the status and tracking code.\n\n## Can I cancel my order?\nYes, from the order page, as long as the seller has not started preparing it.'),
('contact', 'Contact Us', 'We would love to hear from you.', 'Send us a message with the form and we will answer by email.');

-- ستون «ویژه» و شمارنده‌ی بازدید
-- کتاب ویژه (به انتخاب مدیر) و شمارنده‌ی بازدید (برای «پربازدیدترین‌ها»)
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Products' AND COLUMN_NAME = 'ViewCount') = 0,
  'ALTER TABLE Products ADD COLUMN IsFeatured TINYINT(1) NOT NULL DEFAULT 0, ADD COLUMN ViewCount INT UNSIGNED NOT NULL DEFAULT 0', 'SELECT 1'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

-- بازسازی نمای کاتالوگ با قوانین جدید
-- نمای کاتالوگ: کتاب فروشنده‌ی غیرفعال و دسته‌ی پنهان نمایش داده نمی‌شود
CREATE OR REPLACE SQL SECURITY INVOKER VIEW vw_ProductCatalog
AS
SELECT
    p.ProductId, p.SellerId, s.ShopName, p.CategoryId,
    c.Name AS CategoryName, c.Slug AS CategorySlug,
    p.Title, p.Author, p.Publisher, p.Pages, p.Language, p.Description,
    p.Price, p.DiscountPrice, p.DiscountStart, p.DiscountEnd,
    CASE WHEN p.DiscountPrice IS NOT NULL
          AND (p.DiscountStart IS NULL OR p.DiscountStart <= NOW())
          AND (p.DiscountEnd   IS NULL OR p.DiscountEnd   >= NOW())
         THEN 1 ELSE 0 END AS HasDiscount,
    CAST(CASE WHEN p.DiscountPrice IS NOT NULL
               AND (p.DiscountStart IS NULL OR p.DiscountStart <= NOW())
               AND (p.DiscountEnd   IS NULL OR p.DiscountEnd   >= NOW())
              THEN p.DiscountPrice ELSE p.Price END AS DECIMAL(10,2)) AS EffectivePrice,
    p.Stock, p.LowStockThreshold, p.SoldCount,
    -- فقط وقتی نمایش داده می‌شود که کتاب، دسته و حساب فروشنده هر سه فعال باشند
    CASE WHEN p.IsPublished = 1 AND c.IsActive = 1 AND su.IsActive = 1 THEN 1 ELSE 0 END AS IsPublished,
    p.IsDeleted, p.IsFeatured, p.ViewCount, p.CreatedAt,
    CAST(COALESCE(r.AvgRating, p.InitialRating, 0) AS DECIMAL(3,1)) AS AvgRating,
    COALESCE(r.ReviewCount, 0) AS ReviewCount,
    COALESCE(
        (SELECT i.ImagePath FROM ProductImages i
          WHERE i.ProductId = p.ProductId
          ORDER BY i.IsPrimary DESC, i.SortOrder, i.ImageId
          LIMIT 1),
        'images/purplebook.jpg') AS ImagePath
FROM Products p
JOIN Categories c ON c.CategoryId = p.CategoryId
JOIN Sellers s    ON s.SellerId   = p.SellerId
JOIN Users su     ON su.UserId    = s.UserId
LEFT JOIN (
    SELECT ProductId,
           CAST(ROUND(AVG(Rating), 1) AS DECIMAL(3,1)) AS AvgRating,
           COUNT(*) AS ReviewCount
    FROM Reviews GROUP BY ProductId
) r ON r.ProductId = p.ProductId;
