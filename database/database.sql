/* =====================================================================
   فروشگاه کتاب آنلاین شکوفه - نصب تازه (MySQL 8 / MariaDB)
   یک بار روی سرور خالی Import کنید (phpMyAdmin > Import).
   چیزی را حذف نمی‌کند: اگر جدول‌ها از قبل باشند با خطا متوقف می‌شود.
   برای ارتقای فروشگاه موجود از database/migrations/002_v2.sql استفاده کنید.
   هاست اشتراکی: دیتابیس را در کنترل پنل بسازید، خط‌های CREATE DATABASE و USE
   را حذف کنید، دیتابیس را انتخاب و سپس Import کنید.
   ===================================================================== */
-- استفاده از UTF-8 و ساخت دیتابیس
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS shokofeh CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE shokofeh;

-- نقش‌های کاربران
/* ===================== ۱. جدول UserRoles (نقش‌ها) ===================== */
CREATE TABLE UserRoles (
    RoleId    TINYINT UNSIGNED NOT NULL,
    RoleName  VARCHAR(30)      NOT NULL,
    CONSTRAINT PK_UserRoles PRIMARY KEY (RoleId),
    CONSTRAINT UQ_UserRoles_Name UNIQUE (RoleName)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- حساب‌های کاربری؛ فقط هش رمز ذخیره می‌شود
/* ===================== ۲. جدول Users (کاربران) ===================== */
CREATE TABLE Users (
    UserId            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    RoleId            TINYINT UNSIGNED NOT NULL,
    FirstName         VARCHAR(60)      NOT NULL,
    LastName          VARCHAR(60)      NOT NULL,
    Email             VARCHAR(190)     NOT NULL,
    Phone             VARCHAR(25)      NULL,
    PasswordHash      VARCHAR(255)     NOT NULL,
    IsActive          TINYINT(1)       NOT NULL DEFAULT 1,
    FailedLoginCount  INT              NOT NULL DEFAULT 0,
    LockedUntil       DATETIME         NULL,
    LastLoginAt       DATETIME         NULL,
    CreatedAt         DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt         DATETIME         NULL,
    CONSTRAINT PK_Users PRIMARY KEY (UserId),
    CONSTRAINT UQ_Users_Email UNIQUE (Email),
    CONSTRAINT FK_Users_Role FOREIGN KEY (RoleId) REFERENCES UserRoles(RoleId),
    INDEX IX_Users_Role (RoleId)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- مشخصات فروشگاه فروشنده
/* ===================== ۳. جدول Sellers (فروشنده‌ها) ===================== */
CREATE TABLE Sellers (
    SellerId      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    UserId        INT UNSIGNED  NOT NULL,
    ShopName      VARCHAR(120)  NOT NULL,
    Description   VARCHAR(1000) NULL,
    ContactEmail  VARCHAR(190)  NULL,
    ContactPhone  VARCHAR(25)   NULL,
    Address       VARCHAR(300)  NULL,
    CreatedAt     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT PK_Sellers PRIMARY KEY (SellerId),
    CONSTRAINT UQ_Sellers_User UNIQUE (UserId),
    CONSTRAINT FK_Sellers_User FOREIGN KEY (UserId) REFERENCES Users(UserId) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- آدرس‌های ارسال ذخیره‌شده
/* ===================== ۱۲. جدول Addresses (آدرس‌ها) ===================== */
CREATE TABLE Addresses (
    AddressId   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    UserId      INT UNSIGNED NOT NULL,
    Title       VARCHAR(60)  NOT NULL,
    FullName    VARCHAR(120) NOT NULL,
    Phone       VARCHAR(25)  NOT NULL,
    Country     VARCHAR(80)  NOT NULL,
    City        VARCHAR(80)  NOT NULL,
    Street      VARCHAR(300) NOT NULL,
    PostalCode  VARCHAR(20)  NOT NULL,
    IsDefault   TINYINT(1)   NOT NULL DEFAULT 0,
    CreatedAt   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT PK_Addresses PRIMARY KEY (AddressId),
    CONSTRAINT FK_Addresses_User FOREIGN KEY (UserId) REFERENCES Users(UserId) ON DELETE CASCADE,
    INDEX IX_Addresses_User (UserId)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- دسته‌بندی کتاب‌ها
/* ===================== ۴. جدول Categories (دسته‌ها) ===================== */
CREATE TABLE Categories (
    CategoryId  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    Name        VARCHAR(80)  NOT NULL,
    Slug        VARCHAR(80)  NOT NULL,
    Description VARCHAR(300) NULL,
    SortOrder   INT          NOT NULL DEFAULT 0,
    IsActive    TINYINT(1)   NOT NULL DEFAULT 1,
    CONSTRAINT PK_Categories PRIMARY KEY (CategoryId),
    CONSTRAINT UQ_Categories_Name UNIQUE (Name),
    CONSTRAINT UQ_Categories_Slug UNIQUE (Slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- کتاب‌ها: قیمت، تخفیف، موجودی و نمایش
/* ===================== ۵. جدول Products (کتاب‌ها) ===================== */
CREATE TABLE Products (
    ProductId         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    SellerId          INT UNSIGNED  NOT NULL,
    CategoryId        INT UNSIGNED  NOT NULL,
    Title             VARCHAR(200)  NOT NULL,
    Author            VARCHAR(150)  NOT NULL,
    Publisher         VARCHAR(150)  NULL,
    Pages             INT           NULL,
    Language          VARCHAR(40)   NOT NULL DEFAULT 'English',
    Description       VARCHAR(2000) NULL,
    Price             DECIMAL(10,2) NOT NULL,
    DiscountPrice     DECIMAL(10,2) NULL,
    DiscountStart     DATETIME      NULL,
    DiscountEnd       DATETIME      NULL,
    Stock             INT           NOT NULL DEFAULT 0,
    LowStockThreshold INT           NOT NULL DEFAULT 5,
    SoldCount         INT           NOT NULL DEFAULT 0,
    InitialRating     DECIMAL(2,1)  NULL COMMENT 'editorial rating shown until real customer reviews exist',
    IsPublished       TINYINT(1)    NOT NULL DEFAULT 1,
    IsDeleted         TINYINT(1)    NOT NULL DEFAULT 0,
    CreatedAt         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt         DATETIME      NULL,
    CONSTRAINT PK_Products PRIMARY KEY (ProductId),
    CONSTRAINT FK_Products_Seller   FOREIGN KEY (SellerId)   REFERENCES Sellers(SellerId),
    CONSTRAINT FK_Products_Category FOREIGN KEY (CategoryId) REFERENCES Categories(CategoryId),
    CONSTRAINT CK_Products_Pages CHECK (Pages IS NULL OR Pages > 0),
    CONSTRAINT CK_Products_Price CHECK (Price >= 0),
    CONSTRAINT CK_Products_Stock CHECK (Stock >= 0),
    CONSTRAINT CK_Products_Discount CHECK (DiscountPrice IS NULL OR (DiscountPrice >= 0 AND DiscountPrice < Price)),
    CONSTRAINT CK_Products_DiscountDates CHECK (DiscountStart IS NULL OR DiscountEnd IS NULL OR DiscountEnd >= DiscountStart),
    CONSTRAINT CK_Products_Rating CHECK (InitialRating IS NULL OR (InitialRating >= 0 AND InitialRating <= 5)),
    INDEX IX_Products_Seller   (SellerId, IsDeleted),
    INDEX IX_Products_Category (CategoryId, IsPublished, IsDeleted),
    INDEX IX_Products_Title    (Title),
    INDEX IX_Products_Author   (Author),
    INDEX IX_Products_Sold     (SoldCount),
    INDEX IX_Products_Created  (CreatedAt)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- عکس جلد کتاب‌ها
/* ===================== ۶. جدول ProductImages (عکس کتاب‌ها) ===================== */
CREATE TABLE ProductImages (
    ImageId    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ProductId  INT UNSIGNED NOT NULL,
    ImagePath  VARCHAR(300) NOT NULL,
    IsPrimary  TINYINT(1)   NOT NULL DEFAULT 0,
    SortOrder  INT          NOT NULL DEFAULT 0,
    CONSTRAINT PK_ProductImages PRIMARY KEY (ImageId),
    CONSTRAINT FK_ProductImages_Product FOREIGN KEY (ProductId) REFERENCES Products(ProductId) ON DELETE CASCADE,
    INDEX IX_ProductImages_Product (ProductId)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- سبد خرید (برای هر کاربر یکی) و اقلام آن
/* ===================== ۷ و ۸. جدول‌های Carts و CartItems (سبد خرید) ===================== */
CREATE TABLE Carts (
    CartId     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    UserId     INT UNSIGNED NOT NULL,
    UpdatedAt  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT PK_Carts PRIMARY KEY (CartId),
    CONSTRAINT UQ_Carts_User UNIQUE (UserId),
    CONSTRAINT FK_Carts_User FOREIGN KEY (UserId) REFERENCES Users(UserId) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE CartItems (
    CartItemId INT UNSIGNED NOT NULL AUTO_INCREMENT,
    CartId     INT UNSIGNED NOT NULL,
    ProductId  INT UNSIGNED NOT NULL,
    Quantity   INT          NOT NULL,
    AddedAt    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT PK_CartItems PRIMARY KEY (CartItemId),
    CONSTRAINT UQ_CartItems_CartProduct UNIQUE (CartId, ProductId),
    CONSTRAINT FK_CartItems_Cart    FOREIGN KEY (CartId)    REFERENCES Carts(CartId) ON DELETE CASCADE,
    CONSTRAINT FK_CartItems_Product FOREIGN KEY (ProductId) REFERENCES Products(ProductId),
    CONSTRAINT CK_CartItems_Qty CHECK (Quantity > 0),
    INDEX IX_CartItems_Product (ProductId)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- کدهای تخفیف
/* ===================== ۱۸. جدول Coupons (کدهای تخفیف) ===================== */
CREATE TABLE Coupons (
    CouponId        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    Code            VARCHAR(40)   NOT NULL,
    Description     VARCHAR(200)  NULL,
    DiscountType    VARCHAR(10)   NOT NULL,
    DiscountValue   DECIMAL(10,2) NOT NULL,
    MinOrderAmount  DECIMAL(10,2) NOT NULL DEFAULT 0,
    MaxUses         INT           NULL,
    UsedCount       INT           NOT NULL DEFAULT 0,
    StartsAt        DATETIME      NULL,
    ExpiresAt       DATETIME      NULL,
    IsActive        TINYINT(1)    NOT NULL DEFAULT 1,
    CONSTRAINT PK_Coupons PRIMARY KEY (CouponId),
    CONSTRAINT UQ_Coupons_Code UNIQUE (Code),
    CONSTRAINT CK_Coupons_Type  CHECK (DiscountType IN ('percent', 'fixed')),
    CONSTRAINT CK_Coupons_Value CHECK (DiscountValue > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- سفارش‌ها همراه یک نسخه از آدرس ارسال
/* ===================== ۱۰. جدول Orders (سفارش‌ها) ===================== */
CREATE TABLE Orders (
    OrderId         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    OrderNumber     VARCHAR(30)   NOT NULL,
    UserId          INT UNSIGNED  NOT NULL,
    AddressId       INT UNSIGNED  NULL,
    ShipFullName    VARCHAR(120)  NOT NULL,
    ShipPhone       VARCHAR(25)   NOT NULL,
    ShipCountry     VARCHAR(80)   NOT NULL,
    ShipCity        VARCHAR(80)   NOT NULL,
    ShipAddress     VARCHAR(300)  NOT NULL,
    ShipPostalCode  VARCHAR(20)   NOT NULL,
    CouponId        INT UNSIGNED  NULL,
    CouponCode      VARCHAR(40)   NULL,
    Subtotal        DECIMAL(10,2) NOT NULL,
    DiscountAmount  DECIMAL(10,2) NOT NULL DEFAULT 0,
    ShippingCost    DECIMAL(10,2) NOT NULL DEFAULT 0,
    TaxAmount       DECIMAL(10,2) NOT NULL DEFAULT 0,
    TotalAmount     DECIMAL(10,2) NOT NULL,
    Status          VARCHAR(20)   NOT NULL DEFAULT 'pending_payment',
    Notes           VARCHAR(500)  NULL,
    CreatedAt       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt       DATETIME      NULL,
    CONSTRAINT PK_Orders PRIMARY KEY (OrderId),
    CONSTRAINT UQ_Orders_Number UNIQUE (OrderNumber),
    CONSTRAINT FK_Orders_User    FOREIGN KEY (UserId)    REFERENCES Users(UserId),
    CONSTRAINT FK_Orders_Address FOREIGN KEY (AddressId) REFERENCES Addresses(AddressId) ON DELETE SET NULL,
    CONSTRAINT FK_Orders_Coupon  FOREIGN KEY (CouponId)  REFERENCES Coupons(CouponId),
    CONSTRAINT CK_Orders_Status  CHECK (Status IN ('pending_payment', 'paid', 'processing', 'ready_to_ship', 'shipped', 'delivered', 'cancelled')),
    CONSTRAINT CK_Orders_Amounts CHECK (Subtotal >= 0 AND DiscountAmount >= 0 AND ShippingCost >= 0 AND TaxAmount >= 0 AND TotalAmount >= 0),
    INDEX IX_Orders_User   (UserId, CreatedAt),
    INDEX IX_Orders_Status (Status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- کتاب‌های داخل هر سفارش
/* ===================== ۱۱. جدول OrderItems (وضعیت برای کالاهای هر فروشنده جدا دنبال می‌شود) ===================== */
CREATE TABLE OrderItems (
    OrderItemId  INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    OrderId      INT UNSIGNED  NOT NULL,
    ProductId    INT UNSIGNED  NOT NULL,
    SellerId     INT UNSIGNED  NOT NULL,
    ProductTitle VARCHAR(200)  NOT NULL COMMENT 'snapshot at purchase time',
    UnitPrice    DECIMAL(10,2) NOT NULL,
    Quantity     INT           NOT NULL,
    LineTotal    DECIMAL(10,2) NOT NULL,
    Status       VARCHAR(20)   NOT NULL DEFAULT 'pending_payment',
    TrackingCode VARCHAR(60)   NULL,
    CONSTRAINT PK_OrderItems PRIMARY KEY (OrderItemId),
    CONSTRAINT FK_OrderItems_Order   FOREIGN KEY (OrderId)   REFERENCES Orders(OrderId) ON DELETE CASCADE,
    CONSTRAINT FK_OrderItems_Product FOREIGN KEY (ProductId) REFERENCES Products(ProductId),
    CONSTRAINT FK_OrderItems_Seller  FOREIGN KEY (SellerId)  REFERENCES Sellers(SellerId),
    CONSTRAINT CK_OrderItems_Price CHECK (UnitPrice >= 0),
    CONSTRAINT CK_OrderItems_Qty   CHECK (Quantity > 0),
    CONSTRAINT CK_OrderItems_Status CHECK (Status IN ('pending_payment', 'paid', 'processing', 'ready_to_ship', 'shipped', 'delivered', 'cancelled')),
    INDEX IX_OrderItems_Order   (OrderId),
    INDEX IX_OrderItems_Product (ProductId),
    INDEX IX_OrderItems_Seller  (SellerId, Status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- تاریخچه‌ی تغییر وضعیت سفارش
/* ===================== خط زمانی وضعیت سفارش ===================== */
CREATE TABLE OrderStatusHistory (
    HistoryId    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    OrderId      INT UNSIGNED NOT NULL,
    OrderItemId  INT UNSIGNED NULL,
    Status       VARCHAR(20)  NOT NULL,
    Note         VARCHAR(300) NULL,
    ChangedBy    INT UNSIGNED NULL,
    CreatedAt    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT PK_OrderStatusHistory PRIMARY KEY (HistoryId),
    CONSTRAINT FK_OSH_Order FOREIGN KEY (OrderId)   REFERENCES Orders(OrderId) ON DELETE CASCADE,
    CONSTRAINT FK_OSH_User  FOREIGN KEY (ChangedBy) REFERENCES Users(UserId)   ON DELETE SET NULL,
    INDEX IX_OSH_Order (OrderId, CreatedAt)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- سوابق پرداخت
/* ===================== ۹. جدول Payments (اطلاعات کارت هرگز ذخیره نمی‌شود) ===================== */
CREATE TABLE Payments (
    PaymentId      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    OrderId        INT UNSIGNED  NOT NULL,
    Method         VARCHAR(20)   NOT NULL,
    Amount         DECIMAL(10,2) NOT NULL,
    Status         VARCHAR(10)   NOT NULL,
    TransactionRef VARCHAR(60)   NULL,
    PaidAt         DATETIME      NULL,
    CreatedAt      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT PK_Payments PRIMARY KEY (PaymentId),
    CONSTRAINT FK_Payments_Order FOREIGN KEY (OrderId) REFERENCES Orders(OrderId) ON DELETE CASCADE,
    CONSTRAINT CK_Payments_Method CHECK (Method IN ('cod', 'test')),
    CONSTRAINT CK_Payments_Amount CHECK (Amount >= 0),
    CONSTRAINT CK_Payments_Status CHECK (Status IN ('pending', 'paid', 'failed', 'refunded')),
    INDEX IX_Payments_Order (OrderId)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- فهرست‌های علاقه‌مندی و اقلام آن‌ها
/* ===================== ۱۳ و ۱۴. علاقه‌مندی‌ها ===================== */
CREATE TABLE Wishlists (
    WishlistId INT UNSIGNED NOT NULL AUTO_INCREMENT,
    UserId     INT UNSIGNED NOT NULL,
    CreatedAt  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT PK_Wishlists PRIMARY KEY (WishlistId),
    CONSTRAINT UQ_Wishlists_User UNIQUE (UserId),
    CONSTRAINT FK_Wishlists_User FOREIGN KEY (UserId) REFERENCES Users(UserId) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE WishlistItems (
    WishlistItemId INT UNSIGNED NOT NULL AUTO_INCREMENT,
    WishlistId     INT UNSIGNED NOT NULL,
    ProductId      INT UNSIGNED NOT NULL,
    AddedAt        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT PK_WishlistItems PRIMARY KEY (WishlistItemId),
    CONSTRAINT UQ_WishlistItems UNIQUE (WishlistId, ProductId),
    CONSTRAINT FK_WishlistItems_Wishlist FOREIGN KEY (WishlistId) REFERENCES Wishlists(WishlistId) ON DELETE CASCADE,
    CONSTRAINT FK_WishlistItems_Product  FOREIGN KEY (ProductId)  REFERENCES Products(ProductId),
    INDEX IX_WishlistItems_Product (ProductId)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- نظرهای مشتریان
/* ===================== ۱۵. جدول Reviews (نظرها) ===================== */
CREATE TABLE Reviews (
    ReviewId   INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    ProductId  INT UNSIGNED     NOT NULL,
    UserId     INT UNSIGNED     NOT NULL,
    Rating     TINYINT UNSIGNED NOT NULL,
    Comment    VARCHAR(1000)    NULL,
    CreatedAt  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT PK_Reviews PRIMARY KEY (ReviewId),
    CONSTRAINT UQ_Reviews_UserProduct UNIQUE (UserId, ProductId),
    CONSTRAINT FK_Reviews_Product FOREIGN KEY (ProductId) REFERENCES Products(ProductId),
    CONSTRAINT FK_Reviews_User    FOREIGN KEY (UserId)    REFERENCES Users(UserId),
    CONSTRAINT CK_Reviews_Rating CHECK (Rating BETWEEN 1 AND 5),
    INDEX IX_Reviews_Product (ProductId)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- پیام‌های فرم تماس
/* ===================== ۱۶. جدول Messages (فرم تماس) ===================== */
CREATE TABLE Messages (
    MessageId  INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    UserId     INT UNSIGNED  NULL,
    Name       VARCHAR(120)  NOT NULL,
    Email      VARCHAR(190)  NOT NULL,
    Subject    VARCHAR(200)  NOT NULL,
    Body       VARCHAR(3000) NOT NULL,
    IsRead     TINYINT(1)    NOT NULL DEFAULT 0,
    CreatedAt  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT PK_Messages PRIMARY KEY (MessageId),
    CONSTRAINT FK_Messages_User FOREIGN KEY (UserId) REFERENCES Users(UserId) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- اعلان‌های داخل سایت
/* ===================== ۱۷. جدول Notifications (اعلان‌ها) ===================== */
CREATE TABLE Notifications (
    NotificationId INT UNSIGNED NOT NULL AUTO_INCREMENT,
    UserId     INT UNSIGNED NOT NULL,
    Title      VARCHAR(150) NOT NULL,
    Body       VARCHAR(500) NULL,
    Link       VARCHAR(300) NULL,
    IsRead     TINYINT(1)   NOT NULL DEFAULT 0,
    CreatedAt  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT PK_Notifications PRIMARY KEY (NotificationId),
    CONSTRAINT FK_Notifications_User FOREIGN KEY (UserId) REFERENCES Users(UserId) ON DELETE CASCADE,
    INDEX IX_Notifications_User (UserId, IsRead, CreatedAt)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- توکن‌های بازیابی رمز
/* ===================== توکن‌های بازیابی رمز (فقط هش SHA-256 ذخیره می‌شود) ===================== */
CREATE TABLE PasswordResets (
    ResetId    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    UserId     INT UNSIGNED NOT NULL,
    TokenHash  CHAR(64)     NOT NULL,
    ExpiresAt  DATETIME     NOT NULL,
    UsedAt     DATETIME     NULL,
    CreatedAt  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT PK_PasswordResets PRIMARY KEY (ResetId),
    CONSTRAINT UQ_PasswordResets_Token UNIQUE (TokenHash),
    CONSTRAINT FK_PasswordResets_User FOREIGN KEY (UserId) REFERENCES Users(UserId) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- نمایی (View) که قیمت فعلی، امتیاز و عکس هر کتاب را حساب می‌کند
/* ===================== نمای کاتالوگ (قوانین قیمت، امتیاز و عکس در یک جا) ===================== */
CREATE SQL SECURITY INVOKER VIEW vw_ProductCatalog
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
    p.Stock, p.LowStockThreshold, p.SoldCount, p.IsPublished, p.IsDeleted, p.CreatedAt,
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
LEFT JOIN (
    SELECT ProductId,
           CAST(ROUND(AVG(Rating), 1) AS DECIMAL(3,1)) AS AvgRating,
           COUNT(*) AS ReviewCount
    FROM Reviews GROUP BY ProductId
) r ON r.ProductId = p.ProductId;

-- نقش‌ها و دسته‌های پایه
INSERT INTO UserRoles (RoleId, RoleName) VALUES (1, 'customer'), (2, 'seller');
INSERT INTO Categories (CategoryId, Name, Slug, Description, SortOrder) VALUES
 (1, 'Fantasy',         'fantasy',         'Magic, quests and imaginary worlds.', 1),
 (2, 'Science Fiction', 'science-fiction', 'Futures, technology and big ideas.',   2),
 (3, 'Dystopian',       'dystopian',       'Societies gone wrong.',                3),
 (4, 'Young Adult',     'young-adult',     'Stories for teens and young adults.',  4),
 (5, 'Fantasy Romance', 'fantasy-romance', 'Love stories set in magical worlds.',  5);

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

-- جدول‌های جدید: «مرا به خاطر بسپار»، محدودیت تلاش، تنظیمات، بنر، منو و صفحه‌ها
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

CREATE TABLE IF NOT EXISTS RateLimits (
    Bucket    CHAR(64)     NOT NULL,
    Hits      INT UNSIGNED NOT NULL,
    ExpiresAt DATETIME     NOT NULL,
    PRIMARY KEY (Bucket),
    KEY IX_RateLimits_Expires (ExpiresAt)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS Settings (
    SettingKey   VARCHAR(60)   NOT NULL,
    SettingValue VARCHAR(2000) NOT NULL,
    UpdatedAt    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (SettingKey)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

SELECT 'Shokofeh database is ready.' AS Info;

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
