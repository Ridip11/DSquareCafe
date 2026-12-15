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

        <link rel="stylesheet" href="assets/style.css" type="text/css">

        <title> D'Square Cafe </title>

    </head>

    <body>
        <header class="logo-container">

            <a href="index.php"><img src="images/logo.png" alt=""></a>

            <nav class="navbar">
                <a href="index.php" class="active">Home</a>
                <a href="menu.php">Menu</a>
                <a href="news.php">News</a>
                <a href="cart.php">Cart </a>
            </nav>

        </header>
    <!-- Main content -->
    <div class="container">

        <div class="hero">

            <div class="hero-image">
                <img src="images/hero-image.jpg" alt="" >
            </div>
    
            <div class="hero-container">
                <div class="tag">
                    WE BELIEVE IN LOVE AT FIRST BITE
                </div>
                <H1>ENJOY YOUR DELICACY</H1>
                <P>We do not only make tea we also make your day.</P>
                <a href="menu.php">
                    <button class="explore-btn"> MENU </button>
                </a>
            </div>

        </div>

        <div class="tiny-tron">
            <div class="tron-content">
                <h1> EAT TOGETHER </h1>
                <p>We do not only make your tea, We also make your day .</p>
                <a href="menu.php">
                    <button class="explore-more"> MENU </button>
                </a>
            </div>
        </div>

        <div class="divider">
            <div class="menu">
                <div class="headline">
                    <h1>CATCH UP ON THE LATESTS ... </h1>
                </div>

                <div class="grid">
                    <?php 
                        $products = $db_connect->runQuery("SELECT * FROM `dsquare`.`products` WHERE PRODUCT_CATEGORY = 3 ORDER BY PRODUCT_ID ASC");
                        if(!empty($products)){
                            foreach($products as $key=>$value){
                    ?>
                    <div class="item">
                        <a href="product.php?product_id=<?php echo $products[$key]["PRODUCT_ID"]; ?>">
                            <img src="<?php echo $products[$key]["PRODUCT_IMG"]; ?>" alt="" class="grid-img-similar">
                        </a>
                        <h4>
                            <?php echo $products[$key]["PRODUCT_NAME"]; ?>
                        </h4>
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