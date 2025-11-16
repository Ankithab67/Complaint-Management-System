<?php require __DIR__ . '/php/bootstrap.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Item | Back2U</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="theme-dark">
    <?php include __DIR__ . '/includes/nav.php'; ?>
    <main>
        <section class="form-wrap">
            <form class="card form" id="reportForm" method="post" action="php/report_create.php" enctype="multipart/form-data">
                <h2 class="form-title">Report Item</h2>
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px;">
                    <div>
                        <label class="form-label" for="item_name">Item Name</label>
                        <input id="item_name" name="item_name" type="text" class="input" required>
                    </div>
                    <div>
                        <label class="form-label" for="category">Category</label>
                        <select id="category" name="category" class="input" required>
                            <option value="">-- Select Category --</option>
                            <option>Electronics</option>
                            <option>Accessories</option>
                            <option>Bags</option>
                            <option>Documents</option>
                            <option>Clothing</option>
                            <option>Others</option>
                        </select>
                    </div>
                </div>
                <label class="form-label" for="description">Description</label>
                <textarea id="description" name="description" class="input" rows="4" placeholder="Give the description of the product Found/Lost..." ></textarea>
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px;">
                    <div>
                        <label class="form-label" for="event_time">Date & Time</label>
                        <!-- use date input to avoid partial datetime validation issues in some browsers -->
                        <input id="event_time" name="event_time" type="date" class="input">
                    </div>
                    <div>
                        <label class="form-label" for="location">Location (Where Lost/Found)</label>
                        <input id="location" name="location" type="text" class="input">
                    </div>
                </div>
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px;">
                    <div>
                        <label class="form-label" for="status">Status</label>
                        <select id="status" name="status" class="input" required>
                            <option value="">-- Select Status --</option>
                            <option value="lost">Lost</option>
                            <option value="found">Found</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="contact">Contact Information</label>
                        <input id="contact" name="contact" type="text" class="input" placeholder="Email or phone">
                    </div>
                </div>
                <label class="form-label" for="image">Upload Image (if available)</label>
                <input id="image" name="image" type="file" class="input" accept="image/*">
                <button class="btn btn-primary btn-lg" type="submit">Report Item</button>
            </form>
        </section>
    </main>
    <script src="assets/js/main.js"></script>
</body>
</html>


