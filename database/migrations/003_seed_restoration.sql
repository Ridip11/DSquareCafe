-- =====================================================================
-- D'Square Café: 003_seed_restoration.sql
-- NEW IN 2026 RESTORATION. Content for the restored site.
--
-- Text sources (see docs/PROVENANCE.md):
--   [poster]  copied from the 2022 research poster screenshots
--   [video]   read from the 2023 prototype demo video (product pages)
--   [2026]    written during the restoration
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. Original 12 products (rows from 001): local images + descriptions.
--    Originally hotlinked to images.pexels.com; now served locally.
--    Names trimmed (two had trailing spaces) and "Macharoons" corrected.
-- ---------------------------------------------------------------------
UPDATE `products` SET `PRODUCT_IMG` = 'assets/images/products/fresh-juice.jpg',
    `PRODUCT_DESCRIPTION` = 'Freshly squeezed seasonal fruit juice, served chilled with a slice of orange.' -- [2026]
    WHERE `PRODUCT_NAME` = 'Fresh Juice';
UPDATE `products` SET `PRODUCT_IMG` = 'assets/images/products/wine.jpg',
    `PRODUCT_DESCRIPTION` = 'A glass of smooth red wine to go with an evening meal. Served to guests aged 18 and over.' -- [2026]
    WHERE `PRODUCT_NAME` = 'Wine';
UPDATE `products` SET `PRODUCT_IMG` = 'assets/images/products/tea.jpg',
    `PRODUCT_DESCRIPTION` = 'Hot black tea brewed the Nepali way. We do not only make your tea, we also make your day.' -- [2026]
    WHERE `PRODUCT_NAME` = 'Tea';
UPDATE `products` SET `PRODUCT_IMG` = 'assets/images/products/coffee.jpg',
    `PRODUCT_DESCRIPTION` = 'A classic latte with a silky milk foam and latte art on top.' -- [2026]
    WHERE `PRODUCT_NAME` = 'Coffee';
UPDATE `products` SET `PRODUCT_IMG` = 'assets/images/products/cakes.jpg',
    `PRODUCT_DESCRIPTION` = 'A slice of creamy berry cheesecake finished with fresh raspberries and blueberries.' -- [2026]
    WHERE `PRODUCT_NAME` = 'Cakes';
UPDATE `products` SET `PRODUCT_IMG` = 'assets/images/products/pancakes.jpg',
    `PRODUCT_DESCRIPTION` = 'A fluffy stack of pancakes with caramel sauce, fresh fruit and whipped cream.' -- [2026]
    WHERE `PRODUCT_NAME` = 'Pancakes';
UPDATE `products` SET `PRODUCT_NAME` = 'Churros', `PRODUCT_IMG` = 'assets/images/products/churros.jpg',
    `PRODUCT_DESCRIPTION` = 'Golden fried churros dusted with cinnamon sugar.' -- [2026]
    WHERE `PRODUCT_NAME` = 'Churros ';
UPDATE `products` SET `PRODUCT_NAME` = 'Macarons', `PRODUCT_IMG` = 'assets/images/products/macarons.jpg',
    `PRODUCT_DESCRIPTION` = 'A bowl of colourful French macarons with soft, chewy centres.' -- [2026]
    WHERE `PRODUCT_NAME` = 'Macharoons ';
UPDATE `products` SET `PRODUCT_IMG` = 'assets/images/products/brown-coffee.jpg',
    `PRODUCT_DESCRIPTION` = 'Our house dark-roast coffee, rich and bold, served with a slice of cake on the side.' -- [2026] (the 2023 text named a commercial brand)
    WHERE `PRODUCT_NAME` = 'Brown Coffee';
UPDATE `products` SET `PRODUCT_IMG` = 'assets/images/products/easy-to-go.jpg',
    `PRODUCT_DESCRIPTION` = 'Rich chocolate fills a chocolate cookie crust, with a rim of freshly-whipped cream.' -- [video]
    WHERE `PRODUCT_NAME` = 'Easy to Go';
UPDATE `products` SET `PRODUCT_IMG` = 'assets/images/products/pie.jpg',
    `PRODUCT_DESCRIPTION` = 'Our most popular pie! Slightly tart, slightly sweet, topped with a light golden meringue.' -- [video]
    WHERE `PRODUCT_NAME` = 'Pie';
UPDATE `products` SET `PRODUCT_IMG` = 'assets/images/products/cookies.jpg',
    `PRODUCT_DESCRIPTION` = 'Chocolate blended with our creamy vanilla custard, baked into soft nutty cookie bars.' -- [2026]
    WHERE `PRODUCT_NAME` = 'Cookies';

-- ---------------------------------------------------------------------
-- 2. Local breakfast items from the poster (Capstone I "Menu Items")
-- ---------------------------------------------------------------------
INSERT INTO `product_category` (`CATEGORY_DESCRIPTION`) VALUES ('Local Favourites');
SET @local = LAST_INSERT_ID();

