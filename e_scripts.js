// Global sidebar toggle function
function toggleSidebar() {
    const sidebar = document.querySelector(".sidebar");
    const mainContent = document.querySelector(".main-content");

    if (sidebar && mainContent) {
        sidebar.classList.toggle("collapsed");
        mainContent.classList.toggle("expanded");

        // Store sidebar state in localStorage
        try {
            const isSidebarCollapsed = sidebar.classList.contains("collapsed");
            localStorage.setItem("sidebarCollapsed", isSidebarCollapsed);
        } catch (error) {
            console.error("Error accessing localStorage:", error);
        }
    }
}

// Initialize sidebar state from localStorage
document.addEventListener("DOMContentLoaded", function () {
    try {
        const isSidebarCollapsed = localStorage.getItem("sidebarCollapsed") === "true";
        const sidebar = document.querySelector(".sidebar");
        const mainContent = document.querySelector(".main-content");

        if (isSidebarCollapsed && sidebar && mainContent) {
            sidebar.classList.add("collapsed");
            mainContent.classList.add("expanded");
        }
    } catch (error) {
        console.error("Error accessing localStorage:", error);
    }

    // Add hover animation to sidebar menu items
    const sidebarMenuItems = document.querySelectorAll(".sidebar-menu li");
    if (sidebarMenuItems.length > 0) {
        sidebarMenuItems.forEach((item) => {
            item.addEventListener("mouseover", () => {
                item.classList.add("hovered");
            });
            item.addEventListener("mouseout", () => {
                item.classList.remove("hovered");
            });
        });
    }

    // Active menu highlighting
    const currentPage = window.location.pathname.split("/").pop();
    const sidebarLinks = document.querySelectorAll(".sidebar-menu li a");

    if (sidebarLinks.length > 0) {
        sidebarLinks.forEach((link) => {
            if (link.getAttribute("href") === currentPage) {
                const parent = link.parentElement;
                if (parent) {
                    parent.classList.add("active");
                }
            }
        });
    }
});

// Dashboard specific functions
function loadDashboardData() {
    // Fetch notifications
    if (document.getElementById("notifications")) {
        fetchNotifications();
    }
    
    // Initialize performance chart if exists
    if (document.getElementById("performanceChart")) {
        initializePerformanceChart();
    }
    
    // Initialize skills chart if exists
    if (document.getElementById("skillsChart")) {
        initializeSkillsChart();
    }
    
    // Initialize training progress if exists
    if (document.getElementById("trainingProgress")) {
        fetchTrainingProgress();
    }
}

// Fetch notifications with error handling
function fetchNotifications() {
    fetch("ajax_notifications.php")
        .then(response => {
            if (!response.ok) {
                throw new Error("Network response was not ok");
            }
            return response.text();
        })
        .then(data => {
            document.getElementById("notifications").innerHTML = data;
        })
        .catch(error => {
            console.error("Error fetching notifications:", error);
            document.getElementById("notifications").innerHTML = 
                "<li>Unable to load notifications. Please try again later.</li>";
        });
}

// Initialize performance chart


// Fetch training progress
function fetchTrainingProgress() {
    fetch("ajax_training_progress.php")
        .then(response => {
            if (!response.ok) {
                throw new Error("Network response was not ok");
            }
            return response.text();
        })
        .then(data => {
            document.getElementById("trainingProgress").innerHTML = data;
        })
        .catch(error => {
            console.error("Error fetching training progress:", error);
            document.getElementById("trainingProgress").innerHTML = 
                "<li>Unable to load training progress. Please try again later.</li>";
        });
}

// Form validation functions
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return true;
    
    const inputs = form.querySelectorAll("input[required], select[required], textarea[required]");
    let isValid = true;
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.classList.add("error");
            isValid = false;
        } else {
            input.classList.remove("error");
        }
    });
    
    return isValid;
}

// Ajax form submission
function submitFormAjax(formId, successCallback) {
    const form = document.getElementById(formId);
    if (!form) return;
    
    form.addEventListener("submit", function(e) {
        e.preventDefault();
        
        if (!validateForm(formId)) {
            showNotification("Please fill all required fields", "error");
            return;
        }
        
        const formData = new FormData(form);
        
        fetch(form.action, {
            method: "POST",
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification(data.message || "Success!", "success");
                if (typeof successCallback === "function") {
                    successCallback(data);
                }
            } else {
                showNotification(data.message || "An error occurred", "error");
            }
        })
        .catch(error => {
            console.error("Error submitting form:", error);
            showNotification("Unable to submit form. Please try again.", "error");
        });
    });
}

// Show notification
function showNotification(message, type = "info") {
    // Create notification element if it doesn't exist
    let notificationContainer = document.getElementById("notification-container");
    
    if (!notificationContainer) {
        notificationContainer = document.createElement("div");
        notificationContainer.id = "notification-container";
        notificationContainer.style.position = "fixed";
        notificationContainer.style.top = "20px";
        notificationContainer.style.right = "20px";
        notificationContainer.style.zIndex = "9999";
        document.body.appendChild(notificationContainer);
    }
    
    const notification = document.createElement("div");
    notification.className = `notification ${type}`;
    notification.innerHTML = message;
    notification.style.padding = "15px 20px";
    notification.style.marginBottom = "10px";
    notification.style.borderRadius = "4px";
    notification.style.boxShadow = "0 4px 8px rgba(0,0,0,0.1)";
    notification.style.fontSize = "14px";
    notification.style.opacity = "0";
    notification.style.transition = "opacity 0.3s ease";
    
    // Set colors based on type
    switch (type) {
        case "success":
            notification.style.backgroundColor = "#d4edda";
            notification.style.color = "#155724";
            notification.style.borderLeft = "4px solid #28a745";
            break;
        case "error":
            notification.style.backgroundColor = "#f8d7da";
            notification.style.color = "#721c24";
            notification.style.borderLeft = "4px solid #dc3545";
            break;
        case "warning":
            notification.style.backgroundColor = "#fff3cd";
            notification.style.color = "#856404";
            notification.style.borderLeft = "4px solid #ffc107";
            break;
        default:
            notification.style.backgroundColor = "#d1ecf1";
            notification.style.color = "#0c5460";
            notification.style.borderLeft = "4px solid #17a2b8";
    }
    
    notificationContainer.appendChild(notification);
    
    // Fade in
    setTimeout(() => {
        notification.style.opacity = "1";
    }, 10);
    
    // Remove after 5 seconds
    setTimeout(() => {
        notification.style.opacity = "0";
        setTimeout(() => {
            notificationContainer.removeChild(notification);
        }, 300);
    }, 5000);
}

// Initialize when DOM is loaded
document.addEventListener("DOMContentLoaded", function() {
    loadDashboardData();
});
