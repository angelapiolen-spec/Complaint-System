<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login_create_forgot_Account/login.php');
    exit;
}

// Get user's name from session
$user_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'User';
?>

<link rel="stylesheet" href="styles/about_us.css">

    <div class="main-content">
        <h1 class="greeting">About Us</h1>
        <p class="subtitle">Learn more about Complaint Desk and how we can help you</p>
       
        <div class="content-card">
            <h2 class="section-title">About Complaint Desk</h2>
            
            <div class="content-block">
                <p>Complaint Desk is a robust Complaint Management System designed to streamline the process of submitting, tracking, and resolving complaints. Our mission is to provide an efficient and transparent platform for users to voice their concerns and for administrators to manage these concerns effectively.</p>
            </div>

            <div class="content-block">
                <p>Whether it's a maintenance issue, a neighbor dispute, or a general suggestion, Complaint Desk ensures that every complaint is logged, categorized, and assigned to the appropriate department for resolution. Users can track the status of their complaints in real-time, from "Pending" to "In Progress" and finally "Resolved."</p>
            </div>

            <div class="content-block">
                <p>This system was developed through the collaborative efforts of Arce, Corish Anne, Cañares, Liberty Keith, Piolen, Angela, and Raquedan Angela. The frontend development was handled by Cañares, Liberty Keith, and Raquedan Angela, focusing on the user interface and overall user experience. The backend development and database management were handled by Arce, Corish Anne, and Piolen, Angela, ensuring reliable system functionality, secure data processing, and efficient data storage.</p>
            </div>

            <div class="content-block">
                <p>Our goal is to foster a responsive and responsible environment where concerns are addressed promptly, leading to improved satisfaction and better community relations.</p>
            </div>
        </div> <!-- Close content-card here -->

        <!-- Contact card is now separate -->
        <div class="contact-card">
            <h3 class="contact-title">Contact Us</h3>
            <div class="contact-info">
                <div class="contact-item">
                    <span class="contact-icon">📧</span>
                    <span>Email: support@complaintdesk.com</span>
                </div>
                <div class="contact-item">
                    <span class="contact-icon">📞</span>
                    <span>Phone Number: 0900340090</span>
                </div>
                <div class="contact-item">
                    <span class="contact-icon">📍</span>
                    <span>Location: Philippines</span>
                </div>
            </div>
        </div>
    </div>
</div>