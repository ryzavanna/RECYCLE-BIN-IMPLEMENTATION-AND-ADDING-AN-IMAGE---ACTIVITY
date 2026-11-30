<?php 
session_start();
if (!isset($_SESSION['user_name'])) {
    header("Location: login.php");
    exit();
}

require_once 'core/dbConfig.php'; 
require_once 'core/models.php'; 

$product = getProductById($pdo, $_GET['digitalProductId']);
$designerId = $_GET['designerId'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Digital Product</title>
    <link rel="stylesheet" type="text/css" href="css/styles.css?v=<?php echo time(); ?>">
</head>
<body>

    <div class="container" style="max-width: 600px;">
        <a href="viewProducts.php?designerId=<?php echo (int)$designerId; ?>" class="back-link">← Cancel</a>
        <h2>Edit Digital Product</h2>

        <div class="card">
            <form action="core/handleForms.php?digitalProductId=<?php echo (int)$_GET['digitalProductId']; ?>&designerId=<?php echo (int)$designerId; ?>" method="POST" enctype="multipart/form-data">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label>Product Name</label>
                    <input type="text" name="productName" value="<?php echo htmlspecialchars($product['product_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                </div>

                <div class="form-group" style="margin-bottom: 15px;">
                    <label>Product Type</label>
                    <input type="text" name="productType" value="<?php echo htmlspecialchars($product['product_type'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Price ($)</label>
                        <input type="number" step="0.01" name="price" value="<?php echo htmlspecialchars($product['price'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Sale Price ($)</label>
                        <input type="number" step="0.01" name="salePrice" value="<?php echo htmlspecialchars($product['sale_price'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 15px;">
                    <label>Product Image (Leave empty to keep current image)</label>
                    <?php if (!empty($product['product_image'])): ?>
                        <div style="margin-bottom: 8px;">
                            <img src="<?php echo htmlspecialchars($product['product_image'], ENT_QUOTES, 'UTF-8'); ?>" alt="Current Image" class="product-thumb">
                        </div>
                    <?php endif; ?>
                    <input type="file" name="productImage" accept="image/*">
                </div>

                <input type="submit" name="editProductBtn" value="Save Changes" class="btn-submit">
            </form>
        </div>
    </div>

</body>
</html>