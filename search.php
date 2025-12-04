<?php
require_once 'header.php';

$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (empty($search_query)) {
    header('Location: index.php');
    exit();
}
?>

<div class="container mt-4">
    <h2 class="mb-4">Search Results for "<?php echo htmlspecialchars($search_query); ?>"</h2>
    
    <div class="row">
        <div class="col-md-12">
            <?php
            // Search in both lost and found items
            $sql = "SELECT i.*, u.username FROM Item i 
                    JOIN User u ON i.user_id = u.id 
                    WHERE (i.title LIKE ? OR i.description LIKE ? OR i.category LIKE ?)
                    ORDER BY i.created_at DESC";
            
            $stmt = $conn->prepare($sql);
            $search_term = "%$search_query%";
            $stmt->bind_param("sss", $search_term, $search_term, $search_term);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result && $result->num_rows > 0) {
                echo '<p class="text-muted mb-4">Found ' . $result->num_rows . ' items</p>';
                
                while($row = $result->fetch_assoc()) {
                    $status_class = $row['status'] == 'lost' ? 'danger' : ($row['status'] == 'found' ? 'success' : 'primary');
                    echo '
                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <img src="' . ($row['image'] ? 'uploads/' . basename($row['image']) : 'https://via.placeholder.com/300x200') . '" 
                                 class="card-img-top item-card-img" alt="' . htmlspecialchars($row['title']) . '">
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title">' . htmlspecialchars($row['title']) . '</h5>
                                <p class="card-text flex-grow-1">' . htmlspecialchars(substr($row['description'], 0, 150)) . '...</p>
                                <div class="mb-2">
                                    <span class="badge bg-' . $status_class . '">' . ucfirst($row['status']) . '</span>
                                    <span class="badge bg-primary">' . htmlspecialchars($row['category']) . '</span>
                                </div>
                                <div class="mt-auto">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">' . htmlspecialchars($row['date_found_lost']) . '</small>
                                        <a href="item_details.php?id=' . $row['id'] . '" 
                                           class="btn btn-sm btn-outline-' . ($row['status'] == 'lost' ? 'primary' : 'success') . '">
                                            View Details
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>';
                }
            } else {
                echo '<div class="alert alert-info">
                        <h5>No items found</h5>
                        <p>Try searching with different keywords or check the spelling.</p>
                        <a href="index.php" class="btn btn-primary">Back to Home</a>
                      </div>';
            }
            $stmt->close();
            ?>
        </div>
    </div>
</div>

<?php
require_once 'footer.php';
?>