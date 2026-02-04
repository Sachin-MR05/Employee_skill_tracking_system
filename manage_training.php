<?php
session_start();
include 'config.php';
include 'a_sidebar.php';

// Ensure only admin can access this page
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}

// Fetch training programs
$query = "SELECT * FROM training_programs";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Training - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <style>
        .main-content {
            margin-left: 250px;
            padding: 20px;
            transition: margin-left 0.3s ease-in-out;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .page-title {
            color: #2c3e50;
            font-size: 24px;
            font-weight: 600;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
        }

        .add-training-btn {
            padding: 10px 20px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .add-training-btn:hover {
            background: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .training-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .training-table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #2c3e50;
            border-bottom: 2px solid #dee2e6;
        }

        .training-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #dee2e6;
            color: #2c3e50;
        }

        .training-table tr:last-child td {
            border-bottom: none;
        }

        .training-table tr:hover {
            background: #f8f9fa;
        }

        .training-info {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .training-title {
            font-weight: 500;
            color: #2c3e50;
        }

        .training-description {
            font-size: 0.9em;
            color: #7f8c8d;
        }

        .training-stats {
            display: flex;
            gap: 15px;
            margin-top: 5px;
        }

        .stat-item {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.9em;
            color: #7f8c8d;
        }

        .stat-item i {
            color: #3498db;
        }

        .date-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8em;
            font-weight: 500;
            background: #e1f5fe;
            color: #0288d1;
        }

        .duration-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8em;
            font-weight: 500;
            background: #e8f5e9;
            color: #2e7d32;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .action-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9em;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
        }

        .edit-btn {
            background: #3498db;
            color: white;
        }

        .delete-btn {
            background: #e74c3c;
            color: white;
        }

        .view-btn {
            background: #2ecc71;
            color: white;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
        }

        .modal-content {
            position: relative;
            background: white;
            width: 90%;
            max-width: 500px;
            margin: 50px auto;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .close-btn {
            position: absolute;
            right: 20px;
            top: 20px;
            font-size: 24px;
            cursor: pointer;
            color: #7f8c8d;
            transition: color 0.3s ease;
        }

        .close-btn:hover {
            color: #e74c3c;
        }

        .modal-title {
            color: #2c3e50;
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 500;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color: #3498db;
            outline: none;
        }

        .save-btn {
            background: #2ecc71;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .save-btn:hover {
            background: #27ae60;
            transform: translateY(-2px);
        }

        /* DataTables Custom Styling */
        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter {
            margin-bottom: 15px;
        }

        .dataTables_wrapper .dataTables_length select,
        .dataTables_wrapper .dataTables_filter input {
            padding: 6px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin: 0 5px;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button {
            padding: 6px 12px;
            margin: 0 2px;
            border-radius: 4px;
            border: 1px solid #ddd;
            background: white;
            color: #2c3e50 !important;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: #3498db !important;
            color: white !important;
            border-color: #3498db;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: #f8f9fa !important;
            border-color: #3498db;
            color: #3498db !important;
        }

        @media (max-width: 1024px) {
            .training-table {
                display: block;
                overflow-x: auto;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 15px;
            }

            .page-header {
                flex-direction: column;
                gap: 15px;
            }

            .action-buttons {
                width: 100%;
                justify-content: space-between;
            }

            .modal-content {
                width: 95%;
                margin: 20px auto;
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="main-content">
        <div class="page-header">
            <h1 class="page-title">Manage Training Programs</h1>
            <div class="action-buttons">
                <button class="add-training-btn" onclick="openAddTrainingModal()">
                    <i class="fas fa-plus"></i>
                    Add New Training
                </button>
            </div>
        </div>

        <div class="table-container">
            <table id="trainingTable" class="training-table">
                <thead>
                    <tr>
                        <th>Training Program</th>
                        <th>Duration</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="training-info">
                                    <span class="training-title"><?= htmlspecialchars($row['title'] ?? 'Untitled Training') ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="duration-badge">
                                    <?= ($row['duration'] ?? 0) ?> hours
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <button type="button" class="action-btn edit-btn" onclick="editTraining(<?= $row['id'] ?>, '<?= htmlspecialchars($row['title'] ?? '') ?>', <?= $row['duration'] ?? 0 ?>)">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <button type="button" class="action-btn delete-btn" onclick="deleteTraining(<?= $row['id'] ?>)">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add/Edit Training Modal -->
    <div id="trainingModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeModal()">&times;</span>
            <h2 class="modal-title" id="modal-title">Add Training Program</h2>
            <form id="trainingForm" action="training_action.php" method="POST">
                <input type="hidden" name="id" id="training-id">
                
                <div class="form-group">
                    <label for="training-title">Title:</label>
                    <input type="text" id="training-title" name="title" required>
                </div>

                <div class="form-group">
                    <label for="training-duration">Duration (Hours):</label>
                    <input type="number" id="training-duration" name="duration" min="1" required>
                </div>

                <button type="submit" name="save" class="save-btn">
                    <i class="fas fa-save"></i> Save Training
                </button>
            </form>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            $('#trainingTable').DataTable({
                "paging": true,
                "searching": true,
                "ordering": true,
                "info": true,
                "lengthMenu": [[10, 25, 50, -1], [10, 25, 50, "All"]],
                "language": {
                    "search": "Search training programs:",
                    "lengthMenu": "Show _MENU_ programs per page",
                    "info": "Showing _START_ to _END_ of _TOTAL_ programs",
                    "infoEmpty": "No training programs found",
                    "infoFiltered": "(filtered from _MAX_ total programs)"
                }
            });
        });

        function openAddTrainingModal() {
            document.getElementById("modal-title").innerText = "Add Training Program";
            document.getElementById("trainingForm").reset();
            document.getElementById("training-id").value = "";
            document.getElementById("trainingModal").style.display = "block";
        }

        function editTraining(id, title, duration) {
            document.getElementById("modal-title").innerText = "Edit Training Program";
            document.getElementById("training-id").value = id;
            document.getElementById("training-title").value = title || '';
            document.getElementById("training-duration").value = duration || 0;
            document.getElementById("trainingModal").style.display = "block";
        }

        function deleteTraining(id) {
            if (confirm("Are you sure you want to delete this training program?")) {
                window.location.href = `training_action.php?delete=${id}`;
            }
        }

        function closeModal() {
            document.getElementById("trainingModal").style.display = "none";
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById("trainingModal");
            if (event.target == modal) {
                modal.style.display = "none";
            }
        }
    </script>
</body>
</html>
