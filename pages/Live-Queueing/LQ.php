  <?php
  include('../../database/db.php');

  // Fetch the first driver in the queue (Now Serving)
  $servingSql = "
      SELECT q.id, q.status, q.queued_at,
            d.firstname, d.lastname, d.tricycle_number, d.contact_no, d.profile_pic
      FROM queue q
      LEFT JOIN drivers d ON q.driver_id = d.id
      WHERE q.status = 'Onqueue'
      AND DATE(q.queued_at) = CURDATE()
      ORDER BY q.queued_at ASC
      LIMIT 1
  ";
  $servingResult = $conn->query($servingSql);
  $servingDriver = $servingResult && $servingResult->num_rows > 0 ? $servingResult->fetch_assoc() : null;

  // Fetch remaining queued drivers (excluding the first one)
  $queueSql = "
      SELECT q.id, q.status, q.queued_at,
            d.firstname, d.lastname, d.tricycle_number, d.contact_no, d.profile_pic
      FROM queue q
      LEFT JOIN drivers d ON q.driver_id = d.id
      WHERE q.status = 'Onqueue'
      AND DATE(q.queued_at) = CURDATE()
      ORDER BY q.queued_at ASC
      LIMIT 999 OFFSET 1
  ";
  $queueResult = $conn->query($queueSql);
  ?>
  <!DOCTYPE html>
  <html lang="en">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Queueing - LITODA</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
      * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
      }

      body {
        font-family: "Poppins", sans-serif;
        background: linear-gradient(135deg, #e0f2fe 0%, #f0fdf4 100%);
        min-height: 100vh;
        padding: 2rem;
      }

      .container {
        max-width: 1400px;
        margin: 0 auto;
      }

      /* Now Serving Section */
      .now-serving-section {
        padding: 2rem;
        background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
        border: 2px solid #10b981;
        border-radius: 8px;
        margin-bottom: 1.5rem;
        text-align: center;
      }

      .now-serving-title {
        text-align: center;
        color: #065f46;
        font-size: 2rem;
        font-weight: 700;
        margin-bottom: 2rem;
        text-transform: uppercase;
        letter-spacing: 2px;
        position: relative;
        z-index: 1;
      }

      .serving-card {
        background: #ffffff;
        border-radius: 16px;
        padding: 2rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 2rem;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        position: relative;
        z-index: 1;
        flex-wrap: wrap;
      }

      .serving-profile {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        object-fit: cover;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
      }

      .serving-info {
        text-align: left;
      }

      .serving-name {
        font-size: 2.5rem;
        font-weight: 700;
        color: #10b981;
        margin-bottom: 0.5rem;
      }

      .serving-tricycle {
        font-size: 1.5rem;
        color: #6b7280;
        font-weight: 600;
        text-align: center;
      }

      .dispatch-btn {
        padding: 12px 28px;
        background: #10b981;
        color: white;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 1rem;
        font-weight: 600;
        transition: all 0.3s ease;
        font-family: "Poppins", sans-serif;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
      }

      .dispatch-btn:hover {
        background: #059669;
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(16, 185, 129, 0.4);
      }

      .dispatch-btn:active {
        transform: translateY(0);
      }

      .no-serving {
        text-align: center;
        color: #6b7280;
        font-size: 1.5rem;
        padding: 2rem;
        position: relative;
        z-index: 1;
      }

      /* Modal Styles */
      .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
        animation: fadeIn 0.3s ease;
      }

      .modal-content {
        background-color: #ffffff;
        margin: 15% auto;
        padding: 2rem;
        border-radius: 12px;
        width: 90%;
        max-width: 400px;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
        animation: slideIn 0.3s ease;
        text-align: center;
      }

      .modal-header {
        font-size: 1.3rem;
        font-weight: 600;
        color: #1f2937;
        margin-bottom: 1rem;
      }

      .modal-body {
        font-size: 1rem;
        color: #6b7280;
        margin-bottom: 1.5rem;
      }

      .modal-buttons {
        display: flex;
        gap: 10px;
        justify-content: center;
      }

      .modal-btn {
        padding: 10px 24px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-size: 0.9rem;
        font-weight: 600;
        font-family: "Poppins", sans-serif;
        transition: all 0.3s ease;
      }

      .modal-btn-confirm {
        background: #10b981;
        color: white;
      }

      .modal-btn-confirm:hover {
        background: #059669;
      }

      .modal-btn-cancel {
        background: #e5e7eb;
        color: #374151;
      }

      .modal-btn-cancel:hover {
        background: #d1d5db;
      }

      @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
      }

      @keyframes slideIn {
        from { 
          transform: translateY(-50px);
          opacity: 0;
        }
        to { 
          transform: translateY(0);
          opacity: 1;
        }
      }

      /* Queue Table Section */
      .queue-section {
        background: #ffffff;
        border-radius: 20px;
        padding: 2rem;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
      }

      .queue-table {
        width: 100%;
        border-collapse: collapse;
      }

      .queue-table thead {
        background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
      }

      .queue-table th {
        padding: 1rem;
        text-align: center;
        color: #065f46;
        font-weight: 600;
        font-size: 0.95rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 2px solid #10b981;
      }

      .queue-table td {
        padding: 1rem;
        text-align: center;
        border-bottom: 1px solid #e5e7eb;
        font-size: 0.9rem;
        color: #374151;
      }

      .queue-table tbody tr {
        transition: all 0.3s ease;
      }

      .queue-table tbody tr:hover {
        background: #f0fdf4;
        transform: scale(1.01);
      }

      .driver-pic {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        object-fit: cover;
      }

      .status-badge {
        display: inline-block;
        padding: 6px 16px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
        text-transform: capitalize;
      }

      .status-waiting {
        background: #facc15;
        color: #1f2937;
      }

      .no-records {
        text-align: center;
        padding: 3rem;
        color: #9ca3af;
        font-size: 1.1rem;
      }

      /* Responsive Design */
      @media (max-width: 768px) {
        body {
          padding: 1rem;
        }

        .serving-card {
          flex-direction: column;
          text-align: center;
        }

        .serving-info {
          text-align: center;
        }

        .serving-name {
          font-size: 1.8rem;
        }

        .serving-tricycle {
          font-size: 1.2rem;
        }

        .dispatch-btn {
          padding: 10px 24px;
          font-size: 0.9rem;
        }

        .queue-table {
          font-size: 0.85rem;
        }

        .driver-pic {
          width: 40px;
          height: 40px;
        }
      }
    </style>
  </head>
  <body>

  <div class="container">
    <!-- Now Serving Section -->
    <div class="now-serving-section">
      <h2 class="now-serving-title">Now Serving</h2>
      
      <?php if ($servingDriver): ?>
        <div class="serving-card">
          <img src="<?php 
            echo !empty($servingDriver['profile_pic']) && file_exists('../../' . $servingDriver['profile_pic']) 
                ? '../../' . $servingDriver['profile_pic'] 
                : '../../assets/img/default-profile.png'; 
          ?>" 
          alt="Profile" class="serving-profile">
          
          <div class="serving-info">
            <div class="serving-name">
              <?php echo htmlspecialchars($servingDriver['firstname'] . " " . $servingDriver['lastname']); ?>
            </div>
            <div class="serving-tricycle">
              <?php echo htmlspecialchars($servingDriver['tricycle_number'] ?? ''); ?>
            </div>
          </div>
          
          <button class="dispatch-btn" onclick="dispatchDriver(<?php echo $servingDriver['id']; ?>)">
            <i></i> Dispatch
          </button>
        </div>
      <?php else: ?>
        <div class="no-serving">
        </div>
      <?php endif; ?>
    </div>

    <!-- Queue Table Section -->
    <div class="queue-section">
      <table class="queue-table">
        <thead>
          <tr>
            <th>Profile</th>
            <th>Driver Name</th>
            <th>Tricycle No.</th>
            <th>In Queue</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody id="queue-body">
          <?php if ($queueResult && $queueResult->num_rows > 0): ?>
            <?php while ($row = $queueResult->fetch_assoc()): ?>
              <tr>
                <td>
                  <img src="<?php 
                    echo !empty($row['profile_pic']) && file_exists('../../' . $row['profile_pic']) 
                        ? '../../' . $row['profile_pic'] 
                        : '../../assets/img/default-profile.png'; 
                  ?>" 
                  alt="Profile" class="driver-pic">
                </td>
                <td><?php echo htmlspecialchars($row['firstname'] . " " . $row['lastname']); ?></td>
                <td><?php echo htmlspecialchars($row['tricycle_number'] ?? ''); ?></td>
                <td><?php echo date('h:i A', strtotime($row['queued_at'])); ?></td>
                <td><span class="status-badge status-waiting">Waiting</span></td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="5" class="no-records"></td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Dispatch Confirmation Modal -->
  <div id="dispatchModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <i class="" style="color: #10b981; margin-right: 8px;"></i>
        Confirm Dispatch
      </div>
      <div class="modal-body">
        Are you sure you want to dispatch this driver?
      </div>
      <div class="modal-buttons">
        <button class="modal-btn modal-btn-cancel" onclick="closeModal()">Cancel</button>
        <button class="modal-btn modal-btn-confirm" onclick="confirmDispatch()">Dispatch</button>
      </div>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="../../assets/js/LQ/LQ.js"></script>
  </body>
  </html>