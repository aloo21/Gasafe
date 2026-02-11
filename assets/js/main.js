document.addEventListener('DOMContentLoaded', function() {
    // Fetch devices data
    fetchDevices();
    
    // Set up interval for refreshing data
    setInterval(fetchDevices, 30000); // Refresh every 30 seconds
    
    // Initialize gas chart
    initializeGasChart();
    
    // Set up interval for refreshing chart
    setInterval(updateGasChart, 60000); // Refresh every minute
    
    // Set up chatbot icon click
    document.querySelector(".chatbot-icon").addEventListener("click", function() {
        // In a real implementation, this would open a chatbot interface
        alert("سيتم تفعيل المساعد الذكي قريباً");
    });

    // Enable sound button click
    const enableSoundBtn = document.getElementById("enable-sound-btn");
    if (enableSoundBtn) {
        enableSoundBtn.addEventListener("click", function() {
            const alarmSound = document.getElementById("alarm-sound");
            if (alarmSound) {
                alarmSound.play().then(() => {
                    alert("تم تفعيل الإشعارات الصوتية.");
                    enableSoundBtn.disabled = true; // Disable button after successful activation
                }).catch(e => {
                    console.error("Could not play sound on user interaction:", e);
                    alert("فشل تفعيل الإشعارات الصوتية. يرجى التأكد من إعدادات الصوت في المتصفح.");
                });
            }
        });
    }
});

function fetchDevices() {
    fetch('api/get_devices.php')
        .then(response => response.json())
        .then(data => {
            updateDevicesList(data.devices);
            updateSystemStatus(data.system_status);
        })
        .catch(error => console.error('Error fetching devices:', error));
}

function updateDevicesList(devices) {
    const devicesList = document.getElementById('devices-list');
    devicesList.innerHTML = '';
    
    if (devices.length === 0) {
        devicesList.innerHTML = '<p class="text-center text-muted">لا توجد أجهزة مضافة. قم بإضافة جهاز جديد للبدء.</p>';
        return;
    }
    
    devices.forEach(device => {
        const deviceCard = document.createElement('div');
        deviceCard.className = 'device-card';
        
        let statusClass = '';
        let statusText = '';
        
        switch(device.status) {
            case 'online':
                statusClass = 'status-online';
                statusText = 'متصل';
                break;
            case 'offline':
                statusClass = 'status-offline';
                statusText = 'غير متصل';
                break;
            case 'alert':
                statusClass = 'status-alert';
                statusText = 'تنبيه';
                break;
            default:
                statusClass = 'status-offline';
                statusText = 'غير معروف';
        }
        
        deviceCard.innerHTML = `
            <div class="device-actions">
                <button class="edit-btn" data-device-id="${device.device_id}">تعديل</button>
            </div>
            <div class="device-status ${statusClass}" title="${statusText}"></div>
            <h4>${device.device_name}</h4>
            <p class="text-muted">الكود: ${device.device_uid}</p>
            <div class="device-info">
                <p>الحالة: <span class="${statusClass}">${statusText}</span></p>
                <p>آخر قراءة: ${device.last_reading || 'لا توجد بيانات'}</p>
                <p>مستوى الغاز: ${device.gas_level || '0'}%</p>
            </div>
            <div class="edit-form" id="edit-form-${device.device_id}">
                <input type="text" class="device-name-input" value="${device.device_name}">
                <button class="save-btn" data-device-id="${device.device_id}">حفظ</button>
                <button class="cancel-btn" data-device-id="${device.device_id}">إلغاء</button>
            </div>
        `;
        
        devicesList.appendChild(deviceCard);
    });
    
    // Add event listeners to edit buttons
    document.querySelectorAll('.edit-btn').forEach(button => {
        button.addEventListener('click', function() {
            const deviceId = this.getAttribute('data-device-id');
            const editForm = document.getElementById(`edit-form-${deviceId}`);
            editForm.style.display = 'block';
        });
    });
    
    // Add event listeners to save buttons
    document.querySelectorAll('.save-btn').forEach(button => {
        button.addEventListener('click', function() {
            const deviceId = this.getAttribute('data-device-id');
            const editForm = document.getElementById(`edit-form-${deviceId}`);
            const newName = editForm.querySelector('.device-name-input').value;
            
            // Send update request
            fetch('api/update_device_name.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    device_id: deviceId,
                    device_name: newName
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    editForm.style.display = 'none';
                    fetchDevices(); // Refresh the list
                } else {
                    alert('حدث خطأ أثناء تحديث اسم الجهاز');
                }
            })
            .catch(error => console.error('Error updating device name:', error));
        });
    });
    
    // Add event listeners to cancel buttons
    document.querySelectorAll('.cancel-btn').forEach(button => {
        button.addEventListener('click', function() {
            const deviceId = this.getAttribute('data-device-id');
            const editForm = document.getElementById(`edit-form-${deviceId}`);
            editForm.style.display = 'none';
        });
    });
}

function updateSystemStatus(status) {
    const statusBanner = document.getElementById('status-banner');
    const statusText = document.getElementById('status-text');
    
    statusBanner.className = 'status-banner';
    
    if (status === 'normal') {
        statusBanner.classList.add('status-normal');
        statusText.textContent = 'النظام يعمل بشكل طبيعي';
    } else if (status === 'warning') {
        statusBanner.classList.add('status-warning');
        statusText.textContent = 'تحذير: تم اكتشاف مستوى غير طبيعي من الغاز';
        
        // Play warning sound if available
        const alarmSound = document.getElementById('alarm-sound');
        if (alarmSound.src) {
            alarmSound.play().catch(e => console.log('Could not play alarm sound:', e));
        }
    } else if (status === 'danger') {
        statusBanner.classList.add('status-danger');
        statusText.textContent = 'خطر: تم اكتشاف تسرب غاز!';
        
        // Play alarm sound if available
        const alarmSound = document.getElementById('alarm-sound');
        if (alarmSound.src) {
            alarmSound.play().catch(e => console.log('Could not play alarm sound:', e));
        }
    }
}

function initializeGasChart() {
    const ctx = document.getElementById('gasChart').getContext('2d');
    
    window.gasChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: [],
            datasets: [{
                label: 'مستوى الغاز (%)',
                data: [],
                backgroundColor: 'rgba(255, 107, 107, 0.2)',
                borderColor: 'rgba(255, 107, 107, 1)',
                borderWidth: 2,
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    title: {
                        display: true,
                        text: 'مستوى الغاز (%)'
                    }
                },
                x: {
                    title: {
                        display: true,
                        text: 'الوقت'
                    }
                }
            },
            plugins: {
                legend: {
                    display: true,
                    position: 'top'
                },
                tooltip: {
                    mode: 'index',
                    intersect: false
                }
            }
        }
    });
    
    // Load initial data
    updateGasChart();
}

function updateGasChart() {
    fetch('api/get_gas_readings.php')
        .then(response => response.json())
        .then(data => {
            const labels = data.readings.map(reading => {
                const date = new Date(reading.timestamp);
                return date.toLocaleTimeString('ar-SA', { hour: '2-digit', minute: '2-digit' });
            });
            
            const gasLevels = data.readings.map(reading => reading.gas_level);
            
            window.gasChart.data.labels = labels;
            window.gasChart.data.datasets[0].data = gasLevels;
            window.gasChart.update();
        })
        .catch(error => console.error('Error fetching gas readings:', error));
}