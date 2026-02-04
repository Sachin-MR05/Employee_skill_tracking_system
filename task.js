function fetchTasks() {
    fetch('fetch_tasks.php')
        .then(response => response.json())
        .then(data => {
            let table = document.getElementById('task-table');
            let rows = table.getElementsByTagName('tr');
            
            for (let i = 1; i < rows.length; i++) {
                let taskId = rows[i].getAttribute('data-id');
                if (data[taskId]) {
                    rows[i].querySelector('.status').innerText = data[taskId];
                }
            }
        });
}

setInterval(fetchTasks, 5000); // Refresh every 5 seconds
