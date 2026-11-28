/* assets/js/admin.js */

document.addEventListener("DOMContentLoaded", function () {
    // 1. Initialize Charts (if elements exist)
    const analyticsChartCanvas = document.getElementById("analyticsChart");
    const feedbackChartCanvas = document.getElementById("feedbackChart");

    if (analyticsChartCanvas) {
        // Query Categories / Popular queries chart
        const ctx = analyticsChartCanvas.getContext("2d");
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Academics', 'Finance', 'Facilities', 'Departments', 'Services', 'Others'],
                datasets: [{
                    label: 'Queries Checked',
                    data: [154, 89, 112, 67, 48, 24],
                    backgroundColor: [
                        '#0F766E', // Deep Teal
                        '#14B8A6', // Turquoise
                        '#F59E0B', // Golden Orange
                        '#3B82F6', // Blue
                        '#10B981', // Emerald
                        '#64748B'  // Slate
                    ],
                    borderRadius: 6,
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(226, 232, 240, 0.5)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }

    if (feedbackChartCanvas) {
        // Helpful vs Not Helpful response chart
        const ctx = feedbackChartCanvas.getContext("2d");
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Helpful (Thumbs Up)', 'Needs Improvement (Thumbs Down)'],
                datasets: [{
                    data: [82, 18],
                    backgroundColor: [
                        '#14B8A6', // Turquoise
                        '#EF4444'  // Red
                    ],
                    hoverOffset: 4,
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            font: {
                                family: 'Inter'
                            }
                        }
                    }
                }
            }
        });
    }

    // 2. Table Real-Time Search Filter
    const searchInput = document.getElementById("admin-search-input");
    const filterTable = document.getElementById("admin-filterable-table");
    
    if (searchInput && filterTable) {
        searchInput.addEventListener("keyup", function () {
            const value = this.value.toLowerCase().trim();
            const rows = filterTable.querySelectorAll("tbody tr");
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.indexOf(value) > -1) {
                    row.style.display = "";
                } else {
                    row.style.display = "none";
                }
            });
        });
    }
});

/**
 * Confirm delete helper
 */
function confirmAction(message = "Are you sure you want to delete this item?") {
    return confirm(message);
}
