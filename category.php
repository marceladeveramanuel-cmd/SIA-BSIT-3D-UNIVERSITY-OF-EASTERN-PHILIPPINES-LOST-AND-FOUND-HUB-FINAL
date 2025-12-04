<?php
require_once 'header.php';

// Get category from URL
$category = isset($_GET['cat']) ? urldecode($_GET['cat']) : '';

if (empty($category)) {
    header("Location: lost_items.php");
    exit();
}

// Fetch items by category
$sql = "SELECT i.*, u.username FROM Item i 
        JOIN User u ON i.user_id = u.id 
        WHERE i.category = ? 
        ORDER BY i.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $category);
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="container mt-4">
    <h2 class="mb-4">Items in Category: <?php echo htmlspecialchars($category); ?></h2>
    
    <div class="row">
        <?php
        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                $status_class = $row['status'] == 'lost' ? 'danger' : 'success';
                echo '
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <img src="../' . ($row['image'] ?: 'https://via.placeholder.com/300x200') . '" class="card-img-top item-card-img" alt="' . htmlspecialchars($row['title']) . '">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title">' . htmlspecialchars($row['title']) . '</h5>
                            <p class="card-text flex-grow-1">' . htmlspecialchars(substr($row['description'], 0, 100)) . '...</p>
                            <div class="mb-2">
                                <span class="badge bg-' . $status_class . '">' . ucfirst($row['status']) . '</span>
                                <span class="badge bg-primary">' . htmlspecialchars($row['category']) . '</span>
                            </div>
                            <div class="mt-auto">
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">' . htmlspecialchars($row['date_found_lost']) . '</small>
                                    <a href="item_details.php?id=' . $row['id'] . '" class="btn btn-sm btn-outline-primary">View Details</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>';
            }
        } else {
            echo '<div class="col-12"><p class="text-muted">No items found in this category.</p></div>';
        }
        $stmt->close();
        ?>
    </div>
</div>

<?php
require_once 'footer.php';
?>