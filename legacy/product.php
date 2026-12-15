<!DOCTYPE html>
<html lang="en">

    <head>
        <link rel="stylesheet" href="assets/style.css" type="text/css">

        <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
        <script src="assets/cart.js"></script>

        <title> D'Square Cafe </title>

    </head>

    <body>

        <header class="logo-container">

            <a href="index.php"><img src="images/logo.png" alt=""></a>

            <nav class="navbar">
                <a href="index.php">Home</a>
                <a href="menu.php" class="active">Menu</a>
                <a href="news.php">News</a>
                <a href="cart.php">Cart</a>
            </nav>

        </header>
    <!-- Main content -->
    

    <div class="container">

        <?php
            // Link DB
            require_once 'assets/backend/db_connect.php';
            $db_connect = new DBController();
            // Get products details from database
            $product = $db_connect->runQuery("SELECT PRODUCTS.PRODUCT_ID, PRODUCTS.PRODUCT_CATEGORY, PRODUCTS.PRODUCT_NAME, PRODUCT_CATEGORY.CATEGORY_DESCRIPTION, PRODUCTS.PRODUCT_DESCRIPTION, PRODUCTS.PRODUCT_IMG, PRODUCTS.PRODUCT_PRICE FROM dsquare.products JOIN dsquare.product_category ON PRODUCT_CATEGORY.CATEGORY_ID = PRODUCTS.PRODUCT_CATEGORY WHERE PRODUCT_ID ='" . $_GET['product_id'] . "'");
            if(!empty($product)){
                foreach($product as $key=>$value);
        ?>

        <div class="product-container">
            <div class="product-desc">
                <div class="left-column">
                        <img class="" src="<?php echo $product[$key]['PRODUCT_IMG']; ?>"/>
                </div>

                <section class="right-column">
                        <div class="product-description">
                            <h1><?php echo $product[$key]["PRODUCT_NAME"]; ?></h1>
                            <span>
                                <a href="menu.php#<?php echo $product[$key]['CATEGORY_DESCRIPTION']; ?>">
                                    <?php echo $product[$key]["CATEGORY_DESCRIPTION"]; ?>
                                </a>
                            </span>
                        </div>
                        <div class="product-price">
                            <p>
                                <?php echo $product[$key]["PRODUCT_DESCRIPTION"]; ?>
                            </p>
                            <span>
                                &dollar; <?php echo $product[$key]["PRODUCT_PRICE"]; ?>
                            </span>
                            <form action="cart.php" method="post">
                                <input type="number" name="quantity" value="1" min="1" max="200" placeholder="Quantity" required/>
                                <input type="hidden" name="product_id" value="<?php echo $product[$key]['PRODUCT_ID']?>">
                                <input type="submit" value="Add to Cart" class="add-button"> 
                            </form>
                        </div>
                </section>
            </div>
        </div>

        <?php
            }
        ?>

            <div class="menu-similar">
                <div class="headline">
                    <h1>Similar Delicacies </h1>
                </div>

                <div class="grid">
                    <?php 
                        $products = $db_connect->runQuery("SELECT * FROM `dsquare`.`products` WHERE PRODUCT_CATEGORY = '" . $product[$key]['PRODUCT_CATEGORY'] . "' ORDER BY PRODUCT_ID ASC");
                        if(!empty($products)){
                            foreach($products as $key=>$value){
                    ?>
                    <div class="item">
                        <a href="product.php?product_id=<?php echo $products[$key]["PRODUCT_ID"]; ?>">
                            <img src="<?php echo $products[$key]["PRODUCT_IMG"]; ?>" alt="" class="grid-img-similar">
                        </a>
                        <h4><?php echo $products[$key]["PRODUCT_NAME"]; ?></h4>
                    </div>
                    <?php 
                        }
                    }
                    ?>
                </div>
            </div>

        <footer>
            <div class="footer-container container">
                <div class="link-list">
                    <h3> D'Square Cafe </h3>
                    <ul>
                        <li>HOME</li>
                        <li>MENU</li>
                        <li>NEWS</li>
                        <li>GET IN TOUCH</li>
                    </ul>
                </div>
                <div class="link-list">
                    <h3> SUPPORT </h3>
                    <ul>
                        <li>ABOUT</li>
                        <li>TERMS</li>
                        <li>PRIVACY</li>
                    </ul>
                </div>
            </div>
        </footer>

    </div>

    </body>
</html>