<?php 
    require_once 'assets/backend/db_connect.php';
    $db_connect = new DBController();
?>

<!DOCTYPE html>
<html lang="en">

    <head>
        <meta charset="UTF-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <link rel="stylesheet" href="assets/style.css">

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

        <div class="tiny-tron">
            <div class="tron-content">
                <h1> OUR MENU </h1>
                <p>We do not only make your tea, we also make your day.</p>
            </div>
        </div>

        <div class="divider" id="Specials">
            <div class="menu">
                <div class="headline">
                    <h2> SPECIALS </h2>
                    <hr>
                </div>

                <!-- Load from database-->
                <div class="grid">
                    <?php 
                        $products = $db_connect->runQuery("SELECT * FROM `dsquare`.`products` WHERE PRODUCT_CATEGORY = 3 ORDER BY PRODUCT_ID ASC");
                        if(!empty($products)){
                            foreach($products as $key=>$value){
                    ?>
                    <div class="item">
                        <a href="product.php?product_id=<?php echo $products[$key]["PRODUCT_ID"]; ?>">
                            <img src="<?php echo $products[$key]["PRODUCT_IMG"]; ?>" alt="" class="grid-img">
                        </a>

                        <div class="item-description">
                            <h3> <?php echo $products[$key]["PRODUCT_NAME"]; ?> (  &dollar; <?php echo $products[$key]["PRODUCT_PRICE"]; ?>) </h3>
                            <a href="product.php?product_id=<?php echo $products[$key]["PRODUCT_ID"]; ?>">
                                <button class="explore-more" id="<?php echo $products[$key]["PRODUCT_ID"]; ?>"> VIEW </button>
                            </a>
                        </div>
                    </div>
                    <?php 
                        }
                    }
                    ?>
                </div>
            </div>
        </div>

        <div class="divider"  id="Beverages">
            <div class="menu">
                <div class="headline">
                    <h2> BEVERAGES </h2>
                </div>

                <div class="grid">
                    <?php 
                        $products = $db_connect->runQuery("SELECT * FROM `dsquare`.`products` WHERE PRODUCT_CATEGORY = 1 ORDER BY PRODUCT_ID ASC");
                        if(!empty($products)){
                            foreach($products as $key=>$value){
                    ?>
                    <div class="item">
                        <a href="product.php?product_id=<?php echo $products[$key]["PRODUCT_ID"]; ?>">
                            <img src="<?php echo $products[$key]["PRODUCT_IMG"]; ?>" alt="" class="grid-img">
                        </a>

                        <div class="item-description">
                            <h3> <?php echo $products[$key]["PRODUCT_NAME"]; ?> ( &dollar; <?php echo $products[$key]["PRODUCT_PRICE"]; ?>) </h3>
                            <a href="product.php?product_id=<?php echo $products[$key]["PRODUCT_ID"]; ?>">
                                <button class="explore-more" id="<?php echo $products[$key]["PRODUCT_ID"]; ?>"> VIEW </button>
                            </a>
                        </div>
                    </div>
                    <?php 
                        }
                    }
                    ?>
                </div>
            </div>
        </div>

        <div class="divider"  id="Desserts">
            <div class="menu">
                <div class="headline">
                    <h2> DESSERTS </h2>
                </div>

                <div class="grid">
                    <?php 
                        $products = $db_connect->runQuery("SELECT * FROM `dsquare`.`products` WHERE PRODUCT_CATEGORY = 2 ORDER BY PRODUCT_ID ASC");
                        if(!empty($products)){
                            foreach($products as $key=>$value){
                    ?>
                    <div class="item">
                        <a href="product.php?product_id=<?php echo $products[$key]["PRODUCT_ID"]; ?>">
                            <img src="<?php echo $products[$key]["PRODUCT_IMG"]; ?>" alt="" class="grid-img">
                        </a>

                        <div class="item-description">
                            <h3> <?php echo $products[$key]["PRODUCT_NAME"]; ?> ( &dollar; <?php echo $products[$key]["PRODUCT_PRICE"]; ?>) </h3>
                            <a href="product.php?product_id=<?php echo $products[$key]["PRODUCT_ID"]; ?>">
                                <button class="explore-more" id="<?php echo $products[$key]["PRODUCT_ID"]; ?>"> VIEW </button>
                            </a>
                        </div>
                    </div>
                    <?php 
                        }
                    }
                    ?>
                </div>

            </div>
        </div>

        <div class="tiny-tron">
            <div class="tron-content">
                <h1> THE KITCHEN </h1>
                <p>We know the world is full of choices. Thank you for choosing us! .</p>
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