INSERT INTO `products` (`PRODUCT_CATEGORY`, `PRODUCT_NAME`, `PRODUCT_IMG`, `PRODUCT_DESCRIPTION`, `PRODUCT_NUTRITION`, `PRODUCT_PRICE`) VALUES
    (@local, 'Bara', 'assets/images/products/bara.svg',
     'Bara (lentil pancake) is a famous dish often enjoyed as an appetizer or a snack in Nepal. It is made with one star ingredient, lentil, which makes them naturally gluten-free and vegan.', -- [poster]
     'Approx. 180 kcal per piece. Vegan, gluten-free.', 4.50),
    (@local, 'Sel Roti', 'assets/images/products/sel-roti.svg',
     'Sel Roti is a traditional Nepalese sweet ring-shaped bread prepared with rice flour, sugar and butter. (Mostly eaten with tea)', -- [poster]
     'Approx. 230 kcal per ring. Vegetarian.', 3.75),
    (@local, 'Samosa', 'assets/images/products/samosa.jpg',
     'A samosa is a fried or baked pastry with a savory filling, including ingredients such as spiced potatoes, onions, and peas.', -- [poster]
     'Approx. 260 kcal per piece. Vegetarian.', 3.50),
    (@local, 'Mo:mo (Dumplings)', 'assets/images/products/momo.jpg',
     'Momos are bite-size dumplings made of all-purpose flour and filled with either meat or vegetables. A traditional delicacy in Nepal, served steamed with tomato achar.', -- [poster]
     'Approx. 420 kcal per plate of 10.', 8.50),
    (@local, 'Jhol Momo', 'assets/images/products/jhol-momo.jpg',
     'Steamed momos served swimming in a warm, tangy sesame and tomato broth.', -- [2026]
     'Approx. 480 kcal per bowl.', 9.25),
    (@local, 'Chatpatey', 'assets/images/products/chatpatey.jpg',
     'A spicy, tangy Nepali street snack of puffed rice, crunchy noodles, onion, chilli and lime.', -- [2026]
     'Approx. 300 kcal per bowl. Vegan.', 4.25);

-- ---------------------------------------------------------------------
-- 3. Blog posts (poster "Blog" section; news.php in Capstone II)
-- ---------------------------------------------------------------------
INSERT INTO `blog_posts` (`POST_SLUG`, `POST_TITLE`, `POST_SUMMARY`, `POST_BODY`, `POST_IMG`, `PRODUCT_ID`, `PUBLISHED_AT`) VALUES
('momo-dumplings', 'Mo:mo (Dumplings)',
 'Momos are bite-size dumplings made of all-purpose flour and filled with either meat or vegetables. Momos, a traditional delicacy in Nepal.',
 'Momos are bite-size dumplings made of all-purpose flour and filled with either meat or vegetables. They are made with a spoonful of stuffing wrapped in dough. Momos are usually steamed, though they are sometimes fried or steam-fried. The filling of meat or vegetables becomes succulent as it produces an intensively flavored broth sealed inside the wrappers.\n\nMomos, a traditional delicacy in Nepal.\n\nAt D''Square Café we fold every momo by hand each morning and serve them with a fresh tomato and sesame achar.',
 'assets/images/blog/momo-blog.jpg', (SELECT `PRODUCT_ID` FROM `products` WHERE `PRODUCT_NAME` = 'Mo:mo (Dumplings)'), '2026-12-01 09:00:00'),
('samosa-teatime', 'Samosa And Tea Time',
 'Crisp pastry, spiced potato and a hot cup of tea: the afternoon snack every street in Bhaktapur knows.',
 'A samosa is a fried or baked pastry with a savory filling, including ingredients such as spiced potatoes, onions, and peas. In Nepal it is the snack that goes with afternoon tea, and ours come out of the kitchen hot every afternoon.\n\nTry a pair with our tea or with a bowl of chatpatey for something spicier.',
 'assets/images/blog/samosa-blog.jpg', (SELECT `PRODUCT_ID` FROM `products` WHERE `PRODUCT_NAME` = 'Samosa'), '2026-12-05 09:00:00'),
('newari-feast-bhaktapur', 'A Newari Feast In Bhaktapur',
 'Bhaktapur is famous for its Newari food culture. Here is what a traditional feast looks like.',
 'Bhaktapur, home of D''Square Café, is one of the oldest towns in the Kathmandu Valley and famous for its Newari food. A traditional feast is served in small brass bowls: beaten rice, spiced meat, black soybeans, bara, pickles and, of course, the town''s famous yoghurt.\n\nOur menu brings a few of those flavours to the café table, next to the cakes and coffee our regulars love.',
 'assets/images/blog/newari-feast.jpg', (SELECT `PRODUCT_ID` FROM `products` WHERE `PRODUCT_NAME` = 'Bara'), '2026-12-10 09:00:00');

-- ---------------------------------------------------------------------
-- 4. Reviews shown on the poster ("Customers Review")
-- ---------------------------------------------------------------------
INSERT INTO `reviews` (`CUSTOMER_NAME`, `CUSTOMER_LOCATION`, `REVIEW_TEXT`, `RATING`, `REVIEW_STATUS`) VALUES
('Customer 2', 'Dallas, TX.', 'Just one word, DELICIOUS.', 5, 'APPROVED'),          -- [poster]
('Customer 3', 'Irving, TX.', 'Very local taste. Fresh and authentic.', 5, 'APPROVED'), -- [poster]
('Customer 4', 'Minneapolis, MN.', 'I LOVED it!', 5, 'APPROVED');                   -- [poster]
