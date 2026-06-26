/**
 * ملف JavaScript الرئيسي للوحة التحكم
 * Main Dashboard JavaScript
 */

// إعدادات عامة
const CONFIG = {
    refreshInterval: 30000, // 30 ثانية
    animationDuration: 300,
    chartColors: {
        primary: '#667eea',
        secondary: '#764ba2',
        success: '#198754',
        warning: '#fd7e14',
        danger: '#dc3545',
        info: '#0dcaf0'
    }
};

// فئة إدارة لوحة التحكم
class Dashboard {
    constructor() {
        this.charts = {};
        this.refreshTimer = null;
        this.init();
    }

    // تهيئة لوحة التحكم
    init() {
        this.setupEventListeners();
        this.initializeCharts();
        this.startAutoRefresh();
        this.setupNotifications();
        this.initializeTooltips();
    }

    // إعداد مستمعي الأحداث
    setupEventListeners() {
        // تحديث البيانات عند النقر
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-refresh]')) {
                e.preventDefault();
                this.refreshData();
            }
        });

        // تصدير البيانات
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-export]')) {
                e.preventDefault();
                const format = e.target.dataset.export;
                this.exportData(format);
            }
        });

        // تصفية البيانات
        document.addEventListener('change', (e) => {
            if (e.target.matches('[data-filter]')) {
                this.filterData(e.target.dataset.filter, e.target.value);
            }
        });

        // البحث المباشر
        const searchInput = document.querySelector('#quickSearch');
        if (searchInput) {
            let searchTimeout;
            searchInput.addEventListener('input', (e) => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    this.quickSearch(e.target.value);
                }, 500);
            });
        }
    }

    // تهيئة الرسوم البيانية
    initializeCharts() {
        // إعداد Chart.js للعربية
        Chart.defaults.font.family = 'Noto Sans Arabic';
        Chart.defaults.plugins.legend.rtl = true;
        Chart.defaults.plugins.tooltip.rtl = true;

        // تهيئة الرسوم البيانية الموجودة
        this.initRegionsChart();
        this.initActivitiesChart();
        this.initStatusChart();
        this.initTrendsChart();
    }

    // رسم بياني للمناطق
    initRegionsChart() {
        const ctx = document.getElementById('regionsChart');
        if (!ctx) return;

        this.charts.regions = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: [],
                datasets: [{
                    label: 'عدد البلاغات',
                    data: [],
                    backgroundColor: this.generateGradient(ctx, CONFIG.chartColors.primary),
                    borderColor: CONFIG.chartColors.primary,
                    borderWidth: 2,
                    borderRadius: 8,
                    borderSkipped: false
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
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: CONFIG.chartColors.primary,
                        borderWidth: 1,
                        cornerRadius: 8
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.1)'
                        },
                        ticks: {
                            font: {
                                family: 'Noto Sans Arabic'
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            font: {
                                family: 'Noto Sans Arabic'
                            }
                        }
                    }
                },
                animation: {
                    duration: CONFIG.animationDuration * 2,
                    easing: 'easeInOutQuart'
                }
            }
        });
    }

    // رسم بياني للأنشطة
    initActivitiesChart() {
        const ctx = document.getElementById('activitiesChart');
        if (!ctx) return;

        this.charts.activities = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: [],
                datasets: [{
                    label: 'عدد البلاغات',
                    data: [],
                    backgroundColor: this.generateGradient(ctx, CONFIG.chartColors.secondary),
                    borderColor: CONFIG.chartColors.secondary,
                    borderWidth: 2,
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.1)'
                        }
                    },
                    y: {
                        grid: {
                            display: false
                        }
                    }
                },
                animation: {
                    duration: CONFIG.animationDuration * 2,
                    easing: 'easeInOutQuart'
                }
            }
        });
    }

    // رسم بياني دائري للحالات
    initStatusChart() {
        const ctx = document.getElementById('statusChart');
        if (!ctx) return;

        this.charts.status = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: [],
                datasets: [{
                    data: [],
                    backgroundColor: [
                        CONFIG.chartColors.primary,
                        CONFIG.chartColors.warning,
                        CONFIG.chartColors.success,
                        CONFIG.chartColors.info
                    ],
                    borderWidth: 3,
                    borderColor: '#fff',
                    hoverBorderWidth: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '60%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true,
                            font: {
                                family: 'Noto Sans Arabic',
                                size: 12
                            }
                        }
                    }
                },
                animation: {
                    animateRotate: true,
                    duration: CONFIG.animationDuration * 3
                }
            }
        });
    }

    // رسم بياني للاتجاهات
    initTrendsChart() {
        const ctx = document.getElementById('trendsChart');
        if (!ctx) return;

        this.charts.trends = new Chart(ctx, {
            type: 'line',
            data: {
                labels: [],
                datasets: [{
                    label: 'عدد البلاغات',
                    data: [],
                    borderColor: CONFIG.chartColors.primary,
                    backgroundColor: this.generateGradient(ctx, CONFIG.chartColors.primary, 0.1),
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: CONFIG.chartColors.primary,
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 6,
                    pointHoverRadius: 8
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
                            color: 'rgba(0, 0, 0, 0.1)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                },
                animation: {
                    duration: CONFIG.animationDuration * 2,
                    easing: 'easeInOutQuart'
                }
            }
        });
    }

    // إنشاء تدرج لوني
    generateGradient(ctx, color, opacity = 0.8) {
        const gradient = ctx.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, color + Math.floor(opacity * 255).toString(16));
        gradient.addColorStop(1, color + '00');
        return gradient;
    }

    // تحديث البيانات
    async refreshData() {
        try {
            this.showLoading();
            
            const response = await fetch('api/dashboard_data.php');
            const data = await response.json();
            
            if (data.success) {
                this.updateCharts(data.data);
                this.updateStats(data.data.stats);
                this.showNotification('تم تحديث البيانات بنجاح', 'success');
            } else {
                throw new Error(data.message);
            }
        } catch (error) {
            console.error('خطأ في تحديث البيانات:', error);
            this.showNotification('فشل في تحديث البيانات', 'error');
        } finally {
            this.hideLoading();
        }
    }

    // تحديث الرسوم البيانية
    updateCharts(data) {
        // تحديث رسم المناطق
        if (this.charts.regions && data.regions) {
            this.charts.regions.data.labels = data.regions.map(item => item.name);
            this.charts.regions.data.datasets[0].data = data.regions.map(item => item.count);
            this.charts.regions.update('active');
        }

        // تحديث رسم الأنشطة
        if (this.charts.activities && data.activities) {
            this.charts.activities.data.labels = data.activities.map(item => item.name);
            this.charts.activities.data.datasets[0].data = data.activities.map(item => item.count);
            this.charts.activities.update('active');
        }

        // تحديث رسم الحالات
        if (this.charts.status && data.status) {
            this.charts.status.data.labels = data.status.map(item => item.status);
            this.charts.status.data.datasets[0].data = data.status.map(item => item.count);
            this.charts.status.update('active');
        }

        // تحديث رسم الاتجاهات
        if (this.charts.trends && data.trends) {
            this.charts.trends.data.labels = data.trends.map(item => item.date);
            this.charts.trends.data.datasets[0].data = data.trends.map(item => item.count);
            this.charts.trends.update('active');
        }
    }

    // تحديث الإحصائيات
    updateStats(stats) {
        const statsElements = {
            'total-complaints': stats.total_complaints,
            'new-complaints': stats.new_complaints,
            'in-progress-complaints': stats.in_progress_complaints,
            'resolved-complaints': stats.resolved_complaints
        };

        Object.entries(statsElements).forEach(([id, value]) => {
            const element = document.getElementById(id);
            if (element) {
                this.animateNumber(element, parseInt(value) || 0);
            }
        });
    }

    // تحريك الأرقام
    animateNumber(element, targetValue) {
        const startValue = parseInt(element.textContent) || 0;
        const duration = CONFIG.animationDuration;
        const startTime = performance.now();

        const animate = (currentTime) => {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);
            
            const currentValue = Math.floor(startValue + (targetValue - startValue) * progress);
            element.textContent = currentValue.toLocaleString('ar-SA');

            if (progress < 1) {
                requestAnimationFrame(animate);
            }
        };

        requestAnimationFrame(animate);
    }

    // بدء التحديث التلقائي
    startAutoRefresh() {
        this.refreshTimer = setInterval(() => {
            this.refreshData();
        }, CONFIG.refreshInterval);
    }

    // إيقاف التحديث التلقائي
    stopAutoRefresh() {
        if (this.refreshTimer) {
            clearInterval(this.refreshTimer);
            this.refreshTimer = null;
        }
    }

    // إعداد التنبيهات
    setupNotifications() {
        // إنشاء حاوية التنبيهات إذا لم تكن موجودة
        if (!document.getElementById('notifications-container')) {
            const container = document.createElement('div');
            container.id = 'notifications-container';
            container.className = 'position-fixed top-0 end-0 p-3';
            container.style.zIndex = '9999';
            document.body.appendChild(container);
        }
    }

    // عرض تنبيه
    showNotification(message, type = 'info', duration = 5000) {
        const container = document.getElementById('notifications-container');
        const notification = document.createElement('div');
        
        const typeClasses = {
            success: 'alert-success',
            error: 'alert-danger',
            warning: 'alert-warning',
            info: 'alert-info'
        };

        notification.className = `alert ${typeClasses[type]} alert-dismissible fade show`;
        notification.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;

        container.appendChild(notification);

        // إزالة التنبيه تلقائياً
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, duration);
    }

    // عرض حالة التحميل
    showLoading() {
        const loadingElements = document.querySelectorAll('[data-loading]');
        loadingElements.forEach(element => {
            element.classList.add('loading');
        });
    }

    // إخفاء حالة التحميل
    hideLoading() {
        const loadingElements = document.querySelectorAll('[data-loading]');
        loadingElements.forEach(element => {
            element.classList.remove('loading');
        });
    }

    // تهيئة التلميحات
    initializeTooltips() {
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }

    // البحث السريع
    async quickSearch(query) {
        if (query.length < 2) return;

        try {
            const response = await fetch(`api/quick_search.php?q=${encodeURIComponent(query)}`);
            const data = await response.json();
            
            if (data.success) {
                this.displaySearchResults(data.results);
            }
        } catch (error) {
            console.error('خطأ في البحث:', error);
        }
    }

    // عرض نتائج البحث
    displaySearchResults(results) {
        const resultsContainer = document.getElementById('search-results');
        if (!resultsContainer) return;

        if (results.length === 0) {
            resultsContainer.innerHTML = '<p class="text-muted">لا توجد نتائج</p>';
            return;
        }

        const html = results.map(result => `
            <div class="search-result-item">
                <a href="view_complaint.php?id=${result.id}" class="text-decoration-none">
                    <h6>${result.title}</h6>
                    <small class="text-muted">${result.region_name} - ${result.activity_name}</small>
                </a>
            </div>
        `).join('');

        resultsContainer.innerHTML = html;
    }

    // تصدير البيانات
    exportData(format) {
        const params = new URLSearchParams(window.location.search);
        params.set('export', format);
        
        const url = `export_dashboard.php?${params.toString()}`;
        window.open(url, '_blank');
    }

    // تصفية البيانات
    filterData(filterType, value) {
        // تطبيق المرشح وتحديث الرسوم البيانية
        console.log(`تطبيق مرشح ${filterType} بالقيمة ${value}`);
        this.refreshData();
    }

    // تنظيف الموارد
    destroy() {
        this.stopAutoRefresh();
        
        Object.values(this.charts).forEach(chart => {
            if (chart && typeof chart.destroy === 'function') {
                chart.destroy();
            }
        });
        
        this.charts = {};
    }
}

// تهيئة لوحة التحكم عند تحميل الصفحة
document.addEventListener('DOMContentLoaded', function() {
    window.dashboard = new Dashboard();
    
    // إضافة مستمع لتنظيف الموارد عند مغادرة الصفحة
    window.addEventListener('beforeunload', function() {
        if (window.dashboard) {
            window.dashboard.destroy();
        }
    });
});

// وظائف مساعدة عامة
const Utils = {
    // تنسيق الأرقام
    formatNumber: (number) => {
        return new Intl.NumberFormat('ar-SA').format(number);
    },

    // تنسيق التاريخ
    formatDate: (date) => {
        return new Intl.DateTimeFormat('ar-SA', {
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        }).format(new Date(date));
    },

    // تحويل البيانات إلى CSV
    exportToCSV: (data, filename) => {
        const csv = data.map(row => Object.values(row).join(',')).join('\n');
        const blob = new Blob([csv], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        a.click();
        
        window.URL.revokeObjectURL(url);
    },

    // نسخ النص إلى الحافظة
    copyToClipboard: async (text) => {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch (error) {
            console.error('فشل في النسخ:', error);
            return false;
        }
    }
};

// تصدير للاستخدام العام
window.Utils = Utils;

