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
                <a href="menu.php">Menu</a>
                <a href="news.php">News</a>
                <a href="cart.php" class="active">Cart</a>
            </nav>

        </header>
    <!-- Main content -->
    <div class="container">

        <div class="tiny-tron">
            <div class="tron-content">
                <h1> YOUR SHOPPING CART</h1>
            </div>
        </div>
        <?php 
         // If user clicked add to cart in the product page, this checks the form data
         if(isset($_POST['product_id'], $_POST['quantity']) && is_numeric($_POST['product_id']) && is_numeric($_POST['quantity'])){
            //set variables
            $product_id = (int)$_POST['product_id'];
            $quantity  = (int)$_POST['quantity'];
         }
        ?>

        <div class="product-container">
            <div class="menu">
                <div class="cart content-wrapper">
                    <form action="cart.php" method="post">
                        <table>
                            <thead>
                                <tr>
                                    <td colspan="2">Product</td>
                                    <td>Price</td>
                                    <td>Quantity</td>
                                    <td>Total</td>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($products)):?>
                                <tr>
                                    <td colspan="5" style="text-align:center;">You have no products added in your Shopping Cart</td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($products as $product): ?>
                                <tr>
                                    <td class="cart-img">
                                        <a href="<?php echo "";?>">
                                            <img src="<?php echo "";?>" width="50" height="50" alt="">
                                        </a>
                                    </td>
                                    <td>
                                        <a href="<?php echo "";?>"><?php echo "";?><?php echo "";?></a><br>
                                        <a href="<?php echo "";?>" class="cart-remove">Remove</a>
                                    </td>
                                    <td class="cart-price"> &dollar; <?php echo "";?></td>
                                    <td class="cart-quantity">
                                        <input type="number" name='quantity-<?php echo "";?>' value='<?php echo "";?>' max="<?php echo "";?>" placeholder="Quantity" required>
                                    </td>
                                    <td class="cart-price">&dollar; <?php echo "";?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <div class="cart-subtotal">
                            <span class="cart-text">Subtotal<span class="cart-price"> &dollar; <?php echo "";?></span></span>
                            <span class="note">(shipping and tax calculated at checkout)</span>
                        </div>
                        <div class="cart-buttons">
                            <input type="submit" name="update" value="Update">
                            <input type="submit" name="emptyCart" value="Empty Cart">
                            <input type="submit" name="checkout" value="Checkout">
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="tiny-tron">
            <div class="tron-content">
                <h1> THE KITCHEN </h1>
                <p>Lorem ipsum is placeholder text commonly used in the graphic, print, and publishing .</p>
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