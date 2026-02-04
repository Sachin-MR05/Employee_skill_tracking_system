function fetchNotifications() {
    fetch('fetch_notifications.php')
        .then(response => response.json())
        .then(data => {
            let count = data.length;
            document.getElementById("notification-bell").innerText = count;
        });
}

setInterval(fetchNotifications, 5000); // Fetch every 5 seconds

document.addEventListener("DOMContentLoaded", function() {
    document.querySelectorAll(".mark-read").forEach(button => {
        button.addEventListener("click", function() {
            let notifId = this.getAttribute("data-id");
            fetch("mark_notification.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: "id=" + notifId
            }).then(() => location.reload());
        });
    });
});
