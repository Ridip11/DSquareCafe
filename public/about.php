<?php
/** ABOUT / TERMS / PRIVACY (NEW IN 2026 RESTORATION; the 2023 footer listed these links without pages). */
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$title  = 'About This Project';
$active = '';
require dirname(__DIR__) . '/templates/header.php';
?>
<article class="section page-top prose">
    <h1 class="section-title">About This Project</h1>
    <p>D'Square Cafe is a bakery cafe in Bhaktapur, Nepal. This website was my undergraduate Computer Science capstone,
       built over two semesters and presented at the Undergraduate Research Conference.</p>
    <h2>Capstone I (2022): Front end</h2>
    <p>HTML, CSS and JavaScript: home page and navigation, food menu with descriptions, food blog, customer reviews and a responsive layout.</p>
    <h2>Capstone II (2023): Back end</h2>
    <p>PHP and MySQL (MySQLi): a database-driven product catalog with categories, individual product pages, related products,
       and the start of a shopping cart and order database.</p>
    <h2>2026 Restoration</h2>
    <p>The original files were partly lost. In 2026 the project was restored with AI assistance: the surviving PHP code and
       database were kept as the foundation, the look was rebuilt from the poster, and the unfinished cart, checkout and
       order management were completed with modern security practices. The repository's <code>docs/PROVENANCE.md</code>
       lists exactly what is original and what is new.</p>

    <h2 id="payment">Payment Method</h2>
    <p>This is a demonstration site. Checkout is <strong>simulated</strong>: no card or bank details are collected and no payment is taken.
       Orders are saved as "Waiting payment", as if the customer would pay the cafe on delivery.</p>

    <h2 id="terms">Terms</h2>
    <p>Prices, dishes and contact details on this site are for demonstration only. Please do not enter real personal information.</p>

    <h2 id="privacy">Privacy</h2>
    <p>The site uses one session cookie to remember your cart and keep forms secure. Order and review details you type are stored
       in the local database of whoever is running this demo, and nowhere else. No analytics or third-party services are used.</p>
</article>
<?php require dirname(__DIR__) . '/templates/footer.php';
