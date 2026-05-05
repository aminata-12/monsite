// PIIP Score JavaScript
jQuery(document).ready(function($) {
    $('.score-gauge').each(function() {
        var $gauge = $(this);
        var score = $gauge.data('score');
        var canvas = $gauge.find('canvas')[0];
        if (!canvas) return;

        var ctx = canvas.getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                datasets: [{
                    data: [score, 100 - score],
                    backgroundColor: ['#4CAF50', '#E0E0E0'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: false,
                cutout: '70%',
                plugins: {
                    legend: { display: false },
                    tooltip: { enabled: false }
                }
            }
        });
    });

    // History chart if exists
    var historyCanvas = document.getElementById('historyChart');
    if (historyCanvas) {
        var history = piipScoreData ? piipScoreData.history : [];
        if (history.length > 0) {
            var labels = history.map(function(item) { return new Date(item.date * 1000).toLocaleDateString(); });
            var scores = history.map(function(item) { return item.score; });
            var ctx = historyCanvas.getContext('2d');
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Score d\'Employabilité',
                        data: scores,
                        borderColor: '#2196F3',
                        backgroundColor: 'rgba(33, 150, 243, 0.1)',
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: { beginAtZero: true, max: 100 }
                    }
                }
            });
        }
    }
});