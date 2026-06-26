/**
 * ملف JavaScript للرسوم البيانية في لوحة التحكم
 * Dashboard Charts JavaScript
 */

// إعداد Chart.js للعربية
Chart.defaults.font.family = 'Noto Sans Arabic, sans-serif';
Chart.defaults.font.size = 12;

// متغيرات عامة للرسوم البيانية
let regionsChart, activitiesChart, statusChart, trendsChart;

/**
 * تهيئة جميع الرسوم البيانية
 */
function initializeCharts() {
    // تحميل البيانات من API
    loadDashboardData();
}

/**
 * تحميل بيانات لوحة التحكم من API
 */
async function loadDashboardData() {
    try {
        showLoadingSpinner();
        
        const response = await fetch('api/dashboard_data.php');
        const result = await response.json();
        
        if (result.success) {
            const data = result.data;
            
            // إنشاء الرسوم البيانية
            createRegionsChart(data.regions);
            createActivitiesChart(data.activities);
            createStatusChart(data.status);
            createTrendsChart(data.trends);
            
            hideLoadingSpinner();
        } else {
            console.error('خطأ في تحميل البيانات:', result.message);
            showError('فشل في تحميل بيانات الرسوم البيانية');
        }
    } catch (error) {
        console.error('خطأ في الشبكة:', error);
        showError('خطأ في الاتصال بالخادم');
        hideLoadingSpinner();
    }
}

/**
 * إنشاء رسم بياني للمناطق
 */
function createRegionsChart(regionsData) {
    const ctx = document.getElementById('regionsChart');
    if (!ctx) return;
    
    // تدمير الرسم البياني السابق إذا كان موجوداً
    if (regionsChart) {
        regionsChart.destroy();
    }
    
    const labels = regionsData.map(item => item.name);
    const data = regionsData.map(item => parseInt(item.count) || 0);
    
    regionsChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'عدد البلاغات',
                data: data,
                backgroundColor: 'rgba(54, 162, 235, 0.8)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1,
                borderRadius: 4,
                borderSkipped: false,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleColor: 'white',
                    bodyColor: 'white',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1,
                    cornerRadius: 6,
                    displayColors: false,
                    callbacks: {
                        title: function(context) {
                            return context[0].label;
                        },
                        label: function(context) {
                            return `عدد البلاغات: ${context.parsed.y}`;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1,
                        color: '#666'
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.1)'
                    }
                },
                x: {
                    ticks: {
                        color: '#666',
                        maxRotation: 45
                    },
                    grid: {
                        display: false
                    }
                }
            },
            animation: {
                duration: 1000,
                easing: 'easeInOutQuart'
            }
        }
    });
}

/**
 * إنشاء رسم بياني للأنشطة
 */
function createActivitiesChart(activitiesData) {
    const ctx = document.getElementById('activitiesChart');
    if (!ctx) return;
    
    // تدمير الرسم البياني السابق إذا كان موجوداً
    if (activitiesChart) {
        activitiesChart.destroy();
    }
    
    const labels = activitiesData.map(item => item.name);
    const data = activitiesData.map(item => parseInt(item.count) || 0);
    
    activitiesChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'عدد البلاغات',
                data: data,
                backgroundColor: 'rgba(255, 99, 132, 0.8)',
                borderColor: 'rgba(255, 99, 132, 1)',
                borderWidth: 1,
                borderRadius: 4,
                borderSkipped: false,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y', // رسم بياني أفقي
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleColor: 'white',
                    bodyColor: 'white',
                    borderColor: 'rgba(255, 99, 132, 1)',
                    borderWidth: 1,
                    cornerRadius: 6,
                    displayColors: false,
                    callbacks: {
                        title: function(context) {
                            return context[0].label;
                        },
                        label: function(context) {
                            return `عدد البلاغات: ${context.parsed.x}`;
                        }
                    }
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1,
                        color: '#666'
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.1)'
                    }
                },
                y: {
                    ticks: {
                        color: '#666'
                    },
                    grid: {
                        display: false
                    }
                }
            },
            animation: {
                duration: 1000,
                easing: 'easeInOutQuart'
            }
        }
    });
}

/**
 * إنشاء رسم بياني دائري للحالات
 */
function createStatusChart(statusData) {
    const ctx = document.getElementById('statusChart');
    if (!ctx) return;
    
    // تدمير الرسم البياني السابق إذا كان موجوداً
    if (statusChart) {
        statusChart.destroy();
    }
    
    const labels = statusData.map(item => item.status);
    const data = statusData.map(item => parseInt(item.count) || 0);
    
    // ألوان مخصصة لكل حالة
    const backgroundColors = [
        'rgba(13, 110, 253, 0.8)',   // أزرق للجديد
        'rgba(255, 193, 7, 0.8)',    // أصفر لقيد المعالجة
        'rgba(25, 135, 84, 0.8)',    // أخضر للمحلول
        'rgba(108, 117, 125, 0.8)'   // رمادي للمغلق
    ];
    
    const borderColors = [
        'rgba(13, 110, 253, 1)',
        'rgba(255, 193, 7, 1)',
        'rgba(25, 135, 84, 1)',
        'rgba(108, 117, 125, 1)'
    ];
    
    statusChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: backgroundColors.slice(0, data.length),
                borderColor: borderColors.slice(0, data.length),
                borderWidth: 2,
                hoverBorderWidth: 3,
                hoverOffset: 4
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
                        usePointStyle: true,
                        color: '#666'
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleColor: 'white',
                    bodyColor: 'white',
                    borderWidth: 1,
                    cornerRadius: 6,
                    displayColors: true,
                    callbacks: {
                        label: function(context) {
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = ((context.parsed * 100) / total).toFixed(1);
                            return `${context.label}: ${context.parsed} (${percentage}%)`;
                        }
                    }
                }
            },
            animation: {
                animateRotate: true,
                duration: 1000
            }
        }
    });
}

