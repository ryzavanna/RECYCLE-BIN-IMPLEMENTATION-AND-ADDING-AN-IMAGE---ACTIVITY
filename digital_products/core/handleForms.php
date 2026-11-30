<?php
session_start();

require_once 'dbConfig.php';
require_once 'models.php';

// =========================================
// XSS INPUT SANITIZATION HELPER
// =========================================
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// =========================================
// IMAGE UPLOAD HELPER
// =========================================
function handleProductImageUpload($fileInputName, $existingImage = null) {
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] === UPLOAD_ERR_NO_FILE) {
        return $existingImage;
    }

    if ($_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) {
        die("File upload failed with error code: " . $_FILES[$fileInputName]['error']);
    }

    $uploadDir = __DIR__ . '/../uploads/';
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0777, true)) {
            die("Failed to create uploads directory. Please create the 'uploads' folder manually and set permissions to 777.");
        }
    }

    if (!is_writable($uploadDir)) {
        die("The 'uploads' folder is not writable. Run: chmod -R 777 uploads");
    }

    $fileName = $_FILES[$fileInputName]['name'];
    $fileTmp  = $_FILES[$fileInputName]['tmp_name'];
    $fileExt  = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $allowed  = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];

    if (!in_array($fileExt, $allowed)) {
        die("Invalid image format (." . htmlspecialchars($fileExt) . "). Please upload a JPG, PNG, GIF, or WEBP image.");
    }

    $newFileName = uniqid('prod_', true) . '.' . $fileExt;
    $destination = $uploadDir . $newFileName;

    if (move_uploaded_file($fileTmp, $destination)) {
        return 'uploads/' . $newFileName;
    } else {
        die("Failed to move uploaded file into uploads/. Check folder permissions.");
    }
}

// =========================================
// USER AUTHENTICATION HANDLERS
// =========================================

if (isset($_POST['registerUserBtn'])) {
    $userName  = sanitizeInput($_POST['userName'] ?? '');
    $firstName = sanitizeInput($_POST['firstName'] ?? '');
    $lastName  = sanitizeInput($_POST['lastName'] ?? '');
    $password  = $_POST['password'] ?? '';

    if (empty($userName) || empty($firstName) || empty($lastName) || empty($password)) {
        header("Location: ../register.php?error=emptyinput");
        exit();
    }

    $hasUppercase = preg_match('@[A-Z]@', $password);
    $hasLowercase = preg_match('@[a-z]@', $password);
    $hasNumber    = preg_match('@[0-9]@', $password);

    if (strlen($password) < 8 || !$hasUppercase || !$hasLowercase || !$hasNumber) {
        header("Location: ../register.php?error=weakpassword");
        exit();
    }

    $registerStatus = registerUser($pdo, $userName, $firstName, $lastName, $password);
    
    if ($registerStatus === true) {
        header("Location: ../login.php?registration=success");
        exit();
    } elseif ($registerStatus === 'taken') {
        header("Location: ../register.php?error=usernametaken");
        exit();
    } else {
        header("Location: ../register.php?error=stmtfailed");
        exit();
    }
}

