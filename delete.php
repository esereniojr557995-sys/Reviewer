<?php
session_start();
require 'includes/db.php';
require 'includes/helpers.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: index.php'); exit; }

// Fetch the product to get the image filename before deleting
$stmt = $conn->prepare("SELECT id, name, image FROM products WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    setFlash('danger', 'Product not found.');
    header('Location: index.php');
    exit;
}

// DELETE the database record
$stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();

// Delete the associated image file from disk
deleteImage($product['image']);

setFlash('success', "Product \"{$product['name']}\" has been deleted.");
header('Location: index.php');
exit;
