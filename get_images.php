<?php
    // This file acts as an API endpoint to fetch all images for a specific product ID.
    
    session_start();

    // 1. Basic Security Check
    if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== TRUE) {
        http_response_code(401); // Unauthorized
        echo json_encode(['error' => 'Authentication required.']);
        exit();
    }

    // Include the database connection
    include 'db_connect.php';

    // Set the content type header to JSON
    header('Content-Type: application/json');

    // Check for the product_id query parameter
    if (!isset($_GET['product_id']) || empty($_GET['product_id'])) {
        http_response_code(400); // Bad Request
        echo json_encode(['error' => 'Product ID is required.']);
        exit();
    }

    // Sanitize the input
    // The `intval()` function is crucial for preventing SQL injection on numeric inputs.
    $product_id = intval($_GET['product_id']);

    // 2. Fetch all images for the given product ID
    $sql = "SELECT image_path, is_main
            FROM product_images
            WHERE product_id = ?
            ORDER BY is_main DESC, img_id ASC";
    
    $stmt = null;
    $images = [];

    try {
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("i", $product_id);
            $stmt->execute();
            $result = $stmt->get_result();

            while ($row = $result->fetch_assoc()) {
                // Add the result row to the images array
                $images[] = [
                    'image_path' => htmlspecialchars($row['image_path']),
                    'is_main' => (bool)$row['is_main']
                ];
            }

            // 3. Return the array of images as a JSON response
            echo json_encode(['success' => true, 'images' => $images]);

        } else {
            // Handle statement preparation error
            http_response_code(500);
            echo json_encode(['error' => 'Database error: Could not prepare statement.']);
        }

    } catch (Exception $e) {
        // Handle general exceptions (e.g., connection issues)
        http_response_code(500);
        echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
    } finally {
        // 4. Close resources
        if ($stmt) {
            $stmt->close();
        }
        if (isset($conn)) {
            $conn->close();
        }
    }
?>