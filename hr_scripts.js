/**
 * HR Management System Common JavaScript Functions
 * Provides functionality for the sidebar, charts, and interactive elements
 */

// Toggle sidebar function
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

// Initialize sidebar state from localStorage and set up event listeners
document.addEventListener("DOMContentLoaded", function() {
    initializeSidebar();
    setupMenuHighlighting();
    setupCardAnimations();
});

// Initialize sidebar state
function initializeSidebar() {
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
}

// Set up active menu highlighting
function setupMenuHighlighting() {
    const currentPage = window.location.pathname.split("/").pop();
    const sidebarLinks = document.querySelectorAll(".sidebar-menu li a");

    if (sidebarLinks.length > 0) {
        sidebarLinks.forEach((link) => {
            const href = link.getAttribute("href");
            // Check if the href matches current page or if current page is empty and href is index/dashboard
            if (href === currentPage || 
                (currentPage === "" && (href === "index.php" || href === "hr_dashboard.php"))) {
                const parent = link.parentElement;
                if (parent) {
                    parent.classList.add("active");
                }
            }
        });
    }
}

// Set up card hover animations
function setupCardAnimations() {
    const cards = document.querySelectorAll(".card");
    if (cards.length > 0) {
        cards.forEach((card) => {
            card.addEventListener("mouseover", () => {
                card.style.transform = "translateY(-5px)";
                card.style.boxShadow = "0 6px 12px rgba(0, 0, 0, 0.1)";
            });
            
            card.addEventListener("mouseout", () => {
                card.style.transform = "translateY(0)";
                card.style.boxShadow = "0 4px 8px rgba(0, 0, 0, 0.05)";
            });
        });
    }
}

// Create and update charts with real data
function createChart(elementId, type, labels, data, colors, label = "") {
    const ctx = document.getElementById(elementId).getContext('2d');
    
    // Default options based on chart type
    let options = {
        responsive: true,
        maintainAspectRatio: false
    };
    
    // Different dataset structures based on chart type
    let datasets = [];
    
    if (type === 'pie' || type === 'doughnut') {
        datasets = [{
            data: data,
            backgroundColor: colors,
            borderWidth: 1
        }];
        
        options = {
            ...options,
            plugins: {
                legend: {
                    position: 'right'
                }
            }
        };
    } else {
        datasets = [{
            label: label,
            data: data,
            backgroundColor: type === 'line' ? 'rgba(54, 162, 235, 0.2)' : colors,
            borderColor: type === 'line' ? 'rgba(54, 162, 235, 1)' : colors,
            borderWidth: 1,
            fill: type === 'line'
        }];
    }
    
    return new Chart(ctx, {
        type: type,
        data: {
            labels: labels,
            datasets: datasets
        },
        options: options
    });
}

// Format date helper function
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

// Searchable table function
function initializeSearchTable(tableId, searchInputId) {
    const searchInput = document.getElementById(searchInputId);
    const table = document.getElementById(tableId);
    
    if (searchInput && table) {
        searchInput.addEventListener("keyup", function() {
            const searchTerm = searchInput.value.toLowerCase();
            const rows = table.querySelectorAll("tbody tr");
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? "" : "none";
            });
        });
    }
}

// Export table to CSV
function exportTableToCSV(tableId, filename = 'export.csv') {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    for (let i = 0; i < rows.length; i++) {
        const row = [], cols = rows[i].querySelectorAll('td, th');
        
        for (let j = 0; j < cols.length; j++) {
            // Replace any commas in the cell text to avoid CSV format issues
            let text = cols[j].innerText.replace(/,/g, ' ');
            // Wrap in quotes to handle spaces and special chars
            row.push('"' + text + '"');
        }
        
        csv.push(row.join(','));        
    }
    
    // Download CSV file
    downloadCSV(csv.join('\n'), filename);
}

function downloadCSV(csv, filename) {
    const csvFile = new Blob([csv], {type: "text/csv"});
    const downloadLink = document.createElement("a");
    
    downloadLink.download = filename;
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = "none";
    
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}