/**
 * إنشاء رسم بياني خطي للاتجاهات
 */
function createTrendsChart(trendsData) {
    const ctx = document.getElementById('weeklyChart');
    if (!ctx) return;
    
    // تدمير الرسم البياني السابق إذا كان موجوداً
    if (trendsChart) {
        trendsChart.destroy();
    }
    
    const labels = trendsData.map(item => {
        const date = new Date(item.date);
        return date.toLocaleDateString('ar-SA', { 
            month: 'short', 
            day: 'numeric' 
        });
    });
    const data = trendsData.map(item => parseInt(item.count) || 0);
    
    trendsChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'عدد البلاغات',
                data: data,
                borderColor: 'rgba(75, 192, 192, 1)',
                backgroundColor: 'rgba(75, 192, 192, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: 'rgba(75, 192, 192, 1)',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleColor: 'white',
                    bodyColor: 'white',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 1,
                    cornerRadius: 6,
                    displayColors: false,
                    callbacks: {
                        title: function(context) {
                            return `التاريخ: ${context[0].label}`;
                        },
                        label: function(context) {
                            return `عدد البلاغات: ${context.parsed.y}`;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1,
                        color: '#666'
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.1)'
                    }
                },
                x: {
                    ticks: {
                        color: '#666'
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.1)'
                    }
                }
            },
            animation: {
                duration: 1000,
                easing: 'easeInOutQuart'
            }
        }
    });
}

/**
 * عرض مؤشر التحميل
 */
function showLoadingSpinner() {
    const charts = ['regionsChart', 'activitiesChart', 'statusChart', 'weeklyChart'];
    
    charts.forEach(chartId => {
        const canvas = document.getElementById(chartId);
        if (canvas) {
            const container = canvas.parentElement;
            container.style.position = 'relative';
            
            const spinner = document.createElement('div');
            spinner.className = 'chart-loading';
            spinner.innerHTML = `
                <div class="d-flex justify-content-center align-items-center h-100">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">جاري التحميل...</span>
                    </div>
                </div>
            `;
            spinner.style.cssText = `
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(255, 255, 255, 0.8);
                z-index: 1000;
                display: flex;
                align-items: center;
                justify-content: center;
            `;
            
            container.appendChild(spinner);
        }
    });
}

/**
 * إخفاء مؤشر التحميل
 */
function hideLoadingSpinner() {
    const spinners = document.querySelectorAll('.chart-loading');
    spinners.forEach(spinner => {
        spinner.remove();
    });
}

/**
 * عرض رسالة خطأ
 */
function showError(message) {
    const charts = ['regionsChart', 'activitiesChart', 'statusChart', 'weeklyChart'];
    
    charts.forEach(chartId => {
        const canvas = document.getElementById(chartId);
        if (canvas) {
            const container = canvas.parentElement;
            container.innerHTML = `
                <div class="d-flex justify-content-center align-items-center h-100 text-muted">
                    <div class="text-center">
                        <i class="bi bi-exclamation-triangle fs-1 mb-3"></i>
                        <p>${message}</p>
                        <button class="btn btn-outline-primary btn-sm" onclick="loadDashboardData()">
                            <i class="bi bi-arrow-clockwise me-1"></i>إعادة المحاولة
                        </button>
                    </div>
                </div>
            `;
        }
    });
}

/**
 * تحديث الرسوم البيانية
 */
function refreshCharts() {
    loadDashboardData();
}

/**
 * تصدير الرسم البياني كصورة
 */
function exportChart(chartId, filename) {
    const canvas = document.getElementById(chartId);
    if (canvas) {
        const url = canvas.toDataURL('image/png');
        const link = document.createElement('a');
        link.download = filename || 'chart.png';
        link.href = url;
        link.click();
    }
}

// تهيئة الرسوم البيانية عند تحميل الصفحة
document.addEventListener('DOMContentLoaded', function() {
    initializeCharts();
    
    // تحديث الرسوم البيانية كل 5 دقائق
    setInterval(refreshCharts, 300000);
});

// إضافة أحداث لأزرار التحديث إذا كانت موجودة
document.addEventListener('DOMContentLoaded', function() {
    const refreshButtons = document.querySelectorAll('[data-action="refresh-charts"]');
    refreshButtons.forEach(button => {
        button.addEventListener('click', refreshCharts);
    });
});

