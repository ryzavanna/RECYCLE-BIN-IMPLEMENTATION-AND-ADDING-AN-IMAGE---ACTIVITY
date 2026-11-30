<?php 
session_start();
if (!isset($_SESSION['user_name'])) {
    header("Location: login.php");
    exit();
}

require_once 'core/dbConfig.php'; 
require_once 'core/models.php'; 

$designerId = $_GET['designerId'] ?? null;
$backUrl = $designerId ? "viewProducts.php?designerId=" . (int)$designerId : "index.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recycle Bin - Deleted Digital Products</title>
    <link rel="stylesheet" type="text/css" href="css/styles.css?v=<?php echo time(); ?>">
</head>
<body>

    <div class="container">
        <a href="<?php echo $backUrl; ?>" class="back-link">← Back</a>
        <h1>Recycle Bin (Deleted Digital Products)</h1>

        <?php if (isset($_GET['restored'])): ?>
            <div class="msg-success">Product has been successfully restored to the active Product List!</div>
        <?php endif; ?>

        <?php if (isset($_GET['deleted'])): ?>
            <div class="msg-error">Product has been permanently deleted.</div>
        <?php endif; ?>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Product Name</th>
                        <th>Product Type</th>
                        <th>Designer</th>
                        <th>Price</th>
                        <th>Deleted By</th>
                        <th>Date Deleted</th>
                        <th style="text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $deletedProducts = getDeletedProducts($pdo); ?>
                    <?php if (!empty($deletedProducts)): ?>
                        <?php foreach ($deletedProducts as $row): ?>
                        <tr>
                            <td><?php echo (int)$row['digital_products_id']; ?></td>
                            <td>
                                <?php if (!empty($row['product_image'])): ?>
                                    <img src="<?php echo htmlspecialchars($row['product_image'], ENT_QUOTES, 'UTF-8'); ?>" alt="Product Preview" class="product-thumb">
                                <?php else: ?>
                                    <span style="color: var(--text-muted); font-size: 0.8rem;">No image</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($row['product_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($row['product_type'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>$<?php echo number_format((float)($row['price'] ?? 0), 2); ?></td>
                            <td><strong><?php echo htmlspecialchars($row['deleted_by'] ?? 'Unknown', ENT_QUOTES, 'UTF-8'); ?></strong></td>
                            <td>
                                <?php 
                                    echo !empty($row['date_deleted']) 
                                        ? htmlspecialchars(date('Y-m-d H:i:s', strtotime($row['date_deleted'])), ENT_QUOTES, 'UTF-8') 
                                        : '-'; 
                                ?>
                            </td>
                            <td style="text-align: center;">
                                <div class="action-links">
                                    <form action="core/handleForms.php?digitalProductId=<?php echo (int)$row['digital_products_id']; ?>" method="POST" style="margin:0;">
                                        <button type="submit" name="restoreProductBtn" class="link-restore">Restore</button>
                                    </form>
                                    <form action="core/handleForms.php?digitalProductId=<?php echo (int)$row['digital_products_id']; ?>" method="POST" style="margin:0;">
                                        <button type="submit" name="permanentDeleteProductBtn" class="link-delete" onclick="return confirm('Permanently delete this item?');">Permanent Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align: center; color: var(--text-muted);">The Recycle Bin is currently empty.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>