if (isset($_POST['loginUserBtn'])) {
    $userName = sanitizeInput($_POST['userName'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!empty($userName) && !empty($password)) {
        if (loginUser($pdo, $userName, $password)) {
            session_regenerate_id(true);
            $_SESSION['user_name'] = $userName;
            header("Location: ../index.php");
            exit();
        } else {
            header("Location: ../login.php?error=invalidcredentials");
            exit();
        }
    } else {
        header("Location: ../login.php?error=emptyinput");
        exit();
    }
}

if (isset($_GET['logoutUser'])) {
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit();
}

// =========================================
// DESIGNER (PARENT) HANDLERS
// =========================================

if (isset($_POST['insertDesignerBtn'])) {
    if (!isset($_SESSION['user_name'])) {
        header("Location: ../login.php");
        exit();
    }

    $userName       = sanitizeInput($_POST['userName'] ?? '');
    $firstName      = sanitizeInput($_POST['firstName'] ?? '');
    $lastName       = sanitizeInput($_POST['lastName'] ?? '');
    $dateOfBirth    = sanitizeInput($_POST['dateOfBirth'] ?? '');
    $specialization = sanitizeInput($_POST['specialization'] ?? '');
    $addedBy        = $_SESSION['user_name'];

    if (!empty($userName) && !empty($firstName) && !empty($lastName)) {
        if (insertDesigner($pdo, $userName, $firstName, $lastName, $dateOfBirth, $specialization, $addedBy)) {
            header("Location: ../index.php");
            exit();
        }
    }
}

if (isset($_POST['editDesignerBtn'])) {
    if (!isset($_SESSION['user_name'])) {
        header("Location: ../login.php");
        exit();
    }

    $designerId     = $_GET['designerId'];
    $userName       = sanitizeInput($_POST['userName'] ?? '');
    $firstName      = sanitizeInput($_POST['firstName'] ?? '');
    $lastName       = sanitizeInput($_POST['lastName'] ?? '');
    $dateOfBirth    = sanitizeInput($_POST['dateOfBirth'] ?? '');
    $specialization = sanitizeInput($_POST['specialization'] ?? '');
    $lastUpdatedBy  = $_SESSION['user_name'];

    if (updateDesigner($pdo, $designerId, $userName, $firstName, $lastName, $dateOfBirth, $specialization, $lastUpdatedBy)) {
        header("Location: ../index.php");
        exit();
    }
}

if (isset($_POST['deleteDesignerBtn'])) {
    if (!isset($_SESSION['user_name'])) {
        header("Location: ../login.php");
        exit();
    }

    $designerId = $_GET['designerId'];
    if (deleteDesigner($pdo, $designerId)) {
        header("Location: ../index.php");
        exit();
    }
}

// =========================================
// PRODUCT (CHILD) & RECYCLE BIN HANDLERS
// =========================================

if (isset($_POST['insertProductBtn'])) {
    if (!isset($_SESSION['user_name'])) {
        header("Location: ../login.php");
        exit();
    }

    $designerId   = $_GET['designerId'];
    $productName  = sanitizeInput($_POST['productName'] ?? '');
    $productType  = sanitizeInput($_POST['productType'] ?? '');
    $price        = $_POST['price'];
    $salePrice    = !empty($_POST['salePrice']) ? $_POST['salePrice'] : NULL;
    $productImage = handleProductImageUpload('productImage', null);
    $addedBy      = $_SESSION['user_name'];

    if (!empty($productName) && !empty($productType) && !empty($price)) {
        if (insertProduct($pdo, $designerId, $productName, $productType, $price, $salePrice, $productImage, $addedBy)) {
            header("Location: ../viewProducts.php?designerId=" . urlencode($designerId));
            exit();
        }
    }
}

if (isset($_POST['editProductBtn'])) {
    if (!isset($_SESSION['user_name'])) {
        header("Location: ../login.php");
        exit();
    }

    $digitalProductId = $_GET['digitalProductId'];
    $designerId       = $_GET['designerId'];
    $existingProduct  = getProductById($pdo, $digitalProductId);
    $productName      = sanitizeInput($_POST['productName'] ?? '');
    $productType      = sanitizeInput($_POST['productType'] ?? '');
    $price            = $_POST['price'];
    $salePrice        = !empty($_POST['salePrice']) ? $_POST['salePrice'] : NULL;
    $productImage     = handleProductImageUpload('productImage', $existingProduct['product_image'] ?? null);
    $lastUpdatedBy    = $_SESSION['user_name'];

    if (updateProduct($pdo, $digitalProductId, $productName, $productType, $price, $salePrice, $productImage, $lastUpdatedBy)) {
        header("Location: ../viewProducts.php?designerId=" . urlencode($designerId));
        exit();
    }
}

if (isset($_POST['deleteProductBtn'])) {
    if (!isset($_SESSION['user_name'])) {
        header("Location: ../login.php");
        exit();
    }

    $digitalProductId = $_GET['digitalProductId'];
    $designerId       = $_GET['designerId'];
    $deletedBy        = $_SESSION['user_name'];

    if (softDeleteProduct($pdo, $digitalProductId, $deletedBy)) {
        header("Location: ../viewProducts.php?designerId=" . urlencode($designerId));
        exit();
    }
}

if (isset($_POST['restoreProductBtn'])) {
    if (!isset($_SESSION['user_name'])) {
        header("Location: ../login.php");
        exit();
    }

    $digitalProductId = $_GET['digitalProductId'];
    if (restoreProduct($pdo, $digitalProductId)) {
        header("Location: ../recycleBin.php?restored=1");
        exit();
    }
}

if (isset($_POST['permanentDeleteProductBtn'])) {
    if (!isset($_SESSION['user_name'])) {
        header("Location: ../login.php");
        exit();
    }

    $digitalProductId = $_GET['digitalProductId'];
    $product = getProductById($pdo, $digitalProductId);
    if (!empty($product['product_image']) && file_exists(__DIR__ . '/../' . $product['product_image'])) {
        unlink(__DIR__ . '/../' . $product['product_image']);
    }

    if (permanentDeleteProduct($pdo, $digitalProductId)) {
        header("Location: ../recycleBin.php?deleted=1");
        exit();
    }
}
?>